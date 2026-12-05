import zlib from 'node:zlib';

// A picture for the tests to choose, made here so that no binary file is kept: a png written by hand (a header, one data chunk, an end chunk) whose four
// quadrants have four colours, so that a crop and a re-encoding have something to show.
const TABLE = (() => {
    const table = new Uint32Array(256);

    for (let n = 0; n < 256; n++) {
        let c = n;

        for (let k = 0; k < 8; k++) {
            c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
        }

        table[n] = c >>> 0;
    }

    return table;
})();

function crc32(bytes) {
    let c = 0xffffffff;

    for (const byte of bytes) {
        c = TABLE[(c ^ byte) & 0xff] ^ (c >>> 8);
    }

    return (c ^ 0xffffffff) >>> 0;
}

function chunk(type, data) {
    const body = Buffer.concat([Buffer.from(type, 'ascii'), data]);
    const length = Buffer.alloc(4);
    const check = Buffer.alloc(4);

    length.writeUInt32BE(data.length);
    check.writeUInt32BE(crc32(body));

    return Buffer.concat([length, body, check]);
}

const COLOURS = [[220, 40, 40], [40, 200, 60], [40, 80, 220], [240, 220, 40]];

/** A file object for `setInputFiles`: a png of the given size with four coloured quadrants. */
export function picture(name = 'me.png', width = 400, height = 300) {
    const rows = Buffer.alloc((width * 3 + 1) * height);

    for (let y = 0; y < height; y++) {
        const start = y * (width * 3 + 1);

        for (let x = 0; x < width; x++) {
            Buffer.from(COLOURS[(y < height / 2 ? 0 : 2) + (x < width / 2 ? 0 : 1)]).copy(rows, start + 1 + x * 3);
        }
    }

    const header = Buffer.alloc(13);

    header.writeUInt32BE(width, 0);
    header.writeUInt32BE(height, 4);
    header.set([8, 2, 0, 0, 0], 8);

    const buffer = Buffer.concat([Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]), chunk('IHDR', header), chunk('IDAT', zlib.deflateSync(rows)), chunk('IEND', Buffer.alloc(0))]);

    return { name, mimeType: 'image/png', buffer };
}

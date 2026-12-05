<?php

declare(strict_types=1);

it('keeps the private folder dev out of the style check', function () {
    $configuration = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/pint.json'), true, 512, JSON_THROW_ON_ERROR);

    expect($configuration['exclude'])->toContain('dev');
});

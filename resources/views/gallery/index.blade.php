<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Screens of studeo/identity-livewire</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 2rem; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ccc; padding: 0.4rem 0.6rem; text-align: left; vertical-align: top; }
        .provided { font-weight: 600; }
        .missing { color: #777; }
    </style>
</head>
<body>
    <h1>Screens</h1>
    <p>The screens of the contract of studeo/identity. A screen that this package provides opens the real screen at its real route (a screen that needs a signed-in user needs a suitable user).</p>
    <table>
        <thead>
            <tr><th>Key</th><th>Route name</th><th>Path</th><th>Requires</th><th>Then</th><th>State</th></tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr data-screen="{{ $row['key'] }}">
                    <td>{{ $row['key'] }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td>@if ($row['link'] !== null)<a href="{{ $row['link'] }}">{{ $row['path'] }}</a>@else{{ $row['path'] }}@endif</td>
                    <td>{{ $row['requires'] }}</td>
                    <td>{{ $row['then'] }}</td>
                    <td class="{{ $row['provided'] ? 'provided' : 'missing' }}">{{ $row['provided'] ? 'provided' : 'not yet' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

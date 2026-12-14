<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>{{ __('Reporte de Tickets') }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 7px;
        }

        h3 {
            margin: 0 0 2px 0;
            font-size: 13px;
        }

        .rango {
            margin: 0 0 8px 0;
            font-size: 9px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th,
        td {
            border: 0.5px solid #999;
            padding: 2px 3px;
            word-wrap: break-word;
            overflow-wrap: break-word;
            vertical-align: top;
        }

        th {
            background: #eaeaea;
            font-weight: bold;
        }

        /* Vertical: un bloque por movimiento, sin partirlo entre paginas. */
        .bloque {
            margin-bottom: 8px;
            font-size: 9px;
            page-break-inside: avoid;
        }

        .bloque th {
            width: 25%;
            text-align: left;
        }
    </style>
</head>

<body>
    <h3>{{ __('Reporte de Tickets') }}</h3>
    <p class="rango">{{ __('Rango') }}: {{ $rango }} &mdash; {{ $filas->count() }} {{ __('movimientos') }}</p>

    @if ($vertical)
        @foreach ($filas as $fila)
            <div class="bloque">
                <table>
                    @foreach (array_values($fila) as $i => $valor)
                        <tr>
                            <th>{{ $encabezados[$i] }}</th>
                            <td>{{ $valor }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endforeach
    @else
    <table>
        <thead>
            <tr>
                @foreach ($encabezados as $encabezado)
                    <th>{{ $encabezado }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $fila)
                <tr>
                    @foreach ($fila as $valor)
                        <td>{{ $valor }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</body>

</html>

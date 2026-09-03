<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: sans-serif;
            font-size: 10pt;
            margin: 0;
            padding: 0;
        }

        .watermark {
            position: fixed;
            top: 35%;
            left: 8%;
            font-size: 50px;
            font-weight: bold;
            color: #000;
            opacity: 0.06;
            transform: rotate(-30deg);
            z-index: -1;
        }

        .header {
            text-align: center;
            margin-bottom: 10px;
        }

        .title {
            font-size: 14pt;
            font-weight: bold;
        }

        .subtitle {
            font-size: 9pt;
        }

        .info {
            margin-bottom: 5px;
            font-size: 9pt;
        }

        .info p {
            margin: 2px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8pt;
        }

        th,
        td {
            border: 0.5px solid #ddd;
            padding: 3px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }

        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 8pt;
        }

        .section-title {
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 5px;
            font-size: 10pt;
        }
    </style>
</head>

<body>
    <div class="watermark">CAJA #{{ $caja->id }}</div>

    <div class="header">
        <div class="title">REPORTE DE CAJA #{{ $caja->id }}</div>
        <div class="subtitle">{{ now()->format('d/m/Y H:i:s') }}</div>
    </div>

    <div class="info">
        <p><strong>Usuario:</strong> {{ $caja->user->name }}</p>
        <p><strong>Estado:</strong> {{ $caja->isActive ? 'Abierta' : 'Cerrada' }}</p>
        <p><strong>Fecha Apertura:</strong> {{ $caja->created_at?->format('d/m/Y H:i:s') }}</p>
        <p><strong>Fecha Cierre:</strong>
            {{ $caja->isActive ? '—' : $caja->updated_at?->format('d/m/Y H:i:s') }}</p>
        <p><strong>Monto Apertura:</strong> S/ {{ number_format($caja->monto_apertura, 2) }}</p>
        @unless ($caja->isActive)
            <p><strong>Monto Cierre:</strong> S/ {{ number_format($caja->monto_cierre, 2) }}</p>
        @endunless
    </div>

    <div class="section-title">INGRESOS</div>
    <table>
        <thead>
            <tr>
                <th>Descripción</th>
                <th>Método</th>
                <th>Tipo</th>
                <th>Monto</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($caja->entries as $entry)
                <tr>
                    <td>{{ $entry->description }}</td>
                    <td>{{ $entry->metodo_pago }}</td>
                    <td>{{ $entry->tipo_entry }}</td>
                    <td>S/ {{ number_format($entry->monto_entry, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Sin ingresos registrados</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">EGRESOS</div>
    <table>
        <thead>
            <tr>
                <th>Descripción</th>
                <th>Método</th>
                <th>Tipo</th>
                <th>Monto</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($caja->exits as $exit)
                <tr>
                    <td>{{ $exit->description }}</td>
                    <td>{{ $exit->metodo_pago }}</td>
                    <td>{{ $exit->tipo_exit }}</td>
                    <td>S/ {{ number_format($exit->monto_exit, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Sin egresos registrados</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">RESUMEN</div>
    <table>
        <tr>
            <td><strong>Monto Apertura</strong></td>
            <td>S/ {{ number_format($stats['apertura'], 2) }}</td>
        </tr>
        <tr>
            <td><strong>Ingresos Efectivo</strong></td>
            <td>S/ {{ number_format($stats['ingresos_efectivo'], 2) }}</td>
        </tr>
        <tr>
            <td><strong>Ingresos Otros métodos</strong></td>
            <td>S/ {{ number_format($stats['ingresos_otros'], 2) }}</td>
        </tr>
        <tr>
            <td><strong>Egresos Efectivo</strong></td>
            <td>S/ {{ number_format($stats['egresos_efectivo'], 2) }}</td>
        </tr>
        <tr>
            <td><strong>Egresos Otros métodos</strong></td>
            <td>S/ {{ number_format($stats['egresos_otros'], 2) }}</td>
        </tr>
        <tr>
            <td><strong>Saldo en Efectivo</strong></td>
            <td>S/ {{ number_format($stats['saldo_efectivo'], 2) }}</td>
        </tr>
        <tr>
            <td><strong>Movimientos</strong></td>
            <td>{{ $stats['movimientos'] }}</td>
        </tr>
    </table>

    <div class="footer">
        <p>Documento generado el {{ now()->format('d/m/Y H:i:s') }}</p>
    </div>
</body>

</html>

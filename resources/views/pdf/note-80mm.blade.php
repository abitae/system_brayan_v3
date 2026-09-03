<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: sans-serif;
            font-size: 10pt;
        }

        .header {
            text-align: center;
            margin-bottom: 10px;
        }

        .logo {
            max-width: 150px;
            margin-bottom: 5px;
        }

        .company-info {
            font-size: 10px;
            margin-bottom: 10px;
        }

        .note-number {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 5px 0;
            text-align: center;
            font-weight: bold;
        }

        .pending-banner {
            border: 2px dashed #b45309;
            color: #b45309;
            text-align: center;
            font-weight: bold;
            padding: 6px;
            margin: 8px 0;
        }

        .customer-info {
            font-size: 10px;
            margin: 4px 0;
            border-bottom: 1px solid #000;
            padding-top: 5px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
            margin: 10px 0;
        }

        .items-table th,
        .items-table td {
            padding: 3px;
            text-align: left;
        }

        .items-table th {
            background-color: #f0f0f0;
        }

        .info-table {
            width: 100%;
            border: 1px solid #000;
            margin: 5px 0;
            font-size: 9px;
        }

        .info-table td {
            padding: 2px;
        }

        .totals {
            font-size: 10px;
            text-align: right;
            margin: 10px 0;
            border-top: 1px solid #000;
            padding-top: 5px;
        }

        .qr-code {
            text-align: center;
            margin: 10px 0;
        }

        .qr-code img {
            width: 55px;
            height: 55px;
        }

        .qr-code-label {
            font-size: 7px;
            margin-top: 4px;
            color: #333;
        }

        .footer {
            text-align: center;
            font-size: 9px;
            margin-top: 10px;
            border-top: 1px solid #000;
            padding-top: 5px;
        }

        .legends {
            font-size: 9px;
            margin-top: 10px;
            border-top: 1px solid #000;
            padding-top: 5px;
        }
    </style>
</head>

<body>
    <div class="header">
        @if ($logo)
            <img src="{{ $logo }}" alt="Logo" class="logo">
        @endif
        <div class="company-info">
            <strong>{{ $note->company->razonSocial }}</strong><br>
            R.U.C.: {{ $note->company->ruc }}<br>
            @if ($note->sucursal)
                {{ $note->sucursal->address }}<br>
                Telf: {{ $note->sucursal->phone }}<br>
                Email: {{ $note->sucursal->email }}
            @endif
        </div>
    </div>

    <div class="note-number">
        NOTA DE CRÉDITO ELECTRÓNICA<br>
        {{ $note->serie }} - {{ $note->correlativo }}
    </div>

    <div class="customer-info">
        <strong>DATOS CLIENTE</strong><br>
        Razón Social: {{ $note->client->name }}<br>
        {{ strtoupper($note->client->type_code == '1' ? 'DNI' : 'RUC') }}: {{ $note->client->code }}<br>
        @if ($note->client->address)
            Dirección: {{ $note->client->address }}
        @endif
    </div>

    <table class="info-table">
        <tr>
            <td>Fecha Emisión:</td>
            <td>{{ $note->fechaEmision->format('Y-m-d') }}</td>
        </tr>
        <tr>
            <td>Documento Afectado:</td>
            <td>{{ $note->tipoDocAfectado == '01' ? 'FACTURA' : 'BOLETA' }} {{ $note->numDocfectado }}</td>
        </tr>
        <tr>
            <td>Moneda:</td>
            <td>{{ $note->tipoMoneda }}</td>
        </tr>
        <tr>
            <td>Motivo:</td>
            <td>{{ $note->desMotivo }}</td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Descripción</th>
                <th style="text-align: right">Cant</th>
                <th style="text-align: right">Precio</th>
                <th style="text-align: right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($note->details as $detail)
                <tr>
                    <td>{{ $detail->descripcion }}</td>
                    <td style="text-align: right">{{ $detail->cantidad }}</td>
                    <td style="text-align: right">{{ number_format($detail->mtoPrecioUnitario, 2) }}</td>
                    <td style="text-align: right">
                        {{ number_format($detail->mtoPrecioUnitario * $detail->cantidad, 2) }}</td>
                </tr>
            @empty
            @endforelse
        </tbody>
    </table>

    <div class="totals">
        <table style="width: 100%">
            <tr>
                <td style="text-align: left">Gravada:</td>
                <td style="text-align: right">S/ {{ number_format($note->mtoOperGravadas, 2) }}</td>
            </tr>
            <tr>
                <td style="text-align: left">IGV (18%):</td>
                <td style="text-align: right">S/ {{ number_format($note->mtoIGV, 2) }}</td>
            </tr>
            <tr>
                <td style="text-align: left"><strong>Total:</strong></td>
                <td style="text-align: right"><strong>S/ {{ number_format($note->mtoImpVenta, 2) }}</strong></td>
            </tr>
        </table>
    </div>

    <div class="legends">
        SON: {{ $note->monto_letras }}
        @foreach (($note->legends ?? []) as $legend)
            @continue(($legend['code'] ?? null) === '1000')
            <br>{{ strtoupper(str_replace(['"', 'Leyenda'], '', $legend['value'] ?? '')) }}
        @endforeach
    </div>

    @if ($accepted && $qrCode)
        <div class="qr-code">
            <img src="{{ $qrCode }}" alt="Consulta validez CPE SUNAT">
            <p class="qr-code-label">Consulta validez en {{ $sunatConsultaUrl }}</p>
        </div>
    @else
        <div class="pending-banner">PENDIENTE DE ENVÍO A SUNAT</div>
    @endif

    <div class="footer">
        Gracias por su preferencia<br>
        @if ($note->xml_hash)
            Hash: {{ $note->xml_hash }}<br>
        @endif
        Usuario: {{ auth()->user()?->name }}
    </div>
</body>

</html>

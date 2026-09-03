<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-size: 12px;
            color: #333;
            line-height: 1.4;
        }

        h3,
        h4 {
            margin: 0;
        }

        table {
            width: 100%;
            border-spacing: 0;
            border-collapse: collapse;
        }

        .header {
            width: 100%;
            margin-bottom: 20px;
        }

        .company-info {
            width: 60%;
            padding: 10px;
            vertical-align: top;
        }

        .logo {
            max-width: 180px;
            margin-bottom: 5px;
        }

        .note-box {
            width: 40%;
            border: 1px solid #000;
            text-align: center;
            padding: 10px;
            vertical-align: middle;
        }

        .note-title {
            font-size: 18px;
            margin: 5px 0;
        }

        .pending-badge {
            color: #b45309;
            font-weight: bold;
        }

        .client-info {
            margin: 20px 0;
            width: 100%;
            border: 1px solid #ddd;
            padding: 10px;
            background-color: #f9f9f9;
        }

        .info-table {
            width: 100%;
            border: 1px solid #ddd;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .info-table td {
            padding: 4px;
        }

        .products-table {
            width: 100%;
            margin: 20px 0;
            border: 1px solid #ddd;
        }

        .products-table th,
        .products-table td {
            border: 1px solid #eee;
            padding: 6px;
        }

        .products-table th {
            background-color: #f1f5f9;
            text-align: left;
        }

        .text-right {
            text-align: right;
        }

        .totals-table {
            width: 100%;
            margin-top: 15px;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }

        .total-final {
            font-weight: bold;
            font-size: 14px;
        }

        .footer {
            margin-top: 20px;
            padding: 12px;
            background-color: #f1f5f9;
            border-top: 1px solid #ddd;
            font-size: 11px;
        }

        .qr-code {
            width: 100px;
            height: 100px;
        }
    </style>
</head>

<body>
    <table class="header">
        <tr>
            <td class="company-info">
                @if ($logo)
                    <img class="logo" src="{{ $logo }}" alt="Logo"><br>
                @endif
                <strong>{{ $note->company->razonSocial }}</strong><br>
                R.U.C.: {{ $note->company->ruc }}<br>
                @if ($note->sucursal)
                    {{ $note->sucursal->address }}<br>
                    Telf: {{ $note->sucursal->phone }}<br>
                    Email: {{ $note->sucursal->email }}
                @endif
            </td>
            <td class="note-box">
                <h4>R.U.C.: {{ $note->company->ruc }}</h4>
                <h3 class="note-title">NOTA DE CRÉDITO ELECTRÓNICA</h3>
                <h4>{{ $note->serie }} - {{ $note->correlativo }}</h4>
                @unless ($accepted)
                    <p class="pending-badge">PENDIENTE DE ENVÍO A SUNAT</p>
                @endunless
            </td>
        </tr>
    </table>

    <div class="client-info">
        <h4>DATOS CLIENTE</h4>
        RUC/DNI: {{ $note->client->code }}<br>
        Razón Social: {{ $note->client->name }}<br>
        Dirección: {{ $note->client->address }}
    </div>

    <table class="info-table">
        <tr>
            <td><strong>Fecha Emisión</strong></td>
            <td><strong>Documento Afectado</strong></td>
            <td><strong>Moneda</strong></td>
            <td><strong>Motivo</strong></td>
        </tr>
        <tr>
            <td>{{ $note->fechaEmision->format('Y-m-d') }}</td>
            <td>{{ $note->tipoDocAfectado == '01' ? 'FACTURA' : 'BOLETA' }} {{ $note->numDocfectado }}</td>
            <td>{{ $note->tipoMoneda }}</td>
            <td>{{ $note->desMotivo }}</td>
        </tr>
    </table>

    <table class="products-table">
        <thead>
            <tr>
                <th style="width: 10%" class="text-right">Cant</th>
                <th style="width: 60%">Descripción</th>
                <th style="width: 15%" class="text-right">Precio</th>
                <th style="width: 15%" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($note->details as $detail)
                <tr>
                    <td class="text-right">{{ $detail->cantidad }}</td>
                    <td>{{ $detail->descripcion }}</td>
                    <td class="text-right">{{ number_format($detail->mtoPrecioUnitario, 2) }}</td>
                    <td class="text-right">{{ number_format($detail->mtoPrecioUnitario * $detail->cantidad, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-right">Sin detalles</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals-table">
        <tr>
            <td style="width: 60%; font-style: italic;">SON: {{ $note->monto_letras }}</td>
            <td style="width: 25%" class="text-right">Gravada:</td>
            <td style="width: 15%" class="text-right">S/ {{ number_format($note->mtoOperGravadas, 2) }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="text-right">IGV (18%):</td>
            <td class="text-right">S/ {{ number_format($note->mtoIGV, 2) }}</td>
        </tr>
        <tr class="total-final">
            <td></td>
            <td class="text-right">Total:</td>
            <td class="text-right">S/ {{ number_format($note->mtoImpVenta, 2) }}</td>
        </tr>
    </table>

    <div class="footer">
        <table>
            <tr>
                <td style="width: 20%; text-align: center; vertical-align: top;">
                    @if ($accepted && $qrCode)
                        <img class="qr-code" src="{{ $qrCode }}" alt="Consulta validez CPE SUNAT">
                        <p style="font-size: 9px;">Consulta validez en SUNAT</p>
                    @else
                        <p class="pending-badge">PENDIENTE DE<br>ENVÍO A SUNAT</p>
                    @endif
                </td>
                <td style="vertical-align: top; padding-left: 15px;">
                    Gracias por su preferencia<br>
                    {{ $note->company->razonSocial }}<br>
                    @if ($note->xml_hash)
                        Hash: {{ $note->xml_hash }}<br>
                    @endif
                    Usuario: {{ auth()->user()?->name }}
                </td>
            </tr>
        </table>
    </div>
</body>

</html>

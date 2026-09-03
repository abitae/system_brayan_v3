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

        .invoice-box {
            width: 40%;
            border: 1px solid #000;
            text-align: center;
            padding: 10px;
            vertical-align: middle;
        }

        .invoice-title {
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
            vertical-align: top;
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

        .items-tableL {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            border: 1px solid #000;
            margin: 5px 0;
        }

        .items-tableL td {
            padding: 3px;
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
                <strong>{{ $invoice->company->razonSocial }}</strong><br>
                R.U.C.: {{ $invoice->company->ruc }}<br>
                @if ($invoice->sucursal)
                    {{ $invoice->sucursal->address }}<br>
                    Telf: {{ $invoice->sucursal->phone }}<br>
                    Email: {{ $invoice->sucursal->email }}
                @endif
            </td>
            <td class="invoice-box">
                <h4>R.U.C.: {{ $invoice->company->ruc }}</h4>
                <h3 class="invoice-title">
                    {{ $invoice->tipoDoc == '01' ? 'FACTURA ELECTRONICA' : 'BOLETA ELECTRONICA' }}
                </h3>
                <h4>{{ $invoice->serie }} - {{ $invoice->correlativo }}</h4>
                @unless ($accepted)
                    <p class="pending-badge">PENDIENTE DE ENVÍO A SUNAT</p>
                @endunless
            </td>
        </tr>
    </table>

    <div class="client-info">
        <h4>DATOS CLIENTE</h4>
        RUC/DNI: {{ $invoice->client->code }}<br>
        Razón Social: {{ $invoice->client->name }}<br>
        Dirección: {{ $invoice->client->address }}
    </div>

    <table class="info-table">
        <tr>
            <td><strong>Fecha Emisión</strong></td>
            <td><strong>Forma de Pago</strong></td>
            <td><strong>Moneda</strong></td>
            <td><strong>Guía de Remisión</strong></td>
        </tr>
        <tr>
            <td>{{ $invoice->fechaEmision }}</td>
            <td>{{ $invoice->formaPago_tipo }}</td>
            <td>{{ $invoice->tipoMoneda }}</td>
            <td>
                {{ $invoice->encomienda?->despatche?->serie ?? '' }}
                {{ $invoice->encomienda?->despatche ? '-' : '' }}
                {{ $invoice->encomienda?->despatche?->correlativo ?? 'Sin guía asociada' }}
            </td>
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
            @forelse ($invoice->details as $detail)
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
            <td style="width: 60%; font-style: italic;">SON: {{ $invoice->monto_letras }}</td>
            <td style="width: 25%" class="text-right">Gravada:</td>
            <td style="width: 15%" class="text-right">S/ {{ number_format($invoice->valorVenta, 2) }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="text-right">IGV (18%):</td>
            <td class="text-right">S/ {{ number_format($invoice->mtoIGV, 2) }}</td>
        </tr>
        <tr class="total-final">
            <td></td>
            <td class="text-right">Total:</td>
            <td class="text-right">S/ {{ number_format($invoice->mtoImpVenta, 2) }}</td>
        </tr>
    </table>

    @if ($invoice->setPercent && $invoice->setMount)
        <table class="items-tableL">
            <tr>
                <td>Servicio:</td>
                <td>027 - Servicio de Transporte de Carga</td>
            </tr>
            <tr>
                <td>Cuenta de detracción:</td>
                <td>{{ $invoice->ctaBanco }} — {{ $invoice->setPercent }}% — S/ {{ $invoice->setMount }}</td>
            </tr>
        </table>
    @endif

    @if ($invoice->observacion)
        <table class="items-tableL">
            <tr>
                <td><strong>Observaciones:</strong></td>
                <td>{{ $invoice->observacion }}</td>
            </tr>
        </table>
    @endif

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
                    {{ $invoice->company->razonSocial }}<br>
                    @if ($invoice->xml_hash)
                        Hash: {{ $invoice->xml_hash }}<br>
                    @endif
                    Usuario: {{ auth()->user()?->name }}
                </td>
            </tr>
        </table>
    </div>
</body>

</html>

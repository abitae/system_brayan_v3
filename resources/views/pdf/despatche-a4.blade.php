<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-size: 11px;
            color: #333;
            line-height: 1.3;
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
            margin-bottom: 15px;
        }

        .company-info {
            width: 60%;
            padding: 8px;
            vertical-align: top;
        }

        .logo {
            max-width: 160px;
            margin-bottom: 5px;
        }

        .despatche-box {
            width: 40%;
            border: 1px solid #000;
            text-align: center;
            padding: 8px;
            vertical-align: middle;
        }

        .despatche-title {
            font-size: 15px;
            margin: 3px 0;
        }

        .pending-badge {
            color: #b45309;
            font-weight: bold;
        }

        .info-box {
            margin: 8px 0;
            width: 100%;
            border: 1px solid #ddd;
            padding: 6px;
            background-color: #f9f9f9;
        }

        .info-box h4 {
            color: #24af52;
            font-size: 11px;
            margin-bottom: 3px;
        }

        .items-table {
            width: 100%;
            margin: 10px 0;
            border: 1px solid #ddd;
        }

        .items-table th,
        .items-table td {
            border: 1px solid #eee;
            padding: 5px;
        }

        .items-table th {
            background-color: #f1f5f9;
            text-align: left;
        }

        .text-right {
            text-align: right;
        }

        .totals {
            width: 100%;
            margin-top: 8px;
            border-top: 1px solid #ddd;
            padding-top: 5px;
        }

        .total-final {
            font-weight: bold;
            font-size: 13px;
        }

        .signature-box {
            border: 1px dashed #000;
            height: 60px;
        }

        .footer {
            margin-top: 15px;
            padding: 10px;
            background-color: #f1f5f9;
            border-top: 1px solid #ddd;
            font-size: 10px;
        }

        .qr-code {
            width: 90px;
            height: 90px;
        }
    </style>
</head>

<body>
    @php $encomienda = $despatche->encomienda; @endphp
    <table class="header">
        <tr>
            <td class="company-info">
                @if ($logo)
                    <img class="logo" src="{{ $logo }}" alt="Logo"><br>
                @endif
                <strong>{{ $despatche->company->razonSocial }}</strong><br>
                R.U.C.: {{ $despatche->company->ruc }}
            </td>
            <td class="despatche-box">
                <h4>R.U.C.: {{ $despatche->company->ruc }}</h4>
                <h3 class="despatche-title">GUIA DE REMISION ELECTRONICA TRANSPORTISTA</h3>
                <h4>{{ $despatche->serie }} - {{ $despatche->correlativo }}</h4>
                <h4>{{ $encomienda?->isHome ? 'DOMICILIO' : 'AGENCIA' }}</h4>
                @unless ($accepted)
                    <p class="pending-badge">PENDIENTE DE ENVÍO A SUNAT</p>
                @endunless
            </td>
        </tr>
    </table>

    <div class="info-box">
        Fecha Emisión: {{ $despatche->created_at?->format('Y-m-d H:i') }} —
        Fecha Traslado: {{ $despatche->fecTraslado }}
    </div>

    <table>
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div class="info-box">
                    <h4>DATOS REMITENTE</h4>
                    Razón Social: {{ $despatche->remitente->name }}<br>
                    {{ strtoupper($despatche->remitente->type_code == '1' ? 'DNI' : 'RUC') }}:
                    {{ $despatche->remitente->code }}<br>
                    Dirección: {{ $despatche->remitente->address }}
                </div>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <div class="info-box">
                    <h4>DATOS DESTINATARIO</h4>
                    Razón Social: <strong>{{ $despatche->destinatario->name }}</strong><br>
                    {{ strtoupper($despatche->destinatario->type_code == '1' ? 'DNI' : 'RUC') }}:
                    <strong>{{ $despatche->destinatario->code }}</strong><br>
                    Dirección: {{ $despatche->destinatario->address }}
                </div>
            </td>
        </tr>
    </table>

    <div class="info-box">
        <h4>TRANSPORTE Y CONDUCTOR</h4>
        PLACA N°: {{ $despatche->vehiculo_placa }} —
        DNI: {{ $despatche->chofer_nroDoc }} —
        NOMBRE: {{ $despatche->chofer_nombres }} {{ $despatche->chofer_apellidos }} —
        LICENCIA: {{ $despatche->chofer_licencia }}
    </div>

    <table>
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div class="info-box">
                    <h4>ESTADO DE PAGO</h4>
                    {{ $encomienda?->estado_pago }} — {{ $encomienda?->code }}
                </div>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <div class="info-box">
                    <h4>RUTA</h4>
                    ORIGEN: {{ $despatche->partida_direccion }}<br>
                    DESTINO: {{ $despatche->llegada_direccion }}
                </div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 50%">Descripción</th>
                <th style="width: 10%" class="text-right">Cant</th>
                <th style="width: 10%" class="text-right">Unidad</th>
                <th style="width: 15%" class="text-right">Precio</th>
                <th style="width: 15%" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($despatche->details as $detail)
                <tr>
                    <td>{{ $detail->descripcion }}</td>
                    <td class="text-right">{{ $detail->cantidad }}</td>
                    <td class="text-right">{{ $detail->unidad }}</td>
                    <td class="text-right">{{ number_format($detail->mtoPrecioUnitario, 2) }}</td>
                    <td class="text-right">{{ number_format($detail->mtoPrecioUnitario * $detail->cantidad, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-right">Sin detalles</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($despatche->valorVenta)
        <table class="totals">
            <tr>
                <td width="75%" class="text-right">Gravada:</td>
                <td width="25%" class="text-right">S/ {{ number_format($despatche->valorVenta, 2) }}</td>
            </tr>
            <tr>
                <td class="text-right">IGV (18%):</td>
                <td class="text-right">S/ {{ number_format($despatche->mtoIGV, 2) }}</td>
            </tr>
            <tr class="total-final">
                <td class="text-right">Importe total:</td>
                <td class="text-right">S/ {{ number_format($despatche->mtoImpVenta, 2) }}</td>
            </tr>
        </table>
    @endif

    @if ($encomienda?->glosa || $encomienda?->observation)
        <div class="info-box">
            <h4>GLOSA Y OBSERVACIONES</h4>
            {{ $encomienda?->glosa }} {{ $encomienda?->observation }}<br>
            MERCADERIA SIN VERIFICAR Y SIN RESPONSABILIDAD PARA LA EMPRESA DE TRANSPORTES
        </div>
    @endif

    <table style="margin-top: 10px;">
        <tr>
            <td style="width: 75%;">
                <p style="font-size: 8px; text-transform: uppercase;">
                    USTED ESTA ACEPTANDO LAS CONDICIONES DE ENVÍO DEL COMPROBANTE QUE SE LE ENTREGO
                </p>
                <p style="margin-top: 30px;">
                    ____________________________<br>
                    <span style="font-size: 8px;">Firma y Huella Digital — DNI: _________________</span>
                </p>
            </td>
            <td style="width: 25%;">
                <div class="signature-box"></div>
            </td>
        </tr>
    </table>

    <div class="footer">
        <table>
            <tr>
                <td style="width: 20%; text-align: center; vertical-align: top;">
                    @if ($accepted && $qrCode)
                        <img class="qr-code" src="{{ $qrCode }}" alt="Consulta validez SUNAT">
                        <p style="font-size: 8px;">Consulta validez en SUNAT</p>
                    @else
                        <p class="pending-badge">PENDIENTE DE<br>ENVÍO A SUNAT</p>
                    @endif
                </td>
                <td style="vertical-align: top; padding-left: 10px;">
                    Gracias por su preferencia<br>
                    {{ $despatche->company->razonSocial }}<br>
                    @if ($despatche->xml_hash)
                        Hash: {{ $despatche->xml_hash }}<br>
                    @endif
                    Usuario: {{ auth()->user()?->name }}
                </td>
            </tr>
        </table>
    </div>
</body>

</html>

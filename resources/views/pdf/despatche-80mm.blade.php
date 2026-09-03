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

        .despatche-number {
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

        .totals {
            font-size: 9px;
            text-align: right;
            margin: 10px 0;
            border-top: 1px solid #000;
            padding-top: 5px;
        }

        .signature {
            margin-top: 20px;
            font-size: 8px;
            text-align: center;
        }

        .qr-code {
            text-align: center;
            margin: 10px 0;
        }

        .qr-code img {
            width: 90px;
            height: 90px;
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
    </style>
</head>

<body>
    @php $encomienda = $despatche->encomienda; @endphp
    <div class="header">
        @if ($logo)
            <img src="{{ $logo }}" alt="Logo" class="logo">
        @endif
        <div class="company-info">
            <strong>{{ $despatche->company->razonSocial }}</strong><br>
            R.U.C.: {{ $despatche->company->ruc }}
        </div>
    </div>

    <div class="despatche-number">
        GUIA DE REMISION ELECTRONICA TRANSPORTISTA<br>
        {{ $despatche->serie }} - {{ $despatche->correlativo }}
    </div>
    @if ($encomienda)
        <div class="despatche-number">
            {{ $encomienda->isHome ? 'DOMICILIO' : 'AGENCIA' }}<br>
            <strong>{{ $encomienda->code }}</strong>
        </div>
    @endif

    <div class="customer-info">
        Fecha Emisión: {{ $despatche->created_at?->format('Y-m-d H:i') }}<br>
        Fecha Traslado: {{ $despatche->fecTraslado }}
    </div>

    <div class="customer-info">
        <strong>DATOS REMITENTE</strong><br>
        Razón Social: {{ $despatche->remitente->name }}<br>
        {{ strtoupper($despatche->remitente->type_code == '1' ? 'DNI' : 'RUC') }}: {{ $despatche->remitente->code }}
        @if ($despatche->remitente->address)
            <br>Dirección: {{ $despatche->remitente->address }}
        @endif
    </div>
    <div class="customer-info">
        <strong>DATOS DESTINATARIO</strong><br>
        Razón Social: <strong>{{ $despatche->destinatario->name }}</strong><br>
        {{ strtoupper($despatche->destinatario->type_code == '1' ? 'DNI' : 'RUC') }}:
        <strong>{{ $despatche->destinatario->code }}</strong>
        @if ($despatche->destinatario->address)
            <br>Dirección: {{ $despatche->destinatario->address }}
        @endif
    </div>

    @if ($encomienda)
        <div class="despatche-number">{{ $encomienda->estado_pago }}</div>
    @endif

    <div class="customer-info">
        <strong>ORIGEN:</strong> {{ $despatche->partida_direccion }}<br>
        <strong>DESTINO:</strong> {{ $despatche->llegada_direccion }}
    </div>

    <div class="customer-info">
        <strong>TRANSPORTE Y CONDUCTOR</strong><br>
        <strong>PLACA N°:</strong> {{ $despatche->vehiculo_placa }}<br>
        <strong>DNI:</strong> {{ $despatche->chofer_nroDoc }}<br>
        <strong>NOMBRE:</strong> {{ $despatche->chofer_nombres }} {{ $despatche->chofer_apellidos }}<br>
        <strong>LICENCIA:</strong> {{ $despatche->chofer_licencia }}
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th>Descripción</th>
                <th style="text-align: right">Cant</th>
                <th style="text-align: right">Unidad</th>
                <th style="text-align: right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($despatche->details as $detail)
                <tr>
                    <td>{{ $detail->descripcion }}</td>
                    <td style="text-align: right">{{ $detail->cantidad }}</td>
                    <td style="text-align: right">{{ $detail->unidad }}</td>
                    <td style="text-align: right">
                        {{ number_format($detail->mtoPrecioUnitario * $detail->cantidad, 2) }}</td>
                </tr>
            @empty
            @endforelse
        </tbody>
    </table>

    @if ($despatche->valorVenta)
        <div class="totals">
            <table style="width: 100%">
                <tr>
                    <td style="text-align: left">Gravada:</td>
                    <td style="text-align: right">S/ {{ number_format($despatche->valorVenta, 2) }}</td>
                </tr>
                <tr>
                    <td style="text-align: left">IGV (18%):</td>
                    <td style="text-align: right">S/ {{ number_format($despatche->mtoIGV, 2) }}</td>
                </tr>
                <tr>
                    <td style="text-align: left"><strong>Importe total:</strong></td>
                    <td style="text-align: right"><strong>S/
                            {{ number_format($despatche->mtoImpVenta, 2) }}</strong></td>
                </tr>
            </table>
        </div>
    @endif

    @if ($encomienda?->glosa || $encomienda?->observation)
        <div class="customer-info">
            <strong>GLOSA Y OBSERVACIONES</strong><br>
            {{ $encomienda?->glosa }}<br>
            {{ $encomienda?->observation }}
        </div>
    @endif
    <div class="customer-info" style="text-align: center; font-size: 8px;">
        MERCADERIA SIN VERIFICAR Y SIN RESPONSABILIDAD PARA LA EMPRESA DE TRANSPORTES
    </div>

    <div class="signature">
        ____________________________<br>
        Firma y Huella Digital — DNI: _________________
    </div>

    @if ($accepted && $qrCode)
        <div class="qr-code">
            <img src="{{ $qrCode }}" alt="Consulta validez SUNAT">
            <p class="qr-code-label">Consulta validez en {{ $sunatConsultaUrl }}</p>
        </div>
    @else
        <div class="pending-banner">PENDIENTE DE ENVÍO A SUNAT</div>
    @endif

    <div class="footer">
        Gracias por su preferencia<br>
        @if ($despatche->xml_hash)
            Hash: {{ $despatche->xml_hash }}<br>
        @endif
        Usuario: {{ auth()->user()?->name }}
    </div>
</body>

</html>

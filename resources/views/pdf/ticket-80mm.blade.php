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

        .ticket-number {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 5px 0;
            text-align: center;
            font-weight: bold;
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
            font-size: 10px;
            text-align: right;
            margin: 10px 0;
            border-top: 1px solid #000;
            padding-top: 5px;
        }

        .qr-code {
            text-align: center;
            margin: 10px 0;
            border-top: 1px dashed #ccc;
            padding-top: 8px;
        }

        .qr-code img {
            width: 55px;
            height: 55px;
        }

        .qr-code-label {
            font-size: 8px;
            margin: 4px 0 0 0;
            font-weight: bold;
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
    @php $encomienda = $ticket->encomienda; @endphp
    <div class="header">
        @if ($logo)
            <img src="{{ $logo }}" alt="Logo" class="logo">
        @endif
        <div class="company-info">
            <strong>{{ $ticket->company->razonSocial }}</strong><br>
            R.U.C.: {{ $ticket->company->ruc }}<br>
            @if ($encomienda?->sucursalRemitente)
                {{ $encomienda->sucursalRemitente->address }}<br>
                Telf: {{ $encomienda->sucursalRemitente->phone }}<br>
                Email: {{ $encomienda->sucursalRemitente->email }}
            @endif
        </div>
    </div>

    <div class="ticket-number">
        TICKET N° {{ $ticket->serie }}-{{ $ticket->correlativo }}<br>
        {{ $encomienda?->estado_pago }}
    </div>
    @if ($encomienda)
        <div class="ticket-number">
            {{ $encomienda->isHome ? 'DOMICILIO' : 'AGENCIA' }}
        </div>
    @endif

    <div class="customer-info">
        Fecha Emisión: {{ $ticket->created_at?->format('Y-m-d') }}<br>
        Fecha Traslado: {{ $ticket->updated_at?->format('Y-m-d') }}
    </div>
    <div class="customer-info">
        <strong>DATOS REMITENTE</strong><br>
        Razón Social: {{ $ticket->client->name }}<br>
        {{ strtoupper($ticket->client->type_code == '1' ? 'DNI' : 'RUC') }}: {{ $ticket->client->code }}<br>
        @if ($ticket->client->address)
            Dirección: {{ $ticket->client->address }}
        @endif
    </div>
    @if ($encomienda?->destinatario)
        <div class="customer-info">
            <strong>DATOS DESTINATARIO</strong><br>
            Razón Social: {{ $encomienda->destinatario->name }}<br>
            {{ strtoupper($encomienda->destinatario->type_code == '1' ? 'DNI' : 'RUC') }}:
            {{ $encomienda->destinatario->code }}<br>
            @if ($encomienda->destinatario->address)
                Dirección: {{ $encomienda->destinatario->address }}
            @endif
        </div>
    @endif
    @if ($encomienda)
        <div class="customer-info">
            <strong>DATOS ENVIO</strong><br>
            <strong>ORIGEN:</strong> {{ $encomienda->sucursalRemitente?->address }}<br>
            <strong>DESTINO:</strong> {{ $encomienda->sucursalDestinatario?->address }}
        </div>
        @if ($encomienda->vehiculo || $encomienda->transportista)
            <div class="customer-info">
                <strong>TRANSPORTE Y CONDUCTOR</strong><br>
                @if ($encomienda->vehiculo)
                    <strong>PLACA N°:</strong> {{ $encomienda->vehiculo->placa }}<br>
                @endif
                @if ($encomienda->transportista)
                    <strong>DNI:</strong> {{ $encomienda->transportista->dni }}<br>
                    <strong>NOMBRE:</strong> {{ $encomienda->transportista->name }}<br>
                    <strong>LICENCIA:</strong> {{ $encomienda->transportista->licencia }}
                @endif
            </div>
        @endif
    @endif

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
            @forelse ($ticket->details as $detail)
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
                <td style="text-align: right">S/ {{ number_format($ticket->valorVenta, 2) }}</td>
            </tr>
            <tr>
                <td style="text-align: left">IGV (18%):</td>
                <td style="text-align: right">S/ {{ number_format($ticket->mtoIGV, 2) }}</td>
            </tr>
            @if ($ticket->monto_descuento)
                <tr>
                    <td style="text-align: left">Descuento:</td>
                    <td style="text-align: right">S/ {{ number_format($ticket->monto_descuento, 2) }}</td>
                </tr>
            @endif
            <tr>
                <td style="text-align: left"><strong>Total:</strong></td>
                <td style="text-align: right"><strong>S/
                        {{ number_format($ticket->mtoImpVenta - (float) $ticket->monto_descuento, 2) }}</strong></td>
            </tr>
        </table>
    </div>

    @if ($qrCode)
        <div class="qr-code">
            <img src="{{ $qrCode }}" alt="QR {{ $encomienda?->code }}">
            <p class="qr-code-label">{{ $encomienda?->code }}</p>
        </div>
    @endif

    <div class="footer">
        Gracias por su preferencia<br>
        @if ($encomienda?->user)
            Usuario: {{ $encomienda->user->name }}
        @endif
    </div>
</body>

</html>

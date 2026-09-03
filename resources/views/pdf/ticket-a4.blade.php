<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.4;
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
            text-align: left;
            padding: 10px;
            vertical-align: top;
        }

        .logo {
            max-width: 180px;
            margin-bottom: 5px;
        }

        .doc-box {
            width: 40%;
            border: 1px solid #000;
            text-align: center;
            padding: 10px;
            vertical-align: middle;
        }

        .doc-title {
            font-size: 16px;
            margin: 5px 0;
        }

        .client-info {
            margin: 20px 0;
            width: 100%;
            border: 1px solid #ddd;
            padding: 10px;
            background-color: #f9f9f9;
        }

        .items-table {
            width: 100%;
            margin: 20px 0;
            border: 1px solid #ddd;
        }

        .items-table th,
        .items-table td {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
        }

        .items-table th {
            background-color: #f1f5f9;
        }

        .text-right {
            text-align: right;
        }

        .totals-table {
            width: 40%;
            float: right;
            margin-top: 10px;
        }

        .totals-table td {
            padding: 4px;
        }

        .qr-code {
            text-align: center;
        }

        .qr-code img {
            width: 90px;
            height: 90px;
        }

        .footer {
            clear: both;
            margin-top: 30px;
            padding-top: 10px;
            border-top: 1px solid #000;
            font-size: 10px;
            text-align: center;
        }
    </style>
</head>

<body>
    @php $encomienda = $ticket->encomienda; @endphp
    <table class="header">
        <tr>
            <td class="company-info">
                @if ($logo)
                    <img class="logo" src="{{ $logo }}" alt="Logo"><br>
                @endif
                <strong>{{ $ticket->company->razonSocial }}</strong><br>
                R.U.C.: {{ $ticket->company->ruc }}<br>
                @if ($encomienda?->sucursalRemitente)
                    {{ $encomienda->sucursalRemitente->address }}<br>
                    Telf: {{ $encomienda->sucursalRemitente->phone }}
                @endif
            </td>
            <td class="doc-box">
                <h3 class="doc-title">TICKET</h3>
                <p>{{ $ticket->serie }}-{{ $ticket->correlativo }}</p>
                <p>{{ $encomienda?->estado_pago }} — {{ $encomienda?->isHome ? 'DOMICILIO' : 'AGENCIA' }}</p>
            </td>
        </tr>
    </table>

    <div class="client-info">
        <strong>DATOS REMITENTE</strong><br>
        Razón Social: {{ $ticket->client->name }}<br>
        {{ strtoupper($ticket->client->type_code == '1' ? 'DNI' : 'RUC') }}: {{ $ticket->client->code }}
        @if ($ticket->client->address)
            <br>Dirección: {{ $ticket->client->address }}
        @endif
    </div>

    @if ($encomienda?->destinatario)
        <div class="client-info">
            <strong>DATOS DESTINATARIO</strong><br>
            Razón Social: {{ $encomienda->destinatario->name }}<br>
            {{ strtoupper($encomienda->destinatario->type_code == '1' ? 'DNI' : 'RUC') }}:
            {{ $encomienda->destinatario->code }}
            @if ($encomienda->destinatario->address)
                <br>Dirección: {{ $encomienda->destinatario->address }}
            @endif
        </div>
    @endif

    @if ($encomienda)
        <div class="client-info">
            <strong>DATOS DE ENVÍO</strong><br>
            Origen: {{ $encomienda->sucursalRemitente?->address }}<br>
            Destino: {{ $encomienda->sucursalDestinatario?->address }}
            @if ($encomienda->vehiculo)
                <br>Placa: {{ $encomienda->vehiculo->placa }}
            @endif
            @if ($encomienda->transportista)
                — Conductor: {{ $encomienda->transportista->name }} (DNI {{ $encomienda->transportista->dni }})
            @endif
        </div>
    @endif

    <table class="items-table">
        <thead>
            <tr>
                <th>Descripción</th>
                <th class="text-right">Cant</th>
                <th class="text-right">Precio</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ticket->details as $detail)
                <tr>
                    <td>{{ $detail->descripcion }}</td>
                    <td class="text-right">{{ $detail->cantidad }}</td>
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
            <td>Gravada:</td>
            <td class="text-right">S/ {{ number_format($ticket->valorVenta, 2) }}</td>
        </tr>
        <tr>
            <td>IGV (18%):</td>
            <td class="text-right">S/ {{ number_format($ticket->mtoIGV, 2) }}</td>
        </tr>
        @if ($ticket->monto_descuento)
            <tr>
                <td>Descuento:</td>
                <td class="text-right">S/ {{ number_format($ticket->monto_descuento, 2) }}</td>
            </tr>
        @endif
        <tr>
            <td><strong>Total:</strong></td>
            <td class="text-right"><strong>S/
                    {{ number_format($ticket->mtoImpVenta - (float) $ticket->monto_descuento, 2) }}</strong></td>
        </tr>
    </table>

    @if ($qrCode)
        <div class="qr-code">
            <img src="{{ $qrCode }}" alt="QR {{ $encomienda?->code }}">
            <p>{{ $encomienda?->code }}</p>
        </div>
    @endif

    <div class="footer">
        Gracias por su preferencia — {{ $ticket->company->razonSocial }}<br>
        @if ($encomienda?->user)
            Usuario: {{ $encomienda->user->name }}
        @endif
    </div>
</body>

</html>

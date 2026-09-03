<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            line-height: 1.4;
            padding: 10px;
            font-size: 12px;
            color: #000;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .header__title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .header__info {
            font-size: 12px;
            line-height: 1.3;
            text-align: right;
        }

        .document__title {
            border-bottom: 1px solid #000;
            padding-bottom: 5px;
            margin: 15px 0 10px;
            font-weight: bold;
        }

        .document__section {
            margin: 10px 0;
        }

        .content-box {
            border: 1px solid #000;
            padding: 10px;
            margin: 5px 0;
            min-height: 60px;
        }

        .signature_box {
            border: 1px solid #000;
            height: 90px;
            margin-bottom: 10px;
        }

        .signature_info {
            text-align: center;
            line-height: 1.4;
        }

        .footer {
            margin-top: 25px;
            text-align: center;
            font-size: 10px;
            line-height: 1.3;
        }

        .text-bold {
            font-weight: bold;
        }

        .text-justify {
            text-align: justify;
        }

        .mb-1 {
            margin-bottom: 5px;
        }

        .mt-2 {
            margin-top: 10px;
        }
    </style>
</head>

<body>
    @php $company = $encomienda->ticket?->company; @endphp
    <table>
        <tr>
            <td style="width: 60%;">
                <div class="header__title">{{ $company?->razonSocial }}</div>
                <div class="header__info">R.U.C.: {{ $company?->ruc }}</div>
            </td>
            <td>
                <div class="header__info">
                    {{ $company?->address }}<br>
                    {{ $company?->telephone }}<br>
                    {{ $company?->email }}
                </div>
            </td>
        </tr>
    </table>

    <div class="document__title">ASUNTO: DECLARACIÓN JURADA DE TRANSPORTE</div>

    <div class="document__section text-justify">
        Yo, <span class="text-bold">{{ $encomienda->remitente->name }}</span>, identificado(a) con
        DNI/RUC N° <span class="text-bold">{{ $encomienda->remitente->code }}</span>, declaro que la
        mercancía transportada a través de la agencia
        <span class="text-bold">{{ $encomienda->sucursalRemitente->name }}</span>
        de {{ $company?->razonSocial }}, corresponde a lo detallado a continuación:
    </div>

    <div class="document__section">
        <div class="text-bold mb-1">DESCRIPCIÓN DE LA MERCANCÍA</div>
        <div class="content-box">
            @forelse ($encomienda->paquetes as $paquete)
                <div>{{ $paquete->cantidad }} {{ $paquete->und_medida }} — {{ $paquete->description }} —
                    {{ $paquete->peso }} kg</div>
            @empty
                <div>No hay paquetes registrados</div>
            @endforelse
        </div>
    </div>

    <div class="document__section">
        <span class="text-bold">N° de código de tracking:</span> {{ $encomienda->code }}
        @if ($encomienda->ticket)
            — <span class="text-bold">Ticket:</span> {{ $encomienda->ticket->serie }}-{{ $encomienda->ticket->correlativo }}
        @endif
    </div>

    <div class="document__section text-justify">
        Declaro bajo juramento que la mercancía antes descrita <span class="text-bold">es legítima y verídica,
            siendo de mi entera propiedad</span>. Asimismo, asumo plena responsabilidad sobre el contenido,
        origen y destino de la mercancía, exonerando a la empresa transportista de cualquier consecuencia
        derivada de su traslado. Declaro que los datos consignados en el presente documento son verídicos,
        sujetándome a lo dispuesto en el <span class="text-bold">Artículo 411 del Código Penal</span>,
        respecto a las sanciones por falsedad genérica.
    </div>

    <div class="document__section mt-2">
        <div class="mb-1"><span class="text-bold">LUGAR:</span> {{ $encomienda->sucursalRemitente->name }}</div>
        <div><span class="text-bold">FECHA:</span> {{ $encomienda->fecha_creacion?->format('Y-m-d H:i') }}</div>
    </div>

    <table style="margin-top: 15px;">
        <tr>
            <td style="width: 50%; padding-right: 10px;">
                <div class="signature_box"></div>
                <div class="signature_info">
                    <div class="text-bold mb-1">FIRMA Y HUELLA DIGITAL DEL DECLARANTE</div>
                    <div>Nombre: {{ $encomienda->remitente->name }}</div>
                    <div>Teléfono: {{ $encomienda->remitente->phone }}</div>
                </div>
            </td>
            <td style="width: 50%; padding-left: 10px;">
                <div class="signature_box"></div>
                <div class="signature_info">
                    <div class="text-bold">OBSERVACIONES DEL RECEPCIONISTA</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">
        {{ $encomienda->sucursalRemitente->address }}<br>
        {{ $encomienda->sucursalRemitente->phone }}<br>
        {{ $encomienda->sucursalRemitente->email }}
    </div>
</body>

</html>

<table>
    <tbody>
        <tr>
            <th colspan="5">{{ $manifiesto->created_at?->format('d/m/Y H:i') }}</th>
        </tr>
        <tr>
            <td></td>
            <th>ORIGEN</th>
            <td>{{ $manifiesto->sucursal?->name }}</td>
            <th>DESTINO</th>
            <td>{{ $manifiesto->destino?->name }}</td>
        </tr>
    </tbody>
</table>

<table>
    <thead>
        <tr>
            <th>NRO GUIA</th>
            <th>GUIA CLIENTE</th>
            <th>REMITENTE</th>
            <th>TELEFONO</th>
            <th>DESTINATARIO</th>
            <th>TELEFONO</th>
            <th>DIRECCION</th>
            <th>CANTIDAD</th>
            <th>PAQUETES</th>
            <th>MONTO</th>
            <th>AGENCIA</th>
            <th>PAGO</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($encomiendas as $encomienda)
            <tr>
                <td>{{ $encomienda->code }}</td>
                <td>
                    @php
                        $docs = $encomienda->docsTraslado ?? [];
                    @endphp
                    {{ count($docs) > 0 ? collect($docs)->pluck('documento')->implode(', ') : 'S/D' }}
                </td>
                <td>{{ $encomienda->remitente->name ?? '' }}</td>
                <td>{{ $encomienda->remitente->phone ?? '' }}</td>
                <td>{{ $encomienda->destinatario->name ?? '' }}</td>
                <td>{{ $encomienda->destinatario->phone ?? '' }}</td>
                <td>{{ $encomienda->destinatario->address ?? '' }}</td>
                <td>{{ $encomienda->cantidad }}</td>
                <td>{{ $encomienda->paquetes->map(fn ($p) => "{$p->description}({$p->cantidad})({$p->amount})")->implode('-') }}</td>
                <td>{{ $encomienda->monto }}</td>
                <td>{{ $encomienda->isHome ? 'DOMICILIO' : 'AGENCIA' }}</td>
                <td>{{ $encomienda->estado_pago }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="10">Total: {{ $encomiendas->sum('monto') }}</td>
        </tr>
    </tbody>
</table>

<table>
    <thead>
        <tr>
            <th>NRO GUIA</th>
            <th>GUIA CLIENTE</th>
            <th>REMITENTE</th>
            <th>TELEFONO</th>
            <th>DESTINATARIO</th>
            <th>TELEFONO</th>
            <th>DIRECCION</th>
            <th>CANTIDAD</th>
            <th>PAQUETES</th>
            <th>MONTO</th>
            <th>DOMICILIO</th>
            <th>PAGO</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($encomiendasIsHome as $encomienda)
            <tr>
                <td>{{ $encomienda->code }}</td>
                <td>
                    @php
                        $docs = $encomienda->docsTraslado ?? [];
                    @endphp
                    {{ count($docs) > 0 ? collect($docs)->pluck('documento')->implode(', ') : 'S/D' }}
                </td>
                <td>{{ $encomienda->remitente->name ?? '' }}</td>
                <td>{{ $encomienda->remitente->phone ?? '' }}</td>
                <td>{{ $encomienda->destinatario->name ?? '' }}</td>
                <td>{{ $encomienda->destinatario->phone ?? '' }}</td>
                <td>{{ $encomienda->destinatario->address ?? '' }}</td>
                <td>{{ $encomienda->cantidad }}</td>
                <td>{{ $encomienda->paquetes->map(fn ($p) => "{$p->description}({$p->cantidad})({$p->amount})")->implode('-') }}</td>
                <td>{{ $encomienda->monto }}</td>
                <td>{{ $encomienda->isHome ? 'DOMICILIO' : 'AGENCIA' }}</td>
                <td>{{ $encomienda->estado_pago }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="10">Total: {{ $encomiendasIsHome->sum('monto') }}</td>
        </tr>
    </tbody>
</table>

<table>
    <thead>
        <tr>
            <th>NRO GUIA</th>
            <th>GUIA CLIENTE</th>
            <th>REMITENTE</th>
            <th>TELEFONO</th>
            <th>DESTINATARIO</th>
            <th>TELEFONO</th>
            <th>DIRECCION</th>
            <th>CANTIDAD</th>
            <th>PAQUETES</th>
            <th>MONTO</th>
            <th>RETORNO</th>
            <th>PAGO</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($encomiendasIsReturn as $encomienda)
            <tr>
                <td>{{ $encomienda->code }}</td>
                <td>
                    @php
                        $docs = $encomienda->docsTraslado ?? [];
                    @endphp
                    {{ count($docs) > 0 ? collect($docs)->pluck('documento')->implode(', ') : 'S/D' }}
                </td>
                <td>{{ $encomienda->remitente->name ?? '' }}</td>
                <td>{{ $encomienda->remitente->phone ?? '' }}</td>
                <td>{{ $encomienda->destinatario->name ?? '' }}</td>
                <td>{{ $encomienda->destinatario->phone ?? '' }}</td>
                <td>{{ $encomienda->destinatario->address ?? '' }}</td>
                <td>{{ $encomienda->cantidad }}</td>
                <td>{{ $encomienda->paquetes->map(fn ($p) => "{$p->description}({$p->cantidad})({$p->amount})")->implode('-') }}</td>
                <td>{{ $encomienda->monto }}</td>
                <td>{{ $encomienda->isReturn ? 'RETORNO' : 'NO' }}</td>
                <td>{{ $encomienda->estado_pago }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="10">Total: {{ $encomiendasIsReturn->sum('monto') }}</td>
        </tr>
    </tbody>
</table>

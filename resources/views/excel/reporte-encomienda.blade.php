<table>
    <thead>
        <tr>
            <th>CODIGO</th>
            <th>GUIA CLIENTE</th>
            <th>DESTINATARIO</th>
            <th>TELEFONO</th>
            <th>REMITENTE</th>
            <th>CANTIDAD</th>
            <th>PAQUETES</th>
            <th>MONTO</th>
            <th>DESCUENTO</th>
            <th>METODO DE PAGO</th>
            <th>TIPO DE COMPROBANTE</th>
            <th>RETORNO</th>
            <th>TIPO ENVIO</th>
            <th>CREDITO</th>
            <th>DOCUMENTO</th>
            <th>FECHA DE REGISTRO</th>
            <th>FECHA DE ENTREGA</th>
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
                    @if (count($docs) > 0)
                        {{ collect($docs)->pluck('documento')->implode(', ') }}
                    @else
                        NINGUNO
                    @endif
                </td>
                <td>{{ $encomienda->destinatario->name ?? '' }}</td>
                <td>{{ $encomienda->destinatario->phone ?? '' }}</td>
                <td>{{ $encomienda->remitente->name ?? '' }}</td>
                <td>{{ $encomienda->cantidad }}</td>
                <td>
                    @php
                        $packs = $encomienda->paquetes->map(fn ($p) => "{$p->description}({$p->cantidad})({$p->amount})");
                    @endphp
                    {{ $packs->implode(' - ') }}
                </td>
                <td>{{ $encomienda->monto }}</td>
                <td>{{ $encomienda->monto_descuento }}</td>
                <td>{{ $encomienda->metodo_pago ?? 'CONTADO' }}</td>
                <td>{{ $encomienda->tipo_comprobante ?? 'NINGUNO' }}</td>
                <td>{{ $encomienda->isReturn ? 'SI' : 'NO' }}</td>
                <td>{{ $encomienda->isHome ? 'DOMICILIO' : 'AGENCIA' }}</td>
                <td>{{ $encomienda->estado_credito ?? '' }}</td>
                <td>{{ $encomienda->destinatario->code ?? '' }}</td>
                <td>{{ $encomienda->fecha_creacion?->format('d/m/Y H:i') }}</td>
                <td>{{ $encomienda->fecha_entrega?->format('d/m/Y H:i') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

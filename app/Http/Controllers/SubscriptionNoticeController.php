<?php

namespace App\Http\Controllers;

use App\Models\Configuration\SubscriptionNotice;
use Illuminate\Http\RedirectResponse;

/**
 * RF-DSH-08: cierre del aviso de fin de suscripción. El aviso es global (no
 * por usuario, según el esquema de subscription_notices): una vez cerrado,
 * deja de mostrarse para todos hasta que se reactive desde la base de datos.
 */
class SubscriptionNoticeController extends Controller
{
    public function close(SubscriptionNotice $subscriptionNotice): RedirectResponse
    {
        $subscriptionNotice->update(['is_close' => true]);

        return back();
    }
}

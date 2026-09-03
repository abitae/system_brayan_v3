<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\StoreMessageRequest;
use App\Models\Frontend\Message;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('public/contacto');
    }

    public function index(): Response
    {
        $messages = Message::query()
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('frontend/messages/index', [
            'messages' => $messages,
        ]);
    }

    public function store(StoreMessageRequest $request): RedirectResponse
    {
        Message::query()->create([
            ...$request->validated(),
            'isActive' => true,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tu mensaje fue enviado correctamente. Nos pondremos en contacto contigo.']);

        return to_route('contacto.create');
    }

    public function toggle(Message $message): RedirectResponse
    {
        $message->update(['isActive' => ! $message->isActive]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado actualizado correctamente.']);

        return to_route('mensajes.index');
    }
}

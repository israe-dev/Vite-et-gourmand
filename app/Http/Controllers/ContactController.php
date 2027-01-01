<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\MessageDeContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('contact.formulaire');
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        try {
            Mail::to(config('atelier.email'))->send(new MessageDeContact(...$request->validated()));
        } catch (Throwable $erreur) {
            Log::error('Message de contact non envoyé', ['erreur' => $erreur::class]);

            return back()->withInput()->with('erreur', 'Votre message n\'a pas pu être envoyé. Votre texte est conservé : réessayez dans quelques minutes.');
        }

        return redirect()->route('contact')->with('succes', 'Votre message est envoyé. Nous vous répondrons par e-mail.');
    }
}

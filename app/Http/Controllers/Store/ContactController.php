<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactRequest;
use App\Mail\ContactInquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactController extends Controller
{
    public function create()
    {
        return view('store.contact');
    }

    public function store(ContactRequest $request): JsonResponse
    {
        if (! $this->canDeliver()) {
            return response()->json([
                'message' => 'El correo de la tienda todavía no está configurado para enviar.',
            ], 503);
        }

        $data = $request->safe()->except(['company_website']);

        try {
            Mail::to(config('contact.email'))->send(new ContactInquiry(
                name: trim(strip_tags($data['name'])),
                email: $data['email'],
                phone: isset($data['phone']) ? trim(strip_tags((string) $data['phone'])) : null,
                topic: trim(strip_tags($data['subject'])),
                inquiry: trim(strip_tags($data['message'])),
            ));
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'No se pudo enviar la consulta. Intentá de nuevo en unos minutos.',
            ], 502);
        }

        return response()->json([
            'message' => 'Recibimos tu consulta. Te vamos a responder por correo.',
        ]);
    }

    private function canDeliver(): bool
    {
        $to = config('contact.email');
        if (! is_string($to) || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        return ! in_array(config('mail.default'), ['log', 'array'], true);
    }
}

<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderPlacedCustomer extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu pedido Olala #'.$this->order->number);
    }

    public function content(): Content
    {
        $whatsapp = preg_replace('/\D+/', '', (string) Setting::get('whatsapp_number', '5492915551234'));
        $message = rawurlencode(
            "Hola, realicé una compra en la tienda y quisiera coordinar el pago. Mi número de pedido es #{$this->order->number}."
        );

        return new Content(
            view: 'emails.order-customer',
            with: [
                'whatsappUrl' => "https://wa.me/{$whatsapp}?text={$message}",
            ],
        );
    }
}
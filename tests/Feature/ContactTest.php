<?php

namespace Tests\Feature;

use App\Mail\ContactInquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_lists_the_form_and_hides_the_recipient(): void
    {
        config(['contact.email' => 'secreto@example.com']);

        $this->get('/contacto')
            ->assertOk()
            ->assertSee('Contacto')
            ->assertSee('Nombre y apellido')
            ->assertSee('Correo electrónico')
            ->assertSee('Teléfono')
            ->assertSee('Asunto')
            ->assertSee('Mensaje')
            ->assertDontSee('secreto@example.com');
    }

    public function test_valid_inquiry_is_sent_to_the_configured_address(): void
    {
        config(['mail.default' => 'smtp', 'contact.email' => 'tienda@example.com']);
        Mail::fake();

        $this->postJson('/contacto', [
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'phone' => '291 555 1234',
            'subject' => 'Talle',
            'message' => 'Quiero saber el talle.',
        ])->assertOk()
            ->assertJsonPath('message', 'Recibimos tu consulta. Te vamos a responder por correo.');

        Mail::assertSent(ContactInquiry::class, function (ContactInquiry $mail) {
            $reply = $mail->envelope()->replyTo[0] ?? null;

            return $mail->hasTo('tienda@example.com')
                && $mail->envelope()->subject === 'Nueva consulta desde la tienda online'
                && $reply?->address === 'ana@example.com'
                && $mail->name === 'Ana Pérez'
                && $mail->email === 'ana@example.com'
                && $mail->phone === '291 555 1234'
                && $mail->topic === 'Talle'
                && $mail->inquiry === 'Quiero saber el talle.';
        });
    }

    public function test_invalid_email_and_honeypot_do_not_send(): void
    {
        config(['mail.default' => 'smtp', 'contact.email' => 'tienda@example.com']);
        Mail::fake();

        $this->postJson('/contacto', [
            'name' => 'Ana Pérez',
            'email' => 'no-es-un-correo',
            'subject' => 'Talle',
            'message' => 'Hola',
        ])->assertStatus(422)->assertJsonValidationErrors('email');

        $this->postJson('/contacto', [
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'subject' => 'Talle',
            'message' => 'Hola',
            'company_website' => 'https://spam.test',
        ])->assertStatus(422);

        Mail::assertNothingSent();
    }

    public function test_log_mailer_and_missing_recipient_do_not_confirm_delivery(): void
    {
        Mail::fake();
        config(['mail.default' => 'log', 'contact.email' => 'tienda@example.com']);

        $this->postJson('/contacto', $this->payload())
            ->assertStatus(503)
            ->assertJsonPath('message', 'El correo de la tienda todavía no está configurado para enviar.');

        config(['mail.default' => 'smtp', 'contact.email' => '']);

        $this->postJson('/contacto', $this->payload())
            ->assertStatus(503);

        Mail::assertNothingSent();
    }

    public function test_repeated_posts_are_throttled(): void
    {
        config(['mail.default' => 'smtp', 'contact.email' => 'tienda@example.com']);
        Mail::fake();

        $server = ['REMOTE_ADDR' => '10.9.8.7'];
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables($server)->postJson('/contacto', $this->payload())->assertOk();
        }

        $this->withServerVariables($server)->postJson('/contacto', $this->payload())->assertStatus(429);
    }

    private function payload(): array
    {
        return [
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'subject' => 'Talle',
            'message' => 'Hola',
        ];
    }
}

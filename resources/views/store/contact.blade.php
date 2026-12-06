@extends('layouts.store')

@section('title', 'Contacto')

@section('content')
<div class="contact-wrap">
    <h1 class="page-title">Contacto</h1>
    <p>Escribinos tu consulta y te respondemos por correo.</p>
    <form id="contact-form" class="shop-panel contact-form" action="{{ route('contact.store') }}" method="post" novalidate>
        @csrf
        <div class="contact-honeypot" aria-hidden="true">
            <label for="company-website">Sitio web</label>
            <input id="company-website" name="company_website" type="text" tabindex="-1" autocomplete="off">
        </div>
        <div class="mb-3">
            <label class="form-label" for="contact-name">Nombre y apellido</label>
            <input id="contact-name" name="name" class="form-control" maxlength="120" required autocomplete="name">
        </div>
        <div class="mb-3">
            <label class="form-label" for="contact-email">Correo electrónico</label>
            <input id="contact-email" name="email" type="email" class="form-control" maxlength="180" required autocomplete="email">
        </div>
        <div class="mb-3">
            <label class="form-label" for="contact-phone">Teléfono <span class="text-muted">(opcional)</span></label>
            <input id="contact-phone" name="phone" class="form-control" maxlength="40" inputmode="tel" autocomplete="tel">
        </div>
        <div class="mb-3">
            <label class="form-label" for="contact-subject">Asunto</label>
            <input id="contact-subject" name="subject" class="form-control" maxlength="160" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="contact-message">Mensaje</label>
            <textarea id="contact-message" name="message" class="form-control" maxlength="4000" rows="5" required></textarea>
        </div>
        <p id="contact-status" class="contact-status" role="status" hidden></p>
        <button type="submit" class="btn-buy btn-buy--block">Enviar consulta</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('contact-form');
    const status = document.getElementById('contact-status');
    if (!form || !status) return;
    const button = form.querySelector('button[type="submit"]');
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    const showStatus = (text, ok) => {
        status.textContent = text;
        status.className = ok ? 'contact-status contact-status--ok' : 'contact-status contact-status--bad';
        status.hidden = false;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        form.querySelectorAll('.contact-error').forEach((node) => node.remove());
        status.hidden = true;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        const label = button.textContent;
        button.textContent = 'Enviando…';
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || '',
                },
                body: new FormData(form),
            });
            const data = await response.json().catch(() => ({}));
            if (response.ok) {
                form.reset();
                showStatus(data.message || 'Recibimos tu consulta. Te vamos a responder por correo.', true);
                return;
            }
            if (data.errors) {
                Object.entries(data.errors).forEach(([field, messages]) => {
                    const input = form.querySelector(`[name="${field}"]`);
                    if (!input || field === 'company_website') return;
                    const note = document.createElement('p');
                    note.className = 'contact-error';
                    note.textContent = messages[0];
                    input.insertAdjacentElement('afterend', note);
                });
            }
            showStatus(data.message || 'No se pudo enviar la consulta.', false);
        } catch (error) {
            showStatus('No se pudo enviar la consulta. Intentá de nuevo en unos minutos.', false);
        } finally {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            button.textContent = label;
        }
    });
})();
</script>
@endpush

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Olala') — {{ config('app.name') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,520;9..144,640&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @vite(['resources/css/olala.css', 'resources/css/app.css'])
</head>
<body>
    <div class="olala-promo-bar">{{ $promoText ?? \App\Models\Setting::get('promo_bar_text', 'Efectivo −10% | Transferencia (precio actual) | 3 cuotas sin interés | Envío gratis en Bahía Blanca') }}</div>
    <header class="site-header">
        <div class="container">
            <div class="site-header-bar">
                <a href="{{ route('home') }}" class="custom-logo-link brand">
                    <img src="{{ asset('images/brand/logo-primary.png') }}?v=2" alt="Olala">
                </a>
                <form action="{{ route('catalog.index') }}" method="get" class="site-search position-relative" role="search">
                    <input id="site-search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Buscar mallas, talles, categorías" autocomplete="off" aria-label="Buscar">
                    <div id="search-suggestions" class="list-group position-absolute w-100 shadow-sm" hidden></div>
                </form>
                @php $cartCount = app(\App\Services\CartService::class)->count(); @endphp
                <a href="{{ route('cart.index') }}" class="cart-link" aria-label="Carrito de compras">
                    <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="20" r="1.4"/>
                        <circle cx="18" cy="20" r="1.4"/>
                        <path d="M3 4h2.2l2.4 11.2h11.2l1.7-7.2H7"/>
                    </svg>
                    @if($cartCount > 0)
                        <span class="cart-count">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
                    @endif
                </a>
                <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="site-drawer" aria-label="Abrir menú">
                    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                        <path d="M4 7h16M4 12h16M4 17h16"/>
                    </svg>
                </button>
            </div>
            <nav class="site-nav" aria-label="Categorías">
                @include('store.partials.nav-links')
            </nav>
        </div>
    </header>
    <div class="nav-backdrop" hidden></div>
    <aside id="site-drawer" class="nav-drawer" aria-hidden="true" inert>
        <button type="button" class="nav-drawer-close" aria-label="Cerrar menú">Cerrar</button>
        <nav class="site-nav" aria-label="Categorías">
            @include('store.partials.nav-links')
        </nav>
    </aside>

    @php $wa = preg_replace('/\D+/', '', (string) \App\Models\Setting::get('whatsapp_number', '5492915551234')); @endphp

    <main class="container store-main">
        @if(session('success'))<div class="store-notice store-notice--ok">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="store-notice store-notice--bad">{{ session('error') }}</div>@endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container site-footer-grid">
            <div>
                <img src="{{ asset('images/brand/logo-header.png') }}" alt="Olala">
                <p>Mallas para nenas y nenes · Ellas y Ellos</p>
            </div>
            <div>
                <h2>Tienda</h2>
                <a href="{{ route('catalog.index') }}">Productos</a>
                @foreach(\App\Models\Category::query()->where('is_active', true)->orderBy('sort_order')->get() as $footerCat)
                    <a href="{{ route('category.show', $footerCat->slug) }}">{{ $footerCat->name }}</a>
                @endforeach
            </div>
            <div>
                <h2>Compra</h2>
                <p>Efectivo −10% sobre transferencia.</p>
                <p>Transferencia, el precio actual.</p>
                <p>3 cuotas sin interés en el precio con tarjeta.</p>
                <p>Envío gratis en Bahía Blanca (CP 8000). Resto del país: a consultar.</p>
            </div>
            <div>
                <h2>Contacto</h2>
                <a href="{{ route('contact.create') }}">Formulario de contacto</a>
                <a href="https://wa.me/{{ $wa }}">WhatsApp</a>
            </div>
        </div>
    </footer>

    <a class="olala-whatsapp" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" aria-label="Escribir por WhatsApp">
        <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor">
            <path d="M20.5 3.5A11 11 0 0 0 2.1 16.8L1 22.5l5.9-1.1A11 11 0 0 0 12 23a11 11 0 0 0 8.5-19.5zM12 21a9 9 0 0 1-4.6-1.3l-.3-.2-3.5.7.7-3.4-.2-.3A9 9 0 1 1 12 21zm5-6.7c-.3-.1-1.6-.8-1.8-.9s-.4-.1-.6.1-.7.9-.8 1-.3.2-.6.1a7.4 7.4 0 0 1-2.2-1.4 8.2 8.2 0 0 1-1.5-1.9c-.2-.3 0-.4.1-.6l.4-.5.2-.3a.5.5 0 0 0 0-.5c0-.1-.6-1.4-.8-1.9s-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.9 11.9 0 0 0 4.5 4 15 15 0 0 0 1.5.6 3.6 3.6 0 0 0 1.7.1 2.7 2.7 0 0 0 1.8-1.3 2.2 2.2 0 0 0 .2-1.3c-.1-.1-.3-.2-.6-.3z"/>
        </svg>
    </a>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (() => {
        const input = document.getElementById('site-search');
        const box = document.getElementById('search-suggestions');
        if (!input || !box) return;
        let timer;
        const hide = () => { box.hidden = true; box.innerHTML = ''; };
        input.addEventListener('input', () => {
            clearTimeout(timer);
            const q = input.value.trim();
            if (q.length < 2) { hide(); return; }
            timer = setTimeout(async () => {
                const response = await fetch(`{{ route('search.suggest') }}?q=${encodeURIComponent(q)}`, { headers: { 'Accept': 'application/json' } });
                if (!response.ok) { hide(); return; }
                const items = await response.json();
                box.innerHTML = '';
                items.forEach((item) => {
                    const link = document.createElement('a');
                    link.className = 'list-group-item list-group-item-action d-flex align-items-center gap-2 py-2';
                    link.href = item.url;
                    if (item.image) {
                        const img = document.createElement('img');
                        img.src = item.image;
                        img.alt = '';
                        img.width = 36;
                        img.height = 36;
                        img.style.objectFit = 'cover';
                        link.appendChild(img);
                    }
                    const name = document.createElement('span');
                    name.textContent = item.name;
                    link.appendChild(name);
                    box.appendChild(link);
                });
                box.hidden = items.length === 0;
            }, 250);
        });
        document.addEventListener('click', (event) => {
            if (!event.target.closest('.site-search')) hide();
        });
    })();
    (() => {
        const header = document.querySelector('.site-header');
        const toggle = document.querySelector('.nav-toggle');
        const drawer = document.getElementById('site-drawer');
        const backdrop = document.querySelector('.nav-backdrop');
        const closeButton = drawer?.querySelector('.nav-drawer-close');
        if (!header || !toggle || !drawer || !backdrop || !closeButton) return;

        const place = () => {
            const bottom = Math.max(header.getBoundingClientRect().bottom, 0);
            document.documentElement.style.setProperty('--site-header-bottom', `${bottom}px`);
        };
        const setOpen = (open) => {
            place();
            drawer.classList.toggle('is-open', open);
            backdrop.classList.toggle('is-open', open);
            drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
            document.body.classList.toggle('nav-open', open);
            if (open) {
                backdrop.hidden = false;
                drawer.removeAttribute('inert');
                requestAnimationFrame(() => closeButton.focus());
                return;
            }
            drawer.setAttribute('inert', '');
            const hideBackdrop = () => { if (!drawer.classList.contains('is-open')) backdrop.hidden = true; };
            backdrop.addEventListener('transitionend', hideBackdrop, { once: true });
            setTimeout(hideBackdrop, 320);
        };

        toggle.addEventListener('click', () => setOpen(!drawer.classList.contains('is-open')));
        closeButton.addEventListener('click', () => { setOpen(false); toggle.focus(); });
        backdrop.addEventListener('click', () => { setOpen(false); toggle.focus(); });
        drawer.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && drawer.classList.contains('is-open')) {
                setOpen(false);
                toggle.focus();
            }
        });
        window.addEventListener('resize', () => {
            if (window.innerWidth > 900) setOpen(false);
            else place();
        });
    })();
    </script>
    @stack('scripts')
</body>
</html>
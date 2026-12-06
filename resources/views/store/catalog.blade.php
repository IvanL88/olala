@extends('layouts.store')

@section('title', 'Todo')

@section('content')
    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
        <h1 class="page-title mb-0">Todo</h1>
        <button type="button" class="btn btn-sm catalog-filters-toggle" data-bs-toggle="offcanvas" data-bs-target="#catalog-filters" aria-controls="catalog-filters">Filtros</button>
    </div>

    <div class="catalog-layout">
        <aside class="catalog-filters-desktop">
            @include('store.partials.catalog-filters')
        </aside>
        <div id="catalog-results">
            @include('store.partials.catalog-results')
        </div>
    </div>

    <div class="offcanvas offcanvas-start" tabindex="-1" id="catalog-filters" aria-labelledby="catalog-filters-title">
        <div class="offcanvas-header">
            <h2 class="offcanvas-title h5 mb-0" id="catalog-filters-title">Filtros</h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body">
            @include('store.partials.catalog-filters')
        </div>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const results = document.getElementById('catalog-results');
    if (!results) return;

    const syncForms = (url) => {
        const params = new URL(url, window.location.origin).searchParams;
        document.querySelectorAll('.catalog-form').forEach((form) => {
            form.querySelectorAll('input[type="checkbox"]').forEach((box) => {
                box.checked = params.getAll(box.name).includes(box.value);
            });
            form.querySelectorAll('input[type="number"], input[type="hidden"], select').forEach((field) => {
                if (field.name) field.value = params.get(field.name) ?? '';
            });
        });
    };

    const load = async (url, push) => {
        const response = await fetch(url, { headers: { 'X-Catalog': '1', 'Accept': 'text/html' } });
        if (!response.ok) return;
        results.innerHTML = await response.text();
        syncForms(url);
        if (push) history.pushState({}, '', url);
        document.querySelectorAll('.offcanvas.show').forEach((panel) => {
            bootstrap.Offcanvas.getOrCreateInstance(panel).hide();
        });
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.classList.contains('catalog-form')) return;
        event.preventDefault();
        const params = new URLSearchParams();
        new FormData(form).forEach((value, key) => {
            if (String(value).trim() !== '') params.append(key, value);
        });
        const query = params.toString();
        load(form.action + (query ? `?${query}` : ''), true);
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('#catalog-results a.catalog-chip, #catalog-results a.catalog-clear, #catalog-results .catalog-pager a');
        if (!link) return;
        event.preventDefault();
        load(link.href, true);
    });

    document.addEventListener('change', (event) => {
        const field = event.target;
        if (!(field instanceof HTMLElement) || !field.closest('.catalog-form')) return;
        if (field.matches('input[type="checkbox"], select')) field.form?.requestSubmit();
    });

    window.addEventListener('popstate', () => window.location.reload());
})();
</script>
@endpush

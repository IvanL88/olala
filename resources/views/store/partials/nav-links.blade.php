<a href="{{ route('catalog.index') }}" @class(['is-active' => request()->routeIs('catalog.index')])>Productos</a>
<a href="{{ route('category.show', 'ellas') }}" @class(['is-active' => request()->routeIs('category.show') && request()->route('slug') === 'ellas'])>Ellas</a>
<a href="{{ route('category.show', 'ellos') }}" @class(['is-active' => request()->routeIs('category.show') && request()->route('slug') === 'ellos'])>Ellos</a>
<a href="{{ route('category.show', 'ofertas') }}" @class(['is-active' => request()->routeIs('category.show') && request()->route('slug') === 'ofertas'])>Ofertas</a>
<a href="{{ route('contact.create') }}" @class(['is-active' => request()->routeIs('contact.create')])>Contacto</a>

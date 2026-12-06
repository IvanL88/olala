# Propuesta de adaptación Laravel — Justa Marea

Esta etapa solo documenta. No modifica código ni base de datos.

## Qué ya funciona y no se rehace

- Precios: `app/Services/PricingService.php` (efectivo −10%, transferencia, lista en 3 cuotas).
- Carrito y presentación de efectivo: `app/Services/CartService.php`.
- Pedidos, reservas y liberación de stock: `app/Services/OrderService.php`, `app/Services/ReservationService.php`.
- Envío con Bahía Blanca gratis y costo configurable: `app/Services/ShippingService.php`.
- Checkout sin registro, mails y panel de inventario.

Esas piezas se conservan. El desajuste es de marca, catálogo y fotos, no de inventario.

## Diagnóstico del prototipo actual

- Marca visible: Olala.
- Categorías: Ellas y Ellos, con productos inventados de indumentaria (remeras, buzos, pantalones).
- Fotos: placehold.co y PNG de demostración.
- Home: `resources/views/store/home.blade.php` no dice que la tienda vende trajes de baño infantiles.
- Seed: `database/seeders/CatalogSeeder.php`.

Ese catálogo no se parece a Justa Marea.

## Cambios recomendados para una etapa posterior

Solo después de una aprobación explícita, y solo cuando existan archivos de imagen propios:

1. Reemplazar textos de marca en layout, home, mails y asunto de correo. Nombre: Justa Marea.
2. Mantener Ellas y Ellos. Cargar ahí los modelos de nenas y nenes. Dejar preparada la estructura para Natación, Deportivo, Chalecos, Accesorios, Sets y SALE sin crearlas vacías si no hay productos.
3. Modelar cada publicación como un producto con variantes de talle (1, 2, 4, 6, 8, 10, 12, 14 según corresponda). No duplicar un producto por cada talle.
4. Copiar nombre, SKU, descripción y talles desde la tienda pública. No copiar precios de 6 cuotas al cálculo.
5. Agregar una página de guía de talles con el método de medición publicado y el video https://youtu.be/L07AF_nRLdE. La tabla en centímetros entra cuando se confirme.
6. Filtros de catálogo por talle, tipo de prenda y disponibilidad, sin cambiar el motor de stock.
7. Sustituir el seeder de indumentaria inventada por un seeder de trajes de baño cuando haya fotos locales en `public/images/` o en storage.

## Bloqueo

No se cargan productos reales con fotos del CDN de Tienda Nube, ni con placehold.co, ni con imágenes generadas. Hasta recibir los archivos, el prototipo visual actual permanece.

## Pendientes que frenan el contenido final

- Logo de Justa Marea.
- Fotos de cada modelo.
- Ciudad de Güemes 3334 Of. 4.
- Política de cambios y devoluciones.
- Tabla de talles en centímetros.
- Regla exacta de "Envío gratis" en la tienda pública (la regla Laravel de Bahía Blanca no se cambia en esta propuesta).

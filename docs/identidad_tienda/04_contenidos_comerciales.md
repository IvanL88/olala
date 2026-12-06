# Contenidos comerciales — Justa Marea

## Textos que sí se pueden reutilizar

Tomados de la tienda pública:

- "Más que trajes de baño, momentos inolvidables".
- "Diseñamos cada prenda para que los peques disfruten con comodidad, protección y mucho color."
- "Trajes de baño, chalecos flotadores y ropa deportiva infantil. Diseño argentino, protección UV50+ y calidad para disfrutar el agua."
- Descripciones de ficha solo cuando se copie el texto publicado de ese producto. Ejemplo verificado: Entera Jazmín China (lycra UV50+, forrada, volados, espalda cruzada con moños).

## Textos actuales de Laravel que no representan la marca

En `resources/views/store/home.blade.php` el inicio dice "Olala" e "Indumentaria con onda costera · Ellas y Ellos". Eso corresponde al prototipo, no a Justa Marea.

El layout usa la palabra Olala en el header (logo de archivo) y en el pie. El cambio de esos textos queda para una etapa posterior, cuando se apruebe implementar.

## Precios: decisión A

Se mantiene el esquema ya implementado en `app/Services/PricingService.php`:

1. Efectivo: 10% menos que el precio de transferencia.
2. Transferencia: precio actual del producto.
3. Lista: precio configurado para pagar en 3 cuotas.

La tienda pública muestra "10% OFF transferencia" y "6 cuotas sin interés". Esa promo no se implementa. Los importes publicados en justamarea.com.ar (por ejemplo los de Entera Jazmín China) sirven como referencia comercial del día del relevamiento, no como regla de cálculo de Laravel.

El descuento de efectivo se aplica en el subtotal cobrado. En el carrito, la columna Precio en modalidad efectivo muestra el precio de transferencia y el subtotal muestra el importe con el 10% ya descontado.

## Lo que no se inventa

- Beneficios que no estén en la ficha del producto.
- Materiales no escritos en el sitio.
- Porcentajes de composición.
- Una tabla de talles en centímetros mientras no se lea la tabla oficial.
- Condiciones de envío distintas de la etiqueta "Envío gratis" ya vista, hasta confirmar la regla.

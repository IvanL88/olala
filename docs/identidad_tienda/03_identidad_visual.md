# Identidad visual — Justa Marea

## Lo que se vio en justamarea.com.ar

- Fotografía de producto con modelo infantil, estampa o color a la vista, en contextos de pileta o fondo claro.
- Tarjeta de catálogo con foto, badge de descuento, etiqueta "Envío gratis", selector de talle y precios.
- Barra promocional visible: "6 cuotas sin interés | 10% OFF transferencia". Esa promo es de la tienda pública. No se copia al esquema de precios de Laravel.
- El sitio declara un logo en su marcado de organización. No se copia en esta etapa.

Pendiente de confirmar: paleta oficial, tipografías y archivos de logo entregados por la marca. No se extrajo el CSS de Tienda Nube como guía de color.

## Lo que hay hoy en el proyecto Laravel

- Estilos en `resources/css/olala.css`, con variables mint, coral, sol, lavanda y papel. Provienen del theme local Olala, no de un manual de Justa Marea.
- Logos en `public/images/brand/logo-header.png` y `logo-primary.png`, copiados del plugin Olala. No son el logo de Justa Marea.
- Categorías Ellas y Ellos con PNG de demostración en `public/images/categories/`.
- Productos de demostración con imágenes de placehold.co.

## Qué no se reutiliza

- URLs de fotos del CDN de Tienda Nube.
- Imágenes de placehold.co.
- PNG de demostración de Olala o de Olala_2 como si fueran producto real.
- Cualquier archivo cuyo nombre indique que la imagen fue generada.

## Qué falta para verse como la marca

- Logo de Justa Marea en header y footer, cuando se entregue el archivo.
- Fotos propias de cada modelo, talle no hace falta en cada foto, pero sí estampa y tipo de prenda.
- Textos de inicio que digan trajes de baño infantiles, no "indumentaria" genérica.

Hasta recibir esos archivos, la tienda Laravel sigue con los recursos locales actuales. No se reemplazan por bancos de imágenes ni por imágenes generadas.

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Imágenes membretadas corporativas
    |--------------------------------------------------------------------------
    |
    | Rutas de las imágenes de encabezado y pie que se colocan en TODAS las
    | páginas de cada documento generado por CorporatePdfService.
    |
    */

    'header_image_path' => public_path('archives/header.jpg'),

    'footer_image_path' => public_path('archives/footer.jpg'),

    /*
    |--------------------------------------------------------------------------
    | Dimensiones de hoja
    |--------------------------------------------------------------------------
    |
    | Ajusta al tamaño real de las imágenes corporativas. Valores soportados:
    | 'letter' o 'a4'. Cambia aquí si el membrete usa otro tamaño.
    */
    'page_size' => 'letter',

    /*
    |--------------------------------------------------------------------------
    | Márgenes seguros (en centímetros)
    |--------------------------------------------------------------------------
    |
    | Márgenes editables desde un único lugar. Se calibran para que el
    | contenido de texto y tablas nunca pise el logo superior ni el pie de
    | página institucional del membrete en ninguna página.
    */
    'margins' => [
        'top' => 4.7,   // cm: deja libre el encabezado (4.11 cm) más un colchón
        'bottom' => 4.8,   // cm: deja libre el pie (3.78 cm) y la numeración
        'left' => 1.8,   // cm: margen lateral izquierdo
        'right' => 1.8,   // cm: margen lateral derecho
    ],

    /*
    |--------------------------------------------------------------------------
    | Orientación de página
    |--------------------------------------------------------------------------
    | Valores: 'portrait' o 'landscape'.
    */
    'orientation' => 'portrait',

    /*
    |--------------------------------------------------------------------------
    | Identidad corporativa
    |--------------------------------------------------------------------------
    */
    'organization' => 'Palmas Oleaginosas Bucarelia S.A.S. NIT 860.009.787-9',
    'responsible_area' => 'Gestión Informática',
];

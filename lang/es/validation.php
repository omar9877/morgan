<?php

/*
 | Mensajes en español para la subida de imágenes. Solo se definen los textos de archivos;
 | el resto de reglas sigue usando los mensajes predeterminados de Laravel.
 */
return [
    'uploaded' => 'No se pudo subir :attribute: el servidor rechazó el archivo por su peso. Vuelve a intentarlo (el sistema reduce las imágenes solo) o elige una imagen más liviana.',
    'file' => ':Attribute debe ser un archivo.',
    'mimes' => ':Attribute debe ser una imagen válida (JPG, PNG, WEBP, GIF, BMP, AVIF, HEIC...).',
    'max' => [
        'file' => ':Attribute pesa demasiado (máximo :max KB).',
    ],
    'attributes' => [
        'imagen_escritorio' => 'la imagen para computadora',
        'imagen_movil' => 'la imagen para celular',
        'imagen' => 'la imagen',
        'imagenes' => 'las imágenes',
        'imagenes.*' => 'la imagen',
        'fotos.*' => 'la foto',
        'foto' => 'la foto',
        'logo' => 'el logo',
        'imagen_login' => 'la imagen de inicio de sesión',
        'qr_pago' => 'el código QR',
        'comprobante' => 'el comprobante',
    ],
];

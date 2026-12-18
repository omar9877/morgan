<?php

/*
 * Lugares y medios de envío (encomiendas) que se muestran en la tienda.
 * Los tiempos son referenciales: ajústalos a lo que realmente ofrece tu tienda.
 * Las claves de 'departamentos' también se usan en el perfil del cliente.
 */
return [

    'medios' => [
        'personal' => [
            'nombre' => 'Entrega en mano',
            'descripcion' => 'En La Paz y El Alto, en un punto de encuentro que acordamos contigo.',
            'icono' => 'bi-person-check',
            'ruta' => 'web.entrega_mano',
        ],
        'domicilio' => [
            'nombre' => 'Entrega a domicilio',
            'descripcion' => 'Te llevamos el pedido hasta tu puerta en La Paz y El Alto, con un costo adicional según tu zona.',
            'icono' => 'bi-house-door',
            'ruta' => 'web.domicilio',
        ],
        'flota' => [
            'nombre' => 'Encomienda por Via terrestre (flota/Bus)',
            'descripcion' => 'Se despacha desde la terminal de buses y se recoge en la terminal del destino con tu código de guía.',
            'icono' => 'bi-bus-front',
            'ruta' => 'web.encomiendas',
            'ruta_param' => 'flota',
        ],
        'aerea' => [
            'nombre' => 'Encomienda aérea',
            'descripcion' => 'Más rápida; recomendada para pedidos urgentes o livianos.',
            'icono' => 'bi-airplane',
            'ruta' => 'web.encomiendas',
            'ruta_param' => 'aerea',
        ],
        'correo' => [
            'nombre' => 'Correos de Bolivia',
            'descripcion' => 'Servicio postal para destinos con poca frecuencia de flotas.',
            'icono' => 'bi-envelope-paper',
        ],
    ],

    'departamentos' => [
        'La Paz'     => ['ciudad' => 'La Paz y El Alto',       'medios' => ['personal', 'domicilio', 'flota'], 'tiempo' => 'Mismo día a 24 horas'],
        'Oruro'      => ['ciudad' => 'Oruro',                  'medios' => ['flota'],             'tiempo' => '1 día'],
        'Cochabamba' => ['ciudad' => 'Cochabamba',             'medios' => ['flota', 'aerea'],    'tiempo' => '1 a 2 días'],
        'Potosí'     => ['ciudad' => 'Potosí',                 'medios' => ['flota'],             'tiempo' => '2 días'],
        'Chuquisaca' => ['ciudad' => 'Sucre',                  'medios' => ['flota', 'aerea'],    'tiempo' => '2 días'],
        'Santa Cruz' => ['ciudad' => 'Santa Cruz de la Sierra', 'medios' => ['flota', 'aerea'],   'tiempo' => '2 a 3 días'],
        'Tarija'     => ['ciudad' => 'Tarija',                 'medios' => ['flota', 'aerea'],    'tiempo' => '3 días'],
        'Beni'       => ['ciudad' => 'Trinidad',               'medios' => ['aerea', 'flota'],    'tiempo' => '3 a 5 días'],
        'Pando'      => ['ciudad' => 'Cobija',                 'medios' => ['aerea', 'correo'],   'tiempo' => '4 a 6 días'],
    ],
];

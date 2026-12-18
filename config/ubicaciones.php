<?php

/*
 * Ubicaciones de la tienda: departamentos de Bolivia (con su capital) y países.
 * Los países se muestran en este orden: primero Bolivia (por departamento), luego los vecinos
 * principales y después el resto. 'telefono' define el prefijo y los dígitos válidos por país
 * (el número se escribe SIN el prefijo; el sistema lo guarda como "+591 71234567").
 */
return [

    'pais_base' => 'BO',

    // Departamento => capital (La Paz es la sede de Gobierno; Sucre, la capital constitucional)
    'departamentos' => [
        'Beni'       => 'Trinidad',
        'Chuquisaca' => 'Sucre',
        'Cochabamba' => 'Cochabamba',
        'La Paz'     => 'La Paz',
        'Oruro'      => 'Oruro',
        'Pando'      => 'Cobija',
        'Potosí'     => 'Potosí',
        'Santa Cruz' => 'Santa Cruz de la Sierra',
        'Tarija'     => 'Tarija',
    ],

    // Notas que se muestran junto a la capital
    'notas_capital' => [
        'Chuquisaca' => 'capital constitucional de Bolivia',
        'La Paz' => 'sede del Gobierno',
    ],

    // Países vecinos que se muestran justo después de los departamentos
    'vecinos' => ['PE', 'BR', 'AR', 'PY', 'CL'],

    // codigo => [nombre, prefijo, min, max, patrón opcional del número nacional]
    'paises' => [
        'BO' => ['nombre' => 'Bolivia',        'prefijo' => '591', 'min' => 8,  'max' => 8,  'patron' => '/^[2-467]\d{7}$/', 'ejemplo' => '71234567'],
        'PE' => ['nombre' => 'Perú',           'prefijo' => '51',  'min' => 9,  'max' => 9,  'patron' => '/^9\d{8}$/',       'ejemplo' => '912345678'],
        'BR' => ['nombre' => 'Brasil',         'prefijo' => '55',  'min' => 10, 'max' => 11, 'patron' => null,               'ejemplo' => '11987654321'],
        'AR' => ['nombre' => 'Argentina',      'prefijo' => '54',  'min' => 10, 'max' => 10, 'patron' => null,               'ejemplo' => '1123456789'],
        'PY' => ['nombre' => 'Paraguay',       'prefijo' => '595', 'min' => 9,  'max' => 9,  'patron' => '/^9\d{8}$/',       'ejemplo' => '981234567'],
        'CL' => ['nombre' => 'Chile',          'prefijo' => '56',  'min' => 9,  'max' => 9,  'patron' => '/^9\d{8}$/',       'ejemplo' => '912345678'],
        'US' => ['nombre' => 'Estados Unidos', 'prefijo' => '1',   'min' => 10, 'max' => 10, 'patron' => '/^[2-9]\d{9}$/',   'ejemplo' => '2025550123'],
        'CA' => ['nombre' => 'Canadá',         'prefijo' => '1',   'min' => 10, 'max' => 10, 'patron' => '/^[2-9]\d{9}$/',   'ejemplo' => '4165550123'],
        'MX' => ['nombre' => 'México',         'prefijo' => '52',  'min' => 10, 'max' => 10, 'patron' => null,               'ejemplo' => '5512345678'],
        'CO' => ['nombre' => 'Colombia',       'prefijo' => '57',  'min' => 10, 'max' => 10, 'patron' => '/^3\d{9}$/',       'ejemplo' => '3123456789'],
        'EC' => ['nombre' => 'Ecuador',        'prefijo' => '593', 'min' => 9,  'max' => 9,  'patron' => '/^9\d{8}$/',       'ejemplo' => '991234567'],
        'UY' => ['nombre' => 'Uruguay',        'prefijo' => '598', 'min' => 8,  'max' => 9,  'patron' => null,               'ejemplo' => '94123456'],
        'VE' => ['nombre' => 'Venezuela',      'prefijo' => '58',  'min' => 10, 'max' => 10, 'patron' => null,               'ejemplo' => '4121234567'],
        'ES' => ['nombre' => 'España',         'prefijo' => '34',  'min' => 9,  'max' => 9,  'patron' => '/^[679]\d{8}$/',   'ejemplo' => '612345678'],
        'FR' => ['nombre' => 'Francia',        'prefijo' => '33',  'min' => 9,  'max' => 9,  'patron' => null,               'ejemplo' => '612345678'],
        'DE' => ['nombre' => 'Alemania',       'prefijo' => '49',  'min' => 10, 'max' => 11, 'patron' => null,               'ejemplo' => '15123456789'],
        'IT' => ['nombre' => 'Italia',         'prefijo' => '39',  'min' => 9,  'max' => 10, 'patron' => null,               'ejemplo' => '3123456789'],
        'GB' => ['nombre' => 'Reino Unido',    'prefijo' => '44',  'min' => 10, 'max' => 10, 'patron' => '/^7\d{9}$/',       'ejemplo' => '7123456789'],
        'JP' => ['nombre' => 'Japón',          'prefijo' => '81',  'min' => 10, 'max' => 10, 'patron' => null,               'ejemplo' => '9012345678'],
        'CN' => ['nombre' => 'China',          'prefijo' => '86',  'min' => 11, 'max' => 11, 'patron' => '/^1\d{10}$/',      'ejemplo' => '13812345678'],
        'AU' => ['nombre' => 'Australia',      'prefijo' => '61',  'min' => 9,  'max' => 9,  'patron' => '/^4\d{8}$/',       'ejemplo' => '412345678'],
        'OT' => ['nombre' => 'Otro país',      'prefijo' => '',    'min' => 7,  'max' => 15, 'patron' => null,               'ejemplo' => '5551234567'],
    ],
];

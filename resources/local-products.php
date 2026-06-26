<?php

declare(strict_types=1);

/*
 * Bundled sample products for the test-product endpoint's `source=local` path.
 * No network needed — handy for grading offline. The endpoint picks one at
 * random and appends a unique suffix to the name before inserting.
 */
return [
    [
        'name'            => 'Aurora Desk Lamp',
        'description'     => 'Dimmable LED desk lamp with warm/cool modes.',
        'brand'           => 'Lumen',
        'category'        => 'home',
        'priceWithoutVat' => 39.90,
        'vatRate'         => 20,
    ],
    [
        'name'            => 'Trailhead Water Bottle',
        'description'     => 'Insulated 750ml stainless steel bottle.',
        'brand'           => 'Summit',
        'category'        => 'outdoors',
        'priceWithoutVat' => 18.50,
        'vatRate'         => 20,
    ],
    [
        'name'            => 'Mecha Mechanical Keyboard',
        'description'     => 'Hot-swappable 75% keyboard, tactile switches.',
        'brand'           => 'Keyforge',
        'category'        => 'electronics',
        'priceWithoutVat' => 89.00,
        'vatRate'         => 20,
    ],
    [
        'name'            => 'Botanica Ceramic Planter',
        'description'     => 'Matte-glazed planter with drainage tray.',
        'brand'           => 'Terra',
        'category'        => 'home',
        'priceWithoutVat' => 12.00,
        'vatRate'         => 10,
    ],
    [
        'name'            => 'Nimbus Wireless Earbuds',
        'description'     => 'ANC earbuds, 30h battery with case.',
        'brand'           => 'Sonic',
        'category'        => 'electronics',
        'priceWithoutVat' => 64.99,
        'vatRate'         => 20,
    ],
];

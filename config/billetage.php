<?php

// Fichier : config/billetage.php
return [

    // Rubriques pour lesquelles le bouton "Billetage" est affiché
    'rubriques' => ['A20000', 'A20200', 'A20300', 'A20400', 'A20103', 'A20100', 'A20102'],

    // Coupures (valeur => libellé affiché), de la plus grande à la plus petite
    'coupures' => [
        20000 => '20 000 Ar',
        10000 => '10 000 Ar',
        5000  => '5 000 Ar',
        2000  => '2 000 Ar',
        1000  => '1 000 Ar',
        500   => '500 Ar',
        200   => '200 Ar',
        100   => '100 Ar',
        50   => '50 Ar',
        20   => '20 Ar',
        10   => '10 Ar',
        4   => '4 Ar',
        2   => '2 Ar',
        1   => '1 Ar',
    ],
];

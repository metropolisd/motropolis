<?php

return [
    /*
    |--------------------------------------------------------------------------
    | City Grid
    |--------------------------------------------------------------------------
    |
    | The size of the city area ("stadsgebied"), expressed as the number of
    | rows and columns of area cells ("gebiedsdelen").
    |
    */

    'grid' => [
        'rows' => 3,
        'columns' => 4,

        'function_catalog' => [
            'housing' => [
                'name' => 'Wonen',
                'description' => 'Ruimte voor woningen en woonmilieus.',
            ],
            'parks' => [
                'name' => 'Parken',
                'description' => 'Groene ruimte voor recreatie en natuur.',
            ],
            'commercial' => [
                'name' => 'Commercieel',
                'description' => 'Ruimte voor winkels, horeca en dienstverlening.',
            ],
        ],

        'functions' => [
            '1,1' => ['housing', 'parks'],
            '1,2' => ['parks'],
            '1,3' => ['commercial'],
            '2,2' => ['housing', 'commercial'],
            '2,3' => ['parks'],
            '3,4' => ['housing', 'commercial', 'parks'],
        ],
    ],
];

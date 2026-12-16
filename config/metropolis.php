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
                'impact' => [
                    'value' => 3,
                    'category' => 'housing',
                    'explanation' => 'Wonen verbetert de leefbaarheid door nabijheid van voorzieningen en gemeenschap.',
                ],
            ],
            'parks' => [
                'name' => 'Parken',
                'description' => 'Groene ruimte voor recreatie en natuur.',
                'impact' => [
                    'value' => 5,
                    'category' => 'green',
                    'explanation' => 'Groen verlaagt stress en verbetert luchtkwaliteit en biodiversiteit.',
                ],
            ],
            'commercial' => [
                'name' => 'Commercieel',
                'description' => 'Ruimte voor winkels, horeca en dienstverlening.',
                'impact' => [
                    'value' => 2,
                    'category' => 'economy',
                    'explanation' => 'Commerciële functies versterken de lokale economie en voorzieningen.',
                ],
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

    /*
    |--------------------------------------------------------------------------
    | Quality of Life ("leefkwaliteit")
    |--------------------------------------------------------------------------
    |
    | Baseline score and per-area overrides for function impacts. Defaults
    | come from each catalog entry's "impact" block.
    |
    */

    'quality_of_life' => [
        'baseline' => 50,

        'function_impacts' => [],

        'area_function_impacts' => [
            // Dense corner lot: housing has a slightly lower gain than the default.
            '1,1' => [
                'housing' => [
                    'value' => 2,
                    'explanation' => 'Extra woningen op deze hoek dragen iets minder bij door drukte en minder groen.',
                ],
            ],
            // Commercial in row 1 column 3 creates more traffic; trade-off vs. default.
            '1,3' => [
                'commercial' => [
                    'value' => -1,
                    'explanation' => 'Zware verkeersdruk in dit gebied vermindert de leefkwaliteit ondanks economische winst.',
                ],
            ],
        ],
    ],
];

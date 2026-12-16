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
                    'explanation' => 'Bewoners wonen dicht bij voorzieningen en kunnen elkaar makkelijker ontmoeten.',
                    'removal_explanation' => 'Er is hier minder ruimte voor woningen dicht bij voorzieningen en ontmoetingsplekken.',
                ],
            ],
            'parks' => [
                'name' => 'Parken',
                'description' => 'Groene ruimte voor recreatie en natuur.',
                'impact' => [
                    'value' => 5,
                    'category' => 'green',
                    'explanation' => 'Een park biedt ruimte om te ontspannen, verbetert de luchtkwaliteit en trekt planten en dieren aan.',
                    'removal_explanation' => 'Zonder park hebben bewoners minder ruimte om te ontspannen en vervalt het voordeel voor de luchtkwaliteit en de natuur.',
                ],
            ],
            'commercial' => [
                'name' => 'Commercieel',
                'description' => 'Ruimte voor winkels, horeca en dienstverlening.',
                'impact' => [
                    'value' => 2,
                    'category' => 'economy',
                    'explanation' => 'Winkels en horeca zorgen voor werk en brengen voorzieningen dichter bij bewoners.',
                    'removal_explanation' => 'Er is minder ruimte voor lokale winkels en horeca. Dat beperkt de werkgelegenheid en het aanbod in de buurt.',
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
                    'explanation' => 'Extra woningen bieden hier woonruimte dicht bij voorzieningen. Door de drukte en het gebrek aan groen is de winst kleiner dan elders.',
                    'removal_explanation' => 'De buurt verliest woonruimte dicht bij voorzieningen. De afname van de drukte weegt daar niet tegenop.',
                ],
            ],
            // Commercial in row 1 column 3 creates more traffic; trade-off vs. default.
            '1,3' => [
                'commercial' => [
                    'value' => -1,
                    'explanation' => 'Winkels zorgen voor werk, maar het extra verkeer op deze drukke plek weegt zwaarder dan de economische winst.',
                    'removal_explanation' => 'Zonder de winkels neemt de verkeersdruk af. Dat voordeel weegt hier zwaarder dan het verlies aan werkgelegenheid.',
                ],
            ],
        ],
    ],
];

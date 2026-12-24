<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'fr'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'fr'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'marks_types' => [
        'interro1',
        'interro2',
        'interro3',
        'interro4',
        'compo',
        'devoir1',
        'devoir2',
        'examen'
    ],

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    'enseignement_types' => [
        'general' => "Général",
        'profesionnel' => "Professionnel",
        'technique' => "Technique",
        'general-profesionnel' => "Général - Professionnel",
        'general-technique' => "Général - Technique",
        'profesionnel-technique' => "Technique - Professionnel",
        'general-profesionnel-technique' => "Général - Technique - Professionnel",
    ],


    
    'school_types' => [
        'prive' => 'Privé',
        'public' => 'Public',
    ]
    
    ,'genders' => [
        'M' => 'MASCULIN',
        'F' => 'FEMININ',
    ],
    
    'devoirs_types' => [
        'devoir1-devoir2' => 'devoir1-devoir2',
        'devoir-compo' => 'devoir-compo',
    ],
    
    
    'periode_types' => [
        'semestre' => 'Semestre',
        'trimestre' => 'Trimestre'
    ],
    
    'tenant_request_statuses' => [
        'pending' => 'pending',
        'active' => 'active',
        'suspended' => 'suspended',
        'cancelled' => 'cancelled',
        'spam' => 'spam',
    ],

    'levels' => [
        'primaire' => 'primaire',
        'secondaire' => 'secondaire',
        'superieur' => 'superieur',

    ],
    
    'subject_types' => [
        'litteraire' => 'litteraire',
        'scientifique' => 'scientifique',
        'metier' => 'metier',
        'sportive' => 'sportive',
        'informatique' => 'informatique',
        'technique' => 'technique',
        'industrielle' => 'industrielle',
        'culture' => 'culture', 
        'musicale' => 'musicale', 
        'artistique' => 'artistique', 
        'culinaire' => 'culinaire', 
        'mode et vie' => 'mode et vie', 
        'education - morale' => 'education - morale', 
        'droit' => 'droit', 
        'réligion' => 'réligion', 
    ],

    'promotionInGroups' => [
        'Sixième',
        'Cinquième',
        'Quatrième',
        'Troisième',
        'Seconde',
        'Première',
        'Terminale',
        'Première année',
        'Deuxième année',
        'Troisième année',
    ],


    'promotionInGroupsForNewSystem' => [
        'Seconde',
        'Première',
        'Terminale',
    ],

    'promotions_without_filiars_series' => [
        'sixieme',
        'sixième',
        'cinquième',
        'cinquieme',
        'quatrieme',
        'quatrieme',
        'troisième',
        'troisieme',
    ],

   

    





];

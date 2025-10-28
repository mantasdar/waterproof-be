<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI Model Configuration
    |--------------------------------------------------------------------------
    |
    | The AI model to use for product extraction and analysis.
    | Options: gpt-4, gpt-4-turbo, gpt-4o-mini, gpt-3.5-turbo
    |
    */

    'ai_model' => env('SCRAPER_AI_MODEL', 'gpt-4o-mini'),
    'ai_temperature' => env('SCRAPER_AI_TEMPERATURE', 0.1),
    'ai_max_tokens' => env('SCRAPER_AI_MAX_TOKENS', 2000),

    /*
    |--------------------------------------------------------------------------
    | Schedule Times
    |--------------------------------------------------------------------------
    |
    | Configure when the scraper should run automatically.
    | Times are in 24-hour format (HH:MM)
    |
    */

    'schedule_time' => env('SCRAPER_SCHEDULE_TIME', '03:00'),
    'export_time' => env('SCRAPER_EXPORT_TIME', '05:00'),

    /*
    |--------------------------------------------------------------------------
    | Scraping Limits
    |--------------------------------------------------------------------------
    |
    | Configure limits for scraping to avoid overwhelming the system
    | or getting blocked by websites.
    |
    */

    'max_products_per_store' => env('SCRAPER_MAX_PRODUCTS', 100),
    'request_delay_seconds' => env('SCRAPER_REQUEST_DELAY', 2),
    'request_timeout' => env('SCRAPER_REQUEST_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Lithuanian Stores Configuration
    |--------------------------------------------------------------------------
    |
    | Pre-configured Lithuanian stores for scraping waterproof products.
    | Each store can have custom scraper configuration.
    |
    */

    'stores' => [
        [
            'name' => 'Sportland',
            'code' => 'sportland_lt',
            'url' => 'https://www.sportland.lt',
            'country' => 'LT',
            'is_active' => true,
            'scraper_config' => [
                'type' => 'search_results',
                'search_url' => 'https://www.sportland.lt/search?q={keyword}',
                'keywords' => ['nepermirkamas', 'waterproof', 'gore-tex'],
                'max_products' => 50,
            ],
        ],
        [
            'name' => 'Decathlon Lithuania',
            'code' => 'decathlon_lt',
            'url' => 'https://www.decathlon.lt',
            'country' => 'LT',
            'is_active' => true,
            'scraper_config' => [
                'type' => 'search_results',
                'search_url' => 'https://www.decathlon.lt/search?q={keyword}',
                'keywords' => ['nepermirkamas', 'waterproof'],
                'max_products' => 50,
            ],
        ],
        [
            'name' => '220.lv',
            'code' => '220_lv',
            'url' => 'https://www.220.lv',
            'country' => 'LV',
            'is_active' => true,
            'scraper_config' => [
                'type' => 'search_results',
                'search_url' => 'https://www.220.lv/lv/search?q={keyword}',
                'keywords' => ['ūdensizturīgs', 'waterproof'],
                'max_products' => 50,
            ],
        ],
        [
            'name' => 'Varle.lt',
            'code' => 'varle_lt',
            'url' => 'https://www.varle.lt',
            'country' => 'LT',
            'is_active' => true,
            'scraper_config' => [
                'type' => 'search_results',
                'search_url' => 'https://www.varle.lt/paieska/?q={keyword}',
                'keywords' => ['nepermirkamas', 'waterproof'],
                'max_products' => 50,
            ],
        ],
        [
            'name' => 'Pigu.lt',
            'code' => 'pigu_lt',
            'url' => 'https://pigu.lt',
            'country' => 'LT',
            'is_active' => true,
            'scraper_config' => [
                'type' => 'search_results',
                'search_url' => 'https://pigu.lt/lt/search?q={keyword}',
                'keywords' => ['nepermirkamas batai', 'waterproof jacket'],
                'max_products' => 50,
            ],
        ],
        [
            'name' => 'About You Lithuania',
            'code' => 'aboutyou_lt',
            'url' => 'https://www.aboutyou.lt',
            'country' => 'LT',
            'is_active' => true,
            'scraper_config' => [
                'type' => 'search_results',
                'search_url' => 'https://www.aboutyou.lt/paieska?term={keyword}',
                'keywords' => ['nepermirkamas', 'waterproof', 'vandeniui atsparus'],
                'max_products' => 50,
            ],
        ],
        [
            'name' => 'Zalando Lithuania',
            'code' => 'zalando_lt',
            'url' => 'https://www.zalando.lt',
            'country' => 'LT',
            'is_active' => true,
            'scraper_config' => [
                'type' => 'search_results',
                'search_url' => 'https://www.zalando.lt/catalog/?q={keyword}',
                'keywords' => ['waterproof', 'nepermirkamas', 'gore-tex'],
                'max_products' => 50,
            ],
        ],
        [
            'name' => 'Hiatus',
            'code' => 'hiatus_lt',
            'url' => 'https://www.hiatus.lt',
            'country' => 'LT',
            'is_active' => true,
            'scraper_config' => [
                'type' => 'search_results',
                'search_url' => 'https://www.hiatus.lt/search?q={keyword}',
                'keywords' => ['nepermirkamas', 'waterproof', 'vandeniui atsparus'],
                'max_products' => 50,
            ],
        ],
        [
            'name' => 'E. Avalynė',
            'code' => 'eavalyne_lt',
            'url' => 'https://www.eavalyne.lt',
            'country' => 'LT',
            'is_active' => true,
            'scraper_config' => [
                'type' => 'search_results',
                'search_url' => 'https://www.eavalyne.lt/paieska?q={keyword}',
                'keywords' => ['nepermirkamas', 'waterproof', 'vandeniui atsparūs'],
                'max_products' => 50,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Export Settings
    |--------------------------------------------------------------------------
    |
    | Configure JSON export settings
    |
    */

    'export' => [
        'waterproof_only' => env('SCRAPER_EXPORT_WATERPROOF_ONLY', true),
        'in_stock_only' => env('SCRAPER_EXPORT_INSTOCK_ONLY', true),
        'output_path' => env('SCRAPER_EXPORT_PATH', 'public/products.json'),
    ],

];

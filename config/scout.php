<?php

/*
| Scout defaults to Algolia when SCOUT_DRIVER is unset, and the Algolia client
| isn't installed, so saving a property or searching by keyword threw an error.
| Default to the in-app "collection" engine; set SCOUT_DRIVER=meilisearch in
| .env once a Meilisearch server is running.
*/

return [
    'driver' => env('SCOUT_DRIVER', 'collection'),
    'prefix' => env('SCOUT_PREFIX', ''),
    'queue' => env('SCOUT_QUEUE', false),
    'after_commit' => false,
    'chunk' => [
        'searchable' => 500,
        'unsearchable' => 500,
    ],
    'soft_delete' => false,
    'identify' => env('SCOUT_IDENTIFY', false),
    'meilisearch' => [
        'host' => env('MEILISEARCH_HOST', 'http://localhost:7700'),
        'key' => env('MEILISEARCH_KEY'),
        'index-settings' => [],
    ],
];

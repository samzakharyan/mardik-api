<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Username Generation
    |--------------------------------------------------------------------------
    |
    | Usernames are generated at registration as "<slug-of-full-name>_<suffix>".
    | The fallback base is used when the full name has no transliterable
    | characters. Out-of-range values are clamped (see UsernameSettings).
    | Uniqueness is enforced by a unique index on the column.
    |
    */

    'separator' => env('USERNAME_SEPARATOR', '_'),

    'fallback_base' => env('USERNAME_FALLBACK_BASE', 'user'),

    'suffix_length' => (int) env('USERNAME_SUFFIX_LENGTH', 6),

    // Used twice: how many free-name lookups the generator makes, and how many
    // times registration retries when a concurrent insert hits the unique index.
    'max_attempts' => (int) env('USERNAME_MAX_ATTEMPTS', 10),

];

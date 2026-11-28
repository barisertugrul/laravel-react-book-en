<?php

/*
| Overrides for Laravel's English validation messages.
| Laravel merges this file with its built-in lang/en/validation.php,
| so we only list the messages we want to reword.
| Full list: run php artisan lang:publish and open lang/en/validation.php
*/

return [
    'url' => 'The :attribute must be a valid address (start with https://).',

    // How field names appear in messages
    'attributes' => [
        'full_name' => 'full name',
        'slug' => 'card address',
        'title' => 'job title',
        'bio' => 'about text',
        'avatar' => 'photo',
    ],
];

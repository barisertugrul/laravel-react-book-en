<?php

/*
| Overrides for Laravel's English validation messages (see Chapter 2).
| Only the field names change here, so that "customer_phone" reads as "phone".
*/

return [
    'attributes' => [
        'service_id' => 'service',
        'customer_name' => 'name',
        'customer_email' => 'email',
        'customer_phone' => 'phone',
    ],
];

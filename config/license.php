<?php

return [
    /*
    |--------------------------------------------------------------------------
    | License / Purchase Code Secret
    |--------------------------------------------------------------------------
    | This secret is used to sign and verify DTEX purchase codes.
    | Change it to a long random string and NEVER share it.
    | All codes generated with this secret will only verify against the same secret.
    |
    | Generate a secret: php -r "echo bin2hex(random_bytes(32));"
    */
    'secret' => env('LICENSE_SECRET', 'dtex-change-this-to-a-long-random-secret-key-2024'),
];

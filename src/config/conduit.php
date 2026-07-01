<?php

return [

    // Absolute path to the Unix domain socket shared with conduit-echo
    'socket_path' => env('CONDUIT_SOCKET_PATH', '/home/akvvvoci/laravel.sock'),

    // Shared HMAC-SHA256 secret for message signing (null = unsigned)
    'secret' => env('CONDUIT_SECRET', null),

    // Socket connect and write timeout in seconds
    'timeout' => env('CONDUIT_TIMEOUT', 2),

];

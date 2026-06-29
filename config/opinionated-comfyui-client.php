<?php

// config for Molbal/ComfyClient
return [
    'server_address' => env('COMFYUI_SERVER_ADDRESS', 'localhost:8188'),
    'client_id' => env('COMFYUI_CLIENT_ID', null),
    'username' => env('COMFYUI_USERNAME', null),
    'password' => env('COMFYUI_PASSWORD', ''),
    'ws_max_size' => env('COMFYUI_WS_MAX_SIZE', null),
];

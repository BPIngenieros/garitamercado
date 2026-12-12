<?php

return [
    'enabled' => env('SYSTEM_UPDATE_ENABLED', false),
    'git' => env('SYSTEM_UPDATE_GIT', 'git'),
    'composer' => env('SYSTEM_UPDATE_COMPOSER', 'composer'),
    'npm' => env('SYSTEM_UPDATE_NPM', 'npm'),
    'node' => env('SYSTEM_UPDATE_NODE', 'node'),
];

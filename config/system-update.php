<?php

return [
    'enabled' => env('SYSTEM_UPDATE_ENABLED', false),
    'cloudpanel' => env('SYSTEM_UPDATE_CLOUDPANEL', false),
    'clpctl' => env('SYSTEM_UPDATE_CLPCTL', 'clpctl'),
    'git' => env('SYSTEM_UPDATE_GIT', 'git'),
    'composer' => env('SYSTEM_UPDATE_COMPOSER', 'composer'),
    'npm' => env('SYSTEM_UPDATE_NPM', 'npm'),
    'node' => env('SYSTEM_UPDATE_NODE', 'node'),
];

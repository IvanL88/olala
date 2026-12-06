<?php

return [
    'enabled' => filter_var(env('CHRISTMAS_THEME_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'start' => env('CHRISTMAS_THEME_START', '2026-12-01'),
    'end' => env('CHRISTMAS_THEME_END', '2026-12-31'),
];

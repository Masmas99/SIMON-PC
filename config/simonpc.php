<?php

return [
    'app_name' => env('EDMMS_APP_NAME', 'Sistem Informasi Monitoring PC'),
    'short_name' => env('EDMMS_SHORT_NAME', 'SIMON-PC'),
    'version' => env('EDMMS_VERSION', '1.4.11'),

    'agent_master_key' => env('EDMMS_AGENT_MASTER_KEY', ''),

    'agent' => [
        'python_exe' => env('EDMMS_AGENT_PYTHON_EXE', 'python'),
        'script_path' => env('EDMMS_AGENT_SCRIPT_PATH', 'C:\\SIMON-PC\\agent\\agent.py'),
    ],

    'auth' => [
        'max_login_attempts' => (int) env('EDMMS_MAX_LOGIN_ATTEMPTS', 5),
        'lockout_minutes' => (int) env('EDMMS_LOGIN_LOCKOUT_MINUTES', 15),
    ],

    'thresholds' => [
        'offline_seconds' => (int) env('EDMMS_OFFLINE_THRESHOLD_SECONDS', 20),
        'cpu_high' => (float) env('EDMMS_THRESHOLD_CPU_HIGH', 90),
        'ram_high' => (float) env('EDMMS_THRESHOLD_RAM_HIGH', 90),
        'disk_full' => (float) env('EDMMS_THRESHOLD_DISK_FULL', 90),
        'temperature_high' => (float) env('EDMMS_THRESHOLD_TEMPERATURE_HIGH', 75),
        'internet_speed_low' => (float) env('EDMMS_THRESHOLD_INTERNET_SPEED_LOW', 1),
    ],

    'screenshots' => [
        'path' => storage_path('app/private/screenshots'),
        'relative_dir' => 'screenshots',
        'max_size' => 5 * 1024 * 1024,
    ],

    'features' => [
        'wake_on_lan' => (bool) env('SIMONPC_WOL_ENABLED', false),
    ],
];

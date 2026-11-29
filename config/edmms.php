<?php

return [
    'app_name' => env('EDMMS_APP_NAME', 'Sistem Informasi Monitoring PC'),
    'short_name' => env('EDMMS_SHORT_NAME', 'SIMON-PC'),
    'version' => env('EDMMS_VERSION', '1.0.0'),

    'agent_master_key' => env('EDMMS_AGENT_MASTER_KEY', 'b699b63319cb4e118bbc4794acfe51f992a235b8'),

    'agent' => [
        'python_exe' => env('EDMMS_AGENT_PYTHON_EXE', 'C:\\Python314\\python.exe'),
        'script_path' => env('EDMMS_AGENT_SCRIPT_PATH', 'C:\\SIMON-PC\\agent\\agent.py'),
    ],

    'auth' => [
        'max_login_attempts' => (int) env('EDMMS_MAX_LOGIN_ATTEMPTS', 5),
        'lockout_minutes' => (int) env('EDMMS_LOGIN_LOCKOUT_MINUTES', 15),
    ],

    'thresholds' => [
        'offline_seconds' => (int) env('EDMMS_OFFLINE_THRESHOLD_SECONDS', 60),
        'cpu_high' => (float) env('EDMMS_THRESHOLD_CPU_HIGH', 90),
        'ram_high' => (float) env('EDMMS_THRESHOLD_RAM_HIGH', 90),
        'disk_full' => (float) env('EDMMS_THRESHOLD_DISK_FULL', 90),
        'temperature_high' => (float) env('EDMMS_THRESHOLD_TEMPERATURE_HIGH', 75),
        'internet_speed_low' => (float) env('EDMMS_THRESHOLD_INTERNET_SPEED_LOW', 1),
    ],

    'screenshots' => [
        'path' => public_path('assets/uploads/screenshots'),
        'relative_dir' => 'assets/uploads/screenshots',
        'max_size' => 5 * 1024 * 1024,
    ],
];

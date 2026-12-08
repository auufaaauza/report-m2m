<?php

return [
    'default_admin' => [
        'name' => env('ADMIN_SEED_NAME', 'Administrator'),
        'email' => env('ADMIN_SEED_EMAIL', 'admin@example.local'),
        'password' => env('ADMIN_SEED_PASSWORD'),
    ],

    'additional_admin' => [
        'name' => env('ADMIN_SEED_SECOND_NAME', 'Administrator Kedua'),
        'email' => env('ADMIN_SEED_SECOND_EMAIL'),
        'password' => env('ADMIN_SEED_SECOND_PASSWORD'),
    ],

    'sla_goal_percent' => (float) env('TICKET_SLA_GOAL_PERCENT', 99.0),

    'excel_template_path' => storage_path('app/templates/report-template.xlsx'),
];


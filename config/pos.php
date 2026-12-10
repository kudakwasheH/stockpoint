<?php

return [
    'currencies' => ['USD', 'ZWG', 'ZAR', 'BWP', 'ZMW', 'KES', 'NGN', 'GBP', 'EUR'],

    /*
     * Role => permission list. The owner holds '*', which means every permission.
     * Resolved through Gate::before, so routes use `can:<permission>`.
     */
    'roles' => [
        'owner' => ['*'],
        'manager' => [
            'dashboard.view', 'analytics.view', 'reports.export', 'staff.view', 'staff.manage', 'branches.manage',
            'products.view', 'products.manage', 'stock.view', 'stock.adjust', 'stock.transfer',
            'purchases.view', 'purchases.manage', 'purchases.receive', 'suppliers.manage', 'customers.manage',
            'pos.use', 'sales.view', 'sales.view_all', 'sales.void', 'sales.discount_unlimited',
            'register.use', 'register.view_all', 'audit.view',
        ],
        'cashier' => ['pos.use', 'sales.view', 'register.use'],
        'stock_clerk' => [
            'products.view', 'products.manage', 'stock.view', 'stock.adjust', 'stock.transfer',
            'purchases.view', 'purchases.receive',
        ],
    ],

    'permissions' => [
        'dashboard.view', 'analytics.view', 'reports.export', 'staff.view', 'staff.manage', 'branches.manage',
        'products.view', 'products.manage', 'stock.view', 'stock.adjust', 'stock.transfer',
        'purchases.view', 'purchases.manage', 'purchases.receive', 'suppliers.manage', 'customers.manage',
        'pos.use', 'sales.view', 'sales.view_all', 'sales.void', 'sales.discount_unlimited',
        'register.use', 'register.view_all', 'audit.view', 'shop.manage',
    ],

    'cashier_discount_limit_percent' => (int) env('POS_DISCOUNT_LIMIT', 10),

    'allow_negative_stock' => (bool) env('POS_ALLOW_NEGATIVE_STOCK', false),

    'inventory' => [
        'velocity_days' => 30,
        'safety_stock_days' => 3,
        'default_lead_time_days' => 7,
        'order_cover_days' => 14,
        'dead_stock_days' => (int) env('POS_DEAD_STOCK_DAYS', 60),
    ],

    'dashboard_cache_seconds' => (int) env('POS_DASHBOARD_CACHE_SECONDS', 60),

    /* CSV exports are queued once the selected period holds more sales than this. */
    'export_queue_threshold' => (int) env('POS_EXPORT_QUEUE_THRESHOLD', 20000),

    'export_disk' => env('POS_EXPORT_DISK', 'local'),
];

<?php

/*
 | Matriks hak akses (RBAC sederhana).
 | Owner memakai '*' (semua izin). Role lain: daftar izin eksplisit.
 | Izin didaftarkan sebagai Gate di AppServiceProvider dan dipakai lewat
 | middleware `can:<izin>`, @can, atau Gate::authorize().
 */
return [

    'all' => [
        'master.view', 'master.manage',
        'customers.view', 'customers.manage',
        'orders.view', 'orders.create', 'orders.cancel',
        'orders.handover', 'orders.handover_unpaid',
        'production.view', 'production.update',
        'payments.view', 'payments.create', 'cash.manage',
        'reports.view', 'reports.full', 'reports.export',
        'complaints.view', 'complaints.manage',
        'users.manage', 'audit.view',
    ],

    'roles' => [
        'owner' => ['*'],

        'admin_cabang' => [
            'master.view', 'customers.view', 'customers.manage',
            'orders.view', 'orders.create', 'orders.cancel',
            'orders.handover', 'orders.handover_unpaid',
            'production.view', 'production.update',
            'payments.view', 'payments.create', 'cash.manage',
            'reports.view', 'reports.full', 'reports.export',
            'complaints.view', 'complaints.manage',
            'audit.view',
        ],

        'kasir' => [
            'master.view', 'customers.view', 'customers.manage',
            'orders.view', 'orders.create', 'orders.handover',
            'production.view',
            'payments.view', 'payments.create', 'cash.manage',
            'reports.view',
            'complaints.view',
        ],

        'operator' => [
            'orders.view', 'production.view', 'production.update',
        ],

        'keuangan' => [
            'master.view', 'customers.view',
            'orders.view',
            'payments.view', 'payments.create', 'cash.manage',
            'reports.view', 'reports.full', 'reports.export',
        ],
    ],
];

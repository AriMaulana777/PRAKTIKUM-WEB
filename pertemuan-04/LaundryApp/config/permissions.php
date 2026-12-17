<?php

/*
 | Matriks hak akses (RBAC sederhana).
 | Owner memakai '*' (semua izin). Role lain: daftar izin eksplisit.
 | Modul Pertemuan 2: master data hanya owner/admin_cabang; pelanggan boleh semua role.
 | Izin didaftarkan sebagai Gate di AppServiceProvider dan dipakai lewat
 | middleware `can:<izin>`, @can, atau Gate::authorize().
 */
return [

    'all' => [
        'master.view', 'master.manage', 'branches.manage',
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
            'master.view', 'master.manage', 'customers.view', 'customers.manage',
            'orders.view', 'orders.create', 'orders.cancel',
            'orders.handover', 'orders.handover_unpaid',
            'production.view', 'production.update',
            'payments.view', 'payments.create', 'cash.manage',
            'reports.view', 'reports.full', 'reports.export',
            'complaints.view', 'complaints.manage',
            'audit.view',
        ],

        'kasir' => [
            'customers.view', 'customers.manage',
            'orders.view', 'orders.create', 'orders.handover',
            'production.view', 'production.update',
            'payments.view', 'payments.create', 'cash.manage',
            'reports.view',
            'complaints.view',
        ],

        'operator' => [
            'customers.view', 'customers.manage',
            'orders.view', 'production.view', 'production.update',
        ],

        'keuangan' => [
            'customers.view', 'customers.manage',
            'orders.view',
            'payments.view', 'payments.create', 'cash.manage',
            'reports.view', 'reports.full', 'reports.export',
        ],
    ],
];

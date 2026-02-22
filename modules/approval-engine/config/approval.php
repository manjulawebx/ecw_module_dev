<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Approval Engine Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the Central Approval Engine module.
    |
    */

    'api_prefix' => 'api/approval',

    'api_middleware' => ['api'],

    /*
    |--------------------------------------------------------------------------
    | HRM Resolver
    |--------------------------------------------------------------------------
    |
    | The approval engine resolves users from ROLE and DEPARTMENT targets via
    | an HRM resolver. Bind your HRM API implementation here. For local
    | testing, the StubHrmResolver returns configurable test users.
    |
    */

    'hrm_resolver' => \ApprovalEngine\Services\StubHrmResolver::class,

    'stub_users' => [
        'roles' => [
            'MANAGER' => [2],
            'FINANCE_APPROVER' => [2, 3],
            'DIRECTOR' => [3],
            'PRODUCTION_MANAGER' => [4],
            'SALES_MANAGER' => [5]
        ],
        'departments' => [
            'FIN' => [2, 3],
            'OPS' => [2],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Document Hash Fields
    |--------------------------------------------------------------------------
    |
    | Per-module list of payload fields used to compute document_hash for
    | re-approval detection. Key = "module.document_type", value = field names.
    | Default used when no specific mapping exists.
    |
    */

    'hash_fields' => [
        'default' => ['amount', 'department_code', 'priority'],
    ],

];

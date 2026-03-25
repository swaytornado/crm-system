<?php

return [

    'models' => [

        /*
         * When using the "team" feature enabled permissions, you need to specify the
         * your own team model.
         */
        'permission' => Spatie\Permission\Models\Permission::class,

        'role' => Spatie\Permission\Models\Role::class,
    ],

    'table_names' => [

        'roles' => 'roles',

        'permissions' => 'permissions',

        'model_has_permissions' => 'model_has_permissions',

        'model_has_roles' => 'model_has_roles',

        'role_has_permissions' => 'role_has_permissions',
    ],

    'column_names' => [

        'model_morph_key' => 'model_id',
    ],

    'display_permission_in_super_admin_section' => true,

    'display_role_in_super_admin_section' => true,

    'enable_wildcard_permission' => false,

    'cache' => [

        'expiration_time' => \DateInterval::createFromDateString('24 hours'),

        'key' => 'spatie.permission.cache',

        'store' => 'default',
    ],

    'super_admin' => [
        'name' => 'super admin',
    ],

    'team_developer' => [

        'name' => 'team developer',

        'create_own_team' => true,

        'available_teams' => null,
    ],

    'permission_prefix' => '',
];

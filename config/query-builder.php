<?php

return [

    'allowed_filters' => [
        // Define filters here, e.g.:
        // Spatie\QueryBuilder\AllowedFilter::partial('name'),
        // Spatie\QueryBuilder\AllowedFilter::exact('status'),
    ],

    'allowed_includes' => [
        // e.g., 'owner', 'company', 'contacts'
    ],

    'allowed_sorts' => [
        // e.g., 'id', 'name', '-created_at'
    ],

    'default_sorts' => [
        // 'created_at' => 'desc',
    ],

    'parameters' => [
        'filter' => 'filter',
        'include' => 'include',
        'sort' => 'sort',
        'fields' => 'fields',
        'page' => 'page',
        'per_page' => 'per_page',
    ],

    'allow_empty_includes' => false,

    'max_pagination_per_page' => 100,

];

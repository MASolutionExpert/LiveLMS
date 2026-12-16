<?php

// Keep this file in sync with config/packages/doctrine_migrations.yaml.
return [
    'table_storage' => [
        'table_name' => 'version',
        'version_column_name' => 'version',
        'version_column_length' => 255,
        'executed_at_column_name' => 'executed_at',
        'execution_time_column_name' => 'execution_time',
    ],
    'migrations_paths' => [
        'Chamilo\\CoreBundle\\Migrations\\Schema\\V310' => '../../../src/CoreBundle/Migrations/Schema/V310',
        'Chamilo\\CoreBundle\\Migrations\\Schema\\V320' => '../../../src/CoreBundle/Migrations/Schema/V320',
    ],
    'all_or_nothing' => false,
    'check_database_platform' => true,
];

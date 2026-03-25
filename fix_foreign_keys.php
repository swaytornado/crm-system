<?php

// Auto-fix foreign keys in migrations
$files = [
    '2025_03_22_000005_create_deals_table.php' => [
        'constrained()' => 'constrained(\'contacts\')',
        'contact_id' => 'contact_id',
        'company_id' => 'company_id',
        'pipeline_id' => 'pipeline_id',
        'stage_id' => 'stage_id',
        'assigned_to' => 'assigned_to',
        'created_by' => 'created_by',
    ],
    // Add other files if needed
];

// For now manually fix the obvious ones
$dealsFile = 'database/migrations/2025_03_22_000005_create_deals_table.php';
$content = file_get_contents($dealsFile);
$content = str_replace(
    ['->constrained()', '->constrained(\'pipeline_stages\')'],
    [
        '->constrained(\'contacts\')',
        '->constrained(\'pipelines\')'
    ],
    $content
);
// Also fix company_id and pipeline_id and stage_id to use explicit table names
$content = preg_replace_callback(
    '/\$table->foreignId\(\'contact_id\'\)(->nullable\(\))?->constrained\(\)/',
    fn($m) => "\$table->foreignId('contact_id')->nullable()->constrained('contacts')",
    $content
);
$content = preg_replace_callback(
    '/\$table->foreignId\(\'company_id\'\)(->nullable\(\))?->constrained\(\)/',
    fn($m) => "\$table->foreignId('company_id')->nullable()->constrained('companies')",
    $content
);
$content = preg_replace_callback(
    '/\$table->foreignId\(\'pipeline_id\'\)(->nullable\(\))?->constrained\([^)]*\)/',
    fn($m) => "\$table->foreignId('pipeline_id')->nullable()->constrained('pipelines')",
    $content
);
$content = preg_replace_callback(
    '/\$table->foreignId\(\'stage_id\'\)(->nullable\(\))?->constrained\([^)]*\)/',
    fn($m) => "\$table->foreignId('stage_id')->nullable()->constrained('pipeline_stages')",
    $content
);
file_put_contents($dealsFile, $content);
echo "Fixed $dealsFile\n";

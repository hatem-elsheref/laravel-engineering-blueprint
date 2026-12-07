<?php

use Best\Blueprint\Schema\EntitySchemaLoader;
use Best\Blueprint\Schema\SchemaException;
use Best\Blueprint\Support\Modules;

/**
 * Every schema string that ends up in generated PHP or SQL is checked first: a schema file must never be
 * able to inject code, write outside the module, or produce PHP that does not parse.
 */
function loadSchemaYaml(string $yaml): array
{
    config()->set('blueprint.profile', 'modular');
    config()->set('blueprint.module_path', 'app/Modules');

    $path = sys_get_temp_dir().'/leb-schema-'.uniqid('', true).'.yaml';
    file_put_contents($path, $yaml);

    try {
        return (new EntitySchemaLoader)->load($path, 'Orders', 'Order', new Modules);
    } finally {
        @unlink($path);
    }
}

it('refuses unsafe or invalid schema strings', function (string $yaml, string $message): void {
    expect(fn () => loadSchemaYaml($yaml))->toThrow(SchemaException::class, $message);
})->with([
    'code in a field name' => ["fields:\n  - name: \"x'); system('id'); //\"\n", 'must start with a letter'],
    'field name starting with a digit' => ["fields:\n  - name: 2fa\n", 'must start with a letter'],
    'reserved field name' => ["fields:\n  - name: this\n", 'is reserved'],
    'duplicate field' => ["fields:\n  - name: title\n  - name: title\n", 'listed twice'],
    'duplicate field via case' => ["fields:\n  - name: unitPrice\n  - name: unit_price\n", 'listed twice'],
    'code in a filter query' => ["fields:\n  - name: title\nfilters:\n  - column: title\n    query: \"q') || system('id') || ('\"\n", 'filter index 0: query'],
    'code in a between filter' => ["fields:\n  - name: total\n    type: int\nfilters:\n  - column: total\n    type: between\n    query_min: \"a'b\"\n", 'query_min'],
    'code in references' => ["fields:\n  - name: customerId\n    type: foreignId\n    references: \"users'); drop\"\n", 'references'],
    'unknown onDelete' => ["fields:\n  - name: customerId\n    type: foreignId\n    references: users\n    onDelete: \"cascade'); //\"\n", 'onDelete must be one of'],
    'invalid related model' => ["fields:\n  - name: customerId\n    type: foreignId\n    references: users\n    model: \"Foo'Bar\"\n", 'invalid related model name'],
    'enum path traversal' => ["fields:\n  - name: status\n    type: enum\n    enum: ../Models/Order\n    cases: [a]\n", 'must be a StudlyCase class name'],
    'two fields, one enum class' => ["fields:\n  - name: status\n    type: enum\n    enum: State\n    cases: [a]\n  - name: phase\n    type: enum\n    enum: State\n    cases: [b]\n", 'same enum class'],
    'code in a scope name' => ["fields:\n  - name: title\nscopes:\n  - name: \"x(){} function y\"\n    column: title\n    equals: a\n", 'scope'],
    'code in a relation foreign key' => ["fields:\n  - name: title\nrelations:\n  - type: hasMany\n    name: items\n    model: OrderItem\n    foreignKey: \"order_id'); //\"\n", 'foreignKey'],
    'code in an index column' => ["fields:\n  - name: title\nindexes:\n  - \"title'); //\"\n", 'indexes column'],
]);

it('accepts the documented onDelete values', function (string $onDelete, string $expected): void {
    [$fields] = loadSchemaYaml("fields:\n  - name: customerId\n    type: foreignId\n    references: users\n    model: User\n    onDelete: {$onDelete}\n");

    expect($fields[0]->onDelete)->toBe($expected);
})->with([
    ['restrict', 'restrict'],
    ['cascade', 'cascade'],
    ['"set null"', 'set null'],
    ['"no action"', 'no action'],
    ['CASCADE', 'cascade'],
]);

it('imports related models from other modules in the configured namespace', function (): void {
    config()->set('blueprint.profile', 'modular');
    config()->set('blueprint.module_path', 'app/Domain');

    $path = sys_get_temp_dir().'/leb-schema-'.uniqid('', true).'.yaml';
    file_put_contents($path, "fields:\n  - name: customerId\n    type: foreignId\n    references: customers\n    model: Crm.Customer\nrelations:\n  - type: hasMany\n    name: items\n    model: Billing.OrderItem\n  - type: hasMany\n    name: notes\n    model: OrderNote\n");

    try {
        [, $meta] = (new EntitySchemaLoader)->load($path, 'Orders', 'Order', new Modules);
    } finally {
        @unlink($path);
    }

    // OrderNote shares the model's namespace, so Pint would flag its import as unused.
    expect($meta->modelImports)->toContain('App\\Domain\\Crm\\Models\\Customer')
        ->and($meta->modelImports)->toContain('App\\Domain\\Billing\\Models\\OrderItem')
        ->and(implode(',', $meta->modelImports))->not->toContain('OrderNote')->not->toContain('App\\Modules');
});

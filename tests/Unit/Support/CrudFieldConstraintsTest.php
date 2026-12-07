<?php

use Best\Blueprint\Support\CrudField;

it('applies string min max and unique rules', function (): void {
    $field = new CrudField(
        property: 'name',
        column: 'name',
        type: 'string',
        nullable: false,
        import: null,
        validationMin: 2,
        validationMax: 120,
        columnUnique: true,
    );

    expect($field->migration())->toBe("\$table->string('name')->unique()")
        ->and($field->rules(false, 'orders', 'order'))->toBe([
            'required', 'string', 'max:120', 'min:2', 'unique:orders,name',
        ])
        ->and($field->rules(true, 'orders', 'order'))->toContain(
            "Rule::unique('orders', 'name')->ignore(\$this->route('order'))",
        );
});

it('applies regex on string fields', function (): void {
    $field = new CrudField(
        property: 'code',
        column: 'code',
        type: 'string',
        nullable: false,
        import: null,
        validationRegex: '^[A-Z0-9]+$',
    );

    expect($field->rules())->toContain('regex:/^[A-Z0-9]+$/');
});

it('applies schema default to migration and factory', function (): void {
    $field = new CrudField(
        property: 'quantity',
        column: 'quantity',
        type: 'int',
        nullable: false,
        import: null,
        schemaDefault: 1,
        hasSchemaDefault: true,
    );

    expect($field->migration())->toBe("\$table->integer('quantity')->default(1)")
        ->and($field->factory())->toBe('1');
});

it('applies collection cast override', function (): void {
    $field = new CrudField(
        property: 'tags',
        column: 'tags',
        type: 'array',
        nullable: false,
        import: null,
        castOverride: 'collection',
    );

    expect($field->castLine())->toBe("'tags' => 'collection'");
});

it('escapes an unescaped slash in a regex and leaves an escaped one alone', function (): void {
    $make = fn (string $regex) => new CrudField(
        property: 'code',
        column: 'code',
        type: 'string',
        nullable: false,
        import: null,
        validationRegex: $regex,
    );

    expect($make('^a/b$')->rules())->toContain('regex:/^a\/b$/')
        ->and($make('^a\/b$')->rules())->toContain('regex:/^a\/b$/')
        ->and($make('^a\\\\/b$')->rules())->toContain('regex:/^a\\\\\/b$/');
});

it('puts unique, default and nullable before the foreign key constraint', function (): void {
    $field = new CrudField(
        property: 'customerId',
        column: 'customer_id',
        type: '?int',
        nullable: true,
        import: null,
        extendedKind: 'foreignId',
        referencesTable: 'customers',
        onDelete: 'cascade',
        columnUnique: true,
    );

    // Modifiers after constrained() land on the ForeignKeyDefinition and are silently ignored.
    expect($field->migration())->toBe("\$table->foreignId('customer_id')->unique()->nullable()->constrained('customers')->onDelete('cascade')");
});

it('escapes string and json defaults without mangling double quotes', function (): void {
    $text = new CrudField(property: 'greeting', column: 'greeting', type: 'string', nullable: false, import: null, hasSchemaDefault: true, schemaDefault: 'say "hi" it\'s me');
    $json = new CrudField(property: 'tags', column: 'tags', type: 'array', nullable: false, import: null, hasSchemaDefault: true, schemaDefault: ['a']);

    expect($text->migration())->toBe("\$table->string('greeting')->default('say \"hi\" it\\'s me')")
        ->and($json->migration())->toBe("\$table->json('tags')->default('[\"a\"]')");
});

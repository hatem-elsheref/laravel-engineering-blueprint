<?php

use Best\Blueprint\Console\MakeCrudCommand;
use Best\Blueprint\Support\CrudField;
use Best\Blueprint\Support\CrudNames;

function generatedRules(array $fields): string
{
    $command = (new ReflectionClass(MakeCrudCommand::class))->newInstanceWithoutConstructor();
    $names = CrudNames::for('Product', 'Catalog', 'App\\Modules\\Catalog', 'app/Modules/Catalog');

    return (new ReflectionMethod($command, 'rules'))->invoke($command, $fields, $names, false);
}

it('writes a regex that contains a quote as valid PHP', function (): void {
    $field = new CrudField(
        property: 'code',
        column: 'code',
        type: 'string',
        nullable: false,
        import: null,
        validationRegex: "^[a-z]+'s$",
    );

    $rules = eval("return [\n".generatedRules([$field])."];");

    expect($rules['code'])->toContain("regex:/^[a-z]+'s$/");
});

it('keeps a slash the schema author already escaped', function (): void {
    $field = new CrudField(
        property: 'path',
        column: 'path',
        type: 'string',
        nullable: false,
        import: null,
        validationRegex: '^a\/b$',
    );

    $rules = eval("return [\n".generatedRules([$field])."];");

    expect($rules['path'])->toContain('regex:/^a\/b$/');
});

it('writes custom rule classes as objects, not strings', function (): void {
    $field = new CrudField(
        property: 'code',
        column: 'code',
        type: 'string',
        nullable: false,
        import: null,
        customRuleClasses: ['App\\Rules\\CorporateCode'],
    );

    $generated = generatedRules([$field]);

    expect($generated)->toContain(', new \\App\\Rules\\CorporateCode()')
        ->and($generated)->not->toContain("'new \\App");
});

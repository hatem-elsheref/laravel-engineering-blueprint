<?php

use Best\Blueprint\Tenancy\TenantImport;
use Symfony\Component\Process\Process;

const STANCL_TENANT_IMPORT = "use Stancl\\Tenancy\\Database\\Models\\Tenant;\n";

function lintsAsPhp(string $source): bool
{
    $file = tempnam(sys_get_temp_dir(), 'leb-tenancy').'.php';
    file_put_contents($file, $source);
    $lint = new Process([PHP_BINARY, '-l', $file]);
    $lint->run();
    unlink($file);

    return $lint->isSuccessful();
}

it('puts the app tenant before the first import that sorts after it', function () {
    $config = "<?php\n\ndeclare(strict_types=1);\n\nuse Stancl\\Tenancy\\Database\\Models\\Domain;\n".STANCL_TENANT_IMPORT."\nreturn ['tenant_model' => Tenant::class];\n";

    expect(TenantImport::swap($config, STANCL_TENANT_IMPORT))
        ->toBe("<?php\n\ndeclare(strict_types=1);\n\nuse App\\Models\\Tenant;\nuse Stancl\\Tenancy\\Database\\Models\\Domain;\n\nreturn ['tenant_model' => Tenant::class];\n");
});

it('puts the app tenant after the last import when every import sorts before it', function () {
    $config = "<?php\n\ndeclare(strict_types=1);\n\nuse Acme\\Domain;\n".STANCL_TENANT_IMPORT."\nreturn ['tenant_model' => Tenant::class];\n";
    $swapped = TenantImport::swap($config, STANCL_TENANT_IMPORT);

    expect($swapped)->toBe("<?php\n\ndeclare(strict_types=1);\n\nuse Acme\\Domain;\nuse App\\Models\\Tenant;\n\nreturn ['tenant_model' => Tenant::class];\n")
        ->and(lintsAsPhp($swapped))->toBeTrue();
});

it('puts the app tenant after declare() when there is no other import', function () {
    $config = "<?php\n\ndeclare(strict_types=1);\n\n".STANCL_TENANT_IMPORT."\nreturn ['tenant_model' => Tenant::class];\n";
    $swapped = TenantImport::swap($config, STANCL_TENANT_IMPORT);

    expect($swapped)->toBe("<?php\n\ndeclare(strict_types=1);\n\nuse App\\Models\\Tenant;\n\nreturn ['tenant_model' => Tenant::class];\n")
        ->and(lintsAsPhp($swapped))->toBeTrue();
});

it('puts the app tenant after the open tag without declare() or imports', function () {
    $config = "<?php\n\n".STANCL_TENANT_IMPORT."\nreturn ['tenant_model' => Tenant::class];\n";

    expect(TenantImport::swap($config, STANCL_TENANT_IMPORT))
        ->toBe("<?php\n\nuse App\\Models\\Tenant;\n\nreturn ['tenant_model' => Tenant::class];\n");
});

<?php

use Best\Blueprint\Tenancy\PublishedFiles;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

afterEach(function () {
    File::delete(config_path('tenancy.php'));
});

it('runs nothing when tenancy:install published nothing new', function () {
    File::put(config_path('tenancy.php'), "<?php\n\nreturn [];\n");
    Process::fake();

    expect(PublishedFiles::format(PublishedFiles::existing()))->toBe([]);

    Process::assertDidntRun(fn (PendingProcess $process): bool => true);
});

it('formats only the files that are new since the snapshot', function () {
    $before = PublishedFiles::existing();
    File::put(config_path('tenancy.php'), "<?php\n\nreturn [];\n");
    Process::fake();

    expect(PublishedFiles::format($before))->toBe(['formatted the stancl/tenancy files with Pint']);

    Process::assertRan(fn (PendingProcess $process): bool => $process->command === ['vendor/bin/pint', 'config/tenancy.php']);
});

<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Best\Blueprint\Support\EnvFile;
use Illuminate\Filesystem\Filesystem;

final class CorsSetup
{
    public function __construct(
        private readonly Filesystem $files,
        private readonly string $root,
        private readonly ProjectFiles $project,
    ) {}

    /**
     * Writes config/cors.php. Without web URLs no origin is allowed and the env files are left alone.
     *
     * @return list<string>
     */
    public function run(GovernanceAnswers $answers): array
    {
        $lines = [];
        $env = new EnvFile($this->files);

        foreach ($answers->webUrls === [] ? [] : ['.env', '.env.example'] as $file) {
            foreach ($env->merge($this->root.'/'.$file, ['CORS_ALLOWED_ORIGINS' => $answers->corsOrigins()]) as $line) {
                $lines[] = str_starts_with($line, 'added ') ? "{$line} to {$file}" : $line;
            }
        }

        $credentials = $answers->credentials() ? 'true' : 'false';
        $cors = str_replace(
            "'supports_credentials' => false,",
            "'supports_credentials' => {$credentials},",
            KitTemplate::source('checks/cors.php'),
        );

        $lines[] = $this->project->foreign('config/cors.php', $cors)
            ? "edit by hand: config/cors.php (paths api/*, sanctum/csrf-cookie; origins from CORS_ALLOWED_ORIGINS; supports_credentials {$credentials})"
            : $this->project->put('config/cors.php', $cors);

        return $lines;
    }
}

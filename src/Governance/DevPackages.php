<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Closure;
use Composer\InstalledVersions;

final class DevPackages
{
    public const MISSING = 'Governance needs dev packages. Run: composer require --dev larastan/larastan:^3 pestphp/pest:^4';

    /** @param (Closure(string): bool)|null $installed Composer's lookup unless given */
    public function __construct(private readonly ?Closure $installed = null) {}

    public function missing(): bool
    {
        $installed = $this->installed ?? fn (string $package): bool => InstalledVersions::isInstalled($package);

        return ! $installed('larastan/larastan') || ! $installed('pestphp/pest');
    }
}

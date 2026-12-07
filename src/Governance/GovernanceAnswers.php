<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use InvalidArgumentException;

final class GovernanceAnswers
{
    public const FRONTENDS = ['blade', 'api'];

    /**
     * @param  list<Agent>  $agents
     * @param  list<string>  $webUrls
     */
    private function __construct(
        public readonly array $agents,
        public readonly string $frontend,
        public readonly array $webUrls,
        public readonly bool $gitHooks,
    ) {}

    /**
     * @param  list<string>  $agents
     * @param  list<string>  $webUrls
     */
    public static function make(array $agents, string $frontend, array $webUrls, bool $gitHooks): self
    {
        $chosen = [];

        foreach ($agents as $name) {
            $chosen[$name] = Agent::tryFrom($name) ?? throw new InvalidArgumentException(sprintf(
                'Unknown agent "%s". Choose from: %s.', $name, implode(', ', Agent::values()),
            ));
        }

        if ($chosen === []) {
            throw new InvalidArgumentException('Choose at least one agent: '.implode(', ', Agent::values()).'.');
        }

        if (! in_array($frontend, self::FRONTENDS, true)) {
            throw new InvalidArgumentException("Unknown frontend \"{$frontend}\". Choose blade or api.");
        }

        if ($frontend !== 'api' && $webUrls !== []) {
            throw new InvalidArgumentException('--web-url needs --frontend=api.');
        }

        $webUrls = array_values(array_unique(array_map(fn (string $url): string => rtrim($url, '/'), $webUrls)));

        foreach ($webUrls as $url) {
            self::host($url);
        }

        return new self(array_values($chosen), $frontend, $webUrls, $gitHooks);
    }

    /** True when every web host shares at least two labels with the app.url host. */
    public function credentials(): bool
    {
        $appUrl = config('app.url');
        $appHost = explode('.', strtolower((string) parse_url(is_string($appUrl) ? $appUrl : '', PHP_URL_HOST)));

        foreach ($this->webUrls as $url) {
            if (! self::shareRoot($appHost, self::host($url))) {
                return false;
            }
        }

        return $this->webUrls !== [];
    }

    public function corsOrigins(): string
    {
        return implode(',', array_map(function (string $url): string {
            $parts = parse_url($url);

            return $parts['scheme'].'://'.strtolower($parts['host']).(isset($parts['port']) ? ':'.$parts['port'] : '');
        }, $this->webUrls));
    }

    /** @return list<string> */
    public function agentNames(): array
    {
        return array_map(fn (Agent $agent): string => $agent->value, $this->agents);
    }

    /**
     * The lowercased host labels of an absolute URL: https, or http only for localhost and *.test.
     *
     * @return list<string>
     */
    private static function host(string $url): array
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $scheme = $parts['scheme'] ?? '';
        $local = $host === 'localhost' || str_ends_with($host, '.test');

        if ($host === '' || ! ($scheme === 'https' || ($scheme === 'http' && $local))) {
            throw new InvalidArgumentException("\"{$url}\" is not a valid URL. Use an absolute https:// URL (http:// only for localhost and *.test).");
        }

        return explode('.', $host);
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    private static function shareRoot(array $a, array $b): bool
    {
        if ($a === ['localhost'] && $b === ['localhost']) {
            return true;
        }

        return count($a) >= 2 && count($b) >= 2 && array_slice($a, -2) === array_slice($b, -2);
    }
}

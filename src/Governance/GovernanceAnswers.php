<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use InvalidArgumentException;

final class GovernanceAnswers
{
    public const FRONTENDS = ['blade', 'api'];

    private const HOST = '/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*$/';

    private const SECOND_LEVEL = '/^(co|com|net|org|gov|ac|edu)$/';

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
        $frontend = strtolower($frontend);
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

        $webUrls = array_values(array_unique(array_map(fn (string $url): string => self::origin($url), $webUrls)));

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
        return implode(',', $this->webUrls);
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
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $local = $host === 'localhost' || str_ends_with($host, '.test');
        $valid = preg_match(self::HOST, $host) === 1 && ($scheme === 'https' || ($scheme === 'http' && $local));

        if (! $valid) {
            throw new InvalidArgumentException("\"{$url}\" is not a valid URL. Use an absolute https:// URL (http:// only for localhost and *.test).");
        }

        return explode('.', $host);
    }

    /** The URL as a CORS origin: lowercased scheme://host[:port], with no path. */
    private static function origin(string $url): string
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts)) {
            return $url;
        }

        return strtolower(($parts['scheme'] ?? '').'://'.($parts['host'] ?? '')).(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    /**
     * Two hosts share a root domain when their last two labels match, or three under a public suffix
     * like co.uk. An IP address only shares with itself.
     *
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    private static function shareRoot(array $a, array $b): bool
    {
        if ($a === $b || filter_var(implode('.', $a), FILTER_VALIDATE_IP) || filter_var(implode('.', $b), FILTER_VALIDATE_IP)) {
            return $a === $b;
        }

        $labels = count($a) >= 2 && strlen(end($a)) === 2 && preg_match(self::SECOND_LEVEL, $a[count($a) - 2]) === 1 ? 3 : 2;

        return count($a) >= $labels && count($b) >= $labels && array_slice($a, -$labels) === array_slice($b, -$labels);
    }
}

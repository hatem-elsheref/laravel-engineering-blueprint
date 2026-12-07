<?php

use Best\Blueprint\Governance\Agent;
use Best\Blueprint\Governance\GovernanceAnswers;

it('keeps the chosen agents in order', function () {
    $answers = GovernanceAnswers::make(['cursor', 'claude', 'cursor'], 'blade', [], true);

    expect($answers->agents)->toBe([Agent::Cursor, Agent::Claude])
        ->and($answers->frontend)->toBe('blade')
        ->and($answers->gitHooks)->toBeTrue();
});

it('refuses what it does not know', function (array $agents, string $frontend, array $urls, string $message) {
    expect(fn () => GovernanceAnswers::make($agents, $frontend, $urls, true))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'agent' => [['vim'], 'blade', [], 'Unknown agent "vim". Choose from: claude, cursor, codex, gemini, copilot.'],
    'no agent' => [[], 'blade', [], 'Choose at least one agent'],
    'frontend' => [['claude'], 'spa', [], 'Unknown frontend "spa". Choose blade or api.'],
    'web url on blade' => [['claude'], 'blade', ['https://app.example.com'], '--web-url needs --frontend=api.'],
    'plain http' => [['claude'], 'api', ['http://app.example.com'], '"http://app.example.com" is not a valid URL'],
    'no host' => [['claude'], 'api', ['https://'], 'is not a valid URL'],
    'wildcard' => [['claude'], 'api', ['https://*.example.com'], '"https://*.example.com" is not a valid URL'],
    'comma inside' => [['claude'], 'api', ['https://a.com,b'], 'is not a valid URL'],
]);

it('reads the scheme and frontend in any case', function () {
    $answers = GovernanceAnswers::make(['claude'], 'API', ['HTTPS://App.Example.com'], false);

    expect($answers->frontend)->toBe('api')
        ->and($answers->corsOrigins())->toBe('https://app.example.com');
});

it('allows http only for localhost and .test', function () {
    $answers = GovernanceAnswers::make(['claude'], 'api', ['http://localhost:3000/', 'http://shop.test'], false);

    expect($answers->webUrls)->toBe(['http://localhost:3000', 'http://shop.test'])
        ->and($answers->corsOrigins())->toBe('http://localhost:3000,http://shop.test');
});

it('sends credentials only when every web host shares the app root domain', function (string $appUrl, array $urls, bool $credentials) {
    config()->set('app.url', $appUrl);

    expect(GovernanceAnswers::make(['claude'], 'api', $urls, true)->credentials())->toBe($credentials);
})->with([
    'same root' => ['https://api.example.com', ['https://app.example.com', 'https://admin.example.com:8443'], true],
    'one outside' => ['https://api.example.com', ['https://app.example.com', 'https://app.other.com'], false],
    'shared tld only' => ['https://api.example.com', ['https://example.org'], false],
    'localhost' => ['http://localhost', ['http://localhost:5173'], true],
    'no web' => ['https://api.example.com', [], false],
    'public suffix' => ['https://shop.co.uk', ['https://evil.co.uk'], false],
    'under a public suffix' => ['https://api.shop.co.uk', ['https://app.shop.co.uk'], true],
    'same ip' => ['https://10.0.0.5', ['https://10.0.0.5:8443'], true],
    'other ip' => ['https://10.0.0.5', ['https://20.0.0.5'], false],
    'scheme differs' => ['http://example.test', ['https://app.example.test'], true],
]);

it('maps each agent to its adapter files', function () {
    expect(Agent::Claude->adapters())->toBe(['CLAUDE.md' => 'adapters/CLAUDE.md'])
        ->and(Agent::Cursor->adapters())->toBe(['.cursor/rules/laravel-standard.mdc' => 'adapters/cursor-rule.mdc'])
        ->and(Agent::Codex->adapters())->toBe([])
        ->and(Agent::Gemini->adapters())->toBe(['GEMINI.md' => 'adapters/GEMINI.md'])
        ->and(Agent::Copilot->adapters())->toBe(['.github/copilot-instructions.md' => 'adapters/copilot-instructions.md']);
});

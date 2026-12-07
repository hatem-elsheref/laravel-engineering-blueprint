<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

enum Agent: string
{
    case Claude = 'claude';
    case Cursor = 'cursor';
    case Codex = 'codex';
    case Gemini = 'gemini';
    case Copilot = 'copilot';

    /** @return array<string, string> project path => kit source */
    public function adapters(): array
    {
        return match ($this) {
            self::Claude => ['CLAUDE.md' => 'adapters/CLAUDE.md'],
            self::Cursor => ['.cursor/rules/laravel-standard.mdc' => 'adapters/cursor-rule.mdc'],
            self::Codex => [],
            self::Gemini => ['GEMINI.md' => 'adapters/GEMINI.md'],
            self::Copilot => ['.github/copilot-instructions.md' => 'adapters/copilot-instructions.md'],
        };
    }

    /** @return array<string, string> project path => kit source of the hooks merged into it */
    public function hooks(): array
    {
        return match ($this) {
            self::Claude => ['.claude/settings.json' => 'adapters/claude-settings.json'],
            self::Cursor => ['.cursor/hooks.json' => 'adapters/cursor-hooks.json'],
            default => [],
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

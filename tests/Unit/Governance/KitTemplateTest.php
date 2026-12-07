<?php

use Best\Blueprint\Governance\KitTemplate;

it('replaces only the known keys and keeps GitHub expressions literal', function () {
    $template = "a {{ topics }}\nb \${{ topics }}\nc {{ other }}\nd \${{ github.base_ref }}\n";

    expect(KitTemplate::render($template, ['topics' => 'T']))
        ->toBe("a T\nb \${{ topics }}\nc {{ other }}\nd \${{ github.base_ref }}\n");
});

it('removes a line whose only content renders empty', function () {
    $neon = "includes:\n    - vendor/larastan/larastan/extension.neon\n{{ moduleRules }}\n\nparameters:\n";

    expect(KitTemplate::render($neon, ['moduleRules' => '']))
        ->toBe("includes:\n    - vendor/larastan/larastan/extension.neon\n\nparameters:\n")
        ->and(KitTemplate::render($neon, ['moduleRules' => '    - rules.neon']))
        ->toBe("includes:\n    - vendor/larastan/larastan/extension.neon\n    - rules.neon\n\nparameters:\n");
});

it('renders topics as a list and checks as a code block', function () {
    expect(KitTemplate::topics(['structure.md', 'optional/modules.md']))
        ->toBe("- `.ai/guide/structure.md`\n- `.ai/guide/optional/modules.md`")
        ->and(KitTemplate::checks())->toBe("```bash\ncomposer check\ncomposer pr-size\n```");
});

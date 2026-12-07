<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

enum StopVerdict
{
    case Allow;
    case Block;
    case Escape;
    case Repeat;
}

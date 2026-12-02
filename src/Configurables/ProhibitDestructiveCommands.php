<?php

declare(strict_types=1);

namespace Grazulex\Lardefset\Configurables;

use Grazulex\Lardefset\Concerns\ReadsSwitch;
use Grazulex\Lardefset\Contracts\Conditional;
use Grazulex\Lardefset\Contracts\Configurable;
use Illuminate\Support\Facades\DB;

final readonly class ProhibitDestructiveCommands implements Conditional, Configurable
{
    use ReadsSwitch;

    public function enabled(): bool
    {
        return $this->switch('prohibit_destructive_commands', true);
    }

    public function applicable(): bool
    {
        return app()->isProduction();
    }

    public function configure(): void
    {
        // Outside production the flag is left untouched, so that a ban set
        // by another package is not lifted.
        if ($this->applicable()) {
            DB::prohibitDestructiveCommands();
        }
    }
}

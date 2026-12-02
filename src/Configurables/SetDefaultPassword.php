<?php

declare(strict_types=1);

namespace Grazulex\Lardefset\Configurables;

use Grazulex\Lardefset\Concerns\ReadsSwitch;
use Grazulex\Lardefset\Contracts\Conditional;
use Grazulex\Lardefset\Contracts\Configurable;
use Illuminate\Validation\Rules\Password;

final class SetDefaultPassword implements Conditional, Configurable
{
    use ReadsSwitch;

    public function enabled(): bool
    {
        return $this->switch('password_defaults', true);
    }

    public function applicable(): bool
    {
        return app()->isProduction();
    }

    public function configure(): void
    {
        // Outside production, keep the defaults registered before this
        // package booted (Laravel falls back to min 8 when there are none).
        $previous = Password::$defaultCallback;

        Password::defaults(function () use ($previous): mixed {
            if ($this->applicable()) {
                return Password::min(12)->max(255)->uncompromised();
            }

            return is_callable($previous) ? $previous() : $previous;
        });
    }
}

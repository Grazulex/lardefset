<?php

declare(strict_types=1);

namespace Grazulex\Lardefset\Configurables;

use Grazulex\Lardefset\Contracts\Conditional;
use Grazulex\Lardefset\Contracts\Configurable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;

final readonly class MailAlwaysTo implements Conditional, Configurable
{
    /**
     * Environments where mails are redirected when none are configured.
     *
     * @var list<string>
     */
    private const array ENVIRONMENTS = ['local', 'staging'];

    public function enabled(): bool
    {
        return $this->address() !== null;
    }

    public function applicable(): bool
    {
        return app()->environment($this->environments()) === true;
    }

    public function configure(): void
    {
        $address = $this->address();

        // Outside the configured environments, or without a test address,
        // recipients are left untouched.
        if ($address === null || ! $this->applicable()) {
            return;
        }

        // The global "to" address is read by every mailer when it is built,
        // which covers all of them and not only the default one.
        config()->set('mail.to', ['address' => $address, 'name' => null]);

        // Mailers built before this point are rebuilt on their next use.
        Mail::forgetMailers();
    }

    private function address(): ?string
    {
        $address = config('lardefset.mail_always_to.address');

        if (! is_string($address)) {
            return null;
        }

        $address = mb_trim($address);

        return $address === '' ? null : $address;
    }

    /**
     * @return list<string>
     */
    private function environments(): array
    {
        $environments = Arr::wrap(config('lardefset.mail_always_to.environments', self::ENVIRONMENTS));

        return array_values(array_filter($environments, is_string(...)));
    }
}

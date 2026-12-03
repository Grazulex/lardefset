<?php

declare(strict_types=1);

use Grazulex\Lardefset\Configurables\MailAlwaysTo;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Address;

beforeEach(function (): void {
    config()->set('mail.default', 'array');
    config()->set('mail.mailers.array', ['transport' => 'array']);
    config()->set('mail.mailers.second', ['transport' => 'array']);
    config()->set('mail.from', ['address' => 'app@example.com', 'name' => 'App']);
    config()->set('mail.to');
});

/**
 * Sends a mail to real looking recipients and returns the addresses it was
 * actually delivered to.
 *
 * @return list<string>
 */
function deliveredTo(?string $mailer = null): array
{
    Mail::mailer($mailer)->raw('Hello', function (Message $message): void {
        $message->to('customer@example.com')
            ->cc('manager@example.com')
            ->bcc('audit@example.com')
            ->subject('Hello');
    });

    return Mail::mailer($mailer)->getSymfonyTransport()->messages()
        ->flatMap(fn (SentMessage $sent): array => array_map(
            fn (Address $address): string => $address->getAddress(),
            $sent->getEnvelope()->getRecipients(),
        ))
        ->values()
        ->all();
}

it('redirects every mail to the test address', function (string $environment): void {
    app()->detectEnvironment(fn (): string => $environment);
    config()->set('lardefset.mail_always_to.address', 'dev@example.com');

    (new MailAlwaysTo)->configure();

    expect(deliveredTo())->toBe(['dev@example.com']);
})->with(['local', 'staging']);

it('redirects the mails of every mailer', function (): void {
    app()->detectEnvironment(fn (): string => 'local');
    config()->set('lardefset.mail_always_to.address', 'dev@example.com');

    (new MailAlwaysTo)->configure();

    expect(deliveredTo('second'))->toBe(['dev@example.com']);
});

it('redirects the mails of a mailer built earlier', function (): void {
    app()->detectEnvironment(fn (): string => 'local');
    config()->set('lardefset.mail_always_to.address', 'dev@example.com');
    Mail::mailer('array');

    (new MailAlwaysTo)->configure();

    expect(deliveredTo())->toBe(['dev@example.com']);
});

it('leaves the recipients untouched outside the configured environments', function (string $environment): void {
    app()->detectEnvironment(fn (): string => $environment);
    config()->set('lardefset.mail_always_to.address', 'dev@example.com');

    (new MailAlwaysTo)->configure();

    expect(config('mail.to'))->toBeNull()
        ->and(deliveredTo())->toBe(['customer@example.com', 'manager@example.com', 'audit@example.com']);
})->with(['production', 'testing']);

it('leaves the recipients untouched without a test address', function (mixed $address): void {
    app()->detectEnvironment(fn (): string => 'local');
    config()->set('lardefset.mail_always_to.address', $address);

    $mailAlwaysTo = new MailAlwaysTo;
    $mailAlwaysTo->configure();

    expect($mailAlwaysTo->enabled())->toBeFalse()
        ->and(config('mail.to'))->toBeNull()
        ->and(deliveredTo())->toBe(['customer@example.com', 'manager@example.com', 'audit@example.com']);
})->with([
    'null' => [null],
    'empty' => [''],
    'blank' => ['  '],
    'not a string' => [false],
]);

it('is disabled by default', function (): void {
    expect((new MailAlwaysTo)->enabled())->toBeFalse();
});

it('is enabled once a test address is set', function (): void {
    config()->set('lardefset.mail_always_to.address', ' dev@example.com ');
    app()->detectEnvironment(fn (): string => 'local');

    $mailAlwaysTo = new MailAlwaysTo;
    $mailAlwaysTo->configure();

    expect($mailAlwaysTo->enabled())->toBeTrue()
        ->and(config('mail.to'))->toBe(['address' => 'dev@example.com', 'name' => null]);
});

it('applies to local and staging by default', function (string $environment, bool $applicable): void {
    app()->detectEnvironment(fn (): string => $environment);

    expect((new MailAlwaysTo)->applicable())->toBe($applicable);
})->with([
    ['local', true],
    ['staging', true],
    ['testing', false],
    ['production', false],
]);

it('falls back to local and staging when the environments are not configured', function (): void {
    config()->set('lardefset.mail_always_to', ['address' => 'dev@example.com']);
    app()->detectEnvironment(fn (): string => 'staging');

    expect((new MailAlwaysTo)->applicable())->toBeTrue();

    app()->detectEnvironment(fn (): string => 'production');

    expect((new MailAlwaysTo)->applicable())->toBeFalse();
});

it('applies to the configured environments', function (mixed $environments, string $environment, bool $applicable): void {
    config()->set('lardefset.mail_always_to.environments', $environments);
    app()->detectEnvironment(fn (): string => $environment);

    expect((new MailAlwaysTo)->applicable())->toBe($applicable);
})->with([
    'listed' => [['local', 'preview'], 'preview', true],
    'not listed anymore' => [['preview'], 'staging', false],
    'single name' => ['preview', 'preview', true],
    'pattern' => [['review-*'], 'review-42', true],
    'none' => [[], 'local', false],
    'invalid entries ignored' => [[null, 42, 'local'], 'local', true],
]);

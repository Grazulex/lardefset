<?php

declare(strict_types=1);

use Grazulex\Lardefset\Configurables;
use Illuminate\Database\Console\WipeCommand;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

afterEach(function (): void {
    Password::$defaultCallback = null;
    DB::prohibitDestructiveCommands(false);
});

function wipeProhibited(): bool
{
    // Read the flag set by DB::prohibitDestructiveCommands() instead of running
    // db:wipe, which would need a working database connection.
    return Closure::bind(static fn (): bool => static::$prohibitedFromRunning, null, WipeCommand::class)();
}

function passwordAccepted(string $password): bool
{
    return Validator::make(['password' => $password], ['password' => Password::defaults()])->passes();
}

it('prohibits destructive commands in production', function (): void {
    DB::prohibitDestructiveCommands(false);

    (new Configurables\ProhibitDestructiveCommands)->configure();

    expect(wipeProhibited())->toBeTrue();
});

it('does not lift a destructive command ban outside production', function (): void {
    app()->detectEnvironment(fn (): string => 'staging');
    DB::prohibitDestructiveCommands(true);

    (new Configurables\ProhibitDestructiveCommands)->configure();

    expect(wipeProhibited())->toBeTrue();
});

it('does not prohibit destructive commands outside production', function (): void {
    app()->detectEnvironment(fn (): string => 'local');
    DB::prohibitDestructiveCommands(false); // state of an application booted outside production

    (new Configurables\ProhibitDestructiveCommands)->configure();

    expect(wipeProhibited())->toBeFalse();
});

it('applies the production password policy in production', function (): void {
    (new Configurables\SetDefaultPassword)->configure();

    expect(passwordAccepted('short-pass'))->toBeFalse()
        ->and(Password::defaults()->appliedRules()['min'])->toBe(12)
        ->and(Password::defaults()->appliedRules()['uncompromised'])->toBeTrue();
});

it('falls back to the Laravel default outside production', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    (new Configurables\SetDefaultPassword)->configure();

    expect(passwordAccepted('password'))->toBeTrue()
        ->and(passwordAccepted('seven77'))->toBeFalse();
});

it('keeps password defaults registered earlier outside production', function (mixed $previous): void {
    app()->detectEnvironment(fn (): string => 'staging');
    Password::defaults($previous);

    (new Configurables\SetDefaultPassword)->configure();

    expect(passwordAccepted('password'))->toBeFalse()
        ->and(passwordAccepted('a-very-long-staging-pass'))->toBeTrue();
})->with([
    'callback' => fn (): Closure => fn (): Password => Password::min(16),
    'instance' => fn (): Password => Password::min(16),
]);

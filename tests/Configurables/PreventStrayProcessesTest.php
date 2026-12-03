<?php

declare(strict_types=1);

use Grazulex\Lardefset\Configurables\PreventStrayProcesses;
use Illuminate\Support\Facades\Process;

afterEach(function (): void {
    Process::preventStrayProcesses(false);
});

it('prevents stray processes', function (): void {
    $preventStrayProcesses = new PreventStrayProcesses;
    $preventStrayProcesses->configure();

    expect(Process::preventingStrayProcesses())->toBeTrue();
});

it('makes a process without a matching fake throw once processes are faked', function (): void {
    $preventStrayProcesses = new PreventStrayProcesses;
    $preventStrayProcesses->configure();

    Process::fake(['lardefset-faked-process' => Process::result('done')]);

    Process::run('lardefset-stray-process');
})->throws(RuntimeException::class, 'Attempted process [lardefset-stray-process] without a matching fake.');

it('lets a faked process run', function (): void {
    $preventStrayProcesses = new PreventStrayProcesses;
    $preventStrayProcesses->configure();

    Process::fake(['lardefset-faked-process' => Process::result('done')]);

    expect(Process::run('lardefset-faked-process')->output())->toBe("done\n");
});

it('is enabled by default when running unit tests', function (): void {
    app()->detectEnvironment(fn (): string => 'testing');

    $preventStrayProcesses = new PreventStrayProcesses;

    expect($preventStrayProcesses->enabled())->toBeTrue();
});

it('is disabled outside of unit tests', function (): void {
    $preventStrayProcesses = new PreventStrayProcesses;

    expect($preventStrayProcesses->enabled())->toBeFalse();
});

it('can be disabled via its short key', function (): void {
    app()->detectEnvironment(fn (): string => 'testing');
    config()->set('lardefset.prevent_stray_processes', false);

    $preventStrayProcesses = new PreventStrayProcesses;

    expect($preventStrayProcesses->enabled())->toBeFalse();
});

it('can be disabled via configuration', function (): void {
    app()->detectEnvironment(fn (): string => 'testing');
    config()->set('lardefset.'.PreventStrayProcesses::class, false);

    $preventStrayProcesses = new PreventStrayProcesses;

    expect($preventStrayProcesses->enabled())->toBeFalse();
});

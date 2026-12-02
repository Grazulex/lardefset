# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/)
and this project adheres to [Semantic Versioning](http://semver.org/).

## [Unreleased]

## [v0.2.1] - 2026-12-02

### Fixed

- Outside production, existing destructive-command bans and password defaults set by another package are kept instead of being reset.

### Changed

- `rector/rector` raised to `^2.9` and `symfony/var-dumper` to `^7.4|^8.2` (dev).

## [v0.1.0] - 2026-11-09

### Added

- First release: ten configurables applied on boot (`AggressivePrefetching`, `AutomaticallyEagerLoadRelationships`, `FakeSleep`, `ForceScheme`, `ImmutableDates`, `PreventStrayRequests`, `ProhibitDestructiveCommands`, `SetDefaultPassword`, `ShouldBeStrict`, `Unguard`), each toggled from `config/lardefset.php`.
- Supports PHP 8.4+ and Laravel 12.8+ / 13.

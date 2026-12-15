# Declare the PCRE runtime dependency

- Date: 2026-12-16
- Status: Accepted

## Context

`Loki\Base\ViewModel\Block\AbstractRenderer` uses `preg_replace()` when generating element identifiers. The package did not declare the PHP extension that supplies this function.

## Decision

Declare `ext-pcre` in `composer.json` under `require` so Composer checks for it at installation.

## Consequences

Rendering is unchanged. Composer now reports a missing PCRE extension before installation rather than leaving this dependency implicit.

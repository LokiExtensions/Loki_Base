# Discover tests on PHPUnit 9 and 10

- Date: 2026-12-15
- Status: Accepted

## Context

PHPUnit 9 does not read PHPUnit 10 data-provider attributes. It invokes the affected tests without arguments. Runners looking only for a module-level PHPUnit configuration also miss the unit suite.

## Decision

Pair the existing `DataProvider` attributes with `@dataProvider` annotations, so both versions use the same test data. Add a root `phpunit.xml` for `Test/Unit`, leaving integration tests on Magento's integration configuration.

## Consequences

- Unit tests can be discovered from the module source by runners with Magento's Composer autoloader.
- Package export rules and module runtime behavior are unchanged.

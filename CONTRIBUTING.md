# Contributing

## Setup

See [docs/getting-started.md](docs/getting-started.md). In short: `composer setup`.

## Making a change

1. Branch from `main`.
2. Follow the layer rules in [docs/architecture.md](docs/architecture.md). Business rules go in `src/Domain`, framework code in `src/Infra`.
3. Use the generators for new code: `make:domain`, `make:action`, `make:dto`.
4. Add or change tests with the code. New endpoints need a contract test (`assertMatchesOpenApi`).
5. If the API changes, update `docs/openapi.yaml` and run `npm run generate` in `sdk/typescript`.
6. Run `composer check`. If you touched the SDK, run `npm run check` in `sdk/typescript` too.
7. Open a pull request. CI runs the same checks on PHP 8.3 and 8.4.

## Standards

- PHPStan level 9 with no baseline and no `@phpstan-ignore`.
- Pint for style (`composer format`).
- Actions, services, controllers and repositories are `final`. DTOs are `final readonly`.
- No dead code, no commented-out code, no speculative abstractions.
- Comments explain why, not what.

## Commit messages

[Conventional Commits](https://www.conventionalcommits.org/): `feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`. Subject in the imperative, 72 characters or fewer.

## Security

Never commit `.env`, keys or credentials. Report vulnerabilities privately as described in [SECURITY.md](SECURITY.md).

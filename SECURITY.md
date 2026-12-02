# Security policy

## Reporting a vulnerability

Please do not open a public issue for a security problem.

Report it privately through GitHub: open the repository's **Security** tab and choose **Report a vulnerability**. Include the affected version or commit, steps to reproduce, and the impact you expect.

## Supported versions

Only the latest commit on `main` and the latest `@sarana/api-sdk` release receive fixes.

## Known issue: Passport key in early history

The first commit (`08dd4b6`, January 2024) contained a Passport private key. It was removed from the working tree, but it is still in git history and must be treated as public. Any deployment that used it must rotate its keys. See [docs/security.md](docs/security.md#rotate-the-passport-keys-if-you-used-an-old-copy).

## Hardening guide

See [docs/security.md](docs/security.md) for what the boilerplate does by default and what each deployment still needs to configure.

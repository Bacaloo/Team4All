# Contributing

This repository contains the intended publication source and its user documentation. Report reproducible defects with Team4All, Nextcloud, PHP and relevant dependency versions, steps, expected result and actual result. Remove personal data, server addresses and credentials from logs and screenshots. See [SECURITY.md](SECURITY.md) for sensitive reports.

Changes should be small and preserve Nextcloud permissions. Standard contact data belongs in CardDAV; Team4All-specific fields belong in app tables. Do not patch other Nextcloud apps, delete user data on deactivation, or imply untested Office compatibility.

There is no frontend build step. Basic source checks:

```bash
find appinfo lib templates -name '*.php' -print0 | xargs -0 -n1 php -l
node --check js/main.js
node --check js/note-images.js
node --check js/personal.js
```

Use a disposable supported Nextcloud installation for behavioural tests. Include regression evidence appropriate to each change. The release preparation uses an explicit source inventory; new files need review before inclusion. Documentation is maintained separately from runtime-source synchronisation.

Proposed language policy: English canonical requirements/install/usage, with a German entry page that links to them. Mark translations with the corresponding app version and update requirements and limitations together. This structure is a maintenance recommendation pending final project approval; the predominantly German UI is not a claim of full application localisation.

Contributions must be compatible with the project's AGPL-3.0-or-later licence; retain applicable copyright and third-party notices.

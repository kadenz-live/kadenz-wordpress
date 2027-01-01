# Contributing

Bug reports and small fixes are welcome. Please open an issue first for anything larger, so that nobody works in vain. For security problems see [SECURITY.md](SECURITY.md).

```sh
composer install
composer lint
composer test
python3 bin/build.py
```

- The tests need no WordPress installation. Add or change a test with every change of behaviour.
- Texts are written in English in the code and translated in `languages/kadenz-de_DE.po`. Change both, and `languages/kadenz.pot`.
- Titles of pull requests follow [Conventional Commits](https://www.conventionalcommits.org/), for example `fix: show the date in list view`.

## Releases

1. Change the version everywhere and date its section in `CHANGELOG.md`. `python3 bin/release_notes.py` names every place that differs; the pull request runs it as well.
2. Merge into `main`, then put the tag on that commit: `v` and the version, for example `v0.1.1`.
3. The workflow "Release" runs all checks again, builds `kadenz.zip` and publishes it with the section of the changelog and a checksum. If a check fails, nothing is published.

By contributing you agree that your contribution is licensed under GPL-2.0-or-later.

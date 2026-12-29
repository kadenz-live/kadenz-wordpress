# Contributing

Bug reports and small fixes are welcome. Please open an issue first for anything larger, so that nobody works in vain. For security problems see [SECURITY.md](SECURITY.md).

```sh
composer update
composer lint
composer test
python3 bin/build.py
```

- The tests need no WordPress installation. Add or change a test with every change of behaviour.
- Texts are written in English in the code and translated in `languages/kadenz-de_DE.po`. Change both, and `languages/kadenz.pot`.
- Titles of pull requests follow [Conventional Commits](https://www.conventionalcommits.org/), for example `fix: show the date in list view`.

By contributing you agree that your contribution is licensed under GPL-2.0-or-later.

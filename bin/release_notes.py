#!/usr/bin/env python3
"""Checks that every file names the same version and prints the text of the
release: the section of CHANGELOG.md and how to install it.

    python3 bin/release_notes.py [tag]

With a tag, the tag has to be that version, and the checksum of
dist/kadenz.zip is added. Needs only Python 3."""

import hashlib
import pathlib
import re
import sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
PLACES = {
    'kadenz.php': (r"^ \* Version: +(\S+)$", r"'KADENZ_VERSION', '([^']+)'"),
    'readme.txt': (r'^Stable tag: (\S+)$', r'(?s)== Changelog ==\n\n= (\S+) ='),
    'README.md': (r'^The current version is (\d+\.\d+\.\d+)\.',),
    'CHANGELOG.md': (r'^## \[(\d+\.\d+\.\d+)\] - \d{4}-\d\d-\d\d$',),
    'blocks/kadenz/block.json': (r'^\s*"version": "([^"]+)"',),
    'blocks/kadenz/editor.asset.php': (r"'version' +=> '([^']+)'",),
    'languages/kadenz.pot': (r'Project-Id-Version: Kadenz (\d+\.\d+\.\d+)',),
    'languages/kadenz-de_DE.po': (r'Project-Id-Version: Kadenz (\d+\.\d+\.\d+)',),
}
INSTALL = """**Install:** download `kadenz.zip` below, upload it in WordPress under **Plugins > Add Plugin > Upload Plugin** and activate it. Over an older version, WordPress asks whether to replace it; your settings stay. New here? Enter your profile under **Settings > Kadenz**. Needs WordPress 6.5 and PHP 7.4 or later.

**Auf Deutsch:** Lade `kadenz.zip` herunter und installiere es unter **Plugins > Plugin hinzufügen > Plugin hochladen**. Bei einer älteren Version fragt WordPress, ob es sie ersetzen soll; Deine Einstellungen bleiben. Neu hier? Trag Dein Profil unter **Einstellungen > Kadenz** ein.

Questions: kontakt@kadenz.live"""


def main():
    found = {}
    for name, patterns in PLACES.items():
        text = (ROOT / name).read_text(encoding='utf-8')
        for pattern in patterns:
            match = re.search(pattern, text, re.M)
            found[f'{name}: {pattern}'] = match.group(1) if match else None
    version = found[next(iter(found))]
    wrong = [f'{place} -> {value}' for place, value in found.items() if value != version]
    tag = sys.argv[1] if len(sys.argv) > 1 else None
    if tag and tag != f'v{version}':
        wrong.append(f'tag {tag}')
    if wrong:
        sys.exit(f'The plugin is version {version}, but:\n' + '\n'.join(wrong))

    changes = (ROOT / 'CHANGELOG.md').read_text(encoding='utf-8').split(f'## [{version}]', 1)[1]
    changes = re.split(r'^(?:## |\[)', changes.split('\n', 1)[1], maxsplit=1, flags=re.M)[0].strip()
    print(changes, INSTALL, sep='\n\n')
    if tag:
        digest = hashlib.sha256((ROOT / 'dist' / 'kadenz.zip').read_bytes()).hexdigest()
        print(f'\nSHA-256 of `kadenz.zip`: `{digest}`')


if __name__ == '__main__':
    main()

#!/usr/bin/env python3
"""Builds dist/kadenz.zip: only the files the plugin needs, with the compiled
German translations. Needs only Python 3."""

import json
import pathlib
import struct
import zipfile

ROOT = pathlib.Path(__file__).resolve().parent.parent
# What goes into the package. Everything else stays out, whatever it is.
FILES = ('kadenz.php', 'uninstall.php', 'readme.txt', 'LICENSE')
FOLDERS = {'includes': ('.php',), 'assets': ('.js', '.css'), 'blocks': ('.php', '.js', '.json'), 'languages': ('.po', '.pot')}
# WordPress does not fall back from one German variant to another. The formal
# one gets the same wording ("Du"), the way Kadenz itself speaks.
LOCALES = ('de_DE', 'de_DE_formal', 'de_AT', 'de_CH', 'de_CH_informal')
# Name WordPress gives the editor script of block.json.
EDITOR_HANDLE = 'kadenz-widget-editor-script'


def read_po(path):
    """Entries as (context, msgid, msgstr, references)."""
    entries = []
    for block in path.read_text(encoding='utf-8').strip().split('\n\n'):
        values, references, key = {}, [], None
        for line in block.split('\n'):
            if line.startswith('#:'):
                references.append(line[2:].strip())
            elif line.startswith('#'):
                continue
            elif line.startswith('"'):
                values[key] += json.loads(line)
            else:
                key, text = line.split(' ', 1)
                values[key] = json.loads(text)
        entries.append((values.get('msgctxt'), values['msgid'], values['msgstr'], references))
    return entries


def mo_bytes(entries):
    """The binary format of GNU gettext."""
    table = {}
    for context, msgid, msgstr, _ in entries:
        if msgstr:
            table[(context + '\x04' + msgid if context else msgid).encode()] = msgstr.encode()
    keys = sorted(table)
    count = len(keys)
    offset = 28 + 16 * count
    originals, translations, data = [], [], b''
    for strings, index in ((keys, originals), ([table[k] for k in keys], translations)):
        for string in strings:
            index.append(struct.pack('<II', len(string), offset + len(data)))
            data += string + b'\x00'
    header = struct.pack('<7I', 0x950412de, 0, count, 28, 28 + 8 * count, 0, 28 + 16 * count)
    return header + b''.join(originals) + b''.join(translations) + data


def script_json(entries, locale):
    """Translations of the editor script, in the Jed form WordPress reads."""
    messages = {'': {'domain': 'messages', 'lang': locale, 'plural-forms': 'nplurals=2; plural=(n != 1);'}}
    for context, msgid, msgstr, references in entries:
        if msgstr and any(r.startswith('blocks/kadenz/editor.js') for r in references):
            messages[context + '\x04' + msgid if context else msgid] = [msgstr]
    return json.dumps({'domain': 'messages', 'locale_data': {'messages': messages}}, ensure_ascii=False)


def package_files():
    paths = [ROOT / name for name in FILES]
    for folder, suffixes in FOLDERS.items():
        paths += [p for p in (ROOT / folder).rglob('*') if p.suffix in suffixes]
    return sorted(p for p in paths if p.is_file() and not p.is_symlink() and not p.name.startswith('.'))


def main():
    entries = read_po(ROOT / 'languages' / 'kadenz-de_DE.po')
    target = ROOT / 'dist' / 'kadenz.zip'
    target.parent.mkdir(exist_ok=True)
    with zipfile.ZipFile(target, 'w', zipfile.ZIP_DEFLATED) as package:
        for path in package_files():
            package.write(path, 'kadenz/' + path.relative_to(ROOT).as_posix())
        for locale in LOCALES:
            name = 'kadenz/languages/kadenz-' + locale
            package.writestr(name + '.mo', mo_bytes(entries))
            package.writestr(name + '-' + EDITOR_HANDLE + '.json', script_json(entries, locale))
    print(target.relative_to(ROOT))


if __name__ == '__main__':
    main()

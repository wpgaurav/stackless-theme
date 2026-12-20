#!/usr/bin/env python3
"""Copy Tabler outline icons into theme/assets/icons in the theme's one-line format.

Usage: scripts/add-icons.py NAME [NAME ...]   or   scripts/add-icons.py --file list.txt
Source: $TABLER_SVG_DIR or ~/Icons/svg/outline. Icons already in the theme are left alone.
"""
import os
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
DEST = ROOT / 'theme' / 'assets' / 'icons'
SRC = Path(os.environ.get('TABLER_SVG_DIR', Path.home() / 'Icons' / 'svg' / 'outline'))


def normalize(svg: str) -> str:
    svg = re.sub(r'\s*class="[^"]*"', '', svg)
    svg = re.sub(r'<path stroke="none" d="M0 0h24v24H0z" fill="none"\s*/>', '', svg)
    svg = re.sub(r'\s+', ' ', svg).strip()
    svg = svg.replace('<svg ', '<svg ', 1).replace(' >', ' >').replace('> <', '><')
    return svg + '\n'


def main(argv):
    names = []
    if argv[:1] == ['--file']:
        names = [line.strip() for line in Path(argv[1]).read_text().splitlines() if line.strip() and not line.startswith('#')]
    else:
        names = argv
    added, skipped, missing = 0, 0, []
    for name in names:
        src, dest = SRC / f'{name}.svg', DEST / f'{name}.svg'
        if dest.exists():
            skipped += 1
        elif not src.exists():
            missing.append(name)
        else:
            dest.write_text(normalize(src.read_text()))
            added += 1
    print(f'added {added}, already present {skipped}, missing {len(missing)}' + (f': {" ".join(missing)}' if missing else ''))
    return 1 if missing else 0


if __name__ == '__main__':
    sys.exit(main(sys.argv[1:]))

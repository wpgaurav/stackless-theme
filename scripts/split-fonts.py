#!/usr/bin/env python3
"""Split every bundled font into a Latin file and a Latin Extended file.

    python3 scripts/split-fonts.py [--gatilab-sans PATH/TO/gatilab-sans/dist/web]
    python3 scripts/split-fonts.py --trim     only re-cut the split files already in place

Each face in theme/assets/fonts/<slug>/<Name>.woff2 becomes <Name>-Latin.woff2 and, when the font
has anything outside Latin, <Name>-LatinExt.woff2. The theme prints the Latin @font-face by default
and the Latin Extended one only when Typography > Font character sets asks for it; both carry a
unicode-range, so a browser downloads the extended file only for a page that uses those characters.

Gatilab Sans ships its own split files (dist/web/*-Latin.woff2 and *-LatinExt.woff2); with
--gatilab-sans those are copied in instead of being cut from the full font.

Every file keeps only the OpenType features in FEATURES: normal shaping plus tabular figures, which
the theme uses for prices, counts and tables. Alternate letters (cv01, ss01...), fractions and the
like go, and the glyphs only they reach. That is a quarter to a third of most files.

Writes theme/inc/font-subsets.php with each file's unicode-range. Needs fontTools and brotli.
"""
import argparse
import re
import shutil
from pathlib import Path

from fontTools import subset
from fontTools.ttLib import TTFont

ROOT = Path(__file__).resolve().parents[1]
FONTS = ROOT / "theme" / "assets" / "fonts"

# The Latin range Gatilab Sans' own webfonts use: ASCII, Latin-1, the common punctuation,
# the euro and rupee signs and a few letters French and Turkish need.
LATIN = ("U+0020-007E, U+00A0-00AC, U+00AE-00FF, U+0131, U+0152-0153, U+0160-0161, U+0178, "
         "U+017D-017E, U+0300-0303, U+0308, U+030A, U+0327, U+2013-2014, U+2018-201A, U+201C-201E, "
         "U+2020-2022, U+2026, U+2030, U+2039-203A, U+20AC, U+20B9, U+2122, U+2190, U+2192, U+2212")


# Kerning, ligatures, accents and localized forms, as browsers apply them by default, and tnum.
FEATURES = ["kern", "liga", "clig", "rlig", "calt", "rclt", "rvrn", "ccmp", "locl", "mark", "mkmk",
            "curs", "dist", "tnum"]


def codepoints(ranges: str) -> set:
    out = set()
    for part in ranges.split(","):
        part = part.strip().removeprefix("U+")
        start, _, end = part.partition("-")
        out.update(range(int(start, 16), int(end or start, 16) + 1))
    return out


def ranges(points) -> str:
    points = sorted(points)
    out, start = [], None
    for i, p in enumerate(points):
        if start is None:
            start = p
        if i + 1 == len(points) or points[i + 1] != p + 1:
            out.append(f"U+{start:04X}" if start == p else f"U+{start:04X}-{p:04X}")
            start = None
    return ", ".join(out)


def cut(source: Path, unicodes: set, target: Path) -> None:
    options = subset.Options()
    options.flavor = "woff2"
    options.layout_features = FEATURES
    options.name_IDs = ["*"]
    options.name_languages = ["*"]
    options.notdef_outline = True
    options.glyph_names = False
    options.hinting = True
    font = TTFont(source)
    subsetter = subset.Subsetter(options)
    subsetter.populate(unicodes=unicodes)
    subsetter.subset(font)
    font.flavor = "woff2"
    font.save(target)


def trim(path: Path) -> None:
    """Re-cuts a split file in place to FEATURES, keeping every character it has."""
    before = path.stat().st_size
    points = set(TTFont(path).getBestCmap())
    small = path.with_suffix(".tmp")
    cut(path, points, small)
    assert set(TTFont(small).getBestCmap()) == points, f"{path.name} lost characters"
    if small.stat().st_size < before:
        small.replace(path)
    else:
        small.unlink()
    print(f"{path.parent.name}/{path.name}: {before / 1024:.0f} -> {path.stat().st_size / 1024:.0f} KB")


def css_range(stylesheet: Path, file_name: str) -> str:
    """The unicode-range a release stylesheet gives one file."""
    css = stylesheet.read_text()
    block = re.search(r"url\('\./" + re.escape(file_name) + r"'\)[^}]*unicode-range:\s*([^;]+);", css)
    return block.group(1).strip() if block else ""


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--gatilab-sans", type=Path, help="gatilab-sans/dist/web with the release split files")
    parser.add_argument("--trim", action="store_true", help="re-cut the split files in place and stop")
    args = parser.parse_args()
    if args.trim:
        for path in sorted(FONTS.glob("*/*-Latin*.woff2")):
            trim(path)
        return
    latin = codepoints(LATIN)
    table = {}
    for folder in sorted(p for p in FONTS.iterdir() if p.is_dir()):
        for source in sorted(folder.glob("*.woff2")):
            stem = source.stem
            if stem.endswith(("-Latin", "-LatinExt")):
                continue
            key = f"{folder.name}/{source.name}"
            low, ext = folder / f"{stem}-Latin.woff2", folder / f"{stem}-LatinExt.woff2"
            if folder.name == "gatilab-sans" and args.gatilab_sans:
                release = "GatilabSans-Italic-Variable" if "Italic" in stem else "GatilabSans-Variable"
                shutil.copyfile(args.gatilab_sans / f"{release}-Latin.woff2", low)
                shutil.copyfile(args.gatilab_sans / f"{release}-LatinExt.woff2", ext)
                trim(low)
                trim(ext)
                extra = css_range(args.gatilab_sans / "fonts.css", f"{release}-LatinExt.woff2")
            else:
                cmap = set(TTFont(source).getBestCmap())
                cut(source, cmap & latin, low)
                rest = cmap - latin
                extra = ranges(rest) if rest else ""
                if extra:
                    cut(source, rest, ext)
            table[key] = extra
            source.unlink()
            print(f"{key}: Latin {low.stat().st_size // 1024} KB" + (f", extended {ext.stat().st_size // 1024} KB" if extra else ""))

    lines = ["<?php", "/**", " * Generated by scripts/split-fonts.py: each bundled face's Latin Extended unicode-range ('' when",
             " * the font has nothing outside Latin). The Latin file always uses STACKLESS_THEME_FONT_LATIN.", " *",
             " * @package Stackless_Theme", " */", "", "defined('ABSPATH') || exit;", "",
             f"const STACKLESS_THEME_FONT_LATIN = '{LATIN}';", "", "return ["]
    lines += [f"    '{key}' => '{value}'," for key, value in table.items()]
    lines += ["];", ""]
    (ROOT / "theme" / "inc" / "font-subsets.php").write_text("\n".join(lines))


if __name__ == "__main__":
    main()

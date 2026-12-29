#!/usr/bin/env python3
from pathlib import Path

from PIL import Image

ROOT = Path(__file__).resolve().parent
SRC = ROOT / "catalog_images"
DST = ROOT / "catalog_thumbs"
MAX_WIDTH = 960
QUALITY = 84


def make_thumb(src: Path, dst: Path) -> None:
    with Image.open(src) as image:
        thumb = image.convert("RGB")
        thumb.thumbnail((MAX_WIDTH, MAX_WIDTH), Image.Resampling.LANCZOS)
        dst.parent.mkdir(parents=True, exist_ok=True)
        thumb.save(dst, format="JPEG", quality=QUALITY, optimize=True, progressive=True)


def main() -> None:
    DST.mkdir(parents=True, exist_ok=True)
    made = 0
    for src in sorted(SRC.glob("*.jpg")):
        dst = DST / src.name
        if dst.exists() and dst.stat().st_mtime >= src.stat().st_mtime:
            continue
        make_thumb(src, dst)
        made += 1
    print(f"thumbs ready: {len(list(DST.glob('*.jpg')))} files, generated {made}")


if __name__ == "__main__":
    main()

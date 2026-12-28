#!/usr/bin/env python3
"""Reproducibly package only the reviewed plugin files and GPL license."""

import re
import stat
import subprocess
import sys
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo

SLUG = "file-packs-for-forminator"
STAMP = (1980, 1, 1, 0, 0, 0)
ALLOWED = (
    SLUG + ".php", "readme.txt", "uninstall.php", "includes/class-adapter.php",
    "includes/class-admin.php", "includes/class-planner.php", "includes/class-package.php",
    "includes/class-jobs.php", "assets/admin.css", "assets/admin.js",
)


def write_file(archive, name, source):
    info = ZipInfo(name, STAMP)
    info.create_system = 3
    info.external_attr = (stat.S_IFREG | 0o644) << 16
    info.compress_type = ZIP_DEFLATED
    archive.writestr(info, source.read_bytes(), compress_type=ZIP_DEFLATED, compresslevel=9)


def main():
    root = Path(__file__).resolve().parents[1]
    source = root / "plugin"
    entries = list(source.rglob("*"))
    if any(p.is_symlink() for p in entries) or (root / "LICENSE").is_symlink():
        raise RuntimeError("Refusing to package symlinks")
    actual = {p.relative_to(source).as_posix() for p in entries if p.is_file()}
    if actual != set(ALLOWED) or not (root / "LICENSE").is_file():
        raise RuntimeError("Unexpected or missing plugin payload")
    subprocess.run([sys.executable, str(root / "scripts/compile-translations.py")], check=True)
    version = re.search(r"Version:\s*([0-9.]+)", (source / (SLUG + ".php")).read_text())[1]
    output = root / "dist" / f"{SLUG}-{version}-dev.zip"
    output.parent.mkdir(exist_ok=True)
    with ZipFile(output, "w", compression=ZIP_DEFLATED, compresslevel=9) as archive:
        for name in sorted(ALLOWED):
            write_file(archive, SLUG + "/" + name, source / name)
        write_file(archive, SLUG + "/LICENSE", root / "LICENSE")
    print(f"Development build; not a production release. Built {output}")


if __name__ == "__main__":
    main()

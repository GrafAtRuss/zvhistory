#!/usr/bin/env python3
import hashlib, os, re, zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent
DIST = ROOT / "dist"
PKG_NAME = "pkg_zvhistory-1.0.3.zip"

def zip_dir(src: Path, dest: Path, include_zip: bool = False) -> None:
    if dest.exists():
        dest.unlink()
    with zipfile.ZipFile(dest, "w", compression=zipfile.ZIP_DEFLATED) as archive:
        for dirpath, dirnames, filenames in os.walk(src):
            dirnames.sort()
            for name in sorted(filenames):
                full = Path(dirpath) / name
                rel = full.relative_to(src).as_posix()
                if rel.endswith(".zip") and not include_zip:
                    continue
                archive.write(full, rel)

def main() -> None:
    DIST.mkdir(exist_ok=True)
    component = DIST / "com_zvhistory.zip"
    zip_dir(ROOT / "com_zvhistory", component)
    pkg_dir = ROOT / "pkg_zvhistory"
    (pkg_dir / "com_zvhistory.zip").write_bytes(component.read_bytes())
    package = DIST / PKG_NAME
    zip_dir(pkg_dir, package, include_zip=True)
    digest = hashlib.sha256(package.read_bytes()).hexdigest()
    update = ROOT / "update.xml"
    raw = update.read_text(encoding="utf-8")
    raw = raw.replace("PLACEHOLDER_SHA256", digest)
    raw, count = re.subn(r"<sha256>[0-9a-f]{64}</sha256>", f"<sha256>{digest}</sha256>", raw)
    if count != 2:
        raise SystemExit(f"expected 2 sha256 tags, updated {count}")
    update.write_text(raw, encoding="utf-8")
    print(package)
    print(digest)

if __name__ == "__main__":
    main()

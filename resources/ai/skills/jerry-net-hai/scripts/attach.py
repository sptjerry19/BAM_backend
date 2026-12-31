"""Attach the approved drawing modules to a classic Jerry What-if episode."""

import argparse
import json
import sys
from pathlib import Path


SKILL = Path(__file__).resolve().parents[1]
SOURCE = SKILL / "assets" / "net-hai"
REQUIRED = {"index.js", "rig.js", "motion.js", "san.png", "san-ngang.png"}
IMPORT = "import { createNetHai } from './assets/net-hai/index.js';"


def validate_episode(root):
    cfg = json.loads((root / "episode.json").read_text(encoding="utf-8-sig"))
    if not isinstance(cfg, dict):
        raise ValueError("Invalid episode.json")
    mode = cfg.get("mode")
    if mode not in ("long", "wide", "wide-preview", "vertical", "preview"):
        raise ValueError("Expected a What-if master or standalone episode. Attach before preparing Shorts.")
    wide = mode in ("long", "wide", "wide-preview")
    if cfg.get("size") != ([1920, 1080] if wide else [1080, 1920]):
        raise ValueError("episode.json size does not match its mode")
    if cfg.get("render_style", "classic") != "classic" or (root / "cinema.js").exists():
        raise ValueError("Only classic 2D episodes are supported")
    for name in ("index.html", "film.js", "kit.js", "engine.js"):
        if not (root / name).is_file():
            raise ValueError(f"Incomplete What-if episode, missing {name}")


def starter_files(root):
    """Only replace untouched What If scaffolding. Never retrofit an existing production."""
    stock = SKILL.parent / "jerry-whatif" / "assets"
    wide = json.loads((root / "episode.json").read_text(encoding="utf-8-sig"))["size"][0] == 1920
    story = stock / ("template-wide" if wide else "template")
    for path in (root / "voice", root / "out", root / "net-hai-lips.js", root / "events.json"):
        if path.exists() or path.is_symlink() or path.resolve() != path:
            raise ValueError(f"--starter requires a fresh episode, found {path.name}")
    files = {}
    for name, folder in (("film.js", story), ("cover.js", stock / "kit"), ("lines.json", story)):
        dst = root / name
        if (dst.is_symlink() or not dst.is_file() or dst.stat().st_nlink != 1
                or dst.read_bytes() != (folder / name).read_bytes()):
            raise ValueError(f"--starter requires the unedited What If template for {name}")
        files[dst] = b"[]\n" if name == "lines.json" else (SKILL / "references" / name).read_bytes()
    return files


def attach(root, check=False, starter=False):
    root = root.resolve()
    validate_episode(root)
    templates = starter_files(root) if starter else {}
    dest = root / "assets" / "net-hai"
    names = REQUIRED | {p.name for p in SOURCE.glob("*.js")}
    pending = {}
    conflicts = []
    for path in (dest.parent, dest):
        if (path.is_symlink() or path.resolve() != path
                or (hasattr(path, "is_junction") and path.is_junction())
                or (path.exists() and not path.is_dir())):
            raise ValueError(f"Expected a local directory at {path}")
    # Check every existing destination before adding any missing files.
    for name in sorted(names):
        src, dst = SOURCE / name, dest / name
        if src.is_symlink() or not src.is_file() or not src.stat().st_size:
            raise ValueError(f"Missing or invalid skill asset {src}")
        data = src.read_bytes()
        if dst.is_symlink() or (dst.exists() and (not dst.is_file() or dst.read_bytes() != data)):
            conflicts.append(name)
        elif not dst.exists():
            pending[dst] = data
    if conflicts:
        raise ValueError("Conflicting assets, nothing overwritten: " + ", ".join(conflicts))
    if check and pending:
        raise ValueError("Missing assets: " + ", ".join(p.name for p in pending))
    if pending:
        dest.mkdir(parents=True, exist_ok=True)
        for dst, data in pending.items():
            with dst.open("xb") as out:
                out.write(data)
    if templates:
        (root / "voice").mkdir()
        for name in ("dur.json", "words.json"):
            with (root / "voice" / name).open("xb") as out:
                out.write(b"{}\n")
        for dst, data in templates.items():
            dst.write_bytes(data)
        print("Starter: silent 80-frame visual test only. Write episode shots, mix and lines before build.")
    print(f"OK: {len(names)} assets, {len(pending)} added in {dest}")
    print(IMPORT)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("episode", type=Path, help="Folder created by jerry-whatif")
    options = parser.add_mutually_exclusive_group()
    options.add_argument("--starter", action="store_true", help="Install silent film and cover examples in a pristine template")
    options.add_argument("--check", action="store_true", help="Compare all asset bytes without writing")
    args = parser.parse_args()
    try:
        attach(args.episode, args.check, args.starter)
    except (OSError, ValueError) as exc:
        sys.exit(f"jerry-net-hai: {exc}")


if __name__ == "__main__":
    main()

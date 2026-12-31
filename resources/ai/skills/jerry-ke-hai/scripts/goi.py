"""Kiểm tập phim đã đủ gói giao chưa: MP4, thumbnail.jpg, POST.md và lời có điểm nhấn."""
import argparse
import json
from pathlib import Path
import re
import subprocess
import sys

ROOT = Path(__file__).resolve().parents[5]
PARTS = ("TikTok", "YouTube Shorts", "Bình luận ghim", "Tệp đăng")


def size(path):
    out = subprocess.run(["ffprobe", "-v", "error", "-select_streams", "v:0", "-show_entries",
                          "stream=codec_name,width,height", "-of", "json", str(path)],
                         capture_output=True, text=True, encoding="utf-8")
    streams = json.loads(out.stdout or "{}").get("streams")
    return (streams[0]["codec_name"], streams[0]["width"], streams[0]["height"]) if streams else None


def post_errors(ep, titles):
    path = ep/"POST.md"
    if not path.is_file():
        return ["Thiếu POST.md"]
    text, bad = path.read_text(encoding="utf-8-sig"), []
    title = re.match(r"\s*# (.+)", text)
    if not title:
        bad.append("POST.md: dòng đầu phải là '# Tiêu đề'")
    elif titles is not None and title[1].strip() not in titles:
        bad.append(f"Tiêu đề chưa có trong created-post-titles.md: {title[1].strip()}")
    blocks = {h.strip(): b.strip() for h, b in re.findall(r"^## (.+)\n([\s\S]*?)(?=^## |\Z)", text, re.M)}
    for name in PARTS:
        body = next((b for h, b in blocks.items() if name in h), None)
        if not body:
            bad.append(f"POST.md: thiếu hoặc để trống mục '{name}'")
        elif name in PARTS[:2] and not re.search(r"#\w", body):
            bad.append(f"POST.md: mục '{name}' chưa có hashtag")
    if "<điền" in text:
        bad.append("POST.md: còn chỗ '<điền' chưa viết")
    for link in re.findall(r"\]\(([^)]+)\)", text):
        if "://" not in link and not (ep/link).is_file():
            bad.append(f"POST.md: liên kết hỏng {link}")
    return bad


def errors(ep, flat=False, demo=False):
    bad = []
    films = list(ep.glob("*.mp4"))
    film = size(films[0]) if len(films) == 1 else None
    if not film:
        bad.append(f"Cần đúng một phim MP4 đọc được ở thư mục tập, đang có {len(films)}")
    thumb = ep/"thumbnail.jpg"
    pic = size(thumb) if thumb.is_file() else None
    if not pic or pic[0] != "mjpeg":
        bad.append("Thiếu thumbnail.jpg hoặc ảnh không phải JPEG")
    else:
        if film and pic[1:] != film[1:]:
            bad.append(f"thumbnail.jpg {pic[1]}×{pic[2]} khác khổ phim {film[1]}×{film[2]}")
        if thumb.stat().st_size > 2_000_000:
            bad.append("thumbnail.jpg nặng hơn 2 MB")
    listing = ROOT/"social-content-starter"/"created-post-titles.md"
    titles = None
    if listing.is_file() and not demo:
        titles = {x[2:].strip() for x in listing.read_text(encoding="utf-8-sig").splitlines() if x.startswith("- ")}
    if not listing.is_file() and not demo:
        bad.append("Thiếu danh sách tiêu đề của dự án")
    bad += post_errors(ep, titles)
    if not flat:
        voices = [p for p in ep.glob("**/lines.json") if (p.parent/"narration.wav").is_file()]
        if not any("accents" in line for p in voices for line in json.loads(p.read_text(encoding="utf-8-sig"))):
            bad.append("Lời chưa có điểm nhấn. Đánh dấu *nhấn*, **gắt** rồi dựng lại giọng")
    return bad


def main():
    ap = argparse.ArgumentParser(description=__doc__)
    ap.add_argument("tap", type=Path, help="Thư mục tập")
    ap.add_argument("--giong-phang", action="store_true", help="Chỉ khi người dùng yêu cầu giọng không nhấn")
    ap.add_argument("--demo", action="store_true", help="Bản thử chỉ miễn ghi danh sách tiêu đề")
    args = ap.parse_args()
    from duyet import run
    ep = args.tap.resolve()
    bad = run(ep, errors(ep, args.giong_phang, args.demo), args.giong_phang)
    print("\n".join(["CHƯA ĐỦ GÓI:", *("- "+b for b in bad)]) if bad else "Đủ gói: MP4, thumbnail.jpg, POST.md.")
    sys.exit(bool(bad))


if __name__ == "__main__":
    main()

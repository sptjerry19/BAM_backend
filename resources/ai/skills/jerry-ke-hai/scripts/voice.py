"""Build dry Nam Minh lines, paced narration and frame cues for Jerry Nét Hài."""
import argparse
import hashlib
import asyncio
from itertools import groupby
import json
import math
from pathlib import Path
import re
import subprocess
import sys
import tempfile
import unicodedata

import numpy as np
import soundfile as sf

SKILL = Path(__file__).resolve().parents[1]
def speaker_ids():
    # Cùng nguồn với bộ vẽ. Không chạy mã JS khi đọc danh mục.
    source = (SKILL/"assets/studio/players.js").read_text(encoding="utf8")
    extra = json.loads(source.split("export const players = ", 1)[1].strip().removesuffix(";"))
    return frozenset(extra) | frozenset("off jerry ban nu sep giamdoc hlv le bao mai khoa binh thao loc".split())

SPEAKERS = speaker_ids()
SR = 48000
FPS = 30
# Rate, pitch offset, pause after speech, gain, pitch contour. Calibrated with takes.py and mix.py.
PRESETS = {
    "mo":       (9, 1, .15, 1, [1.02, 1.025, 1, .957]),
    "lo":       (5, -4, .19, 1, []),
    "gia":      (3, -10, .40, 1, [1.02, 1, .985, .94]),
    "hoi":      (13, 3, .18, 1, [.99, 1.05, 1.015, 1.02]),
    "khoe":     (15, 9, .02, 1, [1, 1.05, 1.016, 1.06]),
    "nhan":     (12, 13, .26, 1, [.995, 1.08, 1.04, .99]),
    "lenh1":    (5, -7, .58, 1.16, [1.04, 1.07, .99, .95]),
    "lenh2":    (3, 1, .60, 1.17, [1.06, 1.08, .99, .97]),
    "vat":      (13, 0, .13, 1, []),
    "du":       (0, -11, .10, 1, []),
    "gai":      (14, -8, .36, 1.06, [.96, .99, 1.04, 1.02, .98, 1, 1.03, .95]),
    "damdong":  (14, 7, .13, 1, []),
    "cuoiguong":(4, 4, .40, 1, [1.075, 1.017, .96, .93]),
    "khung":    (11, -9, .49, 1, [1, .98, 1.065, .95]),
    "don":      (13, -2, .05, 1, []),
    "vo":       (19, 11, .29, 1.08, [.98, 1.06, 1.04, .97]),
    "thi":      (14, -4, .12, .81, [.97, 1.01, 1, .955]),
    "goi":      (-7, 17, .18, .86, [1.04, 1.075, .97, .91]),
    "xin":      (6, 19, .50, 1.02, [1.03, 1.07, 1.04, .966, .87]),
    "u":        (-8, -10, .21, .8, []),
    "giaiket":  (1, -8, .64, .88, [1.02, .99, .94, .91]),
    "lat":      (17, 8, .02, 1, [1.04, 1.04, 1, .96]),
    "chot":     (6, -5, 1.20, 1, [1.045, 1, .97, .935]),
}
# Marked words, *nhấn* and **gắt**, only get louder: dB above the rest of the narration.
# Scene pitch belongs at synthesis time. Avoid resampling natural takes.
LOUDER = {1: 3, 2: 5.5}
REST_DB = -5  # Everything unmarked steps back by this much, which leaves the room for marked words.



def load(path):
    return json.loads(path.read_text(encoding="utf-8-sig"))


def dump(path, obj):
    path.write_text(json.dumps(obj, ensure_ascii=False, indent=1), encoding="utf-8")


def check(condition, why):
    if not condition:
        raise ValueError(why)


def norm(s):
    return re.sub(r"[^\w]", "", unicodedata.normalize("NFC", s).casefold())


def unmark(text):
    """Strip *nhấn* / **gắt** and return the spoken text with a level (0, 1, 2) for each word."""
    text = " ".join(text.split())
    clean, levels = "", []
    for part in re.split(r"(\*\*[^*]+\*\*|\*[^*]+\*)", text):
        stars = re.fullmatch(r"(\*{1,2})[^*]+\1", part)
        level = len(stars[1]) if stars else 0
        part = part.strip("*") if level else part
        clean += part
        levels += [level] * len(part)
    check("*" not in clean, f"Dấu nhấn chưa đóng: {text}")
    out, i = [], 0
    for word in clean.split():
        i = clean.index(word, i)
        out.append(max([v for c, v in zip(word, levels[i:]) if c.isalnum()], default=0))
        i += len(word)
    return clean, out


def prepare(rows):
    check(isinstance(rows, list) and rows, "Cần một danh sách câu.")
    seen = set()
    for row in rows:
        i = row["id"]
        check(re.fullmatch("[a-zA-Z0-9_-]+", i) and i.lower() not in seen, f"ID trùng hoặc sai: {i}")
        seen.add(i.lower())
        check(row["tone"] in PRESETS, f"{i}: tone chưa có trong PRESETS")
        check(row.get("speaker", "off") in SPEAKERS, f"{i}: sai vai")
        row["text"], row["accents"] = unmark(row["text"])
        tokens = row["text"].split()
        check(tokens and all(norm(w) for w in tokens), f"{i}: viết dấu câu liền chữ")
        check(not (set(row) - {"id","text","tone","speaker","breaks","hold","cut","fade_ms","accents","scene","rate","say","pitch","db","pause_ms"}), f"{i}: trường lạ")
        if "scene" in row:
            check(re.fullmatch("[a-zA-Z0-9_-]+",str(row["scene"])), f"{i}: sai scene")
        for key,lo,hi in (("pitch",-15,24),("rate",-20,30),("db",-12,6)):
            check(type(row.get(key,0)) is int and lo<=row.get(key,0)<=hi, f"{i}: {key} ngoài khoảng {lo}..{hi}")
        if "pause_ms" in row:
            check("scene" in row and type(row["pause_ms"]) is int and 60<=row["pause_ms"]<=1000,
                  f"{i}: pause_ms cần scene và số nguyên 60..1000")
        check("pitch" not in row or "scene" in row, "pitch cần thu theo scene")
        for spoken in (row["text"],row.get("say",row["text"])):
            check(not re.search(r"\[[^\]]+\]|<[^>]+>",spoken),
                  f"{i}: tách chỉ đạo diễn và thẻ SSML khỏi lời Nam Minh")
        said = row.get("say", row["text"]).split()
        check([norm(w) for w in said] == [norm(w) for w in tokens], f"{i}: say chỉ được khác text ở dấu câu")
        splits = row.get("breaks", list(range(3, len(tokens), 3)))
        check(splits == sorted(set(splits)) and all(type(k) is int and 0 < k < len(tokens) for k in splits),
              f"{i}: kiểm tra vị trí ngắt phụ đề")
        row["breaks"] = splits
        hold = row.get("hold", PRESETS[row["tone"]][2])
        check(math.isfinite(hold) and hold >= 0, f"{i}: hold phải từ 0 trở lên")
    grouped = ["scene" in r for r in rows]
    check(all(grouped) or not any(grouped), "Đặt scene cho mọi câu hoặc bỏ hết.")
    if all(grouped):
        ids = [str(s) for s, _ in groupby(rows, key=lambda r: r["scene"])]
        for _, group in groupby(rows, key=lambda r:r["scene"]):
            part=list(group)
            for key, default in (("pitch",0),("rate",4)):
                check(all(key not in r or r[key]==part[0].get(key,default) for r in part[1:]), f"Đổi {key} cần tách scene")
        check(len(ids) == len(set(ids)), "Các câu cùng scene phải đứng liền nhau.")
    return " ".join(r["text"] for r in rows)


async def record(text, target):
    import edge_tts
    for attempt in range(4):
        try:
            stream = edge_tts.Communicate(text, "vi-VN-NamMinhNeural", rate="+10%", pitch="-1Hz",
                                          boundary="WordBoundary", connect_timeout=10, receive_timeout=25)
            data = bytearray()
            words = []
            async for c in stream.stream():
                if c["type"] == "audio":
                    data.extend(c["data"])
                elif c["type"] == "WordBoundary":
                    words.append([c["text"], c["offset"] / 1e7, c["duration"] / 1e7])
            if not words or not data:
                raise RuntimeError("Thiếu tiếng hoặc mốc từ.")
            (target / "take.mp3").write_bytes(data)
            dump(target / "take.json", words)
            return
        except (edge_tts.exceptions.NoAudioReceived, asyncio.TimeoutError) as exc:
            if attempt == 3:
                raise RuntimeError("Chưa nhận được tiếng từ Nam Minh sau 4 lần.") from exc
            await asyncio.sleep(2 + attempt)


async def record_scenes(rows, takes):
    """One natural take per scene, saved as soon as it arrives so a flaky service can be resumed."""
    import edge_tts
    takes.mkdir(parents=True, exist_ok=True)
    limit = asyncio.Semaphore(2)

    async def one(scene, part):
        text = " ".join(r.get("say", r["text"]) for r in part)
        rate, note = part[0].get("rate", 4), takes/f"{scene}.json"
        pitch = part[0].get("pitch",0)
        if note.is_file() and (takes/f"{scene}.mp3").is_file() and [load(note).get(k,0) for k in ("text","rate","pitch")]==[text,rate,pitch]:
            return None
        async with limit:
            for attempt in range(9):
                try:
                    data, words = bytearray(), []
                    async for c in edge_tts.Communicate(text, "vi-VN-NamMinhNeural", rate=f"{rate:+d}%", pitch=f"{pitch:+d}Hz", boundary="WordBoundary",
                                                        connect_timeout=8, receive_timeout=10).stream():
                        if c["type"] == "audio":
                            data.extend(c["data"])
                        elif c["type"] == "WordBoundary":
                            words.append([c["text"], c["offset"]/1e7, c["duration"]/1e7])
                    if data and len(words) == len(text.split()):
                        (takes/f"{scene}.mp3").write_bytes(data)
                        dump(note, dict(text=text, rate=rate, pitch=pitch, words=words))
                        return None
                except (edge_tts.exceptions.EdgeTTSException, asyncio.TimeoutError, OSError):
                    pass
                await asyncio.sleep(min(3,1+attempt))
        return str(scene)

    missing = [m for m in await asyncio.gather(*(one(s, list(g)) for s, g in groupby(rows, key=lambda r: r["scene"]))) if m]
    check(not missing, f"Dịch vụ chưa trả tiếng cho cảnh {', '.join(missing)}. Các cảnh khác đã lưu ở {takes}. Chạy lại lệnh này.")


def join_scenes(rows, takes, target, scratch):
    """Level whole scenes, never single lines, so the reader's own rise and fall survives."""
    audio, words, n = [], [], 0
    local = load(takes/"phan-vai.json") if (takes/"phan-vai.json").is_file() else None
    if local is not None:
        from phan_vai import plan
        check(plan(rows,local)==local,"Bảng phân vai chưa khớp kịch bản")
    for scene, group in groupby(rows, key=lambda r: r["scene"]):
        group=list(group)
        row=group[0]
        cfg=load(takes/f"{scene}.json")
        check(cfg.get("pitch",0)==row.get("pitch",0) and cfg["rate"]==row.get("rate",4), f"Cảnh {scene}: khác tông hoặc tốc độ. Thu lại cảnh này.")
        part = " ".join(r["text"] for r in group).split()
        target_text = " ".join(r.get("say", r["text"]) for r in group)
        check(cfg.get("text")==target_text, f"Cảnh {scene}: lời hoặc dấu câu khác bản thu. Thu lại đúng cảnh.")
        take = cfg["words"]
        check([norm(w) for w in part] == [norm(w) for w, *_ in take], f"Cảnh {scene}: lời khác bản thu, thu lại")
        source = takes/f"{scene}.mp3"
        if local is not None or cfg.get("engine")=="vieneu":
            from phan_vai import role
            source=takes/f"{scene}.wav"
            actors={role(r.get('speaker','off')) for r in group}
            check(local is not None and cfg.get("engine")=="vieneu" and actors=={cfg.get("actor")}
                  and local[cfg["actor"]]==cfg.get("voice"),f"Cảnh {scene}: sai giọng hoặc lẫn vai")
            check(hashlib.sha256(source.read_bytes()).hexdigest()==cfg.get("sha256"),f"Cảnh {scene}: WAV đã thay đổi")
            check(not any(r.get("rate",0) or r.get("pitch",0) for r in group),
                  f"Cảnh {scene}: VieNeu không dùng rate/pitch")
            check(len(take)==len(part) and all(0<=a and b>0 and a+b<=sf.info(source).duration+.001
                  for _,a,b in take),f"Cảnh {scene}: kiểm mốc từ trong WAV")
            for r in group:r["_local_voice"]=cfg["voice"]
        ff("-i", source, "-ar", SR, "-ac", 1, "-c:a", "pcm_f32le", scratch/"scene.wav")
        x, _ = sf.read(scratch/"scene.wav")
        loud = x[abs(x) > .01]
        x = x*min(.16/np.sqrt(np.mean(loud*loud)), .95/abs(x).max())
        words += [[w, t+n/SR, d] for w, t, d in take]
        audio.append(x)
        n += len(x)
    sf.write(target/"take.wav", np.concatenate(audio), SR, subtype="FLOAT")
    dump(target/"take.json", words)


def ff(*args):
    subprocess.run(["ffmpeg", "-nostdin", "-v", "error", "-y", *map(str, args)], check=True)


def accent(z, levels, starts):
    """Loudness only: the finished voice times a smooth gain, same length, same pitch, no clipping."""
    n, gain = len(z), np.full(len(z), float(REST_DB))
    edges = []
    for k, s in enumerate(starts):  # Change level at the quietest point next to each word boundary.
        c = round(max(0, s)*SR)
        a, b = max(0, c-1900), min(n, c+960)
        env = np.convolve(abs(z[a:b]), np.ones(240)/240, "same") if b-a > 240 else [0]
        edges.append(0 if not k else max(edges[-1], a+int(np.argmin(env))))
    edges.append(n)
    line = np.sqrt(np.mean(z*z))
    for k, v in enumerate(levels):
        seg = z[edges[k]:edges[k+1]]
        if v and len(seg) > 960:
            weak = 20*np.log10(line/np.sqrt(np.sort(seg*seg)[len(seg)//4:].mean()+1e-9))
            room = 20*np.log10(.8/abs(seg).max())
            gain[edges[k]:edges[k+1]] = min(REST_DB+LOUDER[v]+np.clip(weak, 0, 4), room)
    w = np.hanning(1440)
    return z*10**(np.convolve(np.pad(gain, 720, "edge"), w/w.sum(), "same")[720:720+n]/20)


def perform(y, tone, scratch):
    rate, pitch, _, _, contour = PRESETS[tone]
    y = y.copy()
    y[:160] *= np.linspace(0, 1, 160)
    y[-200:] *= np.linspace(1, 0, 200)
    if contour:
        var = np.interp(np.linspace(0, 1, len(y)), np.linspace(0, 1, len(contour)), contour)
        if tone in ("goi", "xin"):
            var += .022 * np.sin(np.arange(len(y))*2*np.pi*7/SR)
        warp = np.cumsum(var)
        warp *= (len(y)-1) / warp[-1]
        y = np.interp(warp, np.arange(len(y)), y)
    sf.write(scratch/"part.wav", y, SR)
    scale = 1 + pitch*.006
    speed = (100 + rate) / 110
    ff("-i", scratch/"part.wav", "-af",
       f"asetrate={round(SR*scale)},aresample={SR},atempo={speed/scale:.6f}", scratch/"line.wav")
    z, _ = sf.read(scratch/"line.wav")
    return np.tanh(z*.18/(np.sqrt(np.mean(z*z))+.00001))*.95, speed


def tighten(y, times, most=.15):
    """Trim silence at commas to `most` seconds. Removes silence only and moves the word times with it."""
    quiet = np.convolve(abs(y), np.ones(480)/480, "same") < .005
    keep, i = np.ones(len(y), bool), 0
    while i < len(y):
        k = i
        while k < len(y) and quiet[k] == quiet[i]:
            k += 1
        if quiet[i] and i and k < len(y) and k-i > most*SR:
            keep[i+round(most*SR/2):k-round(most*SR/2)] = False
        i = k
    gone = np.concatenate([[0], np.cumsum(~keep)])
    return y[keep], [[w, round(v-gone[min(len(y), max(0, round(v*SR)))]/SR, 3)] for w, v in times]


def tc(t):
    ms = round(t*1000)
    hours, ms = divmod(ms, 3600000)
    minutes, ms = divmod(ms, 60000)
    seconds, ms = divmod(ms, 1000)
    return f"{hours:02}:{minutes:02}:{seconds:02},{ms:03}"


def assemble(rows, src, out, scratch):
    raw = load(src/"take.json")
    tokens = [w for row in rows for w in row["text"].split()]
    check(len(tokens) == len(raw), f"Lời có {len(tokens)} từ, bản thu có {len(raw)}. Kiểm tra số và viết tắt.")
    for j, (word, start, length) in enumerate(raw):
        check(norm(word) == norm(tokens[j]), f"Từ {j+1} khác bản thu: {tokens[j]} / {word}")
        check(start >= 0 and length > 0 and (not j or raw[j-1][1] < start), f"Sai thời gian từ {j+1}")
    natural = "scene" in rows[0]
    ff("-i", src/("take.wav" if natural else "take.mp3"), "-ar", SR, "-ac", 1, "-c:a", "pcm_f32le" if natural else "pcm_s16le", scratch/"take.wav")
    x, _ = sf.read(scratch/"take.wav")
    check(raw[-1][1] < len(x)/SR, "Thiếu đoạn cuối bản thu")
    (out/"voice").mkdir()
    lines, caps = [], []
    marked = any(any(row["accents"]) for row in rows)
    t, j, a0 = .04, 0, 0
    for row in rows:
        i, tone = row["id"], row["tone"]
        words = row["text"].split()
        w = raw[j:j+len(words)]
        j += len(w)
        end = w[-1][1] + w[-1][2]
        a1 = row.get("cut", len(x)/SR if j == len(raw) else (end + raw[j][1])/2)
        check(0 <= a0 < a1 <= len(x)/SR and a0 < w[0][1]+w[0][2] and a1 > w[-1][1],
              f"{i}: kiểm tra mốc cắt")
        y = x[round(a0*SR):round(a1*SR)]
        nz = np.where(abs(y) > .01)[0]
        check(len(nz) and nz[-1]-nz[0] >= 200, f"{i}: mất tiếng")
        start = max(0, nz[0]-960)
        y = y[start:nz[-1]+1760]
        if natural:  # The take is already acted. Only soften the two cut points.
            z, speed = y.copy(), 1
            z[:160] *= np.linspace(0, 1, 160)
            z[-480:] *= np.linspace(1, 0, 480)
        else:
            z, speed = perform(y, tone, scratch)
        hold = row.get("hold", PRESETS[tone][2])
        times = [[u, round((v-a0-start/SR)/speed, 3)] for u, v, _ in w]
        if natural:
            # Retain intentional hesitations. Never insert silence inside a vowel.
            if "pause_ms" in row:
                z, times = tighten(z, times, row["pause_ms"]/1000)
            else:
                z, times = tighten(z, times)
        if marked:
            z = accent(z, row["accents"], [v for _, v in times])
        if row.get("db"):
            z *= min(10**(row["db"]/20), .94/max(1e-8,abs(z).max()))
        sf.write(out/"voice"/(i+".wav"), z, SR)
        d = len(z)/SR
        line = dict(id=i, text=row["text"], t=round(t, 3), d=d, hold=hold, words=times,
                    tone=tone, speaker=row.get("speaker","off"))
        if natural:
            line.update(scene=row["scene"], db=row.get("db",0))
            if "_local_voice" in row:line["voice"]=row["_local_voice"]
        if any(row["accents"]):
            line["accents"] = row["accents"]
        lines.append(line)
        cuts = [0, *row["breaks"], len(words)]
        for l, r in zip(cuts, cuts[1:]):
            begin = max(0, times[l][1])
            stop = times[r][1] if r < len(words) else d+min(.19, hold*.81)
            check(0 <= begin < stop <= d+hold+.001, f"{i}: xem lại ngắt phụ đề")
            caps.append(dict(text=" ".join(words[l:r]), t=round(line["t"]+begin,3),
                             end=round(line["t"]+stop,3)))
        a0, t = a1, t+d+hold
    for prev, nxt in zip(caps, caps[1:]):
        prev["end"] = min(prev["end"], nxt["t"])
    n = math.ceil((lines[-1]["t"]+lines[-1]["d"]+lines[-1]["hold"]+.04)*FPS)
    track = np.zeros(n*(SR//FPS))
    for row, line in zip(rows, lines):
        x, _ = sf.read(out/"voice"/(line["id"]+".wav"))
        fade = round(row.get("fade_ms",0)*SR/1000)
        check(0 <= fade < len(x), f"{line['id']}: fade_ms ngoài câu")
        if fade:
            x[-fade:] *= np.linspace(1,0,fade)**1.3
        a = round(line["t"]*SR)
        track[a:a+len(x)] += x*(1 if natural else PRESETS[line["tone"]][3])
    check(abs(track).max() < 1, "Giọng bị quá mức. Giảm gain của câu lớn nhất.")
    sf.write(out/"narration.wav", track, SR, subtype="FLOAT")
    dump(out/"lines.json", lines)
    dump(out/"timing.json", dict(lines=lines,caps=caps,N=n))
    (out/"phu-de.srt").write_text("".join(
        f"{k}\n{tc(a['t'])} --> {tc(a['end'])}\n{a['text']}\n\n" for k,a in enumerate(caps,1)), encoding="utf-8")
    print(f"{len(lines)} câu, {len(caps)} cụm phụ đề, {n} khung, {n/FPS:.3f} s")
    hits = [(line["t"]+max(0,w[1]), w[0], v) for line in lines for w, v in zip(line["words"], line.get("accents", [])) if v]
    print("Nhấn: " + (" · ".join(f"{t:.2f}s {'GẮT ' if v == 2 else ''}{w}" for t, w, v in hits) or "không có"))
    if not hits:
        print("CẢNH BÁO: lời chưa đánh dấu nhấn nên giọng sẽ đều. Dùng *nhấn* và **gắt** trong text.")
    elif len(hits) > .4*len(tokens):
        print("CẢNH BÁO: nhấn hơn 40% số từ. Bỏ bớt để chỗ gây cười còn nổi.")


def main():
    ap = argparse.ArgumentParser(description=__doc__)
    ap.add_argument("score", type=Path, help="Kịch bản JSON")
    ap.add_argument("out", type=Path, help="Thư mục tập mới, chưa tồn tại")
    source = ap.add_mutually_exclusive_group(required=True)
    source.add_argument("--input", type=Path, help="Đọc take.mp3 và take.json có sẵn")
    source.add_argument("--speak", action="store_true", help="Gửi lời mới tới dịch vụ đọc Nam Minh")
    ap.add_argument("--takes", type=Path, help="Nơi giữ bản thu từng cảnh khi câu có scene. Mặc định <out>-thu")
    ap.add_argument("--lips", action="store_true", help="Căn khẩu hình bằng Jerry Nét Hài")
    args = ap.parse_args()
    rows = load(args.score)
    text = prepare(rows)
    lips = SKILL.parent/"jerry-net-hai"/"scripts"/"lips.py"
    check(not args.lips or lips.is_file(), "Không tìm thấy jerry-net-hai/scripts/lips.py")
    out = args.out.resolve()
    check(not out.exists(), f"Chọn thư mục mới để bảo toàn bản cũ: {out}")
    out.parent.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory(dir=out.parent) as tmp:
        scratch = Path(tmp)
        build = scratch/"build"
        build.mkdir()
        if "scene" in rows[0]:
            takes = args.input or args.takes or out.with_name(out.name+"-thu")
            if args.speak:
                asyncio.run(record_scenes(rows, takes))
            join_scenes(rows, takes, build, scratch)
            args.input = None
        elif args.speak:
            asyncio.run(record(text, build))
        assemble(rows, args.input or build, build, scratch)
        if args.lips:
            subprocess.run([sys.executable, "-B", str(lips), str(build)], check=True)
        build.rename(out)
    print(out)


if __name__ == "__main__":
    try:
        main()
    except (ValueError, KeyError, TypeError, OSError, RuntimeError, subprocess.CalledProcessError) as exc:
        sys.exit(f"Lỗi dựng lời: {exc}")


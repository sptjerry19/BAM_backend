"""Chọn cách đọc qua so sánh giấu tên. Tất cả thao tác đều ngoại tuyến."""
from pathlib import Path
import argparse
import hashlib
import json
import re
import secrets
import unicodedata

import numpy as np
import soundfile as sf

SR = 48000
KEY = {"vo","lenh1","lenh2","xin","chot"}
AXES = ("tieng_viet","tu_nhien","dien_xuat","nhip","dong_nhat")
QA = Path("qa/thu-giong")

def load(path):
    return json.loads(path.read_text(encoding="utf-8-sig"))

def save(path,data):
    path.write_text(json.dumps(data,ensure_ascii=False,indent=2),encoding="utf-8")

def sha(p):
    return hashlib.sha256(p.read_bytes()).hexdigest()

def check(ok,msg):
    if not ok:
        raise ValueError(msg)

def clean(text):
    return re.findall(r"\w+",unicodedata.normalize("NFC",text).casefold())

def open_voice(p):
    if not (p/"timing.json").is_file():
        p=p/"voice"
    lines=load(p/"timing.json")["lines"]
    data,sr=sf.read(p/"narration.wav")
    check(sr==SR and data.ndim==1 and np.isfinite(data).all(),"Cần lời sạch mono 48 kHz")
    check(len({l["id"] for l in lines})==len(lines)>0,"ID trùng hoặc không có lời")
    prev=0
    for l in lines:
        check(l["d"]>0 and l["t"]>=prev-.002 and l["t"]+l["d"]<=len(data)/SR+.002,
              "Mốc giọng sai "+l["id"])
        prev=l["t"]+l["d"]
    return lines,data

def stats(x):
    # 10 ms RMS windows. The estimate measures vocal delivery, not perceived LUFS.
    n=len(x)//480
    check(n>2,"Mẫu quá ngắn")
    rms=np.sqrt(np.mean(x[:480*n].reshape(n,480)**2,axis=1))
    active=rms>max(.001,rms.max()*.032)
    check(active.any(),"Mẫu không có lời")
    level=np.sqrt(np.mean(rms[active]**2))
    voiced=np.flatnonzero(rms>.005)
    check(len(voiced)>0,"Mức lời quá nhỏ")
    pause=int(max(np.diff(voiced),default=1)-1)*10
    return float(level),pause

def profile(lines,x):
    rows=[]
    prev=None
    for l in lines:
        a,b=round(l["t"]*SR),round((l["t"]+l["d"])*SR)
        env,pause=stats(x[a:b])
        rows.append(dict(id=l["id"],t=l["t"],active_rms_db=round(20*np.log10(env),2),
                         inner_gap_ms=pause, gap_before_ms=None if prev is None else round((a-prev)/48)))
        prev=b
    return rows

def required(lines):
    ids={l["id"] for l in lines if l["tone"] in KEY}
    ids.add(lines[-1]["id"])
    return ids

def extract(lines,x,ids,words=None):
    i=next((i for i,l in enumerate(lines) if l["id"]==ids[0]),None)
    check(i is not None,"Thiếu ID đầu cụm "+ids[0])
    if words is None:
        group=lines[i:i+len(ids)]
        check([l["id"] for l in group]==ids,"Các ID cần liền nhau và đúng thứ tự")
    else:
        group=[]
        for l in lines[i:]:
            group.append(l)
            if len(clean(" ".join(g["text"] for g in group)))>=len(words):
                break
    text=" ".join(g["text"] for g in group)
    check(words is None or words==clean(text),"Hai bản khác lời tại "+ids[0])
    a,b=group[0]["t"],group[-1]["t"]+group[-1]["d"]
    check(b-a<=8,"Chia cụm ngắn hơn 8 giây để nghe rõ "+ids[0])
    return text,x[round(a*SR):round(b*SR)]

def pair(a,b):
    a=a/stats(a)[0]
    b=b/stats(b)[0]
    # A file that is only louder must not pass as another performance.
    check(len(a)!=len(b) or np.corrcoef(a,b)[0,1]<.99995,
          "Hai bản trùng cách đọc. Đổi nhịp, điểm ngắt hoặc cách phát lời.")
    gain=min(.105,.85/max(abs(a).max(),abs(b).max()))
    return a*gain,b*gain

def compare(ep,other,cues):
    root=ep/QA
    check(not root.exists(),"Giữ phiếu cũ. Lưu trữ thư mục qa/thu-giong trước khi so lại.")
    lines,x=open_voice(ep)
    alt,y=open_voice(other)
    must=required(lines)
    if not cues:
        cues=[l["id"] for l in lines if l["id"] in must]
    seen=set()
    gaps=np.zeros(int(.4*SR))
    buf=[np.zeros(4800)]
    key={"wav":sha(ep/"voice/narration.wav"),"timing":sha(ep/"voice/timing.json"),
         "script":sha(ep/"kich-ban.json"),"pairs":[]}
    ballot=[]
    for cue in cues:
        ids=cue.split(",")
        check(not seen.intersection(ids),"Cụm chồng nhau "+cue)
        seen.update(ids)
        text,a=extract(lines,x,ids)
        _,b=extract(alt,y,ids,clean(text))
        a,b=pair(a,b)
        first=secrets.choice([False,True])
        p,q=(a,b) if first else (b,a)
        start=sum(map(len,buf))
        buf.extend([p,gaps,q,gaps,gaps])
        key["pairs"].append(dict(cue=cue,current="A" if first else "B",start=start,nA=len(p),nB=len(q)))
        ballot.append(dict(cue=cue,text=text,A=round(start/SR,3),B=round((start+len(p)+len(gaps))/SR,3),
                           intent="",choice="",scores=dict.fromkeys(AXES,None),errors=None,why=""))
    check(must<=seen,"Cần thêm cụm "+", ".join(sorted(must-seen)))
    root.mkdir(parents=True)
    sf.write(root/"nghe-AB.wav",np.concatenate(buf),SR,subtype="PCM_24")
    key["audio"]=sha(root/"nghe-AB.wav")
    save(root/"doi-chieu.json",key)
    save(root/"muc-giong.json",profile(lines,x))
    save(root/"phieu.json",dict(audio=key["audio"],pairs=ballot))
    print(root/"nghe-AB.wav")
    print("Nghe A rồi B theo phieu.json trước khi mở doi-chieu.json.")

def audit(ep):
    root=ep/QA
    check((root/"phieu.json").is_file(),"Thiếu so giọng. Dùng nghe.py --so trước khi ghép hình.")
    key=load(root/"doi-chieu.json")
    form=load(root/"phieu.json")
    check(key["audio"]==form["audio"]==sha(root/"nghe-AB.wav"),"Phiếu lệch tệp A/B")
    check(key["wav"]==sha(ep/"voice/narration.wav") and key["timing"]==sha(ep/"voice/timing.json")
          and key["script"]==sha(ep/"kich-ban.json"),"Lời, kịch bản hoặc nhịp đã đổi. So lại.")
    lines,x=open_voice(ep)
    ab,sr=sf.read(root/"nghe-AB.wav")
    check(sr==SR and ab.ndim==1,"Sai định dạng A/B")
    check(len(key["pairs"])==len(form["pairs"]),"Số cặp khác phiếu")
    bad,seen,notes=[],set(),set()
    for truth,review in zip(key["pairs"],form["pairs"]):
        cue=truth["cue"]
        ids=cue.split(",")
        check(cue==review["cue"] and not seen.intersection(ids),"Sai thứ tự hoặc trùng cụm "+cue)
        text,wav=extract(lines,x,ids)
        seen.update(ids)
        start=truth["start"]
        a=ab[start:start+truth["nA"]]
        j=start+truth["nA"]+19200
        b=ab[j:j+truth["nB"]]
        check(truth["current"] in ("A","B") and review["text"]==text,"Sai cụm "+cue)
        check(abs(20*np.log10(stats(a)[0]/stats(b)[0]))<=.15,"Chưa cân mức nghe "+cue)
        pair(a,b)
        sel=a if truth["current"]=="A" else b
        check(len(wav)==len(sel) and np.corrcoef(wav,sel)[0,1]>.99999,"Bản dựng khác mẫu đã nghe "+cue)
        def need(ok,message):
            if not ok:
                bad.append(cue+" · "+message)
        need(review.get("choice")==truth["current"],"Chưa chọn bản đang dựng hoặc bản khác diễn tốt hơn")
        scores=review.get("scores",{})
        values=[scores.get(k) for k in AXES]
        need(all(type(v) is int and 4<=v<=5 for v in values) and sum(values)>=22,
             "Thiếu điểm hoặc chưa đạt 22/25 với từng tiêu chí ≥4")
        why=review.get("why","").strip()
        need(len(review.get("intent","").strip())>=6 and len(why)>=24 and why not in notes,
             "Thiếu ý diễn và nhận xét riêng khi nghe hai bản")
        notes.add(why)
        need(review.get("errors")==[],"Còn lỗi nghe được hoặc chưa kiểm lỗi")
    check(required(lines)<=seen,"Thiếu câu quát, van hoặc chốt")
    return bad

def variant(ep,dest):
    """Draft B locally. Only change the scenes that contain a critical beat."""
    import voice
    rows=load(ep/"kich-ban.json")
    voice.prepare([dict(r) for r in rows])
    check(all("scene" in r for r in rows),"Bản thử cần kịch bản có scene")
    must=required(rows)
    moods={}
    edits={}
    for row in rows:
        if row["id"] in must:
            moods.setdefault(row["scene"],row["tone"])
    for row in rows:
        if row["scene"] not in moods:
            continue
        if row["scene"] not in edits:
            tone=moods[row["scene"]]
            pace,offset={"xin":(-6,2),"chot":(-5,-2),"lenh1":(5,-3),"lenh2":(5,-3)}.get(tone,(-5,3))
            old=row.get("rate",4)
            new=old+pace if -20<=old+pace<=30 else old-pace
            edits[row["scene"]]=(new,max(-15,min(24,row.get("pitch",0)+offset)))
        row["rate"],row["pitch"]=edits[row["scene"]]
    voice.prepare([dict(r) for r in rows])
    check(not dest.exists(),"Đã có bản B, chọn tên khác để giữ bản trước")
    dest.parent.mkdir(parents=True,exist_ok=True)
    save(dest,rows)
    print(dest)

if __name__=="__main__":
    ap=argparse.ArgumentParser(description=__doc__)
    ap.add_argument("tap",type=Path)
    group=ap.add_mutually_exclusive_group(required=True)
    group.add_argument("--so",type=Path,help="Thư mục tập khác hoặc thư mục chứa narration.wav và timing.json")
    group.add_argument("--kiem",action="store_true")
    group.add_argument("--bien-the",type=Path,help="Soạn bản B để thu, chỉ ghi JSON")
    ap.add_argument("--cum",nargs="+",help="Cụm các ID liền nhau, ví dụ miss,mine boss,beg,plead go late")
    args=ap.parse_args()
    try:
        if args.so:
            compare(args.tap,args.so,args.cum)
        elif args.bien_the:
            variant(args.tap,args.bien_the)
        else:
            bad=audit(args.tap)
            if bad:
                raise SystemExit("\n".join(bad))
            print("Đạt duyệt lời sạch. Vẫn phải kiểm lại bản phim.")
    except (OSError,KeyError,ValueError,TypeError,RuntimeError) as exc:
        raise SystemExit("Không thể duyệt giọng. "+str(exc))


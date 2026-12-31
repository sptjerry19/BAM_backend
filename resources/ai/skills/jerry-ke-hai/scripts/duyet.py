"""Strict portrait animation checks. Never auto-fill the creative review."""
import hashlib
import json
import math
from pathlib import Path
import re
import subprocess
from fractions import Fraction
import numpy as np

def read(p):
    return json.loads(p.read_text(encoding='utf-8-sig'))

def digest(p):
    with p.open('rb') as f:
        return hashlib.file_digest(f, 'sha256').hexdigest() if hasattr(hashlib,'file_digest') else hashlib.sha256(f.read()).hexdigest()

def pcm(path):
    blob = subprocess.check_output(['ffmpeg','-nostdin','-v','error','-xerror','-i',str(path),
                                    '-vn','-ac','1','-ar','48000','-f','f32le','-'])
    return np.frombuffer(blob,dtype='<f4')

def pitch_stats(samples):
    """Rough voiced-frame F0 in Hz, 40 ms windows and 10 ms steps, for direction only."""
    from scipy.signal import find_peaks, resample_poly
    x=resample_poly(samples.astype(float),1,6)
    values=[]
    for i in range(0,len(x)-320,80):
        y=x[i:i+320]
        if np.std(y)<.01:
            continue
        y=y-y.mean()
        r=np.correlate(y,y,'full')[319:]
        r/=r[0]+1e-10
        peaks=find_peaks(r)[0]
        peaks=peaks[(peaks>=21)&(peaks<=105)]
        if len(peaks) and max(r[peaks])>.48:
            values.append(8000/peaks[np.argmax(r[peaks])])
    return np.round(np.percentile(values,[10,50,90])).astype(int).tolist() if len(values)>=6 else []

def stamp(seconds):
    m,ms=divmod(round(seconds*1000),1000)
    h,s=divmod(m,3600)
    return f'{h:02}:{s//60:02}:{s%60:02},{ms:03}'

def inspect(ep,report,flat):
    qa=ep/'qa'
    voice=ep/'voice'
    film,=ep.glob('*.mp4')
    failures=report['errors']
    def require(ok,msg):
        if not ok and msg not in failures:
            failures.append(msg)
    timing=read(voice/'timing.json')
    frames=read(qa/'frames.json')
    events=read(qa/'audio.json')
    script=read(ep/'kich-ban.json')
    lines,caps,n=timing['lines'],timing['caps'],timing['N']
    files=[film,ep/'thumbnail.jpg',ep/'POST.md',ep/'kich-ban.json',voice/'timing.json',voice/'phu-de.srt',
           voice/'narration.wav',qa/'frames.json',qa/'audio.json']
    import nghe
    # The delivery test is independent of the mix and must bind to the final narration.
    proof=ep/nghe.QA
    try:
        issues=nghe.audit(ep)
        failures.extend(issues)
        report["audition"]={"status":"FAIL" if issues else "PASS",
                            "groups":[p["cue"] for p in read(proof/"phieu.json")["pairs"]]}
        files.extend(proof/f for f in ("phieu.json","doi-chieu.json","nghe-AB.wav"))
    except (OSError,ValueError,TypeError,KeyError,RuntimeError) as exc:
        report["audition"]={"status":"FAIL"}
        failures.append("Duyệt giọng chưa xong. "+str(exc))
    groups={}
    for row in script:
        if 'scene' in row:
            groups.setdefault(str(row['scene']),[]).append(row)
    mapping=ep/'thu'/'phan-vai.json'
    local=read(mapping) if mapping.exists() else None
    if local is not None:
        from phan_vai import plan,role
        require(plan(script,local)==local,'Sai giọng hoặc trùng vai trong bản phân vai')
        files.append(mapping)
        for line in lines:
            require(local.get(role(line['speaker']))==line.get('voice'),'Sai giọng '+line['id'])
    elif any('voice' in line for line in lines):
        require(False,'Thiếu thu/phan-vai.json cho bản đa giọng')
    for key,rows in groups.items():
        if not re.fullmatch(r'[a-zA-Z0-9_-]+',key):
            raise ValueError('Mã cảnh không hợp lệ')
        path=ep/'thu'/f'{key}.json'
        take=read(path)
        files.append(path)
        if local is not None:
            raw=ep/'thu'/f'{key}.wav'
            actor=role(rows[0].get('speaker','off'))
            require(all(role(r.get('speaker','off'))==actor for r in rows)
                    and take.get('engine')=='vieneu' and take.get('actor')==actor
                    and take.get('voice')==local[actor] and digest(raw)==take.get('sha256'),
                    'Sai WAV hoặc đổi người đọc cảnh '+key)
            require(take.get('alignment')=='reviewed','Chưa nghe và rà lại mốc từ cục bộ '+key)
            files.append(raw)
        wanted=' '.join(row.get('say',row['text']).replace('*','') for row in rows)
        require(take['text']==wanted and take.get('pitch',0)==rows[0].get('pitch',0)
                and take['rate']==rows[0].get('rate',4),'Sai lời, cao độ hoặc tốc độ bản thu cảnh '+key)
    report['sha256']={p.relative_to(ep).as_posix():digest(p) for p in files}
    report['bundle']=hashlib.sha256(json.dumps(report['sha256'],sort_keys=True).encode()).hexdigest()
    streams=read_probe(film)
    video,=[s for s in streams if s['codec_type']=='video']
    audio,=[s for s in streams if s['codec_type']=='audio']
    fps=float(Fraction(video['avg_frame_rate']))
    require((video['width'],video['height'],video['codec_name'],video['pix_fmt'],fps)==
            (1080,1920,'h264','yuv420p',30),'Sai khổ, codec, màu hoặc tốc độ 1080×1920 H.264 yuv420p 30 fps')
    require(audio['codec_name']=='aac' and int(audio['sample_rate'])==48000,'Cần AAC 48 kHz')
    require(int(video['nb_frames'])==len(frames)==n and max(abs(float(s['duration'])-n/30) for s in (audio,video))<=1/30,
            'Lệch thời lượng, nhật ký hoặc số khung')
    report.update(seconds=n/30,frames=len(frames),shots=1+sum(a['shot']!=b['shot'] for a,b in zip(frames,frames[1:])),
                  locations=sorted({f['set'] for f in frames}),roles=sorted({r for f in frames for r in f['roles']}))
    cmd=['ffmpeg','-nostdin','-hide_banner','-nostats','-xerror','-i',str(film),
         '-vf','blackdetect=d=0.07:pix_th=0.06,freezedetect=n=-60dB:d=1.4',
         '-af','ebur128=peak=true','-f','null','-']
    log=subprocess.run(cmd,capture_output=True,check=True).stderr.decode(errors='replace')
    defects=re.findall(r'(?:black_start:|freeze_start: )[\d.]+',log)
    require(not defects,'Đen hoặc đứng hình '+str(defects[:6]))
    loud=float(re.findall(r'I:\s*([-\d.]+) LUFS',log)[-1])
    peak=float(re.findall(r'Peak:\s*([-\d.]+) dBFS',log)[-1])
    report.update(LUFS=loud,true_peak_dBTP=peak)
    require(-16<=loud<=-13 and peak<=-1,'Âm tổng ngoài −16…−13 LUFS hoặc đỉnh vượt −1 dBTP')
    mix,vo=pcm(film),pcm(voice/'narration.wav')
    require(max(abs(len(a)-n*1600) for a in (mix,vo))<=1600,'Tiếng lệch quá 1 khung')
    require(len(lines)==len(script) and bool(lines),'Kịch bản lệch bản thu')
    levels=[]
    report["dry_voice"]=nghe.profile(lines,vo)
    report["listen_again"]=[]
    for i,(line,stats) in enumerate(zip(lines,report["dry_voice"])):
        if i:
            prev=lines[i-1]
            start=round((prev["t"]+prev["d"])*48000)
            stop=round(line["t"]*48000)
            require(abs((stop-start)/48000-prev["hold"])<=.002,"Khoảng nghỉ lệch mốc "+line["id"])
            if stop-start>4800:
                rest=vo[start+960:stop-960]
                require(np.max(abs(rest))<.01,"Lời sạch lấn khoảng nghỉ trước "+line["id"])
            delta=stats["active_rms_db"]-report["dry_voice"][i-1]["active_rms_db"]
            if line["tone"] in ("lenh1","lenh2","vo") and delta<1.5:
                report["listen_again"].append(line["id"]+" · Lệnh gần mức câu trước, nghe lại độ bật")
        if line["tone"]=="chot" and ("..." in line["text"] or "…" in line["text"]) and stats["inner_gap_ms"]<180:
            report["listen_again"].append(line["id"]+" · Kiểm tra khoảng ngập ngừng ở câu chốt")
    for row,l in zip(script,lines):
        key=l['id']
        require(row['id']==key and row['text'].replace('*','').strip()==l['text'] and
                row.get('speaker','off')==l['speaker'],'Sai lời hoặc vai '+key)
        a,b=l['t'],l['t']+l['d']
        s=slice(round(a*48000),round(b*48000))
        power=float(np.mean(mix[s]**2))
        db=10*math.log10(max(1e-12,power))
        corr=float(np.corrcoef(mix[s],vo[s])[0,1]) if power>0 and np.std(vo[s])>0 else 0
        require(corr>=.65 and db>=-32,'Mất lời, lấn giọng hoặc lệch tiếng '+key)
        levels.append(dict(id=key,rms_db=round(db,2),correlation=round(corr,3),
                           voice_f0_hz_p10_p50_p90=pitch_stats(vo[s])))
        if l['speaker']!='off':
            require(frames[round((a+b)*15)].get('talking')==l['speaker'],'Sai vai ở giữa câu '+key)
    report['voice']=levels
    spread=float(np.ptp(np.percentile([r['rms_db'] for r in levels],[10,90])))
    report['range_p90_p10_db']=round(spread,2)
    if not flat:
        require(any(2 in l.get('accents',[]) for l in lines),'Thiếu nhấn gắt trong bản dùng để dựng')
        if n>=300:
            medians=[r['voice_f0_hz_p10_p50_p90'][1] for r in levels if r['voice_f0_hz_p10_p50_p90']]
            require(len(medians)>=2 and max(medians)-min(medians)>=15,'Cao độ đo được giữa các câu chưa đủ tương phản')
            require(spread>=3,'Chênh mức giọng dưới 3 dB')
            dry_range=float(np.ptp(np.percentile([l['active_rms_db'] for l in report['dry_voice']],[10,90])))
            report['active_range_p90_p10_db']=round(dry_range,2)
            require(dry_range>=3,'Lời sạch thiếu tương phản. Kiểm lại cách diễn trước khi phối.')
            require(any(320<=l['gap_before_ms']<=1100 for l in report['dry_voice'][1:]) or
                    any(320<=l['inner_gap_ms']<=1000 for l in report['dry_voice']),
                    'Thiếu nhịp im trong chuyện')
    require(n/30-lines[-1]['t']-lines[-1]['d']>=.32,'Cắt cụt phản ứng cuối')
    prev=0
    srt=[]
    for i,c in enumerate(caps,1):
        a,b,text=c['t'],c['end'],c['text']
        require(prev<=a+.001 and b-a>=.28 and b<=n/30+.001 and 0<len(text)<=26,'Cụm chữ sai ở '+str(i))
        require(frames[round(15*(a+b))].get('caption',[None])[0]==text,'Thiếu chữ giữa cụm '+str(i))
        prev=b
        srt.append(f'{i}\n{stamp(a)} --> {stamp(b)}\n{text}')
    require(bool(caps) and (voice/'phu-de.srt').read_text(encoding='utf-8-sig').strip()=='\n\n'.join(srt),'SRT sai lời hoặc lệch mốc')
    require(' '.join(c['text'] for c in caps)==' '.join(l['text'] for l in lines),'Phụ đề thiếu hoặc thừa lời')
    report['captions']=len(caps)
    marks={}
    contacts={}
    floor=None
    roles={l['id']:l['speaker'] for l in lines}
    for i,f in enumerate(frames):
        if i==0 or f['shot']!=frames[i-1]['shot']:
            floor=None
        require(f['id'] in roles,'Mốc hình không có trong lời')
        if 'talking' in f:
            require(roles.get(f['id'])==f['talking'],'Lời ngoài hình hoặc sai vai đang phát âm')
        require(bool(f['shot'] and f['set'] and f['id']),'Mất thông tin cảnh')
        if 'talking' in f:
            require(f['talking'] in f['roles'],'Miệng ngoài cảnh')
        if 'caption' in f:
            require(150<=f['caption'][1]<=1152,'Chữ ngoài vùng an toàn')
        if 'event' in f:
            k=f['event']
            require(k not in marks,'Trùng sự kiện '+k)
            marks[k]=i
        if 'rise' in f:
            base=f['feetY']+f['rise']
            if floor is None:
                floor=base
            require(f['rise']>=0 and abs(base-floor)<=1,'Xuyên sàn hoặc trôi mốc đất')
        if 'strings' in f or 'cork' in f:
            require(len(f['strings'])==len(f['cork'])==2,'Thiếu tọa độ tiếp xúc')
    require(set(marks)==set(events),'Thiếu hoặc thừa sự kiện hình và tiếng')
    if any('cork' in f for f in frames):
        require(any(k.startswith(('hit','preview')) for k in marks),'Thiếu kiểm va chạm')
    if any(f.get('rise',0)>0 for f in frames):
        require(any(k.startswith('land') for k in marks),'Thiếu kiểm tiếp đất')
    for k,i in marks.items():
        t=events[k]
        require(abs(i-30*t)<=1,'Tiếng lệch quá một khung '+k)
        if k.startswith(('hit','preview')):
            f=frames[i]
            dist=math.dist(f['strings'],f['cork'])
            if dist>6 and abs(30*t-i)>.01:
                # Fast swings can straddle two sampled poses. Require actual crossing within the string bed.
                j=math.floor(30*t)
                u=30*t-j
                def pos(tag):
                    return (1-u)*np.array(frames[j][tag])+u*np.array(frames[j+1][tag])
                dist=math.dist(pos('strings'),pos('cork'))
            require(dist<=18,'Cầu trượt mặt dây '+k)
            contacts[k]=round(dist,2)
        if k.startswith('land'):
            f=frames[i]
            require(f['rise']<=1 and any(x.get('rise',0)>4 for x in frames[max(0,i-6):i]),'Tiếp đất sai '+k)
    report.update(events=marks,contact_error_px=contacts)
    review=read(qa/'review.json') if (qa/'review.json').is_file() else {}
    require(review.get('bundle')==report['bundle'],'Thiếu biên bản hoặc bản giao đã thay đổi')
    for warning in report["listen_again"]:
        key=warning.split(" · ")[0]
        note=review.get("voice",{}).get("rechecks",{}).get(key,"")
        require(isinstance(note,str) and len(note.strip())>=24,"Thiếu nhận xét nghe lại "+warning)
    seen=set()
    for item in ('identity','staging','physics','voice','timing','cover'):
        note=review.get(item,{})
        detail=note.get('evidence','').strip()
        require(note.get('ok') is True and len(detail)>=24 and detail not in seen,'Chưa xem/nghe và duyệt '+item)
        seen.add(detail)

def read_probe(p):
    r=subprocess.check_output(['ffprobe','-v','error','-show_streams','-of','json',str(p)])
    return json.loads(r)['streams']

def run(ep,bad,flat=False):
    report={'errors':list(bad),'flat_voice_exemption':flat}
    try:
        inspect(ep,report,flat)
    except Exception as exc:
        report['errors'].append(f'Không thể kiểm đủ dữ liệu. {type(exc).__name__} {exc}')
    report['status']='FAIL' if report['errors'] else 'PASS'
    (ep/'qa').mkdir(exist_ok=True)
    (ep/'qa'/'report.json').write_text(json.dumps(report,ensure_ascii=False,indent=2),encoding='utf-8')
    return report['errors']


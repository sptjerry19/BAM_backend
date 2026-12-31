"""Machine measurements only. Never records human approval."""
from pathlib import Path
import sys, subprocess, re, json, unicodedata
import numpy as np, soundfile as sf, soxr
from voicecheck import validate,load,read,dump,digest,check
from build import format_check,fingerprint
from boundaries import inspect
H=Path(__file__).resolve().parent
candidate='--candidate' in sys.argv
out=H/'out'
F=out/'candidate.mp4' if candidate else H/(H.name+'.mp4')
report=out/('candidate.json' if candidate else 'qa.json')
q=dict(technical='INCOMPLETE',asr='NOT_RUN',listening='UNVERIFIED',visual='UNVERIFIED',status='awaiting_review')
dump(report,q)
cfg=load(H/'episode.json'); events=load(H/'events.json'); ev=events['ev']
d=events['dur'];format_check(cfg,d)
dur=validate(H,events); q['sha256']=digest(F)
if not candidate:
    meta=load(out/'build.json')
    check(meta['sha256']==q['sha256'] and meta['inputs']==fingerprint(H),'Rebuild after source change')
    for k,p in [('events','events.json'),('mix','mix.py'),('audio','audio.py'),('recordings','voice/recordings.json'),('subtitles','subtitles_vi.srt')]:
        check(meta[k]==digest(H/p),f'Stale build: {p}')
probe=json.loads(subprocess.check_output(['ffprobe','-v','error','-show_streams','-of','json',str(F)]))
v=next(s for s in probe['streams'] if s['codec_type']=='video')
a=next(s for s in probe['streams'] if s['codec_type']=='audio')
check([v['width'],v['height']]==cfg['size'] and v['avg_frame_rate']=='24/1' and v['codec_name']=='h264' and a['codec_name']=='aac','Wrong media format')
check(abs(float(v['duration'])-d)<.08 and abs(float(a['duration'])-d)<.12,'Audio/video length mismatch')
info=subprocess.run(['ffmpeg','-hide_banner','-xerror','-i',str(F),'-vf','blackdetect=d=0.06:pix_th=0.06','-af','ebur128=peak=true','-f','null','-'],capture_output=True,check=True).stderr.decode('utf8','replace')
check('black_start' not in info,'Black frames detected')
I=float(re.findall(r'I:\s+(-?[\d.]+) LUFS',info)[-1]); P=float(re.findall(r'Peak:\s+(-?[\d.]+) dBFS',info)[-1])
check(-15.5<=I<=-13 and P<=-1,f'Loudness {I} LUFS / {P} dBTP')
W=out/'final16.wav'
subprocess.run(['ffmpeg','-v','error','-y','-i',str(F),'-vn','-ac','1','-ar','16000',str(W)],check=True)
x,sr=sf.read(W)
def db(z):return 20*np.log10(np.sqrt(np.mean(z**2))+1e-9)
vo=sorted([e for e in ev if e['type']=='vo'],key=lambda e:e['t'])
levels={}
for e in vo:
    i=e['id']; clip,s=sf.read(H/'voice'/(i+'.wav')); clip=soxr.resample(clip,s,sr)
    a0=int(e['t']*sr)
    def section(k): return x[max(0,a0+k):max(0,a0+k)+len(clip)]
    best=max(range(-480,481,4),key=lambda k: np.dot(section(k),clip[:len(section(k))]))
    y=section(best); z=clip[:len(y)]; gain=np.dot(y,z)/max(np.dot(z,z),1e-9)
    r=db(gain*z)-db(y-gain*z)
    check(abs(best)<=320 and r>=4,f'{i}: {r:.1f} dB, {best/sr:.3f} s')
    levels[i]=round(float(r),2)
texts=load(H/'lines.json')
mean=float(np.mean([len(s.split()) for l in texts for s in re.split(r'[.!?]+',l['text']) if s.strip()]))
srt=out/'candidate.srt' if candidate else H/'subtitles_vi.srt'
poster=out/'candidate.jpg' if candidate else H/'poster.jpg'
caps=[e for e in ev if e['type']=='cap']
check(poster.stat().st_size>0 and caps and read(srt).count(' --> ')==len(caps),'Missing poster or cues')
check(all(0<=c['t']<c['t1']<=d+.001 and c['text'].strip() for c in caps),'Caption timing or text invalid')
gaps=[round(b['t']-a['t']-dur[a['id']],3) for a,b in zip(vo,vo[1:])]
q.update(technical='PASS',duration=d,lufs=I,peak_dbtp=P,voice_db=levels,mean_syllables=round(mean,2),
         speech_pct=round(sum(dur.values())*100/d,2),gaps=gaps,first_voice=vo[0]['t'],
         markers_inside_voice=sum(any(a['t']<e['t']<a['t']+dur[a['id']] for a in vo) for e in ev if e['type']=='cut'))
if candidate:
    dump(report,q);print('Candidate technical checks passed');sys.exit(0)
q['cuts']=inspect(H,F,events,cfg)
# Flag an isolated impact sound, never treat an onset as proof of a hit.
q['impact_review']=[dict(time=round(e['t'],3),effect=e['type'],frame=round(e['t']*24)) for e in ev if e['type'] in ('tok','smash','pop','twang')]
q['retention_review']=[dict(start=round(a,3),length=round(b-a,3)) for a,b in zip([e['t'] for e in ev if e['type']=='cut'],[e['t'] for e in ev if e['type']=='cut'][1:]+[d]) if b-a>=6]
q['notes']=['Mean sentence length above 6'] if mean>6 else []
if q['first_voice']>.8:q['notes'].append('Review opening delay')
if not q['markers_inside_voice']:q['notes'].append('Consider bridging one shot change with narration')
if cfg['mode']=='long' and max(gaps,default=0)<3:q['notes'].append('Review space for silent reactions')
q['documents_pending']=[p for p in ('FACTS.md','POST.md','TREATMENT.md','CREDITS') if not (H/p).is_file() or not read(H/p).strip() or '<điền' in read(H/p)]
q['asr']='SKIPPED'
if '--no-asr' not in sys.argv:
    try:
        from faster_whisper import WhisperModel
        model=WhisperModel('small',device='cpu',compute_type='int8')
        segments=[dict(start=s.start,end=s.end,text=unicodedata.normalize('NFC',s.text.strip())) for s in model.transcribe(str(W),language='vi',condition_on_previous_text=False)[0]]
        dump(out/'transcript.json',segments)
        q['asr']='REVIEW_REQUIRED' if segments else 'EMPTY'
        for s in segments: print(round(s['start'],2),s['text'])
    except Exception as exc: q.update(asr='UNAVAILABLE',asr_error=str(exc))
dump(report,q)
print('Technical PASS | ASR',q['asr'],'| awaiting_review',q['cuts'],'pending',q['documents_pending'],q['notes'])

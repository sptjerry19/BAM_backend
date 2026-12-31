"""Write editorial checkpoints for the exact media version. This never publishes."""
from pathlib import Path
from voicecheck import load,check,digest,dump
import csv,sys,subprocess
H=Path(__file__).resolve().parent
out=H/'out';q=load(out/'qa.json')
media=H/(H.name+'.mp4')
check(q['technical']=='PASS' and q['sha256']==digest(media),'Run QA on the current MP4')
ev=load(H/'events.json')['ev'];duration=q['duration']; cuts=[e for e in ev if e['type']=='cut']
voices=[e for e in ev if e['type']=='vo'];dur=load(H/'voice/dur.json')
rows={e['id']:e['classification'] for e in csv.DictReader((out/'cuts/markers.csv').open(encoding='utf-8-sig'))}
with (out/'shots.csv').open('w',encoding='utf-8-sig',newline='') as f:
    w=csv.writer(f);w.writerow(['id','start','end','picture','vo','sfx','caption'])
    for c,b in zip(cuts,cuts[1:]+[dict(t=duration)]):
        x,y=c['t'],b['t']; span=[e for e in ev if x<=e['t']<y]
        w.writerow([c['id'],round(x,3),round(y,3),rows.get(c['id'],'open'),
                    ','.join(e['id'] for e in voices if e['t']<y and e['t']+dur[e['id']]>x),
                    ','.join(e['type'] for e in span if e['type'] not in ('vo','cap','cut')),
                    ' '.join(e['text'] for e in span if e['type']=='cap')])
folder=out/('review-'+q['sha256'][:12]);folder.mkdir(exist_ok=True)
width=258 if load(H/'episode.json')['size'][0]>1080 else 144
subprocess.run(['ffmpeg','-v','error','-y','-i',str(media),'-vf',f'fps=1/2:start_time=0,scale={width}:-2,tile=5x6','-fps_mode','vfr',str(folder/'sheet-%03d.jpg')],check=True)
form=folder/'review.json'
if not form.exists():
    dump(form,dict(sha256=q['sha256'],asr=q['asr'],critical_lines=[],listened_by=None,
        checks={k:None for k in ['silent_hook','roles_and_sides','counter_and_facts','contacts_and_sfx','payoff_and_question','captions','framing','cover','originality','rights']},
        risks=[],status='awaiting_review'))
print(folder)

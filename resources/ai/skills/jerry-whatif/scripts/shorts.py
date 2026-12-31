"""Prepare independent 9:16 edits from the checked 16:9 timeline, then render and verify."""
from pathlib import Path
import json,sys,argparse,shutil,subprocess,os,tempfile
from new_episode import ASSETS,scaffold,write,clean
sys.path.insert(0,str(ASSETS/'kit'))
from voicecheck import check,load,digest,validate,dump,chapters
from build import format_check,fingerprint

def events_duration(h):
    return load(h/'events.json')['dur']

def master(h):
    cfg=load(h/'episode.json')
    check((h/'events.json').is_file() and (h/'out/qa.json').is_file(),'Build and check the master first')
    check(480<=events_duration(h)<=720,'Master must be 8–12 minutes')
    check(cfg['mode']=='long' and cfg['size']==[1920,1080] and cfg['shorts'] in (2,3),'Expected a long episode with 2 or 3 Shorts')
    events=load(h/'events.json'); format_check(cfg,events['dur']); validate(h,events)
    return cfg,events,verified(h)

def verified(h):
    f=h/(h.name+'.mp4'); sha=digest(f)
    qa=load(h/'out/qa.json'); b=load(h/'out/build.json')
    check(qa['technical']=='PASS' and sha==qa['sha256']==b['sha256'],'Run final QA for '+str(h))
    check(b['inputs']==fingerprint(h) and all(b[k]==digest(h/p) for k,p in [('events','events.json'),('mix','mix.py'),('audio','audio.py'),('recordings','voice/recordings.json'),('subtitles','subtitles_vi.srt')]),'Rebuild stale inputs: '+str(h))
    return sha

def plan(spec,events,durations):
    for key in ('title','hook','payoff'):
        check(isinstance(spec[key],str) and clean(spec[key]),'Missing '+key)
    check(len(spec['hook'].split())<=7,'Shorten opening text to 7 words')
    check(isinstance(spec['question'],list) and len(spec['question'])==2 and all(s.strip() for s in spec['question']),'Two lines for end question')
    seq=[]; voice={}; effects=[]; t=0
    for item in spec['segments']:
        a,b=item['start'],item['end']
        check(0<=a<b<=events['dur'] and b-a>=.25,'Out of range source segment')
        check(item.get('mode','focus') in ('focus','duo','wide'),'Unsupported segment mode')
        x=item.get('x',960); x2=item.get('to',x)
        check(304<=x<=1616 and 304<=x2<=1616,'Focus outside 16:9 safe crop')
        cuts=[]
        for e in events['ev']:
            u=e['t']; typ=e['type']
            if typ=='vo':
                i=e['id']; end=u+durations[i]
                if end<=a+.00001 or u>=b-.00001: continue
                check(a<=u+.00001 and end<=b+.00001,f'Cut inside voice {i}: {u:.3f}–{end:.3f}')
                check(i not in voice,f'Reused voice {i}')
                voice[i]=round(t+u-a,6)
            elif a<=u<b:
                if typ=='cut':
                    if u-a>.05 and b-u>.05: cuts.append(t+u-a)
                elif typ!='cap':
                    f=dict(e,t=t+u-a)
                    if 'd' in f:f['d']=min(f['d'],b-u)
                    effects.append(f)
        seq.append(dict(item,x=x,to=x2,at=t,cuts=cuts))
        t=round(t+b-a,6)
    check(voice and 45<=t+4<=60,f'Need 41–56 seconds of source plus 4 s question, got {t:g}')
    return dict(spec,segments=seq,vo=voice,effects=effects,end=t,duration=t+4)

def unique(plans):
    for k in ['title','hook','payoff','question']:
        check(len({clean(str(p[k])) for p in plans})==len(plans),'Repeated '+k)
    for i,p in enumerate(plans):
        for q in plans[:i]:
            def bins(r):return {k for s in r['segments'] for k in range(round(s['start']*10),round(s['end']*10))}
            x,y=bins(p),bins(q)
            check(len(x&y)<.7*min(len(x),len(y)),'Shorts use nearly the same source. Choose different story beats.')

def prepare(h,d,p,sha):
    scaffold(d,p['title'],'short')
    shutil.copytree(ASSETS/'short',d,dirs_exist_ok=True)
    if (h/'cinema.js').is_file():
        shutil.copy2(ASSETS/'cinema/cover.js',d/'cover.js')
    source=d/'source';source.mkdir()
    for f in h.iterdir():
        if f.is_file() and (f.suffix in ('.js','.mjs','.css','.html','.png','.svg') or f.name in ('lines.json','episode.json')): shutil.copy2(f,source/f.name)
    for name in ['fonts','assets']:
        if (h/name).is_dir():shutil.copytree(h/name,source/name)
    (source/'voice').mkdir()
    for name in ['dur.json','words.json']:shutil.copy2(h/'voice'/name,source/'voice'/name)
    ids=list(p['vo']); lines={l['id']:l for l in load(h/'lines.json')}
    write(d/'lines.json',[lines[i] for i in ids])
    (d/'voice').mkdir()
    for i in ids:
        for suffix in ['.wav','.raw.json','.mp3']:shutil.copy2(h/'voice'/(i+suffix),d/'voice'/(i+suffix))
    for name in ['dur.json','words.json','recordings.json']:
        data=load(h/'voice'/name);write(d/'voice'/name,{i:data[i] for i in ids})
    write(d/'edit.json',dict(p,source_sha256=sha))
    shutil.copy2(h/'FACTS.md',d/'FACTS.md')
    with (d/'CREDITS').open('a',encoding='utf8') as f:
        f.write('\nNguồn phim chính '+sha+'\n'+(h/'CREDITS').read_text(encoding='utf8'))
    (d/'TREATMENT.md').write_text('# '+p['title']+'\n\n'+p['hook']+'\n\n'+p['payoff']+'\n\n'+
        '\n'.join(f"- {s['start']}–{s['end']} s → {s['at']} s" for s in p['segments'])+'\n\n'+' '.join(p['question']),encoding='utf8')
    (d/'POST.md').write_text('# '+p['title']+'\n\nawaiting_review\n\n'+p.get('caption',p['hook']+' '+' '.join(p['question']))+'\n\n#JerryBadminton #CauLong #NeuNhu\n',encoding='utf8')

def run(h,action):
    cfg,events,sha=master(h); specs=load(h/'shorts.json')
    check(len([x for x in (h/'shorts').glob('short-*') if x.is_dir()])==cfg['shorts'] or action=='prepare','Missing or extra Shorts')
    check(len(specs)==cfg['shorts'],'Short count mismatch')
    plans=[plan(s,events,load(h/'voice/dur.json')) for s in specs];unique(plans)
    dest=h/'shorts'
    if action=='prepare':
        check(not dest.exists(),'Existing shorts preserved. Use render or verify. Archive before re-planning.')
        with tempfile.TemporaryDirectory(dir=h) as tmp:
            d=Path(tmp)/'shorts';d.mkdir()
            for n,p in enumerate(plans,1): prepare(h,d/f'short-{n:02}',p,sha)
            d.rename(dest)
        print('Prepared',dest);return
    result=[]
    for n,p in enumerate(plans,1):
        d=dest/f'short-{n:02}'
        check(load(d/'edit.json')==dict(p,source_sha256=sha),'Source or edit plan changed. Archive and re-prepare Shorts.')
        cfg_short=load(d/'episode.json')
        check(cfg_short['mode']=='short' and cfg_short['size']==[1080,1920],'Expected a portrait edit')
        if action=='render':
            subprocess.run([sys.executable,'build.py'],cwd=d,env={**os.environ,'NOTTS':'1','AUDIO':''},check=True)
            subprocess.run([sys.executable,'qa.py'],cwd=d,check=True)
            subprocess.run([sys.executable,'review.py'],cwd=d,check=True)
        check(abs(events_duration(d)-p['duration'])<.05 and 45<=events_duration(d)<=60,'Short runtime no longer matches its source edit')
        check({e['id']:round(e['t'],6) for e in load(d/'events.json')['ev'] if e['type']=='vo'}==p['vo'],'Short narration drift')
        check(all(digest(d/'voice'/(i+'.wav'))==digest(h/'voice'/(i+'.wav')) for i in p['vo']),'Short audio no longer matches master')
        result.append(dict(duration=p['duration'],source_ranges=[[s['start'],s['end']] for s in p['segments']],file=f'shorts/{d.name}/{d.name}.mp4',sha256=verified(d),title=p['title']))
    if action=='verify':
        chapter_lines=chapters(h,events)
        description=(h/'POST.md').read_text(encoding='utf8')
        check(all(line in description for line in chapter_lines),'Update POST.md with actual chapters')
        for d in [h]+[dest/f'short-{n:02}' for n in range(1,len(plans)+1)]:
            check(not load(d/'out/qa.json')['documents_pending'],f'Finish documents and rerun QA: {d}')
            check(all((d/f).is_file() and (d/f).read_text(encoding='utf8').strip() and '<điền' not in (d/f).read_text(encoding='utf8') for f in ('POST.md','CREDITS','FACTS.md','TREATMENT.md')),'Incomplete documents')
            review=load(d/'out'/('review-'+verified(d)[:12])/'review.json')
            check(review['sha256']==verified(d),'Stale review form')
            covers=load(d/'out/covers.json')
            check(covers['sha256']==verified(d) and covers['brief']==digest(d/'covers.json') and covers['art']==digest(d/'cover.js') and
                  all(digest(d/name)==value for name,value in covers['files'].items()),'Stale covers '+str(d))
        dump(h/'bundle.json',dict(master=h.name+'.mp4',duration=events['dur'],sha256=sha,shorts=result,status='awaiting_review'))
    print(action,len(result),'Shorts / awaiting_review')

if __name__=='__main__':
    ap=argparse.ArgumentParser(description=__doc__)
    ap.add_argument('episode',type=Path);ap.add_argument('action',choices=['prepare','render','verify'])
    a=ap.parse_args();run(a.episode.resolve(),a.action)

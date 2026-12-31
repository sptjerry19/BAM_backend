import hashlib, json, re, atexit
from pathlib import Path
from collections import Counter
from uuid import uuid4

VOICE,PITCH,RATE='vi-VN-NamMinhNeural','-3Hz','+16%'
def key(l):
    return hashlib.md5('|'.join([l.get('say') or l['text'],l.get('rate',RATE),VOICE,PITCH]).encode()).hexdigest()
def read(p): return Path(p).read_text(encoding='utf-8-sig')
def load(p): return json.loads(read(p))
def digest(p):
    h=hashlib.sha256()
    with Path(p).open('rb') as f:
        for b in iter(lambda:f.read(1024**2),b''): h.update(b)
    return h.hexdigest()
def dump(p,v):
    p=Path(p); temp=p.with_suffix('.'+uuid4().hex+'.tmp')
    temp.write_text(json.dumps(v,ensure_ascii=False,indent=2),encoding='utf8')
    temp.replace(p)
def check(ok,msg):
    if not ok: raise ValueError(msg)
def lock(root,filename):
    f=root/filename
    try: f.mkdir()
    except FileExistsError: raise SystemExit(f'Busy: {f}. Check for an active job before removing a stale lock.')
    atexit.register(f.rmdir)
def ids(lines):
    values=[l['id'] for l in lines]
    check(values,'Empty lines.json')
    for l in lines:
        check(l['id'].casefold() not in ('_batch','_piece') and re.fullmatch(r'[A-Za-z0-9_-]+',l['id']) and l['text'].strip(),f'Bad line {l}')
    dup=[i for i,n in Counter(x.casefold() for x in values).items() if n!=1]
    check(not dup,f'Duplicate line IDs: {dup}')
    return set(values)
def validate(root,events):
    import soundfile as sf
    v=root/'voice'; lines=load(root/'lines.json'); want=ids(lines)
    durations=load(v/'dur.json'); words=load(v/'words.json'); index=load(v/'recordings.json')
    spoken=[e['id'] for e in events['ev'] if e['type']=='vo']
    for label,actual in [('VO',spoken),('dur',durations),('words',words),('recordings',index)]:
        check(Counter(list(actual))==Counter(want),f'{label} mismatch: {want^set(actual)} / repeated {[i for i,n in Counter(list(actual)).items() if n>1]}')
    for l in lines:
        i=l['id']; wav=v/(i+'.wav'); raw=v/(i+'.raw.json')
        check(load(raw)['key']==key(l)==index[i]['key'],i+': stale TTS')
        check(index[i]['wav']==digest(wav) and index[i]['raw']==digest(raw) and index[i]['words']==words[i],i+': modified recording or timings')
        check(words[i] and durations[i]>0 and abs(sf.info(wav).duration-durations[i])<.002,i+': empty or stale duration')
    prev=0
    for e in sorted((e for e in events['ev'] if e['type']=='vo'),key=lambda e:e['t']):
        check(e['t']>=prev-.001,e['id']+': overlap')
        prev=e['t']+durations[e['id']]
    check(prev<=events['dur']+.001,'Last voice overrun')
    return durations

def chapters(root,events):
    spec=load(root/'chapters.json')
    times={e['id']:e['t'] for e in events['ev'] if e['type']=='cut'}
    rows=[];last=-1
    check(len(spec)>=2,'Add chapters to the long film')
    for item in spec:
        i=item['cut']
        check(i in times,f'Missing chapter marker {i}')
        t=int(times[i]+1e-6)
        check((rows or t==0) and t>last and t<events['dur'] and item['title'].strip(),f'Invalid chapter {i}')
        rows.append(f"{t//60:02d}:{t%60:02d} {item['title']}")
        last=t
    return rows

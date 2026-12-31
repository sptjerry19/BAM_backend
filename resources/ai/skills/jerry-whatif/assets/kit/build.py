"""Run with the Lemo Python. Only promote a technically checked candidate."""
import os,sys,subprocess,shutil
from pathlib import Path
from voicecheck import load,check,dump,digest,lock,validate,chapters
H=Path(__file__).resolve().parent
LIB=Path(os.environ.get('LIB',Path.home()/'lemo-opuscar')).expanduser()
if os.name=='nt' and str(LIB).startswith('\\') and not LIB.drive:
    LIB=Path.home()/'lemo-opuscar'
OUT=H/'out'
os.environ['LIB']=str(LIB)
def run(*cmd): subprocess.run(list(map(str,cmd)),cwd=LIB,check=True)
def fingerprint(root):
    files=[root/'index.html',root/'lines.json',root/'voice/words.json',root/'voice/dur.json',root/'episode.json']
    for sub in [root,root/'source',root/'fonts',root/'assets']:
        if sub.exists():
            files.extend(p for p in (sub.iterdir() if sub==root else sub.rglob('*')) if p.is_file() and
                         (sub!=root or p.suffix in ('.js','.css','.mjs','.png','.jpg','.svg') and p.name not in ['cover.js','thumbnail.jpg','poster.jpg','cover-A.jpg','cover-B.jpg']))
    if (root/'edit.json').exists(): files.append(root/'edit.json')
    return {str(p.relative_to(root)):digest(p) for p in files}
def format_check(cfg,d):
    check(cfg['min_seconds']-.001<=d<=cfg['max_seconds']+.001,
          f"Duration {d:.3f} outside {cfg['min_seconds']}–{cfg['max_seconds']} s")
def main():
    lock(H,'.build-lock')
    OUT.mkdir(exist_ok=True)
    cfg=load(H/'episode.json'); size='x'.join(map(str,cfg['size']))
    if not os.getenv('NOTTS'): run(sys.executable,H/'tts.py')
    lock(H,'.voice-lock')
    def render(task,*extra): run('node',f'core/render/{task}.mjs',H,'--size',size,*extra)
    render('events')
    events=load(H/'events.json'); format_check(cfg,events['dur']); validate(H,events)
    if cfg['mode']=='long':
        chapter_lines=chapters(H,events)
        (OUT/'chapters.txt').write_text('\n'.join(chapter_lines)+'\n',encoding='utf8')
    render('readcheck')
    sig=fingerprint(H); cache=OUT/'picture.json'; video=OUT/'video.mp4'
    if os.getenv('AUDIO'):
        old=load(cache)
        check(old['inputs']==sig and old['video']==digest(video),'Picture changed. Run a full build without AUDIO.')
    else:
        render('video','--fps',24,'--workers',os.getenv('WORKERS','2' if (H/'cinema.js').is_file() or (H/'source/cinema.js').is_file() else '5'),'--out',video)
        check(sig==fingerprint(H),'Sources changed while rendering')
        dump(cache,dict(inputs=sig,video=digest(video)))
    run(sys.executable,H/'mix.py')
    candidate=OUT/'candidate.mp4'
    shell=shutil.which('sh') or r'C:\Program Files\Git\bin\bash.exe'
    run(shell,'core/render/mux.sh',video,OUT/'mix.wav',candidate,24,1)
    run(sys.executable,'core/render/srt.py',OUT/'cues.json',OUT/'candidate.srt')
    poster=float(os.getenv('POSTER',min(9,events['dur']*.55)))
    check(0<=poster<events['dur'],'Poster outside film')
    run('ffmpeg','-v','error','-y','-ss',poster,'-i',candidate,'-frames:v',1,'-q:v',2,OUT/'candidate.jpg')
    run(sys.executable,H/'qa.py','--candidate','--no-asr')
    check(sig==fingerprint(H),'Sources changed during build')
    for src,name in [('candidate.srt','subtitles_vi.srt'),('candidate.jpg','poster.jpg'),('candidate.mp4',H.name+'.mp4')]:
        (OUT/src).replace(H/name)
    dump(OUT/'build.json',dict(sha256=digest(H/(H.name+'.mp4')),inputs=sig,events=digest(H/'events.json'),
                              mix=digest(H/'mix.py'),audio=digest(H/'audio.py'),recordings=digest(H/'voice/recordings.json'),
                              subtitles=digest(H/'subtitles_vi.srt')))
    print('TECHNICAL PASS / awaiting_review',H/(H.name+'.mp4'))
if __name__=='__main__': main()

"""Create a local Jerry What-if production. No publication or title registration."""
import argparse, csv, json, os, re, shutil, unicodedata
from pathlib import Path

ASSETS = Path(__file__).resolve().parents[1] / 'assets'
ROOT = next((p for p in ASSETS.parents if (p/'social-content-starter').is_dir()), Path.cwd())
def clean(s):
    return re.sub(r'\W+', ' ', unicodedata.normalize('NFC', s).casefold()).strip()

def scaffold(out, title, mode, count=0, seconds=None, style='classic'):
    wide = mode in ('long','wide','wide-preview')
    minimum, maximum = {'long':(480,720),'wide':(45,65),'vertical':(45,65),
                        'short':(45,60),'preview':(1,120),'wide-preview':(1,120)}[mode]
    if seconds is not None:
        minimum = maximum = seconds
    cinema = style=='cinema' and mode!='short'
    if cinema:
        three=Path(os.environ.get('LIB') or Path.home()/'lemo-opuscar')/'node_modules/three'
        if not all((three/f).is_file() for f in ('build/three.module.min.js','LICENSE')):
            raise FileNotFoundError('Three.js r170 required in lemo-opuscar/node_modules/three. Check LIB before creating a project.')
    out.mkdir()
    for folder in ['kit','template'] + (['template-wide'] if wide else []):
        shutil.copytree(ASSETS/folder, out, dirs_exist_ok=True,
                        ignore=shutil.ignore_patterns('__pycache__','*.pyc'))
    if wide:
        f=out/'index.html'
        f.write_text(f.read_text('utf8').replace('width="1080" height="1920"', 'width="1920" height="1080"'),encoding='utf8')
    if cinema:
        shutil.copytree(ASSETS/'cinema',out,dirs_exist_ok=True)
        shutil.copy2(three/'build/three.module.min.js',out)
        (out/'assets').mkdir(exist_ok=True)
        shutil.copy2(three/'LICENSE',out/'assets/THREE-LICENSE.txt')
        with (out/'CREDITS').open('a',encoding='utf8') as fh:
            fh.write('\n3D · Three.js (MIT), assets/THREE-LICENSE.txt. Mô hình và chuyển động riêng của Jerry Badminton.\n')
    for f in [*out.glob('*.md'),out/'CREDITS']:
        f.write_text(f.read_text('utf8').replace('{{TITLE}}',title),encoding='utf8')
    cfg=dict(title=title,mode=mode,size=[1920,1080] if wide else [1080,1920],
             min_seconds=minimum,max_seconds=maximum,shorts=count,continuations=[])
    cfg['render_style']='source' if mode=='short' else style
    write(out/'episode.json',cfg)
    if mode=='long':
        total=seconds or 600
        # Scaled planning hints. Replace the labels and cuts with episode-specific tests.
        beats=[(0,'s1','Mở'),(30,'c1','Luật hoạt động thế nào?'),(75,'c2','Thử giới hạn'),
               (140,'c3','Tận dụng luật'),(210,'c4','Đối thủ phản ứng'),(280,'c5','Kế hoạch phản tác dụng'),
               (350,'c6','Cái giá'),(425,'c7','Thử cách cuối'),(510,'c8','Trả lời câu hỏi mở đầu')]
        write(out/'chapters.json',[dict(cut=i,plan_s=round(t*total/600,2),title=label) for t,i,label in beats])
    if count:
        write(out/'shorts.json',[dict(title='',hook='',payoff='',question=['',''],segments=[]) for _ in range(count)])
    with (out/'analytics-log.csv').open('w',encoding='utf-8-sig',newline='') as f:
        csv.writer(f).writerow('episode version platform format published_at experiment hook cover duration_s views_48h hold_3s ctr_48h viewed_pct_7d completion_7d drop_s comments_answering views_28d median10_28d notes'.split())

def write(path,value):
    path.write_text(json.dumps(value,ensure_ascii=False,indent=2)+'\n',encoding='utf8')

def main():
    p=argparse.ArgumentParser(description=__doc__)
    p.add_argument('slug'); p.add_argument('title')
    p.add_argument('--root',type=Path,default=ROOT)
    p.add_argument('--style',choices=['cinema','classic'],default='classic',help='classic = 2D (default), cinema = optional 3D')
    p.add_argument('--shorts',type=int,choices=[0,2,3])
    p.add_argument('--seconds',type=int,help='Explicit duration override for a single deliverable')
    g=p.add_mutually_exclusive_group()
    for name in ['wide','wide-short','vertical','preview','wide-preview']:
        g.add_argument('--'+name,action='store_true')
    a=p.parse_args()
    mode='wide' if a.wide_short else 'vertical' if a.vertical else 'preview' if a.preview else 'wide-preview' if a.wide_preview else 'long'
    count=a.shorts if a.shorts is not None else (3 if mode=='long' else 0)
    if mode!='long' and count: p.error('Only long productions have derivative Shorts')
    if a.seconds is not None and (a.seconds<1 or (mode=='long' and count and not 480<=a.seconds<=720)):
        p.error('Default bundle needs 480–720 seconds. Use --shorts 0 for a standalone exception.')
    if 'preview' in mode and a.seconds is None: a.seconds=10
    if not re.fullmatch('[a-z0-9]+(-[a-z0-9]+)*',a.slug) or not clean(a.title) or len(a.title.splitlines())!=1:
        p.error('Invalid slug or title')
    out=a.root.resolve()/a.slug
    if out.exists(): p.error(f'Already exists: {out}')
    titles=a.root/'social-content-starter/created-post-titles.md'
    if titles.exists() and any(clean(s[2:])==clean(a.title) for s in titles.read_text('utf-8-sig').splitlines() if s.startswith('- ')):
        p.error('Title already registered. Edit the existing episode.')
    scaffold(out,a.title,mode,count,a.seconds,a.style)
    print(out,mode,count,'Shorts')
if __name__=='__main__': main()

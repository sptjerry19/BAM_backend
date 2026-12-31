"""Create two original covers from the channel's cast and art direction."""
from build import LIB,H,OUT,run
from voicecheck import load,check,dump,digest
from PIL import Image
cfg=load(H/'episode.json'); brief=load(H/'covers.json')
wide=cfg['size'][0]>cfg['size'][1]
size=(1280,720) if wide else (1080,1920)
files={}
check(brief['pick'] in ['A','B'],'Choose A or B')
for k in ['A','B']:
    art=brief[k]; s=' '.join(art['copy']).strip()
    check(0<len(s.split())<=4 and len(art['copy'])==2 and s.casefold()!=cfg['title'].casefold(),'Need 1–4 words different from the title')
    check(art['who'] in ('jerry','ban','khach','ba','bv','tt','be') and 1<=art['count']<=4 and art['night'] in (0,1),'Invalid cover art')
    check(art['face'] in 'calm cocky focus shock dead worry yell smile joy sad'.split(),'Unknown face')
    check(brief['A']!=brief['B'],'A and B must differ')
    run('node','core/render/still.mjs',H,0,'--q','cover='+k,'--out',OUT/'art','--prefix',k,'--size','x'.join(map(str,cfg['size'])))
    name='cover-'+k+'.jpg'
    with Image.open(OUT/'art'/(k+'0.jpg')) as pic:
        pic.resize(size,Image.Resampling.LANCZOS).save(H/name,quality=95)
        pic.thumbnail((168,95) if wide else (158,280))
        pic.save(OUT/('small-'+k+'.jpg'),quality=94)
    files[name]=digest(H/name)
(H/'thumbnail.jpg').write_bytes((H/('cover-'+brief['pick']+'.jpg')).read_bytes())
files['thumbnail.jpg']=digest(H/'thumbnail.jpg')
dump(OUT/'covers.json',dict(sha256=digest(H/(H.name+'.mp4')),brief=digest(H/'covers.json'),art=digest(H/'cover.js'),files=files))
print('Check both out/small-*.jpg and thumbnail.jpg before delivery')

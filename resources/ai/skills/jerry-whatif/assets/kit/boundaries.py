"""Review every declared picture boundary against its two adjacent decoded frames."""
import csv,subprocess,math,sys
from pathlib import Path
import numpy as np
from PIL import Image,ImageDraw
from voicecheck import check,load
def inspect(root,media,events,cfg):
    markers=sorted((e for e in events['ev'] if e['type']=='cut'),key=lambda e:e['t'])
    check(markers and markers[0]['t']==0,'Missing opening shot')
    check(len(set(e['id'] for e in markers))==len(markers),'Duplicate shot ID')
    keep=set(cfg.get('continuations',[]))
    check(keep<={e['id'] for e in markers[1:]},'Unknown continuation ID')
    w,h=(160,90) if cfg['size'][0]>cfg['size'][1] else (90,160)
    targets={math.ceil(e['t']*24-1e-6):e for e in markers[1:]}
    check(len(targets)==len(markers)-1 and 0 not in targets,'Several markers on one frame')
    review=root/'out'/'cuts'; review.mkdir(exist_ok=True)
    rows=[]; last=None; n=0; page=0
    proc=subprocess.Popen(['ffmpeg','-v','error','-xerror','-i',str(media),'-vf',f'scale={w}:{h}','-pix_fmt','rgb24','-f','rawvideo','-'],stdout=subprocess.PIPE)
    try:
        while True:
            b=proc.stdout.read(w*h*3)
            if not b: break
            frame=np.frombuffer(b,'uint8').reshape(h,w,3)
            if n in targets:
                e=targets[n]; delta=float(np.abs(frame.astype(float)-last).mean())
                status='hold' if e['id'] in keep else 'review' if delta<8 else 'change'
                if len(rows)%24==0:
                    page+=1; sheet=Image.new('RGB',((w*2+6)*4,(h+24)*6),'#122331'); dr=ImageDraw.Draw(sheet)
                i=len(rows)%24; x=i%4*(w*2+6); y=i//4*(h+24)
                dr.text((x,y),f"{e['id']} {e['t']:.2f}s {status}",fill='yellow' if status=='review' else 'white')
                sheet.paste(Image.fromarray(last),(x,y+18));sheet.paste(Image.fromarray(frame),(x+w+2,y+18))
                rows.append([e['id'],round(e['t'],3),n,round(delta,3),status])
                if i==23 or len(rows)==len(targets): sheet.save(review/f'page-{page:03}.jpg',quality=92)
            last=frame;n+=1
    finally:
        proc.stdout.close(); code=proc.wait()
    check(not code and len(rows)==len(targets),'Decode error or missing boundary')
    with (review/'markers.csv').open('w',encoding='utf-8-sig',newline='') as f:
        wr=csv.writer(f);wr.writerow(['id','seconds','frame','mean_abs_rgb','classification']);wr.writerows(rows)
    return dict(markers=len(markers),estimated_shots=1+sum(r[-1]=='change' for r in rows),
                estimated_first15=1+sum(r[-1]=='change' and r[1]<15 for r in rows),
                inspect=[r[0] for r in rows if r[-1]=='review'],pages=page)
if __name__=='__main__':
    h=Path(__file__).resolve().parent
    print(inspect(h,h/(h.name+'.mp4'),load(h/'events.json'),load(h/'episode.json')))

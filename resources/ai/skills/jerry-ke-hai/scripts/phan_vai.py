"""Chọn giọng theo vai, thu WAV theo cảnh bằng VieNeu ngoại tuyến, không bao giờ gửi lời."""
import argparse,json,os,re,sys,hashlib
from pathlib import Path
from itertools import groupby

BASE=Path(__file__).resolve().parents[1]
def local_models():
    if os.environ.get('JERRY_VIENEU_MODELS'):
        return Path(os.environ['JERRY_VIENEU_MODELS']).expanduser()
    suffix=Path('thu-giong-xin-nghi/local/models')
    return next((p/suffix for p in BASE.parents if (p/suffix).is_dir()), Path.cwd()/suffix)
PROFILES=json.loads((BASE/'assets/studio/players.js').read_text(encoding='utf8').split('export const players = ',1)[1].strip().removesuffix(';'))
PREFERRED=dict(jerry='Hải Đăng',ban='Quốc Tuấn',sep='Ngọc Huyền',giamdoc='Thanh Bình',
 nu='Trúc Ly',le='Ngọc Linh',mai='Đoan Trang',thao='Mỹ Duyên',hlv='Minh Đức',bao='Đức Trí',
 khoa='Phạm Tuyên',binh='Xuân Vĩnh',loc='Thiền Tâm Đức')
PREFERRED.update({name:p['voice'] for name,p in PROFILES.items()})
GIOI=[
 'Thiện Minh|Xuân Vĩnh|Phạm Tuyên|Minh Đức|Thiền Tâm Đức|Adam bựa|Quốc Tuấn|Thanh Bình|Hải Đăng',
 'Ngọc Linh|Đoan Trang|Trúc Ly|Quỳnh Anh|Mai Anh|Ngọc Huyền',
 'Thái Sơn|Minh Triết|Đức Trí|Adam','Thục Đoan|Kim Thanh|Mỹ Duyên|Thùy Dung','Quang Sơn','Ngọc Trân']
POOLS=[s.split('|') for s in GIOI]
CORE=['jerry','ban','sep','giamdoc']
def role(speaker):
    return 'jerry' if speaker=='off' else speaker
def req(test,msg):
    if not test: raise ValueError(msg)
def plan(rows,locked=None):
    needed={role(r.get('speaker','off')) for r in rows}
    missing=needed-set(PREFERRED)
    req(not missing,'Không có mã vai '+str(missing))
    assigned=dict(locked or {})
    for actor,v in assigned.items():
        req(actor in PREFERRED and any(v in p for p in POOLS),'Không có vai hoặc giọng '+str(actor))
    req(len(assigned)==len(set(assigned.values())),'Hai vai dùng cùng giọng trong bảng đã khóa')
    # Ưu tiên 4 vai mẫu. Dành giọng đề xuất cho đúng người trước khi thay chỗ trùng.
    order=[k for k in CORE if k in needed]+sorted(needed-set(CORE))
    for k in order:
        if k not in assigned and PREFERRED[k] not in assigned.values(): assigned[k]=PREFERRED[k]
    for k in order:
        if k in assigned:continue
        group=next(p for p in POOLS if PREFERRED[k] in p)
        available=[s for s in group if s not in assigned.values()]
        req(available,'Hết giọng phù hợp cho '+k+'. Cần chọn giọng khác có quyền hoặc đổi cách phân vai, không gán trùng.')
        assigned[k]=available[0]
    return {k:assigned[k] for k in order}
def save(path,data):
    with path.open('x',encoding='utf8') as stream:json.dump(data,stream,ensure_ascii=False,indent=2)
def convert(rows,voices,folder,models,temp):
    import numpy as np
    import soundfile as sf
    from scipy.signal import resample_poly
    import voice
    voice.prepare(rows)
    req('scene' in rows[0],'Cần đặt scene cho từng lượt nói')
    entries=[]
    for scene,lines in groupby(rows,key=lambda r:r['scene']):
        part=list(lines)
        actors={role(r.get('speaker','off')) for r in part}
        req(len(actors)==1,'Đổi người nói phải đổi scene '+scene)
        req(not any(r.get('pitch',0) or r.get('rate',0) for r in part),'VieNeu không nhận rate/pitch. Diễn bằng lời và ngắt nhịp tại '+scene)
        req(not re.fullmatch(r'con|prn|aux|nul|com\d|lpt\d',scene,re.I),'Tên tệp hệ thống '+scene)
        actor=next(iter(actors))
        entries.append((scene,actor,' '.join(r.get('say',r['text']) for r in part)))
    req(models.is_dir(),'Thiếu bộ nhớ đệm VieNeu')
    os.environ.update(HF_HOME=str(models.resolve()),HF_HUB_OFFLINE='1',TRANSFORMERS_OFFLINE='1',HF_HUB_DISABLE_TELEMETRY='1',OMP_NUM_THREADS='6')
    from vieneu import Vieneu
    engine=Vieneu(precision='int8')
    allowed=set(dict(engine.list_preset_voices()).values())
    req(set(voices.values())<=allowed,'Giọng chưa có trên máy '+str(set(voices.values())-allowed))
    folder.mkdir(parents=True,exist_ok=False)
    save(folder/'phan-vai.json',voices)
    for scene,k,text in entries:
        x=np.asarray(engine.infer(text,voice=voices[k],temperature=temp),dtype=float).squeeze()
        req(x.ndim==1 and np.isfinite(x).all() and np.max(np.abs(x))>1e-4,'WAV lỗi '+scene)
        x*=min(1.,10**(-1.6/20)/np.max(abs(resample_poly(x,4,1))))
        wav=folder/(scene+'.wav')
        with sf.SoundFile(str(wav),mode='x',samplerate=48000,channels=1,subtype='PCM_24') as f:f.write(x)
        # Mốc tạm theo đáy năng lượng gần nhịp âm tiết. Người dựng phải nghe để sửa.
        tokens=text.split()
        env=np.sqrt(np.mean(x[:len(x)//240*240].reshape(-1,240)**2,axis=1))
        active=np.flatnonzero(env>max(.002,.015*env.max()))
        req(len(active)>len(tokens)*6,'Quá ít lời '+scene)
        start=max(0,int(active[0])-4)
        end=min(len(env),int(active[-1])+7)
        width=(end-start)/len(tokens)
        edges=[start]
        for i in range(1,len(tokens)):
            mid=start+i*width
            a,b=round(mid-.375*width),round(mid+.375*width)
            loss=env[a:b]/max(env.max(),.01)+.14*((np.arange(a,b)-mid)/width)**2
            edges.append(a+int(loss.argmin()))
        edges.append(end)
        marks=[[word,round(a*.005,3),round((b-a)*.005,3)] for word,a,b in zip(tokens,edges,edges[1:])]
        save(folder/(scene+'.json'),dict(engine='vieneu',actor=k,voice=voices[k],temperature=temp,text=text,
             rate=4,pitch=0,words=marks,alignment='estimate',sha256=hashlib.sha256(wav.read_bytes()).hexdigest()))
        print(scene,k,voices[k],round(len(x)/48000,2))
def main():
    ap=argparse.ArgumentParser(description=__doc__)
    ap.add_argument('script',type=Path,nargs='?')
    ap.add_argument('--roles',help='Xem trước phân vai theo danh sách mã, cách nhau bằng dấu phẩy')
    ap.add_argument('--khoa',type=Path,help='JSON ánh xạ mã vai sang giọng')
    ap.add_argument('--thu',type=Path,help='Thư mục mới để thu. Bỏ qua để chỉ xem phân vai.')
    ap.add_argument('--models',type=Path,default=local_models())
    ap.add_argument('--temperature',type=float,default=.86)
    args=ap.parse_args()
    read=lambda p:json.loads(p.read_text(encoding='utf-8-sig'))
    if (args.script is None)==(args.roles is None):ap.error('Chọn kịch bản hoặc --roles')
    if args.roles is not None and args.thu:ap.error('Cần kịch bản để thu')
    rows=read(args.script) if args.script is not None else [{'speaker':k.strip()} for k in args.roles.split(',')]
    req(.6<=args.temperature<=1,'Nhiệt độ 0,60–1')
    mapping=plan(rows,read(args.khoa) if args.khoa else None)
    print(json.dumps(mapping,ensure_ascii=False,indent=1))
    if args.thu:convert(rows,mapping,args.thu,args.models,args.temperature)
if __name__=='__main__':
    try:main()
    except (KeyError,ValueError,RuntimeError,OSError) as e:sys.exit(str(e))


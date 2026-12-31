"""Tạo thư viện câu thử ngắn theo mã vai. Chỉ dùng giọng có sẵn, không học tiếng từ phim."""
from pathlib import Path
import os,sys,json,subprocess as sp,random,re
import numpy as np,soundfile as sf
from scipy.signal import resample_poly
from phan_vai import BASE,PREFERRED,local_models
def render(ep,version,ids):
    root=ep/'giong-mau'
    root.mkdir(parents=True,exist_ok=True)
    sample=json.loads((BASE/'references'/'cau-thu.json').read_text(encoding='utf8'))
    if set(sample)!=set(PREFERRED):raise ValueError('Sai mã vai trong câu thử')
    if not local_models().is_dir():raise ValueError('Thiếu bộ nhớ đệm VieNeu. Đặt JERRY_VIENEU_MODELS.')
    os.environ.update(HF_HOME=str(local_models().resolve()),HF_HUB_OFFLINE='1',HF_HUB_DISABLE_TELEMETRY='1',TRANSFORMERS_OFFLINE='1',OMP_NUM_THREADS='6')
    from vieneu import Vieneu
    engine=Vieneu(precision='int8')
    voices=set(dict(engine.list_preset_voices()).values())
    if not set(PREFERRED.values())<=voices:raise ValueError('Thiếu giọng cài sẵn')
    if not set(ids)<=set(sample):raise ValueError('Sai mã lọc')
    for i,(k,words) in enumerate(sample.items()):
        if ids and k not in ids:continue
        out=root/(k+'.mp3')
        if out.exists() and not ids:continue
        rnd=2412+i+version*143
        np.random.seed(rnd);random.seed(rnd)
        raw=np.asarray(engine.infer(words,voice=PREFERRED[k],temperature=[.86,.79,.91][version%3]),dtype=float).squeeze()
        if raw.ndim!=1 or not np.isfinite(raw).all() or abs(raw).max()<.03:raise ValueError(k)
        nz=np.where(abs(raw)>.008)[0]
        x=raw[max(0,nz[0]-2400):nz[-1]+6000].copy()
        x[:240]*=np.linspace(0,1,240)
        x[-360:]*=np.linspace(1,0,360)
        active=x[abs(x)>.01]
        x*=min(.166/np.sqrt(np.mean(active**2)),.77/abs(resample_poly(x,4,1)).max())
        sp.run(['ffmpeg','-nostdin','-v','error','-y','-f','f32le','-ar','48000','-ac','1','-i','pipe:0','-c:a','libmp3lame','-b:a','160k',str(out)],input=x.astype('<f4').tobytes(),check=True)
        print(i,k,round(len(x)/48000,2))
    for i in range(0,len(sample),12):
        clips=[]
        for k in list(sample)[i:i+12]:
            y,sr=sf.read(root/(k+'.mp3'))
            assert sr==48000 and np.isfinite(y).all()
            clips.extend([y,np.zeros(13200)])
        sf.write(root/('nhom-'+str(i//12+1)+'.wav'),np.concatenate(clips),48000)
if __name__=='__main__':render(Path(sys.argv[1]),int(sys.argv[2]) if len(sys.argv)>2 else 0,sys.argv[3:])

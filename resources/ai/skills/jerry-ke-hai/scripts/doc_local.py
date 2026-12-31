"""Thử một câu bằng giọng cài sẵn của VieNeu. Dùng bộ nhớ đệm cục bộ, không gửi lời."""
import argparse
import os
from pathlib import Path

import numpy as np
import soundfile as sf
from scipy.signal import resample_poly

def main():
    default=Path(__file__).resolve().parents[5]/'thu-giong-xin-nghi/local/models'
    ap=argparse.ArgumentParser(description=__doc__)
    ap.add_argument("text")
    ap.add_argument("out",type=Path)
    ap.add_argument("--models",type=Path,default=default)
    ap.add_argument("--voice",default="Hải Đăng")
    ap.add_argument("--temperature",type=float,default=.82)
    a=ap.parse_args()
    if not a.models.is_dir() or not a.text.strip() or not .6<=a.temperature<=1:
        ap.error("Kiểm tra bộ nhớ đệm, lời và temperature")
    if a.out.exists() or a.out.suffix.lower()!='.wav':
        ap.error("Dùng tên WAV mới")
    os.environ.update(HF_HOME=str(a.models.resolve()), HF_HUB_OFFLINE='1',
                      HF_HUB_DISABLE_TELEMETRY='1',TRANSFORMERS_OFFLINE='1',
                      OMP_NUM_THREADS='6')
    from vieneu import Vieneu
    engine=Vieneu(precision="int8")
    if a.voice not in dict(engine.list_preset_voices()).values():
        ap.error("Không có giọng cài sẵn "+a.voice)
    x=np.asarray(engine.infer(a.text,voice=a.voice,temperature=a.temperature),dtype=float).squeeze()
    if x.ndim!=1 or not np.isfinite(x).all() or np.max(np.abs(x))<.0001:
        raise ValueError("Tín hiệu không hợp lệ")
    peak=np.abs(resample_poly(x,4,1)).max()
    x*=min(1.,10**(-1.5/20)/peak)
    a.out.parent.mkdir(parents=True,exist_ok=True)
    with sf.SoundFile(str(a.out),mode='x',samplerate=48000,channels=1,subtype='PCM_24') as out:
        out.write(x)
    print(a.out,round(len(x)/48000,3),'s')

if __name__=="__main__":
    main()

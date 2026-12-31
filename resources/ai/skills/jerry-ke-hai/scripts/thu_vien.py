"""Đóng thư viện xem và phối cảnh vào một HTML mở ngoại tuyến."""
from pathlib import Path
import re,base64,json,sys,posixpath
ep=Path(sys.argv[1]).resolve()
assets=ep/'assets'
base=Path(__file__).resolve().parents[1]
def b64(b):return base64.b64encode(b).decode('ascii')
imports={}
for folder in ['studio','net-hai']:
    for src in (assets/folder).glob('*.js'):
        rel=src.relative_to(assets).as_posix()
        def resolve(m):
            p=posixpath.normpath(posixpath.join(folder,m[2]))
            return m[1]+'"jb/'+p+'"'
        code=re.sub(r"""(\bfrom\s*)['"](\.\.?/[^'"]+)['"]""",resolve,src.read_text(encoding='utf8'))
        imports['jb/'+rel]='data:text/javascript;base64,'+b64(code.encode('utf8'))
html=(base/'references'/'thu-vien.html').read_text(encoding='utf8')
html=html.replace('@modules@',json.dumps(dict(imports=imports))).replace('@font@',b64((ep/'fonts/BeVietnamPro-Black.ttf').read_bytes()))
html=html.replace('@court@',b64((assets/'net-hai/san.png').read_bytes()))
out=ep/'Thu-vien-Jerry.html'
samples={}
if (ep/'giong-mau').is_dir():
    from phan_vai import PREFERRED
    import numpy as np
    import soundfile as sf
    words=json.loads((base/'references/cau-thu.json').read_text(encoding='utf8'))
    for role,voice in PREFERRED.items():
        file=ep/'giong-mau'/(role+'.mp3')
        if not file.is_file():continue
        x,sr=sf.read(file)
        if sr!=48000 or x.ndim!=1:raise ValueError('Sai mẫu giọng '+role)
        env=np.sqrt(np.mean(np.pad(x,(0,(-len(x))%1600)).reshape(-1,1600)**2,axis=1))
        amp=np.convolve(np.clip((env-.009)/max(.04,np.percentile(env,91)),0,1),[.15,.65,.2],mode='same')
        samples[role]=dict(voice=voice,text=words[role],mouth=amp.round(2).tolist(),mp3=b64(file.read_bytes()))
html=html.replace('@samples@',json.dumps(samples,ensure_ascii=False).replace('<','\\u003c'))
out.write_text(html,encoding='utf8')
print(out)


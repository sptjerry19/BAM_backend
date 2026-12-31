"""Create an isolated 9:16 stage with Jerry Nét Hài and the Kể Hài cast extension."""
import argparse
import json
from pathlib import Path
import shutil
from tempfile import TemporaryDirectory

SKILL = Path(__file__).resolve().parents[1]
NH = SKILL.parent/"jerry-net-hai"/"assets"/"net-hai"
FONT = SKILL.parent/"jerry-whatif"/"assets"/"kit"/"fonts"

def extend(src):
    def patch(a,b):
        nonlocal src
        if src.count(a)!=1:
            raise ValueError("Nét Hài thay đổi, kiểm tra lại chỗ ghép: "+a)
        src=src.replace(a,b)
    patch("const roles =", "import {cast,features,palette} from '../studio/cast.js';\nconst roles =")
    patch("export function createRig(g, font = 'BVP') {", """for (const k of Object.keys(cast)) if (!roles[k]) {roles[k]=k;C[k]=palette(k)}
export function createRig(g, font = 'BVP') {
  const bits={path,el,line,group,rr,g};""")
    patch("    if (girl) {","    if (p.w) features(kind,'hair',bits,t,o);\n    else if (girl) {")
    patch("      group(0, 42,", "      if(p.w)features(kind,'details',bits,t,o);\n      group(0, 42,")
    patch("const w = b ? 73 : 60;", "const w = P.w || (b ? 73 : 60);")
    # Chỉ cú bật tự vẽ bóng trên sàn. Các nhịp chuẩn giữ bóng gốc.
    patch("el(20, -6, feet + 85", "if(!o.flatShadow) el(20, -6, feet + 85")
    patch("el(75, -17, feet + 94", "if(!o.flatShadow) el(75, -17, feet + 94")
    patch("if (a) path('M-54", "if (a || ['sep','mai','thao','le'].includes(kind)) path('M-54")
    patch("el(xx, yy, 27, 27, P.skin, ink, 2);", """el(xx, yy, 27, 27, P.skin, ink, 2);
        if (P.w) group(xx,yy,0,1,()=>features(kind,'shirt',bits,t,o));""")
    if "tube(qx, qy, (qx + ax)" in src:
        patch("tube(qx, qy, (qx + ax)", "tube((u+2*qx+ax)/4, (v+2*qy+ay)/4, (qx + ax)")
    patch("} else if (a > 0.065) {", """} else if(v < -.45 && a > .065) {
         let w=15+6*a,h=3+22*a;
         let mask=path('M'+(-w)+' 6 Q0 '+(-h)+' '+w+' 6 Q'+w+' '+(h+4)+' 0 '+(h*.7)+' Q'+(-w)+' '+(h+4)+' '+(-w)+' 6Z','#501629',ink,3.4);
         clip(mask,()=>el(1,h*.91,13,7,'#ea6979'));
        } else if (a > 0.065) {""")
    return src

def install(out):
    if any((out/x).exists() for x in ('assets/net-hai','assets/studio')):
        raise SystemExit('Dùng thư mục mới để giữ nguyên hình tập cũ')
    out.mkdir(parents=True,exist_ok=True)
    with TemporaryDirectory(dir=out) as tmp:
        s=Path(tmp)
        shutil.copytree(NH,s/'net-hai')
        shutil.copytree(SKILL/'assets/studio',s/'studio')
        rig=s/'net-hai/rig.js'
        rig.write_text(extend(rig.read_text('utf8')),encoding='utf8')
        (out/'assets').mkdir(exist_ok=True)
        (out/'fonts').mkdir(exist_ok=True)
        for f in ('BeVietnamPro-Black.ttf','OFL.txt'):
            if (FONT/f).exists() and not (out/'fonts'/f).exists():
                shutil.copyfile(FONT/f,out/'fonts'/f)
        for f in ['net-hai','studio']:
            (s/f).rename(out/'assets'/f)

def create_episode(out, voices):
    if out.is_symlink() or out.exists():
        raise SystemExit('Đã có tập này, hãy đặt tên mới.')
    out.parent.mkdir(parents=True,exist_ok=True)
    with TemporaryDirectory(dir=out.parent) as tmp:
        work=Path(tmp)/'episode'
        install(work)
        if not (work/'fonts/BeVietnamPro-Black.ttf').is_file():
            raise SystemExit('Thiếu phông Be Vietnam Pro.')
        if voices:
            (work/'phan-vai.json').write_text(json.dumps(voices,ensure_ascii=False,indent=2),encoding='utf8')
        if out.exists() or out.is_symlink():
            raise SystemExit('Đã có tập này, hãy đặt tên mới.')
        work.rename(out)

if __name__=='__main__':
    ap=argparse.ArgumentParser()
    ap.add_argument('tap',type=Path)
    ap.add_argument('--new',action='store_true',help='Tạo tập mới và giữ nguyên mọi thư mục đã có')
    ap.add_argument('--roles',help='Mã vai trong tập mới, phân cách bằng dấu phẩy')
    a=ap.parse_args()
    if a.roles is not None and not a.new:ap.error('Dùng --roles với --new')
    if a.new:
        from phan_vai import plan
        try:
            voices=plan([{'speaker':k.strip()} for k in a.roles.split(',')]) if a.roles is not None else {}
            create_episode(a.tap.absolute(),voices)
        except (ValueError,OSError) as e:ap.error(str(e))
    else:
        install(a.tap.resolve())
    print(a.tap.resolve()/'assets/studio')

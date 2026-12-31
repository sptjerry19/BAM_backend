"""One still per shot, from the code: python shots.py <name> [from_s] [to_s] [at=0.6] → out/<name>.jpg. Runs events.mjs first so new shots count."""
import shutil, json, os, subprocess, sys
H = os.path.dirname(os.path.abspath(__file__)); LIB = os.environ.get('LIB') or os.path.expanduser('~/lemo-opuscar')
a = sys.argv[1:]; name = a[0] if a else 'shots'; t0 = float(a[1]) if len(a) > 1 else 0; t1 = float(a[2]) if len(a) > 2 else 1e9; at = float(a[3]) if len(a) > 3 else .6
if not __import__('re').fullmatch(r'[a-zA-Z0-9_-]+',name): sys.exit('Invalid sheet name')
size = 'x'.join(__import__('re').search(r'<canvas[^>]*width="(\d+)" height="(\d+)"', open(os.path.join(H, 'index.html'), encoding='utf-8').read()).groups())
subprocess.run(['node', 'core/render/events.mjs', H, '--size', size], cwd=LIB, check=True, capture_output=True)
D = json.load(open(os.path.join(H, 'events.json'), encoding='utf-8')); c = sorted((e['t'], e['id']) for e in D['ev'] if e['type'] == 'cut') + [(D['dur'], 'end')]
ts = [round(a + (b - a) * at, 2) for (a, _), (b, _) in zip(c, c[1:]) if t0 <= a < t1]
print(' '.join(f'{i}@{a:.1f}' for a, i in c[:-1] if t0 <= a < t1))
subprocess.run([shutil.which('sh') or 'C:/Program Files/Git/bin/bash.exe', 'sheet.sh', name] + [str(t) for t in ts], cwd=H, check=True)

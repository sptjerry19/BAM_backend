"""Narration: lines.json → voice/<id>.wav, voice/dur.json, voice/words.json (time of every word).
The voice of the series is fixed (approved 11/12/2026): vi-VN-NamMinhNeural, pitch −3 Hz, rate +16 %.
lines.json: [{"id", "text", "rate"?: "+6%", "say"?: spoken text when it differs}]. A changed line is re-recorded, the others are kept.
Microsoft's online service sometimes answers empty: it retries, and stops with the line's id rather than switching voice.
Lines are asked for in runs of up to six with the same rate, then cut apart at the word times.
python tts.py --sync: no recording, just dur.json / words.json for the lines already recorded (long films record in the background)."""
import asyncio, json, os, subprocess, sys
import numpy as np, soundfile as sf, edge_tts
from voicecheck import VOICE,PITCH,RATE
H = os.path.dirname(os.path.abspath(__file__)); V = os.path.join(H, 'voice'); os.makedirs(V, exist_ok=True)
L = json.load(open(os.path.join(H, 'lines.json'), encoding='utf-8'))
from pathlib import Path
from voicecheck import key, ids, lock, dump, digest
ids(L)
lock(Path(H), '.voice-lock')
def have(l):
    try:
        mp3=Path(V)/(l['id']+'.mp3')
        data=json.loads(mp3.with_suffix('.raw.json').read_text(encoding='utf8'))
        return data['key']==key(l) and mp3.stat().st_size>3000 and ('mp3' not in data or data['mp3']==digest(mp3))
    except (OSError, ValueError, KeyError): return False
async def ask(text, rate, tag):  # one request: (mp3 bytes, [[start, length, word], …])
    for k in range(12):  # the free service fails at random, often 4 tries in 5: retry soon rather than wait long
        try:
            a, w = b'', []
            async for c in edge_tts.Communicate(text, VOICE, rate=rate, pitch=PITCH, boundary='WordBoundary').stream():
                if c['type'] == 'audio': a += c['data']
                elif c['type'] == 'WordBoundary': w.append([c['offset']/1e7, c['duration']/1e7, c['text']])
            if len(a) < 3000 or not w: raise ValueError('empty answer')
            return a, w
        except Exception as e: err = e; await asyncio.sleep(min(3, 1+k*.1))
    sys.exit(f"{tag}: no voice after 12 tries ({err}). Check the network, or split the line.")
def save(l,a,w):
    from hashlib import sha256
    mp3=Path(V)/(l['id']+'.mp3')
    temp=mp3.with_suffix('.tmp')
    temp.write_bytes(a)
    temp.replace(mp3)
    dump(mp3.with_suffix('.raw.json'),dict(key=key(l),words=w,mp3=sha256(a).hexdigest()))
    print('recorded',l['id'],flush=True)
async def one(l):
    if not have(l): save(l, *await ask(l.get('say') or l['text'], l.get('rate', RATE), l['id']))
async def batch(G):
    """Several lines of the same rate in one request (the service throttles per request), cut apart between their words.
    Falls back to one request a line when the word count does not match."""
    txt = [l.get('say') or l['text'] for l in G]; n = [len(x.split()) for x in txt]; a, w = await ask(' '.join(txt), G[0].get('rate', RATE), G[0]['id']+'…')
    if len(w) != sum(n): print('batch word count differs, one by one:', ' '.join(l['id'] for l in G), flush=True); [await one(l) for l in G]; return
    full = os.path.join(V, '_batch.mp3'); open(full, 'wb').write(a); i = 0; ends = []
    for k in n: ends.append((w[i][0], w[i+k-1][0]+w[i+k-1][1])); i += k
    for j, (l, (s0, e0)) in enumerate(zip(G, ends)):
        a0 = max(0, (ends[j-1][1]+s0)/2 if j else s0-.15); b0 = (e0+ends[j+1][0])/2 if j+1 < len(ends) else e0+.6; out = os.path.join(V, '_piece.mp3')
        subprocess.run(['ffmpeg', '-y', '-v', 'error', '-i', full, '-ss', f'{a0:.3f}', '-to', f'{b0:.3f}', '-c:a', 'libmp3lame', '-q:a', '2', out], check=True)
        k0 = sum(n[:j]); save(l, open(out, 'rb').read(), [[o-a0, d, t] for o, d, t in w[k0:k0+n[j]]])
    os.remove(full)
    os.remove(out)
async def main():
    todo = [l for l in L if not have(l)]; G = []
    if '--reverse' in sys.argv: todo = todo[::-1]  # reverse the order in a single recording process
    for l in todo + [None]:  # runs of up to 6 lines with the same rate
        if G and (l is None or l.get('rate', RATE) != G[0].get('rate', RATE) or len(G) == 6 or abs(L.index(l) - L.index(G[-1])) != 1):
            G = sorted([x for x in G if not have(x)], key=L.index)
            if G: await (batch(G) if len(G) > 1 else one(G[0]))
            G = []
        if l is not None: G.append(l)
if '--sync' in sys.argv: L = [l for l in L if have(l)]  # no network: lay out what is already recorded while the rest records
else: asyncio.run(main())
dur, words = {}, {}
for l in L:
    i = l['id']; wav = os.path.join(V, i+'.wav'); subprocess.run(['ffmpeg', '-y', '-v', 'error', '-i', os.path.join(V, i+'.mp3'), '-ar', '48000', '-ac', '1', wav], check=True)
    x, sr = sf.read(wav); e = np.abs(x) > .012; a = max(0, int(np.argmax(e))-int(.02*sr)); b = min(len(x), len(x)-int(np.argmax(e[::-1]))+int(.06*sr)); sf.write(wav, x[a:b], sr)
    dur[i] = round((b-a)/sr, 3); words[i] = [[round(o-a/sr, 3), round(d, 3), t] for o, d, t in json.load(open(os.path.join(V, i+'.raw.json'), encoding='utf-8'))['words']]
v=Path(V)
dump(v/'dur.json',dur)
dump(v/'words.json',words)
dump(v/'recordings.json',{i:dict(key=key(l),wav=digest(v/(i+'.wav')),raw=digest(v/(i+'.raw.json')),words=words[i]) for l in L for i in [l['id']]})
for l in L: print('%-4s %5.2f s  %2d words  %s' % (l['id'], dur[l['id']], len(words[l['id']]), ' '.join(f'{w[2]}@{max(0, w[0]):.2f}' for w in words[l['id']])))
print('spoken %.1f s in %d lines' % (sum(dur.values()), len(L)))

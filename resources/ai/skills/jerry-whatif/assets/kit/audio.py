"""Sound kit of the "Nếu như…" series: synthesised instruments, foley driven by the page's events, voice, master.
An episode's mix.py writes the score with Mix(...) and ends with .finish(). Everything here is made in code except the narration."""
import json, os, sys
import numpy as np, soundfile as sf
from scipy.ndimage import uniform_filter1d
LIB = os.environ.get('LIB') or os.path.expanduser('~/lemo-opuscar'); sys.path.insert(0, os.path.join(LIB, 'core', 'audio'))
import sfx
from sfx import SR, t_, env_exp, lp, hp, bp, noise, norm, add

Am, F, C, G, Dm, Em = [45, 57, 60, 64, 69], [41, 57, 60, 65, 69], [48, 55, 60, 64, 67], [43, 55, 59, 62, 67], [50, 57, 62, 65, 69], [40, 55, 59, 64, 67]
mtof = lambda m: 440 * 2 ** ((m - 69) / 12)
glide = lambda f: np.sin(2 * np.pi * np.cumsum(f) / SR)
rng = np.random.default_rng(11)

# ---------- instruments ----------
def marimba(m, v=1.):
    d = .9; t = t_(d); f = mtof(m); return (np.sin(2*np.pi*f*t)*np.exp(-t/.28) + .35*np.sin(2*np.pi*f*3.93*t)*np.exp(-t/.06) + .12*np.sin(2*np.pi*f*9.2*t)*np.exp(-t/.02)) * np.minimum(1, t/.002) * v
def pluck(m, v=1., d=.7):
    f = mtof(m); t = t_(d); x = sum(np.sin(2*np.pi*f*k*t + k)*np.exp(-t*(3+1.7*k))/k for k in range(1, 9)); return x*np.minimum(1, t/.002)*v*.7
def bass(m, d, v=1.):
    t = t_(d); f = mtof(m); return (np.sin(2*np.pi*f*t)+.5*np.sin(4*np.pi*f*t)+.22*np.sin(6*np.pi*f*t))*np.minimum(1, t/.006)*np.exp(-t/(d*.6))*v
def pad(ms, d, v=1.):
    t = t_(d); out = np.zeros((len(t), 2))
    for m in ms:
        for c, det in ((0, -.06), (1, .06)): f = mtof(m+det); out[:, c] += sum(np.sin(2*np.pi*f*k*t + rng.uniform(0, 6))/k**1.8 for k in (1, 2, 3, 4))
    return out*(np.minimum(1, t/.7)*np.minimum(1, (d-t)/.9))[:, None]*v/len(ms)
def kick(v=1.): d = .3; t = t_(d); return glide(50+95*np.exp(-t/.028))*env_exp(d, .1)*v
def hat(v=1.): return hp(noise(.06), 7000)*env_exp(.06, .016)*v
def snap(v=1.): return bp(noise(.14), 1200, 5200)*env_exp(.14, .035)*v
def tom(m, v=1.): d = .4; t = t_(d); f = mtof(m); return glide(f*(1+.5*np.exp(-t/.04)))*env_exp(d, .13)*v

# ---------- foley ----------
def tok(v=1.): d = .16; t = t_(d); return (np.sin(2*np.pi*920*t)*env_exp(d, .016)+.6*np.sin(2*np.pi*430*t)*env_exp(d, .03)+hp(noise(d), 2500)*env_exp(d, .006)*.7)*v
def smash(v=1.): d = .5; t = t_(d); x = tok(1.)*1.2; y = glide(60+220*np.exp(-t/.03))*env_exp(d, .07)+hp(noise(d), 1500)*env_exp(d, .02)*.9; y[:len(x)] += x; return y*v
def boom(v=1.): d = 1.1; t = t_(d); return (glide(38+130*np.exp(-t/.06))*env_exp(d, .26)+lp(noise(d), 1400)*env_exp(d, .07)*.8+hp(noise(d), 2500)*env_exp(d, .03)*.6)*v
def sweep(d, f0, f1, v=1., q=.35):
    n = int(d*SR); t = np.arange(n)/SR; out = np.zeros(n); K = 12; x = noise(d)[:n]
    for i in range(K): f = f0*(f1/f0)**((i+.5)/K); w = np.clip(1-np.abs(t/d*K-(i+.5)), 0, 1); out += bp(x, f*(1-q), min(f*(1+q), 20000))*w
    return norm(out)*np.sin(np.pi*np.clip(t/d, 0, 1))**.6*v
def twang(v=1.): d = 1.0; t = t_(d); return sum(np.sin(2*np.pi*f*t*(1+.004*np.sin(2*np.pi*7*t)))*np.exp(-t/a) for f, a in ((311, .3), (466, .22), (1245, .1)))*v*.4
def ping(v=1.): d = .7; t = t_(d); return (np.sin(2*np.pi*1975*t)+.5*np.sin(2*np.pi*3120*t))*np.exp(-t/.11)*v*.5
def _debris(a, t, v):
    for _ in range(16): a(sfx.click(.5+rng.random(), .8), t+.05+rng.exponential(.22), (.22*rng.random()+.05)*v, pan=rng.uniform(-.6, .6))
def _zip(a, t, v, d): tt = t_(d); a(sweep(d, 2400, 3600, q=.2), t, .16*v); a(glide(310+50*tt)*np.minimum(1, tt/.1)*np.minimum(1, (d-tt)/.05)*.3, t, .1*v)
def _fly(a, t, v, d): tt = t_(d); a(glide(1500-900*(tt/d)**1.4)*np.sin(np.pi*tt/d)**.5*.3, t, .12*v, pan=.2); a(sweep(d, 3000, 900), t, .1*v)
def _splash(a, t, v): d = .3; tt = t_(d); a(sweep(.22, 900, 300), t-.1, .3*v); a(lp(noise(.7), 2800)*env_exp(.7, .12), t, .6*v); a(glide(260+500*tt/d)*env_exp(d, .07), t+.03, .6*v)
def _drip(a, t, v): d = .12; tt = t_(d); a(glide(700+1500*tt/d)*env_exp(d, .03), t, .28*v, pan=.2)
def _crowd(a, t, v, d):  # a room of people talking under their breath
    n = noise(d); x = bp(n, 300, 1800) * (0.6 + 0.4 * uniform_filter1d(np.abs(noise(d)), int(SR * .25))[:len(n)] * 6); tt = t_(d); x = x[:len(tt)] * np.minimum(1, tt / .6) * np.minimum(1, (d - tt) / .8); a(norm(x), t, .12 * v)
def _gasp(a, t, v):  # a whole crowd breathing in at once
    d = 1.1; tt = t_(d); x = bp(noise(d), 700, 4200) * np.minimum(1, tt / .12) * np.exp(-np.maximum(0, tt - .18) / .25); a(norm(x[:len(tt)]), t, .22 * v)
def _whistle(a, t, v):  # a referee's pea whistle
    d = .7; tt = t_(d); f = 2900 + 180 * np.sin(2 * np.pi * 38 * tt); a(glide(f) * np.minimum(1, tt / .02) * np.minimum(1, (d - tt) / .08) * .35 + bp(noise(d), 2500, 4000)[:len(tt)] * .05, t, .5 * v)
def _laugh(a, t, v, d):  # a room laughing: bursts of 'ha' from several voices
    for k in range(7):
        f0 = rng.uniform(140, 320); t0 = t + rng.uniform(0, .4); n = int(rng.uniform(4, 9))
        for i in range(n):
            dd = .14; tt = t_(dd); x = bp(noise(dd), f0 * 2.5, f0 * 9)[:len(tt)] * np.sin(np.pi * tt / dd) ** 2 + glide(np.full(len(tt), f0 * (1 - .02 * i))) * np.sin(np.pi * tt / dd) ** 2 * .4
            ts = t0 + i * rng.uniform(.17, .23)
            if ts < t + d: a(x, ts, .06 * v * (1 - i / n * .5), pan=rng.uniform(-.7, .7))
def _rewind(a, t, v, d):  # tape running backwards
    tt = t_(d); a(glide(900 + 700 * np.sin(tt * 30)) * np.minimum(1, tt / .1) * np.minimum(1, (d - tt) / .1) * .25, t, .3 * v); a(sweep(d, 4000, 1200, q=.3), t, .25 * v)
SOUNDS = {  # type: f(add, t, v, i, d). v = volume, i = index in a run, d = length
    'smash': lambda a, t, v, i, d: a(smash(), t, .75*v), 'tok': lambda a, t, v, i, d: a(tok(), t, .6*v, pan=-.45 if i % 2 == 0 else .45), 'boom': lambda a, t, v, i, d: a(boom(), t, .85*v),
    'swing': lambda a, t, v, i, d: a(sweep(.26, 500, 3800), t, .34*v), 'jump': lambda a, t, v, i, d: (a(sfx.step(.9), t, .5*v), a(sweep(.5, 300, 1400), t+.04, .2*v)), 'step': lambda a, t, v, i, d: a(sfx.step(.9), t, .4*v, pan=.2*(-1)**i),
    'cloth': lambda a, t, v, i, d: a(sweep(.22, 900, 2200), t, .18*v), 'glint': lambda a, t, v, i, d: a(sfx.ding(.9), t, .2*v), 'twang': lambda a, t, v, i, d: a(twang(), t, .5*v, pan=.1), 'ping': lambda a, t, v, i, d: a(ping(), t, .28*v, pan=.2),
    'debris': lambda a, t, v, i, d: _debris(a, t, v), 'brake': lambda a, t, v, i, d: a(sweep(d, 5200, 260), t, .3*v), 'wind': lambda a, t, v, i, d: a(sweep(d, 500, 1100, q=.5), t, .2*v), 'rip': lambda a, t, v, i, d: (a(sweep(.5, 700, 9000), t-.22, .5*v), a(boom(), t+.1, .45*v)),
    'zip': lambda a, t, v, i, d: _zip(a, t, v, d), 'gasp': lambda a, t, v, i, d: a(sfx.pop(1.), t, .4*v), 'pop': lambda a, t, v, i, d: a(sfx.pop(1.), t, .3*v), 'fly': lambda a, t, v, i, d: _fly(a, t, v, d), 'splash': lambda a, t, v, i, d: _splash(a, t, v), 'drip': lambda a, t, v, i, d: _drip(a, t, v),
    'flip': lambda a, t, v, i, d: (a(sfx.clack(1.+.04*i, .9), t, .4*v, pan=-.3 if i % 2 == 0 else .3), a(boom(), t, .16*v)), 'tick': lambda a, t, v, i, d: a(sfx.click(1.4, .6), t, .3*v), 'count': lambda a, t, v, i, d: a(marimba(72+[0, 2, 4, 7, 9][i % 5]+12*min(3, i//5), .5), t, .13*v, pan=-.4+.05*min(i, 16)),
    'heart': lambda a, t, v, i, d: a(sfx.heartbeat(1.), t, .6*v),
    'crowd': lambda a, t, v, i, d: _crowd(a, t, v, d), 'gasp': lambda a, t, v, i, d: _gasp(a, t, v), 'rewind': lambda a, t, v, i, d: _rewind(a, t, v, d), 'whistle': lambda a, t, v, i, d: _whistle(a, t, v), 'laugh': lambda a, t, v, i, d: _laugh(a, t, v, d),
}
db = lambda x: 20*np.log10(np.sqrt(np.mean(np.square(x)))+1e-9)

class Mix:
    def __init__(s, here, quiet=()):
        """quiet: (t0, t1) stretches where the music is cut dead, tails included."""
        s.H = os.path.dirname(os.path.abspath(here)); D = json.load(open(os.path.join(s.H, 'events.json'), encoding='utf-8')); s.dur, s.ev, s.quiet = D['dur'], D['ev'], quiet
        s.N = int((s.dur+3)*SR); s.mus, s.fx, s.amb = (np.zeros((s.N, 2)) for _ in range(3)); s.vo_t = {e['id']: e['t'] for e in s.ev if e['type'] == 'vo'}; s.cut = {e['id']: e['t'] for e in s.ev if e['type'] == 'cut'}
    def note(s, x, t, g, pan=0.): add(s.mus, x, t, g, pan=pan)
    def groove(s, t0, t1, bpm, prog, lead, dens=1., drums=True):
        """marimba + bass + light kit. prog: one chord per bar; lead: 8ths, index into the chord (None = rest)."""
        b = 60/bpm
        for i in range(int(np.ceil((t1-t0)/(b/2)-1e-6))):
            t = t0+i*b/2; ch = prog[(i//8) % len(prog)]; k = i % 8; n = lead[i % len(lead)]
            if k in (0, 3, 6): s.note(bass(ch[0]-12 if ch[0] > 48 else ch[0], b*.9, .8), t, .42)
            if n is not None: s.note(marimba(ch[n % len(ch)]+12*(n//len(ch)), .8), t, .2*dens, pan=.3*np.sin(i))
            if drums:
                if k in (0, 5): s.note(kick(), t, .5)
                if k == 4: s.note(snap(), t, .2)
                s.note(hat(.6+.4*(k % 2)), t, .085, pan=.25)
    def tension(s, t0, t1, notes=(57, 64, 60, 64), step=.25):
        """plucks that climb towards an impact at t1, toms underneath"""
        n = max(1, int((t1-t0)/step))
        for i in range(n): s.note(pluck(notes[i % len(notes)]+(12 if i > n*.7 else 0), .5+.5*i/n), t0+i*step, .2, pan=.3*(-1)**i)
        for i, t in enumerate(np.linspace(t0, t0+(t1-t0)*.45, 8)): s.note(tom(38, .5+.06*i), t, .35)
    def toms(s, t0, t1, step=.2):
        n = int((t1-t0)/step)
        for i in range(n): s.note(tom(36+(i > n*.65)*3, .4+.6*i/n), t0+i*step, .4)
    def chord(s, t, ms, gap=.1, g=.24, d=1.8):
        for i, m in enumerate(ms): s.note(pluck(m, .75, d), t+i*gap, g)
    def pad(s, t, d, ms, g=.3): p = pad(ms, d, .5)*g; a = int(t*SR); p = p[:s.N-a]; s.mus[a:a+len(p)] += p
    def bed(s, t0, t1, lo=120, hi=900, g=.035, wob=.2):
        """room tone: gym 120–900, street 200–1400 with wob .6, busy stall 250–2600"""
        a, b = int(t0*SR), min(s.N, int(t1*SR)); n = b-a; t = np.arange(n)/SR; e = np.minimum(1, np.minimum(t/.15, (n/SR-t)/.15)).clip(0)*(1+wob*np.sin(2*np.pi*.35*t))
        for c in (0, 1): s.amb[a:b, c] += norm(bp(rng.standard_normal(n), lo, hi))*e*g
    def finish(s, clear=7.5):
        """foley, voice, ducking, then every spoken line gets at least `clear` dB over everything else."""
        for e in s.ev:
            if e['type'] in ('vo', 'cap', 'cut'): continue
            if e['type'] not in SOUNDS: raise SystemExit(f"unknown sound '{e['type']}' at {e['t']}: use {', '.join(SOUNDS)}")
            SOUNDS[e['type']](lambda x, t, g, pan=0.: add(s.fx, x, max(0, t), g, pan=pan), e['t'], e.get('v', 1.), e.get('i', 0), e.get('d', 1.))
        k = int(.015*SR)
        for t0, t1 in s.quiet: a, b = int(t0*SR), int(t1*SR); s.mus[a:a+k] *= np.linspace(1, 0, k)[:len(s.mus[a:a+k]), None]; s.mus[a+k:b] = 0
        vo = np.zeros(s.N); span = []
        for i, t in s.vo_t.items():
            x, sr = sf.read(os.path.join(s.H, 'voice', i+'.wav')); assert sr == SR, sr
            x = sfx.compress(x, thr=.12, ratio=3.); x *= .135/np.sqrt(np.mean(x[np.abs(x) > .01]**2)); a = int(t*SR); vo[a:a+len(x)] += x; span.append((i, a, a+len(x)))
        env = uniform_filter1d(np.abs(vo), int(.2*SR)); env = uniform_filter1d(np.clip(env/np.percentile(env[env > .005], 60), 0, 1), int(.12*SR))
        back = s.mus*.4*(1-.66*env)[:, None]+s.fx*.46*(1-.45*env)[:, None]+s.amb*.6; g = np.ones(s.N); r = int(.06*SR)
        for i, a, b in span:
            over = clear-(db(vo[a:b])-db(back[a:b].mean(1)))
            if over > 0: q = 10**(-over/20); g[a:b] = np.minimum(g[a:b], q); print('%s: bed −%.1f dB' % (i, over))
        g = uniform_filter1d(g, r); out = back*g[:, None]+vo[:, None]; out = np.stack([hp(out[:, c], 32) for c in (0, 1)], 1); print('peak before limiter %.2f' % np.abs(out).max())
        out = np.stack([sfx.limit(out[:, c], .85) for c in (0, 1)], 1)[:int(s.dur*SR)]; os.makedirs(os.path.join(s.H, 'out'), exist_ok=True); sf.write(os.path.join(s.H, 'out', 'mix.wav'), out, SR)
        json.dump([{'t0': round(e['t'], 3), 't1': round(e['t1'], 3), 'text': e['text'].replace(' ', ' ')} for e in s.ev if e['type'] == 'cap'], open(os.path.join(s.H, 'out', 'cues.json'), 'w', encoding='utf-8'), ensure_ascii=False)

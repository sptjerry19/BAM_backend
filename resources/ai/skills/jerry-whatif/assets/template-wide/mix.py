"""Score of a 16:9 film. Times come from events.json by shot id, so the music follows the picture when the voice moves.
Per chapter: a card chord, then a groove or a pad; quiet=[(t0, t1)] cuts the music dead (the cost, the big silence)."""
from audio import *
import json, os
H = os.path.dirname(os.path.abspath(__file__)); D = json.load(open(os.path.join(H, 'events.json'), encoding='utf-8'))
c = {e['id']: e['t'] for e in D['ev'] if e['type'] == 'cut'}; END = D['dur']
m = Mix(__file__, quiet=[])
m.tension(.1, c['s2'])
m.chord(c['s2'] + .4, [45, 57, 64, 69, 76], gap=.12, g=.22, d=3.2)       # title
m.chord(c['c1'] + .05, [41, 57, 60, 65], gap=.05, g=.2, d=2.0)          # chapter card
m.groove(c['B1'], c['H0'], 100, [C, G, Am, F], [0, 2, None, 1, 3, None, 2, 4], .8)
m.chord(c['H0'] + .35, [45, 57, 64, 69, 76], gap=.07, g=.26, d=2.2); m.groove(c['H0'] + 2, END, 104, [F, G, C, Am], [0, 2, 4, 2, 1, 3, 4, None], .8)
m.bed(0, END, 120, 900, g=.03)
m.finish()

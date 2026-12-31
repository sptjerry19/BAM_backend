"""Score of the whole film. Times come from events.json (cuts by id), so the music follows the picture when the voice moves.
Shape: cold open (tension, silence on the falling feather) → ch1 light and curious → ch2 cold → ch3 comic → ch4 polite, then tense
→ ch5 tension to the raised racket, then nothing at all to the knock on the door → ch6 warm, sunrise, the smash → ch7 gentle, end card."""
from audio import *
import json, os
H = os.path.dirname(os.path.abspath(__file__)); D = json.load(open(os.path.join(H, 'events.json'), encoding='utf-8'))
c = {e['id']: e['t'] for e in D['ev'] if e['type'] == 'cut'}; END = D['dur']
m = Mix(__file__, quiet=[(c['s5'] + .45, c['s9'] + .2), (c['B16'] + .2, c['C0']), (c['F8'], c['G1']), (c['G13b'] + .2, c['G13b'] + .5)])
card = lambda id, ms=(41, 57, 60, 65): m.chord(c[id] + .05, list(ms), gap=.05, g=.2, d=2.0)
# ---- 0: cold open
m.tension(.1, c['s5'] + .4)
m.chord(c['s9'] + 1.85, [38, 50, 57, 62], gap=0, g=.22, d=3.0)
m.pad(c['s10'], c['s11'] - c['s10'] + .6, [50, 57, 62, 65], .22)
m.chord(c['s11'] + .6, [45, 57, 64, 69, 76], gap=.12, g=.22, d=3.2)
card('c1')
# ---- 1: an ordinary Tuesday, then the shuttle under the microscope
m.groove(c['B1'], c['B6'], 100, [C, G, Am, F], [0, 2, None, 1, 3, None, 2, 4], .8)
m.groove(c['B6'], c['B13a'], 96, [F, C, G, Am], [None, 2, None, 3, None, 4, None, 2], .7, drums=False)
m.groove(c['B13a'], c['B14'], 112, [Am, F, C, G], [0, 2, 4, 2, 0, 3, 4, 3], 1.0)
m.groove(c['B14'], c['B16'], 96, [F, C], [None, 2, None, 1, None, 3, None, None], .6, drums=False)
m.pad(c['B16'], 2.4, [45, 52, 57, 60], .2)
# ---- 2: the morning without shuttles
card('C0', (40, 52, 55, 59)); m.pad(c['C1'], c['C11'] - c['C1'], [45, 52, 57, 60], .26)
m.groove(c['C1'], c['C5'], 92, [Am, Em], [None, 0, None, None, 2, None, None, 1], .5, drums=False)
m.tension(c['C7'], c['C11'] + .1, notes=(57, 60, 64, 60), step=.3)
m.chord(c['C11'] + .9, [45, 57, 64, 69, 72, 76], gap=.09, g=.26, d=3.0); m.pad(c['C11'] + .9, c['D0'] - c['C11'] - .9, [57, 64, 69, 72], .2)
# ---- 3: the most expensive shuttle in the world
card('D0', (43, 55, 59, 62))
m.groove(c['D1'], c['D8'], 116, [C, F, G, C], [0, 2, 4, 2, 1, 3, 4, None], 1.0)
m.groove(c['D8'], c['D13'], 108, [Am, F, G, Em], [4, 3, 2, 1, 0, None, 2, None], .9)
m.groove(c['D13'], c['D19'], 96, [F, C, G, Am], [None, 2, None, 3, None, 4, None, 2], .7, drums=False)
m.chord(c['D19'] + .1, [45, 57, 64, 69, 76], gap=.1, g=.22, d=2.6)
# ---- 4: new rules, the politest sport, then the world tunes in
card('E0', (41, 53, 57, 60))
m.groove(c['E1'], c['E10'], 88, [F, C, Dm, G], [0, None, 2, None, 1, None, 2, None], .6, drums=False)
m.groove(c['E11'], c['E12'], 88, [F, C], [0, None, 2, None, 1, None, 2, None], .6, drums=False)
m.tension(c['E12'], c['E14'], notes=(57, 64, 60, 64), step=.25)
m.pad(c['E14'], c['F0'] - c['E14'], [50, 57, 62, 65], .2)
# ---- 5: the cost
card('F0', (38, 50, 57, 62)); m.toms(c['F1'], c['F4'], step=.4); m.tension(c['F4'], c['F8'], notes=(57, 60, 64, 67), step=.22)
# (silence from the raised racket to the knock: heartbeats and the cork are foley)
# ---- 6: sixteen feathers
card('G0', (41, 57, 60, 65)); m.pad(c['G1'], c['G11'] - c['G1'], [53, 57, 60, 65], .28)
m.groove(c['G5'], c['G11'], 84, [F, C, Dm, G], [None, 2, None, 1, None, 3, None, None], .6, drums=False)
m.chord(c['G11'] + .3, [41, 53, 60, 65, 69, 72], gap=.14, g=.28, d=3.5); m.pad(c['G11'] + .3, c['G12'] - c['G11'], [53, 60, 65, 69], .3)
m.groove(c['G12'], c['G13b'] + .2, 120, [C, G], [0, 2, 4, 2, 0, 2, 4, 2], 1.0)
m.groove(c['G13b'] + .5, c['H0'], 120, [C, G, Am, F], [0, 2, 4, 2, 1, 3, 4, 3], 1.1)
# ---- 7: the real world, the question
card('H0', (48, 55, 60, 64)); m.groove(c['H1'], c['H4'], 98, [F, C, G, Am], [None, 2, None, 1, None, 3, None, 2], .7, drums=False)
m.chord(c['H4'] + .35, [45, 57, 64, 69, 76], gap=.07, g=.26, d=2.2); m.groove(c['H4'] + 2.0, END, 104, [F, G, C, Am], [0, 2, 4, 2, 1, 3, 4, None], .8)
# ---- room
for a, b, lo, hi in [(0, c['c1'], 120, 900), (c['B1'], c['C0'], 120, 900), (c['C1'], c['C2'], 200, 1400), (c['D2'], c['D8'], 200, 1400), (c['E1'], c['F12'], 250, 2600), (c['F13'], c['G0'], 250, 2600), (c['G12'], c['H0'], 250, 2600), (c['H1'], c['H4'], 120, 900)]:
    m.bed(a, b, lo, hi, g=.03)
m.finish()

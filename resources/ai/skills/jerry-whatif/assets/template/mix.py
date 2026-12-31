"""Score of this episode. Times follow VO / CUT in film.js; m.cut['s5'] and m.vo_t['b1'] give them. Chords: Am F C G Dm Em."""
from audio import *
m = Mix(__file__, quiet=[(2.2, 5.5)])                         # silence where the picture carries the moment
m.tension(.1, 1.9)
m.chord(m.vo_t['b1'] + .2, [69, 72, 76], gap=.14, g=.2)       # title lands
m.groove(7.5, m.cut['s6'], 120, [Am, F], [1, 3, None, 2, 4, None, 3, None])
m.chord(m.cut['s6'] + .35, [45, 57, 64, 69, 76], gap=.07, g=.26, d=2.2)
m.bed(0, m.cut['s6'])
m.finish()

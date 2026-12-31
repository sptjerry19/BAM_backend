"""Score of the approved episode: tension → dead stop on the impact → groove per section → silence at the cost → warm return."""
from audio import *
m = Mix(__file__, quiet=[(4.24, 8.88), (18.2, 18.88), (26.7, 28.08), (31.6, 33.38), (36.96, 41.18), (54.18, 54.52)])
m.tension(.1, 4.25)
m.chord(8.9, [69, 72, 76], gap=.14, g=.2, d=1.4)                                             # title lands
m.groove(10.3, 18.2, 104, [C, F, Am, G], [1, None, 3, 2, None, 4, None, 2], .9)              # how it normally works
m.groove(18.9, 25.2, 126, [Am, F], [1, 3, None, 2, 4, None, 3, None])                        # the rule is off
m.groove(25.2, 26.7, 126, [Am], [4, None, 3, None], drums=False)
m.groove(28.1, 31.5, 126, [Dm, Am], [1, 2, 3, 4, 6, 4, 3, 2], 1.1)
m.groove(33.4, 36.95, 140, [Am, F], [1, 3, 4, 3, 2, 4, 6, 4], 1.1)                           # faster and faster
for t, d, ms in [(41.2, 3.6, [57, 60, 64, 69]), (43.7, 3.4, [53, 60, 65, 69]), (45.9, 3.0, [55, 60, 64, 72]), (48.2, 3.4, [53, 57, 65, 72])]: m.pad(t, d, ms)
m.groove(46.0, 50.7, 60/.4375, [C, F, G], [1, 3, 4, 3, 6, 4, 3, 4], 1.2)                     # the reward
m.toms(51.65, 54.2); m.pad(51.5, 2.8, [45, 52, 57, 58]); m.chord(54.55, [45, 57, 64, 69, 76], gap=.07, g=.26, d=2.2)
m.bed(0, 27.2); m.bed(27.2, 31.1, 200, 1400, .07, .6); m.bed(31, 33.4, 250, 2600, .06); m.bed(33.4, 54.2, 110, 800)
m.finish()

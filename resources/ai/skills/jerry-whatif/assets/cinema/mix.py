"""Cinematic pulse under a pair of smashes. Follow event timing for both hits."""
from audio import *
m=Mix(__file__)
hits=[e['t'] for e in m.ev if e['type']=='smash']
for i,s in enumerate(hits):
    m.tension(max(.02,s-1.56),s-.04,notes=(50,57,62,65),step=.195)
    m.chord(s+.06,[38,50,57,62],gap=.035,g=.31,d=1.16)
    m.chord(s+1.22,[69,76,81],gap=.083,g=.22,d=.96)
    m.note(sweep(.51,130,3000),s-.48,.22)
    m.note(tom(44,.82),s,.5)
m.bed(0,m.dur,120,980,g=.042)
m.chord(8.84,[43,55,59,62,67],gap=.063,g=.26,d=1.11)
m.finish()

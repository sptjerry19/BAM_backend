from audio import *
m=Mix(__file__)
end=m.cut['end']
m.tension(.08,3.2)
m.groove(3.4,end-1,112,[Am,F,C,G],[1,None,3,None,4,2,None,3],.72)
m.chord(end+.35,[48,55,64,67,72],gap=.09,g=.18,d=2.6)
m.bed(0,m.dur-.1)
m.finish()

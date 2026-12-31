"""Offline regression tests. Use Lemo Python. Never modifies an episode or publishes."""
import unittest,tempfile,subprocess,sys
from pathlib import Path
from shorts import plan,unique,validate,load,write,format_check,fingerprint,ASSETS
from new_episode import ROOT
from voicecheck import ids,chapters
from boundaries import inspect

class Workflow(unittest.TestCase):
    def setUp(self):
        tmp=tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.p=Path(tmp.name)
    def make(self,*args):
        d=self.p/('test-'+str(len(list(self.p.iterdir()))))
        subprocess.run([sys.executable,str(ASSETS.parent/'scripts/new_episode.py'),d.name,'Kiểm thử','--root',str(self.p),*args],check=True,capture_output=True)
        return d,load(d/'episode.json')
    def test_default(self):
        d,c=self.make()
        self.assertEqual((c['size'],c['shorts'],len(load(d/'shorts.json'))),([1920,1080],3,3))
        self.assertIn('width="1920" height="1080"',(d/'index.html').read_text('utf8'))
        for x in (480,600,720): format_check(c,x)
        for x in (60,479,721): self.assertRaises(ValueError,format_check,c,x)
        self.assertEqual(self.make('--shorts','2')[1]['shorts'],2)
        self.assertEqual(self.make('--wide')[1]['mode'],'long')
        for m in ('--vertical','--wide-short','--wide-preview','--preview'):
            _,cfg=self.make(m)
            self.assertEqual(cfg['shorts'],0)
            if 'preview' in m:format_check(cfg,10)
    def test_style(self):
        for args in [(),('--wide',),('--wide-short',),('--wide-preview',),('--preview',),('--vertical',)]:
            d,c=self.make(*args)
            self.assertEqual(c['render_style'],'classic')
            self.assertFalse((d/'cinema.js').exists() or (d/'three.module.min.js').exists())
            template='template-wide' if c['size'][0]==1920 else 'template'
            self.assertEqual((d/'film.js').read_bytes(),(ASSETS/template/'film.js').read_bytes())
    def test_cinema_opt_in(self):
        for args in [(),('--wide-preview',),('--preview',),('--vertical',)]:
            d,c=self.make('--style','cinema',*args)
            self.assertEqual(c['render_style'],'cinema')
            for f in ['three.module.min.js','assets/THREE-LICENSE.txt','cinema.js','arena3d.js','players3d.js','shapes3d.js','motion3d.js','surface3d.js']:
                self.assertTrue((d/f).is_file(),f)
            for f in ('film.js','ch1.js','cover.js'):
                self.assertEqual((d/f).read_bytes(),(ASSETS/'cinema'/f).read_bytes())
        d,c=self.make('--style','classic')
        self.assertEqual(c['render_style'],'classic')
        self.assertFalse((d/'cinema.js').exists())
        self.assertEqual((d/'film.js').read_bytes(),(ASSETS/'template-wide/film.js').read_bytes())
    def test_motion(self):
        d,_=self.make('--wide-preview','--style','cinema')
        write(d/'package.json',{'type':'module'})
        subprocess.run(['node',str(ASSETS.parent/'scripts/test_motion.mjs')],cwd=d,check=True)
    def test_chapters(self):
        d,_=self.make()
        markers=load(d/'chapters.json')
        events={'dur':600,'ev':[dict(type='cut',id=c['cut'],t=c['plan_s']) for c in markers]}
        self.assertEqual(chapters(d,events)[0],'00:00 Mở')
        events['ev'][1]['t']=41.7
        self.assertTrue(chapters(d,events)[1].startswith('00:41 '))
        events['ev'].pop()
        self.assertRaises(ValueError,chapters,d,events)
    def test_edit(self):
        e={'dur':600,'ev':[{'type':'vo','id':'a','t':1},{'type':'vo','id':'b','t':105},{'type':'tok','t':103}]}
        specs=[dict(title=str(i),hook=f'H{i}',payoff=f'P{i}',question=[str(i),'?'],segments=[dict(start=i,end=i+45)]) for i in (0,100)]
        def edit(spec):return plan(spec,e,{'a':2,'b':2})
        p,q=map(edit,specs);unique([p,q])
        self.assertEqual(q['effects'][0]['t'],3)
        self.assertEqual(q['vo'],{'b':5})
        self.assertEqual(q['duration'],49)
        self.assertRaises(ValueError,unique,[p,q|{'segments':p['segments']}])
        for a,b in [(2,48),(0,41-1),(0,60),(0,601)]:
            self.assertRaises(ValueError,edit,specs[0]|dict(segments=[dict(start=a,end=b)]))
    def test_missing(self):
        self.assertRaises(ValueError,ids,[dict(id='a',text='a'),dict(id='A',text='b')])
        d,c=self.make()
        (d/'voice').mkdir()
        for name in ('dur','words','recordings'):write(d/'voice'/(name+'.json'),{})
        self.assertRaisesRegex(ValueError,'VO mismatch',validate,d,{'ev':[]})
        before=fingerprint(d);(d/'mix.py').write_text('# change score')
        self.assertEqual(before,fingerprint(d))
        write(d/'voice/words.json',{'a':[]})
        self.assertNotEqual(before,fingerprint(d))
    def test_bundle(self):
        self.check_bundle()
    def test_bundle_cinema(self):
        self.check_bundle('--style','cinema')
    def check_bundle(self,*args):
        # Exercise preparation and handoff on synthetic files only, with decoder results stubbed.
        import shorts
        from unittest.mock import patch
        from voicecheck import digest
        d,c=self.make('--shorts','2',*args)
        write(d/'shorts.json',[dict(title=f'Clip {t}',hook=f'Hook {t}',payoff=f'End {t}',question=[str(t),'?'],segments=[dict(start=t,end=t+45)]) for t in [0,100]])
        write(d/'lines.json',[dict(id=i,text='test') for i in ['a','b']])
        (d/'voice').mkdir()
        for i in ('a','b'):
            for ext in ['.raw.json','.wav','.mp3']:(d/'voice'/(i+ext)).write_bytes(b'test')
        for f in ['dur','words','recordings']:write(d/'voice'/(f+'.json'),{'a':2,'b':3})
        e={'dur':600,'ev':[dict(type='vo',t=1,id='a'),dict(type='vo',t=103,id='b')]+[dict(type='cut',id=x['cut'],t=x['plan_s']) for x in load(d/'chapters.json')]}
        def fixture(h,events):
            (h/'out').mkdir()
            write(h/'events.json',events)
            for name in ['CREDITS','POST.md','TREATMENT.md','FACTS.md']:(h/name).write_text('fixture',encoding='utf8')
            write(h/'out/qa.json',dict(documents_pending=[]))
            (h/'out/review-test').mkdir()
            write(h/'out/review-test/review.json',dict(sha256='test'))
            files={}
            for name in ['cover-A.jpg','cover-B.jpg','thumbnail.jpg']:
                (h/name).write_bytes(b'fixture')
                files[name]=digest(h/name)
            write(h/'out/covers.json',dict(sha256='test',brief=digest(h/'covers.json'),art=digest(h/'cover.js'),files=files))
        fixture(d,e)
        (d/'POST.md').write_text('\n'.join(chapters(d,e)),encoding='utf8')
        with patch.object(shorts,'verified',return_value='test'),patch.object(shorts,'validate'):
            shorts.run(d,'prepare')
            self.assertRaises(ValueError,shorts.run,d,'prepare')
            for n in (1,2):
                h=d/'shorts'/f'short-{n:02}'
                self.assertEqual(load(h/'episode.json')['render_style'],'source')
                if c['render_style']=='cinema':
                    self.assertEqual((h/'source/cinema.js').read_bytes(),(d/'cinema.js').read_bytes())
                    self.assertEqual((h/'cover.js').read_bytes(),(ASSETS/'cinema/cover.js').read_bytes())
                else:
                    self.assertFalse((h/'source/cinema.js').exists())
                    self.assertEqual((h/'source/film.js').read_bytes(),(ASSETS/'template-wide/film.js').read_bytes())
                    self.assertEqual((h/'cover.js').read_bytes(),(ASSETS/'kit/cover.js').read_bytes())
                self.assertIn('JERRY_PORTRAIT',(h/'film.js').read_text('utf8'))
                m=load(h/'edit.json')
                fixture(h,{'dur':m['duration'],'ev':[dict(type='vo',id=k,t=v) for k,v in m['vo'].items()]})
            shorts.run(d,'verify')
            self.assertEqual(len(load(d/'bundle.json')['shorts']),2)
            (h/'cover-A.jpg').write_bytes(b'changed')
            self.assertRaises(ValueError,shorts.run,d,'verify')
    def test_boundaries(self):
        orig=ROOT/'neu-cau-tach-doi'; f=orig/(orig.name+'.mp4')
        if not f.exists():self.skipTest('Historical fixture absent')
        events=load(orig/'events.json')
        if events['dur']!=52.75:self.skipTest('Fixture changed')
        (self.p/'out').mkdir()
        stats=inspect(self.p,f,events,{'size':[1080,1920]})
        self.assertEqual((stats['markers'],stats['estimated_shots'],stats['estimated_first15']),(25,15,8))
if __name__=='__main__':unittest.main()

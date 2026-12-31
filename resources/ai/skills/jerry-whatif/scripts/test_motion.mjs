// Offline invariants. Run from a newly scaffolded cinema episode.
import assert from 'node:assert/strict';
import {pathToFileURL} from 'node:url';
import {resolve} from 'node:path';
const fromEpisode=name=>import(pathToFileURL(resolve(name)).href);
const {spline,pose,stride,playback,lift}=await fromEpisode('motion3d.js');
const {v,flight}=await fromEpisode('cinema.js');
const close=(a,b,e=1e-8)=>assert.ok(Math.abs(a-b)<e,`${a} vs ${b}`);
const x=spline([[0,0],[.2,1],[.5,3],[1,1]]);
const h=.00001;
close((x(.2)[0]-x(.2-h)[0])/h,(x(.2+h)[0]-x(.2)[0])/h,.003);
assert.ok(x(.2+h)[0]-x(.2)[0]>4*h);
close(playback(0),0);
for(let i=-480;i<=480;i++){
 const q=i/240,p=pose(q,1.3+q);
 assert.ok(playback(q+h)>playback(q));
 close(p.racket.length(),1);
 assert.ok(p.jump>=0&&p.jump<.33);
 for(const s of [-1,1]){
  const {ankle}=stride(q,s,p.jump,p.x,p.z);
  assert.ok(ankle.y+p.jump>=.111-1e-6);
  if(q<-.3||q>1||q>.23&&q<.46){
   close(ankle.y,.111);
   const after=q>.23&&q<.46;
   close(ankle.x+p.x,s*(after?.28:.235));
   close(ankle.z+p.z,s*.144+(after?.26-s*.318:0))
  }
 }
}
for(const t of [-.2,-.1,0,.1,.2])close((lift(t-h)-2*lift(t)+lift(t+h))/(h*h),-9.81,.00001);
const first=pose(-.18,5.4);pose(.6,12);assert.deepEqual(pose(-.18,5.4),first);
const contact=v(-.41,2.48,-2.8);
const arc=flight(contact,v(-2.2,-4.8,20));
close(arc(0).p.distanceTo(contact),0);
assert.ok(arc(.2).p.z>contact.z&&arc(.2).p.y<contact.y);
console.log('Motion, contact, planted feet and seek checks passed');

import {g,W,H,WIDE,INK,YEL,fit,text} from './kit.js';
const [cfg,brief]=await Promise.all(['episode.json','covers.json'].map(async f=>(await fetch(f)).json()));
const {createStage,v,shuttle}=await import(cfg.render_style==='source'?'./source/cinema.js':'./cinema.js');
const art=brief[new URLSearchParams(location.search).get('cover')];
if(!['ban','jerry'].includes(art.who))throw Error('Provide a 3D character in cover.js for '+art.who);
const s=createStage({night:!!art.night}),sign=art.who==='ban'?-1:1;
const actor=sign===1?s.J:s.B;
s.J.move(2,0);s.B.move(2,0);
actor.move(2,0,{turn:-.28,surprise:art.face==='shock'?1:art.face==='worry'?.53:0,lookX:-.57,focus:art.face==='focus'?1:0,roll:.064});
s.arena.update(0,1.6,.36,0);
const eyes=actor.eyes(),at=(x,y,z)=>eyes.clone().add(v(x*sign,y,z*sign));
for(let i=0;i<art.count;i++){
 const {root}=shuttle(s.scene),k=i-(art.count-1)*.5;
 root.position.copy(WIDE?at(-.81+k*.16,.034-Math.abs(k)*.05,.25):at(k*.16,-.34,.3));
 root.quaternion.setFromUnitVectors(v(0,1,0),v(-.72*sign,-.7,.2*sign).normalize());
 root.scale.setScalar((WIDE?3.6:3)/Math.sqrt(art.count))
}
window.render=()=>{
 s.render(g,{eye:at(-.42,-.07,1.07),aim:at(-.42,-.01,0),focus:eyes,fov:46,aperture:8,vertical:{eye:at(-.22,.02,1.08),aim:at(0,.032,0),fov:76}});
 art.copy.filter(Boolean).forEach((line,j)=>text(line,WIDE?510:525,(WIDE?726:321)+(WIDE?175:133)*j,fit(line,WIDE?155:126,WIDE?882:853),j?YEL:'#fff8e4',{st:23,sc:INK}));
};
window.render();window.READY=true;

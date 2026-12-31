import * as K from './kit.js';
import { portrait, framing, captions } from './vertical.js';
const {g,film,words,lines,INK,YEL,fit,text,endCard}=K;
const edit=await (await fetch('edit.json')).json();
const frame=document.createElement('iframe');
frame.style.cssText='position:absolute;left:-2200px;width:1920px;height:1080px;visibility:hidden;border:0';
frame.src='./source/index.html';
document.body.append(frame);
const begin=performance.now();
while(!frame.contentWindow.READY){
  if(performance.now()-begin>15000) throw Error('Source timeline failed to load');
  await new Promise(resolve=>setTimeout(resolve,25));
}
const src=frame.contentWindow;src.JERRY_CLEAN=true;
const canvas=src.document.querySelector('#c');
const sourceCuts=src.EV.filter(e=>e.type==='cut').reverse();
const CUT={}, shots={}, CAP={}, texts=[];
for(const line of lines){
  if(captions[line.id]){CAP[line.id]=captions[line.id];continue;}
  const tokens=line.text.trim().split(/\s+/);
  if(tokens.length!==words[line.id].length) throw Error('Set manual captions for '+line.id+' in vertical.js');
  CAP[line.id]=[];
  const count=Math.ceil(tokens.length/5);
  for(let j=0;j<count;j++){
    const block=tokens.slice(Math.round(j*tokens.length/count),Math.round((j+1)*tokens.length/count));
    CAP[line.id].push([block.length,block.join(' ')]);
  }
}
edit.segments.forEach((s,i)=>{
  for (const label of src.JERRY_TEXTS??[]){
    const start=Math.max(s.start,label.t0), stop=Math.min(s.end,label.t1);
    if(stop<=start || label.pass) continue;
    const id=sourceCuts.find(e=>e.t<=start+1e-6).id;
    const v=framing[id]??{mode:s.mode??'focus'};
    if(src.JERRY_CINEMA && !framing[id]){
      if(!label.portraitBox) throw Error("Set portraitBox for "+label.id+" or override framing in vertical.js");
      texts.push({id:'portrait-'+i+'-'+label.id,text:label.text,t0:s.at+start-s.start,t1:s.at+stop-s.start,box:label.portraitBox});
    } else if(v.mode==='card'){
      texts.push({id:'card-'+i+'-'+label.id,text:v.rows.join(' '),t0:s.at+start-s.start,t1:s.at+stop-s.start,box:[90,345,965,920]});
    } else if(!['wide','custom'].includes(v.mode)){
      const [left,,right]=label.box;
      if(v.mode==='duo' || left<Math.max(v.x??s.x,v.x??s.to)-303.75 ||
         right>Math.min(v.x??s.x,v.x??s.to)+303.75){
        throw Error('Source text clipped in '+id+' at '+start+'s. Reframe in vertical.js with card, custom or wide.');
      }
    }
  }
  const draw=t=>{
    const q=t-s.at, u=s.start+q, k=K.seg(u,s.start,s.end);
    const id=sourceCuts.find(e=>e.t<=u+1e-6).id;
    src.JERRY_PORTRAIT=!!src.JERRY_CINEMA && !framing[id];
    src.JERRY_3D_FRAME=null;
    src.render(u);
    const view=framing[id]??{mode:s.mode??'focus'};
    if(src.JERRY_3D_FRAME) g.drawImage(src.JERRY_3D_FRAME,0,0,1080,1920);
    else portrait(id,t,u,canvas,K,view,K.lerp(s.x,s.to,K.ss(k)));
    if(t<3.2) text(edit.hook,527,325,fit(edit.hook,82,855),YEL,{st:20,sc:INK});
  };
  [s.at,...s.cuts].forEach((a,j)=>{const id='v'+i+'_'+j;CUT[id]=a;shots[id]=draw;});
});
CUT.end=edit.end;
shots.end=t=>endCard(t,edit.end,...edit.question);
texts.push({id:'hook',text:edit.hook,t0:0,t1:3.2,box:[90,205,960,350]},
  {id:'end',text:edit.question.join(' '),t0:edit.end+.8,t1:edit.duration,box:[80,220,990,640]});
film({VO:edit.vo,CUT,CAP,shots,DUR:edit.duration,stop:[edit.end],texts,
  ev:[...edit.effects,{t:edit.end,type:'flip'}]});

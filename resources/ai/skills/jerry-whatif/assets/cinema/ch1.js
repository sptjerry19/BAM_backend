// Reusable 10 s blocking study. Replace the story, cues and score when directing a new episode.
import * as K from './kit.js';
import {v,step,flight} from './cinema.js';
import {playback,lid,spline} from './motion3d.js';
const gaze=spline([[0,-.34,.31,-.17,-.032,.02],[.23,-.46,.53,-.235,-.085,.014],[.43,-.48,.57,-.298,-.109,.011],[.73,-.26,.71,-.23,-.109,-.039],[1.51,-.26,.6,-.113,-.071,0],[2.02,.52,.1,.17,.06,.06],[3,-.7,.22,-.302,0,.02],[4.5,-.67,.223,-.312,-.007,.03],[4.632,-.31,.571,-.34,-.048,.018],[4.793,.448,.32,-.204,-.129,-.061],[5.015,.47,.29,-.117,-.057,-.087],[5.15,-.47,.421,-.228,-.127,.032],[5.48,-.53,.39,-.406,-.115,.081],[7,.58,.19,.144,.06,0],[8.32,-.47,.19,-.31,0,0],[9,-.64,.381,-.39,-.109,.043],[9.25,-.42,.513,-.463,-.162,.078],[9.44,.361,.273,-.344,-.097,.015],[9.69,.429,.26,-.123,-.037,-.067],[10,.35,.28,-.176,-.092,-.043]]);
// Mouth width and aperture from the four spoken beats of the reaction.
const lips=spline([[4.4,.69,.34],[4.51,.63,1.27],[4.7,.57,.47],[4.81,.905,1.41],[4.937,.94,.37],[5.031,.836,1.08],[5.123,.508,.68],[5.173,.701,.212],[5.25,1.095,1.152],[5.42,.909,.277],[5.57,.71,.423]]);
export default function opening(T,stage){
const {J,B,left,right,arena}=stage;
const start=T.clock;
const contact1=39/24,contact2=161/24;
const CUT={s1:0,wind:21/24,track:48/24,pole:63/24,react:108/24,counter:134/24,wide:171/24,payoff:216/24};
const VO={a01:.46,a02:2.82,a03:4.43,a04:5.75,a05:7.76};
const CAP={a01:[[4,'Bạn đập *một quả.*']],a02:[[3,'Lưới *nhích lên.*']],a03:[[4,'Ơ, ai kéo đấy?']],a04:[[4,'Bên kia đập trả.']],a05:[[5,'Lại cao thêm *10 cm!*']]};
const smashA=flight(left,v(-2.2,-4.8,20)),smashB=flight(right,v(-3.4,-4.2,-22));
function meter(ctx,t,b){
 const w=ctx.canvas.width,h=ctx.canvas.height,vert=w<h;
 const x=w*(vert?.52:b?.53:.752),y=h*(vert?.34:b?.22:.32),r=vert?.86:1;
 ctx.save();ctx.translate(x,y);ctx.scale(r,r);ctx.textAlign='center';ctx.font='900 99px BVP';ctx.lineJoin='round';
 ctx.lineWidth=15;ctx.strokeStyle='#101b2a';ctx.fillStyle='#ffd242';ctx.shadowColor='#ff9826';ctx.shadowBlur=20;
 ctx.strokeText('+10 cm',0,0);ctx.fillText('+10 cm',0,0);ctx.shadowBlur=0;
 ctx.restore()
}
function frame(t){
 stage.reset();
 let qa=t-contact1,qb=t-contact2;
 // Retimed arc near contact. One continuous physical clock on both sides of the insert.
 let a=playback(qa),b=playback(qb),rise1=step(2.85,3.33,t),rise2=step(7.4,7.95,t);
 const boost=q=>step(0,.1,q)*(1-step(.24,.92,q));
 arena.update(t,1.50+.1*(rise1+rise2),boost(t-2.82)+boost(t-7.31),t<5?1-rise1:1-rise2);
 let shock=step(4.53,4.82,t)*(1-step(5.12,5.67,t))+step(8.51,8.9,t);
 const [lookX,lookY,turn,nod,roll]=gaze(t);
 const breath=step(4.55,4.83,t)*(1-step(4.88,5.2,t));
 J.move(a,t,{focus:1-step(1.82,2.3,t),lookX,lookY,surprise:shock,blink:lid(t,.244)+lid(t,4.584)+lid(t,9.432),turn,nod,roll,
   articulation:t>=4.45&&t<5.61?lips(t):null});
 B.move(b,t,{focus:step(4.8,5.92,t)*(1-step(7,8,t)),lookX:.39-.89*step(6.65,6.93,t),lookY:.55-.62*step(6.66,7.08,t)+.51*step(7.47,7.98,t),surprise:step(7.91,8.38,t),turn:.239-.451*step(6.63,7.31,t)+.211*step(7.98,8.34,t),nod:-.054+.1*step(6.9,7.31,t)-.176*step(7.54,8.09,t),blink:lid(t,5.881)+lid(t,8.083)});
 let second=t>=CUT.counter,contact=second?right:left,time=second?qb:qa,curve=second?smashB:smashA;
 const sec=time<0?time:time*.128+Math.max(0,time-.94)*.14;
 let focus=contact.clone();
 if(time<0){
   const approach=q=>({p:contact.clone().add(v(-q*.05,-q*.69-q*q*.24,(second?-.56:.56)*-q)),dir:v(0,-.69,second?.56:-.56).normalize()});
   focus=stage.shuttleAt(approach,time,1.32)
 }else if(sec<.52){
   focus=stage.shuttleAt(curve,sec,1.32,1-step(.24,.46,sec));
 }
 stage.impact(contact,time);
 let lens,eyes=J.eyes();
 if(t<CUT.wind){
  const u=step(0,CUT.wind,t),aim=eyes.clone().add(v(.089,-.025,.036));
  lens={eye:eyes.clone().add(v(-.66+.19*u,.028-.174*u,1.04-.23*u)),aim,fov:41-3*u,focus:eyes,aperture:7,roll:-.034,vertical:{fov:75,aim:eyes}}
 }else if(t<CUT.track){
  const u=step(CUT.wind,2,t),mid=J.root.position.clone().add(v(0,1.21+u*.362,.15));
  lens={eye:v(-2.82-.39*u,.77+.66*u,-.86-1.04*u),aim:mid,fov:52,roll:-.067,aperture:5,vertical:{fov:65}}
 }else if(t<CUT.pole){
  const u=step(CUT.track,CUT.pole,t);
  lens={eye:focus.clone().add(v(-.46-.28*u,.045-.15*u,.34-.26*u)),aim:focus.clone().add(v(0,0,.088)),fov:30,focus,aperture:12,roll:-.09,vertical:{aim:focus.clone().add(v(0,0,-.024)),fov:53}}
 }else if(t<CUT.react){
  const u=step(CUT.pole,CUT.react,t),aim=v(-2.966,1.55,.022);
  lens={eye:v(-3.89+.29*u,1.54+.045*u,1.07-.24*u),aim,focus:arena.post(-1),fov:34,aperture:12,vertical:{fov:62}}
 }else if(t<CUT.counter){
  let u=step(4.51,5.55,t);
  lens={eye:eyes.clone().add(v(-.58+.16*u,-.13+.034*breath,.94+.171*u+.085*breath)),aim:eyes.clone().add(v(.077,-.084,0)),fov:45,focus:eyes,aperture:7,vertical:{fov:80,aim:eyes}}
 }else if(t<CUT.wide){
  const u=step(CUT.counter,CUT.wide,t);
  lens={eye:v(-2.55+1.52*u,1.63+1.02*u,5.92+.61*u),aim:v(-.24,1.339+.15*u,3.01),roll:.031,fov:48,aperture:4.8,vertical:{aim:v(.298-.204*u,1.47,3.21),fov:73}}
 }else if(t<CUT.payoff){
  let u=step(CUT.wide,CUT.payoff,t);
  lens={eye:v(-6.84+.51*u,1.22+1.61*u,3.15-u*1.06),aim:v(0,1.29,.63),fov:39,aperture:3,vertical:{eye:v(-3.25,1.14,7.02),aim:v(-.67,1.45,.17),fov:77}}
 }else{
  let u=step(CUT.payoff,10,t);
  lens={eye:eyes.clone().add(v(-1+.53*u,-.135,1.21-.33*u)),aim:eyes.clone().add(v(-.065,-.049,.027)),fov:42,focus:eyes,aperture:7,roll:.061*u,vertical:{aim:eyes,fov:79}}
 }
 let ctx=stage.render(K.g,lens);if(t>=CUT.pole&&t<CUT.react||t>=CUT.wide&&t<CUT.payoff)meter(ctx,t,second)
}
function draw(t){
 const delta=Math.min(Math.abs(t-contact1),Math.abs(t-contact2));
 // Keep the exact contact, the labels and all cut boundaries sharp.
 if(delta>.012&&delta<.305)stage.expose(frame,t,{samples:5,angle:115});
 else frame(t)
}
const shots=Object.fromEntries(Object.keys(CUT).map(id=>[id,t=>draw(t-start)]));
const ev=[...[contact1,contact2].flatMap(t=>[{t:t-.42,type:'jump',v:.78},{t:t-.155,type:'swing',v:1.32},{t,type:'smash',v:1.28},{t:t+.08,type:'boom',v:.64}]),
 ...[2.87,7.42].flatMap(t=>[{t,type:'twang',v:.84},{t:t+(t<4?.94:.19),type:'glint',v:.83}]),{t:2.05,type:'wind',v:1.6,d:.66},{t:4.24,type:'pop',v:.42}];
const texts=[[CUT.pole,CUT.react],[CUT.wide,CUT.payoff]].map(([t0,t1],i)=>({id:'height'+i,text:'+10 cm',t0,t1,portraitBox:[350,535,774,690],box:K.WIDE?(i?[770,115,1290,282]:[1160,157,1736,492]):[270,430,840,710]}));
for(const [id,t] of Object.entries(CUT))T.cut(id,start+t);
for(const [id,t] of Object.entries(VO))T.VO[id]=start+t;
Object.assign(T.CAP,CAP);
T.wait(10);
return {shots,ev:ev.map(e=>({...e,t:start+e.t})),texts:texts.map(e=>({...e,t0:start+e.t0,t1:start+e.t1}))};
}

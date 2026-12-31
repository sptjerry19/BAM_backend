// Hệ tọa độ trước phép biến đổi máy. Mọi mốc va chạm chung lưới thời gian với tiếng.
import {ease,flight,jump,anchor,pulse} from './motion.js';
import {keys} from '../net-hai/motion.js';
import {scenery,foreground} from './sets.js';
export const strokes={
 smash:{name:'Bật đập chéo',load:[-135,-346,.82],hit:[-144,-465,-.45],follow:[-165,-239,-2.16],rise:108,to:[-136,996],duration:.26,from:215},
 drive:{name:'Tạt ngang',load:[-89,-346,.14],hit:[-171,-322,-1.29],follow:[-118,-299,-2.13],rise:0,to:[-134,598],duration:.23,from:448},
 lob:{name:'Cứu cầu thấp',load:[-96,-222,-3.26],hit:[-183,-171,-2.19],follow:[-128,-383,-.65],rise:0,to:[-129,136],duration:.57,from:285},
 tap:{name:'Chụp lưới',load:[-133,-314,-.45],hit:[-188,-346,-.83],follow:[-191,-316,-1.76],rise:0,to:[-119,972],duration:.29,from:303},
 clear:{name:'Phông cuối sân',load:[-123,-381,.78],hit:[-152,-453,-.21],follow:[-176,-258,-1.76],rise:58,to:[-138,-81],duration:.53,from:120},
 dropnet:{name:'Bỏ nhỏ sát lưới',load:[-106,-267,-2.12],hit:[-169,-272,-1.49],follow:[-159,-300,-1.09],rise:0,to:[46,1065],duration:.75,from:505}
};
const mix=(x,y,f)=>x+(y-x)*f;
export function strokeState(kind,clock,{cut=0,fps=30,open=0}={}){
 const def=strokes[kind];if(!def||!Number.isFinite(clock)||fps<=0)throw Error('Sai động tác hay thời gian');
 const hitFrame=Math.round((cut+.8)*fps),hit=hitFrame/fps;
 const air=Math.round(.20*fps),land=(hitFrame+air)/fps;
 const x=473,floor=1050,z=.94;
 function sample(dt){
  const load=ease(dt,-.57,-.19),swing=ease(dt,-.155,.012),late=ease(dt,.005,.215),reset=ease(dt,.31,.79);
  const u=pulse(dt+.15,.32),hip=13*load-35*swing+22*reset;
  const pop=def.rise?jump(dt+air/fps,2*air/fps,def.rise):{rise:0,landing:0,load:0};
  const lunge=(kind==='lob'?68:kind==='dropnet'?36:14)*u;
  const wrist=[-92,-265,-.95].map((v,i)=>{
   const prep=mix(v,def.load[i],load);return mix(mix(mix(prep,def.hit[i],swing),def.follow[i],late),v,reset)
  });
  const moving=load*(1-reset);
  const [gx,gy,ang]=wrist;
  const pose={open,feet:49,hip,shift:hip*1.5-12*u,drop:lunge+26*pop.load+31*pop.landing,bend:13*u,tilt:-.09*moving+.1*late*(1-reset),
    tail:.33*pulse(dt+.11,.29)-.27*pulse(dt-.09,.45),blink:pulse(dt-.09,.105),grin:dt<.02?-.29:.58,
    eyes:dt<.17?'angry':'round',gx:-5,gy:dt<0?-4:3,flatShadow:true,
    arms:[[gx,gy,-144+33*load,-273+Math.min(0,gy+305)*.54,ang,.89],[93+54*moving,-218-88*moving,134,-230]]};
  return {pose,rise:pop.rise,y:floor-pop.rise}
 }
 const dt=clock-hit,st=sample(dt),touch=sample(0),cork=anchor(x,touch.y,z,touch.pose).strings;
 const ball=dt<0?flight([-152,def.from],cork,dt+.58,.58,1.26,1530):flight(cork,def.to,dt,def.duration,kind==='dropnet'?4.5:2.46,1630);
 const strings=anchor(x,st.y,z,st.pose).strings;
 const event=Math.abs(dt)<.00001?'hit':def.rise&&Math.abs(land-clock)<.00001?'land':null;
 return {...st,x,z,hit,land:def.rise?land:null,dt,event,cork:ball.slice(0,2),angle:ball[2],strings,show:dt>=-.58&&dt<=def.duration}
}
export function rally(nh,g,place,lead,clock,opts={}){
 const state=strokeState(opts.action,clock,{...opts,open:opts.talking===lead?opts.open:0});
 const {x,y,z,pose,dt,rise,cork,angle,show}=state;
 const bend=pulse(dt+.04,.18),zoom=opts.zoom===false?0:ease(dt,-.55,-.10);
 const view=opts.close?[340,620,1.17+.07*zoom,-12,44,0]:[360,657,1+.065*zoom,0,-5*bend,0];
 const actor=nh.stage(R=>{
  scenery(g,R,place,clock,{clearCourt:true});
  R.group(x,1050,0,z*(1-rise/415),()=>{let p=new Path2D();p.ellipse(0,-5,119,12,0,0,Math.PI*2);R.paint(p,'#14234555')});
  const anchor=R.actor(lead,x,y,z,pose,clock);
  if(Math.hypot(anchor.strings[0]-state.strings[0],anchor.strings[1]-state.strings[1])>.001)throw Error('Lệch neo vợt');
  if(show){if(dt>=0&&dt<.115)R.sparks(cork[0],cork[1],dt/.115,.67,7);R.shuttle(cork[0],cork[1],angle,.78)}
  if(opts.front!==false)foreground(g,R,place,clock,{pan:-16*zoom});
  return anchor
 },{view,bg:()=>{}});
 return {...state,feetY:y,actor}
}

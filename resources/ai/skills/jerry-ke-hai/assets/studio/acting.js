import {players,cast} from './cast.js';
import {ease,pulse,arm} from './motion.js';
import {scenery,foreground,locations} from './sets.js';

// x,y là bàn chân. Ổn định khi tua lại. Không dùng thời gian máy hay sinh ngẫu nhiên.
export function act(role,age,{action=players[role]?.pose||'offer',side=1,open=0,delay=0}={}){
 if(!Object.hasOwn(cast,role))throw Error('Không có vai '+role);
 const t=age-delay,s=side<0?-1:1;
 const rise=(a,b)=>ease(t,a,b),hold=(a,b)=>rise(a,b)*(1-rise(1.28,1.63));
 const head=hold(.10,.34),hand=hold(.17,.42),focus=hold(.025,.12);
 const flick=pulse(t-.29,.18),slow=pulse(t-.42,.36),tick=pulse(t-.43,.12),breath=1.8*Math.sin(t*3.6);
 const pose={gx:5*s*focus,gy:0,shift:s*5*head,tilt:s*.053*head,nod:breath,tail:.19*slow-.12*flick,grin:.24,blink:pulse(t-1.17,.105),open,
  arms:[[-78,-195,-103,-266],[78,-195,103,-266]],feet:38};
 const point=(dir,x,y,bent=0,mode='point')=>{pose.arms[dir>0?1:0]=arm(dir*(78+(x-78)*hand),-195+(y+195)*hand,dir*(103+bent*hand),-266+14*hand,mode)};
 const look=(eyes,grin,lift=0)=>Object.assign(pose,{eyes:focus>.45?eyes:'bean',grin:grin*head+.24*(1-head),lift:lift*head});
 switch(action){
 case 'stop':point(s,150,-332-14*flick,26);look('angry',-.65);pose.nod+=12*tick;pose.feet=52;break;
 case 'check':point(-s,17,-275,4,'fist');point(s,44,-308,13);pose.gy=6*head;pose.nod+=14*head;pose.brow=-7*hand;pose.grin=-.12;break;
 case 'boast':point(s,117,-361,31);point(-s,64,-217,30,'fist');pose.nod-=11*head;pose.lid=.55*hand;pose.grin=.9;break;
 case 'call':point(s,103,-414,60,'fist');pose.shift+=14*s*head;pose.nod-=11*hand;look('round',.02,4);break;
 case 'rush':point(s,129,-306,-6,'fist');point(-s,144,-273,23,'fist');pose.shift=24*s*head;pose.drop=13*head+7*flick;pose.bend=10*hand;pose.sweat=hand;look('worry',-.4,6);break;
 case 'aim':point(s,121,-380,39,'fist');pose.lid=.82*hand;pose.tilt=-.14*s*head;pose.grin=-.2;break;
 case 'calm':point(s,146,-281+43*slow,13,'fist');pose.nod+=10*slow;pose.lid=.33*head;pose.grin=.6;break;
 case 'offer':point(s,156,-272-11*flick,20,'fist');point(-s,65,-219,24,'fist');pose.brow=8*head;pose.grin=.78;break;
 case 'shock':for(let dir of [-1,1])point(dir,124,-338,43,'fist');look('round',-.56,10);pose.shift=-10*s*head;pose.squash=.048*tick;pose.sweat=slow;pose.nod+=8*tick;break;
 case 'cheer':for(let dir of [-1,1])point(dir,154,-449+17*slow,65,'fist');look('laugh',.94,9);pose.drop=18*pulse(t-.07,.19)+8*pulse(t-.51,.19);pose.nod-=8*flick;break;
 case 'doubt':point(-s,30,-281,18,'fist');point(s,2,-262,22,'fist');pose.lid=.7*hand;pose.brow=-9*s*head;pose.tilt=-.09*s*head;pose.grin=-.4*hand;break;
 case 'plead':for(let dir of [-1,1])point(dir,14,-339,9,'fist');look('worry',-.7,6);pose.drop=16*head;pose.sweat=.67*hold(.28,.56);pose.nod+=10*slow;break;
 default:throw Error('Sai động tác '+action)
 }
 return pose
}
// Cặp diễn tham khảo. Phản ứng chậm 3 khung ở 30 fps. Các tập tự cấp open theo WAV.
export function block(nh,g,place,lead,t,{partner='jerry',talking=null,open=0,action,zoom=true,close=false,front=true}={}){
 const row=locations[place],z=zoom?ease(t,.12,.64):0;
 if(lead===partner)throw Error('Trùng vai chính và vai phụ');
 if(talking && ![lead,partner,'off'].includes(talking))throw Error('Vai đang nói chưa vào cảnh');
 const view=close?[359,611,1.42+.12*z,partner?-128:0,68,0]:[360,630,1+.085*z,-18*z,9*z,0];
 return nh.stage(R=>{
  scenery(g,R,place,t);
  const pts={};
  const reactions=['shock','doubt','check','cheer','calm','plead','aim','offer'];
  const index=Object.keys(locations).indexOf(place);
  if(partner)pts[partner]=R.actor(partner,176,1012,.84,act(partner,t,{side:1,delay:.10,action:reactions[(index+8)%8],open:talking===partner?open:0}),t);
  const hero=players[lead],size=hero?.w<53?.76:.96;
  const px=partner?488:360;
  pts[lead]=R.actor(lead,px,1058,size,act(lead,t,{side:partner?-1:1,action,open:talking===lead?open:0}),t);
  if(front&&row)foreground(g,R,place,t,{pan:-13*z});
  return pts
 },{view,bg:()=>{}})
}


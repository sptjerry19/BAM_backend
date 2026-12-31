import {locations} from './places.js';
import {objectAt} from './objects.js';
const colors={
 sea:'387da9 a4e0e4 388a9a 25516f f36c43 ffd26a',ice:'89afcf e2f7fa a3c2d4 416587 167e95 ffb951',
 jade:'208578 c4ebad 65ab7d 175764 eb7046 f7d766',berry:'9c4265 ffc6a7 b55675 602d5a eb4262 ffd675',
 plum:'332661 b55a9e 58477a 302047 06cfce ffb64c',ink:'151938 47678c 2f4864 1b254b f65a5e 5ddde3',
 dawn:'eb805e ffe0a5 d79960 86516a 235f81 fcc951',amber:'99543d ffd594 b87150 693d46 168a8d ffcb60',
 sun:'ed9e35 fff0b2 de9d5c 884e37 e44932 1e8883',coral:'d55552 ffc688 bd6255 75384e 217993 fcc85c'
};
function kit(g,R,d,t){
 const [top,sky,floor,D,A,Y]=colors[d.palette].split(' ').map(x=>'#'+x);
 const K='#29233a',W='#fff5dc',S='#17193742',H='#ffffff52',F='#2a9783',O='#ee5543',B='#447faa',M='#9ce5dc';
 const {sin,cos,PI}=Math;
 function rect(x,y,w,h,c,s=K,a=5,j=3){let p=new Path2D();p.roundRect(x,y,w,h,a);R.paint(p,c,s,j)}
 function dot(x,y,w,h,c,s=K,j=3){let p=new Path2D();p.ellipse(x,y,w,h,0,0,PI*2);R.paint(p,c,s,j)}
 function grad(y,h,...cc){let a=g.createLinearGradient(0,y,0,y+h);cc.forEach((c,i)=>a.addColorStop(i/(cc.length-1),c));return a}
 function at(x,y,s,fn,a=0){R.group(x,y,a,s,fn)}
 const l=R.line,p=(q,c,s=K,j=3)=>R.path(q,c,s,j);
 return {g,R,t,d,top,sky,floor,D,A,Y,K,W,S,H,F,O,B,M,sin,cos,PI,r:rect,e:dot,p,l,G:at,grad}
}
export function world(g,R,id,t=0){
 const d=locations[id];if(!d)throw Error('Thiếu cảnh '+id);
 const q=kit(g,R,d,t),{top,sky,floor,D,A,Y,K,W,S,H,F,O,B,M,sin,cos,PI,r,e,l,p,G,grad}=q;
 const mode=d.mode, night=['space','night'].includes(mode)||['plum','ink'].includes(d.palette);
 const outdoor='track field sky hill street rain water space night'.split(' ').includes(mode);
 g.save();
 try {
 r(-5,-5,730,1290,grad(0,810,top,sky),null);
 function cloud(x,y,z){G(x,y,z,()=>{for(let [u,v,a,b] of [[0,0,95,17],[-44,-10,28,23],[6,-24,39,34],[45,-9,27,23]])e(u,v,a,b,'#fffaec99',null)})}
 function bulbs(y){p('M-20 '+y+' q365 183 760 0',null,K,5);for(let i=0;i<12;i++){let u=(i+.3)/12,x=-20+730*u+30*u*u,v=y+366*u*(1-u);l(x,v,x,v+20,K,5);e(x,v+29,29,31,'#ffda663b',null);e(x,v+27,10,14,i%3?W:Y,K,2)}}
 function crowd(){for(let j=0;j<4;j++){let y=625+44*j;r(0,y,720,51,D,K,2);for(let i=0;i<18;i++){let x=41*i+j%2*18;e(x,y-5,16,17,[Y,A,M,O,W][(17*i+j)%5],S,2);e(x,y-24,12,13,'#ebaf82',K,2);e(x-2,y-33,14,7,K,null)}}}
 if(outdoor){
  if(night){for(let i=0;i<91;i++){let x=5+i*137%717,y=29+i*i*31%657; e(x,y,1.1+i%3,1.1+i%3,W,null)}}
  if(mode!=='space'){
   let sx=['dawn','berry'].includes(d.palette)?183:551;
   e(sx,195,121,121,'#fff7be30',null);e(sx,195,82,82,'#ffedac',null);
   for(let j=0;j<5;j++)cloud(50+j*156+24*sin(.18*t+j),157+113*j%244,.5+.18*(j%4));
   for(let j=0;j<2;j++){let y=472+132*j;for(let i=-1;i<5;i++){let x=i*226+63*j;
    p('M'+(x-115)+' 800 Q'+(x+39)+' '+(y-203+i%2*90)+' '+(x+225)+' '+y+' L'+(x+435)+' 813Z',j?'#36567584':'#50678954',null)}}
  }
  if(['sky','street','rain','night'].includes(mode)){
   for(let i=0;i<10;i++){let h=175+i*173%227,x=i*83-39;r(x,785-h,88,h,i%2?D:top,S,1);r(x+5,777-h,35,8,D);for(let k=0;k<h-54;k+=36)for(let j=0;j<3;j++)r(x+11+j*24,805-h+k,15,23,night?((i+k+j)%3?Y:S):H,null,2)}
   r(0,719,720,93,'#374561',K);l(0,743,720,743,W,4);for(let i=0;i<6;i++)r(i*142,782,78,6,Y,null)
  }
  if(mode==='field'||mode==='track'){for(let i=0;i<13;i++)e(i*61,689,66,67+i%3*29,i%2?'#1e795e':'#2d9872',D,2);r(0,727,720,115,'#7bb95a',null)}
  if(mode==='water'){r(0,557,720,334,grad(557,279,B,F,M),null);for(let i=0;i<65;i++){let x=i*101%724+12*sin(t*1.6+i),y=574+i*43%255;l(x,y,x+18+i%33,y,H,3)}}
 }else{
  if(['tile','pool'].includes(mode))for(let x=0;x<720;x+=90)for(let y=0;y<810;y+=90)r(x,y,90,90,(x/90+y/90)%2?H:'#ffffff0c','#ffffff50',2,2);
  if(mode==='room'||mode==='store'){
   r(0,541,720,289,D,null);for(let i=0;i<21;i++)l(i*36,554,i*36,810,S,4);r(-7,527,735,24,W,D);
   for(let x of [45,658]){r(x,0,22,527,S,null);r(x+6,0,4,527,H,null)}
  }
  if(mode==='store'){for(let y of [163,380,597]){for(let x=20;x<720;x+=99){r(x,y,93,186,(x+y)%3?floor:top,D,3);r(x+32,y,26,182,H,null);r(x+8,y+39,30,23,W,null)}r(-3,y+181,726,18,D)}}
  if(mode==='hall'||mode==='stage'||mode==='roof'||mode==='stall'){
   for(let i=-1;i<7;i++){let x=i*130;l(x,43,x+65,132,D,13);l(x+65,132,x+130,43,D,13)}
   for(let y of [40,137]){r(-8,y-9,736,21,A,K,2);l(0,y-6,720,y-6,H,3)}
   for(let x of [14,682])r(x,144,23,680,D);
  }
  if(mode==='hall'){for(let i=0;i<8;i++){r(33+i*83,176,77,170,grad(175,160,'#7dd2e0',W),D,2);l(37+i*83,230,104+i*83,230,W,6)}
   if(['refbox','draw','fan'].includes(id))crowd();
   else {r(0,563,720,233,D,null);for(let x=0;x<720;x+=60)r(x,563,9,233,H,null);r(0,551,720,23,A);}
  }
  if(mode==='stage'){
   if(['podium','press'].includes(id))crowd();for(let s of [-1,1])G(360,0,1,()=>{g.scale(s,1);p('M-360 24L-66 44Q-83 177 -295 458Q-234 639 -240 827H-360Z',A,D,5);for(let i=0;i<4;i++)p('M'+(-132-i*51)+' 36 Q-185 273 -317 439',null,S,13);l(-356,453,-292,441,Y,17)});
   for(let x of [164,556]){p('M'+x+' 130 l-225 660 h460Z',grad(133,660,'#fffac567','#fffac505'),null);r(x-34,96,68,47,K);e(x,140,31,10,W)}
  }
  if(mode==='stall')objectAt(q,'awning',355,318,3.27);
  if(mode==='roof'){p('M-8 -10H730V279L357 106L-8 279Z',D);for(let j=0;j<2;j++)p('M0 '+(305+j*28)+' L360 '+(115+j*28)+' L720 '+(305+j*28),null,j?K:Y,15)}
  if(mode==='tunnel')for(let i=0;i<5;i++){let f=1-i*.16,w=396*f,h=474*f;r(360-w,423-h,w*2,h*2,i%2?top:D,K,14,6);r(360-w+12,446-h,2*w-24,10,Y,null);for(let s of [-1,1])l(360+s*(w-25),475-h,360+s*(w-25),372+h,H,8)}
  if(['room','store','tile','pool'].includes(mode))for(let x of [167,554]){l(x,0,x,119,D,6);p('M'+(x-74)+' 141 h148 l112 472 h-373Z',grad(140,480,'#fffbd550','#fffbd500'),null);r(x-72,109,144,28,W,K,10);l(x-54,133,x+54,133,Y,4)}
 }
 const ground=mode==='track'?'#d36245':mode==='space'?'#78769a':mode==='water'&&id==='beach'?'#f2c66a':floor;
 r(-5,808,730,480,grad(808,500,ground,sky),null);
 if(['space','hill','field'].includes(mode)||id==='beach'){
  for(let i=0;i<60;i++)e(i*137%727,826+i*47%442,8+i%20,2+i%4,i%3?'#ffffff42':'#1b284329',null)
 }else{
  for(let x=-1400;x<2200;x+=254)l(360+.22*(x-360),810,x,1284,mode==='track'?W:S,mode==='track'?9:2.4);
  for(let i=1;i<6;i++)l(0,808+18*i*i,720,808+18*i*i,S,2);
  r(-2,791,725,24,D,null,0);l(0,793,720,793,H,5)
 }
 if(mode==='hall'){for(let y of [868,1167])l(0,y,720,y,W,8);for(let x of [181,539])l(x,811,x*2.5-540,1280,W,7)}
 if(mode==='pool'){r(0,552,720,276,'#39bfce',D);for(let y=580;y<800;y+=65)for(let x=0;x<720;x+=25)r(x,y,25,13,x%2?O:W,D,6,1)}
 if(mode==='night'||id==='festival')bulbs(95);
 for(let [name,x,y,z] of d.props){
  if(name==='flag'&&y<790)l(x-52*z,y,x-52*z,808,D,6*z);
  if(name==='cup'&&id==='vip'){r(x-110,y-4,220,15,W,D);r(x-70,y+11,140,12,D)}
  if(name==='cup'&&id==='podium')y=927-109*2.69;
  if(name==='cuptea'&&id==='milk')y=905;
  if(name==='bread'&&id==='bakery')r(24,y-8,302,142,'#aa6244',D);
  if(name==='boat'&&id==='ferry')y=690;
  objectAt(q,name,x,y,z)
 }
 }finally{g.restore()}
}
export function foreground(g,R,id,t=0,{pan=0}={}){
 const d=locations[id];if(!d)return;
 const q=kit(g,R,d,t),{K,W,A,D,Y,S,M,H,r,l,e,p,sin,grad}=q;
 g.save();
 try{
 g.translate(pan,0);
 const obj=(...a)=>objectAt(q,...a);
 switch(d.front){
 case 'net':r(-130,1088,980,220,'#19263845',null);for(let j=-110;j<860;j+=26)l(j,1088,j,1300,S,2);for(let j=1100;j<1290;j+=27)l(-120,j,850,j,S,2);r(-110,1076,940,20,W,K);break;
 case 'desk':r(-130,1110,980,190,D);r(-130,1111,980,39,A);l(-130,1117,850,1117,H,6);break;
 case 'rail':for(let x=22;x<870;x+=226)r(x,1072,20,241,D);r(-130,1058,980,31,D);l(-110,1066,840,1066,H,6);break;
 case 'rope':for(let x of [50,670]){r(x-10,989,20,281,Y);e(x,989,24,24,Y)}p('M50 999 Q360 1290 670 999',null,K,24);p('M50 999 Q360 1290 670 999',null,A,16);break;
 case 'rain':for(let i=0;i<64;i++){let y=(i*487+t*(i%3?865:1160))%1360-72,x=i*173%870-y*.13;l(x,y,x-6,y+45,H,i%3?2:4)}break;
 case 'grass':case 'rock':for(let i=0;i<24;i++){let x=i*39-80,y=1254-(i*57%92);if(d.front==='rock')e(x,y,44,26,i%2?D:K);else p('M'+x+' 1280 q-35 -65 -25 -132 q34 73 48 139Z',i%2?'#226754':'#519751',D)}break;
 case 'seats':for(let i=-1;i<5;i++)obj('seat',92+193*i,1330,1.48);break;
 case 'belt':r(-110,1111,940,42,D);r(134,1100,78,64,K);break;
 case 'boxes':obj('box',33,1310,1.48);obj('box',678,1380,1.62);break;
 case 'flowers':for(let x of [18,690])obj('flowers',x,1380,1.63);break;
 case 'monitor':r(364,1101,423,246,K,D,19);r(384,1116,400,196,D);break;
 case 'flag':obj('flag',30,1358,1.66);break;
 case 'basket':obj('basket',658,1317,1.56);break;
 case 'cone':obj('cone',82,1288,1.18);break;
 case 'camera':obj('tripod',69,1390,1.86);break;
 case 'none':break;
 default:throw Error('Sai lớp gần '+d.front)
 }
 }finally{g.restore()}
}


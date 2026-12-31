// Set coordinates in 720 × 1280 design pixels. Draw furniture below actors unless explicitly foreground.
import {locations} from './places.js';
import {world} from './world.js';
export {locations,world};
export {foreground} from './world.js';
export {objectAt} from './objects.js';
export const places={
 room:'Phòng ngủ',work:'Văn phòng',meet:'Phòng họp',court:'Sân cầu',lockers:'Phòng thay đồ',
 counter:'Quầy thu ngân',shop:'Cửa hàng vợt',stand:'Khán đài',street:'Phố buổi sáng',gate:'Cổng nhà thi đấu',
 lift:'Thang máy',cafe:'Quán cà phê',clinic:'Phòng khám',bus:'Xe buýt',park:'Công viên',
 kitchen:'Bếp gia đình',gym:'Phòng tập tạ',rooftop:'Sân thượng',garage:'Bãi xe',arena:'Sân chung kết',
 ...Object.fromEntries(Object.entries(locations).map(([id,row])=>[id,row.name]))
};
export function scenery(g,R,id,t=0,{clearCourt=false}={}){
 if(Object.hasOwn(locations,id))return world(g,R,id,t);
 const I='#28233b',W='#fff5d8',H='#ffbb46',V='#387d86',D='#214058',B='#3375aa',O='#fb6841',Q='#553948',wood='#bb6540',mint='#4ac2a1',S='#24153440',L='#fff9e690';
 const {line:l,group:G,path:p,paint,label}=R;
 const {sin,cos,PI}=Math;
 function r(x,y,w,h,c,b=null,d=3,a=0){let q=new Path2D();q.roundRect(x,y,w,h,a);paint(q,c,b,d)}
 function e(x,y,u,v,c,b=null,d=3){let q=new Path2D();q.ellipse(x,y,u,v,0,0,PI*2);paint(q,c,b,d)}
 function grad(y,h,c,d){let a=g.createLinearGradient(0,y,0,y+h);a.addColorStop(0,c);a.addColorStop(1,d);return a}
 function text(str,x,y,z,c=W){g.font='900 '+z+'px BVP';g.textBaseline='middle';g.textAlign='center';g.fillStyle=c;g.fillText(str,x,y)}
 function sign(str,x,y,w,h,color,txt=W){r(x-w/2+6,y-h/2+9,w,h,S,null,0,11);r(x-w/2,y-h/2,w,h,color,I,4,12);r(x-w/2+6,y-h/2+6,w-12,h-12,null,'#ffffff88',2,8);text(str,x,y,Math.min(h*.55,w/(str.length*.75)),txt)}
 function wall(top,bot,floor,base=804){
  r(-8,-8,736,base+10,grad(0,base,top,bot));r(0,base,720,1281-base,grad(base,500,floor,bot));
  r(0,base-31,720,32,D);r(0,base-28,720,5,L);
  for(let x=-1400;x<2700;x+=280)l(360+(x-360)*.25,base,x,1280,S,2);
  for(let i=1;i<6;i++)l(0,base+22*i*i,720,base+22*i*i,S,2);
  r(0,0,720,105,'#1a12382e');l(0,101,720,101,'#fff5df80',7)
 }
 function city(night=false){
  r(0,0,720,1280,grad(0,811,night?'#292154':'#42bafd',night?'#f38a68':'#ffedbf'));
  e(554,223,80,80,night?'#ffce78':'#fff2b8');e(554,223,98,98,'#ffe9b838');
  for(let j=0;j<6;j++)G(10+j*125,158+(j*79)%280,0,.78,()=>{for(let k=0;k<4;k++)e(k*42,0,39,k%3?25:38,'#fff9ee83')});
  for(let i=0;i<13;i++){let h=201+i*71%265,x=i*65-24;r(x,820-h,86,h,i%2?'#5379a0':'#3a6285',D);r(x+5,827-h,19,h-10,'#ffffff2a');
   for(let j=0;j<h-56;j+=42)for(let k=0;k<2;k++)r(x+14+k*27,841-h+j,16,23,(j+i)%4?'#afdfee':'#ffd789')}
 }
 function window(x,y,w,h,n=false){
  r(x-10,y-10,w+20,h+29,S,null,0,5);r(x-6,y-6,w+12,h+12,W,I,3);g.save();g.beginPath();g.rect(x,y,w,h);g.clip();g.translate(x,y);g.scale(w/720,h/775);city(n);g.restore();
  for(let j of [1,2])r(x+w*j/3-4,y,9,h,D);r(x,y+h*.28,w,8,D);r(x-14,y+h,w+28,15,W,I,2);
  p('M'+x+' '+(y+h)+' l'+w*.55+' '+(-h)+' h'+w*.15+' l'+(-w*.55)+' '+h+'Z','#ffffff33')
 }
 function tree(x,y,z,plant=false){
 G(x,y,0,z,()=>{
  e(0,0,107,13,S);l(0,-300,0,-31,Q,24);
  for(let i=0;i<6;i++){let d=i%2?1:-1;G(0,-98-i*38,d*.97,1,()=>{p('M0 0 Q-77 -97 0 -159 Q61 -85 0 0Z',i%3===0?'#6fbe59':'#208c6a',D,3);l(0,-14,0,-112,'#a1c964',4)})}
  if(plant){p('M-67 -117H67L48 0H-45Z',O,I);r(-76,-115,152,23,H,I,3,5);l(-37,-77,-31,-32,'#ff9a6a',12)}
  else for(let i=0;i<5;i++)e(75*cos(i*2.3),-375+54*sin(i*2.3),96,92,i%2?'#2b9d70':'#6ec65e',D,2)
 })}
 function lamp(x,y,z=1){
 G(x,y,0,z,()=>{l(0,-450,0,-48,I,6);e(0,-22,38,34,H,I);p('M-63 0 Q-58 -59 0 -58 Q57 -61 63 0Z',Q,I);e(0,0,63,9,W,I);p('M-47 0 L-204 584 H204 L47 0Z',grad(0,584,'#ffe19750','#fffddd00'))})}
 function clock(x,y,z=1){
 G(x,y,0,z,()=>{e(5,7,68,68,S);e(0,0,65,65,W,I,5);for(let i=0;i<12;i++){let a=i*PI/6;l(49*sin(a),49*cos(a),56*sin(a),56*cos(a),D,3)}
 l(0,0,-36,12,D,7);l(0,0,9,-45,D,5);l(0,0,45*sin(t*.11+1),-45*cos(t*.11+1),O,2);e(0,0,6,6,O)})}
 function pics(x,y,z=1){
 G(x,y,0,z,()=>{r(-79,-100,161,207,Q,I);r(-70,-91,142,189,W);r(-59,-79,119,163,'#379fa9');
 e(12,-35,30,30,'#ffdd7a');p('M-59 50 L-15 -10 L16 34 L35 11 L60 62 V84 H-59Z','#224f67')})}
 function table(x,y,w,c=wood,h=221){
 e(x+w/2,y+h,w*.54,23,S);for(let xx of [x+19,x+w-48])r(xx,y,28,h,Q,I);
 r(x+7,y,w-14,53,Q,I,3,5);r(x,y-8,w,32,c,I,3,6);l(x+6,y-2,x+w-8,y-2,L,5)}
 function cup(x,y,z=1,c=O){
 G(x,y,0,z,()=>{e(26,-36,19,16,null,I,9);r(-28,-65,57,64,c,I,3,9);e(1,-63,28,6,W,I);l(-16,-54,-16,-14,L,4)})}
 function monitor(x,y,z=1){
 G(x,y,0,z,()=>{r(-12,-69,24,65,D,I);r(-56,-13,111,13,D,I);r(-114,-187,228,147,I,D,5,11);
 r(-103,-176,206,119,'#80cdd7');r(-91,-161,104,92,W);for(let j=0;j<4;j++)r(-79,-150+18*j,53+(j*13)%27,7,j===0?O:B);
 for(let j=0;j<4;j++)r(24+17*j,-79,12,-16-17*j,j%2?O:D);e(93,-47,3,3,mint)})}
 function shelves(x,y,w,rows,bottles=false){
 r(x,y,w,rows*124,Q,I,4);
 for(let i=0;i<rows;i++){let yy=y+124*(i+1)-15;
  for(let j=0;j<Math.floor((w-15)/41);j++){
   let col=[H,B,O,W,mint][(i+j*3)%5],xx=x+14+j*41;
   if(bottles){r(xx+7,yy-93,16,26,W,I);r(xx,yy-77,31,76,col,I,2,8);r(xx+1,yy-56,28,28,W)}
   else{let h=75+(26*j+17*i)%28;r(xx,yy-h,36,h,col,I,2,2);l(xx+5,yy-17,xx+30,yy-17,W,3)}
  }r(x-6,yy,w+12,15,wood,I,2)
 }}
 function seat(x,y,z=1,c=O){
 G(x,y,0,z,()=>{for(let d of [-1,1])l(d*72,0,d*58,-139,I,14);r(-84,-292,168,170,c,I,4,30);r(-92,-143,184,39,c,I,4,12);l(-56,-267,48,-267,L,7)})}
 function net(y,base){
  r(0,y,720,144,'#1f203447');for(let j=0;j<720;j+=20)l(j,y,j,y+144,D,1.4);
  for(let j=0;j<=144;j+=16)l(0,y+j,720,y+j,D,1.4);
  r(0,y-6,720,13,W,I,1.5);
  for(let x of [21,699]){r(x-8,y-14,17,base-y+14,B,I);r(x-20,base-3,40,11,D,I)}
 }
 function floor(y){
 r(0,y,720,1280-y,grad(y,480,'#108375','#55c795'));
 for(let u of [y+18,y+137,1160])l(0,u,720,u,W,8);
 for(let x of [120,360,600])l(x,y,360+(x-360)*2.67,1280,W,7)
 }
 function car(x,y,z,c){
 G(x,y,0,z,()=>{e(0,0,235,20,S);r(-148,-181,289,123,c,I,4,56);r(-128,-168,256,90,D,I,3,38);l(0,-162,0,-75,I,9);
 r(-217,-106,432,88,c,I,4,19);r(-183,-94,342,12,'#ffffff43');r(178,-82,35,21,H,I);for(let d of [-1,1]){e(d*139,-30,43,43,I);e(d*139,-30,23,23,'#a6bdc9',D)}})}
 switch(id){
 case 'room':
 wall('#f2a680','#ffd6a1','#be674d');window(326,164,355,420);
 for(let j=0;j<4;j++){let x=305+j*24;r(x,140,34,529,j%2?'#3b618b':'#5079a6',D,2,8)}
 l(294,143,714,143,Q,10);clock(147,263,1.06);
 r(-30,492,620,406,'#884843',I,5,27);r(-10,519,576,266,'#ca7651',Q,4,24);
 table(531,761,237);lamp(635,622,.6);cup(650,751,.83);
 e(261,1048,370,54,S);r(-79,836,625,201,wood,I,5,18);
 r(-79,769,634,151,W,I,4,32);r(-2,674,316,116,'#fff9df',I,4,49);
 r(153,771,420,238,'#367eaa',I,4,25);
 for(let x=182;x<552;x+=62)l(x,808,x,992,'#8cd5df',12);r(139,754,433,69,'#7dcbd1',I,4,17);
 p('M532 592H708L449 1162H79Z','#fff5aa26');break;
 case 'work':
 wall('#98d3dc','#e9efce','#76a3a6');window(40,165,424,315);shelves(508,238,195,4);clock(592,157,.65);seat(318,875,1.13,B);
 table(43,690,588);monitor(253,680,1.2);cup(459,680);tree(654,858,.65,true);break;
 case 'meet':
 wall('#31556a','#8cbeb4','#45647a');r(72,149,577,344,W,I,6,6);
 for(let j=0;j<5;j++)r(137+j*60,448,43,-30-j*43,[O,V,B,H,D][j],I);
 for(let a of [0,1,2])r(475,269+a*33,126-a*13,11,a===0?O:B);
 for(let i=0;i<4;i++)seat(76+i*190,857,.91,D);table(-14,699,751,wood,190);cup(615,690,.8);lamp(260,128,.72);lamp(470,128,.72);break;
 case 'court':case 'arena':{
 let arena=id==='arena';
 wall(arena?'#291346':'#315d83',arena?'#5c295d':'#203962',V);
 if(!arena)window(5,140,710,210);
 for(let i=0;i<10;i++){r(i*79,arena?159:357,7,485,arena?'#8f4485':'#395889');if(arena)for(let j=0;j<5;j++)e(i*79+14,480+j*47,15,16,[H,O,mint,B][(j+i)%4],I)}
 for(let x of [16,685])r(x,0,28,779,arena?'#eb4593':'#da533b',I);
 for(let j=-1;j<=5;j++){let x=160*j;l(x,126,x+80,39,O,10);l(x+80,39,x+160,126,O,10)}
 for(let y of [39,126])r(0,y-7,720,16,O,I,3);
 for(let x of [128,588])lamp(x,158,.7);
 if(arena){sign('CHUNG KẾT',360,303,400,104,'#9b2366');for(let x of [120,600])p('M'+x+' 159 l-216 675 h444Z','#fbec9242')}
 else{if(!clearCourt)sign('SÂN 03',567,425,187,65,D);table(432,678,267,H,100);cup(635,666,.64,B)}
 floor(774);if(!clearCourt)net(562,854);break}
 case 'lockers':
 wall('#77969a','#9cbbc0','#496674');
 for(let i=0;i<6;i++){let x=i*120;r(x,192,117,599,i%2?'#2b6583':'#4b8696',D,4,4);
 for(let k=0;k<4;k++)r(x+22,223+k*14,72,7,D);text('0'+(i+1),x+57,338,32);r(x+81,459,16,48,H,I,3,5);r(x+21,728,73,13,D)}
 table(51,838,604,H,145);break;
 case 'counter':
 wall('#fdc475','#f5ab71','#934341');r(17,313,686,501,'#583540',I,4,9);
 shelves(374,332,302,3,true);clock(135,436,.91);sign('THU NGÂN',360,212,562,114,'#b83334');
 r(-8,713,736,289,wood,I,4);for(let j=0;j<16;j++)r(44*j,720,15,279,'#a24f3e');
 r(-8,703,736,41,H,I,4);monitor(516,698,.93);e(207,681,30,21,H,I);r(170,693,75,9,I);break;
 case 'shop':
 wall('#2c3459','#536980','#ca8054');sign('VỢT & CƯỚC',360,219,535,98,'#e05732');
 r(22,312,675,408,D,I,5,15);for(let y=333;y<712;y+=31)l(24,y,692,y,'#7896ae',2);
 for(let k=0;k<5;k++){let x=106+k*128;R.racket(x,643,-.04,1.06);e(x-9,419,57,73,null,[O,H,W,mint,'#b38cec'][k],6);r(x+1,530,40,57,W,I,2,5)}
 table(-23,878,400);shelves(513,723,234,2,true);break;
 case 'stand':
 wall('#244373','#60abcb','#8f704d');sign('KHÁN ĐÀI A',360,212,490,83,D);
 for(let j=0;j<4;j++){r(-6,473+167*j,732,196,'#65768d',D,3);
 for(let i=0;i<6;i++)seat(47+128*i,546+167*j,.69,[O,H,B,B,O,H][(i+j)%6])}
 for(let x=15;x<720;x+=123)r(x,724,8,326,D);
 for(let y of [724,880])r(0,y,720,12,W,I);break;
 case 'street':
 city();r(0,775,720,510,'#64657c');r(0,769,720,99,'#b5abb0');r(0,862,720,16,W,I);
 for(let i=-1;i<6;i++)r(i*180+20,1090,93,13,'#ffe3a6');
 tree(559,801,.91);tree(73,817,1.17);
 car(360,938,1.23,O);r(617,388,15,482,D);r(568,263,107,227,I,I,3,28);for(let i=0;i<3;i++)e(622,311+i*65,25,25,['#fe5655','#5e4533','#314a3b'][i]);break;
 case 'gate':
 city();r(0,811,720,480,grad(811,475,'#cb8c73','#ffce8b'));
 r(60,286,604,572,'#eca95c',D,4);r(31,277,667,50,O,I);
 r(173,471,378,378,D,I);window(205,502,311,339);r(347,500,22,356,D);
 for(let y=0;y<4;y++)r(151-y*51,828+y*27,413+y*102,31,'#e9c7a1',D);
 sign('NHÀ THI ĐẤU',360,390,534,94,'#ac3432');
 tree(62,900,1.05);tree(663,913,.93);break;
 case 'lift':
 wall('#385366','#8eacb7','#517487',929);r(63,148,581,792,D,I,5);
 for(let x of [91,356]){r(x,196,263,724,grad(220,660,'#e5d9cb','#8b94a4'),I,3);
 p('M'+x+' 636 l263 -344 v133 l-263 338Z','#fff6db41');l(x+19,214,x+19,892,W,3)}
 sign('▲  08',355,136,187,79,I,H);r(662,494,43,120,D,I,3,6);for(let y of [529,577])e(683,y,14,14,y>560?O:W,I);
 r(0,934,720,17,I);break;
 case 'cafe':
 wall('#a44d47','#ffbb72','#9b5d40');window(337,172,338,373,true);shelves(26,241,255,3,true);
 lamp(191,202);lamp(486,222,.88);sign('CÀ PHÊ',159,303,199,74,V);
 r(-5,636,730,104,wood,I);seat(86,934,.89,V);seat(612,941,.89,V);table(105,754,517,wood,212);
 cup(181,744,.94,W);cup(499,744,1.06,mint);tree(655,890,.67,true);break;
 case 'clinic':
 wall('#88dce2','#e1f4e0','#85a9b7');r(0,522,720,246,'#81c6ba');r(0,516,720,17,W,D);
 r(23,203,366,334,W,D,4,11);r(126,333,161,69,O);r(173,288,67,159,O);shelves(440,178,263,4,true);
 table(0,781,502,W,163);r(-8,727,499,55,'#81cbd1',D,4,17);r(481,587,12,360,D);r(467,556,40,76,mint,D,3,6);seat(623,934,.82,B);break;
 case 'bus':
 wall('#b2dde5','#729b9e','#455864');for(let k=0;k<3;k++)window(k*262-17,195,224,382);
 l(0,155,720,155,Q,11);for(let k=0;k<5;k++)G(48+151*k,160,.09*sin(t*4),1,()=>{l(0,0,0,88,D,9);p('M0 89 L-26 138 H26Z',null,H,12)});
 for(let k=0;k<4;k++)seat(67+k*201,938,1.18,B);for(let x of [23,680])r(x,117,11,903,H,I);break;
 case 'park':
 city();r(0,695,720,589,grad(695,600,'#529441','#bfdc71'));p('M346 711 L405 711 L697 1280 H-108Z','#e7bd7b');
 for(let i=0;i<9;i++)e(i*96,733,83,48,'#407f4c');
 tree(66,822,1.38);tree(608,798,.98);tree(477,749,.76);
 for(let j=0;j<3;j++)r(97,622+54*j,320,49,wood,Q,4,7);table(83,794,350,wood,113);
 for(let j=0;j<12;j++)e(536+(j*37)%176,884+j*22,11,7,j%3?W:O);break;
 case 'kitchen':
 wall('#ffdf98','#faac61','#c97845');window(274,185,397,301);
 for(let j=0;j<7;j++)for(let k=0;k<3;k++)r(j*112,515+k*69,109,67,j%2?'#a2d3c2':'#bbe4d5',W,2);
 r(181,718,603,224,V,I);for(let j=0;j<3;j++){r(226+177*j,736,166,187,mint,I);r(282+177*j,756,53,12,W,I)}
 r(173,696,603,37,W,I);r(19,234,243,719,'#d9473f',I,5,24);l(22,459,250,459,I,6);l(203,361,203,424,W,10);
 r(51,514,96,115,W,I);e(95,514,10,10,H,I);cup(341,683,1.22);r(463,589,149,108,B,I,4,22);r(453,572,168,20,D,I);r(515,553,39,18,D,I);break;
 case 'gym':
 wall('#273559','#344160','#647492');r(37,166,644,471,'#6795ac',I,5);
 for(let i=0;i<3;i++)p('M'+(53+127*i)+' 627 l172 -452 h67 l-172 452Z','#d6f0ff54');
 for(let x of [115,588])r(x,310,23,590,D,I,4);l(21,509,696,509,'#d2d8d8',17);
 for(let x of [64,114,596,646])r(x-15,385,37,250,x%3?O:H,I,4,11);
 table(199,772,305,D,139);sign('GYM',355,203,213,91,O);for(let i=0;i<3;i++){l(98+235*i,981,181+235*i,981,D,16);for(let j of [88,170])r(j+i*235,936,34,86,I,D,2,6)}break;
 case 'rooftop':
 city(true);r(0,803,720,480,grad(803,477,'#755682','#ce8272'));for(let x=6;x<730;x+=67)r(x,571,9,249,D);r(0,548,720,26,I);
 p('M-20 98 Q299 399 746 121',null,I,5);for(let i=0;i<11;i++){let u=i/10;let y=98*(1-u)**2+798*u*(1-u)+121*u*u;
 l(698*u,y,698*u,y+31,I,4);e(698*u,y+44,14,20,H,I);e(698*u,y+44,33,36,'#ffa65333')}
 for(let x of [58,610])tree(x,925,.72,true);table(154,794,376,wood,140);break;
 case 'garage':
 wall('#616279','#4b5772','#32384a');for(let y of [61,169,264])r(0,y,720,45,D,I);for(let x of [40,500])r(x,132,174,14,W,I);
 car(201,891,1.29,B);car(613,892,1.14,O);
 for(let x of [19,476]){r(x,184,115,747,'#70748b',D,5);for(let j=0;j<5;j++)p('M'+x+' '+(601+j*62)+' l115 -49 v32 l-115 49Z',H)}
 sign('P  B2',310,399,247,133,B);for(let x of [214,494])l(x,983,x*2-360,1280,H,9);break;
 default: throw Error('Chưa có cảnh '+id)
 }
}


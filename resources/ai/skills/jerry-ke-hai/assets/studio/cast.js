// Character model sheets. A rig draws the clothes under the arms and hair behind the eyebrows.
import {players,uniforms,costume} from './costume.js';
export {players};
export const cast = {
 jerry:['Jerry'],ban:['Tuấn'],nu:['Linh'],
 sep:['Chị Trâm','#dc3c60','#a82249','#301f33','#ffe0cb','#fff4cd',62],
 giamdoc:['Chú Hải','#183b57','#102642','#37303a','#f1bf92','#f8ba58',76],
 hlv:['Thầy Sơn','#bd3b32','#922637','#312332','#ce8c68','#fff8db',72],
 le:['Lệ','#718be2','#53559e','#5b3545','#ffe3c8','#ffbace',55],
 bao:['Bảo','#f8b935','#e97c2f','#442d21','#d99570','#203352',67],
 mai:['Mai','#14885d','#086052','#201a2c','#f5c7ad','#fff5ce',57],
 khoa:['Khoa','#f7f2dc','#c8d1d9','#2e2131','#ffd6b0','#2987a6',53],
 binh:['Bình','#6754a6','#433989','#452637','#ebb387','#66eae2',79],
 thao:['Thảo','#fa7451','#c34337','#8b3d29','#fed1aa','#fff5e2',57],
 loc:['Bác Lộc','#4e897c','#355a56','#dad5c8','#d69b77','#ffe297',65],
 ...uniforms
};
export function palette(k){
 const [,shirt,shade,hair,skin,sole,w]=cast[k];
 return {shirt,shade,hair,skin,sole,w,sh:'#ad553e36',short:'#25324c'};
}
export function features(k,part,Q,t,o){
 if(Object.hasOwn(players,k))return costume(k,part,Q,t,o);
 const {path:p,el:e,line:l,group:G,rr:r}=Q;
 const {hair:h,sole:a,shirt,shade}=palette(k),b='#291e2b',m='#fffbeb',shine='#ffffff2d';
 const fringe=(d)=>p(d,h,b,3);
 const bun=(x,y,z)=>G(x,y,Math.sin(t*6)*.035+(o.tail||0)*.3,z,()=>{
 e(0,0,38,37,h,b,3);p('M-25 -6 Q-11 -39 19 -19 Q-13 -25 -25 -6Z',shine);
 });
 if(part==='hair'){
 switch(k){
 case 'sep':
 bun(56,-117,1.19);r(12,-121,76,11,5,'#ffc860',b,2);
 fringe('M-112 9 C-152 -87 -35 -170 49 -116 Q130 -91 112 6 L94 -9 Q84 -46 54 -81 Q10 -34 -68 -51 L-41 -64 Q-103 -41 -112 9Z');
 p('M-94 -47 Q-54 -120 23 -106 Q-53 -93 -94 -47',shine);for(let d of [-1,1])e(d*105,42,7,10,'#ffd65b',b,2);break;
 case 'giamdoc':
 fringe('M-110 14 Q-135 -41 -102 -86 Q-61 -128 -11 -116 Q46 -152 99 -99 L90 -101 Q135 -66 110 14 L88 -48 L51 -74 Q8 -47 -63 -55 L-46 -74 Q-94 -58 -110 14Z');
 for(let d of [-1,1])G(0,0,0,1,()=>{Q.g.scale(d,1);p('M87 -49 L111 -66 L104 -51 L117 -57 L107 -2Z','#aeacb9')});
 p('M-79 -84 Q-41 -110 15 -96 L57 -116 Q-1 -77 -79 -84',shine);break;
 case 'hlv':
 fringe('M-110 -12 L-124 -70 L-96 -63 L-87 -93 L-66 -92 L-58 -114 L-33 -106 L-13 -123 L7 -111 L38 -121 L47 -106 L72 -109 L78 -87 L103 -85 L102 -61 L119 -60 L111 -10 L87 -58 Q0 -83 -88 -58Z');
 p('M-115 -38 Q-1 -69 114 -39 L114 -63 Q-2 -95 -115 -62Z',m,b,3);
 l(-104,-55,5,-68,shirt,4);break;
 case 'le':
 fringe('M-103 49 L-124 69 Q-165 -74 -70 -111 Q5 -160 77 -100 Q143 -60 126 65 L105 55 L90 -52 L57 -64 L72 -41 L-57 -47 L-53 -66 Q-105 -42 -103 49Z');
 for(let j of [0,10])l(-95,-39+j,-74,-53+j,a,5);break;
 case 'bao':
 fringe('M-114 8 Q-135 -120 -3 -123 Q135 -112 114 10 L88 -48 Q0 -83 -96 -50Z');
 p('M-115 -44 Q-119 -139 0 -138 Q102 -138 117 -50 Q16 -70 -115 -44Z','#e5493a',b,3);
 p('M-112 -43 L-153 -42 Q-84 -74 75 -63 Q-12 -34 -112 -43Z',a,b,3);
 e(19,-103,15,15,m,b,2);break;
 case 'mai':
 for(let d of [-1,1]){bun(d*99,-83,.8);l(d*81,-66,d*99,-96,'#f65a52',7)}
 fringe('M-112 -4 C-125 -134 -39 -142 6 -114 Q95 -133 119 -31 L111 9 Q72 -42 5 -74 Q-51 -36 -80 -53Z');break;
 case 'khoa':
 fringe('M-112 7 Q-151 -109 -30 -106 L-41 -128 L22 -111 L63 -144 L61 -103 Q112 -86 111 3 Q85 -60 49 -66 L11 -36 L9 -60 L-32 -38 L-49 -63Z');break;
 case 'binh':
 for(let i=0;i<9;i++){let a=i*Math.PI/8; e(-101*Math.cos(a),-29-77*Math.sin(a),28,31,h,b,3)}
 p('M-114 -17 Q-98 -126 0 -114 Q104 -121 113 -22 Q62 -72 0 -49 Q-54 -73 -114 -17Z',h);break;
 case 'thao':
 fringe('M-111 28 Q-146 -121 -20 -117 Q41 -144 90 -95 Q142 -60 115 26 Q86 -25 82 -70 L64 -52 L69 -73 Q17 -31 -72 -51 L-55 -70 Q-98 -52 -111 28Z');
 p('M-116 -62 Q-7 -94 114 -57 L115 -73 Q7 -122 -111 -81Z',a,b,3);
 p('M56 -70 Q104 -141 123 -116 Q133 -92 56 -70Z',a,b,3);break;
 case 'loc':
 fringe('M-113 -7 Q-134 -32 -103 -73 L-110 -93 L-84 -84 Q-50 -145 4 -119 Q-29 -103 -34 -76 L-73 -67Z');
 fringe('M106 7 Q128 -38 99 -75 L82 -86 Q100 -46 77 -52Z');
 for(let j of [-65,-54])p('M-39 '+j+' q35 -10 72 -1',null,'#a36352',2);break;
 }
 }else if(part==='details'){
 if(['loc','khoa','sep'].includes(k)){
 for(let d of [-1,1]){if(k==='sep')p('M'+(d*34-29)+' -13 h60 q0 41 -30 40 q-30 0 -30 -40Z','#fcfff52a',b,3.2);else e(d*35,3,k==='loc'?25:31,k==='loc'?22:29,'#f0fbff24',b,3.5)}
 l(-7,1,7,1,b,3)
 }
 if(k==='giamdoc'||k==='loc')for(let d of [-1,1])G(0,24,0,1,()=>{Q.g.scale(d,1);p('M0 5 Q9 -6 21 1 Q32 7 38 0 Q31 17 6 10Z',h,b,2)});
 if(k==='hlv')for(let d of [-1,1])for(let j=0;j<5;j++)l(d*(31+j*9),86-j*6,d*(34+j*9),82-j*6,'#754440',2);
 if(k==='thao')for(let d of [-1,1])for(let j=0;j<4;j++)e(d*(45+j*7),30+j%2*6,2,2,'#9a4930')
 }else{
 const v=part==='shirt';
 if(!v)return;
 if(k==='sep'||k==='giamdoc'){
 p('M-47 10 L-30 58 L0 35 L30 58 L47 10 L0 29Z',m,b,2);
 p('M0 35 l10 13 -6 10 10 54 -14 15 -13 -15 9 -54 -6 -10Z',k==='sep'?'#fdb747':'#ed5252',b,2)
 }else if(k==='hlv'){
 p('M-36 8 L0 86 L36 8',null,b,4);r(-8,83,26,14,4,'#dde7ea',b,2);e(-6,93,10,10,'#9bbccb',b,2);
 }else if(k==='khoa'||k==='le'){
 p('M-33 19 L0 86 L34 18',null,'#2a4865',5);r(-17,77,34,41,3,m,b,2);e(0,89,7,7,shirt);l(-10,105,10,105,b,2)
 }else if(k==='bao'||k==='mai'){
 p('M-72 63 L77 111 L75 129 L-69 82Z',a);p('M-75 92 L77 140 L72 146 L-78 100Z',shade)
 }else if(k==='loc'){l(0,28,0,175,a,3);r(14,59,35,33,5,shade,b,1.8);l(18,64,44,64,m,3)}
 else{for(let j=0;j<3;j++)l(-60,79+j*18,60,79+j*18,j===1?m:a,7)}
 }
}

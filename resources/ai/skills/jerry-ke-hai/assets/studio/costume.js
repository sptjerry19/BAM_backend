import {players} from './players.js';
export {players};
const ink='#291e2b',W='#fff5db',shine='#fff5ec37',gold='#f9bd47';
const tones=['#ffe2c7','#f7c198','#e3a37e','#bf7859','#e3ac86'];
const hairs=['#2e2031','#573332','#291e2e','#432b26','#daccca'];
const shade=c=>'#'+c.slice(1).match(/../g).map(n=>Math.round(parseInt(n,16)*.71).toString(16).padStart(2,'0')).join('');
export const uniforms=Object.fromEntries(Object.entries(players).map(([id,v])=>[id,[v.name,v.color,shade(v.color),hairs[v.skin],tones[v.skin],v.mark,v.w]]));
export function costume(id,part,Q,t,o){
 const v=players[id],{g,path:p,el:e,rr:r,line:l,group:G}=Q;
 const [,c,d,h,,a,w]=uniforms[id],b=ink,detail=v.detail;
 const both=f=>[-1,1].forEach(f),hair=z=>p(z,h,b,3);
 function star(x,y,k,col=a){G(x,y,0,k,()=>p('M0 -22L6 -7L23 -6L11 6L14 23L0 14L-15 21L-12 5L-23 -6L-7 -8Z',col,b,2))}
 function bud(x,y,k,col=a){G(x,y,.11*(o.tail||0),k,()=>{for(let i=0;i<5;i++)e(14*Math.sin(i*1.257),14*Math.cos(i*1.257),10,11,col,b,2);e(0,0,8,8,gold,b,2)})}
 const band=(color=a)=>p('M-115 -47Q-6 -72 115 -47L111 -68Q11 -98 -112 -71Z',color,b,3);
 const brim=()=>p('M-118 -49Q-10 -84 112 -52L51 -39Q-2 -63 -118 -49Z',a,b,3);
 if(part==='hair'){
  if(v.hair==='bun')G(52,-109,.12*(o.tail||0),1,()=>{e(0,0,50,46,h,b,3);p('M-31 -6Q-19 -44 17 -27Q-13 -27 -31 -6Z',shine);l(-42,0,16,21,a,8)});
  if(v.hair==='twin')both(s=>{e(s*105,-55,34,45,h,b,3);r(s*93-8,-96,17,34,a, b,2)});
  if(v.hair==='braid')both(s=>G(s*102,-27,.1*s+(o.tail||0)*.37,1,()=>{for(let j=0;j<4;j++)e(10*s+(j%2)*7,33*j,17-j,25,h,b,3);l(7*s,105,24*s,108,a,6)}));
  if(v.hair==='bald'){
   both(s=>G(0,0,0,1,()=>{g.scale(s,1);hair('M110 12Q139 -56 73 -98L75 -72L57 -77Q99 -24 110 12Z')}));
   for(let y of [-70,-60])p('M-34 '+y+'q28 -7 68 0',null,'#ae6d56',1.9)
  }else if(v.hair==='curl'||v.hair==='puff'){
   for(let i=0;i<=10;i++){let a=i*Math.PI/10;e(102*Math.cos(a),-30-85*Math.sin(a),v.hair==='curl'?27:31,29,h,b,3)}
   p('M-113 -15Q-113 -146 4 -128Q120 -132 116 -14L93 -49Q0 -72 -92 -49Z',h)
  }else{
   const style={
    slick:'M-111 5Q-161 -128 -34 -118Q16 -164 111 -104L93 -98Q133 -69 111 9L69 -69Q-70 -37 -75 -63Z',
    bob:'M-102 46L-129 61Q-160 -131 -14 -129Q141 -151 133 59L105 47L88 -41L73 -69L69 -44L-61 -49L-64 -66L-88 -42Z',
    peak:'M-109 9L-138 -91L-94 -81L-97 -137L-40 -105L-21 -165L32 -114L73 -142L70 -101L123 -110L110 10L73 -70L35 -46L11 -74L-68 -60Z',
    shark:'M-108 11L-121 -64L-76 -67L-110 -110L-62 -100L-96 -168L4 -140L67 -157L58 -114L112 -89L110 12L78 -56L18 -46L38 -69L-85 -54Z',
    wave:'M-112 13Q-144 -41 -99 -91Q-89 -141 -13 -112C35 -159 129 -120 118 -35L112 1L74 -57Q25 -31 -11 -81Q-84 -42 -81 -61Z',
    crop:'M-110 4L-116 -66Q-94 -113 -46 -117H39Q95 -121 112 -72L110 5L85 -63Q0 -84 -83 -63Z',
    fringe:'M-112 40Q-160 -139 -6 -119Q149 -140 117 43L89 -56L59 -48L53 -79L36 -46L-50 -48L-54 -74L-85 -58Z',
    side:'M-111 16Q-146 -60 -73 -100Q35 -141 110 -81L112 7L76 -59L46 -89Q15 -36 -71 -51L-52 -68Z',
    sprout:'M-114 5Q-120 -126 0 -116Q-9 -156 -49 -156Q-3 -174 7 -129Q14 -161 56 -137Q23 -142 14 -110Q134 -91 113 4Q86 -59 44 -61L8 -38L6 -66L-74 -49Z',
    mess:'M-106 9L-134 -45L-112 -44L-142 -77L-82 -94L-98 -133L-34 -104L8 -146L21 -125L92 -137L68 -99L124 -80L98 -62L122 -25L105 9L84 -54L47 -41L45 -64L-23 -38L-22 -61L-81 -54Z',
    quiff:'M-113 8Q-144 -91 -67 -98C-154 -148 58 -180 76 -116Q141 -85 110 4L76 -67Q-6 -32 -61 -69Z'
   };
   hair(style[v.hair]||'M-112 10Q-142 -111 -11 -127Q122 -130 112 13Q92 -61 20 -79Q-24 -38 -81 -49Z');
   p('M-85 -75Q-57 -112 -10 -99Q-56 -94 -85 -75',shine);
   if(v.hair==='part')p('M-13 -121Q33 -87 35 -67L23 -76Z',shine);
   if(v.hair==='side')both(s=>l(99*s,-46,101*s,-22,'#b5abb1',9))
  }
  switch(detail){
   case 'band':band();l(-75,-65,54,-69,c,3);break;
   case 'laurels':both(s=>{for(let i=0;i<6;i++)e(s*(102-i*14),-54-i*13,8,19,gold,b,2,s*(i%2?.25:1.2))});break;
   case 'cans':case 'headset':case 'earmuff':p('M-116 -7Q-128 -166 13 -143Q124 -140 116 -8',null,b,14);both(s=>{r(s*116-15,-42,31,61,13,a,b,3);l(s*120,-29,s*120,1,d,5)});break;
   case 'visor':band(c);brim();break;
   case 'pin':case 'clip':for(let i=0;i<2;i++)l(-105,-55-14*i,-69,-70-14*i,a,8);if(detail==='clip')bud(80,-69,.76);break;
   case 'scarf':case 'kerchief':p('M-117 -52Q-96 -146 12 -133Q98 -118 114 -49Q4 -78 -117 -52Z',a,b,3);both(s=>e(89+s*14,-89,.2*75,36,a,b,3,s*.74));break;
   case 'bow':both(s=>e(55+s*29,-113,36,21,a,b,3,-s*.48));e(54,-111,15,16,a,b,3);break;
   case 'beret':e(-12,-101,119,53,a,b,3,-.23);r(6,-157,19,24,7,d,b,3);band(d);break;
   case 'driver':case 'sailor':case 'pillbox':case 'cap':
    if(detail==='cap')p('M-114 -54Q-123 -146 -5 -147Q110 -152 116 -54Z',a,b,3);
    else p('M-99 -62L-122 -117Q-18 -172 122 -118L105 -59Z',detail==='sailor'?W:c,b,3);
    band(d);if(detail!=='pillbox')brim();star(11,-103,.73,gold);break;
   case 'chef':r(-82,-159,164,95,12,W,b,3);for(let i=-1;i<=1;i++)e(i*62,-153+Math.abs(i)*11,52,47,W,b,3);r(-77,-153,154,66,6,W);l(-73,-88,70,-88,d,4);break;
   case 'cone':p('M-167 -62L-5 -177L168 -63Q6 -25 -167 -62Z','#f4cd7d',b,3);for(let i=-2;i<=2;i++)l(-5,-173,i*64,-61,'#ac7053',2);break;
   case 'helmet':p('M-126 -4Q-139 -156 -4 -156Q133 -154 125 -4L98 -19L79 -65Q4 -88 -81 -65L-98 -26Z',c,b,4);band(a);l(-21,-143,-33,-85,W,14);break;
   case 'flower':bud(-94,-71,1.27);break;
   case 'starpin':star(-88,-65,1.2);break;
   case 'safari':r(-89,-137,178,78,41,a,b,3);e(2,-69,147,21,a,b,3);l(-74,-94,81,-94,d,10);break;
   case 'goggles':band(d);both(s=>{r(s*41-36,-115,72,46,15,'#6dcee0',b,4);l(s*41-16,-76,s*41+9,-105,W,5)});break;
   case 'tophat':r(-77,-186,154,122,10,d,b,4);r(-77,-114,154,28,1,a,b,2);e(0,-75,116,13,d,b,4);break;
   case 'space':e(0,-4,134,136,null,c,19);e(0,-4,145,147,null,b,3);both(s=>r(s*134-17,-48,34,77,14,a,b,4));break;
   case 'crown':p('M-80 -65L-110 -152L-45 -113L0 -183L47 -113L106 -150L82 -64Z',gold,b,4);r(-87,-86,174,24,8,a,b,2);e(0,-113,12,18,c,b,3);break;
  }
 }else if(part==='details'){
  if(['round','square','gold','cat','half','slim','monocle'].includes(detail)){
   let col=detail==='gold'?gold:ink;
   for(let s of [-1,1]){if(s<0&&detail==='monocle')continue;
    if(detail==='square'||detail==='slim')r(s*36-30,-16,60,39,9,'#ffffff26',col,detail==='square'?5:2);
    else if(detail==='cat'||detail==='half')G(0,0,0,1,()=>{g.scale(s,1);p('M6 -7Q35 -15 72 -17Q68 27 37 24Q5 25 6 -7Z','#ffede321',col,4)});
    else e(s*35,3,27,26,'#ffffff21',col,4);
   }
   if(detail!=='monocle')l(-7,0,7,0,col,4);else p('M62 8Q116 105 37 98',null,gold,3);
  }
  if(detail==='headset'){p('M112 14Q101 51 52 49',null,b,5);e(54,49,12,8,b)}
  if(detail==='patch')G(62,34,-.22,1,()=>{r(-20,-8,39,17,7,'#ffdf8e',b,2);l(-5,-6,-5,6,d,2);l(5,-6,5,6,d,2)});
  if(detail==='beard')p('M-97 39Q-60 77 0 76Q68 74 97 36Q80 107 1 119Q-77 111 -97 39Z',h,b,3);
  if(detail==='goatee')p('M-20 82L23 82L2 134Z',h,b,3);
  if(detail==='curled'||detail==='moustache')both(s=>G(0,24,0,1,()=>{g.scale(s,1);p('M0 4C15 -9 29 14 45 -6Q40 18 0 10Z',h,b,2)}));
  if(['pearl','stud','gold'].includes(detail))both(s=>e(105*s,32,6,detail==='stud'?6:11,detail==='pearl'?W:a,b,2))
 }else if(part==='shirt'){
  const edge=(col,width=4)=>p('M-40 11L0 51L40 11',null,col,width);
  switch(v.shirt){
   case 'stripe':for(let x=-50;x<55;x+=20)l(x,26,x,169,W,8);r(10,55,38,31,3,a,b,2);break;
   case 'badge':case 'camera':case 'medal':p('M-32 18L0 91L33 18',null,d,7);
    if(v.shirt==='badge'){r(-21,79,42,50,4,W,b,2);e(0,95,9,8,c);l(-12,115,12,115,d,4)}
    if(v.shirt==='camera'){r(-44,78,88,53,8,b,W,2);e(0,105,20,20,'#45778d',a,3);e(-5,100,6,6,W)}
    if(v.shirt==='medal'){e(0,96,24,24,gold,b,3);star(0,96,.66,W)}break;
   case 'jacket':case 'lab':case 'royal':case 'cardigan':p('M-35 11L0 104L35 11Z',v.shirt==='lab'?a:W,b,2);both(s=>G(0,0,0,1,()=>{g.scale(s,1);p('M34 11L56 48L38 48L52 57L0 113Z',v.shirt==='royal'?a:d,b,2)}));for(let i=0;i<3;i++)e(0,113+i*18,3,3,a);break;
   case 'bolt':p('M-1 50H32L9 83L31 84L-15 147L-7 101L-35 98Z',a,b,2);break;
   case 'medic':r(-9,65,18,61,2,a);r(-30,86,60,18,2,a);both(s=>l(s*36,18,s*50,125,d,3));break;
   case 'suit':r(-45,55,90,74,11,d,b,2);r(-31,65,62,26,4,W);for(let i=-1;i<=1;i++)e(i*22,111,6,6,[a,gold,W][i+1]);break;
   case 'apron':case 'bib':both(s=>l(s*27,20,s*35,72,a,11));p('M-42 62H42L56 172H-56Z',a,b,2);r(-27,106,54,36,5,c,b,2);break;
   case 'vest':case 'zip':case 'pocket':l(0,26,0,174,a,5);r(10,61,35,29,4,d,b,1);l(12,65,43,65,a,4);if(v.shirt==='vest')for(let y of [115,139])l(-w,y,w,y,a,11);break;
   case 'star':star(0,94,1.65);l(-w,149,w,149,a,6);break;
   case 'blouse':case 'polo':edge(a,8);for(let i=0;i<3;i++)e(0,62+i*17,3,3,a);if(v.shirt==='polo')both(s=>l(s*21,115,s*70,91,a,8));break;
   case 'tie':case 'bowtie':case 'sailor':edge(d,10);both(s=>G(0,0,0,1,()=>{g.scale(s,1);p('M0 36L34 11L43 21L26 59Z',W,b,2)}));if(v.shirt==='tie')p('M-11 38H11L6 57L14 122L0 138L-14 122L-6 57Z',a,b,2);else p('M-30 28L0 41L30 28V63L0 49L-30 63Z',a,b,3);break;
   case 'strap':l(-43,9,66,155,b,17);l(-43,9,66,155,a,9);r(7,95,56,39,8,d,b,3);break;
   case 'clock':edge(gold);e(0,90,32,32,W,a,5);l(0,90,-17,80,b,4);l(0,90,12,71,b,4);break;
  }
 }
}


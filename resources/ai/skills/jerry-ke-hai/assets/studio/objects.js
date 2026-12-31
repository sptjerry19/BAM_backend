// Vật thể theo điểm tì, đơn vị gốc 200. Tất cả trạng thái lấy từ thời gian tuyệt đối.
export function objectAt(q,id,x,y,z=1){
 const {g,t,d,R,top,sky,floor,D,A,Y,K,W,S,H,F,O,B,M,sin,cos,PI,r,e,l,p,G,grad}=q;
 const ink='#182745',gold='#faae35',wood='#9a5343',blue='#86dada',red='#dc4650';
 const metal=grad(-175,170,'#ecf9ff','#85a8bf','#56738f');
 const item=(k,u,v,s)=>objectAt(q,k,u,v,s);
 function word(s,x,y,size,c=W){g.font='900 '+size+'px BVP';g.fillStyle=c;g.textAlign='center';g.textBaseline='middle';g.fillText(s,x,y,181)}
 const both=fn=>[-1,1].forEach(a=>fn(a));
 const loop=(n,fn)=>{for(let i=0;i<n;i++)fn(i)};
 const base=(w=88)=>e(4,1,w,9,S,null);
 const beam=(x,y,u,v,c=W,w=7)=>{l(x,y,u,v,K,w+4);l(x,y,u,v,c,w)};
 function disk(x,y,z,c){e(x,y,z,z,c);e(x-z*.26,y-z*.36,z*.34,z*.17,H,null)}
 function tire(x,y,z){e(x,y,z,z,null,K,9);e(x,y,z-5,z-5,null,W,2);loop(6,i=>l(x,y,x+(z-5)*cos(i*PI/3),y+(z-5)*sin(i*PI/3),D,2));disk(x,y,6,W)}
 function tile(c=W,h=156){r(-98,-h,196,h,c,K,9);r(-91,7-h,182,h-14,null,H,4,2)}
 function frond(x,y,s,c){G(x,y,s,()=>{p('M0 0 Q-36 -43 0 -83Q36 -43 0 0Z',c);l(0,-5,0,-62,H,3)},x*.05)}
 function steam(y){for(let j=-1;j<=1;j++){let a=j*34,s=7*sin(2.7*t+j);p('M'+a+' '+y+' q'+(18+s)+' -20 0 -36 t0 -34',null,'#fffef09c',5)}}
 function flower(a,b,v,c){G(a,b,v,()=>{loop(6,i=>e(10*sin(i*PI/3),10*cos(i*PI/3),8,8,c,K,1.1));e(0,0,6,6,gold,K,1)})}
 function lamp(x,y,c){e(x,y,17,21,'#ffed8361',null);e(x,y,9,14,c,K,2)}
 function panel(w,h){r(-w/2,-h,w,h,ink);r(-w/2+7,7-h,w-14,h-14,grad(-h,h,'#5cc7c9','#1b5477'),null)}
 G(x,y,z,()=>{
 switch(id){
 case 'score':tile(ink,125);word('A       B',0,-101,20);both(a=>{r(a*44-37,-83,74,69,a<0?B:red);word(a<0?'19':'20',a*44,-47,45)});break;
 case 'chair':base();both(a=>beam(33*a,-131,55*a,0,D,9));loop(6,i=>beam(-34-i*3,-114+20*i,36+i*3,-114+20*i,Y,5));r(-49,-204,99,69,A,K,18);r(-62,-146,124,22,Y);both(a=>r(a*54-7,-181,15,41,W));break;
 case 'post':r(-32,-13,64,13,D);r(-9,-198,18,185,B);r(-18,-173,36,21,W);disk(0,-183,8,Y);break;
 case 'banner':p('M-118 -87L-67 -84V-25H-121L-98 -56Z M118 -87L67 -84V-25H121L98 -56Z',D);p('M-91 -111 Q0 -87 91 -111V-37 Q0 -13 -91 -37Z',A);word('JERRY',0,-63,34);loop(3,i=>disk(i*37-37,-122,i===1?13:9,Y));break;
 case 'table':base(106);both(a=>r(82*a-8,-78,16,78,wood));r(-96,-80,192,33,D);r(-109,-96,218,19,'#ebac61');l(-100,-91,102,-91,W,3);break;
 case 'bowl':base();loop(6,i=>disk(-57+i*23,-65-i%2*12,20,[O,W,Y,F][i%4]));p('M-92 -69H92Q62 28 0 -1 Q-67 16 -92 -69Z',W);l(-65,-45,65,-45,A,8);break;
 case 'list':tile(wood,193);r(-84,-181,168,164,W);r(-35,-203,70,33,metal);loop(5,i=>{let y=-146+26*i;r(-66,y,15,15,null,D,2);l(-34,y+8,58-i%2*28,y+8,D,5);if(i<3)p('M-64 '+(y+6)+'l6 7 14 -17',null,F,4)});break;
 case 'cup':both(a=>e(a*55,-139,35,31,null,gold,12));r(-12,-86,24,74,gold);p('M-65 -192H65Q62 -70 0 -66Q-59 -73 -65 -192Z',grad(-160,90,'#ffe572',gold));l(-45,-174,-37,-126,W,7);disk(0,-139,21,W);word('1',0,-137,29,wood);r(-48,-32,96,32,D);r(-27,-26,54,17,Y);break;
 case 'podium':base(124);[-1,0,1].forEach((a,i)=>{let h=[63,102,43][i];r(77*a-39,-h,78,h,[B,A,F][i]);r(77*a-40,-h-7,80,10,W);word([2,1,3][i],77*a,-h/2,29)});break;
 case 'flag':beam(-52,-200,-52,0,W,6);disk(-52,-201,8,Y);p('M-50 -191 q48 '+(-33+7*sin(t*3))+' 87 -8 t57 7 l-15 32 15 39 q-39 6 -71 -7 t-73 11Z',A);p('M-12 -166l18 13 18 -13 -7 22 6 12 -18 -5 -14 7 6 -15Z',Y,null);break;
 case 'gate':both(a=>{r(a*93-13,-183,26,183,D);r(a*93-13,-132,26,22,Y)});r(-111,-198,222,54,A);word(d.mode==='track'?'ĐÍCH':d.mode==='tunnel'?'SÂN 01':'LỐI VÀO',0,-170,24);break;
 case 'ticket':G(0,-64,1,()=>{r(-95,-51,190,102,W);r(-91,-47,182,27,A);l(49,-14,49,43,D,3);word('A • 08',-22,10,29,D);loop(4,i=>l(59+8*i,-8,59+8*i,35,D,i%2?2:4))},-.16);break;
 case 'scan':base(68);r(-48,-149,96,147,metal);r(-57,-183,114,82,D);r(-43,-167,86,46,K);l(-33,-145,30,-145,M,6);r(-33,-87,66,26,W);l(-14,-35,14,-35,F,9);break;
 case 'mic':base(61);r(-53,-12,106,12,D);beam(0,-9,0,-66,D,9);p('M-53 -126V-96Q0 -31 53 -96V-126',null,K,9);r(-34,-182,68,104,ink,K,32);loop(4,i=>l(-23,-159+i*14,21,-159+i*14,metal,5));disk(0,-90,6,O);break;
 case 'screen':panel(213,134);p('M-87 -19L-48 -103H48L87 -19Z',F,W,2);l(0,-20,0,-101,W,2);l(-70,-56,70,-56,W,4);l(-81,-39,81,-39,W,1);disk(43,-38,8,Y);r(-95,-120,40,16,red,null);word('LIVE',-75,-111,10);break;
 case 'desk':item('table',0,0,1);r(-6,-122,12,24,D);r(-39,-102,78,7,D);G(-9,-117,.72,()=>{panel(198,120);loop(5,i=>r(-77,-100+i*19,48+i%3*35,8,i===0?Y:W,null))});r(76,-158,19,57,D);break;
 case 'clock':disk(0,-95,90,W);loop(12,i=>{let a=i*PI/6;l(68*sin(a),-95+68*cos(a),77*sin(a),-95+77*cos(a),D,4)});l(-44,-117,0,-95,K,10);l(0,-95,12,-148,K,7);l(0,-95,64*sin(t*.105+1),-95-64*cos(t*.105+1),red,3);disk(0,-95,7,D);break;
 case 'sofa':base(114);both(a=>{r(a*77-10,-29,20,29,wood);r(a*47-48,-125,96,86,A,K,19)});r(-99,-61,198,43,D);r(-99,-65,198,27,A,K,13);both(a=>r(a*94-14,-86,30,64,Y,K,13));break;
 case 'plant':case 'flowers':case 'blossom':base(58);l(0,-40,0,-163,wood,8);loop(7,i=>{let a=(i%2?1:-1)*(48-i*4),b=-72-15*i;l(0,b+20,a,b,F,7);frond(a,b,.77,F);if(id!=='plant')flower(a,b-31,.97+i%3*.25,id==='blossom'?'#ff9eaf':[O,W,'#e47bbb'][i%3])});p('M-56 -81H56L39 0H-39Z',id==='plant'?O:A);r(-62,-86,124,19,Y);break;
 case 'target':base(84);both(a=>beam(17*a,-76,63*a,0,wood,8));[79,63,47,32,15].forEach((v,i)=>disk(0,-115,v,[red,W,B,W,red][i]));break;
 case 'basket':base();p('M-97 -108H97L74 0H-74Z',A);loop(5,i=>{let a=33*i-66;G(a,-85-i%2*16,.72,()=>{p('M-22 -56L-10 -5H10L22 -56Z',W);l(-15,-34,15,-34,D,5);disk(0,0,11,W)},.2*sin(i*4))});r(-101,-107,202,18,Y);loop(7,i=>l(-66+22*i,-72,-60+20*i,-18,D,8));break;
 case 'feeder':base();both(a=>disk(47*a,-12,14,K));r(-59,-118,118,99,D);p('M-71 -185H70L44 -117H-40Z',A);r(-74,-188,148,14,Y);G(-37,-75,1,()=>{r(-78,-23,93,46,B);e(-78,0,12,23,K,W);disk(0,0,21,Y)},.45);disk(31,-84,9,F);break;
 case 'cone':base();p('M-69 -14L-9 -173H9L69 -14Z',O);p('M-38 -99H38L51 -63H-51Z',W);r(-86,-21,172,21,O);break;
 case 'ladder':both(a=>l(28*a,-170,80*a,0,D,5));loop(6,i=>l(-28-10*i,-165+32*i,28+10*i,-165+32*i,Y,7));break;
 case 'tripod':case 'flash':case 'ringlight':base(78);for(let a of [-1,0,1])beam(0,-91,a*64,0,D,5);beam(0,-121,0,-69,D,5);if(id==='ringlight'){e(0,-152,63,63,null,K,16);e(0,-152,63,63,null,W,10);r(-14,-179,28,58,D)}else if(id==='flash'){p('M-71 -183L-35 -222H35L71 -183V-136L35 -99H-35L-71 -136Z',W,D,8)}else{r(-57,-178,111,66,ink);r(-33,-192,38,16,K);disk(0,-145,29,B);disk(0,-145,18,ink);disk(39,-166,5,O)}break;
 case 'trees':base(73);p('M-16 0L-9 -173H8L21 0Z',wood);both(a=>l(0,-55,49*a,-133,wood,11));loop(6,i=>{let a=i*PI/3;disk(54*sin(a),-149+41*cos(a),48,i%2?F:'#69b256')});disk(2,-152,53,'#65b951');break;
 case 'pit':p('M-83 -77H83L123 0H-123Z','#f1bc73',wood,6);loop(23,i=>e(i*43%165-82,-10-i*21%57,5,1,wood,null));break;
 case 'ring':e(0,-94,69,69,null,K,45);e(0,-94,69,69,null,O,39);for(let a of [-1,1]){r(-18,-113+69*a,36,40,W);r(69*a-19,-111,38,34,W)}break;
 case 'steps':loop(4,i=>r(-63-i*12,-107+i*26,125+i*24,29,i%2?M:W));both(a=>beam(69*a,-170,69*a,-83,D));break;
 case 'reels':tile(D,156);loop(10,i=>{let x=i%5*37-74,y=i<5?-111:-48;let c=[W,Y,O,F,M][(i*3+Math.floor(i/5))%5];r(x-14,y-28,28,51,c);l(x-11,y-16,x+11,y-16,H,3);l(x-11,y+6,x+11,y+6,K,2)});break;
 case 'stringer':base();r(-19,-73,38,71,D);r(-74,-12,148,12,B);r(-95,-89,190,33,A);e(-15,-140,69,38,null,K,9);e(-15,-140,69,38,null,O,4);loop(8,i=>l(-64+i*14,-165,-64+i*14,-115,W,2));both(a=>r(-23+a*64,-152,15,69,metal));r(64,-130,31,48,D);disk(79,-117,9,Y);break;
 case 'rack':base();r(-81,-147,162,126,D);for(let i=-1;i<=1;i++)R.racket(i*51,-28,.07,.61);r(-92,-65,184,59,wood);l(-89,-55,89,-55,Y,6);break;
 case 'shoes':tile(D,178);loop(6,i=>item('shoe',i%2?43:-43,-10-56*(i%3),.43));loop(3,i=>l(-93,-9-56*i,93,-9-56*i,Y,5));break;
 case 'shoe':base();p('M-80 -9L-87 -84Q-43 -50 -20 -94L28 -57Q51 -45 79 -37Q95 -28 83 -7Z',W);p('M-82 -67L-24 -31L25 -48L-13 -14H-83Z',A);r(-87,-18,178,18,D);loop(3,i=>l(-37+13*i,-73+7*i,-16+13*i,-84+7*i,K,4));break;
 case 'stool':both(a=>beam(46*a,-82,66*a,0,A,16));r(-76,-103,152,31,A);l(-52,-33,52,-33,K,7);break;
 case 'jersey':p('M-34 -184Q0 -153 34 -184L102 -137L76 -90L57 -103V-8H-57V-103L-76 -90L-102 -137Z',x<360?A:F);p('M-34 -184Q0 -131 34 -184Q0 -165 -34 -184Z',W);word(x<360?'09':'17',0,-89,54);l(-52,-23,52,-23,Y,6);break;
 case 'press':base();r(-86,-29,178,26,D);r(53,-152,29,125,D);G(62,-113,1,()=>{r(-149,-14,158,28,A);r(-128,-32,74,17,Y);beam(-99,-36,-156,-57,K)},-.33);disk(66,-114,13,W);break;
 case 'box':base();tile('#d89258',162);r(-14,-161,28,63,'#f7c485');r(-68,-69,92,46,W);loop(9,i=>l(-57+i*8,-60,-57+i*8,-33,K,i%3+1));l(-94,-115,93,-115,wood,3);break;
 case 'tubes':base();loop(5,i=>{let a=i*35-71,b=i%2*19;r(a-16,-181+b,33,176-b,[D,B,A,F,O][i]);r(a-16,-190+b,33,14,W);r(a-15,-126,31,46,W);l(a-11,-114,a+10,-114,D,5);l(a-10,-22,a+10,-22,Y,6)});break;
 case 'scale':base();p('M-71 0L-52 -121H52L74 0Z',F);r(-14,-154,28,42,D);p('M-95 -173H95L69 -141H-69Z',metal);disk(0,-64,47,W);l(0,-64,19,-92,O,6);disk(0,-64,6,D);break;
 case 'tools':tile(D,137);loop(5,i=>{let x=33*i-66;beam(x,-104,x,-21,metal,8);l(x,-58,x,-23,i%2?Y:A,12);if(i%2)disk(x,-104,12,W);else p('M'+(x-10)+' -115q10 27 20 0',null,W,7)});break;
 case 'case':base();r(-24,-196,48,68,null,D,8);both(a=>disk(a*43,-8,9,K));r(-65,-148,130,133,A,K,16);loop(4,i=>l(i*26-39,-123,i*26-39,-39,S,7));r(6,-97,42,29,W);break;
 case 'bell':base();r(-84,-20,168,21,K);beam(0,-113,0,-77,metal);e(0,-104,23,9,Y);p('M-72 -20Q-67 -94 0 -89Q64 -90 73 -20Z',gold);p('M-54 -39Q-46 -65 -22 -70',null,W,8);break;
 case 'chart':case 'board':case 'menu':tile(id==='chart'?W:'#205653',147);if(id==='chart')loop(5,i=>r(i*31-77,-18,22,-(i+1)*21,i%2?O:F));else if(id==='menu'){word('MÓN HÔM NAY',0,-117,17,Y);loop(4,i=>{l(-75,-89+i*21,26-10*(i%2),-89+i*21,W,4);l(47,-89+i*21,70,-89+i*21,Y,4)})}else{p('M-63 -110H64V-26H-63Z M0 -110V-26 M-63 -69H64',null,W,2);p('M-46 -30Q-32 -110 39 -86l-7 -7 7 7 -11 5',null,Y,4);r(44,-12,28,6,W)}break;
 case 'safe':base();tile(D,180);r(-81,-163,162,147,metal);disk(0,-92,42,D);loop(5,i=>l(0,-92,39*cos(i*1.26),-92+39*sin(i*1.26),K,10));disk(0,-92,15,Y);break;
 case 'coins':base();loop(3,i=>{let x=54*i-56;loop(i*3+4,j=>e(x,-10-j*9,31,12,gold,wood,2))});disk(-50,-76,32,Y);word('₫',-50,-78,31,wood);break;
 case 'drum':base();r(-82,-132,164,126,red,K,24);both(a=>l(66*a,-107,66*a,-26,Y,6));e(0,-128,84,30,'#ffdba9');loop(9,i=>disk(i*16-63,-77,4,Y));l(-74,-177,11,-129,wood,9);l(48,-178,10,-117,wood,9);break;
 case 'horn':p('M-105 -97L-65 -80L74 -163V-13L-66 -62L-105 -56Z',A);e(69,-89,20,77,D,Y,7);r(-76,-86,18,30,Y);break;
 case 'caseglass':tile(D,191);r(-82,-180,164,151,ink);item('cup',0,-39,.65);p('M-79 -37L19 -177H50L-51 -37Z',H,null);r(-34,-23,68,13,Y);break;
 case 'washer':base();tile(W,202);r(-91,-192,182,37,B);r(-74,-183,72,17,D);disk(59,-174,14,W);disk(0,-80,68,D);disk(0,-80,52,blue);G(0,-80,1,()=>{p('M-44 2Q-6 -17 46 8Q1 83 -44 2Z',A);disk(16,-18,10,W)},t*2);break;
 case 'tent':base(124);p('M-119 -6L-24 -145H38L118 -6Z',A);p('M-68 -6L11 -145L74 -6Z',Y);p('M-39 -6L9 -109L47 -6Z',d.group==='Sinh hoạt câu lạc bộ'?M:D);both(a=>l(0,-142,128*a,0,K,3));break;
 case 'cooler':base();r(-68,-147,136,147,B,K,14);r(-73,-174,146,33,W);r(-32,-84,66,26,W);r(-9,-74,19,36,metal);disk(0,-81,11,O);p('M0 -139 Q-32 -97 0 -99 Q32 -97 0 -139Z',M);break;
 case 'art':case 'window':case 'mirror':tile(wood,154);r(-88,-145,176,136,'#80d1e0',W);if(id!=='mirror'){disk(31,-110,19,Y);p('M-86 -45L-38 -108L15 -56L45 -93L86 -49V-11H-86Z',F)}if(id==='window'){l(0,-144,0,-11,W,6);l(-86,-87,86,-87,W,6)}p('M-84 -74L-34 -141H-5L-82 -30ZM-5 -13L79 -137H84V-109L18 -13Z',H,null);break;
 case 'lamp':base(64);beam(0,-125,0,-9,D);e(0,-7,42,9,D);lamp(0,-118,W);p('M-65 -113L-39 -180H39L65 -113Z',Y);p('M-58 -108H54L112 0H-120Z',grad(-100,98,'#ffe59580','#fff3a700'),null);break;
 case 'hotpot':case 'pot':base();both(a=>r(81*a-21,-92,40,36,K));r(-75,-101,150,99,id==='pot'?D:A,K,26);e(0,-95,77,17,metal);if(id==='hotpot')e(0,-95,68,11,O);else r(-18,-123,36,19,K);steam(-111);break;
 case 'awning':p('M-116 -41L-90 -115H90L116 -41Z',W);loop(11,i=>{let x=-115+i*21;if(i%2===0)p('M'+x+' -40l'+(-x*.22)+' -74h16l'+((x+21)*.22)+' 75Z',A,null);r(x,-44,22,35,i%2?W:A,K,10,1.3)});break;
 case 'bike':base(111);both(a=>tire(a*68,-40,37));p('M-68 -40L-26 -103L4 -40H-68 M-27 -94L46 -110L4 -40L-26 -102M68 -40L34 -138H62',null,O,7);r(-50,-116,40,10,K);disk(4,-40,10,K);break;
 case 'line':both(a=>beam(a*110,-163,a*110,0,D));p('M-110 -161Q0 -125 110 -161',null,K,4);for(let i=-1;i<=1;i++){G(i*66,-141-i*i*6,.31,()=>item('jersey',0,185,1),.09*sin(t*3+i));r(i*66-5,-151-i*i*6,10,19,Y)}break;
 case 'tub':base();p('M-108 -94H108L80 0H-80Z',B);e(0,-95,108,19,M);loop(11,i=>disk(i*37%173-85,-99-i%3*12,7+i%4,W));break;
 case 'books':tile(wood,207);loop(3,j=>{r(-89,-198+65*j,178,58,D);loop(10,i=>{let x=-85+17*i,y=-143+65*j;r(x,y,16,-39-i*7%17,[A,Y,W,M,O][(i+j*3)%5],K,1,1.6);l(x+3,y-8,x+11,y-8,S,3)})});break;
 case 'kennel':case 'house':case 'school':base(110);r(-90,-122,180,121,id==='school'?Y:W);p('M-112 -112L-28 -186H29L111 -112Z',red);r(-23,-67,46,66,D,K,15);if(id!=='kennel')both(a=>{r(a*58-20,-95,39,64,B);l(a*58,-92,a*58,-33,W,4);l(a*58-17,-62,a*58+17,-62,W,4)});if(id==='school')item('clock',0,-102,.32);if(id==='house')both(a=>item('lantern',96*a,-51,.35));if(id==='kennel')word('GÂU',0,-93,20,wood);break;
 case 'door':r(-68,-205,136,206,D);r(-57,-196,114,197,wood);r(-45,-186,90,78,null,Y);r(-45,-82,90,68,null,Y);disk(40,-95,6,Y);word('08',0,-151,23);break;
 case 'mat':p('M-75 -43H75L109 0H-109Z',A);l(-72,-11,72,-11,Y,3);break;
 case 'printer':base();r(-58,-195,116,123,W);loop(4,i=>l(-43,-174+i*11,28,-174+i*11,D,4));r(-89,-126,178,119,metal);r(-73,-63,146,39,D);r(19,-111,54,26,B);disk(-66,-93,9,F);p('M-43 -49H43L73 7H-73Z',W);break;
 case 'seat':both(a=>beam(38*a,-74,a*52,0,K,7));r(-53,-166,106,98,A,K,19);r(-67,-78,134,34,A,K,11);l(-31,-151,28,-151,H,6);break;
 case 'wheel':disk(0,-100,83,wood);disk(0,-100,66,sky);loop(8,i=>G(0,-100,1,()=>beam(0,0,0,-97,wood,7),i*PI/4));disk(0,-100,21,metal);break;
 case 'parasol':base(57);beam(0,-139,0,0,W);p('M-121 -121Q0 -259 121 -121Z',A);p('M-51 -121Q0 -253 51 -121Z',Y);e(0,-8,36,9,D);break;
 case 'cart':case 'shelter':base(115);both(a=>beam(89*a,-166,89*a,-15,D,8));r(-104,-82,208,id==='cart'?58:14,A);item('awning',0,-120,.97);if(id==='cart')both(a=>tire(a*68,-20,20));break;
 case 'bread':base();for(let i=-1;i<=1;i++)G(44*i,-70+14*i*i,.89,()=>{r(-27,-92,54,159,gold,wood,25);loop(4,j=>l(-14,-53+j*26,12,-65+j*26,W,7))},.32*i);r(-86,-64,172,62,wood);l(-77,-47,77,-47,Y,6);break;
 case 'cuptea':base();beam(4,-107,41,-205,K);p('M-72 -142H72L54 0H-54Z','#f4bd87');r(-81,-151,162,19,W);loop(14,i=>disk(i*37%94-47,-16-i%3*15,8,wood));l(-47,-116,-39,-64,H,8);break;
 case 'lights':p('M-118 -87Q0 -10 118 -87',null,K,3);loop(9,i=>{let x=i*27-108;lamp(x,-35-x*x*.0026,[Y,M,O][i%3])});break;
 case 'grill':both(a=>beam(a*66,0,-39*a,-92,D));p('M-83 -113H83Q65 -24 0 -45Q-62 -25 -83 -113Z',red);e(0,-112,85,19,K);loop(5,i=>r(-66+i*29,-129,19,22,i%2?F:gold));steam(-142);break;
 case 'lantern':l(0,-222,0,-154,K,5);r(-28,-158,56,133,Y);e(0,-96,55,63,red);e(0,-98,34,60,null,gold,4);l(0,-33,0,-2,Y,9);break;
 case 'heart':p('M0 -16C-214 -150 -53 -228 0 -156C58 -235 199 -144 0 -16Z',red,W,9);e(-45,-140,14,9,H,null);break;
 case 'cake':base();loop(3,i=>{let w=84-i*21;r(-w,-45*(i+1),2*w,45,W);r(-w,-45*(i+1),2*w,15,'#fb8291');loop(5,j=>disk(-w*.82+w*.41*j,-45*(i+1),6,red))});item('heart',0,-136,.34);break;
 case 'fruit':base();loop(4,j=>loop(5-j,i=>{let x=(i-2)*37+j*19,y=-46-j*29;disk(x,y,21,[F,gold,O][(j+i)%3]);l(x,y-19,x+6,y-29,F,5)}));r(-103,-46,206,47,wood);l(-90,-29,90,-29,Y,5);break;
 case 'train':r(-143,-140,286,131,W,K,20);r(-143,-112,286,53,B);loop(6,i=>r(-135+i*46,-104,38,36,D));r(-38,-126,77,117,metal);both(a=>r(19*a-14,-109,28,39,D));l(0,-121,0,-8,K,2);l(-138,-38,138,-38,A,6);r(-133,-9,266,13,K);break;
 case 'plane':G(0,-68,1,()=>{p('M-117 -19L-136 -66H-109L-65 -27H85Q157 4 94 15H-77Z',W);p('M-39 -16L-87 -83H-63L21 -16M-34 0L-90 51H-62L36 0',A);loop(5,i=>disk(14+i*14,-9,4,D))},-.19);break;
 case 'porthole':disk(0,-91,89,metal);disk(0,-91,70,d.mode==='roof'?ink:B);loop(8,i=>disk(79*sin(i*PI/4),-91+79*cos(i*PI/4),4,K));if(d.mode==='tile'){p('M-40 -91Q0 -130 33 -91L56 -110V-68L33 -91Q0 -53 -40 -91Z',Y);disk(-15,-93,3,K)}else{disk(22,-101,31,B);e(-20,-61,32,8,W,null)}break;
 case 'boat':G(0,-19,1,()=>{r(-55,-97,107,71,W);r(-61,-106,119,14,O);loop(4,i=>r(i*25-46,-81,18,26,D));p('M-113 -48H117L79 13H-72Z',B);l(-87,-25,88,-25,W,5)},.035*sin(t*2));break;
 case 'pump':base();r(-64,-177,111,177,red);r(-53,-163,89,51,W);word('95',-8,-137,32,D);p('M47 -75Q117 52 74 -140',null,K,11);r(56,-147,27,52,D);r(-38,-85,58,54,Y);break;
 case 'bridge':both(a=>{beam(a*72,-150,a*72,0,red,9);for(let y of [-130,-98,-65])beam(a*72,y,0,-21,W,3)});r(-118,-28,236,22,D);break;
 case 'bunk':both(a=>beam(101*a,-191,101*a,0,wood,10));for(let y of [-131,-24]){r(-97,y-31,193,30,M);r(-106,y,212,17,wood);r(-92,y-46,69,17,W)}both(a=>l(48+a*22,-183,48+a*22,0,D,6));loop(7,i=>l(28,-161+i*25,69,-161+i*25,D,5));break;
 case 'fire':base();both(a=>beam(-57,-19+a*13,64,-19-a*13,wood,17));G(0,-24,1,()=>{p('M-37 0Q-69 -56 -44 -73Q-31 -26 -3 -154Q94 -15 28 0Z',O);p('M-16 0Q-44 -30 0 -79Q51 -11 16 0Z',Y)},.06*sin(t*9));break;
 case 'palm':p('M-30 0Q15 -119 -9 -176L8 -176Q43 -105 5 0Z',wood);loop(7,i=>G(0,-169,1,()=>p('M0 0 Q63 -56 103 27Q60 0 0 0Z',i%2?F:'#6fb747'),i*PI/3.5));disk(-17,-148,12,wood);break;
 case 'sign':case 'mast':beam(0,-210,0,0,wood,13);if(id==='sign'){p('M-93 -140H30V-164L98 -114L30 -65V-86H-93Z',Y);l(-66,-112,40,-112,K,6)}else{both(a=>l(0,-198,a*123,0,W,3));l(-79,-139,79,-139,wood,7)}break;
 case 'bamboo':loop(6,i=>G(i*30-77,0,1,()=>{r(-6,-232,13,233,F);loop(6,j=>l(-6,-26-j*37,6,-26-j*37,Y,3));frond(7,-121,.61,F)},.17*cos(i)));break;
 case 'disc':case 'globe':case 'earth':disk(0,-98,91,id==='disc'?ink:B);if(id==='disc'){loop(6,i=>e(0,-98,i*9+30,i*9+30,null,i%2?H:D,2));disk(0,-98,31,O);disk(0,-98,7,W)}else if(id==='earth'){p('M-74 -144L-37 -163L-31 -131L-2 -138L-26 -100L-64 -111ZM58 -142L78 -90L24 -67L10 -33L-10 -93Z','#80c467');e(-41,-133,31,6,W,null)}else{e(0,-98,38,90,null,H);e(0,-98,90,39,null,H);l(-89,-97,89,-97,W,3);l(0,-185,0,-12,W,3)}break;
 case 'speaker':case 'game':base();r(-69,-202,138,201,ink);if(id==='speaker'){disk(0,-145,40,D);disk(0,-145,15,M);disk(0,-58,53,D);disk(0,-58,23+sin(9*t),Y)}else{r(-56,-186,112,83,D,M);word('1 UP',0,-142,32,Y);r(-77,-81,154,26,A);l(-39,-86,-49,-110,W,6);disk(-48,-111,12,O);disk(31,-85,9,F)}break;
 case 'pin':base(45);p('M-24 0Q-56 -43 -18 -116Q-39 -183 0 -185Q40 -183 18 -116Q55 -43 24 0Z',W);l(-18,-117,18,-117,red,12);break;
 case 'ball':base(64);disk(0,-80,76,A);for(let [x,y] of [[3,-100],[-27,-132],[12,-135]])disk(x,y,10,K);break;
 case 'ferris':both(a=>beam(0,-104,63*a,0,W,8));e(0,-112,85,85,null,Y,6);loop(10,i=>{let a=i*PI/5+t*.24,x=85*sin(a),y=-112+85*cos(a);l(0,-112,x,y,W,3);r(x-15,y,30,29,[O,Y,M][i%3]);r(x-10,y+5,20,11,ink)});disk(0,-112,20,A);break;
 case 'stars':loop(13,i=>{let a=i*2.41,x=94*cos(a),y=-97+66*sin(a);G(x,y,.65+.27*sin(i+t*4),()=>p('M0 -22L6 -6L19 0L6 6L0 22L-5 6L-18 0L-5 -6Z',Y))});break;
 case 'hat':r(-66,-111,132,111,ink);r(-66,-95,132,35,red);e(0,-109,98,20,D);e(0,-110,63,14,K);break;
 case 'boardgame':item('table',0,0,1);r(-87,-184,174,97,gold);loop(9,i=>{l(-80+i*20,-178,-80+i*20,-95,wood,1);l(-79,-177+i*10,80,-177+i*10,wood,1)});loop(14,i=>disk(i*61%149-74,-103-i*37%71,8,i%2?W:K));break;
 case 'wave':tile(ink,113);loop(25,i=>{let h=8+34*(.5+.5*sin(2*t+i*.54))*Math.abs(sin(i*1.7));l(-86+i*7,-54-h,-86+i*7,-54+h,i%3?M:O,4)});break;
 case 'barber':r(-29,-190,58,177,W);loop(4,i=>p('M-27 '+(-145+i*36)+'l54 -31v19l-54 31Z',i%2?B:red,null));for(let y of [-201,-24])r(-37,y,74,26,metal);break;
 case 'lander':both(a=>{beam(39*a,-65,78*a,0,Y,5);r(64*a-27,-8,54,9,D)});r(-56,-131,112,95,metal,K,22);disk(0,-93,29,B);l(23,-136,23,-182,K,5);disk(23,-181,10,O);break;
 case 'atom':G(0,-91,1,()=>{loop(3,i=>G(0,0,1,()=>{e(0,0,96,34,null,D,4);disk(96*cos(2*t+i),34*sin(2*t+i),10,Y)},i*PI/3));disk(0,0,22,O)},.1*t);break;
 case 'flask':p('M-25 -185H25V-129L92 -18L84 -4H-84L-92 -18L-25 -129Z',W);p('M-37 -87H37L81 -11H-81Z',A);loop(6,i=>disk(26*sin(i*4),-25-((i*11+20*t)%56),4,W));r(-37,-192,74,17,D);break;
 case 'crown':p('M-81 -12L-103 -131L-46 -91L0 -163L45 -93L102 -133L78 -11Z',gold);r(-84,-28,168,26,Y);for(let i of [-1,0,1])disk(i*53,-57,14,i?B:O);break;
 case 'throne':r(-77,-183,154,164,red,Y,45,14);both(a=>r(73*a-12,-96,24,94,gold));r(-86,-56,172,32,Y);item('crown',0,-158,.54);break;
 case 'pyramid':p('M-132 0L-9 -175L128 0Z',gold,wood);p('M-9 -175L120 0H36Z',wood);loop(6,i=>l(-22-i*16,-148+26*i,0+i*6,-148+26*i,S,3));break;
 case 'cactus':r(-22,-189,44,189,F,K,20);both(a=>{p('M0 -54Q'+(75*a)+' -25 '+(65*a)+' -126',null,K,28);p('M0 -54Q'+(75*a)+' -25 '+(65*a)+' -126',null,F,22)});flower(8,-183,1.06,O);break;
 case 'ice':p('M-126 0L-90 -85L-64 -41L-25 -153L18 -74L73 -119L116 0Z',W);p('M-25 -150L26 -3H-33Z M75 -117L100 -4H58Z',blue,null);break;
 case 'portal':G(0,-100,1,()=>{disk(0,0,96,ink);loop(4,i=>e(0,0,64+8*i,64+8*i,null,i%2?M:A,3));loop(16,i=>disk(78*cos(i*PI/8),78*sin(i*PI/8),5,Y))},.4*t);break;
 case 'measure':base();r(-10,-183,18,181,D);r(-86,-181,171,39,'#7edfe997',W);l(-91,-159,90,-159,O,4);r(-45,-21,90,21,metal);break;
 case 'linecourt':p('M-127 0L-26 -110H121L106 0Z',F,null);p('M-108 0L-17 -94H109M-63 -47H120',null,W,4);e(-24,-82,6,6,Y,K,1);break;
 case 'bench':both(a=>r(a*79-7,-43,14,43,D));r(-119,-48,238,16,wood);r(-104,-95,208,35,wood);both(a=>l(a*92,-70,a*92,-35,D,6));break;
 case 'satchel':base();G(-35,-79,.55,()=>R.racket(0,0,.99,1));p('M-102 -4L-85 -89Q-80 -145 -34 -149Q37 -158 67 -74L98 -36L90 -4Z',D);p('M-88 -84L-59 -126L70 -45L85 -25Z',A);l(-82,-17,47,-17,W,6);break;
 case 'arrow':G(0,-58,1,()=>{if(x<360)g.scale(-1,1);p('M-94 -18H16V-59L101 0L16 59V18H-94Z',Y)},0);break;
 case 'tactic':tile('#216253',162);p('M-83 -143H83V-18H-83ZM-83 -81H83M0 -142V-18',null,W,3);for(let [a,b,c] of [[-54,-114,Y],[-41,-55,Y],[36,-91,O],[64,-42,O]])disk(a,b,10,c);p('M-44 -112Q-31 -118 -12 -93L-20 -93L-12 -93L-15 -103',null,Y,3);break;
 case 'pair':tile(D,177);loop(6,i=>{let x=i%2*84-41,y=-144+Math.floor(i/2)*52;r(x-35,y-20,70,41,W);if(i===5)word('?',x,y,23,O);else{disk(x-16,y,11,[A,Y,B,F,M][i]);l(x+3,y-6,x+27,y-6,D,3);l(x+3,y+5,x+19,y+5,D,3)}});break;
 case 'scheduleboard':base();r(-42,-72,84,71,D);r(-96,-191,192,140,ink);word('GIỜ SÂN',0,-172,16);loop(20,i=>r(-81+i%5*33,-154+Math.floor(i/5)*23,28,20,[A,Y,M][(i*2+Math.floor(i/3))%3],K,3,1));r(-58,-13,116,12,D);break;
 case 'bands':base();loop(3,i=>{let x=i*61-61;loop(4,j=>e(x,-20-18*j,31,14,[O,M,gold][i]));e(x,-74,18,7,D)});break;
 case 'cross':r(-85,-163,170,163,W,K,18);r(-21,-138,42,116,F,null);r(-57,-100,114,42,F,null);break;
 case 'mop':base();p('M-89 -101H21L5 -6H-68Z',A);e(-34,-103,58,14,blue);beam(59,-18,96,-224,wood,8);r(27,-44,69,18,D);loop(8,i=>l(34+i*8,-25,23+i*10,-3,W,6));break;
 case 'puddle':e(0,-11,106,23,'#8adefa77',M);e(-73,-14,38,7,null,H);l(-42,-22,69,-22,W,4);break;
 case 'vender':r(-76,-213,152,212,O,K,9);r(-66,-194,96,145,ink);loop(12,i=>{let x=i%4*22-58,y=-183+Math.floor(i/4)*46;r(x,y,15,35,[Y,M,W,F][i%4],null,2);l(x,y+18,x+12,y+18,B,5)});r(-53,-36,86,26,K);r(38,-141,32,71,D);l(44,-122,62,-122,Y,5);break;
 case 'dryer':tile(D,149);loop(6,i=>{let x=i%3*60-60,y=i<3?-109:-42;disk(x,y,23,M);disk(x,y,17,ink);l(x,y,x+10,y+19,W,6)});break;
 case 'netyard':case 'fence':{let f=id==='fence',h=f?132:90;both(a=>beam(a*99,-h-12,a*99,0,D,5));let end=f?0:-36;r(-97,-h,193,h+end,S,null);for(let a=-93;a<99;a+=8)l(a,-h,a,end,D,1);for(let a=-h;a<=end;a+=8)l(-97,a,96,a,D,1);l(-99,-h,99,-h,f?D:W,4);break}
 case 'cables':loop(4,i=>p('M-126 '+(-127+30*i)+'q105 34 252 -8',null,K,2));R.shuttle(31,-64,.3,.5);break;
 case 'windsock':beam(-55,-175,-55,0,W);G(-55,-162,1,()=>{p('M0 -31L144 -14V16L0 31Z',O);both(a=>l(68+a*27,-22,68+a*27,22,W,19));e(0,0,12,31,D)},.16+.07*sin(t*3));break;
 case 'lightpole':beam(0,-209,0,0,D);r(-54,-201,108,33,K);loop(5,i=>disk(i*20-40,-185,7,W));p('M-50 -170L-210 0H66L48 -170Z',grad(-170,165,'#fff7c772','#fff7c704'),null);break;
 case 'fanwall':disk(0,-94,92,D);loop(4,i=>G(0,-94,1,()=>p('M0 0Q-79 -18 -34 -71Q-2 -95 0 0Z',M),t*2.8+i*PI/2));disk(0,-94,14,Y);loop(4,i=>e(0,-94,32+i*17,32+i*17,null,S,2));break;
 default: throw Error('Thiếu đạo cụ '+id)
 }
 })
}


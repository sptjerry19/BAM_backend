import {complexion,fabric,jersey,locks,iris as amber} from './surface3d.js';
import {T,v,PI,clamp,mix,keyed,step,mat,lit,group,mesh,oval,box,span,tube,hoop,rod,revolve,decal,up,front,solveJoint,glowMap} from './shapes3d.js';
const ink=0x101325,white=0xfff9eb,skin=mat(0xffab83,{roughness:.75,emissive:0x421110,emissiveIntensity:.19}),shadow=0xc66546;
const black=new T.MeshPhysicalMaterial({color:0x15182c,roughness:.37,metalness:.18,clearcoat:.51,clearcoatRoughness:.26});
function forelock(o,m,A,B,C,width,thickness){
 const path=new T.QuadraticBezierCurve3(v(...A),v(...B),v(...C)),pos=[],idx=[],uv=[];
 for(let i=0;i<=16;i++){
  const u=i/16,P=path.getPoint(u),D=path.getTangent(u),x=v().crossVectors(D,front).normalize(),y=v().crossVectors(x,D).normalize();
  const r=Math.max(.003,Math.sqrt(1-u)*(.73+.62*Math.sin(PI*u)));
  for(let j=0;j<=18;j++){
   const a=j*PI/9,q=P.clone().addScaledVector(x,width*r*Math.cos(a)).addScaledVector(y,thickness*r*Math.sin(a));
   uv.push(j/18,u);pos.push(...q.toArray());if(i&&j){const k=i*19+j;idx.push(k-20,k-1,k,k-20,k,k-19)}
  }
 }
 const geo=new T.BufferGeometry();geo.setAttribute('position',new T.Float32BufferAttribute(pos,3));geo.setAttribute("uv",new T.Float32BufferAttribute(uv,2));geo.setIndex(idx);geo.computeVertexNormals();
 return mesh(o,geo,m)
}
export function makeFace(o,orange=false){
 const h=group(o),hair=mat(orange?0x873b20:0x151931,{roughness:.42,side:T.DoubleSide});
 complexion(h);
 const fibre=locks(orange);
 oval(h,fibre,0,.121,-.059,.349,.29,.318);
 for(let j=0;j<13;j++){
  const a=(j-6)*.231,S=Math.sin(a),C=Math.cos(a);
  forelock(h,fibre,[S*.147,.368,-.036-C*.117],[S*.38,.261,-.059-C*.343],[S*.288-.023,-.067+.014*Math.cos(j*7),-.05-C*.268],.068,.05)
 }
 const eyes=[],eyebrows=[],glints=lit(0xffffff,3);
 for(const s of [-1,1]){
  oval(h,skin,s*.317,-.046,0,.069,.092,.054);
  oval(h,shadow,s*.339,-.049,.035,.038,.051,.019);
  oval(h,skin,s*.338,-.069,.05,.021,.025,.012);
  let d=oval(h,hair,s*.29,.105,.055,.057,.153,.106);d.rotation.z=s*-.12;
  let e=group(h,s*.129,-.005,.259);e.rotation.y=s*.29;
  let eye=group(e);oval(eye,white,0,0,0,.085,.103,.046);
  const iris=group(eye);amber(iris);
  for(const [x,y,r] of [[-.017,.028,.011],[.021,-.024,.0048],[-.004,.037,.004]]){
   oval(iris,glints,x,y,.062,r,r*1.12,.004)
  }
  const lash=tube(eye,0x502630,[[-.081,.016,.005],[-.055,.075,.009],[0,.102,.008],[.055,.075,.009],[.081,.016,.005]],.005);
  lash.castShadow=false;
  const brow=group(e,0,.127,.021);
  tube(brow,hair,[[-.077,0,0],[0,.019,.014],[.079,-.001,0]],.015);
  const closed=tube(e,0x552735,[[-.08,.001,.014],[-.046,-.009,.041],[0,-.013,.049],[.046,-.009,.041],[.08,.001,.014]],.0055);
  closed.castShadow=false;
  eyebrows.push([s,brow]);eyes.push([eye,iris,closed]);
  // Reflections are tangent to the frame. Use a faint lens tint, with no shadows.
  if(!orange){
   const lens=group(e,0,.004,.065);
   const pts=[];for(let j=0;j<48;j++){
    const a=PI*j/24,f=x=>Math.sign(x)*Math.pow(Math.abs(x),.41);
    pts.push([f(Math.cos(a))*.127,f(Math.sin(a))*.119,0])
   }
   tube(lens,black,pts,.014,true);
   const glass=new T.Shape(pts.map(([x,y])=>new T.Vector2(x,y)));
   mesh(lens,new T.ShapeGeometry(glass),new T.MeshBasicMaterial({color:0x87caff,opacity:.038,transparent:true,depthWrite:false}));
   tube(h,black,[[s*.251,.04,.273],[s*.307,.05,.163],[s*.353,.04,.012],[s*.354,.005,-.037]],.012);
   box(lens,0xe6ba70,s*.122,.047,.013,.02,.009,.008);
   let gleam=new T.MeshBasicMaterial({color:0xffffff,opacity:.18,transparent:true,depthWrite:false});
   tube(lens,gleam,[[-.096,.041,.003],[-.079,.078,.003],[-.04,.091,.003]],.004)
  }
 }
 if(!orange)tube(h,black,[[-.031,.017,.35],[0,.027,.361],[.031,.017,.35]],.012);
 oval(h,skin,0,-.09,.294,.03,.024,.025);
 const mouth=group(h,0,-.164,.28);
 const lips=oval(mouth,0x431924,0,0,0,.055,.038,.009);
 const tongue=oval(mouth,0xff7478,0,-.017,.006,.034,.014,.006);
 const smile=tube(mouth,0x431924,[[-.059,.017,-.011],[-.023,-.004,0],[.025,-.007,0],[.063,.014,-.011]],.007);
 const fringe=group(h);
 if(!orange){
  for(let j=0;j<6;j++){
   const x=-.306+j*.094;
   forelock(fringe,fibre,[x+.02,.285,.036],[x+.009,.411+.052*Math.sin(j*1.4),.265],[x+.131+.02*Math.cos(j),.185+.048*Math.cos(j*2.7),.294-.041*Math.abs(j-1.9)],.105,.068)
  }
  for(let j=0;j<5;j++){
   const x=-.28+.105*j;
   forelock(fringe,fibre,[x,.344,.107],[x+.036,.385+.055*Math.sin(j*1.4),.3],[x+.165,.207+.061*Math.cos(j*2.2),.322-.024*Math.abs(j-1.8)],.044,.037)
  }
  forelock(fringe,fibre,[.15,.26,-.031],[.005,.54,.05],[-.285,.47,.089],.082,.073);
  forelock(fringe,fibre,[.09,.296,-.031],[-.15,.5,.21],[-.395,.264,.132],.092,.072);
 }else{
  for(let j=0;j<8;j++){const x=(j-3.5)*.074;
   forelock(fringe,fibre,[x,.221,.1],[x*.94,.367,.28],[x*1.36-.059,.493-.125*Math.abs(x)*2+.034*Math.sin(6.7*j),.041],.094,.081)}
 }
 function act(t,{focus=0,surprise=0,lookX=0,lookY=0,talk=0,grin=0,blink=0,bounce=0,articulation=null}={}){
  fringe.rotation.x=.009*Math.sin(4*t)+.023*surprise+bounce;
  fringe.rotation.z=bounce*.38;
  for(const [eye,iris,closed] of eyes){closed.visible=blink>.79;eye.visible=!closed.visible;iris.visible=blink<.61;eye.scale.y=Math.max(.07,(1-.12*focus+.1*surprise)*(1-blink));iris.scale.setScalar(1-.132*surprise);iris.position.set(lookX*.021,lookY*.019,.048*(1-iris.scale.x)+.001)}
  for(const [s,b] of eyebrows){b.rotation.z=s*(focus*.42-.18*surprise);b.position.y=.133-.033*focus+.043*surprise+.009*s*surprise}
  lips.visible=tongue.visible=grin<.5;smile.visible=!lips.visible;
  mouth.scale.set(1-.39*surprise,.14+1.4*surprise+talk*.57+grin,.96);if(articulation)mouth.scale.set(articulation[0],articulation[1],1);
  tongue.visible=lips.visible&&mouth.scale.y>.56;
 }
 return {h,act}
}
function racket(parent,accent){
 const o=group(parent);
 rod(o,ink,v(0,-.095,0),v(0,.108,0),.019);
 for(let j=0;j<11;j++)rod(o,j===1?accent:0x45506a,v(0,-.093+j*.018,0),v(0,-.09+j*.018,0),.0195);
 rod(o,accent,v(0,.099,0),v(0,.13,0),.022);rod(o,black,v(0,.13,0),v(0,.405,0),.008);
 const c=group(o,0,.505,0);
 hoop(c,black,0,0,0,.123,.154,.012);hoop(c,accent,0,0,.009,.122,.154,.006);
 const pts=[];
 for(let j=-10;j<=10;j++){
  const u=j/11,w=Math.sqrt(1-u*u);pts.push(-w*.122,u*.154,0,w*.122,u*.154,0,u*.122,-w*.154,0,u*.122,w*.154,0)
 }
 const geo=new T.BufferGeometry();geo.setAttribute('position',new T.Float32BufferAttribute(pts,3));
 c.add(new T.LineSegments(geo,new T.LineBasicMaterial({color:0xe1f5ea,transparent:true,opacity:.84})));
 return {o,c}
}
function limb(g,col,rad){
 let s=mesh(g,new T.CylinderGeometry(.91,1,1,18),col);
 const joint=oval(g,col,0,0,0,rad,rad,rad);
 return (a,b)=>{span(s,a,b,rad);joint.position.copy(a)}
}
function shoe(o,color){
 let g=group(o);
 oval(g,ink,0,-.065,.055,.103,.046,.187);
 oval(g,white,0,-.041,.06,.105,.043,.19);
 oval(g,color,0,.004,.044,.097,.076,.173);
 oval(g,white,0,-.003,.167,.09,.05,.059);
 for(let j=0;j<3;j++)box(g,white,0,.073-j*.008,.045+j*.033,.103,.012,.018);
 for(let s of [-1,1])tube(g,white,[[s*.089,.022,-.015],[s*.097,-.006,.04],[s*.083,.018,.103]],.011);
 return g
}
import {pose,stride} from './motion3d.js';
export {pose};
export function player(scene,{orange=false,x=0,z=-3,yaw=0}={}){
 const root=group(scene,x,0,z);root.rotation.y=yaw;
  const shade=new T.MeshBasicMaterial({map:glowMap(),transparent:true,color:0x04192b,depthWrite:false});
  const shadow=mesh(root,new T.PlaneGeometry(2.26,1.31),shade,0,.004,0);shadow.rotation.x=-PI/2;
 const shirt=fabric(orange?0xf95d18:0x008d99),trim=fabric(orange?0xffdb74:0x65eed8),shorts=fabric(orange?0x25284e:0x12213c);
 const body=group(root),ch=group(body),face=makeFace(ch,orange);
 jersey(ch,orange);
 revolve(ch,trim,[[.028,.19],[.048,.189]],.705);
 revolve(ch,shorts,[[-.122,.179],[-.032,.199],[.014,.183],[.025,.183]],.738);
 oval(ch,skin,0,.492,0,.096,.144,.09);
 let collar=hoop(group(ch,0,.463,0),trim,0,0,0,.13,.095,.018);collar.rotation.x=PI/2;
 decal(ch,orange?'07':'JB',0,.287,.146,.38,.119);
 const number=decal(ch,orange?'07':'JB',0,.26,-.144,.58,.185);
 number.rotation.y=PI;
 for(let s of [-1,1]){
   tube(ch,trim,[[s*.07,.464,.087],[s*.112,.432,.102],[s*.173,.388,.095],[s*.205,.359,.055]],.005);
   tube(ch,trim,[[s*.12,.45,.048],[s*.172,.41,.064],[s*.204,.376,.036]],.013);
   tube(ch,trim,[[s*.144,.134,.072],[s*.162,.182,.057],[s*.19,.22,.045]],.008)
 }
 const arms=[],legs=[],bat=racket(body,orange?0xf95929:0xffcd22);
 for(const s of [-1,1]){
  let arm=limb(body,skin,.056),fore=limb(body,skin,.052),sleeve=limb(body,shirt,.087),stripe=limb(body,trim,.078),band=limb(body,white,.059);
  let fist=group(body);oval(fist,skin,0,0,0,.068,.078,.067);
  oval(fist,skin,-s*.041,.031,.029,.036,.049,.034);
  for(let j=0;j<3;j++)oval(fist,skin,0,-.035+j*.032,.044,.049,.019,.033);
  arms.push((wrist,axis)=>{
   let shoulder=v(s*.195,.371,0).applyQuaternion(ch.quaternion).add(ch.position);
   let end=wrist.clone(),delta=end.clone().sub(shoulder);if(delta.length()>.65)end.copy(shoulder).add(delta.setLength(.65));
   let elbow=solveJoint(shoulder,end,v(.65*s,-1,-.78),.317,.335);
   arm(shoulder,elbow);fore(elbow,end);sleeve(shoulder,shoulder.clone().lerp(elbow,.5));stripe(shoulder.clone().lerp(elbow,.44),shoulder.clone().lerp(elbow,.5));
   band(elbow.clone().lerp(end,.61),elbow.clone().lerp(end,.78));fist.position.copy(end);
   if(s>0)fist.quaternion.setFromUnitVectors(up,end.clone().sub(elbow).normalize());
   if(s<0){
    bat.o.position.copy(end);const xx=v().crossVectors(axis,front).normalize(),zz=v().crossVectors(xx,axis);
    bat.o.quaternion.setFromRotationMatrix(new T.Matrix4().makeBasis(xx,axis,zz));fist.quaternion.copy(bat.o.quaternion)
   }
  });
  let thigh=limb(body,skin,.088),shin=limb(body,skin,.064),hem=limb(body,shorts,.116),sock=limb(body,white,.074),stripe2=limb(body,shirt,.077),foot=shoe(body,orange?0xff762d:0x067687);
  legs.push((q,j,b,x,z)=>{
   let hip=v(s*.106,.795-b,0);
   const {ankle,pitch,yaw}=stride(q,s,j,x,z);
   let knee=solveJoint(hip,ankle,v(s*.42,0,1),.41,.4);
   thigh(hip,knee);hem(hip,hip.clone().lerp(knee,.59));shin(knee,ankle);
   sock(knee.clone().lerp(ankle,.56),ankle);stripe2(knee.clone().lerp(ankle,.575),knee.clone().lerp(ankle,.634));foot.position.copy(ankle);
   foot.rotation.set(pitch,yaw,0)
  })
 }
 function move(q,t,expression={},custom=pose(q,t)){
  let {jump,bend,twist,lean,head,hand,free,racket,bank=0,x=0,z=0,bounce=0}=custom;
  body.position.set(x,jump,z);
  shadow.position.set(x,.004,z);
  shade.opacity=.89-jump*1.45;
  ch.position.set(0,.816-bend,0);ch.rotation.set(lean,twist,bank,'YXZ');
  face.h.position.set(0,.794,.008);
  face.h.rotation.set(head-lean*.64+(expression.nod||0),-twist*.75+(expression.turn||0),(expression.roll||0)-.68*bank,'YXZ');
  face.act(t,{bounce,...expression});arms[0](hand,racket);arms[1](free);legs.forEach(f=>f(q,jump,bend,x,z))
 }
 return {root,move,head:face.h,sweet:()=>bat.c.getWorldPosition(v()),eyes:()=>face.h.localToWorld(v(0,0,.265))}
}

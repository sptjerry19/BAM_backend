import {T,v,PI,mat,lit,mesh,group,oval,rod,hoop,box,canvasMap,glowMap,halo,decal,mix,step} from './shapes3d.js';
function stadium(scene,night){
 const rail=mat(0x244363,{metalness:.25}),ice=lit(0xaffaff,3.9),gold=lit(0xff8038,3),white=lit(0xfff9d9,4),ink=0x111b36;
 scene.background=new T.Color(night?0x07152d:0x81c2ea);
 scene.fog=new T.FogExp2(night?0x10254a:0xa4daff,night?.057:.043);
 const floor=canvasMap(2048,2048,(c,w,h)=>{
  let bg=c.createRadialGradient(917,900,140,1024,1024,1238);
  bg.addColorStop(0,night?'#189d96':'#34a581');bg.addColorStop(.72,'#09666e');bg.addColorStop(1,'#083657');c.fillStyle=bg;c.fillRect(0,0,w,h);
  for(let i=0;i<128;i++){c.fillStyle=i%2?'#ffffff07':'#00000007';c.fillRect(0,i*16,w,16)}
  c.translate(1024,1024);c.scale(2048/15,2048/22);c.lineWidth=.04;c.strokeStyle='#eff8cc';
  c.strokeRect(-3.05,-6.7,6.1,13.4);
  for(let s of [-1,1]){
   c.beginPath();c.moveTo(s*2.59,-6.7);c.lineTo(s*2.59,6.7);c.moveTo(0,s*1.98);c.lineTo(0,s*6.7);
   for(let z of [1.98,5.94]){c.moveTo(-3.05,s*z);c.lineTo(3.05,s*z)}
   c.stroke()
  }
 });
 let deck=mesh(scene,new T.PlaneGeometry(15,22),new T.MeshStandardMaterial({map:floor,roughness:.41}));deck.rotation.x=-PI/2;
 for(let i=0;i<4;i++){
  let wall=group(scene);wall.rotation.y=i*PI/2;
  let d=i%2?7.45:10.35,L=i%2?22:15;
  box(wall,ink,0,4,-d,L,.05+8,.22);
  box(wall,0x102645,0,1,-d+.23,L,2,.48);
  for(let j=0;j<3;j++)box(wall,j===2?rail:j===0?ice:gold,0,.38+j*.14,-d+.48,L,.032,.032);
  box(wall,rail,0,2,-d+.51,L,.21,.24);
  for(let j=-5;j<=5;j++){
   let x=j*L/10;
   box(wall,rail,x,4.85,-d+.38,.085,5.7,.22);
   box(wall,night?0x184675:lit(0xffe2a9,2.5),x+.48,4.51,-d+.138,.69,3.91,.05);
   box(wall,j%2?gold:ice,x,3.81,-d+.525,.032,2.92,.032);
   box(wall,rail,x,5.58,-d+.516,L/10,.05,.085);
   if(j%2===0){
    const lamp=group(wall,x,4.6,-d+.875);lamp.rotation.x=.37;
    box(lamp,ink,0,0,0,1.36,.37,.08);
    for(let k=-2;k<=2;k++)box(lamp,white,k*.26,.01,.063,.21,.202,.05);
    halo(lamp,0,.024,.19,3.2,j%4?0x67eaff:0xffbf87,.67);
    let fall=mesh(lamp,new T.PlaneGeometry(2.7,8.4),new T.MeshBasicMaterial({map:glowMap(),color:j%4?0x91eaff:0xffbc87,transparent:true,blending:T.AdditiveBlending,opacity:.22,depthWrite:false}),0,-1.25,.74);
    fall.rotation.x=-.69
   }
  }
  if(i%2===0){
    box(wall,0x0d2339,0,2.89,-d+.68,5,1.4,.14);
    decal(wall,'JERRY   /   03',0,2.91,-d+.77,4.35,1.06,'#84f6ea')
  }else for(let j=-2;j<=2;j++){
   let b=group(wall,j*4.04,2.42,-d+.69);
   box(b,0x0a2b45,0,0,0,3.92,.63,.063);decal(b,j%2?'JERRY':'BADMINTON',0,0,.04,2.43,.56,'#c7fff4')
  }
 }
 box(scene,ink,0,7.85,0,16,.2,22);
 for(let j=-3;j<=3;j++){
  let z=j*3.03;box(scene,rail,0,6.45,z,15,.16,.16);box(scene,rail,0,7.295,z,15,.19,.15);
  for(let k=-7;k<8;k++)rod(scene,rail,v(k,k%2?7.3:6.45,z),v(k+1,k%2?6.45:7.3,z),.042);
  for(let x of [-4.7,0,4.7]){box(scene,white,x,6.31,z,2.41,.05,.14);halo(scene,x,6.26,z,2.6,0xfff4d0,.51)}
 }
 scene.add(new T.HemisphereLight(night?0xc5daff:0xffefd9,0xffbc9c,night?1.16:1.49));
 const sun=new T.DirectionalLight(0xffdfbd,night?2.12:2.64);sun.position.set(-4,7,4);sun.castShadow=true;
 Object.assign(sun.shadow.camera,{left:-6,right:6,top:6,bottom:-6,near:.1,far:23});sun.shadow.camera.updateProjectionMatrix();
 sun.shadow.mapSize.set(2048,2048);sun.shadow.normalBias=.012;sun.shadow.bias=-.00023;scene.add(sun);
 for(const [x,y,z,col,gain] of [[4,3.85,-4,0x62eaff,136],[4,3.85,4,0xff8533,138],[-2,3,0,0xffdeb1,21],[-1,4,-6,0x51c9ff,56]]){
  const l=new T.PointLight(col,gain,11,2);l.position.set(x,y,z);scene.add(l)
 }
 // Tiny suspended particles catch the sidelight.
 let pts=[],seed=251;
 const r=()=>((seed=Math.imul(seed,1664525)+1013904223>>>0)/4294967296);
 for(let i=0;i<1550;i++)pts.push((r()-.5)*14,r()*7,(r()-.5)*19);
 let geo=new T.BufferGeometry();geo.setAttribute('position',new T.Float32BufferAttribute(pts,3));
 const dust=new T.Points(geo,new T.PointsMaterial({size:.026,color:0xffeccb,transparent:true,opacity:.5,map:glowMap(),depthWrite:false,blending:T.AdditiveBlending}));
 scene.add(dust);return dust
}
export function court(scene,{night=true}={}){
 let dust=stadium(scene,night);
 const m=group(scene),tape=lit(0xffdf67,1.65),netMap=canvasMap(64,64,c=>{
  c.fillStyle='#07132635';c.fillRect(0,0,64,64);
  c.fillStyle='#102539';c.fillRect(0,0,8,64);c.fillRect(0,0,64,8);c.fillStyle='#4c6270';c.fillRect(0,0,1,64)
 });
 netMap.wrapS=netMap.wrapT=T.RepeatWrapping;netMap.repeat.set(158,20);
 const net=mesh(m,new T.PlaneGeometry(6.10,.75,112,8),new T.MeshStandardMaterial({map:netMap,transparent:true,depthWrite:false,side:T.DoubleSide}),0,-.375,0);
 net.castShadow=false;const base=net.geometry.attributes.position.array.slice();
 const ribbon=box(m,0xfff4dc,0,-.016,0,6.14,.045,.024);
 box(m,0x102639,0,-.75,0,6.11,.014,.014);
 const post=0x163049,metal=mat(0x86a6b7,{metalness:.43,roughness:.36});
 const rings=[];
 for(let s of [-1,1]){
  let x=s*3.05;
  box(scene,post,x,.082,0,.52,.164,.51);
  box(scene,0xff9c20,x,.176,0,.32,.034,.28);
  rod(scene,post,v(x,.13,0),v(x,1.23,0),.072);
  rod(scene,metal,v(x,1.23,0),v(x,2.01,0),.051);
  box(scene,post,x,1.613,.079,.148,.827,.07);
  for(let i=0;i<17;i++)box(scene,i%2?metal:0xfff5de,x+.015,1.2+i*.05,.116,i%2?.071:.12,.009,.009);
  let collar=group(m,x,0,0);
  rod(collar,post,v(0,-.097,0),v(0,.079,0),.099);
  for(let y of [-.061,.035])rod(collar,tape,v(0,y,0),v(0,y+.024,0),.104);
  box(collar,tape,0,0,.131,.19,.032,.025);
  rings.push(halo(collar,0,0,.145,.89,0xffac13,.83));
 }
 const pulse=box(m,tape,0,.008,0,6.1,.023,.034);
 const flare=halo(m,0,.03,0,1.84,0xffa911,0);
 let pLight=new T.PointLight(0xffa31d,0,2.3);m.add(pLight);
 function update(t,height,boost=0,wave=0){
  dust.position.y=.12*Math.sin(.57*t);dust.rotation.y=t*.016;
  m.position.y=height;pulse.visible=boost>.015;pulse.scale.y=.012+boost*.036;
  ribbon.material=boost>.4?tape:mat(0xfff4dc);
  rings.forEach(a=>a.material.opacity=.28+boost*.69);
  flare.position.x=-3+6*wave;flare.material.opacity=boost*.77;
  pLight.position.set(flare.position.x,.05,0);pLight.intensity=boost*3.3;
  let p=net.geometry.attributes.position;
  for(let i=0;i<p.count;i++){const x=base[3*i],y=base[3*i+1];p.setZ(i,Math.sin(x*6-t*22)*boost*.052*(.36-y)*Math.cos(x*.51))}
  p.needsUpdate=true
 }
 return {update,bar:m,post:s=>v(3.05*s,m.position.y,.13)}
}
export function shuttle(scene){
 const root=group(scene),body=group(root),tip=0xffedc4;
 // Centre of cork is at the local origin. The crown extends behind the velocity.
 oval(body,tip,0,0,0,.015,.017,.015);rod(body,0x18283d,v(0,-.015,0),v(0,-.006,0),.0157);
 rod(body,0xffc427,v(0,-.012,0),v(0,-.009,0),.0159);
 for(let i=0;i<16;i++){
  const f=group(body);f.rotation.y=i*PI/8;
  const leaf=group(f,0,-.052,.025);leaf.rotation.x=-.31;leaf.rotation.y=.27;
  oval(leaf,0xfff3d5,0,0,0,.0079,.025,.00155);
  rod(f,0xdcbf8a,v(0,-.012,.012),v(0,-.071,.032),.00095)
 }
 for(let [y,r] of [[-.032,.0186],[-.04,.0213]])hoop(group(body,0,y,0),0xead8ae,0,0,0,r,r,.0012).rotation.x=PI/2;
 return {root,body}
}

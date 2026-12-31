// Procedural finishes. Textures are generated once per page and share stable UVs.
import {T,canvasMap,mesh,oval,PI,clamp} from './shapes3d.js';
const finishes=new Map();
function cache(key,create){
 if(!finishes.has(key))finishes.set(key,create());
 return finishes.get(key)
}
const gaussian=(x,y)=>Math.exp(-x*x-y*y);
export function complexion(parent){
 // One continuous cheek surface. Shade in object space so pigment follows the pose.
 const geometry=new T.SphereGeometry(1,112,84),p=geometry.attributes.position,colors=[];
 for(let i=0;i<p.count;i++){
   let x=p.getX(i),y=p.getY(i),z=p.getZ(i),u=Math.abs(x);
   const cheek=gaussian((u-.55)/.25,(y+.37)/.21)*Math.max(0,z);
   const lid=gaussian((u-.4)/.35,(y-.12)/.27)*Math.max(0,z);
   const chin=gaussian(x/.57,(y+.57)/.39)*Math.max(0,z);
   p.setXYZ(i,x*(.329+.014*gaussian(0,(y+.33)/.36)),y*.33-.002,z*.302+.017*cheek+.024*chin-.009*lid);
   const c=new T.Color(0xffb48d).lerp(new T.Color(0xfc786e),clamp(cheek*1.04))
     .lerp(new T.Color(0xc56755),clamp(.47*lid+.21*Math.max(0,-y)));
   colors.push(c.r,c.g,c.b)
 }
 geometry.setAttribute('color',new T.Float32BufferAttribute(colors,3));geometry.computeVertexNormals();
 const m=new T.MeshStandardMaterial({vertexColors:true,roughness:.73,emissive:0x591f18,emissiveIntensity:.19});
 return mesh(parent,geometry,m)
}
function knit(){
 return cache('weave',()=>{
  const map=canvasMap(256,256,(ctx,w,h)=>{
   ctx.fillStyle='#606060';ctx.fillRect(0,0,w,h);ctx.lineWidth=2.8;
   for(let j=-1;j<=32;j++)for(let i=-1;i<=32;i++){
    let x=8*i+4*(j&1),y=8*j;
    ctx.beginPath();ctx.moveTo(x-3,y-3);ctx.lineTo(x,y+3);ctx.lineTo(x+3,y-3);
    ctx.strokeStyle=i%4?'#aaa':'#bbb';ctx.stroke()
   }
  });
  map.wrapS=map.wrapT=T.RepeatWrapping;map.colorSpace=T.NoColorSpace;map.repeat.set(5,2);
  return map
 })
}
export function fabric(color){
 return cache('cloth'+color,()=>new T.MeshPhysicalMaterial({color,roughness:.83,
    bumpMap:knit(),bumpScale:.00052,sheen:.54,sheenRoughness:.69,sheenColor:new T.Color(color).lerp(new T.Color(0xffffff),.31)}))
}
export function jersey(o,orange){
 // Lathe with soft tension folds above the hem and over the shoulders.
 const n=168,m=132,pos=[],uv=[],cols=[],idx=[];
 const profile=[[0,.179],[.04,.19],[.102,.175],[.28,.19],[.36,.22],[.409,.212],[.465,.146],[.481,.098]];
 for(let j=0;j<=m;j++){
  let y=.481*j/m,k=1;while(k<profile.length-1&&profile[k][0]<y)k++;
  const [a,r]=profile[k-1],[b,s]=profile[k],base=r+(s-r)*(y-a)/(b-a);
  for(let i=0;i<=n;i++){
   let u=i/n,theta=2*PI*(u-.5),x=Math.sin(theta),z=Math.cos(theta);
   let fold=.005*Math.sin(96*y+4*x-1.5*z)*gaussian(0,(y-.085)/.052)+.004*Math.cos(14*theta+y*13)*x*x;
   const rad=base+fold,band=y+.042*Math.abs(x)+.02*x;
   pos.push(x*rad,y,z*rad*.699);uv.push(u,j/m);
   const c=new T.Color(orange?0xf45816:0x008c98);
   if(band>.418||Math.abs(x)>.9)c.lerp(new T.Color(orange?0x8b1721:0x062549),.61);
   if(band<.205)c.lerp(new T.Color(orange?0x982332:0x062756),.6*(1-band/.205));
   c.lerp(new T.Color(orange?0xffbf63:0x5dffe5),.82*gaussian((band-.392)/.006,0));
   if(band<.36)c.multiplyScalar(.96+.044*Math.cos(band*163));
   c.multiplyScalar(1+fold*16);cols.push(c.r,c.g,c.b);
   if(i&&j){const h=j*(n+1)+i;idx.push(h-n-2,h-n-1,h,h-n-2,h,h-1)}
  }
 }
 const geo=new T.BufferGeometry();
 for(const [name,list,size] of [['position',pos,3],['uv',uv,2],['color',cols,3]])geo.setAttribute(name,new T.Float32BufferAttribute(list,size));
 geo.setIndex(idx);geo.computeVertexNormals();
 const mtl=fabric(0xffffff).clone();mtl.vertexColors=true;mtl.sheen=.27;return mesh(o,geo,mtl)
}
export function locks(orange){
 return cache('hair'+orange,()=>{
  const strands=canvasMap(512,256,(c,w,h)=>{
   c.fillStyle='#b9b9b9';c.fillRect(0,0,w,h);
   for(let i=0;i<328;i++){
    let x=(i*91.89)%w;
    c.lineWidth=.6+1.6*(.5+.5*Math.sin(i*31));
    c.strokeStyle=i%3?'rgba(42,32,53,.33)':'rgba(255,244,231,.64)';
    c.beginPath();c.moveTo(x,0);c.bezierCurveTo(x+5,78,x-3,133,x+1,h);c.stroke()
   }
  });
  strands.wrapS=T.RepeatWrapping;
  return new T.MeshPhysicalMaterial({map:strands,color:orange?0xb55230:0x353350,roughness:.48,
   side:T.DoubleSide,bumpMap:strands,bumpScale:.00015,sheen:.31,sheenRoughness:.48,sheenColor:orange?0xff9550:0x6c85cd})
 })
}
export function iris(parent){
 const map=cache('hazel',()=>canvasMap(384,384,(c,w,h)=>{
  c.translate(192,192);
  let g=c.createRadialGradient(0,0,0,0,0,192);
  for(const [u,col] of [[0,'#0f0b1a'],[.545,'#100e23'],[.58,'#683624'],[.725,'#c57332'],[.875,'#784029'],[.93,'#321e25'],[1,'#1c1121']])g.addColorStop(u,col);
  c.fillStyle=g;c.fillRect(-192,-192,384,384);
  for(let i=0;i<185;i++){
   c.rotate(PI*2/185);c.fillStyle=i%3?'rgba(45,8,3,.3)':'rgba(255,209,99,.48)';c.fillRect(109+11*Math.sin(i*17),0,44+13*Math.sin(i*6),1.6)
  }
  const l=c.createLinearGradient(0,-165,0,160);l.addColorStop(0,'rgba(9,8,30,.69)');l.addColorStop(1,'rgba(10,6,20,0)');
  c.fillStyle=l;c.fillRect(-194,-194,388,388)
 }));
 const geo=new T.SphereGeometry(1,48,32),uv=geo.attributes.uv,p=geo.attributes.position;
 for(let i=0;i<p.count;i++)uv.setXY(i,.5+.5*p.getX(i),.5+.5*p.getY(i));
 const eye=mesh(parent,geo,new T.MeshStandardMaterial({map,roughness:.67}),0,0,.045);
 eye.scale.set(.051,.065,.019);eye.castShadow=false;
 return eye
}

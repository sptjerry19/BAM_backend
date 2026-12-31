// Metres, Y up. Model front is +Z. No procedural randomness between frames.
import * as T from './three.module.min.js';
export {T};
export const v=(x=0,y=0,z=0)=>new T.Vector3(x,y,z), PI=Math.PI, clamp=x=>Math.max(0,Math.min(1,x)), ease=x=>(x=clamp(x),x*x*(3-2*x)), step=(a,b,t)=>ease((t-a)/(b-a));
export const up=v(0,1,0), front=v(0,0,1), mix=(a,b,f)=>a+(b-a)*f;
export function keyed(t,rows){
 let j=1;while(j<rows.length-1&&t>rows[j][0])j++;
 let a=rows[j-1],b=rows[j];return a.slice(1).map((x,k)=>mix(x,b[k+1],step(a[0],b[0],t)))
}
const mats=new Map();
export function mat(c,p={}){
 if(c?.isMaterial)return c;
 let key=JSON.stringify([c,p]);if(!mats.has(key))mats.set(key,new T.MeshStandardMaterial({color:c,roughness:.61,...p}));return mats.get(key)
}
export const lit=(color,gain=1)=>new T.MeshBasicMaterial({color:new T.Color(color).multiplyScalar(gain)});
export function group(o,x=0,y=0,z=0){const a=new T.Group();o.add(a);a.position.set(x,y,z);return a}
export function mesh(o,geo,m,x=0,y=0,z=0){
 let a=new T.Mesh(geo,mat(m));a.castShadow=a.receiveShadow=!a.material.isMeshBasicMaterial;o.add(a);a.position.set(x,y,z);return a
}
const sphere=new T.SphereGeometry(1,36,24),cube=new T.BoxGeometry(),cyl=new T.CylinderGeometry(1,1,1,20);
export function oval(o,m,x,y,z,w,h,d){let a=mesh(o,sphere,m,x,y,z);a.scale.set(w,h,d);return a}
export function box(o,m,x,y,z,w,h,d){let a=mesh(o,cube,m,x,y,z);a.scale.set(w,h,d);return a}
export function span(a,A,B,r=1){
 const dir=B.clone().sub(A);a.position.copy(A).lerp(B,.5);a.scale.set(r,Math.max(.0001,dir.length()),r);a.quaternion.setFromUnitVectors(up,dir.normalize());return a
}
export function rod(o,m,A,B,r){return span(mesh(o,cyl,m),A,B,r)}
export function tube(o,m,pts,r,closed=false){
 const curve=new T.CatmullRomCurve3(pts.map(p=>p.isVector3?p:v(...p)),closed);
 return mesh(o,new T.TubeGeometry(curve,Math.max(16,pts.length*4),r,10,closed),m)
}
export function hoop(o,m,x,y,z,rx,ry,r){
 let p=Array.from({length:40},(_,i)=>[x+rx*Math.cos(i*PI/20),y+ry*Math.sin(i*PI/20),z]);return tube(o,m,p,r,true)
}
export function revolve(o,m,profile,zScale=1){
 let a=mesh(o,new T.LatheGeometry(profile.map(([y,x])=>new T.Vector2(x,y)),40),m);a.scale.z=zScale;return a
}
export function canvasMap(w,h,paint){
 let c=document.createElement('canvas');c.width=w;c.height=h;paint(c.getContext('2d'),w,h);
 let tex=new T.CanvasTexture(c);tex.colorSpace=T.SRGBColorSpace;tex.anisotropy=8;return tex
}
export function glowMap(){
 return canvasMap(128,128,c=>{let a=c.createRadialGradient(64,64,0,64,64,64);for(let [p,s] of [[0,1],[.1,.66],[.32,.22],[.6,.07],[1,0]])a.addColorStop(p,'rgba(255,255,255,'+s+')');c.fillStyle=a;c.fillRect(0,0,128,128)})
}
let glow;
export function halo(o,x,y,z,size,color,opacity){
 const a=new T.Sprite(new T.SpriteMaterial({map:glow??=glowMap(),color,opacity,transparent:true,blending:T.AdditiveBlending,depthWrite:false}));
 a.position.set(x,y,z);a.scale.setScalar(size);o.add(a);return a
}
export function decal(o,txt,x,y,z,w,h,col='#fff4ce',bg=null){
 let map=canvasMap(1024,256,(c,W,H)=>{if(bg){c.fillStyle=bg;c.fillRect(0,0,W,H)}c.font='900 186px BVP';c.textAlign='center';c.textBaseline='middle';c.fillStyle=col;c.fillText(txt,512,142,975)});
 let a=mesh(o,new T.PlaneGeometry(w,h),new T.MeshBasicMaterial({map,transparent:true,depthWrite:false}),x,y,z);return a
}
export function perp(dir,hint){return hint.clone().addScaledVector(dir,-dir.dot(hint)).normalize()}
export function solveJoint(A,B,hint,l1,l2){
 let d=B.clone().sub(A),r=Math.max(1e-5,d.length());d.normalize();
 let x=(l1*l1-l2*l2+r*r)/(2*r);
 return A.clone().addScaledVector(d,x).addScaledVector(perp(d,hint),Math.sqrt(Math.max(0,l1*l1-x*x)))
}

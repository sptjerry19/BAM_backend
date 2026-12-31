import {T,PI,v,group,lit,mesh,mat,halo,glowMap,up,clamp,step,mix} from './shapes3d.js';
import {player} from './players3d.js';
import {court,shuttle} from './arena3d.js';
export {T,v,step,mix,clamp,PI};
export {player,pose} from './players3d.js';
export {court,shuttle} from './arena3d.js';
// Quadratic drag integrated with uniform substeps. Interpolate precomputed samples for retiming.
export function flight(origin,velocity,{drag=.21,gravity=9.81,duration=1.25}={}){
 let p=origin.clone(),vel=velocity.clone(),points=[p.clone()],dt=1/480;
 for(let i=0;i<Math.ceil(duration/dt);i++){
  const mid=vel.clone().multiplyScalar(1/(1+drag*vel.length()*dt*.5));mid.y-=gravity*dt*.5;
  p.addScaledVector(mid,dt);points.push(p.clone());
  vel.addScaledVector(mid,-drag*mid.length()*dt);vel.y-=gravity*dt
 }
 return sec=>{let f=clamp(sec/((points.length-1)*dt))*(points.length-1),i=Math.min(points.length-2,Math.floor(f));
  return {p:points[i].clone().lerp(points[i+1],f-i),dir:points[i+1].clone().sub(points[i]).normalize()}}
}
export function createStage({night=true,jerry={},friend={},quality=1}={}){
 window.JERRY_CINEMA=true;
 const scene=new T.Scene(),cam=new T.PerspectiveCamera(39,16/9,.025,50),arena=court(scene,{night});
 const J=player(scene,{z:-3.22,...jerry}),B=player(scene,{orange:true,z:3.24,yaw:PI,...friend}),bird=shuttle(scene);
 const gl=new T.WebGLRenderer({antialias:false,preserveDrawingBuffer:true,alpha:false,powerPreference:'high-performance'});
 gl.shadowMap.enabled=true;gl.shadowMap.type=T.PCFSoftShadowMap;
 const rt=new T.WebGLRenderTarget(16,16,{samples:Math.min(4,gl.capabilities.maxSamples),depthBuffer:true,type:gl.extensions.has('EXT_color_buffer_float')?T.HalfFloatType:T.UnsignedByteType});
 rt.depthTexture=new T.DepthTexture(16,16,T.UnsignedIntType);
 const post=new T.Scene(),ortho=new T.OrthographicCamera(-1,1,1,-1,0,1);
 const uniforms={rgb:{value:rt.texture},depth:{value:rt.depthTexture},px:{value:new T.Vector2()},lens:{value:new T.Vector2()},vignette:{value:.22}};
 const shader=new T.ShaderMaterial({uniforms,depthTest:false,depthWrite:false,
 vertexShader:'varying vec2 tc;void main(){tc=uv;gl_Position=vec4(position.xy,0.0,1.0);}',
 fragmentShader:`varying vec2 tc;
 uniform sampler2D rgb,depth;
 uniform vec2 px,lens;
 uniform float vignette;
 float dist(vec2 p){return 1.25/(50.-49.975*texture2D(depth,p).r);}
 void main(){
  float z=dist(tc);float blur=min(14.,lens.y*abs(z-lens.x)/max(.1,z));
  vec3 c=texture2D(rgb,tc).rgb;
  vec3 col=c;float sum=1.;vec3 bloom=vec3(0.);
  vec2 dir=vec2(1.,0.);mat2 spin=mat2(-.73737,.67549,-.67549,-.73737);
  for(int i=0;i<18;i++){
   dir=spin*dir;vec2 delta=px*dir*sqrt((float(i)+.4)/18.);
   vec2 pt=tc+delta*blur;float zz=dist(pt);
   float w=step(z*.77,zz);
   col+=w*texture2D(rgb,pt).rgb;sum+=w;
   bloom+=max(texture2D(rgb,tc+delta*26.).rgb-1.,0.);
  }
  c=col/sum+bloom*.014;
  vec2 uv=tc-.5;c*=1.03-vignette*dot(uv,uv)*2.52;
  c=c*(2.14*c+.045)/(c*(2.07*c+.61)+.155);
  c=mix(vec3(dot(c,vec3(.24,.63,.13))),c,1.08);
  c=pow(max(c,0.),vec3(.47));gl_FragColor=vec4(c,1.);
 }`});
 post.add(new T.Mesh(new T.PlaneGeometry(2,2),shader));
 const sparks=[],glint=halo(scene,0,0,0,1.18,0xffcf42,0);
 const tail=[];
 for(let i=0;i<24;i++){
  const s=halo(scene,0,0,0,.13,0xffb328,.24);tail.push(s);
  let a=mesh(scene,new T.SphereGeometry(1,6,5),lit(i%3?0xffa82a:0xfff7b1,4));sparks.push(a)
 }
 const fill=new T.PointLight(0xffae3a,0,1.85);scene.add(fill);
 function impact(point,q){
  let f=clamp(q/.39);glint.position.copy(point);glint.material.opacity=q<0?0:1-step(0,.22,q);
  glint.scale.set(2.35,.87,1).multiplyScalar(.75+f);fill.position.copy(point);fill.intensity=glint.material.opacity*6;
  sparks.forEach((a,i)=>{
   a.visible=q>=0&&q<.39;if(!a.visible)return;
   let d=v(Math.cos(4.5*i),Math.sin(4.5*i),Math.sin(1.71*i)).normalize();
   a.position.copy(point).addScaledVector(d,(.066+f*(.3+.5*Math.abs(Math.cos(i*44)))));a.position.y-=.125*f*f;
   a.quaternion.setFromUnitVectors(up,d);a.scale.set(.006,.057,.006).multiplyScalar(1-f)
  })
 }
 function shuttleAt(sample,sec,scale=1,trail=0){
  let {p,dir}=sample(sec);bird.root.visible=true;bird.root.position.copy(p);
  bird.root.quaternion.setFromUnitVectors(up,dir);bird.body.rotation.y=sec*63;
  bird.root.scale.setScalar(scale);
  tail.forEach((a,i)=>{a.visible=trail>0;if(!a.visible)return;
   a.position.copy(sample(Math.max(0,sec-i*.0014)).p);a.material.opacity=trail*(1-i/24)*.30;
   a.scale.setScalar(scale*(.115-i*.002))});
  return p
 }
 const contact=(who)=>{who.move(0,0);return who.sweet()};
 const left=contact(J),right=contact(B);
 const fogCanvas=document.createElement('canvas'),portraitCtx=fogCanvas.getContext('2d');
 fogCanvas.width=1080;fogCanvas.height=1920;
 // Blend a short physical exposure only within one shot. Captions render once afterwards.
 let weight=1;
 function expose(frame,t,{samples=5,angle=110,fps=24}={}){
  if(samples<2||angle<=0)return frame(t);
  try{
   const dt=angle/(360*fps);
   for(let i=0;i<samples;i++){
    weight=1/(i+1);
    frame(t+dt*((i+.5)/samples-.5))
   }
  }finally{weight=1}
 }
 function render(ctx,view){
  const portrait=window.JERRY_PORTRAIT||ctx.canvas.height>ctx.canvas.width;
  const dest=window.JERRY_PORTRAIT?portraitCtx:ctx;
  const {width:w,height:h}=dest.canvas;
  let {eye,aim,fov=37,focus,aperture=5,roll=0}=portrait?{...view,...view.vertical}:view;
  cam.position.copy(eye);cam.up.set(0,1,0);cam.lookAt(aim);cam.rotateZ(roll);cam.aspect=w/h;cam.fov=fov;
  cam.updateProjectionMatrix();cam.updateMatrixWorld();
  uniforms.lens.value.set(focus?.isVector3?-focus.clone().applyMatrix4(cam.matrixWorldInverse).z:focus??eye.distanceTo(aim),aperture);
  if(rt.width!==Math.round(w*quality)||rt.height!==Math.round(h*quality)){
   gl.setSize(w,h,false);rt.setSize(Math.round(w*quality),Math.round(h*quality));uniforms.px.value.set(1/w,1/h)
  }
  if(gl.getContext().isContextLost())throw Error('3D context lost');
  gl.setRenderTarget(rt);gl.render(scene,cam);gl.setRenderTarget(null);gl.render(post,ortho);
  dest.save();dest.globalAlpha=weight;dest.drawImage(gl.domElement,0,0,w,h);dest.restore();if(window.JERRY_PORTRAIT)window.JERRY_3D_FRAME=dest.canvas;
  return dest
 }
 function reset(){bird.root.visible=false;tail.forEach(a=>a.visible=false);impact(v(),-1)}
 return {scene,cam,expose,arena,J,B,bird,impact,shuttleAt,left,right,render,reset,dispose(){gl.dispose();rt.dispose()}}
}

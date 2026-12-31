import {v,clamp,step} from './shapes3d.js';
// Shape-preserving Hermite. Non-uniform spacing, no overshoot, no stop at a passing key.
export function spline(rows){
 const slopes=rows.slice(1).map((b,i)=>b.slice(1).map((x,k)=>(x-rows[i][k+1])/(b[0]-rows[i][0])));
 const tangent=rows.map((row,i)=>row.slice(1).map((_,k)=>{
  if(i===0||i===rows.length-1)return 0;
  const a=slopes[i-1][k],b=slopes[i][k];if(a*b<=0)return 0;
  const l=row[0]-rows[i-1][0],r=rows[i+1][0]-row[0];
  return 3*(l+r)/((2*r+l)/a+(r+2*l)/b)
 }));
 return t=>{
  let i=0;while(i<rows.length-2&&t>rows[i+1][0])i++;
  const a=rows[i],b=rows[i+1],d=b[0]-a[0],u=clamp((t-a[0])/d),w=1-u;
  return a.slice(1).map((x,k)=>x+u*u*(3-2*u)*(b[k+1]-x)+d*u*w*(w*tangent[i][k]-u*tangent[i+1][k]))
 }
}
// Body loading, hip leads shoulders. q=0 is the string-bed contact time.
// Rise 32 cm, landing ~0.22 s after contact. The crouch absorbs downward speed.
const torso=spline([
 [-1.6,.042,-.07,.06,-.045,.005,0,0],
 [-1,.081,-.23,.13,-.13,-.032,-.025,-.052],
 [-.65,.148,-.59,.22,-.28,-.074,-.066,-.12],
 [-.49,.211,-.82,.29,-.35,-.085,-.084,-.142],
 [-.37,.158,-.93,.16,-.42,-.077,-.078,-.137],
 [-.285,0,-1.04,-.08,-.48,-.058,-.06,-.112],
 [-.16,0,-.94,-.24,-.51,-.017,-.044,-.039],
 [-.065,0,-.59,-.13,-.38,.041,-.018,.038],
 [0,0,-.088,.087,-.26,.112,0,.081],
 [.088,0,.523,.306,-.083,.163,.026,.141],
 [.215,0,.733,.427,.038,.106,.062,.216],
 [.31,.189,.642,.51,.016,.055,.079,.255],
 [.391,.221,.48,.46,-.012,.006,.082,.246],
 [.57,.118,.221,.231,-.077,-.044,.032,.183],
 [.74,.066,.055,.118,-.073,-.039,-.027,.136],
 [1,.083,-.115,.142,-.065,.014,-.018,.042],
 [1.24,.044,-.024,.071,-.021,0,0,0]]);
// Accelerate through contact, unwind forearm and let the racket trail the wrist.
const wrist=spline([
 [-1.7,-.407,1.056,.361,-.66,.53,.49],[-.82,-.446,1.21,.267,-.79,.492,.24],
 [-.51,-.513,1.36,-.26,-.68,.59,-.25],[-.24,-.487,1.55,-.35,-.43,-.31,-.9],
 [-.142,-.58,1.684,-.241,-.65,.044,-.72],[-.072,-.54,1.80,-.052,-.5,.75,-.43],
 [-.029,-.461,1.91,.081,-.227,.976,-.141],[0,-.399,1.908,.224,-.032,.975,.213],
 [.035,-.332,1.8,.415,.17,.688,.714],[.091,-.224,1.519,.578,.41,-.024,.924],
 [.223,.135,1.05,.571,.776,-.528,.346],[.34,.19,.89,.477,.83,-.548,.13],
 [.54,-.037,.811,.483,.573,-.59,.45],[.876,-.454,.987,.35,-.56,.34,.69],
 [1.31,-.433,.892,.281,-.69,.045,.63]]);
const guide=spline([[-1.6,.396,1.017,.301],[-.84,.34,1.277,.412],[-.49,.236,1.511,.416],[-.26,.231,1.807,.312],[-.124,.364,1.586,.289],[0,.47,1.155,.191],[.171,.478,.914,-.138],[.377,.422,.949,-.21],[.69,.34,1.109,.266],[1.31,.378,1.054,.31]]);
const drag=spline([[-.58,0],[-.354,.048],[-.21,-.078],[-.08,.008],[.089,-.046],[.23,-.019],[.352,.086],[.492,-.036],[.658,.018],[.82,0]]);
export const lift=q=>Math.max(0,.319-4.905*(q+.03)**2);
export function pose(q,t){
 let [bend,twist,lean,head,bank,x,z]=torso(q);
 const rest=step(1,1.4,Math.abs(q)),breath=Math.sin(t*3.75)*rest;
 const [hx,hy,hz,ax,ay,az]=wrist(q),hand=v(hx,hy-bend+.011*breath,hz),free=v(...guide(q));
 bend+=.006*breath;free.y+=.012*breath-bend;
 return {jump:lift(q),bend,twist:twist+.018*breath,lean,head,bank,x:x+.013*rest*Math.sin(t*2.66),z,
  bounce:drag(q)[0],hand,free,racket:v(ax,ay,az).normalize()}
}
// World-space anchors: feet exchange leads in the air. Recover one foot at a time.
export function stride(q,s,j,x,z){
 const air=clamp(j/.319),flip=step(-.27,.211,q);
 const recover=s<0?step(.68,.936,q):step(.473,.682,q);
 const liftOff=4*recover*(1-recover),progress=flip*(1-recover);
 const footX=s*(.235+.045*progress),footZ=s*.144+(.26-s*.318)*progress;
 const fold=air*(s<0?.163:.088);
 return {ankle:v(footX-x,.111+fold+.067*liftOff,footZ-z-air*(s<0?.286:.072)),
  pitch:air*(s<0?.91:.46)+liftOff*.19,yaw:s*.239-.246*progress}
}
// Continuous speed ramp from full wind-up into a short retimed contact.
export function playback(q){
 const ramp=(x,w)=>x<0?0:x<w?x*x/(2*w):x-w/2;
 const f=x=>.88*x-.49*ramp(x+.135,.178)+.47*ramp(x-.166,.222);
 return f(q)-f(0)
}
export function lid(t,at){
 return step(at-.065,at,t)*(1-step(at+.009,at+.105,t))
}

// World units are design pixels and seconds. Positive y is down. Track before the camera transform.
export const sat=x=>Math.max(0,Math.min(1,x)),lerp=(a,b,q)=>a+(b-a)*q;
export function ease(t,a,b){const u=sat((t-a)/(b-a));return u*u*(3-2*u)}
export function pulse(t,d){return (t<0||t>d)?0:Math.sin(Math.PI*t/d)}
export function jump(t,flight,h){
 const u=sat(t/flight);
 return {rise:4*h*u*(1-u),landing:pulse(t-flight,.145),load:ease(t,-.17,-.055)*(1-ease(t,-.055,0))};
}
export function flight(a,b,age,d,drag=2.6,gravity=1350){
 const t=sat(age/d)*d, f=(1-Math.exp(-drag*t))/(1-Math.exp(-drag*d));
 const vx=(b[0]-a[0])*drag*Math.exp(-drag*t)/(1-Math.exp(-drag*d));
 const vy=(b[1]-a[1])/d+gravity*(t-.5*d);
 return [lerp(a[0],b[0],f),lerp(a[1],b[1],t/d)+.5*gravity*t*(t-d),Math.atan2(-vx,vy)]
}
export function stride(t,period=.36,step=108){
 const leg=u=>{const q=(u%1+1)%1;
 return q<.5?[step*(.5-2*q),0]:[step*(ease(q,.5,1)-.5),-67*Math.sin(2*Math.PI*(q-.5))]};
 const [x,y]=leg(t/period),[b,c]=leg(t/period+.5);
 return {fl:x+28,fr:b-28,footL:y,footR:c,feet:28,drop:7*Math.cos(t*4*Math.PI/period),speed:2*step/period};
}
export function arm(x,y,u,v,gesture='fist'){return [x,y,u,v,null,1,gesture,true]}
export function anchor(x,y,z,pose,hand=0){
 const [a,b,,,r=0,k=1]=pose.arms[hand];
 return {wrist:[x+z*a,y+z*b],strings:[x+z*(a+Math.sin(r)*211*k),y+z*(b-Math.cos(r)*211*k)]}
}

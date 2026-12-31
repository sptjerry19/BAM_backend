import { READY, STAND, EX, keys, sweet } from './engine.js';
export const emotion={
  doubt:{...EX.cocky,bt:.35,lid:.46,m:'flat'}, lost:{...EX.worry,look:[-.7,.35]},
  stunned:{...EX.shock,m:'flat',tiny:1}, awkward:{...EX.worry,m:'smile',look:[-.6,.2]},
  panic:{...EX.shock,m:'yell',bt:.75}, spent:{...EX.sad,lid:.68,m:'o',look:[0,.8]},
  relief:{...EX.smile,lid:.88}, helpless:{...EX.dead,bt:.8,m:'frown'},
  idea:{...EX.cocky,b:.48,look:[.8,-.75]}
};
const low={...READY,hip:[0,-3.08],fn:[-1.55,0],ff:[1.55,0],lean:.32};
const reach={...low,hip:[.62,-2.55],fn:[-2.1,0],ff:[2.93,0],lean:.62,hn:[4,-2.75],hf:[-.85,-4.2],rk:1.86};
const hop={...READY,hip:[0,-3.97],fn:[-1.44,-.31],ff:[1.44,-.31]};
const yieldPose={...STAND,lean:-.16,hip:[-.42,-3.67],fn:[-1.44,0],ff:[.84,0],hf:[1.88,-6.63],hn:[-.87,-4],rk:-.87};
const down={...low,hip:[-.15,-1.45],lean:.82,fn:[-2.4,0],ff:[2.6,0],hn:[3.25,-1.6],hf:[3.5,-.5],rk:1.96};
export const splitStep=q=>keys(q,[[-.28,READY],[-.18,low],[-.09,hop],[0,low],[.21,READY]]);
export const rescue=q=>keys(q,[[-.55,READY],[-.33,low],[0,reach],[.07,reach],[.37,low],[.74,READY]]);
export const giveWay=q=>keys(q,[[-.32,READY],[0,yieldPose],[.48,yieldPose],[.84,READY]]);
export const recover=q=>keys(q,[[-.38,reach],[0,down],[.25,down],[.75,low],[1.16,READY]]);
export const runStep=q=>{
  const half=(q%1+1)%1;
  const near={...low,fn:[1.68,0],ff:[-1.85,-.64],tf:.64,hn:[1,-4.48],hf:[2.3,-5.1]};
  const far={...low,ff:[1.68,0],fn:[-1.85,-.64],tn:.64,hn:[2.3,-5.1],hf:[1,-4.48]};
  return keys(half,[[0,near],[.25,hop],[.5,far],[.75,hop],[1,near]]);
};
export function contact(x,y,h,pose,flip=false){return sweet(x,y,h,pose(0),flip)}
export function shotTime(seconds){return Math.round(seconds*24)/24}

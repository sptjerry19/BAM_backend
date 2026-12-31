import {g,W,H,WIDE,YEL,INK,L,fig,STAND,EX,pal,gymSide,shuttle,fit,text,rays,vignette} from './kit.js';
const key=new URLSearchParams(location.search).get('cover');
const art=(await (await fetch('covers.json')).json())[key];
window.render=()=>{
  g.setTransform(1,0,0,1,0,0);
  const P=pal(art.night);
  gymSide(g,P,320,H*.82,1.5,{k:art.night});
  g.fillStyle='rgba(4,22,36,.40)';g.fillRect(0,0,W,H);
  const x=WIDE?475:317,y=WIDE?351:1120;
  rays(g,x,y,YEL,.32,.6,14,1460);
  fig(art.who,WIDE?1460:740,WIDE?2500:2820,WIDE?2410:2220,STAND,
    {...EX[art.face],look:[.8,WIDE?-.25:.32]},{flip:true,racket:false,ol:.038},{...L(P),rimW:14});
  for(let j=0;j<art.count;j++){
    const u=j-(art.count-1)/2;
    shuttle(g,x+u*(WIDE?204:124),y+40*Math.abs(u),-.45+u*.28,
      (WIDE?174:106)/Math.sqrt(art.count),{glow:1});
  }
  vignette(g,P.shade,.33);
  art.copy.filter(Boolean).forEach((s,j)=>{
    const baseline=(WIDE?737:309)+(WIDE?176:137)*j;
    text(s,WIDE?514:521,baseline,fit(s,WIDE?154:130,WIDE?906:856),j?YEL:'#FFF8E4',{st:25,sc:INK});
  });
};
window.render();window.READY=true;

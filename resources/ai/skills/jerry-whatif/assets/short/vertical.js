// Direction per source shot ID. Return true from custom() for fully redrawn action.
export const framing = {
  // B1:{mode:'duo',left:530,right:1390}, B2:{mode:'focus',x:780},
  // c1:{mode:'card',rows:['DÒNG MỘT','DÒNG HAI']}, B3:{mode:'wide'}
};
export const captions = {}; // id: [[spoken syllables,'*key* text'], ...]
export function custom(id,t,u,canvas,K){return false}
export function portrait(id,t,u,canvas,K,view,cx){
  if(custom(id,t,u,canvas,K)) return;
  const {g,text,fit,INK,YEL}=K;
  if(view.mode==='custom')throw Error('Missing custom drawing for '+id);
  if(view.mode==='card'){
    const P=K.pal(1); K.gymEnd(g,P,{k:1}); K.vignette(g,P.shade,.6);
    K.shuttle(g,540,1080,-.5,125,{glow:1,spin:t});
    view.rows.forEach((s,i)=>text(s,520,540+145*i,fit(s,112,848),i?YEL:'#fff',{st:22}));
  }else if(view.mode==='duo'){
    [view.left??505,view.right??1415].forEach((x,i)=>{
      const px=K.clamp(x,495,1425);
      g.drawImage(canvas,px-495,100,990,880,0,960*i,1080,960);
    });
    g.fillStyle=INK;g.fillRect(0,950,1080,20);
  }else if(view.mode==='wide'){
    // Full-width action and two synchronised details, no stretched or blurred background.
    g.fillStyle=INK;g.fillRect(0,0,1080,1920);
    g.drawImage(canvas,0,0,1920,1080,0,562,1080,607.5);
    g.drawImage(canvas,0,220,1080,550,0,0,1080,550);
    g.drawImage(canvas,840,180,1080,738,0,1182,1080,738);
  }else{
    const x=K.clamp(view.x??cx,304,1616);
    g.drawImage(canvas,x-303.75,0,607.5,1080,0,0,1080,1920);
  }
}

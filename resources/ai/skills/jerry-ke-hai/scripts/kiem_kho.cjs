// Chạy trên HTML ngoại tuyến do thu_vien.py tạo. Kiểm tra bộ vẽ và mốc thời gian, không cho điểm nghệ thuật.
const fs=require('fs'), path=require('path'),os=require('os'),{pathToFileURL}=require('url');
const ep=fs.realpathSync(process.argv[2]);
const {chromium}=require(require.resolve('playwright-core',{paths:[process.env.LIB||path.join(os.homedir(),'lemo-opuscar')]}));
(async()=>{
 const chrome=process.env.PLAYWRIGHT_CHROME||[process.env.ProgramFiles&&path.join(process.env.ProgramFiles,'Google/Chrome/Application/chrome.exe'),process.env['ProgramFiles(x86)']&&path.join(process.env['ProgramFiles(x86)'],'Microsoft/Edge/Application/msedge.exe')].find(f=>f&&fs.existsSync(f));
 const b=await chromium.launch({headless:true,executablePath:chrome});
 try{
 const p=await b.newPage({viewport:{width:1360,height:920},reducedMotion:'reduce'}),errors=[];
 p.on('pageerror',e=>errors.push(String(e).slice(0,250)));
 p.on('console',m=>{if(m.type()==='error')errors.push(m.text().slice(0,250))});
 await p.route('http://**/*',r=>r.abort());await p.route('https://**/*',r=>r.abort());
 await p.goto(pathToFileURL(path.join(ep,'Thu-vien-Jerry.html')).href);
 if(errors.length)throw Error(errors.join(' / '));
 await p.locator('.tile').first().waitFor({timeout:4000});
 await p.screenshot({path:path.join(ep,'giao-dien.png')});
 await p.locator('#roles').click();await p.locator('#search').fill('tho dan vot');await p.locator('button[data-key="danvot"]').click({timeout:2000});
 if(await p.locator('#hero').inputValue()!=='danvot')throw Error('Tìm không ra chú Sỹ');
 const voiceCount=await p.locator('#samples').evaluate(e=>Object.keys(JSON.parse(e.textContent)).length);
 if(voiceCount){
   await p.locator('#listen').click();
   await p.waitForFunction(()=>document.querySelector('#listen').textContent==='Dừng giọng'&&document.querySelector('#time').value>8,null,{timeout:5000});
   await p.waitForFunction(()=>document.querySelector('#listen').textContent==='Nghe vai chính',null,{timeout:6300});
   if((await p.locator('#status').innerText()).includes('chưa phát'))throw Error('Lỗi nghe thử');
 }
 await p.locator('#sets').click();await p.selectOption('#group','Cầu lông xóm mình');
 await p.locator('button[data-key="wind"]').click({timeout:2000});
 if(await p.locator('#place').inputValue()!=='wind')throw Error('Lọc nhóm lỗi');
 await p.locator('#play').click(); await p.waitForFunction(()=>document.querySelector('#time').value!== '63',null,{timeout:2500});await p.locator('#play').click();
 await p.locator('#save').click();await p.locator('dialog[open]').waitFor({timeout:4000});
 const png=await p.locator('#still').evaluate(async el=>{await el.decode();return [el.naturalWidth,el.naturalHeight,el.src===document.querySelector('#export').href]});
 if(png.join('/')!=='720/1280/true')throw Error('PNG lỗi');
 await p.locator('#close').click();
 const info=await p.evaluate(async()=>{
  const {locations,places,scenery,foreground}=await import('jb/studio/sets.js');
  const {cast,players}=await import('jb/studio/cast.js');
  const {createNetHai}=await import('jb/net-hai/index.js');
  const {act,block}=await import('jb/studio/acting.js');
  const {flight,jump,anchor}=await import('jb/studio/motion.js');
  const {racketCenter}=await import('jb/net-hai/rig.js');
  const {strokes,strokeState,rally}=await import('jb/studio/badminton.js');
  const s=document.createElement('canvas');s.width=180;s.height=320;
  const g=s.getContext('2d',{willReadFrequently:true});
  const nh=await createNetHai(g,{court:document.querySelector('#stage').toDataURL()});
  const must=(ok,label)=>{if(!ok)throw Error(label)};
  function hash(){
   const pixels=g.getImageData(0,0,180,320).data;
   let h=2166136261,lo=255,hi=0;
   for(let i=0;i<pixels.length;i+=12){
     hi=Math.max(hi,pixels[i]);lo=Math.min(lo,pixels[i]);
     h=Math.imul((h^pixels[i])^(pixels[i+1]<<8)^(pixels[i+2]<<16),16777619)
   }
   must(hi-lo>48,'Khung trống');return h
  }
  let groups=new Set(),h1=new Set(),h2=new Set(),motions=new Set(),tests=0;
  const roles=Object.keys(cast),extra=Object.keys(players);
  for(const k of roles){
    if(players[k]){
     const row=players[k];motions.add(row.pose);must(row.job&&row.note&&row.voice,'Thiếu dữ liệu '+k)
    }
    nh.stage(R=>R.actor(k,360,1080,1.21,{eyes:'bean'},0),{bg:()=>{},vignette:false});
    h1.add(hash());
    for(let frame of [0,4,9,15,24,42,51]){
     let data=act(k,frame/30,{side:frame%2?1:-1,open:frame===15?.66:0});
     const out=nh.stage(R=>R.actor(k,360,1060,1.12,data,frame/30),{bg:()=>{}});
     must(out.hair.every(Number.isFinite)&&out.hair[1]>0,'Mất neo '+k);
     tests++
    }
  }
  let replay=0,animated=0;
  for(const id of Object.keys(places)){
    const row=locations[id];
    if(row){groups.add(row.group);must(row.shot&&row.check&&row.props.length>0,'Thiếu chỉ dẫn '+id)}
    const render=t=>{nh.stage(R=>{scenery(g,R,id,t);foreground(g,R,id,t)},{bg:()=>{}});return hash()};
    const a=render(.08);h2.add(a);if(a!==render(.82))animated++;
    must(a===render(.08),'Tua lại sai '+id);
    if(!row)continue;
    const group=extra.filter(k=>players[k].group===row.group);
    must(group.length>=4,'Thiếu nhóm vai '+row.group);
    const lead=group[replay%group.length];
    let before;
    for(let frame of [0,3,7,14,19,32,45,51]){
     let points=block(nh,g,id,lead,frame/30,{talking:lead,open:frame===19?.61:0});
     must(points[lead].hair[1]>0&&points.jerry.hair[1]>0,'Sai vị trí '+id);
     if(!frame)before=hash();if(frame===19)must(before!==hash(),'Cảnh không động '+id);
     tests++;
    }
    replay++
  }
  let pose={arms:[[79,-224,125,-300,.68,.95]]};
  const point=anchor(271,1008,.93,pose).strings;
  const r=racketCenter(271,1008,.93,pose);
  must(Math.hypot(r[0]-point[0],r[1]-point[1])<.001,'Lệch vợt');
  for(let i of [0,1]){let actual=flight(point,[663,353],i*.47,.47);let expect=i?[663,353]:point;must(Math.hypot(actual[0]-expect[0],actual[1]-expect[1])<.001,'Sai điểm chạm')}
  must(jump(.2,.4,82).rise===82&&jump(.4,.4,82).rise===0,'Sai nhảy');
  must(h1.size===roles.length&&h2.size===Object.keys(places).length,'Trùng hình '+h1.size+' / '+h2.size);
  let contacts=0,landings=0;
  for(const kind of Object.keys(strokes)){
   for(const fps of [24,30])for(const cut of [0,1.367,8.23]){
    const t=Math.round((cut+.8)*fps)/fps;
    const s=strokeState(kind,t,{cut,fps});
    must(s.event==='hit'&&Math.hypot(s.cork[0]-s.strings[0],s.cork[1]-s.strings[1])<1e-5,'Sai tiếp xúc '+kind);
    if(s.land!==null){
      let end=strokeState(kind,s.land,{cut,fps});
      must(end.event==='land'&&end.rise<.01&&Math.abs(end.y-1050)<.01,'Trôi chân '+kind);landings++
    }
    contacts++;
   }
   for(const role of roles){
    for(const i of [23,24,25]){
     const x=rally(nh,g,'court',role,i/30,{action:kind});tests++;
     must(Math.abs(x.feetY+x.rise-1050)<.001&&Number.isFinite(x.cork[1]),'Lỗi sàn hoặc cầu '+role);
    }
   }
  }
  return {places:h2.size,roles:h1.size,newPlaces:replay,newRoles:extra.length,groups:groups.size,actions:motions.size,strokes:Object.keys(strokes).length,contacts,landings,backgroundMotion:animated,frames:tests};
 });
 await p.setViewportSize({width:375,height:810});
 if(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth))throw Error('Tràn trang di động');
 if(errors.length)throw Error(errors.join(' / '));
 info.voiceSamples=voiceCount;
 fs.writeFileSync(path.join(ep,'kiem-kho.json'),JSON.stringify(info,null,2));console.log(info)
 }finally{await b.close()}
})().catch(e=>{console.error(String(e).slice(0,600));process.exit(1)})

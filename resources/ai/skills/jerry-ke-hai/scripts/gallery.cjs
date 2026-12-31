// node gallery.cjs <episode>
const fs=require('fs'),path=require('path'),os=require('os');
const ep=fs.realpathSync(process.argv[2]),lib=process.env.LIB||path.join(os.homedir(),'lemo-opuscar');
const {chromium}=require(require.resolve('playwright-core',{paths:[lib]}));
(async()=>{
 const chrome=process.env.PLAYWRIGHT_CHROME||[process.env.ProgramFiles&&path.join(process.env.ProgramFiles,'Google/Chrome/Application/chrome.exe'),process.env['ProgramFiles(x86)']&&path.join(process.env['ProgramFiles(x86)'],'Microsoft/Edge/Application/msedge.exe')].find(f=>f&&fs.existsSync(f));
 const b=await chromium.launch({headless:true,executablePath:chrome});
 try{
 const p=await b.newPage();
 p.on("pageerror",console.error);
 await p.route('**/*',r=>{
 const {origin,pathname}=new URL(r.request().url());if(origin!=='http://fixture.test')return r.abort();
 if(pathname==='/')return r.fulfill({contentType:'text/html',body:'<!doctype html><meta charset=utf-8><style>@font-face{font-family:BVP;src:url(/fonts/BeVietnamPro-Black.ttf);font-weight:900}</style>'});
 const f=path.join(ep,pathname);
 if(!f.startsWith(ep+path.sep)||!fs.existsSync(f))return r.abort();
 return r.fulfill({path:f});
 });
 await p.goto('http://fixture.test/');
 const result=await p.evaluate(async()=>{
 const {createNetHai}=await import('/assets/net-hai/index.js'),{cast,players}=await import('/assets/studio/cast.js'),{scenery,places,locations}=await import('/assets/studio/sets.js');
 const {act,block}=players?await import('/assets/studio/acting.js'):{};
 const stage=document.createElement('canvas');stage.width=720;stage.height=1280;
 const g=stage.getContext('2d'),nh=await createNetHai(g);
 const boards={};
 function sheet(id,title,rows,w,h,n,draw){
 const c=document.createElement('canvas');c.width=60+(w+14)*n;c.height=128+(h+68)*Math.ceil(rows.length/n);const a=c.getContext('2d');
 a.fillStyle='#12182f';a.fillRect(0,0,c.width,c.height);a.font='900 42px BVP';a.fillStyle='#fff9ec';a.fillText(title,37,72);
 a.textAlign='right';a.fillStyle='#ffd365';a.font='900 24px BVP';a.fillText('JERRY  /  BADMINTON',c.width-43,69);
 rows.forEach(([k,v],i)=>{let x=37+(i%n)*(w+14),y=108+Math.floor(i/n)*(h+68);draw(k,i);
 a.save();a.beginPath();a.roundRect(x,y,w,h,14);a.clip();a.drawImage(stage,0,(1280-720*h/w)/2,720,720*h/w,x,y,w,h);a.restore();
 a.textAlign='center';a.font='900 22px BVP';a.fillStyle='#fff4db';a.fillText((i+1).toString().padStart(2,'0')+'   '+v,x+w/2,y+h+35,w-6)
 }); boards[id]=c.toDataURL('image/jpeg',.96).split(',')[1]}
 if(Object.keys(places).length<20||Object.keys(cast).length<13)throw Error('Thiếu cảnh hoặc nhân vật');
 const all=Object.entries(places);
 const list=Object.entries(cast).map(([k,v])=>[k,v[0]]);
 const location=k=>nh.stage(R=>scenery(g,R,k,1.7),{bg:()=>{}});
 sheet('boi-canh',all.length+' BỐI CẢNH',all,234,416,8,location);
 const person=(k,i)=>nh.stage(R=>{
 g.fillStyle=['#ffdda1','#9dd8e4','#ffa891','#badadd','#baddc1'][i%5];g.fillRect(0,0,720,1280);
 g.fillStyle='#ffffff65';g.beginPath();g.arc(360,518,300,0,Math.PI*2);g.fill();
 R.actor(k,360,1082,k==='nu'?1.26:1.30,act?act(k,.62,{side:i%2?-1:1}):{},.62)
 },{vignette:false,bg:()=>{}});
 sheet('nhan-vat',list.length+' NHÂN VẬT',list,270,375,7,person);
 if(players){
 const roles=Object.entries(players),scenes=Object.entries(locations);
 const groups=[...new Set(scenes.map(([,v])=>v.group))];
 if(roles.length<60||scenes.length<120||all.length!==20+scenes.length||list.length!==13+roles.length)throw Error('Mất vai, cảnh hoặc trùng mã');
 for(const [i,title] of groups.entries()){
  const rows=scenes.filter(([,v])=>v.group===title),ids=roles.filter(([,v])=>v.group===title);
  if(!ids.length)throw Error('Nhóm thiếu diễn viên '+title);
  const key=String(i+1).padStart(2,'0');
  sheet('canh-'+key,title.toUpperCase(),rows.map(([k,v])=>[k,v.name]),270,480,4,location);
  sheet('dien-'+key,title.toUpperCase(),rows.map(([k,v],j)=>[k,ids[j%ids.length][1].name+'  /  '+k]),270,480,4,(k,j)=>block(nh,g,k,ids[j%ids.length][0],.65,{zoom:false}));
 }
 for(let i=0;i<roles.length;i+=16)sheet('vai-'+String(1+i/16).padStart(2,'0'),'VAI MỚI   /   '+(1+i/16),roles.slice(i,i+16).map(([k,v])=>[k,v.name+'  /  '+k]),270,375,4,person);
 const picks=['refbox','stringer','fan','time','camp','draw','press','podium','bamboo','tea','track','orbit'];
 const featured=['trongtai','danvot','covu','thoigian','huongdan','thuky','binhluan','cupvang','phuot','trada','tocdo','phihanh'];
 const {strokes,rally}=await import('/assets/studio/badminton.js');
 const swings=['cupvang','nu','cuoisan','danhluoi','phihanh','jerry'];
 const story=Object.entries(strokes).flatMap(([key,v])=>[.58,.8,.91].map(t=>[[key,t],v.name+' · '+t.toFixed(2)+'s']));
 sheet('cu-danh','SÁU CÚ ĐÁNH',story,261,464,3,([key,t],i)=>rally(nh,g,'court',swings[Math.floor(i/3)],t,{action:key}));
 sheet('xem-truoc','JERRY   /   12 CẢNH DIỄN',picks.map((k,i)=>[k,players[featured[i]].name+' · '+k]),297,528,4,(k,i)=>block(nh,g,k,featured[i],.60,{zoom:false}));
 }
 return boards;
 });
 for(let [key,data] of Object.entries(result))fs.writeFileSync(path.join(ep,key+'.jpg'),Buffer.from(data,'base64'))
 }finally{await b.close()}
})().catch(e=>{console.error(e);process.exit(1)})

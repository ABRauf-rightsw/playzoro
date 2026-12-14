import {sky,gem,coin,runner,planet,ship,ring,catcher,spark,rect} from './arcade/art'
import {orbit,memory,action} from './arcade/modes'
import {showSponsor} from './sponsor'
import {prism} from './arcade/prism'

export function arena(root) {
 const get=s=>root.querySelector(s)
 const canvas=get('[data-board]'),ctx=canvas.getContext('2d'),slug=root.dataset.game
 const startButton=get('[data-start]'),panel=get('.start-panel'),status=get('output')
 const backdrop=document.createElement('canvas')
 backdrop.width=1000;backdrop.height=800
 const bg=backdrop.getContext('2d')
 bg.scale(2,2);sky(bg,slug)
 ctx.scale(2,2)
 const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches
 let active=false,round,mode,started,frameId,keys=false,moves=[],particles=[],messageUntil=0
 const intermission=document.querySelector('template[data-break="game-break"]')
 const interval=Number(intermission?.dataset.interval||60)*1000
 let nextBreak=Infinity
 let remaining=Number(root.dataset.remaining)
 const elapsed=()=>Math.floor(performance.now()-started)
 const instruction=get('.start-panel p').textContent
 const effects={
  message(message){status.textContent=message;messageUntil=performance.now()+1650},
  burst(x,y,color,n){
   if(reduced)return
   for(let i=0;i<n&&particles.length<180;i++){
    const a=i*2*Math.PI/n,speed=.03+Math.random()*.18
    particles.push({x,y,color,start:performance.now(),vx:Math.sin(a)*speed,vy:Math.cos(a)*speed})
   }
  }
 }
 function background(t){
  ctx.drawImage(backdrop,0,0,500,400)
  if(!reduced)for(let i=0;i<20;i++)spark(ctx,(i*171+51)%500,(400+i*37-t*.017%400)%400,1.7+Math.sin(i+t/600),'#ffffff66')
 }
 function preview(){
  background(0)
  if(slug==='orbit'){planet(ctx,250,200,94);ring(ctx,250,200,155,'#95eaff',3);ship(ctx,106,145,-1.2,1.4)}
  if(slug==='runner'){runner(ctx,118,345,2.35,1);coin(ctx,391,109,31)}
  if(slug==='catch'){catcher(ctx,250,330,2);for(let i=0;i<9;i++)coin(ctx,36+53*i,65+(i*71)%206,24,i*.11)}
  if(slug==='memory'||slug==='prism')for(let i=0;i<30;i++){
   const x=45+i%6*82,y=40+Math.floor(i/6)*80
   if(slug==='memory')rect(ctx,x-36,y-34,72,68,'#153946',10,'#50e5ed')
   gem(ctx,x,y,26,(i*3+Math.floor(i/6))%7,.1)
  }
 }
 preview()
 if(!startButton)return
 async function send(path,data){
  const res=await fetch('/play/'+path,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify(data)})
  if(!res.ok)throw Error(res.status===429?'Round active, cooldown or daily limit reached.':res.status===409?'Round expired or already settled.':res.status===403?'This game is unavailable for your plan.':'Unable to verify this round. Reload to check your wallet.')
  return res.json()
 }
 const record=(t,v)=>{if(Number.isInteger(v))moves.push([t,v])}
 function input(handler){
  if(!active)return
  const t=elapsed()
  if(t>=round.seconds*1000)return
  if(slug==='runner'||slug==='orbit'||slug==='catch'){
   const current=mode.draw(ctx,t,keys)
   if(current.over){finish();return}
  }
  record(t,handler(t))
 }
 function pointer(event,type){
  if(!active||!event.isPrimary)return
  event.preventDefault()
  if(type==='down'){canvas.setPointerCapture(event.pointerId);keys=false}
  if(type==='move'&&slug!=='catch')return
  const r=canvas.getBoundingClientRect(),x=(event.clientX-r.left)*500/r.width,y=(event.clientY-r.top)*400/r.height
  input(t=>mode.pointer(type,x,y,t))
 }
 for(const name of ['down','move','up'])canvas.addEventListener('pointer'+name,e=>pointer(e,name))
 window.addEventListener('keydown',e=>{
  if(!active||!['ArrowUp','ArrowDown','ArrowLeft','ArrowRight','Space','Enter'].includes(e.code)||e.altKey||e.ctrlKey||e.metaKey)return
  e.preventDefault()
  if(e.repeat&&['Space','Enter'].includes(e.code))return
  keys=true;input(t=>mode.key(e.code,t))
 })
 function animate(){
  if(!active)return
  const total=round.seconds*1000,t=Math.min(total,elapsed())
  if(t>=nextBreak && t<total){
   active=false
   const paused=performance.now()
   nextBreak=intermission.dataset.repeat==='1'?nextBreak+interval:Infinity
   showSponsor('game-break','Resume game',true).finally(()=>{
    started+=performance.now()-paused
    active=true
    canvas.focus({preventScroll:true})
    animate()
   })
   return
  }
  background(t)
  const result=mode.draw(ctx,t,keys)
  particles=particles.filter(p=>{
   const d=performance.now()-p.start
   if(d>=460)return false
   ctx.globalAlpha=1-d/460
   spark(ctx,p.x+p.vx*d,p.y+p.vy*d+d*d*.00019,5,p.color)
   ctx.globalAlpha=1;return true
  })
  get('[data-score]').textContent=result.score
  get('[data-time]').textContent=Math.ceil((total-t)/1000)+'s'
  get('.time-rail div').style.transform='scaleX('+(1-t/total)+')'
  if(slug!=='memory'&&performance.now()>messageUntil&&status.textContent!==instruction)status.textContent=instruction
  if(result.over||t>=total){finish();return}
  frameId=requestAnimationFrame(animate)
 }
 async function finish(){
  if(!active)return
  active=false;cancelAnimationFrame(frameId)
  root.classList.remove('playing');status.textContent='Verifying round…'
  panel.hidden=false;get('.start-panel h2').textContent='Round complete'
  get('.start-panel p').textContent='Checking your score…'
  startButton.hidden=true
  try{
   const result=await send('finish',{token:round.token,moves})
   get('[data-score]').textContent=result.score
   get('[data-best]').textContent=result.best
   const earned=get('[data-earned]')
   earned.textContent=Number(earned.textContent)+result.reward
   get('.start-panel h2').textContent=result.score+' points'
   get('.start-panel p').textContent='+'+result.reward+' coins  ·  Personal best '+result.best
   status.textContent=remaining?'Round saved':'Daily play limit reached'
   get('[data-result]').hidden=false
  }catch(error){
   status.textContent=error.message;get('.start-panel p').textContent='Check your connection and wallet history.'
  }
  if(!remaining)return
  startButton.hidden=false
  const until=performance.now()+Number(root.dataset.cooldown)*1000+250
  function cooldown(){
   const seconds=Math.ceil((until-performance.now())/1000)
   if(seconds>0){startButton.textContent='Replay in '+seconds+'s';setTimeout(cooldown,250)}
   else{startButton.disabled=false;startButton.textContent='Play again'}
  }
  cooldown()
 }
 startButton.onclick=async()=>{
  if(active||!remaining)return
  startButton.disabled=true
  if(!await showSponsor('game-start','Start game')){
   startButton.disabled=false
   return
  }
  startButton.textContent='Starting…'
  try{
   round=await send(root.dataset.id,{level:Number(get('select')?.value||1)})
   moves=[];particles=[];keys=false
   mode=slug==='orbit'?orbit(round.events,effects):slug==='prism'?prism(round.events,effects):slug==='memory'?memory(round.events,effects):action(slug,round.events,effects,round.seconds)
   get('[data-remaining-count]').textContent=--remaining
   panel.hidden=true;get('[data-result]').hidden=true;root.classList.add('playing')
   status.textContent=instruction
   canvas.focus({preventScroll:true})
   get('.game-screen').scrollIntoView({block:'center',behavior:'instant'})
   nextBreak=intermission?interval:Infinity
   started=performance.now();active=true;animate()
  }catch(error){status.textContent=error.message;startButton.textContent='Try again';startButton.disabled=false}
 }
}
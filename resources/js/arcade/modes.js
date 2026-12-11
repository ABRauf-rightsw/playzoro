import {ring,rect,glow,circle,line,text,planet,ship,coin,spark,gem,runner,catcher,gradient} from './art'
const TAU=Math.PI*2
export function orbit(events,fx){
 let lane=0,shield=3,chain=0,score=0,last=-1000,index=0,hit=-1000,shifted=false
 function shift(t){
  if(t-last<120)return
  lane=1-lane;last=t;shifted=true
  return 0
 }
 return {
  pointer(type,x,y,t){if(type==='down')return shift(t)},
  key(code,t){if(['Space','Enter','ArrowUp','ArrowDown'].includes(code))return shift(t)},
  draw(c,t){
   const x=250,y=207
   while(index<events.length&&events[index][0]<=t&&shield){
    const [,safe]=events[index++]
    if(safe===lane){
     const bonus=10+2*Math.min(5,chain++);score+=bonus
     fx.burst(x,y-113-55*lane,'#ffdc59',16);fx.message('Star +'+bonus+'  ·  '+chain+' in a row')
    }else{
     chain=0;shield--;hit=t;fx.burst(x,y-113-55*lane,'#ff5674',23);fx.message(shield?'Shield hit · '+shield+' left':'Flight ended')
    }
   }
   c.save();c.translate(x,y)
   for(const r of [113,168]){
    ring(c,0,0,r,'#43659a50',14)
    ring(c,0,0,r,'#86c3ff88',1.5)
    for(let i=0;i<32;i++){
     const a=i/32*TAU+t*.00025
     ring(c,0,0,r-11,'#6ccaff5c',1.5,a,a+.029)
    }
   }
   planet(c,0,0,75)
   text(c,'STREAK',0,-23,12,'#d4ebff')
   text(c,String(chain).padStart(2,'0'),0,4,33,'#fff')
   for(let i=0;i<3;i++)rect(c,i*19-26,28,14,5,i<shield?'#7afff3':'#141e48',3)
   for(let j=index;j<events.length;j++){
    const [time,safe]=events[j],dt=time-t
    if(dt>2550)break
    const angle=-Math.PI/2-dt*TAU/2620
    c.save();c.globalAlpha=Math.min(1,(2550-dt)/400)
    for(const track of [0,1]){
     const r=113+55*track,px=r*Math.cos(angle),py=r*Math.sin(angle)
     if(track===safe){
      glow(c,px,py,32,'#ffd344c2');circle(c,px,py,11,'#ffc033');spark(c,px,py,14)
     }else{
      glow(c,px,py,29,'#ff234eb8')
      c.save();c.translate(px,py);c.rotate(angle)
      rect(c,-18,-6,36,12,'#ff4560',5,'#ffb6c0');line(c,[[-7,0],[7,0]],'#740f32',3);c.restore()
     }
    }
    c.restore()
   }
   const r=113+lane*55+(lane?-55:55)*Math.max(0,1-(t-last)/115)
   ring(c,0,0,r,'#69edff',3,-1.98,-1.58)
   ship(c,0,-r,0,.78)
   c.restore()
   if(t-hit<220)rect(c,0,0,500,400,'#ff153528',0)
   return {score:shifted?score:0,over:shield===0}
  }
 }
}

export function memory(events,fx){
 const rows=events.length/4, step=Math.min(96,360/rows),top=200-rows*step/2
 const matched=new Set()
 let open=-1,flips=0,freeze=0,reveal=[],last=-1000,focus=0
 function flip(i,t){
  if(t<freeze||t-last<180||matched.has(i)||i===open||i<0||i>=events.length)return
  focus=i;flips++;last=t
  if(open===-1){open=i;reveal=[i]}
  else{
   reveal=[open,i]
   if(events[open]===events[i]){
    matched.add(open);matched.add(i)
    for(const tile of reveal)fx.burst(tile%4*116+76,top+(Math.floor(tile/4)+.5)*step,'#5fffe6',12)
   }else freeze=t+550
   open=-1
  }
  fx.message(matched.size/2+' / '+events.length/2+' pairs  ·  '+flips+' flips')
  return i
 }
 return {
  pointer(type,x,y,t){
   if(type!=='down'||x<18||x>=482||y<top||y>=top+rows*step)return
   return flip(Math.floor((y-top)/step)*4+Math.floor((x-18)/116),t)
  },
  key(code,t){
   if(['Space','Enter'].includes(code))return flip(focus,t)
   focus=Math.min(events.length-1,Math.max(0,focus+({ArrowLeft:-1,ArrowRight:1,ArrowUp:-4,ArrowDown:4}[code]||0)))
  },
  draw(c,t,keys){
   if(rows<4)text(c,matched.size/2+'  /  '+events.length/2+'  PAIRS',250,top-25,14,'#b3fbec')
   events.forEach((v,i)=>{
    const x=i%4*116+76,y=top+(Math.floor(i/4)+.5)*step,turned=matched.has(i)||i===open||(t<freeze&&reveal.includes(i))
    const scale=reveal.at(-1)===i?Math.min(1,Math.abs(t-last-70)/70):1
    c.save();c.translate(x,y);c.scale(scale,1)
    const face=turned&&!(i===reveal.at(-1)&&t-last<70)
    rect(c,-53,-step/2+7,106,step-9,'#060e22',12)
    rect(c,-53,-step/2+4,106,step-9,gradient(c,-50,-40,40,45,face?['#32506d','#14152d']:['#174652','#112239']),12,keys&&focus===i?'#fff':matched.has(i)?'#48ffd6':'#58a1ae88')
    if(face)gem(c,0,0,28,v-1)
    else{
     rect(c,-45,-step/2+11,90,step-23,'#0b22333a',9,'#5fe6de33')
     line(c,[[-14,-12],[13,-12],[-13,11],[15,11]],'#65daca',6)
    }
    if(matched.has(i))text(c,'✓',39,-step/2+18,14,'#9effd7')
    c.restore()
   })
   const over=matched.size===events.length
   return {score:over?100:0,over}
  }
 }
}

export function action(slug,events,fx,seconds){
 const run=slug==='runner'
 let lane=2,actual=250,last=-1000,jump=-1000,score=0,index=0,over=false,combo=0
 function act(value,t){
  if(run){
   if(t-last<600)return
   last=jump=t;fx.burst(65,348,'#8ffaff',7);return 0
  }
  if(t-last<65||lane===value||value<0||value>4)return
  last=t;lane=value;return lane
 }
 return {
  pointer(type,x,y,t){if(type==='down'||(!run&&type==='move'))return act(Math.min(4,Math.floor(x/100)),t)},
  key(code,t){
   if(run&&['Space','ArrowUp','Enter'].includes(code))return act(0,t)
   if(!run&&['ArrowLeft','ArrowRight'].includes(code))return act(lane+(code==='ArrowLeft'?-1:1),t)
  },
  draw(c,t){
   if(run){
    const height=98*Math.sin(Math.PI*Math.min(1,(t-jump)/600))
    for(let k=0;k<14;k++){
     const x=500-((t*.28+83*k)%560)
     rect(c,x,360+k%4*9,12+(k%3)*10,2,'#ff9c8fa6',1)
    }
    runner(c,70,348-height,.89,height>5?1.1:t*.018)
    text(c,Math.floor(t/65)+' m',60,29,16,'#ffd2bb')
   }else{
    actual+=(lane*100+50-actual)*.42
    for(let i=0;i<5;i++){
     rect(c,100*i+4,0,92,400,i===lane?'#ffb72b13':'#131b352d',15)
     line(c,[[100*i+4,0],[100*i+4,390]],'#fff1be18')
     text(c,String(i+1),100*i+50,382,14,i===lane?'#ffe79c':'#b9b4a6')
    }
    glow(c,actual,340,93,'#ffaa2259');catcher(c,actual,340)
   }
   for(let i=index;i<events.length;i++){
    const [when,v]=events[i],dt=when-t
    if(dt>1800)break
    if(dt<=0){
     index++
     const air=when-jump>=80&&when-jump<=510
     if(run&&!v&&!air){over=true;fx.burst(70,324,'#ff514d',16);break}
     const caught=run?v&&air:lane===v
     if(run)score+=2
     if(caught){
      score+=10;combo++
      fx.burst(run?70:lane*100+50,run?237:334,'#ffcf54',13)
      fx.message('+'+10+' points  ·  '+combo+' collected')
     }
     continue
    }
    const speed=1+t/(seconds*1800)
    if(run){
     const x=70+dt*.3*speed
     if(v)coin(c,x,237,16,Math.sin(t*.005)*.4)
     else{
      glow(c,x,330,36,'#ff485670')
      rect(c,x-14,305,28,44,'#8c143a',6,'#ff9f86')
      for(let y=310;y<345;y+=12)line(c,[[x-11,y+6],[x+11,y]],'#ff9874',4)
     }
    }else{
     const x=v*100+50,y=340-dt*.21*speed
     line(c,[[x,y-65],[x,y]],gradient(c,0,y-65,0,y,['#ffbc1600','#ffd57183']),5)
     coin(c,x,y,20,Math.sin(t/222+i)*.36)
    }
   }
   return {score:last<0?0:score,over}
  }
 }
}
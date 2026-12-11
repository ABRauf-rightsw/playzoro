import {rect,gem,glow} from './art.js'

const pos=i=>[85+(i%7)*55,35+Math.floor(i/7)*55]
const adjacent=(a,b)=>Math.abs(a%7-b%7)+Math.abs(Math.floor(a/7)-Math.floor(b/7))===1
const swapped=(board,a,b)=>{const copy=board.slice();copy[a]=board[b];copy[b]=board[a];return copy}

function matches(board){
 const hits=new Set()
 for(const step of [1,7])for(let line=0;line<7;line++){
  const first=step===1?line*7:line
  for(let a=0,b;a<7;a=b){
   const color=board[first+step*a]
   b=a+1
   while(b<7&&board[first+step*b]===color)b++
   if(b-a<3)continue
   const blast=b-a>=4
   for(let j=blast?0:a;j<(blast?7:b);j++)hits.add(first+step*j)
   if(b-a>=5)board.forEach((value,i)=>{if(value===color)hits.add(i)})
  }
 }
 return hits
}
export function hint(board){
 for(let i=0;i<49;i++)for(const d of [1,7]){
  if(i+d<49&&adjacent(i,i+d)&&matches(swapped(board,i,i+d)).size)return [i,i+d]
 }
 return []
}
export function prism(events,fx){
 let board=events.board.slice(),state=events.state,selection=-1,down=-1,keyboard=24,ready=0,points=0,tip=hint(board),last=0
 const next=()=>{state=(state*48271)%2147483647;return state%events.colours}
 function reshuffle(){
  do{
   board=[]
   for(let i=0;i<49;i++){
    let v
    do{v=next()}while((i%7>=2&&board[i-1]===v&&board[i-2]===v)||(i>=14&&board[i-7]===v&&board[i-14]===v))
    board.push(v)
   }
   tip=hint(board)
  }while(!tip.length)
 }
 let stages=[]
 function swap(a,b,t){
  if(!adjacent(a,b)||t<ready)return
  selection=-1;last=t
  let work=swapped(board,a,b),wave=0
  stages=[{time:t,from:board,to:work,a,b}]
  while(wave<20){
   const hits=matches(work)
   if(!hits.size)break
   const from=work.slice(),drops=[],time=t+140+wave*260
   const bonus=hits.size*5*Math.min(5,++wave)
   for(let col=0;col<7;col++){
    let dest=42+col
    for(let i=dest;i>=0;i-=7)if(!hits.has(i)){
     drops[dest]=(dest-i)/7;work[dest]=work[i];dest-=7
    }
    const distance=Math.floor(dest/7)+1
    for(;dest>=0;dest-=7){work[dest]=next();drops[dest]=distance}
   }
   stages.push({time,from,to:work.slice(),hits,drops,wave,bonus})
  }
  if(!wave){
   stages.push({time:t+130,from:work,to:board,a,b})
   ready=t+260;fx.message('No match · try another pair')
  }else{
   board=work;ready=t+140+260*wave;tip=hint(board)
   if(!tip.length||wave===20){reshuffle();fx.message('Fresh board')}
  }
  return a*49+b
 }
 function choose(i,t){
  if(i<0||t<ready)return
  last=t;keyboard=i
  if(selection!==-1&&adjacent(selection,i))return swap(selection,i,t)
  selection=selection===i?-1:i
 }
 function cell(x,y){
  const col=Math.floor((x-57.5)/55),row=Math.floor((y-7.5)/55)
  return col>=0&&col<7&&row>=0&&row<7?col+row*7:-1
 }
 return {
  pointer(type,x,y,t){
   if(type==='down'){down=t>=ready?cell(x,y):-1;return}
   if(type!=='up'||down<0)return
   const i=cell(x,y),a=down;down=-1
   if(i===a)return choose(i,t)
   if(i<0)return
   const [sx,sy]=pos(a)
   const b=a+(Math.abs(x-sx)>Math.abs(y-sy)?Math.sign(x-sx):7*Math.sign(y-sy))
   if(b>=0&&b<49)return swap(a,b,t)
  },
  key(code,t){
   if(code==='Space'||code==='Enter')return choose(keyboard,t)
   const d={ArrowUp:-7,ArrowDown:7,ArrowLeft:-1,ArrowRight:1}[code]
   if(keyboard+d>=0&&keyboard+d<49&&adjacent(keyboard,keyboard+d))keyboard+=d
  },
  draw(c,t,keys){
   const stage=t<ready?stages.findLast(s=>t>=s.time):null
   for(const s of stages)if(s.hits&&!s.shown&&t>=s.time){
    s.shown=true;points+=s.bonus
    for(const i of s.hits)fx.burst(...pos(i),'#ffb7ec',4)
    fx.message((s.wave>1?'Cascade ×'+Math.min(5,s.wave):s.hits.size>=7?'Line blast':'Match')+'  +'+s.bonus)
   }
   const elapsed=stage?t-stage.time:0
   const tiles=!stage?board:stage.hits&&elapsed>=95?stage.to:stage.from
   rect(c,52,2,396,396,'#0d1026ed',19,'#ff9ae95c')
   for(let i=0;i<49;i++){
    const [x,y]=pos(i),active=i===selection,showHint=t-Math.max(last,ready)>4400&&tip.includes(i)
    rect(c,x-25.5,y-25.5,51,51,active?'#693a70':i%2?'#271d40':'#201d39',11,active?'#fff':keys&&i===keyboard?'#bda5ff':showHint?'#fc9ad9':'#ffffff0d')
   }
   c.save();c.beginPath();c.rect(53,4,394,392);c.clip()
   tiles.forEach((k,i)=>{
    let [x,y]=pos(i),r=20
    if(stage?.hits){
      if(elapsed<95){if(stage.hits.has(i))r*=1-elapsed/95}
      else y-=stage.drops[i]*55*Math.pow(1-(elapsed-95)/165,3)
    }else if(stage&&(i===stage.a||i===stage.b)){
      const [tx,ty]=pos(i===stage.a?stage.b:stage.a),f=Math.min(1,elapsed/130)
      x+=(tx-x)*f;y+=(ty-y)*f
    }else if(i===selection){glow(c,x,y,30,'#ff99fcb0');r=22}
    else if(t-Math.max(last,ready)>4400&&tip.includes(i))r+=2*Math.sin(t/165)
    if(r>.1)gem(c,x,y,r,k)
   })
   c.restore()
   if(t>ready&&stages.length)stages=[]
   return {score:points}
  }
 }
}
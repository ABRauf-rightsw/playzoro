export const tones={prism:'#ff84e7',orbit:'#65d7ff',memory:'#4debc5',catch:'#ffbe47',runner:'#ff8968'}
const palette=['#ff468e','#34e8ff','#ffbc32','#62f578','#a884ff','#ff6539','#3e92ff','#f5fbfc']
const shapes=[6,4,5,8,4,3,6,5]
const tau=Math.PI*2
export function rect(c,x,y,w,h,color,r=8,stroke=null){
 c.beginPath();c.roundRect(x,y,w,h,r);c.fillStyle=color;c.fill()
 if(stroke){c.strokeStyle=stroke;c.lineWidth=1.5;c.stroke()}
}
export function circle(c,x,y,r,color){
 c.fillStyle=color;c.beginPath();c.arc(x,y,r,0,tau);c.fill()
}
export function line(c,points,color,width=1,fill=false){
 c.beginPath();points.forEach(([x,y],i)=>i?c.lineTo(x,y):c.moveTo(x,y))
 if(fill){c.closePath();c.fillStyle=color;c.fill()}else{c.lineWidth=width;c.strokeStyle=color;c.stroke()}
}
export function gradient(c,x,y,a,b,colors){
 const g=c.createLinearGradient(x,y,a,b)
 colors.forEach((col,i)=>g.addColorStop(i/(colors.length-1),col));return g
}
export function glow(c,x,y,r,color){
 const g=c.createRadialGradient(x,y,0,x,y,r);g.addColorStop(0,color);g.addColorStop(1,color.slice(0,7)+'00')
 circle(c,x,y,r,g)
}
export function ring(c,x,y,r,stroke,width=1,a=0,b=tau){
 c.beginPath();c.arc(x,y,r,a,b);c.strokeStyle=stroke;c.lineWidth=width;c.stroke()
}
export function text(c,s,x,y,size,color,weight=800){
 c.font=weight+' '+size+'px "Space Grotesk Variable",sans-serif';c.fillStyle=color;c.textBaseline='middle';c.textAlign='center';c.fillText(s,x,y)
}
export function spark(c,x,y,r,col='#fff'){
 line(c,[[x,y-r],[x+r*.18,y-r*.18],[x+r*.82,y],[x+r*.18,y+r*.18],[x,y+r],[x-r*.18,y+r*.18],[x-r*.82,y],[x-r*.18,y-r*.18]],col,0,true)
}
export function gem(c,x,y,r,k,rotation=0){
 c.save();c.translate(x,y);c.rotate(rotation)
 const n=shapes[k],color=palette[k]
 if(k===4)c.rotate(Math.PI/4)
 if(k===1)c.scale(.82,1.1)
 const vertices=radius=>Array.from({length:n},(_,i)=>[Math.sin(i*tau/n)*radius,-Math.cos(i*tau/n)*radius])
 const outer=vertices(r),inner=vertices(r*.58)
 c.save();c.translate(0,r*.09);line(c,outer,'#0a0618',0,true);c.restore()
 line(c,outer,gradient(c,0,-r,0,r,['#fff',color,color,'#311634']),0,true)
 for(let i=0;i<n;i++){
 const j=(i+1)%n
 line(c,[outer[i],outer[j],inner[j],inner[i]],['#ffffff60','#00000020','#15002866','#00000040','#ffffff14','#ffffff78','#16002033','#ffffffab'][i],0,true)
 line(c,[outer[i],inner[i],inner[j]],i%2?'#ffffff36':'#11002221',0,true)
 }
 line(c,inner,gradient(c,-r*.3,-r*.5,r*.25,r*.65,[color,'#ffffff70',color,'#29114588']),0,true)
 line(c,[...outer,outer[0]],'#ffffff94',Math.max(.7,r*.027))
 spark(c,-r*.26,-r*.51,r*.21)
 c.restore()
}
export function coin(c,x,y,r,angle=0){
 c.save();c.translate(x,y);c.rotate(angle)
 circle(c,0,r*.1,r,'#9e4a08')
 circle(c,0,0,r,gradient(c,0,-r,0,r,['#fff8af','#ffbf21','#f9860a','#ffdc58']))
 circle(c,0,0,r*.8,gradient(c,-r,-r,r,r,['#a34500','#ffaf09','#ffdf48']))
 ring(c,0,0,r*.8,'#fff1a5',r*.06)
 text(c,'Z',0,r*.04,r*1.13,'#a54d00',900);spark(c,-r*.52,-r*.64,r*.33);c.restore()
}
export function sky(c,slug){
 const col=tones[slug]
 rect(c,0,0,500,400,gradient(c,0,0,400,400,['#080e24','#121633','#050b17']),0)
 glow(c,285,165,335,col+'45');glow(c,60,345,235,'#583adc42')
 for(let i=0;i<115;i++){
 const x=(i*193+13)%503,y=(i*i*7+i*11)%401
 if(i%19===0)spark(c,x,y,4,'#ffffff95')
 else circle(c,x,y,i%3*.37+.25,'#ffffff70')
 }
 if(slug==='runner'){
 const sun=gradient(c,0,95,0,290,['#ffdb79','#fa4d8e','#6414af'])
 glow(c,315,196,180,'#ff714482');circle(c,315,196,95,sun)
 for(let i=0;i<9;i++)rect(c,215,185+i*12,200,2+i*.7,'#371b48',0)
 for(let layer=0;layer<2;layer++)for(let i=0;i<28;i++){
 const x=i*20-8,y=190+layer*57+((i*73+layer*51)%92)
 rect(c,x,y,22,350-y,layer?'#11142a':'#35224d',0)
 for(let a=y+7;a<327;a+=12)rect(c,x+4,a,9,2,i%2?'#ff74c04d':'#71cff94a',0)
 }
 rect(c,0,350,500,50,'#170e2a',0)
 for(let i=-7;i<=7;i++)line(c,[[250+i*42,350],[250+i*90,400]],'#ff699348')
 for(let y=354;y<400;y+=13)line(c,[[0,y],[500,y]],'#ff69934a')
 line(c,[[0,350],[500,350]],'#ffbe85',3)
 }
}
export function planet(c,x,y,r){
 glow(c,x,y,r*1.72,'#2a89fc82')
 circle(c,x,y,r,gradient(c,x-r*.7,y-r*.7,x+r*.35,y+r*.8,['#c5fbff','#35bcff','#3e43bb','#171849','#09112b']))
 c.save();c.beginPath();c.arc(x,y,r,0,tau);c.clip();c.translate(x,y);c.rotate(-.38)
 for(let i=-5;i<6;i++)line(c,[[-r,i*r*.18],[0,i*r*.18+r*.09],[r,i*r*.18-r*.1]],i%2?'#071a5635':'#8efaff1e',r*.12)
 c.restore();ring(c,x,y,r,'#98faff95',1.5)
}
export function ship(c,x,y,angle,scale=1){
 c.save();c.translate(x,y);c.rotate(angle);c.scale(scale,scale)
 glow(c,-17,0,35,'#56faffba')
 line(c,[[-12,-7],[-43,0],[-12,7]],'#49c5ff',0,true)
 line(c,[[-12,-4],[-31,0],[-12,4]],'#ecfffc',0,true)
 line(c,[[-16,-18],[24,0],[-16,18],[-10,0]],'#ecfbff',0,true)
 line(c,[[-16,18],[24,0],[-10,0]],'#78aaff',0,true)
 line(c,[[-8,-6],[11,0],[-8,6]],'#123775',0,true);c.restore()
}
export function runner(c,x,y,scale,phase){
 c.save();c.translate(x,y);c.scale(scale,scale);c.rotate(.09);c.lineCap='round';c.lineJoin='round'
 line(c,[[-10,-34],[-29,-36],[-47,-29],[-53,-33]],'#ff5475',5)
 for(const side of [-1,1]){
 const swing=Math.sin(phase)*side
 line(c,[[0,-15],[swing*10,-9],[swing*14-5,-2-Math.abs(swing*4)]],side===1?'#effcff':'#6689cc',7)
 line(c,[[0,-29],[-swing*11,-22],[-swing*15+4,-28]],side===1?'#90e5ff':'#758ad5',6)
 }
 rect(c,-10,-36,21,23,'#d9fbff',7)
 rect(c,-6,-31,13,11,'#314785',4);circle(c,1,-26,3,'#48fbff')
 rect(c,-14,-61,35,28,gradient(c,0,-61,0,-33,['#fff','#76c9ff']),10)
 rect(c,-4,-55,26,16,'#101a3e',7)
 rect(c,5,-51,13,4,'#7fffff',2);c.restore()
}
export function catcher(c,x,y,scale=1){
 c.save();c.translate(x,y);c.scale(scale,scale)
 glow(c,0,1,58,'#fca7355e')
 line(c,[[-43,-6],[-29,21],[29,21],[43,-6]],gradient(c,0,-6,0,21,['#fff7b2','#ff9910','#7d3a0d']),0,true)
 rect(c,-44,-9,88,12,'#ffdb6a',6);rect(c,-37,-7,74,7,'#662a0c',4)
 rect(c,-23,9,46,4,'#ffe58c',2);c.restore()
}
export function posters(){
 for(const canvas of document.querySelectorAll('[data-art]')){
 const c=canvas.getContext('2d'),slug=canvas.dataset.art
 c.scale(1.84,1.84);c.translate(0,-75);sky(c,slug)
 const tone=tones[slug]
 for(let i=0;i<12;i++)line(c,[[0,340+i*10],[500,90+i*9]],tone+'19',1.5)
 if(slug==='prism'){
 for(const [x,y,r,k,a] of [[96,207,35,3,.3],[384,202,46,1,.4],[159,247,52,2,-.3],[315,236,56,4,.35],[180,145,43,1,-.3],[286,140,37,3,.4],[232,197,76,0,.18]]){
 glow(c,x,y,r*1.6,palette[k]+'65');gem(c,x,y,r,k,a)
 }
 }else if(slug==='orbit'){
 for(const r of [80,112,152])ring(c,250,203,r,'#77d9ff85',1.4)
 planet(c,250,204,62);ring(c,250,203,112,'#65f6ff',4,2.3,3.53);ship(c,146,159,-1.1,1.15)
 for(const a of [-.58,.04,.55])spark(c,250+112*Math.cos(a),203+112*Math.sin(a),15,'#ffdf65')
 }else if(slug==='memory'){
 for(const [x,y,a,k] of [[140,212,-.27,1],[351,207,.25,1],[245,196,-.03,3]]){
 c.save();c.translate(x,y);c.rotate(a);rect(c,-61,-79,122,164,'#055968',14)
 rect(c,-61,-84,122,164,gradient(c,-58,-86,40,85,['#297d77','#031831']),14,'#6affe1')
 rect(c,-53,-76,106,147,'#101e36',11,'#4baab9');gem(c,0,0,44,k);c.restore()
 }
 }else if(slug==='runner'){
 runner(c,212,299,2.83,1.24);coin(c,327,158,25,-.1);coin(c,391,182,17,.2)
 }else{
 catcher(c,250,249,2.3)
 for(const [x,y,r] of [[103,170,20],[166,198,28],[252,149,47],[342,188,24],[391,237,16]])coin(c,x,y,r,(x-230)/300)
 }
 for(let i=0;i<11;i++)spark(c,(i*133+52)%470,110+(i*67)%190,i%3*3+3,'#fffbd5bc')
 }
}
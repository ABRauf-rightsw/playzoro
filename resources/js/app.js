import './mining'
import './schedule'
import Alpine from 'alpinejs'
import {createIcons,PanelLeft,LogOut,CalendarDays,X,Check,ChevronDown,ArrowRight,ArrowUpRight,Bell,Menu,CirclePlay,ShieldCheck,Sparkles,Pickaxe,Gamepad2,Gift,Gem,Layers,Zap,Coins,Mail,Activity,CircleHelp,LayoutDashboard,Wallet,Headphones,User,CreditCard,Trophy,Users,History,ChevronRight,Award} from 'lucide'
createIcons({icons:{PanelLeft,LogOut,CalendarDays,X,Check,ChevronDown,ArrowRight,ArrowUpRight,Bell,Menu,CirclePlay,ShieldCheck,Sparkles,Pickaxe,Gamepad2,Gift,Gem,Layers,Zap,Coins,Mail,Activity,CircleHelp,LayoutDashboard,Wallet,Headphones,User,CreditCard,Trophy,Users,History,ChevronRight,Award}})
window.Alpine=Alpine;Alpine.start()
const core=document.querySelector('[data-core]')
if(core && !document.body.classList.contains('still') && matchMedia('(min-width: 800px) and (prefers-reduced-motion: no-preference)').matches&&!navigator.connection?.saveData){
 const enhance=()=>import('./scene').then(m=>m.scene(core)).catch(()=>{})
 const scheduleScene=()=>{
  if('requestIdleCallback' in window)window.requestIdleCallback(enhance,{timeout:2500})
  else setTimeout(enhance,350)
 }
 if(document.readyState==='complete')scheduleScene()
 else window.addEventListener('load',scheduleScene,{once:true})
}
const game=document.querySelector('[data-game]')
if(game)import('./games').then(m=>m.arena(game))
const firstPoster=document.querySelector('[data-art]')
if(firstPoster){
 const draw=()=>import('./arcade/art').then(m=>m.posters())
 if('IntersectionObserver' in window){
  const observer=new IntersectionObserver(([entry])=>{if(entry.isIntersecting){observer.disconnect();draw()}},{rootMargin:'500px'})
  observer.observe(firstPoster)
 }else draw()
}
document.querySelectorAll('[data-ad]').forEach(el=>{
 const track=event=>fetch('/ad/'+el.dataset.ad+'/'+event,{method:'POST',keepalive:true,headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content}})
 el.querySelector('[data-sponsor-link]')?.addEventListener('click',()=>track('click'))
 const frame=el.querySelector('iframe')
 let visible=false, loaded=!frame
 function count(){
  if(visible&&loaded){track('impression');obs.disconnect();window.removeEventListener('message',network)}
 }
 function network(event){
  if(event.source!==frame.contentWindow)return
  if(event.data==='zoro-ad-loaded'){loaded=true;count()}
  if(event.data==='zoro-ad-error'){obs.disconnect();el.hidden=true;window.removeEventListener('message',network)}
 }
 const obs=new IntersectionObserver(([e])=>{visible=e.intersectionRatio>=.5;count()},{threshold:.5})
 if(frame)window.addEventListener('message',network)
 obs.observe(el)
})
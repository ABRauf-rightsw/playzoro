import {chromium} from 'playwright'
import {spawn,execFileSync} from 'node:child_process'
import {randomBytes} from 'node:crypto'
import {once} from 'node:events'
import assert from 'node:assert/strict'
const env={...process.env,APP_ENV:'testing',APP_URL:'http://127.0.0.1:8041',DB_DATABASE:'playzoro_qa_1210',DB_CONNECTION:'mysql',MAIL_MAILER:'array',QUEUE_CONNECTION:'sync',SESSION_COOKIE:'qa_session'}
const server=spawn('php',['-S','127.0.0.1:8041','../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'],{cwd:'public',env,stdio:'ignore'})
let browser
try{
browser=await chromium.launch({channel:'chrome',headless:true})
const page=await browser.newPage({baseURL:env.APP_URL})
page.on('pageerror',e=>{console.error(e);process.exitCode=1})
const suffix=randomBytes(6).toString('hex'),email=suffix+'@example.test',password=randomBytes(24).toString('hex')
await page.goto('/register')
for(const [key,value] of Object.entries({email,password,password_confirmation:password,name:'QA Player',phone:'0300'+String(Math.floor(Math.random()*1e7)).padStart(7,'0')}))await page.locator('[name='+key+']').fill(value,{timeout:5000})
await page.locator('[name=terms]').check()
await page.locator('main form button:not([type=button])').click()
await page.waitForURL('**/verify-email',{timeout:8000})
const args=['tests/qa-account.php',email]
execFileSync('php',[...args,'promote'],{env})
await Promise.all(['a','a','b','c'].map(async key=>{const process=spawn('php',[...args,'credit',key],{env,stdio:'inherit'});assert.equal((await once(process,'exit'))[0],0)}))
execFileSync('php',[...args,'check'],{env})
console.log('Concurrent credits and duplicate retry passed')
for(const width of process.env.GAME_ONLY?[]:[1440,820,390]){
 await page.setViewportSize({width,height:900})
 for(const path of ['/portal','/portal/mining','/portal/games','/portal/daily','/admin','/admin/users','/admin/plans']){
 const response=await page.goto(path)
 await page.waitForSelector('main h1',{timeout:5000})
 const actual=await page.evaluate(()=>document.documentElement.scrollWidth)
 console.log(width,path,response.status(),actual)
 if(response.status()!==200||actual>width)process.exitCode=1
 if(path==='/portal'||path==='/admin')await page.screenshot({path:'storage/app/'+path.slice(1)+width+'.png'})
 }
}
await page.setViewportSize({width:390,height:900})
await page.goto('/portal/games?game=memory')
page.on('response',async r=>{if(r.url().includes('/play/finish'))console.log('Finish',r.status(),(await r.text()).slice(0,250))})
await page.waitForFunction(()=>document.querySelector('[data-game] button')?.onclick!=null)
const pending=page.waitForResponse(r=>r.url().includes('/play/'))
await page.locator('[data-game] button').click()
const {events}=await (await pending).json()
await page.locator('canvas').waitFor({state:'visible'})
await page.locator('canvas').evaluate(el=>el.scrollIntoView({block:'center',behavior:'instant'}))
const rect=await page.locator('canvas').boundingBox()
for(const v of new Set(events))for(const [i,x] of events.entries())if(x===v){await page.mouse.click(rect.x+(i%4+.5)*rect.width/4,rect.y+(200+(Math.floor(i/4)-.5)*96)*rect.height/400);await page.waitForTimeout(250)}
console.log(rect,await page.locator('output').innerText());await page.getByText(/100 points/).waitFor({timeout:7000})
console.log('Memory round completed and scored')
for(const slug of ['runner','catch']){
 await page.goto('/portal/games?game='+slug)
 await page.waitForFunction(()=>document.querySelector('[data-game] button')?.onclick!=null)
 const result=page.waitForResponse(r=>r.url().includes('/play/finish'),{timeout:70000})
 await page.locator('[data-game] button').click()
 await page.locator('canvas').waitFor({state:'visible'})
 await page.keyboard.press(slug==='runner'?'Space':'ArrowRight')
 const response=await result
 assert.equal(response.status(),200)
 console.log(slug,'round completed',await response.json())
}
}finally{server.kill();await browser?.close()}
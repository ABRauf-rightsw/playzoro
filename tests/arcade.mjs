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
execFileSync('php',[...args,'arcade'],{env})
page.setDefaultTimeout(12000)
for(const width of [1440,820,390]){
 await page.setViewportSize({width,height:900})
 await page.goto('/portal/games',{waitUntil:'networkidle'})
 assert.equal(await page.locator('.cabinet').count(),5)
 assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth),width)
 await page.screenshot({path:'storage/app/arcade-'+width+'.png',fullPage:true})
}
for(const slug of ['prism','orbit','memory','runner','catch']){
 await page.goto('/portal/games?game='+slug)
 await page.waitForFunction(()=>document.querySelector('[data-start]')?.onclick!=null)
 console.log('Playing',slug)
 const opening=page.waitForResponse(r=>r.url().includes('/play/'),{timeout:20000})
 opening.catch(()=>{})
 const finished=page.waitForResponse(r=>r.url().endsWith('/play/finish'),{timeout:40000})
 finished.catch(()=>{})
 await page.locator('[data-start]').click()
 const startResponse=await opening
 assert.equal(startResponse.status(),200,slug+' start')
 const {events}=await startResponse.json()
 await page.locator('.playing').waitFor()
 const b=await page.locator('[data-board]').boundingBox()
 const tap=(x,y)=>page.mouse.click(b.x+x*b.width/500,b.y+y*b.height/400)
 await page.waitForTimeout(360)
 if(slug==='prism'){
  const {hint}=await import('../resources/js/arcade/prism.js')
  const pair=hint(events.board)
  assert.equal(pair.length,2)
  for(const i of pair)await tap(85+i%7*55,35+Math.floor(i/7)*55)
 }else if(slug==='orbit'){await tap(250,200)}
 else if(slug==='runner'){await page.keyboard.press('Space')}
 else if(slug==='catch'){await tap(events[0][1]*100+50,320);await page.keyboard.press('ArrowRight')}
 if(slug==='memory'){
  for(const v of [...new Set(events)].slice(0,2))for(const [i,x] of events.entries())if(x===v){await tap(76+i%4*116,200+(Math.floor(i/4)-.5)*96);await page.waitForTimeout(245)}
 }
 await page.waitForTimeout(500)
 await page.screenshot({path:'storage/app/arcade-'+slug+'.png'})
 if(slug==='memory'){
  for(const v of [...new Set(events)].slice(2))for(const [i,x] of events.entries())if(x===v){await tap(76+i%4*116,200+(Math.floor(i/4)-.5)*96);await page.waitForTimeout(245)}
 }
 const response=await finished
 assert.equal(response.status(),200,slug)
 const {score,reward}=await response.json()
 console.log(slug,score,reward)
 if(slug==='prism')assert(score>0)
 if(slug==='memory')assert.equal(score,100)
 assert.equal(Number(await page.locator('[data-score]').textContent()),score)
 await page.getByText(score+' points',{exact:true}).waitFor()
 await page.getByRole('button',{name:'Play again'}).waitFor()
}
}finally{server.kill();await browser?.close()}
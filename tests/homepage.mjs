import {chromium} from 'playwright'
import assert from 'node:assert/strict'
const browser=await chromium.launch({channel:'chrome',headless:true})
try{
const page=await browser.newPage({reducedMotion:'reduce'})
page.on('pageerror',e=>{console.error(e.message);process.exitCode=1})
await page.goto('http://127.0.0.1:8040/',{waitUntil:'networkidle'})
for(const width of [1440,820,390,320]){
 await page.setViewportSize({width,height:900})
 const plans=page.locator('[data-plan]')
 for(const option of await plans.all()){
  await option.locator('button').click()
  await option.locator('.plan-terms').waitFor({state:'visible',timeout:3500})
  assert.equal(await page.locator('.plan-terms:visible').count(),1)
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth),width)
 }
 console.log(width,await plans.count(),'plans expanded and checked')
 if(width===1440||width===390){
  await page.locator('[data-plan="premium"] button').click()
  await page.locator('[data-plan="premium"] .plan-terms').waitFor({state:'visible',timeout:3500})
  await page.locator('#plans-section').screenshot({path:'storage/app/plans-'+width+'.png'})
  if(width===1440)await page.locator('#games-section').screenshot({path:'storage/app/arena.png'})
 }
}
const demo=page.locator('.demo button')
await demo.click()
assert(await demo.isDisabled())
await page.waitForFunction(()=>!document.querySelector('.demo button').disabled,{timeout:16000})
console.log('Demo completed',await demo.innerText())
}finally{await browser.close()}
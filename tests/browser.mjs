import {chromium} from 'playwright'
const browser=await chromium.launch({channel:'chrome',headless:true})
try{
const page=await browser.newPage()
page.on('pageerror',e=>console.log('ERROR',e.message))
for(const width of [1440,820,390]){
 await page.setViewportSize({width,height:900})
 for(const path of ['/','/login','/register','/policy/terms']){
 const res=await page.goto('http://127.0.0.1:8040'+path,{waitUntil:'networkidle',timeout:60000})
 const layout=await page.evaluate(()=>[document.documentElement.scrollWidth,document.querySelector('h1')?.innerText,!!document.querySelector('.loaded')])
 console.log(width,path,res.status(),layout)
 if(res.status()!==200||layout[0]>width)process.exitCode=1
 if(path==='/')await page.screenshot({path:'storage/app/test-'+width+'.png'})
 }
}
}finally{await browser.close()}
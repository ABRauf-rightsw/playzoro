export function showSponsor(placement, action, timed = false) {
    const template = document.querySelector('template[data-break="'+placement+'"]')
    if (!template || !window.HTMLDialogElement) return Promise.resolve(true)
    if (document.querySelector('.sponsor-pause')) return Promise.resolve(false)
    return new Promise(resolve => {
        const dialog = document.createElement('dialog')
        dialog.className = 'sponsor-pause'
        dialog.setAttribute('aria-label', 'Advertisement')
        dialog.innerHTML = '<div class="row"><b>Advertisement</b><small></small></div><div class="sponsor-content"></div><p></p><div class="row"><button class="ghost" type="button">Cancel</button><button type="button" disabled></button></div>'
        const [cancel, proceed] = dialog.querySelectorAll('button')
        const slot = dialog.querySelector('.sponsor-content')
        const clock = dialog.querySelector('small')
        const track = event => fetch('/ad/'+template.dataset.adId+'/'+event,{
            method:'POST',keepalive:true,headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content}
        }).catch(()=>{})
        let timer, done=false
        function close(ok) {
            if (done) return
            done=true
            clearInterval(timer)
            window.removeEventListener('message',onNetwork)
            dialog.close()
            dialog.remove()
            resolve(ok)
        }
        dialog.addEventListener('cancel',event=>{event.preventDefault();close(timed)})
        cancel.hidden=timed
        cancel.onclick=()=>close(false)
        proceed.textContent=action
        proceed.onclick=()=>close(true)
        dialog.querySelector('p').textContent=timed?'Game paused. Your round resumes automatically.':'No ad click or purchase is required.'
        document.body.append(dialog)
        dialog.showModal()
        const fragment=template.content.cloneNode(true)
        const banner=fragment.querySelector('img')
        const frame=fragment.querySelector('iframe')
        if (banner) {
            banner.loading='eager'
            banner.onload=()=>{if(!done)track('impression')}
            banner.onerror=()=>{slot.textContent='Advertisement unavailable';unlock()}
            fragment.querySelector('a').onclick=()=>track('click')
        }
        function onNetwork(event){
            if(done || !frame || event.source!==frame.contentWindow)return
            if(event.data==='zoro-ad-loaded')track('impression')
            if(event.data==='zoro-ad-error'){
                slot.textContent='Advertisement unavailable'
                unlock()
            }
        }
        if(frame){
            frame.loading='eager'
            window.addEventListener('message',onNetwork)
        }
        slot.append(fragment)
        const until=performance.now()+1000*Number(template.dataset.duration)
        function unlock(){
            clearInterval(timer)
            if(timed){close(true);return}
            clock.textContent='Ready'
            proceed.disabled=false
        }
        function update(){
            const seconds=Math.ceil((until-performance.now())/1000)
            if(seconds<=0){unlock();return}
            clock.textContent=(timed?'Resuming in ':'Ready in ')+seconds+'s'
        }
        timer=setInterval(update,150)
        update()
    })
}
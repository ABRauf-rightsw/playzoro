import {showSponsor} from './sponsor'

const panel = document.querySelector('[data-mining]')
if (panel) {
    const loaded = Date.now()
    const clocks = [...panel.querySelectorAll('[data-due]')]
    let leaving = false
    function update() {
        if (leaving) return
        const now = Number(panel.dataset.now) + Math.floor((Date.now() - loaded) / 1000)
        let refresh = now >= Number(panel.dataset.refresh)
        for (const clock of clocks) {
            const left = Math.max(0, Number(clock.dataset.due) - now)
            clock.textContent = [Math.floor(left / 60), left % 60].map(n => String(n).padStart(2, '0')).join(':')
            clock.nextElementSibling.value = Number(clock.dataset.duration) - left
            if (!left) refresh = true
        }
        if (refresh && !document.hidden && navigator.onLine) {
            leaving = true
            location.reload()
        }
    }
    document.querySelectorAll('form[action="/action/mine"]').forEach(form => {
        let ready = false
        form.addEventListener('submit', async event => {
            if (!ready && document.querySelector('template[data-break="mining-start"]')) {
                event.preventDefault()
                if (await showSponsor('mining-start', 'Start mining')) {
                    ready = true
                    form.requestSubmit()
                }
                return
            }
            leaving = true
            const button = form.querySelector('button')
            button.disabled = true
            button.textContent = 'Starting…'
        })
    })
    window.addEventListener('pageshow', event => { if (event.persisted) location.reload() })
    document.addEventListener('visibilitychange', update)
    setInterval(update, 1000)
    update()
}
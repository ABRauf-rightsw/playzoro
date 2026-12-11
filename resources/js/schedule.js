const strip = document.querySelector('[data-schedule]')
if (strip) {
    const start = performance.now()
    const local = new Intl.DateTimeFormat('en-GB', {
        timeZone: strip.dataset.zone, hourCycle: 'h23',
        hour: '2-digit', minute: '2-digit', second: '2-digit'
    })
    const slots = JSON.parse(strip.dataset.schedule).map(value => {
        const [hours, minutes] = value.split(':').map(Number)
        return hours * 3600 + minutes * 60
    })
    const labels = [...strip.querySelectorAll('[data-slot]')]
    const duration = Number(strip.dataset.window) * 60
    const heading = strip.querySelector('[data-next]')
    const countdown = strip.querySelector('[data-countdown]')
    const pad = n => String(n).padStart(2, '0')
    function tick() {
        const clock = local.format(new Date(Number(strip.dataset.now) * 1000 + performance.now() - start))
        const [h,m,s] = clock.split(':').map(Number)
        const now = h * 3600 + m * 60 + s
        const current = slots.findIndex(slot => slot <= now && now < slot + duration)
        const next = slots.findIndex(slot => slot > now)
        const open = current >= 0
        const highlighted = open ? current : Math.max(0, next)
        const target = open ? Math.min(86400, slots[current] + duration) : next < 0 ? slots[0] + 86400 : slots[next]
        const left = target - now
        labels.forEach((label, i) => {
            label.classList.toggle('next', i === highlighted)
            label.classList.toggle('live', i === current)
        })
        heading.textContent = open ? 'Window closes in' : 'Next window in'
        countdown.textContent = [Math.floor(left/3600),Math.floor(left/60)%60,left%60].map(pad).join(':')
    }
    tick()
    setInterval(tick, 1000)
}
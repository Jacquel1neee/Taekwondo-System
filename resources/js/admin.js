import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

const date = document.getElementById('clock-date');
const time = document.getElementById('clock-time');

if (date && time) {
    const tick = () => {
        const now = new Date();
        date.textContent = now.toLocaleDateString('en-GB', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
        time.textContent = now.toLocaleTimeString('en-GB');
    };

    tick();
    setInterval(tick, 1000);
}

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

Chart.defaults.font.family = "'Plus Jakarta Sans Variable', system-ui, sans-serif";
Chart.defaults.color = '#77777F';

Alpine.start();

// Forms marked with `data-loading` disable their submit buttons after submit
// to prevent double submissions (important for stock and order actions).
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-loading')) {
        return;
    }

    setTimeout(() => {
        document.querySelectorAll(`[type="submit"][form="${form.id}"]`).forEach((b) => (b.disabled = true));
        form.querySelectorAll('[type="submit"]').forEach((button) => {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        });
    }, 0);
});

// Going Back to a form restores it from cache with its buttons still disabled. Re-enable them.
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }

    document.querySelectorAll('[type="submit"][aria-busy], [type="submit"]:disabled').forEach((button) => {
        button.disabled = false;
        button.removeAttribute('aria-busy');
    });
});

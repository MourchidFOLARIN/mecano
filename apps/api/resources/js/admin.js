import Chart from 'chart.js/auto';

const sidebar = document.querySelector('[data-admin-sidebar]');
document.querySelector('[data-admin-open]')?.addEventListener('click', () => {
    sidebar?.classList.remove('-translate-x-full');
});
document.querySelector('[data-admin-close]')?.addEventListener('click', () => {
    sidebar?.classList.add('-translate-x-full');
});

const dialog = document.querySelector('[data-confirm-dialog]');
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (form.dataset.confirmed === '1' || !dialog) return;
        event.preventDefault();
        dialog.querySelector('[data-confirm-text]').textContent = form.dataset.confirm;
        dialog.showModal();
        dialog.addEventListener('close', () => {
            if (dialog.returnValue === 'confirm') {
                form.dataset.confirmed = '1';
                form.submit();
            }
        }, { once: true });
    });
});

document.querySelectorAll('form[data-loading-form]').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('[data-loading-label]');
        if (!button) return;
        button.disabled = true;
        button.textContent = button.getAttribute('data-loading-label');
    });
});

document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    const labels = JSON.parse(canvas.dataset.labels || '[]');
    const values = JSON.parse(canvas.dataset.values || '[]');
    new Chart(canvas, {
        type: canvas.dataset.chart === 'bar' ? 'bar' : 'line',
        data: {
            labels,
            datasets: [{
                data: values,
                borderColor: '#F28C28',
                backgroundColor: '#F28C28',
                tension: 0.3,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
});

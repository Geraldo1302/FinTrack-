// Di dalam mata_uang.js, pastikan logika chart terlihat seperti ini:
const ctx = document.getElementById('financeChart');
if (ctx) {
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: JSON.parse(ctx.dataset.labels),
            datasets: [
                {
                    label: 'Pemasukan',
                    data: JSON.parse(ctx.dataset.pemasukan),
                    borderColor: '#10b981', // Hijau terang
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    fill: true,
                    tension: 0.4 // Membuat garis melengkung halus
                },
                {
                    label: 'Pengeluaran',
                    data: JSON.parse(ctx.dataset.pengeluaran),
                    borderColor: '#f43f5e', // Merah terang
                    backgroundColor: 'rgba(244, 63, 94, 0.1)',
                    fill: true,
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.1)' } },
                x: { grid: { display: false } }
            }
        }
    });
}
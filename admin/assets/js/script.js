document.addEventListener('DOMContentLoaded', () => {
    const labels = Object.keys(statsData);
    const data = Object.values(statsData);

    if (data.every(value => value === 0)) {
        const chartContainer = document.querySelector('.bg-white');
        const chartElement = document.getElementById('videoChart');
        if (chartElement) chartElement.remove();
        chartContainer.insertAdjacentHTML(
            'beforeend',
            '<p class="text-gray-500 text-center">No uploads in the last 7 days.</p>'
        );
    } else {
        const ctx = document.getElementById('videoChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Videos Uploaded',
                    data: data,
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Upload Statistics Over Last 7 Days',
                        align: 'start',
                        font: {
                            size: 16
                        }
                    }
                },
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Days'
                        }
                    },
                    y: {
                        title: {
                            display: true,
                            text: 'Number of Uploads'
                        },
                        beginAtZero: true
                    }
                }
            }
        });
    }
});

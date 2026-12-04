<?php include 'includes/header.php'; ?>

    <!-- Top Header -->
    <h1 style="margin-top: 0; font-size: 20px; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">Performance Overview</h1>
    <p style="margin-top: 0; font-size: 13px; color: var(--text-gray); margin-bottom: 25px;">Insights and analytics from your AI projects.</p>

    <!-- Top 4 Stat Cards -->
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 25px;">
        <!-- Card 1 -->
        <div style="background: white; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <div style="width: 40px; height: 40px; border-radius: 8px; background: #dcfce7; color: #16a34a; display: flex; justify-content: center; align-items: center; font-size: 18px;"><i class="fa-regular fa-circle-check"></i></div>
            <div>
                <h2 style="margin: 0; font-size: 18px; color: var(--text-dark); font-weight: 700;">4</h2>
                <p style="margin: 0; font-size: 11px; color: var(--text-gray); font-weight: 500;">Completed Projects</p>
            </div>
        </div>
        <!-- Card 2 -->
        <div style="background: white; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <div style="width: 40px; height: 40px; border-radius: 8px; background: #fef3c7; color: #d97706; display: flex; justify-content: center; align-items: center; font-size: 18px;"><i class="fa-solid fa-star"></i></div>
            <div>
                <h2 style="margin: 0; font-size: 18px; color: var(--text-dark); font-weight: 700;">4.8/5</h2>
                <p style="margin: 0; font-size: 11px; color: var(--text-gray); font-weight: 500;">Avg. Freelancer Rating</p>
            </div>
        </div>
        <!-- Card 3 -->
        <div style="background: white; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <div style="width: 40px; height: 40px; border-radius: 8px; background: #e0f2fe; color: #0284c7; display: flex; justify-content: center; align-items: center; font-size: 18px;"><i class="fa-solid fa-chart-simple"></i></div>
            <div>
                <h2 style="margin: 0; font-size: 18px; color: var(--text-dark); font-weight: 700;">92%</h2>
                <p style="margin: 0; font-size: 11px; color: var(--text-gray); font-weight: 500;">Project Success Rate</p>
            </div>
        </div>
        <!-- Card 4 -->
        <div style="background: white; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <div style="width: 40px; height: 40px; border-radius: 8px; background: #ffedd5; color: #ea580c; display: flex; justify-content: center; align-items: center; font-size: 18px;"><i class="fa-solid fa-wallet"></i></div>
            <div>
                <h2 style="margin: 0; font-size: 16px; color: var(--text-dark); font-weight: 700;">LKR 830,000</h2>
                <p style="margin: 0; font-size: 11px; color: var(--text-gray); font-weight: 500;">Total Spent</p>
            </div>
        </div>
    </div>

    <!-- Bottom Charts Section -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        
        <!-- Left: Line Chart -->
        <div style="background: white; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <h3 style="margin: 0 0 15px 0; font-size: 14px; color: var(--text-dark);">Project Completion Trend</h3>
            <div style="height: 250px;">
                <canvas id="lineChart"></canvas>
            </div>
        </div>

        <!-- Right: Donut Chart -->
        <div style="background: white; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <h3 style="margin: 0 0 15px 0; font-size: 14px; color: var(--text-dark);">Spending by AI Category</h3>
            <div style="display: flex; align-items: center; justify-content: center; height: 250px; position: relative;">
                <canvas id="donutChart"></canvas>
                <!-- Text in the middle of donut -->
                <div style="position: absolute; text-align: center;">
                    <div style="font-size: 11px; color: var(--text-gray); font-weight: 500;">LKR</div>
                    <div style="font-size: 16px; color: var(--text-dark); font-weight: 700;">830,000</div>
                </div>
            </div>
        </div>

    </div>

</main>
</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // 1. Line Chart Setup
    const ctxLine = document.getElementById('lineChart').getContext('2d');
    new Chart(ctxLine, {
        type: 'line',
        data: {
            labels: ['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            datasets: [{
                label: 'Projects',
                data: [1, 2, 2, 3, 3, 4],
                borderColor: '#0ea5e9',
                backgroundColor: 'rgba(14, 165, 233, 0.1)',
                borderWidth: 2,
                tension: 0.4, // Smooth curve
                fill: true,
                pointBackgroundColor: '#0ea5e9',
                pointRadius: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, max: 8, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });

    // 2. Donut Chart Setup
    const ctxDonut = document.getElementById('donutChart').getContext('2d');
    new Chart(ctxDonut, {
        type: 'doughnut',
        data: {
            labels: ['Machine Learning (42%)', 'Computer Vision (24%)', 'NLP (18%)', 'Data Analytics (16%)'],
            datasets: [{
                data: [42, 24, 18, 16],
                backgroundColor: ['#3b82f6', '#f59e0b', '#8b5cf6', '#10b981'],
                borderWidth: 0,
                cutout: '75%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        boxWidth: 8,
                        usePointStyle: true,
                        font: { size: 10, family: 'Segoe UI' },
                        color: '#64748b'
                    }
                }
            }
        }
    });
</script>

</body>
</html>
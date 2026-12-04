<?php include 'includes/header.php'; ?>

    <!-- Top Header -->
    <h1 style="margin-top: 0; font-size: 20px; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">Payments</h1>
    <p style="margin-top: 0; font-size: 13px; color: var(--text-gray); margin-bottom: 25px;">View and manage project payments.</p>

    <!-- Top 3 Stat Cards -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 25px;">
        <!-- Card 1: Total Spent -->
        <div style="background: white; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 15px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <div style="width: 45px; height: 45px; border-radius: 50%; background: #ffedd5; color: var(--orange); display: flex; justify-content: center; align-items: center; font-size: 20px;">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <div>
                <h2 style="margin: 0; font-size: 18px; color: var(--text-dark); font-weight: 700;">LKR 830,000</h2>
                <p style="margin: 2px 0 0 0; font-size: 12px; color: var(--text-gray); font-weight: 500;">Total Spent</p>
            </div>
        </div>

        <!-- Card 2: Completed -->
        <div style="background: white; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 15px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <div style="width: 45px; height: 45px; border-radius: 50%; background: #dcfce7; color: #16a34a; display: flex; justify-content: center; align-items: center; font-size: 20px;">
                <i class="fa-regular fa-circle-check"></i>
            </div>
            <div>
                <h2 style="margin: 0; font-size: 18px; color: var(--text-dark); font-weight: 700;">LKR 480,000</h2>
                <p style="margin: 2px 0 0 0; font-size: 12px; color: var(--text-gray); font-weight: 500;">Completed</p>
            </div>
        </div>

        <!-- Card 3: Pending -->
        <div style="background: white; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 15px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <div style="width: 45px; height: 45px; border-radius: 50%; background: #fef3c7; color: #d97706; display: flex; justify-content: center; align-items: center; font-size: 20px;">
                <i class="fa-regular fa-clock"></i>
            </div>
            <div>
                <h2 style="margin: 0; font-size: 18px; color: var(--text-dark); font-weight: 700;">LKR 350,000</h2>
                <p style="margin: 2px 0 0 0; font-size: 12px; color: var(--text-gray); font-weight: 500;">Pending</p>
            </div>
        </div>
    </div>

    <!-- Payments Table -->
    <div style="background: white; border-radius: 8px; border: 1px solid #f1f5f9; box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead style="background: #f8fafc; border-bottom: 1px solid var(--border-color); font-size: 11px; color: var(--text-gray); text-transform: uppercase; letter-spacing: 0.5px;">
                <tr>
                    <th style="padding: 12px 20px; font-weight: 600;">Payment ID</th>
                    <th style="padding: 12px 20px; font-weight: 600;">Project</th>
                    <th style="padding: 12px 20px; font-weight: 600;">Amount</th>
                    <th style="padding: 12px 20px; font-weight: 600;">Date</th>
                    <th style="padding: 12px 20px; font-weight: 600;">Status</th>
                </tr>
            </thead>
            <tbody style="font-size: 13px; color: var(--text-dark);">
                
                <!-- Row 1 -->
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 15px 20px; font-weight: 600; color: var(--text-gray);">PAY-1004</td>
                    <td style="padding: 15px 20px; font-weight: 600;">Document Summarization Web App</td>
                    <td style="padding: 15px 20px; font-weight: 500;">LKR 180,000</td>
                    <td style="padding: 15px 20px; color: var(--text-gray);">15 Dec 2026</td>
                    <td style="padding: 15px 20px;">
                        <span style="background: #dcfce7; color: #16a34a; padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600;">Completed</span>
                    </td>
                </tr>

                <!-- Row 2 -->
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 15px 20px; font-weight: 600; color: var(--text-gray);">PAY-1003</td>
                    <td style="padding: 15px 20px; font-weight: 600;">Plant Disease Detection with CV</td>
                    <td style="padding: 15px 20px; font-weight: 500;">LKR 300,000</td>
                    <td style="padding: 15px 20px; color: var(--text-gray);">10 Dec 2026</td>
                    <td style="padding: 15px 20px;">
                        <span style="background: #dcfce7; color: #16a34a; padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600;">Completed</span>
                    </td>
                </tr>

                <!-- Row 3 -->
                <tr>
                    <td style="padding: 15px 20px; font-weight: 600; color: var(--text-gray);">PAY-1002</td>
                    <td style="padding: 15px 20px; font-weight: 600;">Sales Forecasting with ML</td>
                    <td style="padding: 15px 20px; font-weight: 500;">LKR 200,000</td>
                    <td style="padding: 15px 20px; color: var(--text-gray);">04 Dec 2026</td>
                    <td style="padding: 15px 20px;">
                        <span style="background: #ffedd5; color: #ea580c; padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600;">Pending</span>
                    </td>
                </tr>

            </tbody>
        </table>
    </div>

</main>
</div>
</body>
</html>
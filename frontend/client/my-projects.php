<?php include 'includes/header.php'; ?>

    <!-- Top Header Row -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
        <div>
            <h1 style="margin-top: 0; font-size: 20px; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">My Projects</h1>
            <p style="margin-top: 0; font-size: 13px; color: var(--text-gray);">View and manage all your projects.</p>
        </div>
        <a href="post-project.php" style="background: var(--orange); color: white; text-decoration: none; padding: 8px 16px; border-radius: 5px; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
            <i class="fa-solid fa-plus"></i> Post New Project
        </a>
    </div>

    <!-- Tabs (Visual Only for now) -->
    <div style="display: flex; gap: 25px; border-bottom: 1px solid var(--border-color); margin-bottom: 20px;">
        <a href="#" style="text-decoration: none; color: var(--orange); font-size: 13px; font-weight: 600; padding-bottom: 10px; border-bottom: 2px solid var(--orange);">All Projects (12)</a>
        <a href="#" style="text-decoration: none; color: var(--text-gray); font-size: 13px; font-weight: 500; padding-bottom: 10px;">Open (5)</a>
        <a href="#" style="text-decoration: none; color: var(--text-gray); font-size: 13px; font-weight: 500; padding-bottom: 10px;">In Progress (3)</a>
        <a href="#" style="text-decoration: none; color: var(--text-gray); font-size: 13px; font-weight: 500; padding-bottom: 10px;">Completed (4)</a>
    </div>

    <!-- Table Card -->
    <div style="background: white; border-radius: 8px; border: 1px solid #f1f5f9; box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead style="background: #f8fafc; border-bottom: 1px solid var(--border-color); font-size: 11px; color: var(--text-gray); text-transform: uppercase; letter-spacing: 0.5px;">
                <tr>
                    <th style="padding: 12px 20px; font-weight: 600;">Project Title</th>
                    <th style="padding: 12px 20px; font-weight: 600;">Freelancer</th>
                    <th style="padding: 12px 20px; font-weight: 600;">Budget</th>
                    <th style="padding: 12px 20px; font-weight: 600;">Status</th>
                    <th style="padding: 12px 20px;"></th>
                </tr>
            </thead>
            <tbody style="font-size: 13px; color: var(--text-dark);">
                
                <!-- Row 1 -->
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 15px 20px; display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background: #e0f2fe; border-radius: 6px; display: flex; justify-content: center; align-items: center; color: #0284c7; font-size: 14px;"><i class="fa-solid fa-robot"></i></div>
                        <span style="font-weight: 600;">AI Document Summarization Web App</span>
                    </td>
                    <td style="padding: 15px 20px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <img src="https://i.pravatar.cc/100?img=1" alt="Avatar" style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover;">
                            <span>Kusan Perera</span>
                        </div>
                    </td>
                    <td style="padding: 15px 20px; font-weight: 500;">LKR 180,000</td>
                    <td style="padding: 15px 20px;">
                        <span style="background: #e0f2fe; color: #0284c7; padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: 600;">In Progress</span>
                    </td>
                    <td style="padding: 15px 20px; text-align: right; color: var(--text-gray); cursor: pointer;"><i class="fa-solid fa-ellipsis-vertical"></i></td>
                </tr>

                <!-- Row 2 -->
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 15px 20px; display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background: #dcfce7; border-radius: 6px; display: flex; justify-content: center; align-items: center; color: #16a34a; font-size: 14px;"><i class="fa-solid fa-leaf"></i></div>
                        <span style="font-weight: 600;">Plant Disease Detection with CV</span>
                    </td>
                    <td style="padding: 15px 20px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <img src="https://i.pravatar.cc/100?img=5" alt="Avatar" style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover;">
                            <span>Tharushi Silva</span>
                        </div>
                    </td>
                    <td style="padding: 15px 20px; font-weight: 500;">LKR 300,000</td>
                    <td style="padding: 15px 20px;">
                        <span style="background: #dcfce7; color: #16a34a; padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: 600;">Completed</span>
                    </td>
                    <td style="padding: 15px 20px; text-align: right; color: var(--text-gray); cursor: pointer;"><i class="fa-solid fa-ellipsis-vertical"></i></td>
                </tr>

                <!-- Row 3 -->
                <tr>
                    <td style="padding: 15px 20px; display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background: #ffedd5; border-radius: 6px; display: flex; justify-content: center; align-items: center; color: #ea580c; font-size: 14px;"><i class="fa-solid fa-chart-line"></i></div>
                        <span style="font-weight: 600;">Sales Forecasting with ML</span>
                    </td>
                    <td style="padding: 15px 20px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <img src="https://i.pravatar.cc/100?img=8" alt="Avatar" style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover;">
                            <span>Minuda Jayapala</span>
                        </div>
                    </td>
                    <td style="padding: 15px 20px; font-weight: 500;">LKR 200,000</td>
                    <td style="padding: 15px 20px;">
                        <span style="background: #fef3c7; color: #d97706; padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: 600;">Open</span>
                    </td>
                    <td style="padding: 15px 20px; text-align: right; color: var(--text-gray); cursor: pointer;"><i class="fa-solid fa-ellipsis-vertical"></i></td>
                </tr>

            </tbody>
        </table>
    </div>

</main>
</div>
</body>
</html>
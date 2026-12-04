<?php include 'includes/header.php'; ?>

    <h1 style="margin-top: 0; font-size: 20px; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">Welcome Back, Nishumi! 👋</h1>
    <p style="margin-top: 0; font-size: 13px; color: var(--text-gray); margin-bottom: 25px;">Here's an overview of your projects and activity.</p>

    <!-- Top 4 Stat Cards -->
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 25px;">
        <!-- Card 1 -->
        <div style="background: white; border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <i class="fa-regular fa-star" style="color: #f59e0b; font-size: 24px; margin-bottom: 10px;"></i>
            <h2 style="margin: 0; font-size: 24px; color: var(--text-dark);">12</h2>
            <p style="margin: 5px 0 0 0; font-size: 12px; color: var(--text-gray); font-weight: 500;">Total Projects</p>
        </div>
        <!-- Card 2 -->
        <div style="background: white; border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <i class="fa-regular fa-clock" style="color: #0ea5e9; font-size: 24px; margin-bottom: 10px;"></i>
            <h2 style="margin: 0; font-size: 24px; color: var(--text-dark);">5</h2>
            <p style="margin: 5px 0 0 0; font-size: 12px; color: var(--text-gray); font-weight: 500;">Open Projects</p>
        </div>
        <!-- Card 3 -->
        <div style="background: white; border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <i class="fa-solid fa-rotate-right" style="color: #8b5cf6; font-size: 24px; margin-bottom: 10px;"></i>
            <h2 style="margin: 0; font-size: 24px; color: var(--text-dark);">3</h2>
            <p style="margin: 5px 0 0 0; font-size: 12px; color: var(--text-gray); font-weight: 500;">In Progress</p>
        </div>
        <!-- Card 4 -->
        <div style="background: white; border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <i class="fa-solid fa-wallet" style="color: #10b981; font-size: 24px; margin-bottom: 10px;"></i>
            <h2 style="margin: 0; font-size: 20px; color: var(--text-dark); margin-top: 4px;">LKR 830,000</h2>
            <p style="margin: 5px 0 0 0; font-size: 12px; color: var(--text-gray); font-weight: 500;">Total Spent</p>
        </div>
    </div>

    <!-- Bottom Section (Chart and Activity) -->
    <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 20px;">
        
        <!-- Left: Project Status Chart -->
        <div style="background: white; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <h3 style="margin: 0 0 20px 0; font-size: 15px; color: var(--text-dark);">Project Status</h3>
            <div style="display: flex; align-items: center; justify-content: space-around;">
                
                <div style="position: relative; width: 120px; height: 120px; border-radius: 50%; background: conic-gradient(#06b6d4 0% 41%, #f59e0b 41% 66%, #8b5cf6 66% 100%); display: flex; align-items: center; justify-content: center;">
                    <div style="width: 80px; height: 80px; background: white; border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                        <span style="font-size: 20px; font-weight: 700; color: var(--text-dark);">12</span>
                        <span style="font-size: 10px; color: var(--text-gray);">Projects</span>
                    </div>
                </div>

                <div style="font-size: 12px; color: var(--text-gray);">
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
                        <div style="width: 8px; height: 8px; border-radius: 50%; background: #06b6d4;"></div> Open (5)
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
                        <div style="width: 8px; height: 8px; border-radius: 50%; background: #f59e0b;"></div> In Progress (3)
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 8px; height: 8px; border-radius: 50%; background: #8b5cf6;"></div> Completed (4)
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Recent Activity List -->
        <div style="background: white; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
            <h3 style="margin: 0 0 15px 0; font-size: 15px; color: var(--text-dark);">Recent Activity</h3>
            <div style="display: flex; flex-direction: column; gap: 15px;">
                
                <div style="display: flex; gap: 15px; align-items: flex-start;">
                    <div style="width: 36px; height: 36px; background: #e0f2fe; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #0284c7; font-size: 14px;"><i class="fa-regular fa-envelope"></i></div>
                    <div>
                        <p style="margin: 0; font-size: 13px; font-weight: 600; color: var(--text-dark);">New Proposal Received</p>
                        <p style="margin: 2px 0 0 0; font-size: 11px; color: var(--text-gray);">AI Document Summarization • 2 hours ago</p>
                    </div>
                </div>

                <div style="display: flex; gap: 15px; align-items: flex-start;">
                    <div style="width: 36px; height: 36px; background: #dcfce7; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #16a34a; font-size: 14px;"><i class="fa-solid fa-check"></i></div>
                    <div>
                        <p style="margin: 0; font-size: 13px; font-weight: 600; color: var(--text-dark);">Project Marked Completed</p>
                        <p style="margin: 2px 0 0 0; font-size: 11px; color: var(--text-gray);">Plant Disease Detection • 2 days ago</p>
                    </div>
                </div>

                <div style="display: flex; gap: 15px; align-items: flex-start;">
                    <div style="width: 36px; height: 36px; background: #ffedd5; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #ea580c; font-size: 14px;"><i class="fa-solid fa-money-bill-wave"></i></div>
                    <div>
                        <p style="margin: 0; font-size: 13px; font-weight: 600; color: var(--text-dark);">Payment Processed</p>
                        <p style="margin: 2px 0 0 0; font-size: 11px; color: var(--text-gray);">PAY-1002 • LKR 180,000 • 3 days ago</p>
                    </div>
                </div>

            </div>
        </div>

    </div>

</main>
</div>
</body>
</html>
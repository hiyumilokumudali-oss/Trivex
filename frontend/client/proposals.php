<?php include 'includes/header.php'; ?>

    <!-- Top Header -->
    <h1 style="margin-top: 0; font-size: 20px; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">Proposals</h1>
    <p style="margin-top: 0; font-size: 13px; color: var(--text-gray); margin-bottom: 25px;">Review and manage proposals for your projects.</p>

    <!-- Filters Row -->
    <div style="display: flex; gap: 15px; margin-bottom: 20px;">
        <!-- Search Bar -->
        <div style="position: relative; flex: 1; max-width: 300px;">
            <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 12px; top: 10px; color: #94a3b8; font-size: 12px;"></i>
            <input type="text" placeholder="Search proposals..." style="width: 100%; padding: 8px 15px 8px 32px; border: 1px solid var(--border-color); border-radius: 5px; font-size: 13px; outline: none;">
        </div>
        
        <!-- Dropdowns -->
        <select style="padding: 8px 15px; border: 1px solid var(--border-color); border-radius: 5px; font-size: 13px; outline: none; background: white; color: var(--text-dark); width: 150px;">
            <option>All Projects</option>
            <option>AI Document...</option>
            <option>Plant Disease...</option>
        </select>
        
        <select style="padding: 8px 15px; border: 1px solid var(--border-color); border-radius: 5px; font-size: 13px; outline: none; background: white; color: var(--text-dark); width: 130px;">
            <option>All Status</option>
            <option>Pending</option>
            <option>Accepted</option>
            <option>Rejected</option>
        </select>
    </div>

    <!-- Table Card -->
    <div style="background: white; border-radius: 8px; border: 1px solid #f1f5f9; box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead style="background: #f8fafc; border-bottom: 1px solid var(--border-color); font-size: 11px; color: var(--text-gray); text-transform: uppercase; letter-spacing: 0.5px;">
                <tr>
                    <th style="padding: 12px 20px; font-weight: 600;">Proposal ID</th>
                    <th style="padding: 12px 20px; font-weight: 600;">Project</th>
                    <th style="padding: 12px 20px; font-weight: 600;">Freelancer</th>
                    <th style="padding: 12px 20px; font-weight: 600;">Bid (LKR)</th>
                    <th style="padding: 12px 20px; font-weight: 600;">Status</th>
                </tr>
            </thead>
            <tbody style="font-size: 13px; color: var(--text-dark);">
                
                <!-- Row 1: Pending -->
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 15px 20px; font-weight: 600; color: var(--text-gray);">PR-1045</td>
                    <td style="padding: 15px 20px; font-weight: 600;">Document Summarization Web App</td>
                    <td style="padding: 15px 20px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <img src="https://i.pravatar.cc/100?img=1" alt="Avatar" style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover;">
                            <div>
                                <div style="font-weight: 600;">Kusan Perera</div>
                                <div style="font-size: 11px; color: var(--text-gray);"><i class="fa-solid fa-star" style="color: #f59e0b; font-size: 10px;"></i> 4.8 (12)</div>
                            </div>
                        </div>
                    </td>
                    <td style="padding: 15px 20px; font-weight: 500;">180,000</td>
                    <td style="padding: 15px 20px;">
                        <span style="background: #ffedd5; color: #ea580c; padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600;">Pending</span>
                    </td>
                </tr>

                <!-- Row 2: Accepted -->
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 15px 20px; font-weight: 600; color: var(--text-gray);">PR-1046</td>
                    <td style="padding: 15px 20px; font-weight: 600;">Plant Disease Detection with CV</td>
                    <td style="padding: 15px 20px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <img src="https://i.pravatar.cc/100?img=5" alt="Avatar" style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover;">
                            <div>
                                <div style="font-weight: 600;">Tharushi Silva</div>
                                <div style="font-size: 11px; color: var(--text-gray);"><i class="fa-solid fa-star" style="color: #f59e0b; font-size: 10px;"></i> 4.9 (47)</div>
                            </div>
                        </div>
                    </td>
                    <td style="padding: 15px 20px; font-weight: 500;">280,000</td>
                    <td style="padding: 15px 20px;">
                        <span style="background: #dcfce7; color: #16a34a; padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600;">Accepted</span>
                    </td>
                </tr>

                <!-- Row 3: Rejected -->
                <tr>
                    <td style="padding: 15px 20px; font-weight: 600; color: var(--text-gray);">PR-1047</td>
                    <td style="padding: 15px 20px; font-weight: 600;">Sales Forecasting with ML</td>
                    <td style="padding: 15px 20px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <img src="https://i.pravatar.cc/100?img=8" alt="Avatar" style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover;">
                            <div>
                                <div style="font-weight: 600;">Minuda J.</div>
                                <div style="font-size: 11px; color: var(--text-gray);"><i class="fa-solid fa-star" style="color: #f59e0b; font-size: 10px;"></i> 4.7 (26)</div>
                            </div>
                        </div>
                    </td>
                    <td style="padding: 15px 20px; font-weight: 500;">200,000</td>
                    <td style="padding: 15px 20px;">
                        <span style="background: #fee2e2; color: #dc2626; padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600;">Rejected</span>
                    </td>
                </tr>

            </tbody>
        </table>
    </div>

</main>
</div>
</body>
</html>
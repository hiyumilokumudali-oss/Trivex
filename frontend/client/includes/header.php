<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TRIVEX - Client Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --navy-dark: #0f172a;
            --navy-sidebar: #0f172a;
            --orange: #f97316;
            --bg-light: #f8fafc;
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --border-color: #e2e8f0;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: var(--bg-light); color: var(--text-dark); height: 100vh; display: flex; flex-direction: column; }
        
        .top-bar { background-color: var(--orange); color: white; text-align: right; padding: 5px 20px; font-size: 12px; font-weight: 600; }
        .navbar { background-color: var(--navy-dark); height: 60px; display: flex; align-items: center; justify-content: space-between; padding: 0 20px; flex-shrink: 0; }
        .nav-brand { display: flex; align-items: center; gap: 12px; color: white; font-size: 18px; font-weight: 800; letter-spacing: 0.5px; }
        .nav-brand span { color: #94a3b8; font-size: 11px; font-weight: 500; margin-left: 10px; border-left: 1px solid #334155; padding-left: 10px; }
        
        .nav-search { position: relative; width: 250px; margin-left: 40px; }
        .nav-search i { position: absolute; left: 12px; top: 10px; color: #64748b; font-size: 12px; }
        .nav-search input { width: 100%; padding: 8px 15px 8px 32px; background-color: #1e293b; border: 1px solid #334155; border-radius: 20px; color: white; font-size: 12px; outline: none; }
        .nav-search input::placeholder { color: #94a3b8; }

        .nav-user { display: flex; align-items: center; gap: 15px; color: white; }
        .nav-user i { color: #94a3b8; font-size: 16px; cursor: pointer; }
        .user-info { display: flex; align-items: center; gap: 10px; }
        .avatar { width: 32px; height: 32px; border-radius: 50%; background-color: var(--orange); color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 14px; }
        .user-text { display: flex; flex-direction: column; }
        .user-text .name { font-size: 12px; font-weight: 600; }
        .user-text .role { font-size: 10px; color: #94a3b8; }

        .app-container { display: flex; flex: 1; overflow: hidden; }
        
        .sidebar { width: 220px; background-color: var(--navy-sidebar); display: flex; flex-direction: column; justify-content: space-between; padding-top: 15px; padding-bottom: 20px; flex-shrink: 0; overflow-y: auto; }
        
        .sidebar-menu { display: flex; flex-direction: column; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; padding: 12px 20px; color: #94a3b8; text-decoration: none; font-size: 13px; font-weight: 500; transition: 0.2s; }
        .sidebar-menu a i { width: 16px; text-align: center; font-size: 14px; }
        .sidebar-menu a:hover { color: white; }
        .sidebar-menu a.active { background-color: #1e293b; color: white; border-left: 3px solid var(--orange); }
        .sidebar-menu a.active i { color: var(--orange); }

        .sidebar-bottom { display: flex; flex-direction: column; border-top: 1px solid #1e293b; padding-top: 15px; }
        .sidebar-bottom a { display: flex; align-items: center; gap: 12px; padding: 12px 20px; color: #94a3b8; text-decoration: none; font-size: 13px; font-weight: 500; transition: 0.2s; }
        .sidebar-bottom a:hover { color: white; }

        .main-content { flex: 1; padding: 25px 30px; overflow-y: auto; background-color: var(--bg-light); }
    </style>
</head>
<body>

    <div class="top-bar">Client Portal - Projects, Hiring, Payments & Performance</div>

    <nav class="navbar">
        <div style="display: flex; align-items: center;">
            <div class="nav-brand">
                <img src="assets/logo.png" alt="Logo" style="height: 24px; border-radius: 4px;"> TRIVEX <span>Three Forces. One Platform.</span>
            </div>
            <div class="nav-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" placeholder="Search projects, freelancers...">
            </div>
        </div>
        <div class="nav-user">
            <i class="fa-regular fa-bell"></i>
            <div class="user-info">
                <div class="avatar">N</div>
                <div class="user-text">
                    <span class="name">Nishumi H.</span>
                    <span class="role">Client</span>
                </div>
                <i class="fa-solid fa-chevron-down" style="font-size: 10px; margin-left: 5px;"></i>
            </div>
        </div>
    </nav>

    <div class="app-container">
        <!-- Sidebar -->
        <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
        <aside class="sidebar">
    
            <div class="sidebar-menu">
                <a href="dashboard.php" class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <a href="my-projects.php" class="<?php echo ($current_page == 'my-projects.php') ? 'active' : ''; ?>"><i class="fa-regular fa-folder"></i> My Projects</a>
                <a href="post-project.php" class="<?php echo ($current_page == 'post-project.php') ? 'active' : ''; ?>"><i class="fa-regular fa-square-plus"></i> Post Project</a>
                <a href="proposals.php" class="<?php echo ($current_page == 'proposals.php') ? 'active' : ''; ?>"><i class="fa-regular fa-file-lines"></i> Proposals</a>
                <a href="payments.php" class="<?php echo ($current_page == 'payments.php') ? 'active' : ''; ?>"><i class="fa-regular fa-credit-card"></i> Payments</a>
                <a href="performance.php" class="<?php echo ($current_page == 'performance.php') ? 'active' : ''; ?>"><i class="fa-solid fa-chart-line"></i> Performance</a>
            </div>

            <div class="sidebar-bottom">
                <a href="../../index.php"><i class="fa-solid fa-arrow-left"></i> Back to Home</a>
                <a href="../../logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a>
            </div>
        </aside>

        <main class="main-content">
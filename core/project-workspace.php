<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Project Workspace';
require_once __DIR__ . '/../includes/header.php';

$dashboardLinks = [
    ['label' => 'Dashboard', 'url' => '#', 'icon' => '▦'],
    ['label' => 'Projects', 'url' => '#', 'icon' => '□'],
    ['label' => 'Proposals', 'url' => '/core/proposals.php', 'icon' => '▤'],
    ['label' => 'Assignments', 'url' => '/core/hiring-assignment.php', 'icon' => '◫'],
    ['label' => 'Workspace', 'url' => '/core/project-workspace.php', 'icon' => '▧'],
    ['label' => 'Messages', 'url' => '/core/messages.php', 'icon' => '✉'],
    ['label' => 'Payments', 'url' => '#', 'icon' => '▣'],
    ['label' => 'Reviews', 'url' => '#', 'icon' => '☆'],
    ['label' => 'Notifications', 'url' => '#', 'icon' => '♧']
];

require_once __DIR__ . '/../config/database.php';

$row = null;
$updates = [];

try {
    $pdo = getDatabaseConnection();

    $sql = "
        SELECT TOP 1
            pa.AssignmentID,
            pa.ProjectID,
            pr.Title AS ProjectName,
            pr.Description,
            pr.Status AS ProjectStatus,
            pr.Deadline,
            p.ProposedAmount,
            p.DeliveryDays,
            u.FirstName,
            u.LastName,
            pa.AssignedAt
        FROM dbo.ProjectAssignments pa
        INNER JOIN dbo.Projects pr
            ON pa.ProjectID = pr.ProjectID
        INNER JOIN dbo.Proposals p
            ON pa.ProposalID = p.ProposalID
        INNER JOIN dbo.FreelancerProfiles fp
            ON p.FreelancerProfileID = fp.FreelancerProfileID
        INNER JOIN dbo.Users u
            ON fp.UserID = u.UserID
        WHERE pr.Status = 'Open'
        ORDER BY pa.AssignmentID DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $freelancerName = trim(
            $row['FirstName'] . ' ' . $row['LastName']
        );

        $project = [
            'id' => $row['ProjectID'],
            'title' => $row['ProjectName'],
            'freelancer' => $freelancerName,
            'initials' => strtoupper(
                substr($row['FirstName'], 0, 1) .
                substr($row['LastName'], 0, 1)
            ),
            'budget' => 'LKR ' . number_format((float) $row['ProposedAmount']),
            'duration' => $row['DeliveryDays'] . ' Days',
            'start_date' => $row['AssignedAt']
                ? date('d F Y', strtotime($row['AssignedAt']))
                : 'Not available',
            'deadline' => $row['Deadline']
                ? date('d F Y', strtotime($row['Deadline']))
                : 'Not available',

            // Display Open as In Progress to match Hiring & Assignment.
            'status' => ($row['ProjectStatus'] === 'Open')
                ? 'In Progress'
                : $row['ProjectStatus'],

            'description' => $row['Description']
        ];
    } else {
        $project = [
            'id' => 'N/A',
            'title' => 'No Active Project',
            'freelancer' => 'Not assigned',
            'initials' => 'NA',
            'budget' => 'Not available',
            'duration' => 'Not available',
            'start_date' => 'Not available',
            'deadline' => 'Not available',
            'status' => 'No Active Project',
            'description' => 'No active project assignment found.'
        ];
    }

    // Load existing project updates.
    if (!empty($row)) {
        $updateSql = "
            SELECT
                pu.UpdateID,
                pu.UpdateType,
                pu.Description,
                pu.CreatedAt,
                u.FirstName,
                u.LastName
            FROM dbo.ProjectUpdates pu
            LEFT JOIN dbo.Users u
                ON pu.UpdatedBy = u.UserID
            WHERE pu.AssignmentID = ?
            ORDER BY pu.CreatedAt DESC
        ";

        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->execute([$row['AssignmentID']]);
        $updates = $updateStmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    error_log('Workspace SQL Error: ' . $e->getMessage());

    $project = [
        'id' => 'N/A',
        'title' => 'Unable to load project',
        'freelancer' => 'Not available',
        'initials' => 'NA',
        'budget' => 'Not available',
        'duration' => 'Not available',
        'start_date' => 'Not available',
        'deadline' => 'Not available',
        'status' => 'Database Error',
        'description' => 'The project information could not be loaded.'
    ];

    $databaseError = true;

} catch (RuntimeException $e) {
    error_log('Workspace Database Error: ' . $e->getMessage());

    $project = [
        'id' => 'N/A',
        'title' => 'Unable to load project',
        'freelancer' => 'Not available',
        'initials' => 'NA',
        'budget' => 'Not available',
        'duration' => 'Not available',
        'start_date' => 'Not available',
        'deadline' => 'Not available',
        'status' => 'Database Error',
        'description' => 'The database connection could not be established.'
    ];

    $databaseError = true;
}

// These are sample tasks only.
// No task table exists in the current database schema.
$tasks = [
    [
        'title' => 'Requirement analysis and planning',
        'description' => 'Review project requirements and define the development plan.',
        'due' => '08 Dec 2026',
        'status' => 'Completed'
    ],
    [
        'title' => 'Dataset collection and preparation',
        'description' => 'Collect and prepare the plant disease image dataset.',
        'due' => '13 Dec 2026',
        'status' => 'Completed'
    ],
    [
        'title' => 'Model development',
        'description' => 'Develop and train the computer vision model.',
        'due' => '20 Dec 2026',
        'status' => 'In Progress'
    ],
    [
        'title' => 'Application interface development',
        'description' => 'Build the user interface and connect the model.',
        'due' => '27 Dec 2026',
        'status' => 'Pending'
    ],
    [
        'title' => 'Testing and final delivery',
        'description' => 'Test the application and prepare the final delivery.',
        'due' => '02 Jan 2027',
        'status' => 'Pending'
    ]
];

$completedTasks = 0;

foreach ($tasks as $task) {
    if ($task['status'] === 'Completed') {
        $completedTasks++;
    }
}

$progress = count($tasks) > 0
    ? (int) round(($completedTasks / count($tasks)) * 100)
    : 0;
?>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    background: #f4f6fa;
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
    color: #1f2937;
}

.dashboard-layout { min-height: 100vh; }

.trivex-topbar {
    height: 76px;
    width: 100%;
    background: #0b1f3b;
    display: flex;
    align-items: center;
    padding: 0 28px;
    gap: 25px;
    position: fixed;
    top: 0;
    left: 0;
    z-index: 100;
}

.trivex-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 165px;
    flex-shrink: 0;
    text-decoration: none;
}

.trivex-logo { width: 42px; height: 42px; object-fit: contain; }

.trivex-brand span {
    color: white;
    font-size: 25px;
    font-weight: 700;
    letter-spacing: 1px;
}

.top-search {
    width: min(430px, 40vw);
    height: 40px;
    background: white;
    border: none;
    border-radius: 22px;
    padding: 0 18px;
}

.topbar-spacer { flex: 1; }
.topbar-notification { color: white; font-size: 22px; }

.member-profile {
    display: flex;
    align-items: center;
    gap: 12px;
    color: white;
}

.member-avatar {
    width: 40px;
    height: 40px;
    background: white;
    color: #0b1f3b;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-weight: 700;
}

.member-info strong { display: block; font-size: 13px; }
.member-info small { color: #bdc8d8; font-size: 11px; }

.dashboard-sidebar {
    position: fixed;
    top: 76px;
    left: 0;
    bottom: 0;
    width: 220px;
    background: #0b1f3b;
    padding: 24px 13px;
    overflow-y: auto;
}

.dashboard-sidebar nav {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.dashboard-sidebar nav a {
    min-height: 43px;
    padding: 12px 14px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    gap: 13px;
    color: #eaf0f8;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
}

.dashboard-sidebar nav a:hover { background: #173657; }

.dashboard-sidebar nav a.active {
    background: #ff7a00;
    color: white;
}

.menu-icon { width: 16px; text-align: center; }

.dashboard-main {
    margin-left: 220px;
    padding: 110px 30px 40px;
    min-height: 100vh;
}

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
    margin-bottom: 24px;
}

.page-heading h1 {
    margin: 0 0 7px;
    color: #0b1f3b;
    font-size: 25px;
}

.page-heading p {
    margin: 0;
    color: #87909d;
    font-size: 13px;
}

.status-badge {
    display: inline-block;
    background: #e3f2fd;
    color: #2877a5;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.workspace-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.65fr) minmax(250px, .8fr);
    gap: 20px;
    align-items: start;
}

.workspace-card {
    background: white;
    border: 1px solid #e5e9ef;
    border-radius: 13px;
    padding: 22px;
    margin-bottom: 20px;
}

/* Project Updates styling */
.update-item {
    padding: 13px 0;
    border-bottom: 1px solid #e5e9ef;
}

.update-item:first-of-type { padding-top: 0; }

.update-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.update-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 9px;
}

.update-type {
    display: inline-block;
    background: #e8f7fb;
    color: #087b9b;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.update-date {
    color: #9299a3;
    font-size: 11px;
}

.update-description {
    color: #4b5563;
    font-size: 13px;
    line-height: 1.7;
    margin: 0 0 7px;
}

.update-author {
    color: #87909d;
    font-size: 11px;
    font-weight: 600;
}

.card-title {
    color: #0b1f3b;
    font-size: 16px;
    font-weight: 700;
    margin: 0 0 18px;
}

.project-name {
    color: #0b1f3b;
    font-size: 21px;
    font-weight: 700;
    margin-bottom: 7px;
}

.project-id {
    color: #9299a3;
    font-size: 11px;
}

.project-description {
    color: #68717e;
    font-size: 13px;
    line-height: 1.8;
    margin-top: 18px;
}

.freelancer-row {
    display: flex;
    align-items: center;
    gap: 12px;
}

.freelancer-avatar {
    width: 46px;
    height: 46px;
    background: #638c91;
    color: white;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-weight: 700;
}

.freelancer-name {
    color: #172c46;
    font-size: 14px;
    font-weight: 700;
}

.freelancer-role {
    color: #9299a3;
    font-size: 11px;
    margin-top: 4px;
}

.progress-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 12px;
    font-size: 12px;
}

.progress-header strong { color: #0b1f3b; }
.progress-header span { color: #ff7a00; font-weight: 700; }

.progress-track {
    height: 9px;
    background: #edf0f4;
    border-radius: 20px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    width: <?= $progress ?>%;
    background: #ff7a00;
    border-radius: 20px;
    transition: width .3s ease;
}

.progress-caption {
    color: #9299a3;
    font-size: 11px;
    margin-top: 10px;
}

.task-item {
    display: flex;
    gap: 13px;
    padding: 15px 0;
    border-bottom: 1px solid #edf0f3;
}

.task-item:last-child { border-bottom: none; }

.task-check {
    width: 18px;
    height: 18px;
    margin-top: 2px;
    accent-color: #ff7a00;
    cursor: pointer;
    flex-shrink: 0;
}

.task-content { flex: 1; min-width: 0; }

.task-title {
    color: #172c46;
    font-size: 13px;
    font-weight: 700;
}

.task-description {
    color: #9299a3;
    font-size: 11px;
    line-height: 1.6;
    margin-top: 5px;
}

.task-due {
    color: #9299a3;
    font-size: 10px;
    margin-top: 7px;
}

.task-state {
    display: inline-block;
    padding: 5px 8px;
    border-radius: 15px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
    height: fit-content;
}

.state-completed { background: #d9f6e9; color: #32845f; }
.state-in-progress { background: #e3f2fd; color: #2877a5; }
.state-pending { background: #fff3d5; color: #b88926; }

.task-item.is-completed .task-title {
    text-decoration: line-through;
    color: #9299a3;
}

.info-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 13px 0;
    border-bottom: 1px solid #edf0f3;
    font-size: 12px;
}

.info-row:last-child { border-bottom: none; }
.info-label { color: #9299a3; }
.info-value { color: #172c46; font-weight: 600; text-align: right; }

.milestone {
    display: flex;
    gap: 12px;
    margin-bottom: 18px;
}

.milestone:last-child { margin-bottom: 0; }

.milestone-dot {
    width: 11px;
    height: 11px;
    border-radius: 50%;
    background: #d4dbe4;
    margin-top: 3px;
    flex-shrink: 0;
}

.milestone.done .milestone-dot { background: #22a06b; }
.milestone.current .milestone-dot { background: #ff7a00; }

.milestone-title {
    color: #172c46;
    font-size: 12px;
    font-weight: 700;
}

.milestone-date {
    color: #9299a3;
    font-size: 10px;
    margin-top: 5px;
}

.workspace-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 18px;
}

.workspace-btn {
    min-height: 39px;
    padding: 10px 14px;
    border: none;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.primary-btn { background: #ff7a00; color: white; }
.secondary-btn { background: #edf3f9; color: #0b1f3b; }

.workspace-btn:hover { opacity: .88; }

.notice {
    display: none;
    background: #e9f8ef;
    color: #258052;
    padding: 12px;
    border-radius: 8px;
    font-size: 11px;
    margin-top: 14px;
    line-height: 1.6;
}

@media(max-width: 950px) {
    .dashboard-sidebar { width: 180px; }
    .dashboard-main {
        margin-left: 180px;
        padding-left: 20px;
        padding-right: 20px;
    }
    .workspace-grid { grid-template-columns: 1fr; }
}

@media(max-width: 600px) {
    .trivex-topbar {
        height: 68px;
        padding: 0 12px;
        gap: 10px;
    }

    .trivex-brand { width: auto; gap: 6px; }
    .trivex-logo { width: 32px; height: 32px; }
    .trivex-brand span { font-size: 18px; }
    .top-search { width: 100%; min-width: 0; }
    .topbar-notification, .member-info { display: none; }

    .dashboard-sidebar {
        top: 68px;
        width: 65px;
        padding: 20px 5px;
    }

    .dashboard-sidebar nav a {
        justify-content: center;
        padding: 12px 5px;
        font-size: 0;
    }

    .menu-icon { font-size: 16px; }

    .dashboard-main {
        margin-left: 65px;
        padding: 95px 12px 25px;
    }

    .workspace-card { padding: 16px; }
    .page-heading { flex-direction: column; }
}
</style>

<div class="dashboard-layout">

    <header class="trivex-topbar">
        <a href="/index.php" class="trivex-brand">
            <img src="/assets/images/logo/trivex-logo-full.png"
                 alt="TRIVEX Logo" class="trivex-logo">
            <span>TRIVEX</span>
        </a>

        <input type="search" class="top-search"
               placeholder="Search projects, workspace..."
               aria-label="Search">

        <div class="topbar-spacer"></div>

        <div class="member-profile">
            <div class="member-avatar">M</div>
            <div class="member-info">
                <strong>Member 02</strong>
                <small>Core Workflow</small>
            </div>
        </div>
    </header>

    <aside class="dashboard-sidebar">
        <nav aria-label="Dashboard navigation">
            <?php foreach ($dashboardLinks as $link): ?>
                <a href="<?= e($link['url']) ?>"
                   class="<?= $link['label'] === 'Workspace' ? 'active' : '' ?>">
                    <span class="menu-icon"><?= e($link['icon']) ?></span>
                    <span><?= e($link['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <main class="dashboard-main">

        <section class="page-heading">
            <div>
                <h1>Project Workspace</h1>
                <p>Track project tasks, milestones and development progress.</p>
            </div>

            <span class="status-badge" id="overallStatus">
                <?= e($project['status']) ?>
            </span>
        </section>

        <?php if (!empty($databaseError)): ?>
            <div class="notice" style="display:block; background:#fdebec; color:#b42318;">
                Project information could not be loaded. Please check the database connection.
            </div>
        <?php endif; ?>

        <div class="workspace-grid">

            <div>

                <section class="workspace-card">
                    <h2 class="card-title">Project Overview</h2>

                    <div class="project-name"><?= e($project['title']) ?></div>
                    <div class="project-id">Project ID: <?= e($project['id']) ?></div>

                    <p class="project-description">
                        <?= e($project['description']) ?>
                    </p>
                </section>

                <section class="workspace-card">
                    <h2 class="card-title">Task Progress (Preview)</h2>

                    <div class="progress-header">
                        <strong>Sample task completion</strong>
                        <span id="progressText"><?= $progress ?>%</span>
                    </div>

                    <div class="progress-track">
                        <div class="progress-fill" id="progressFill"></div>
                    </div>

                    <div class="progress-caption" id="progressCaption">
                        <?= $completedTasks ?> of <?= count($tasks) ?> sample tasks completed.
                        Preview only — not saved to the database.
                    </div>
                </section>

                <section class="workspace-card">
                    <h2 class="card-title">Task Management (Preview)</h2>

                    <div id="taskList">
                        <?php foreach ($tasks as $index => $task): ?>
                            <div class="task-item <?= $task['status'] === 'Completed' ? 'is-completed' : '' ?>"
                                 data-task-index="<?= $index ?>">

                                <input
                                    type="checkbox"
                                    class="task-check"
                                    <?= $task['status'] === 'Completed' ? 'checked' : '' ?>
                                    aria-label="Mark <?= e($task['title']) ?> as completed"
                                    onchange="toggleTask(<?= $index ?>, this)"
                                >

                                <div class="task-content">
                                    <div class="task-title"><?= e($task['title']) ?></div>
                                    <div class="task-description"><?= e($task['description']) ?></div>
                                    <div class="task-due">Due: <?= e($task['due']) ?></div>
                                </div>

                                <span class="task-state state-<?= strtolower(str_replace(' ', '-', e($task['status']))) ?>">
                                    <?= e($task['status']) ?>
                                </span>

                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="notice" id="taskNotice">
                        Task progress updated in this preview only. It has not been saved to the database.
                    </div>
                </section>

            </div>

            <div>

                <section class="workspace-card">
                    <h2 class="card-title">Freelancer</h2>

                    <div class="freelancer-row">
                        <div class="freelancer-avatar">
                            <?= e($project['initials']) ?>
                        </div>

                        <div>
                            <div class="freelancer-name">
                                <?= e($project['freelancer']) ?>
                            </div>
                            <div class="freelancer-role">
                                Assigned Freelancer
                            </div>
                        </div>
                    </div>
                </section>

                <section class="workspace-card">
                    <h2 class="card-title">Project Details</h2>

                    <div class="info-row">
                        <span class="info-label">Budget</span>
                        <span class="info-value"><?= e($project['budget']) ?></span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Duration</span>
                        <span class="info-value"><?= e($project['duration']) ?></span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Start Date</span>
                        <span class="info-value"><?= e($project['start_date']) ?></span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">Deadline</span>
                        <span class="info-value"><?= e($project['deadline']) ?></span>
                    </div>
                </section>

                <section class="workspace-card">
                    <h2 class="card-title">Project Updates</h2>

                    <?php if (!empty($updates)): ?>

                        <?php foreach ($updates as $update): ?>
                            <div class="update-item">

                                <div class="update-heading">
                                    <span class="update-type">
                                        <?= e($update['UpdateType']) ?>
                                    </span>

                                    <span class="update-date">
                                        <?= e(date(
                                            'd M Y',
                                            strtotime($update['CreatedAt'])
                                        )) ?>
                                    </span>
                                </div>

                                <div class="update-description">
                                    <?= e($update['Description']) ?>
                                </div>

                                <div class="update-author">
                                    By:
                                    <?= e(trim(
                                        ($update['FirstName'] ?? '') . ' ' .
                                        ($update['LastName'] ?? '')
                                    ) ?: 'Unknown') ?>
                                </div>

                            </div>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <p class="update-description">No project updates available.</p>

                    <?php endif; ?>
                </section>

                <section class="workspace-card">
                    <h2 class="card-title">Milestones (Preview)</h2>

                    <div class="milestone done">
                        <span class="milestone-dot"></span>
                        <div>
                            <div class="milestone-title">Project Started</div>
                            <div class="milestone-date">05 December 2026</div>
                        </div>
                    </div>

                    <div class="milestone done">
                        <span class="milestone-dot"></span>
                        <div>
                            <div class="milestone-title">Requirements Completed</div>
                            <div class="milestone-date">08 December 2026</div>
                        </div>
                    </div>

                    <div class="milestone current">
                        <span class="milestone-dot"></span>
                        <div>
                            <div class="milestone-title">Development Phase</div>
                            <div class="milestone-date">Currently in progress</div>
                        </div>
                    </div>

                    <div class="milestone">
                        <span class="milestone-dot"></span>
                        <div>
                            <div class="milestone-title">Final Delivery</div>
                            <div class="milestone-date">02 January 2027</div>
                        </div>
                    </div>
                </section>

                <section class="workspace-card">
                    <h2 class="card-title">Workspace Actions</h2>

                    <div class="workspace-actions">
                        <button class="workspace-btn primary-btn"
                                type="button"
                                onclick="showWorkspaceNotice('Project update notification preview.')">
                            Send Update
                        </button>

                        <button class="workspace-btn secondary-btn"
                                type="button"
                                onclick="showWorkspaceNotice('Project report preview is not connected yet.')">
                            View Report
                        </button>
                    </div>

                    <div class="notice" id="workspaceNotice"></div>
                </section>

            </div>

        </div>
    </main>
</div>

<script>
const totalTasks = <?= count($tasks) ?>;

function updateProgress() {
    const completed = document.querySelectorAll('.task-check:checked').length;
    const percentage = totalTasks > 0
        ? Math.round((completed / totalTasks) * 100)
        : 0;

    document.getElementById('progressText').textContent = percentage + '%';
    document.getElementById('progressFill').style.width = percentage + '%';

    document.getElementById('progressCaption').textContent =
        completed + ' of ' + totalTasks +
        ' sample tasks completed. Preview only — not saved to the database.';

    // Do not change overallStatus here.
    // That status comes from the actual Projects table.
}

function toggleTask(index, checkbox) {
    const taskItem = checkbox.closest('.task-item');
    const state = taskItem.querySelector('.task-state');

    if (checkbox.checked) {
        taskItem.classList.add('is-completed');
        state.textContent = 'Completed';
        state.className = 'task-state state-completed';
    } else {
        taskItem.classList.remove('is-completed');
        state.textContent = 'Pending';
        state.className = 'task-state state-pending';
    }

    updateProgress();

    const notice = document.getElementById('taskNotice');
    notice.textContent =
        'Task status updated in this preview only. It has not been saved to the database.';
    notice.style.display = 'block';
}

function showWorkspaceNotice(message) {
    const notice = document.getElementById('workspaceNotice');
    notice.textContent = message + ' This is a UI preview only.';
    notice.style.display = 'block';
}

updateProgress();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
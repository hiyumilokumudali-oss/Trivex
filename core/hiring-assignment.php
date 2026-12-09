<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Hiring & Assignment';

$dashboardLinks = [
    ['label' => 'Dashboard', 'url' => '#', 'icon' => '▦'],
    ['label' => 'Projects', 'url' => '#', 'icon' => '□'],
    ['label' => 'Proposals', 'url' => '/core/proposals.php', 'icon' => '▤'],
    ['label' => 'Assignments', 'url' => '/core/hiring-assignment.php', 'icon' => '◫'],
    ['label' => 'Workspace', 'url' => '/core/project-workspace.php', 'icon' => '▧'],
    ['label' => 'Messages', 'url' => '#', 'icon' => '✉'],
    ['label' => 'Payments', 'url' => '#', 'icon' => '▣'],
    ['label' => 'Reviews', 'url' => '#', 'icon' => '☆'],
    ['label' => 'Notifications', 'url' => '#', 'icon' => '♧']
];

require_once __DIR__ . '/../config/database.php';

$assignments = [];
$totalAssignments = 0;
$readyToAssign = 0;
$projectsInProgress = 0;
$errorNotice = '';

try {
    $pdo = getDatabaseConnection();

    // Save a new assignment when the confirmation form is submitted.
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && ($_POST['action'] ?? '') === 'confirm_assignment'
    ) {
        $proposalId = filter_input(INPUT_POST, 'proposal_id', FILTER_VALIDATE_INT);

        if (!$proposalId || $proposalId < 1) {
            throw new RuntimeException('Invalid proposal selected.');
        }

        $pdo->beginTransaction();

        $checkSql = "
            SELECT p.ProposalID, p.ProjectID
            FROM dbo.Proposals p WITH (UPDLOCK, HOLDLOCK)
            LEFT JOIN dbo.ProjectAssignments pa
                ON pa.ProposalID = p.ProposalID
            WHERE p.ProposalID = :proposal_id
              AND p.Status = 'Accepted'
              AND pa.AssignmentID IS NULL
        ";

        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->execute(['proposal_id' => $proposalId]);
        $proposal = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if (!$proposal) {
            throw new RuntimeException(
                'This proposal is not available for assignment. It may already be assigned.'
            );
        }

        $insertSql = "
            INSERT INTO dbo.ProjectAssignments
                (ProjectID, ProposalID, AssignedAt)
            VALUES
                (:project_id, :proposal_id, SYSDATETIME())
        ";

        $insertStmt = $pdo->prepare($insertSql);
        $insertStmt->execute([
            'project_id' => $proposal['ProjectID'],
            'proposal_id' => $proposal['ProposalID']
        ]);

        $pdo->commit();

        header('Location: hiring-assignment.php?success=1');
        exit;
    }

    // Load all accepted proposals and their assignment information.
    $sql = "
        SELECT
            pa.AssignmentID,
            p.ProposalID,
            p.ProjectID,
            pr.Title AS ProjectName,
            u.FirstName,
            u.LastName,
            p.ProposedAmount,
            p.DeliveryDays,
            pr.Status AS ProjectStatus,
            pa.AssignedAt,
            CASE
                WHEN pa.AssignmentID IS NULL THEN 'Ready to Assign'
                WHEN pr.Status = 'Completed' THEN 'Completed'
                WHEN pr.Status = 'Open' THEN 'In Progress'
                ELSE 'Assigned'
            END AS DisplayStatus
        FROM dbo.Proposals p
        INNER JOIN dbo.Projects pr
            ON p.ProjectID = pr.ProjectID
        INNER JOIN dbo.FreelancerProfiles fp
            ON p.FreelancerProfileID = fp.FreelancerProfileID
        INNER JOIN dbo.Users u
            ON fp.UserID = u.UserID
        LEFT JOIN dbo.ProjectAssignments pa
            ON p.ProposalID = pa.ProposalID
        WHERE p.Status = 'Accepted'
        ORDER BY
            CASE WHEN pa.AssignmentID IS NULL THEN 0 ELSE 1 END,
            pa.AssignedAt DESC,
            p.ProposalID DESC
    ";

    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $firstName = trim($row['FirstName']);
        $lastName = trim($row['LastName']);

        $assignments[] = [
            'id' => $row['AssignmentID'] !== null
                ? 'ASN-' . $row['AssignmentID']
                : 'Not assigned',
            'proposal_id' => (int) $row['ProposalID'],
            'project' => $row['ProjectName'],
            'project_id' => 'Project #' . $row['ProjectID'],
            'freelancer' => trim($firstName . ' ' . $lastName),
            'initials' => strtoupper(
                substr($firstName, 0, 1) . substr($lastName, 0, 1)
            ),
            'budget' => 'LKR ' . number_format((float) $row['ProposedAmount']),
            'duration' => (int) $row['DeliveryDays'] . ' Days',
            'status' => $row['DisplayStatus'],
            'project_status' => $row['ProjectStatus']
        ];
    }

    $totalAssignments = (int) $pdo->query(
        "SELECT COUNT(*) FROM dbo.ProjectAssignments"
    )->fetchColumn();

    foreach ($assignments as $assignment) {
        if ($assignment['status'] === 'Ready to Assign') {
            $readyToAssign++;
        }

        if (
            $assignment['status'] === 'In Progress'
            && $assignment['id'] !== 'Not assigned'
        ) {
            $projectsInProgress++;
        }
    }

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Hiring assignment error: ' . $e->getMessage());
    $errorNotice = 'Unable to load or save assignment data. Please try again.';
}

$successNotice = isset($_GET['success'])
    ? 'Project assignment saved successfully.'
    : '';

require_once __DIR__ . '/../includes/header.php';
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

.page-heading { margin-bottom: 25px; }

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

.summary-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}

.summary-card {
    background: white;
    border: 1px solid #e5e9ef;
    border-radius: 12px;
    padding: 20px;
}

.summary-card small {
    color: #87909d;
    font-size: 12px;
}

.summary-card h2 {
    color: #0b1f3b;
    font-size: 25px;
    margin: 10px 0 0;
}

.assignment-card {
    background: white;
    border: 1px solid #e5e9ef;
    border-radius: 13px;
    padding: 22px;
}

.card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 20px;
}

.card-heading h2 {
    color: #0b1f3b;
    font-size: 17px;
    margin: 0;
}

.card-heading span {
    color: #9299a3;
    font-size: 11px;
}

.filter-row {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
}

.filter-row input,
.filter-row select {
    height: 40px;
    border: 1px solid #e0e4ea;
    border-radius: 8px;
    padding: 0 12px;
    background: white;
    font-size: 12px;
    outline: none;
}

.filter-row input { flex: 1; min-width: 0; }
.filter-row select { width: 190px; }

.table-wrapper { width: 100%; overflow-x: auto; }

.assignment-table {
    width: 100%;
    min-width: 760px;
    border-collapse: collapse;
}

.assignment-table thead { background: #f4f6f9; }

.assignment-table th {
    padding: 14px 10px;
    text-align: left;
    color: #818995;
    font-size: 10px;
    text-transform: uppercase;
}

.assignment-table td {
    padding: 16px 10px;
    border-bottom: 1px solid #edf0f3;
    font-size: 12px;
    vertical-align: middle;
}

.project-name {
    color: #172c46;
    font-weight: 700;
    margin-bottom: 5px;
}

.project-id { color: #9aa1ab; font-size: 10px; }

.freelancer-cell {
    display: flex;
    align-items: center;
    gap: 9px;
}

.freelancer-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #638c91;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    font-weight: 700;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.status-ready-to-assign {
    background: #fff3d5;
    color: #b88926;
}

.status-assigned {
    background: #d9f6e9;
    color: #32845f;
}

.status-in-progress,
.status-open {
    background: #e3f2fd;
    color: #2877a5;
}

.status-completed {
    background: #e8eefc;
    color: #405b9a;
}

.assign-btn {
    background: #ff7a00;
    color: white;
    border: none;
    padding: 9px 13px;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}

.assign-btn:disabled {
    background: #e5e7eb;
    color: #6b7280;
    cursor: default;
}

.assign-btn:hover:not(:disabled) { background: #e86d00; }

.empty-message {
    display: none;
    text-align: center;
    padding: 25px;
    color: #9299a3;
    font-size: 13px;
}

.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(11,31,59,.55);
    z-index: 200;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal-box {
    width: 100%;
    max-width: 460px;
    background: white;
    border-radius: 13px;
    padding: 25px;
}

.modal-box h2 {
    margin: 0 0 10px;
    color: #0b1f3b;
    font-size: 20px;
}

.modal-box p {
    color: #87909d;
    font-size: 13px;
    line-height: 1.6;
}

.modal-info {
    background: #f4f6fa;
    padding: 15px;
    border-radius: 8px;
    margin: 18px 0;
    font-size: 12px;
    line-height: 1.8;
}

.modal-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

.modal-actions button {
    padding: 10px 16px;
    border-radius: 7px;
    cursor: pointer;
    font-weight: 700;
    border: 1px solid #e0e4ea;
}

.cancel-btn { background: white; color: #59616d; }
.confirm-btn { background: #ff7a00; color: white; border-color: #ff7a00 !important; }

.notice {
    display: none;
    background: #e9f8ef;
    color: #258052;
    padding: 13px;
    border-radius: 8px;
    font-size: 12px;
    margin-top: 15px;
}

@media(max-width: 900px) {
    .dashboard-sidebar { width: 180px; }
    .dashboard-main { margin-left: 180px; padding-left: 20px; padding-right: 20px; }
}

@media(max-width: 600px) {
    .trivex-topbar { height: 68px; padding: 0 12px; gap: 10px; }
    .trivex-brand { width: auto; gap: 6px; }
    .trivex-logo { width: 32px; height: 32px; }
    .trivex-brand span { font-size: 18px; }
    .top-search { width: 100%; min-width: 0; }
    .topbar-notification, .member-info { display: none; }
    .dashboard-sidebar { top: 68px; width: 65px; padding: 20px 5px; }
    .dashboard-sidebar nav a { justify-content: center; padding: 12px 5px; font-size: 0; }
    .menu-icon { font-size: 16px; }
    .dashboard-main { margin-left: 65px; padding: 95px 12px 25px; }
    .summary-grid { grid-template-columns: 1fr; }
    .filter-row { flex-direction: column; }
    .filter-row select { width: 100%; }
    .assignment-card { padding: 14px; }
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
               placeholder="Search projects, assignments..."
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
                   class="<?= $link['label'] === 'Assignments' ? 'active' : '' ?>">
                    <span class="menu-icon"><?= e($link['icon']) ?></span>
                    <span><?= e($link['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <main class="dashboard-main">

        <section class="page-heading">
            <h1>Hiring & Assignment</h1>
            <p>Manage accepted proposals and assign projects to freelancers.</p>
        </section>

        <section class="summary-grid">
            <div class="summary-card">
                <small>Total Assignments</small>
                <h2 id="totalCount"><?= count($assignments) ?></h2>
            </div>

            <div class="summary-card">
                <small>Ready to Assign</small>
                <h2 id="readyCount"><?= $readyToAssign ?></h2>
            </div>

            <div class="summary-card">
                <small>Projects In Progress</small>
                <h2 id="progressCount"><?= $projectsInProgress ?></h2>
            </div>
        </section>

        <section class="assignment-card">

            <div class="card-heading">
                <h2>Project Assignments</h2>
                <span>Manage your freelancer assignments</span>
            </div>

            <?php if ($successNotice): ?>
                <div class="notice" style="display:block;">
                    <?= e($successNotice) ?>
                </div>
            <?php endif; ?>

            <?php if ($errorNotice): ?>
                <div class="notice" style="display:block; background:#fdebec; color:#b42318;">
                    <?= e($errorNotice) ?>
                </div>
            <?php endif; ?>

            <div class="filter-row">
                <input type="search" id="assignmentSearch"
                       placeholder="Search by project or freelancer...">

                <select id="assignmentFilter">
                    <option value="all">All Statuses</option>
                    <option value="Ready to Assign">Ready to Assign</option>
                    <option value="Assigned">Assigned</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Completed">Completed</option>
                </select>
            </div>

            <div class="table-wrapper">
                <table class="assignment-table">
                    <thead>
                        <tr>
                            <th>Project</th>
                            <th>Freelancer</th>
                            <th>Budget</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody id="assignmentTableBody">

                    <?php foreach ($assignments as $index => $assignment): ?>
                        <tr
                            data-proposal-id="<?= (int) $assignment['proposal_id'] ?>"
                            data-status="<?= e($assignment['status']) ?>"
                            data-search="<?= e(strtolower($assignment['project'] . ' ' . $assignment['freelancer'] . ' ' . $assignment['project_id'])) ?>"
                        >
                            <td>
                                <div class="project-name">
                                    <?= e($assignment['project']) ?>
                                </div>
                                <div class="project-id">
                                    <?= e($assignment['project_id']) ?>
                                </div>
                            </td>

                            <td>
                                <div class="freelancer-cell">
                                    <div class="freelancer-avatar">
                                        <?= e($assignment['initials']) ?>
                                    </div>
                                    <?= e($assignment['freelancer']) ?>
                                </div>
                            </td>

                            <td><?= e($assignment['budget']) ?></td>
                            <td><?= e($assignment['duration']) ?></td>

                            <td>
                                <span class="status status-<?= strtolower(str_replace(' ', '-', e($assignment['status']))) ?>">
                                    <?= e($assignment['status']) ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($assignment['status'] === 'Ready to Assign'): ?>
                                    <button
                                        type="button"
                                        class="assign-btn"
                                        onclick="openAssignModal(
                                            <?= $index ?>,
                                            <?= htmlspecialchars(json_encode($assignment['project']), ENT_QUOTES, 'UTF-8') ?>,
                                            <?= htmlspecialchars(json_encode($assignment['freelancer']), ENT_QUOTES, 'UTF-8') ?>,
                                            <?= htmlspecialchars(json_encode($assignment['budget']), ENT_QUOTES, 'UTF-8') ?>,
                                            <?= htmlspecialchars(json_encode($assignment['duration']), ENT_QUOTES, 'UTF-8') ?>
                                        )"
                                    >
                                        Assign Project
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="assign-btn" disabled>
                                        <?= e(
                                            $assignment['status'] === 'Completed'
                                                ? 'Completed'
                                                : ($assignment['status'] === 'Assigned'
                                                    ? 'Assigned'
                                                    : 'In Progress')
                                        ) ?>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    </tbody>
                </table>

                <div class="empty-message" id="emptyMessage">
                    No assignments found.
                </div>
            </div>

            <div class="notice" id="successNotice"></div>

        </section>

    </main>
</div>

<div class="modal-overlay" id="assignModal">
    <div class="modal-box">
        <h2>Confirm Project Assignment</h2>
        <p>Please review the project details before assigning it to the freelancer.</p>

        <div class="modal-info" id="modalInfo"></div>

        <div class="modal-actions">
            <button type="button" class="cancel-btn" onclick="closeAssignModal()">
                Cancel
            </button>
            <button type="button" class="confirm-btn" onclick="confirmAssignment()">
                Confirm Assignment
            </button>
        </div>
    </div>
</div>

<form id="assignmentForm" method="POST" action="hiring-assignment.php" style="display:none;">
    <input type="hidden" name="action" value="confirm_assignment">
    <input type="hidden" name="proposal_id" id="assignmentProposalId" value="">
</form>

<script>
let selectedRow = null;

const searchInput = document.getElementById('assignmentSearch');
const statusFilter = document.getElementById('assignmentFilter');
const rows = document.querySelectorAll('#assignmentTableBody tr');
const emptyMessage = document.getElementById('emptyMessage');

function filterAssignments() {
    const search = searchInput.value.toLowerCase().trim();
    const selectedStatus = statusFilter.value;
    let visible = 0;

    rows.forEach(row => {
        const matchesSearch = row.dataset.search.includes(search);
        const matchesStatus =
            selectedStatus === 'all' ||
            row.dataset.status === selectedStatus;

        const show = matchesSearch && matchesStatus;
        row.style.display = show ? '' : 'none';

        if (show) visible++;
    });

    emptyMessage.style.display = visible === 0 ? 'block' : 'none';
}

searchInput.addEventListener('input', filterAssignments);
statusFilter.addEventListener('change', filterAssignments);

function openAssignModal(index, project, freelancer, budget, duration) {
    selectedRow = rows[index];

    const confirmButton = document.querySelector('.confirm-btn');
    confirmButton.disabled = false;
    confirmButton.textContent = 'Confirm Assignment';

    document.getElementById('modalInfo').innerHTML = `
        <strong>Project:</strong> ${escapeHTML(project)}<br>
        <strong>Freelancer:</strong> ${escapeHTML(freelancer)}<br>
        <strong>Budget:</strong> ${escapeHTML(budget)}<br>
        <strong>Duration:</strong> ${escapeHTML(duration)}
    `;

    document.getElementById('assignModal').style.display = 'flex';
}

function closeAssignModal() {
    document.getElementById('assignModal').style.display = 'none';
    selectedRow = null;
}

function confirmAssignment() {
    if (!selectedRow) return;

    const proposalId = selectedRow.dataset.proposalId;

    if (!proposalId) {
        alert('Unable to identify the selected proposal. Please refresh the page.');
        return;
    }

    const confirmButton = document.querySelector('.confirm-btn');
    confirmButton.disabled = true;
    confirmButton.textContent = 'Saving...';

    document.getElementById('assignmentProposalId').value = proposalId;
    document.getElementById('assignmentForm').submit();
}

function escapeHTML(value) {
    return String(value).replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[character]);
}

document.getElementById('assignModal').addEventListener('click', event => {
    if (event.target.id === 'assignModal') {
        closeAssignModal();
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
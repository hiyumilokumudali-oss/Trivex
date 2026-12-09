<?php
require_once __DIR__ . '/../includes/auth.php';

// Enable authentication after the shared login flow is finalised.
// requireLogin();

$pageTitle = 'Proposal Management';

require_once __DIR__ . '/../includes/header.php';

$dashboardLinks = [
    ['label' => 'Dashboard', 'url' => '#', 'icon' => '▦'],
    ['label' => 'Projects', 'url' => '#', 'icon' => '□'],
    ['label' => 'Proposals', 'url' => '/core/proposals.php', 'icon' => '▤'],
    ['label' => 'Assignments', 'url' => '/core/hiring-assignment.php', 'icon' => '◫'],
    ['label' => 'Workspace', 'url' => '/core/project-workspace.php', 'icon' => '▧'],
    ['label' => 'Messages', 'url' => '/core/messages.php', 'icon' => '✉'],
    ['label' => 'Payments', 'url' => '/core/payment-management.php', 'icon' => '▣'],
    ['label' => 'Reviews', 'url' => '/core/reviews.php', 'icon' => '☆'],
    ['label' => 'Notifications', 'url' => '/core/notifications.php', 'icon' => '♧']
];

require_once __DIR__ . '/../config/database.php';

$proposals = [];

try {
    $pdo = getDatabaseConnection();

    $sql = "
        SELECT
            p.ProposalID,
            p.ProjectID,
            pr.Title AS ProjectName,
            u.FirstName,
            u.LastName,
            p.ProposedAmount,
            p.DeliveryDays,
            p.Status,
            ISNULL(rv.AverageRating, 0) AS AverageRating,
            ISNULL(rv.ReviewCount, 0) AS ReviewCount
        FROM dbo.Proposals p
        INNER JOIN dbo.Projects pr
            ON p.ProjectID = pr.ProjectID
        INNER JOIN dbo.FreelancerProfiles fp
            ON p.FreelancerProfileID = fp.FreelancerProfileID
        INNER JOIN dbo.Users u
            ON fp.UserID = u.UserID
        LEFT JOIN (
            SELECT
                RevieweeID,
                AVG(CAST(Rating AS DECIMAL(10, 2))) AS AverageRating,
                COUNT(*) AS ReviewCount
            FROM dbo.Reviews
            GROUP BY RevieweeID
        ) rv
            ON rv.RevieweeID = u.UserID
        ORDER BY p.ProposalID DESC
    ";

    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $firstName = trim($row['FirstName']);
        $lastName = trim($row['LastName']);
        $fullName = $firstName . ' ' . $lastName;

        $initials = strtoupper(
            substr($firstName, 0, 1) .
            substr($lastName, 0, 1)
        );

        $reviewCount = (int) $row['ReviewCount'];

        $proposals[] = [
            'title' => $row['ProjectName'],
            'id' => 'Project #' . $row['ProjectID'],
            'proposal_id' => $row['ProposalID'],
            'freelancer' => $fullName,
            'initials' => $initials,
            'rating' => $reviewCount > 0
                ? number_format((float) $row['AverageRating'], 1)
                : 'N/A',
            'reviews' => $reviewCount,
            'budget' => 'LKR ' . number_format((float) $row['ProposedAmount']),
            'duration' => $row['DeliveryDays'] . ' Days',
            'status' => $row['Status']
        ];
    }

} catch (PDOException $e) {
    die('Proposal SQL Error: ' . htmlspecialchars($e->getMessage()));
} catch (RuntimeException $e) {
    die('Database Connection Error: ' . htmlspecialchars($e->getMessage()));
}

// Project filter options
$projectOptions = [];

foreach ($proposals as $proposal) {
    $projectOptions[strtolower($proposal['title'])] = $proposal['title'];
}

// Status filter options
$statusOptions = [];

foreach ($proposals as $proposal) {
    $statusValue = strtolower(trim($proposal['status']));
    $statusOptions[$statusValue] = $proposal['status'];
}

// Ensure Pending is always available in the filter.
$statusOptions['pending'] = 'Pending';

?>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f4f6fa;
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
    color: #1f2937;
}

.dashboard-layout {
    min-height: 100vh;
}

.trivex-topbar {
    height: 76px;
    width: 100%;
    background: #0b1f3b;
    display: flex;
    align-items: center;
    padding: 0 28px;
    gap: 45px;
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

.trivex-logo {
    width: 42px;
    height: 42px;
    object-fit: contain;
}

.trivex-brand span {
    color: #ffffff !important;
    font-size: 25px;
    font-weight: 700;
    letter-spacing: 1px;
    display: inline-block;
}

.top-search {
    width: min(430px, 40vw);
    height: 40px;
    background: #ffffff;
    border: none;
    border-radius: 22px;
    padding: 0 18px;
    outline: none;
    font-size: 13px;
}

.topbar-spacer {
    flex: 1;
}

.topbar-notification {
    color: #ffffff;
    font-size: 22px;
    position: relative;
}

.member-profile {
    display: flex;
    align-items: center;
    gap: 12px;
    color: #ffffff;
}

.member-avatar {
    width: 40px;
    height: 40px;
    background: #ffffff;
    color: #0b1f3b;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-weight: 700;
}

.member-info strong {
    display: block;
    font-size: 13px;
}

.member-info small {
    color: #bdc8d8;
    font-size: 11px;
}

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
    transition: background 0.2s ease;
}

.dashboard-sidebar nav a:hover {
    background: #173657;
}

.dashboard-sidebar nav a.active {
    background: #ff7a00;
    color: #ffffff;
}

.menu-icon {
    width: 16px;
    text-align: center;
    font-size: 15px;
}

.dashboard-main {
    margin-left: 220px;
    padding: 76px 30px 35px;
    min-height: 100vh;
}

.page-heading {
    margin: 36px 0 24px;
}

.page-heading h1 {
    margin: 0 0 7px;
    color: #0b1f3b;
    font-size: 25px;
    font-weight: 700;
}

.page-heading p {
    margin: 0;
    color: #87909d;
    font-size: 13px;
}

.proposal-card {
    background: #ffffff;
    border: 1px solid #e5e9ef;
    border-radius: 13px;
    padding: 22px;
    box-shadow: 0 2px 8px rgba(11, 31, 59, 0.025);
}

.card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 18px;
}

.card-heading h2 {
    margin: 0;
    color: #0b1f3b;
    font-size: 17px;
}

.sample-count {
    color: #9299a3;
    font-size: 11px;
}

.proposal-filters {
    display: grid;
    grid-template-columns: minmax(180px, 1fr) 200px 145px;
    gap: 14px;
    margin-bottom: 18px;
}

.proposal-filters input,
.proposal-filters select {
    width: 100%;
    height: 40px;
    border: 1px solid #e0e4ea;
    border-radius: 8px;
    padding: 0 12px;
    background: #ffffff;
    color: #59616d;
    outline: none;
    font-size: 12px;
}

.proposal-filters input:focus,
.proposal-filters select:focus {
    border-color: #00b8ff;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.proposal-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 760px;
}

.proposal-table thead {
    background: #f4f6f9;
}

.proposal-table th {
    padding: 13px 10px;
    text-align: left;
    color: #818995;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
}

.proposal-table td {
    padding: 15px 10px;
    border-bottom: 1px solid #edf0f3;
    font-size: 12px;
    color: #374151;
    vertical-align: middle;
}

.proposal-table tbody tr:last-child td {
    border-bottom: none;
}

.proposal-table tbody tr:hover {
    background: #fafbfd;
}

.proposal-title {
    color: #172c46;
    font-weight: 700;
    margin-bottom: 5px;
}

.project-id {
    color: #9aa1ab;
    font-size: 10px;
}

.freelancer-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}

.freelancer-avatar {
    width: 33px;
    height: 33px;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    color: #ffffff;
    background: #638c91;
    font-size: 10px;
    font-weight: 700;
    flex-shrink: 0;
}

.freelancer-name {
    font-size: 11px;
    color: #374151;
    margin-bottom: 3px;
}

.freelancer-rating {
    color: #d6a63b;
    font-size: 10px;
}

.freelancer-rating span {
    color: #9aa1ab;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
}

.status-pending {
    background: #fff3d5;
    color: #b88926;
}

.status-accepted {
    background: #d9f6e9;
    color: #32845f;
}

.status-rejected {
    background: #fde4e7;
    color: #c45c69;
}

.action-button {
    border: none;
    background: transparent;
    color: #687385;
    font-size: 18px;
    cursor: pointer;
}

.action-cell {
    position: relative;
}

.proposal-action-menu {
    display: none;
    position: absolute;
    right: 20px;
    top: 35px;
    min-width: 150px;
    background: #fff;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.12);
    z-index: 100;
    padding: 6px 0;
}

.proposal-action-menu.show {
    display: block;
}

.proposal-action-menu a,
.proposal-action-menu button {
    display: block;
    width: 100%;
    padding: 10px 14px;
    border: none;
    background: none;
    color: #1F2937;
    text-align: left;
    text-decoration: none;
    font-size: 13px;
    cursor: pointer;
}

.proposal-action-menu a:hover,
.proposal-action-menu button:hover {
    background: #F5F7FA;
}

.empty-message {
    display: none;
    text-align: center;
    padding: 28px;
    color: #9299a3;
    font-size: 13px;
}

.preview-note {
    margin: 18px 0 0;
    color: #a0a6af;
    font-size: 10px;
}

@media (max-width: 900px) {
    .dashboard-sidebar {
        width: 180px;
    }

    .dashboard-main {
        margin-left: 180px;
        padding-left: 20px;
        padding-right: 20px;
    }

    .trivex-topbar {
        gap: 20px;
    }

    .proposal-filters {
        grid-template-columns: 1fr 1fr;
    }

    .proposal-filters input {
        grid-column: 1 / -1;
    }
}

@media (max-width: 600px) {
    .trivex-topbar {
        height: 68px;
        padding: 0 14px;
        gap: 12px;
    }

    .trivex-brand {
        width: auto;
        gap: 7px;
    }

    .trivex-logo {
        width: 32px;
        height: 32px;
    }

    .trivex-brand span {
        font-size: 18px;
    }

    .top-search {
        width: 100%;
        min-width: 0;
        height: 36px;
    }

    .topbar-notification,
    .member-info {
        display: none;
    }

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

    .menu-icon {
        font-size: 16px;
    }

    .dashboard-main {
        margin-left: 65px;
        padding: 68px 12px 25px;
    }

    .page-heading {
        margin-top: 25px;
    }

    .page-heading h1 {
        font-size: 21px;
    }

    .proposal-card {
        padding: 14px;
    }

    .proposal-filters {
        grid-template-columns: 1fr;
    }

    .proposal-filters input {
        grid-column: auto;
    }
}
</style>

<div class="dashboard-layout">

    <header class="trivex-topbar">

        <a href="/index.php" class="trivex-brand">
            <img
                src="/assets/images/logo/trivex-logo-full.png"
                alt="TRIVEX Logo"
                class="trivex-logo"
            >
            <span>TRIVEX</span>
        </a>

        <input
            type="search"
            class="top-search"
            placeholder="Search projects, proposals..."
            aria-label="Search projects and proposals"
        >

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

                <a
                    href="<?= e($link['url']) ?>"
                    class="<?= $link['label'] === 'Proposals' ? 'active' : '' ?>"
                >
                    <span class="menu-icon">
                        <?= e($link['icon']) ?>
                    </span>

                    <span>
                        <?= e($link['label']) ?>
                    </span>
                </a>

            <?php endforeach; ?>

        </nav>

    </aside>

    <main class="dashboard-main">

        <section class="page-heading">
            <h1>Proposal Management</h1>
            <p>Review and manage all proposals for your projects.</p>
        </section>

        <section class="proposal-card">

            <div class="card-heading">
                <h2>All Proposals</h2>

                <span class="sample-count">
                    <?= count($proposals) ?> proposals
                </span>
            </div>

            <div class="proposal-filters">

                <input
                    type="search"
                    id="proposalSearch"
                    placeholder="⌕ Search by project or freelancer..."
                    aria-label="Search proposals"
                >

                <select id="projectFilter" aria-label="Filter by project">

                    <option value="all">All Projects</option>

                    <?php foreach ($projectOptions as $projectValue => $projectName): ?>

                        <option value="<?= e($projectValue) ?>">
                            <?= e($projectName) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <select id="statusFilter" aria-label="Filter by status">

                    <option value="all">All Statuses</option>

                    <?php foreach ($statusOptions as $statusValue => $statusName): ?>

                        <option value="<?= e($statusValue) ?>">
                            <?= e($statusName) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="table-wrapper">

                <table class="proposal-table">

                    <thead>
                        <tr>
                            <th>Proposal</th>
                            <th>Freelancer</th>
                            <th>Budget</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody id="proposalTableBody">

                        <?php foreach ($proposals as $proposal): ?>

                            <tr
                                data-status="<?= strtolower(e($proposal['status'])) ?>"
                                data-project="<?= strtolower(e($proposal['title'])) ?>"
                            >

                                <td>
                                    <div class="proposal-title">
                                        <?= e($proposal['title']) ?>
                                    </div>

                                    <div class="project-id">
                                        <?= e($proposal['id']) ?>
                                    </div>
                                </td>

                                <td>

                                    <div class="freelancer-cell">

                                        <div class="freelancer-avatar">
                                            <?= e($proposal['initials']) ?>
                                        </div>

                                        <div>

                                            <div class="freelancer-name">
                                                <?= e($proposal['freelancer']) ?>
                                            </div>

                                            <div class="freelancer-rating">
                                                ★ <?= e($proposal['rating']) ?>

                                                <span>
                                                    (<?= (int) $proposal['reviews'] ?> reviews)
                                                </span>
                                            </div>

                                        </div>

                                    </div>

                                </td>

                                <td>
                                    <?= e($proposal['budget']) ?>
                                </td>

                                <td>
                                    <?= e($proposal['duration']) ?>
                                </td>

                                <td>

                                    <span class="status status-<?= strtolower(e($proposal['status'])) ?>">
                                        <?= e($proposal['status']) ?>
                                    </span>

                                </td>

                                <td class="action-cell">

                                    <button
                                        type="button"
                                        class="action-button"
                                        aria-label="More actions"
                                        title="More actions"
                                        onclick="toggleProposalMenu(this)"
                                    >
                                        ⋮
                                    </button>

                                    <div class="proposal-action-menu">

                                        <a href="proposal-details.php?id=<?= (int) $proposal['proposal_id'] ?>">
                                            View Details
                                        </a>

                                        <button
                                            type="button"
                                            onclick="alert('Edit feature will be connected later.')"
                                        >
                                            Edit Proposal
                                        </button>

                                        <button
                                            type="button"
                                            onclick="alert('Delete feature will be connected later.')"
                                        >
                                            Delete Proposal
                                        </button>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

                <div class="empty-message" id="emptyMessage">
                    No proposals found.
                </div>

            </div>

            <p class="preview-note">
                Proposal records are loaded from the database.
            </p>

        </section>

    </main>

</div>

<script>
const searchInput = document.getElementById('proposalSearch');
const projectFilter = document.getElementById('projectFilter');
const statusFilter = document.getElementById('statusFilter');

const proposalRows = document.querySelectorAll(
    '#proposalTableBody tr'
);

const emptyMessage = document.getElementById('emptyMessage');

function filterProposals() {

    const searchValue = searchInput.value.toLowerCase().trim();
    const selectedProject = projectFilter.value;
    const selectedStatus = statusFilter.value;

    let visibleCount = 0;

    proposalRows.forEach(row => {

        const rowText = row.textContent.toLowerCase();
        const rowStatus = row.dataset.status;
        const rowProject = row.dataset.project;

        const matchesSearch = rowText.includes(searchValue);

        const matchesProject =
            selectedProject === 'all' ||
            rowProject.includes(selectedProject);

        const matchesStatus =
            selectedStatus === 'all' ||
            rowStatus === selectedStatus;

        const visible =
            matchesSearch &&
            matchesProject &&
            matchesStatus;

        row.style.display = visible ? '' : 'none';

        if (visible) {
            visibleCount++;
        }

    });

    emptyMessage.style.display =
        visibleCount === 0 ? 'block' : 'none';
}

searchInput.addEventListener('input', filterProposals);

projectFilter.addEventListener('change', filterProposals);

statusFilter.addEventListener('change', filterProposals);

function toggleProposalMenu(button) {

    const menu = button.nextElementSibling;

    document.querySelectorAll('.proposal-action-menu').forEach(item => {

        if (item !== menu) {
            item.classList.remove('show');
        }

    });

    menu.classList.toggle('show');
}

document.addEventListener('click', function(event) {

    if (!event.target.closest('.action-cell')) {

        document.querySelectorAll('.proposal-action-menu').forEach(menu => {
            menu.classList.remove('show');
        });

    }

});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

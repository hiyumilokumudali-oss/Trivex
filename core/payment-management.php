
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Payments';
require_once __DIR__ . '/../includes/header.php';

$activePage = 'payments';

$dashboardLinks = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '#', 'icon' => '▦'],
    ['key' => 'projects', 'label' => 'Projects', 'url' => '#', 'icon' => '◇'],
    ['key' => 'proposals', 'label' => 'Proposals', 'url' => '/core/proposals.php', 'icon' => '▤'],
    ['key' => 'assignments', 'label' => 'Assignments', 'url' => '/core/hiring-assignment.php', 'icon' => '◫'],
    ['key' => 'workspace', 'label' => 'Workspace', 'url' => '/core/project-workspace.php', 'icon' => '▧'],
    ['key' => 'messages', 'label' => 'Messages', 'url' => '/core/messages.php', 'icon' => '✉️'],
    ['key' => 'payments', 'label' => 'Payments', 'url' => '/core/payment-management.php', 'icon' => '▣'],
    ['key' => 'reviews', 'label' => 'Reviews', 'url' => '/core/reviews.php', 'icon' => '★'],
    ['key' => 'notifications', 'label' => 'Notifications', 'url' => '#', 'icon' => '♧']
];

/* -------------------------------------------------
   LOAD PAYMENT RECORDS FROM DATABASE
------------------------------------------------- */

$payments = [];
$paymentError = null;

try {
    $pdo = getDatabaseConnection();

    $sql = "
        SELECT
            pay.PaymentID,
            pay.AssignmentID,
            pa.ProjectID,
            p.Title AS ProjectTitle,
            u.FirstName + ' ' + u.LastName AS FreelancerName,
            pay.Amount,
            pay.PaymentStatus,
            pay.PaymentDate
        FROM dbo.Payments AS pay
        INNER JOIN dbo.ProjectAssignments AS pa
            ON pay.AssignmentID = pa.AssignmentID
        INNER JOIN dbo.Proposals AS pr
            ON pa.ProposalID = pr.ProposalID
        INNER JOIN dbo.Projects AS p
            ON pa.ProjectID = p.ProjectID
        INNER JOIN dbo.FreelancerProfiles AS fp
            ON pr.FreelancerProfileID = fp.FreelancerProfileID
        INNER JOIN dbo.Users AS u
            ON fp.UserID = u.UserID
        ORDER BY pay.PaymentID
    ";

    $statement = $pdo->query($sql);
    $paymentRows = $statement->fetchAll(PDO::FETCH_ASSOC);

    foreach ($paymentRows as $row) {
        $paymentDate = $row['PaymentDate'];

        if ($paymentDate instanceof DateTimeInterface) {
            $formattedDate = $paymentDate->format('d M Y');
        } elseif (!empty($paymentDate)) {
            $timestamp = strtotime((string) $paymentDate);
            $formattedDate = $timestamp
                ? date('d M Y', $timestamp)
                : '—';
        } else {
            $formattedDate = '—';
        }

        $payments[] = [
            'id' => 'PAY-' . str_pad(
                (string) $row['PaymentID'],
                4,
                '0',
                STR_PAD_LEFT
            ),
            'assignment' => 'ASG-' . str_pad(
                (string) $row['AssignmentID'],
                4,
                '0',
                STR_PAD_LEFT
            ),
            'project' => $row['ProjectTitle'],
            'freelancer' => $row['FreelancerName'],
            'amount' => 'LKR ' . number_format((float) $row['Amount'], 0),
            'date' => $formattedDate,
            'status' => $row['PaymentStatus']
        ];
    }

} catch (PDOException $exception) {
    error_log('Payment management database error: ' . $exception->getMessage());
    $paymentError = 'Unable to load payment records at the moment. Please try again later.';
}
?>

<style>
body {
    margin: 0;
    background: #F5F7FA;
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
    color: #1F2937;
}

/* TOPBAR */

.trivex-topbar {
    height: 76px;
    width: 100%;
    background: #0B1F3B;
    display: flex;
    align-items: center;
    padding: 0 28px;
    gap: 35px;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    box-sizing: border-box;
}

.topbar-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 155px;
}

.topbar-logo img {
    height: 40px;
    width: 40px;
    object-fit: contain;
}

.topbar-logo span {
    color: #FFFFFF;
    font-size: 27px;
    font-weight: 700;
    letter-spacing: 0.5px;
}

.topbar-search {
    width: min(430px, 45%);
    height: 42px;
    border: none;
    outline: none;
    border-radius: 25px;
    background: #FFFFFF;
    padding: 0 20px;
    font-size: 13px;
    color: #334155;
}

.topbar-user {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 11px;
    color: #FFFFFF;
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #FFFFFF;
    color: #0B1F3B;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 16px;
}

.topbar-user strong {
    display: block;
    font-size: 12px;
}

.topbar-user small {
    display: block;
    color: #CBD5E1;
    font-size: 10px;
    margin-top: 3px;
}

/* SIDEBAR */

.dashboard-sidebar {
    position: fixed;
    top: 76px;
    left: 0;
    bottom: 0;
    width: 220px;
    background: #0B1F3B;
    padding: 22px 13px;
    overflow-y: auto;
    z-index: 5;
    box-sizing: border-box;
}

.dashboard-sidebar nav {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.dashboard-sidebar nav a {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 43px;
    padding: 10px 14px;
    border-radius: 9px;
    color: #E7EDF5;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: background 0.2s ease;
}

.dashboard-sidebar nav a:hover {
    background: #193657;
    color: #FFFFFF;
}

.dashboard-sidebar nav a.active {
    background: #FF7A00;
    color: #FFFFFF;
}

.menu-icon {
    width: 19px;
    min-width: 19px;
    text-align: center;
    font-size: 15px;
}

/* MAIN CONTENT */

.dashboard-main {
    margin-left: 220px;
    min-height: calc(100vh - 76px);
    padding: 100px 30px 45px;
    background: #F5F7FA;
    box-sizing: border-box;
}

.payments-heading {
    margin-bottom: 22px;
}

.payments-heading h1 {
    margin: 0 0 7px;
    color: #0B1F3B;
    font-size: 27px;
    font-weight: 700;
}

.payments-heading p {
    margin: 0;
    color: #8993A1;
    font-size: 13px;
}

/* SEARCH AND FILTER */

.payment-controls {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 18px;
}

.payment-search {
    flex: 1;
    min-width: 0;
    height: 40px;
    padding: 0 15px;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    outline: none;
    background: #FFFFFF;
    color: #334155;
    font-size: 12px;
}

.payment-status-filter {
    width: 190px;
    height: 40px;
    padding: 0 12px;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    background: #FFFFFF;
    color: #334155;
    font-size: 12px;
    outline: none;
}

.payment-search:focus,
.payment-status-filter:focus {
    border-color: #00B8FF;
}

/* PAYMENT TABLE */

.payment-table-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 18px 20px 12px;
    overflow: hidden;
}

.payment-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.payment-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

.payment-table thead {
    background: #F5F7FA;
}

.payment-table th {
    padding: 13px 11px;
    color: #8993A1;
    text-align: left;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    white-space: nowrap;
}

.payment-table td {
    padding: 15px 11px;
    border-bottom: 1px solid #EDF0F4;
    color: #334155;
    font-size: 11px;
    vertical-align: middle;
}

.payment-table tbody tr:last-child td {
    border-bottom: none;
}

.payment-id {
    color: #0B1F3B !important;
    font-weight: 700;
    white-space: nowrap;
}

.project-name {
    color: #334155;
    font-weight: 500;
    min-width: 170px;
}

.assignment-id {
    display: block;
    margin-top: 4px;
    color: #8993A1;
    font-size: 10px;
}

.payment-amount {
    color: #0B1F3B !important;
    font-weight: 700;
    white-space: nowrap;
}

.payment-date {
    white-space: nowrap;
}

/* STATUS BADGES */

.payment-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.status-completed {
    background: #DDF6E8;
    color: #248451;
}

.status-failed {
    background: #FDE2E2;
    color: #B42318;
}

.status-pending {
    background: #FFF2D8;
    color: #B7791F;
}

/* ACTION BUTTONS */

.payment-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: nowrap;
}

.payment-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 48px;
    padding: 7px 9px;
    border: none;
    border-radius: 7px;
    text-decoration: none;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
    cursor: pointer;
    transition: background 0.2s ease;
}

.view-button {
    background: #EAF1F8;
    color: #0B1F3B;
}

.view-button:hover {
    background: #DCE8F4;
}

.confirm-button {
    background: #FFF0DF;
    color: #C45D00;
}

.confirm-button:hover {
    background: #FFE2C2;
}

.receipt-button {
    background: #E2F5FA;
    color: #087A99;
}

.receipt-button:hover {
    background: #CDEEF7;
}

/* EMPTY MESSAGE */

.payment-empty {
    display: none;
    padding: 30px 10px;
    text-align: center;
    color: #8993A1;
    font-size: 13px;
}

/* RESPONSIVE */

@media (max-width: 900px) {
    .dashboard-main {
        padding: 100px 20px 35px;
    }
}

@media (max-width: 650px) {
    .trivex-topbar {
        padding: 0 14px;
        gap: 12px;
    }

    .topbar-logo {
        min-width: auto;
    }

    .topbar-logo span {
        font-size: 20px;
    }

    .topbar-search {
        width: 40%;
    }

    .topbar-user small {
        display: none;
    }

    .dashboard-sidebar {
        width: 75px;
        padding: 15px 7px;
    }

    .dashboard-sidebar nav a {
        justify-content: center;
        padding: 10px 5px;
        font-size: 0;
    }

    .menu-icon {
        font-size: 18px;
    }

    .dashboard-main {
        margin-left: 75px;
        padding: 100px 12px 25px;
    }

    .payment-controls {
        flex-direction: column;
        align-items: stretch;
    }

    .payment-status-filter {
        width: 100%;
    }

    .payment-table-card {
        padding: 12px;
    }
}
</style>

<!-- TOPBAR -->

<div class="trivex-topbar">

    <div class="topbar-logo">
        <img src="/assets/images/logo/trivex-logo-full.png"
             alt="TRIVEX Logo">
        <span>TRIVEX</span>
    </div>

    <input class="topbar-search"
           type="search"
           placeholder="Search projects, proposals..."
           aria-label="Search">

    <div class="topbar-user">
        <span class="user-avatar">M</span>

        <div>
            <strong>Member 02</strong>
            <small>Core Workflow</small>
        </div>
    </div>

</div>

<!-- SIDEBAR -->

<aside class="dashboard-sidebar">

    <nav aria-label="Dashboard navigation">

        <?php foreach ($dashboardLinks as $link): ?>

            <a href="<?= e($link['url']) ?>"
               class="<?= $activePage === $link['key'] ? 'active' : '' ?>">

                <span class="menu-icon"><?= e($link['icon']) ?></span>
                <span><?= e($link['label']) ?></span>

            </a>

        <?php endforeach; ?>

    </nav>

</aside>

<!-- MAIN CONTENT -->

<main class="dashboard-main">

    <div class="payments-heading">
        <h1>Payments</h1>
        <p>View and manage project payment records (simulated).</p>
    </div>

    <!-- SEARCH AND STATUS FILTER -->

    <div class="payment-controls">

        <input
            type="search"
            id="paymentSearch"
            class="payment-search"
            placeholder="⌕ Search by payment ID, project, freelancer or assignment..."
            aria-label="Search payments"
        >

        <select id="paymentStatus"
                class="payment-status-filter"
                aria-label="Filter payment status">

            <option value="all">All Statuses</option>
            <option value="completed">Completed</option>
            <option value="pending">Pending</option>
            <option value="failed">Failed</option>

        </select>

    </div>

    <!-- PAYMENT RECORDS -->

    <section class="payment-table-card">

        <div class="payment-table-wrapper">

            <table class="payment-table">

                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>Assignment / Project</th>
                        <th>Freelancer</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody id="paymentTableBody">

                    <?php if (!empty($payments)): ?>

                        <?php foreach ($payments as $payment): ?>

                            <?php
                                $statusClass = strtolower(trim((string) $payment['status']));
                                $paymentUrlId = urlencode($payment['id']);
                            ?>

                            <tr class="payment-row"
                                data-status="<?= e($statusClass) ?>">

                                <td class="payment-id">
                                    <?= e($payment['id']) ?>
                                </td>

                                <td class="project-name">

                                    <?= e($payment['assignment']) ?>

                                    <span class="assignment-id">
                                        <?= e($payment['project']) ?>
                                    </span>

                                </td>

                                <td>
                                    <?= e($payment['freelancer']) ?>
                                </td>

                                <td class="payment-amount">
                                    <?= e($payment['amount']) ?>
                                </td>

                                <td class="payment-date">
                                    <?= e($payment['date']) ?>
                                </td>

                                <td>
                                    <span class="payment-badge status-<?= e($statusClass) ?>">
                                        <?= e($payment['status']) ?>
                                    </span>
                                </td>

                                <td>

                                    <div class="payment-actions">

                                        <!-- PAYMENT DETAILS -->

                                        <a class="payment-action view-button"
                                           href="/core/payment-details.php?id=<?= $paymentUrlId ?>">
                                            View
                                        </a>

                                        <!-- PAYMENT CONFIRMATION -->

                                        <a class="payment-action confirm-button"
                                           href="/core/payment-confirmation.php?id=<?= $paymentUrlId ?>">
                                            Confirm
                                        </a>

                                        <!-- PAYMENT RECEIPT -->

                                        <a class="payment-action receipt-button"
                                           href="/core/payment-receipt.php?id=<?= $paymentUrlId ?>">
                                            Receipt
                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="payment-empty"
             id="paymentEmpty"
             style="<?= ($paymentError || empty($payments)) ? 'display:block;' : '' ?>">

            <?= e($paymentError ?? 'No payment records found.') ?>

        </div>

    </section>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('paymentSearch');
    const statusFilter = document.getElementById('paymentStatus');
    const rows = document.querySelectorAll('.payment-row');
    const emptyMessage = document.getElementById('paymentEmpty');

    function filterPayments() {

        const searchText = searchInput.value.toLowerCase().trim();
        const selectedStatus = statusFilter.value;

        let visibleCount = 0;

        rows.forEach(function (row) {

            const rowText = row.textContent.toLowerCase();
            const rowStatus = row.dataset.status;

            const matchesSearch = rowText.includes(searchText);

            const matchesStatus =
                selectedStatus === 'all' ||
                rowStatus === selectedStatus;

            if (matchesSearch && matchesStatus) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }

        });

        emptyMessage.style.display =
            visibleCount === 0 ? 'block' : 'none';

        if (visibleCount === 0 && rows.length > 0) {
            emptyMessage.textContent = 'No matching payment records found.';
        } else if (rows.length === 0 && !emptyMessage.textContent.trim()) {
            emptyMessage.textContent = 'No payment records found.';
        }
    }

    searchInput.addEventListener('input', filterPayments);
    statusFilter.addEventListener('change', filterPayments);

});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Payment Details';
require_once __DIR__ . '/../includes/header.php';

$dashboardLinks = [
    ['label' => 'Dashboard', 'url' => '#', 'icon' => '▦'],
    ['label' => 'Projects', 'url' => '#', 'icon' => '□'],
    ['label' => 'Proposals', 'url' => '/core/proposals.php', 'icon' => '▤'],
    ['label' => 'Assignments', 'url' => '/core/hiring-assignment.php', 'icon' => '◫'],
    ['label' => 'Workspace', 'url' => '/core/project-workspace.php', 'icon' => '▧'],
    ['label' => 'Messages', 'url' => '/core/messages.php', 'icon' => '✉️'],
    ['label' => 'Payments', 'url' => '/core/payment-management.php', 'icon' => '▣'],
    ['label' => 'Reviews', 'url' => '#', 'icon' => '☆'],
    ['label' => 'Notifications', 'url' => '#', 'icon' => '♧']
];

/* -------------------------------------------------
   GET PAYMENT DETAILS FROM DATABASE
------------------------------------------------- */

$payment = null;
$paymentError = null;

$paymentId = $_GET['id'] ?? '';

if (preg_match('/^PAY-(\d+)$/i', $paymentId, $matches)) {

    $databasePaymentId = (int) $matches[1];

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
            WHERE pay.PaymentID = :paymentId
        ";

        $statement = $pdo->prepare($sql);

        $statement->execute([
            ':paymentId' => $databasePaymentId
        ]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row) {

            $freelancerName = $row['FreelancerName'];

            $nameParts = preg_split('/\s+/', trim($freelancerName));
            $initials = '';

            foreach ($nameParts as $part) {
                if ($part !== '') {
                    $initials .= strtoupper(substr($part, 0, 1));
                }
            }

            $paymentDate = $row['PaymentDate'];

            if ($paymentDate instanceof DateTimeInterface) {
                $formattedDate = $paymentDate->format('d F Y');
            } elseif (!empty($paymentDate)) {
                $formattedDate = date(
                    'd F Y',
                    strtotime((string) $paymentDate)
                );
            } else {
                $formattedDate = 'Not available';
            }

            $payment = [
                'id' => 'PAY-' . str_pad(
                    (string) $row['PaymentID'],
                    4,
                    '0',
                    STR_PAD_LEFT
                ),
                'assignment_id' => $row['AssignmentID'],
                'project' => $row['ProjectTitle'],
                'project_id' => $row['ProjectID'],
                'freelancer' => $freelancerName,
                'initials' => $initials ?: 'F',
                'date' => $formattedDate,
                'amount' => (float) $row['Amount'],
                'status' => $row['PaymentStatus']
            ];

        }

    } catch (PDOException $exception) {

        error_log(
            'Payment details database error: ' . $exception->getMessage()
        );

        $paymentError = 'Unable to load payment details at the moment. Please try again later.';
    }
}

function detailStatusClass(string $status): string
{
    return match (strtolower($status)) {
        'completed' => 'completed',
        'pending' => 'pending',
        'failed' => 'failed',
        default => ''
    };
}
?>

<style>
body {
    margin: 0;
    background: #f4f6fa;
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
    color: #1f2937;
}

/* TOPBAR */

.trivex-topbar {
    height: 76px;
    background: #0b1f3b;
    display: flex;
    align-items: center;
    padding: 0 28px;
    gap: 25px;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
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

.topbar-spacer {
    flex: 1;
}

.topbar-notification {
    color: white;
    font-size: 22px;
}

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

.member-info strong {
    display: block;
    font-size: 13px;
}

.member-info small {
    color: #bdc8d8;
    font-size: 11px;
}

/* SIDEBAR */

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

.dashboard-sidebar nav a:hover {
    background: #173657;
}

.dashboard-sidebar nav a.active {
    background: #ff7a00;
    color: white;
}

.menu-icon {
    width: 16px;
    text-align: center;
}

/* MAIN CONTENT */

.dashboard-main {
    margin-left: 220px;
    padding: 110px 30px 40px;
    min-height: 100vh;
}

.back-link {
    display: inline-block;
    color: #758397;
    font-size: 13px;
    text-decoration: none;
    margin-bottom: 22px;
}

.back-link:hover {
    color: #ff7a00;
}

.page-heading {
    margin-bottom: 25px;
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

/* DETAILS GRID */

.details-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.7fr) minmax(260px, 0.9fr);
    gap: 20px;
    align-items: start;
}

.details-card {
    background: white;
    border: 1px solid #e5e9ef;
    border-radius: 13px;
    padding: 24px;
    margin-bottom: 20px;
}

.details-card h2 {
    margin: 0 0 22px;
    color: #0b1f3b;
    font-size: 16px;
}

.project-title {
    font-size: 20px;
    font-weight: 700;
    color: #0b1f3b;
    margin-bottom: 8px;
}

.muted {
    color: #8993a1;
    font-size: 12px;
}

/* FREELANCER */

.freelancer-info {
    display: flex;
    align-items: center;
    gap: 15px;
}

.freelancer-avatar {
    width: 55px;
    height: 55px;
    border-radius: 50%;
    background: #638c91;
    color: white;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 16px;
    font-weight: 700;
    flex-shrink: 0;
}

.freelancer-info strong {
    display: block;
    color: #172c46;
    font-size: 15px;
    margin-bottom: 5px;
}

/* DETAIL ROWS */

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #edf0f3;
    font-size: 12px;
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-row span {
    color: #8993a1;
}

.detail-row strong {
    color: #172c46;
    text-align: right;
}

/* STATUS BADGES */

.status-badge {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 16px;
    font-size: 10px;
    font-weight: 700;
}

.status-badge.completed {
    background: #d9f6e9;
    color: #32845f;
}

.status-badge.pending {
    background: #fff3d5;
    color: #b88926;
}

.status-badge.failed {
    background: #fde2e2;
    color: #b42318;
}

/* AMOUNT */

.amount-box {
    background: #f5f7fa;
    border-radius: 10px;
    padding: 22px;
    text-align: center;
}

.amount-box span {
    color: #8993a1;
    font-size: 12px;
}

.amount-box strong {
    display: block;
    margin-top: 10px;
    color: #0b1f3b;
    font-size: 25px;
}

/* REFERENCE */

.reference-box {
    background: #f5f7fa;
    padding: 14px;
    border-radius: 8px;
    color: #0b1f3b;
    font-size: 12px;
    font-weight: 600;
    word-break: break-word;
}

.back-button {
    display: inline-block;
    margin-top: 12px;
    padding: 12px 18px;
    background: #ff7a00;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
}

.back-button:hover {
    background: #e86d00;
}

/* NOT FOUND / ERROR */

.not-found {
    background: white;
    border-radius: 12px;
    padding: 30px;
    color: #687487;
}

.not-found h2 {
    color: #0b1f3b;
}

.error-message {
    background: #fff0f0;
    border: 1px solid #f5caca;
    color: #b42318;
    padding: 15px;
    border-radius: 8px;
    font-size: 13px;
}

/* RESPONSIVE */

@media(max-width: 850px) {
    .details-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 600px) {

    .trivex-topbar {
        height: 68px;
        padding: 0 12px;
        gap: 10px;
    }

    .trivex-brand {
        width: auto;
        gap: 6px;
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
        padding: 95px 12px 25px;
    }

    .details-card {
        padding: 17px;
    }
}
</style>

<!-- TOPBAR -->

<header class="trivex-topbar">

    <a href="/index.php" class="trivex-brand">

        <img src="/assets/images/logo/trivex-logo-full.png"
             alt="TRIVEX Logo"
             class="trivex-logo">

        <span>TRIVEX</span>

    </a>

    <input type="search"
           class="top-search"
           placeholder="Search payments, projects..."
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

<!-- SIDEBAR -->

<aside class="dashboard-sidebar">

    <nav aria-label="Dashboard navigation">

        <?php foreach ($dashboardLinks as $link): ?>

            <a href="<?= e($link['url']) ?>"
               class="<?= $link['label'] === 'Payments' ? 'active' : '' ?>">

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

<!-- MAIN CONTENT -->

<main class="dashboard-main">

    <?php if ($paymentError): ?>

        <section class="not-found">

            <h2>Payment Details</h2>

            <div class="error-message">
                <?= e($paymentError) ?>
            </div>

            <a class="back-button"
               href="/core/payment-management.php">
                Back to Payments
            </a>

        </section>

    <?php elseif (!$payment): ?>

        <section class="not-found">

            <h2>Payment Not Found</h2>

            <p>
                The requested payment record could not be found.
            </p>

            <a class="back-button"
               href="/core/payment-management.php">
                Back to Payments
            </a>

        </section>

    <?php else: ?>

        <a class="back-link"
           href="/core/payment-management.php">
            ← Back to Payments
        </a>

        <section class="page-heading">

            <h1>Payment Details</h1>

            <p>
                View complete information about this payment transaction.
            </p>

        </section>

        <div class="details-grid">

            <!-- LEFT COLUMN -->

            <div>

                <!-- PROJECT INFORMATION -->

                <section class="details-card">

                    <h2>Project Information</h2>

                    <div class="project-title">
                        <?= e($payment['project']) ?>
                    </div>

                    <div class="muted">
                        Project ID: <?= e($payment['project_id']) ?>
                    </div>

                </section>

                <!-- FREELANCER INFORMATION -->

                <section class="details-card">

                    <h2>Freelancer Information</h2>

                    <div class="freelancer-info">

                        <div class="freelancer-avatar">
                            <?= e($payment['initials']) ?>
                        </div>

                        <div>

                            <strong>
                                <?= e($payment['freelancer']) ?>
                            </strong>

                            <div class="muted">
                                Freelancer
                            </div>

                        </div>

                    </div>

                </section>

                <!-- TRANSACTION INFORMATION -->

                <section class="details-card">

                    <h2>Transaction Information</h2>

                    <div class="detail-row">

                        <span>Payment ID</span>

                        <strong>
                            <?= e($payment['id']) ?>
                        </strong>

                    </div>

                    <div class="detail-row">

                        <span>Assignment ID</span>

                        <strong>
                            <?= e($payment['assignment_id']) ?>
                        </strong>

                    </div>

                    <div class="detail-row">

                        <span>Payment Date</span>

                        <strong>
                            <?= e($payment['date']) ?>
                        </strong>

                    </div>

                    <div class="detail-row">

                        <span>Payment Method</span>

                        <strong>Not recorded</strong>

                    </div>

                    <div class="detail-row">

                        <span>Description</span>

                        <strong>
                            Project payment for
                            <?= e($payment['project']) ?>
                        </strong>

                    </div>

                </section>

            </div>

            <!-- RIGHT COLUMN -->

            <div>

                <!-- PAYMENT SUMMARY -->

                <section class="details-card">

                    <h2>Payment Summary</h2>

                    <div class="amount-box">

                        <span>Total Payment Amount</span>

                        <strong>
                            LKR <?= number_format($payment['amount'], 2) ?>
                        </strong>

                    </div>

                    <div class="detail-row">

                        <span>Current Status</span>

                        <strong>

                            <span class="status-badge <?= e(detailStatusClass($payment['status'])) ?>">

                                <?= e($payment['status']) ?>

                            </span>

                        </strong>

                    </div>

                    <div class="detail-row">

                        <span>Currency</span>

                        <strong>LKR</strong>

                    </div>

                    <div class="detail-row">

                        <span>Payment Type</span>

                        <strong>Project Payment</strong>

                    </div>

                </section>

                <!-- TRANSACTION REFERENCE -->

                <section class="details-card">

                    <h2>Transaction Reference</h2>

                    <div class="reference-box">
                        Not available in the current database.
                    </div>
                    <div class="payment-navigation">

    <?php if (strtolower($payment['status']) === 'pending'): ?>

        <a class="back-button"
           href="/core/payment-confirmation.php?id=<?= urlencode($payment['id']) ?>">
            Confirm Payment
        </a>

    <?php endif; ?>

    <?php if (strtolower($payment['status']) === 'completed'): ?>

        <a class="back-button"
           href="/core/payment-receipt.php?id=<?= urlencode($payment['id']) ?>">
            View Payment Receipt
        </a>

    <?php endif; ?>

</div>

                    <a class="back-button"
                       href="/core/payment-management.php">

                        Back to Payment History

                    </a>

                </section>

            </div>

        </div>

    <?php endif; ?>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
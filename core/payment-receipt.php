<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Payment Receipt';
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
   LOAD PAYMENT RECEIPT DATA FROM DATABASE
------------------------------------------------- */

$receipt = null;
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

            $paymentDate = $row['PaymentDate'];

            if ($paymentDate instanceof DateTimeInterface) {

                $formattedDate = $paymentDate->format('d F Y');

            } elseif (!empty($paymentDate)) {

                $timestamp = strtotime((string) $paymentDate);

                $formattedDate = $timestamp
                    ? date('d F Y', $timestamp)
                    : 'Not available';

            } else {

                $formattedDate = 'Not available';
            }

            $receipt = [
                'payment_id' => 'PAY-' . str_pad(
                    (string) $row['PaymentID'],
                    4,
                    '0',
                    STR_PAD_LEFT
                ),

                'assignment_id' => $row['AssignmentID'],
                'project' => $row['ProjectTitle'],
                'project_id' => $row['ProjectID'],
                'freelancer' => $row['FreelancerName'],
                'amount' => (float) $row['Amount'],
                'date' => $formattedDate,
                'status' => $row['PaymentStatus']
            ];
        }

    } catch (PDOException $exception) {

        error_log(
            'Payment receipt database error: ' . $exception->getMessage()
        );

        $paymentError = 'Unable to load the payment receipt at the moment. Please try again later.';
    }
}

/* A receipt is available only for completed payments. */

$canGenerateReceipt = (
    $receipt &&
    strtolower((string) $receipt['status']) === 'completed'
);
?>

<style>
body {
    margin: 0;
    background: #f4f6fa;
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
    color: #1f2937;
}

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
    align-items: center;
    justify-content: center;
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

.dashboard-main {
    margin-left: 220px;
    padding: 110px 30px 45px;
    min-height: 100vh;
}

.back-link {
    display: inline-block;
    color: #758397;
    font-size: 13px;
    text-decoration: none;
    margin-bottom: 22px;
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

.receipt-container {
    max-width: 900px;
    margin: 0 auto;
}

.receipt-card {
    background: white;
    border: 1px solid #e4e9ef;
    border-radius: 14px;
    padding: 35px;
    box-shadow: 0 4px 18px rgba(11,31,59,0.04);
}

.receipt-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    padding-bottom: 25px;
    border-bottom: 2px solid #edf0f4;
}

.receipt-logo {
    color: #0b1f3b;
    font-size: 26px;
    font-weight: 800;
}

.receipt-logo span {
    color: #ff7a00;
}

.receipt-subtitle {
    color: #8993a1;
    font-size: 12px;
    margin-top: 7px;
}

.receipt-number {
    text-align: right;
}

.receipt-number h2 {
    color: #0b1f3b;
    font-size: 21px;
    margin: 0 0 8px;
}

.receipt-number p {
    color: #8993a1;
    font-size: 12px;
    margin: 0;
}

.paid-banner {
    background: #e3f8ed;
    border: 1px solid #b8e9cf;
    border-radius: 10px;
    padding: 16px 20px;
    display: flex;
    align-items: center;
    gap: 13px;
    margin: 25px 0;
}

.paid-icon {
    width: 38px;
    height: 38px;
    background: #28a56c;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
}

.paid-banner strong {
    color: #24764f;
    font-size: 14px;
}

.paid-banner p {
    color: #56836c;
    font-size: 11px;
    margin: 4px 0 0;
}

.receipt-section {
    margin-top: 27px;
}

.receipt-section h3 {
    color: #0b1f3b;
    font-size: 15px;
    margin: 0 0 17px;
}

.receipt-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
}

.info-item {
    margin-bottom: 18px;
}

.info-item span {
    display: block;
    color: #8993a1;
    font-size: 11px;
    margin-bottom: 6px;
}

.info-item strong {
    display: block;
    color: #1b304a;
    font-size: 13px;
}

.amount-box {
    background: #f5f7fa;
    border-radius: 11px;
    padding: 23px;
    text-align: center;
    margin-top: 28px;
}

.amount-box span {
    color: #8993a1;
    font-size: 12px;
}

.amount-box strong {
    display: block;
    color: #0b1f3b;
    font-size: 30px;
    margin-top: 9px;
}

.receipt-footer {
    border-top: 1px solid #edf0f4;
    margin-top: 28px;
    padding-top: 20px;
    text-align: center;
}

.receipt-footer strong {
    color: #0b1f3b;
    font-size: 14px;
}

.receipt-footer p {
    color: #8993a1;
    font-size: 11px;
    line-height: 1.7;
}

.receipt-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 22px;
}

.action-button {
    border: none;
    border-radius: 8px;
    padding: 12px 20px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
}

.print-button {
    background: #ff7a00;
    color: white;
}

.back-button {
    background: white;
    color: #0b1f3b;
    border: 1px solid #dce3eb;
}

.not-found {
    background: white;
    border-radius: 12px;
    padding: 30px;
}

.not-found h2 {
    color: #0b1f3b;
    font-size: 18px;
    margin-top: 0;
}

.not-found p {
    color: #687487;
    font-size: 13px;
}

.not-found a {
    display: inline-block;
    margin-top: 10px;
    color: #ff7a00;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
}

@media print {
    body {
        background: white;
    }

    .trivex-topbar,
    .dashboard-sidebar,
    .page-heading,
    .back-link,
    .receipt-actions {
        display: none !important;
    }

    .dashboard-main {
        margin: 0;
        padding: 0;
    }

    .receipt-card {
        box-shadow: none;
        border: none;
    }
}

@media(max-width: 850px) {
    .receipt-grid {
        grid-template-columns: 1fr;
        gap: 0;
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

    .receipt-card {
        padding: 20px;
    }

    .receipt-header {
        flex-direction: column;
    }

    .receipt-number {
        text-align: left;
    }

    .receipt-actions {
        flex-direction: column;
    }

    .action-button {
        text-align: center;
    }
}
</style>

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

<main class="dashboard-main">

    <a class="back-link"
       href="/core/payment-management.php">
        ← Back to Payments
    </a>

    <section class="page-heading">

        <h1>Payment Receipt</h1>

        <p>Official payment receipt and transaction summary.</p>

    </section>

    <div class="receipt-container">

        <?php if ($paymentError): ?>

            <div class="not-found">

                <h2>Unable to Load Receipt</h2>

                <p><?= e($paymentError) ?></p>

                <a href="/core/payment-management.php">
                    Back to Payments
                </a>

            </div>

        <?php elseif (!$receipt): ?>

            <div class="not-found">

                <h2>Receipt Not Found</h2>

                <p>
                    The requested payment receipt could not be found.
                </p>

                <a href="/core/payment-management.php">
                    Back to Payments
                </a>

            </div>

        <?php elseif (!$canGenerateReceipt): ?>

            <div class="not-found">

                <h2>Receipt Not Available</h2>

                <p>
                    A receipt cannot be generated because this payment is
                    currently <?= e($receipt['status']) ?>.
                </p>

                <p>
                    Only payments with a Completed status can have a receipt.
                </p>

                <a href="/core/payment-details.php?id=<?= urlencode($receipt['payment_id']) ?>">
                    View Payment Details
                </a>

            </div>

        <?php else: ?>

            <div class="receipt-card">

                <div class="receipt-header">

                    <div>

                        <div class="receipt-logo">
                            TRI<span>VEX</span>
                        </div>

                        <div class="receipt-subtitle">
                            Three Forces. One Platform.
                        </div>

                    </div>

                    <div class="receipt-number">

                        <h2>PAYMENT RECEIPT</h2>

                        <p>
                            <?= e($receipt['payment_id']) ?>
                        </p>

                    </div>

                </div>

                <div class="paid-banner">

                    <div class="paid-icon">✓</div>

                    <div>

                        <strong>Payment Successfully Completed</strong>

                        <p>
                            This receipt is generated from the completed payment record in the TRIVEX database.
                        </p>

                    </div>

                </div>

                <div class="receipt-grid">

                    <section class="receipt-section">

                        <h3>Payment Information</h3>

                        <div class="info-item">

                            <span>Payment ID</span>

                            <strong>
                                <?= e($receipt['payment_id']) ?>
                            </strong>

                        </div>

                        <div class="info-item">

                            <span>Payment Date</span>

                            <strong>
                                <?= e($receipt['date']) ?>
                            </strong>

                        </div>

                        <div class="info-item">

                            <span>Payment Method</span>

                            <strong>Not recorded in database</strong>

                        </div>

                        <div class="info-item">

                            <span>Transaction Reference</span>

                            <strong>Not recorded in database</strong>

                        </div>

                    </section>

                    <section class="receipt-section">

                        <h3>Freelancer Information</h3>

                        <div class="info-item">

                            <span>Freelancer Name</span>

                            <strong>
                                <?= e($receipt['freelancer']) ?>
                            </strong>

                        </div>

                        <div class="info-item">

                            <span>Assignment ID</span>

                            <strong>
                                <?= e($receipt['assignment_id']) ?>
                            </strong>

                        </div>

                        <div class="info-item">

                            <span>Project Name</span>

                            <strong>
                                <?= e($receipt['project']) ?>
                            </strong>

                        </div>

                        <div class="info-item">

                            <span>Project ID</span>

                            <strong>
                                <?= e($receipt['project_id']) ?>
                            </strong>

                        </div>

                    </section>

                </div>

                <div class="amount-box">

                    <span>Total Amount Paid</span>

                    <strong>
                        LKR <?= number_format($receipt['amount']) ?>
                    </strong>

                </div>

                <div class="receipt-footer">

                    <strong>Thank you for using TRIVEX!</strong>

                    <p>
                        This receipt is generated from the TRIVEX payment record.<br>
                        It is a project demonstration and not proof of a bank transfer.
                    </p>

                </div>

            </div>

            <div class="receipt-actions">

                <a href="/core/payment-details.php?id=<?= urlencode($receipt['payment_id']) ?>"
                   class="action-button back-button">
                    Back to Payment Details
                </a>

                <button class="action-button print-button"
                        onclick="window.print()">
                    🖨 Print / Save as PDF
                </button>

            </div>

        <?php endif; ?>

    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
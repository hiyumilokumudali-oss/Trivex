
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Work Submission & Review';
$activePage = 'workspace';

$dashboardLinks = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '#', 'icon' => '▦'],
    ['key' => 'projects', 'label' => 'Projects', 'url' => '#', 'icon' => '◇'],
    ['key' => 'proposals', 'label' => 'Proposals', 'url' => '/core/proposals.php', 'icon' => '▤'],
    ['key' => 'assignments', 'label' => 'Assignments', 'url' => '/core/hiring-assignment.php', 'icon' => '◫'],
    ['key' => 'workspace', 'label' => 'Workspace', 'url' => '/core/project-workspace.php', 'icon' => '▧'],
    ['key' => 'messages', 'label' => 'Messages', 'url' => '/core/messages.php', 'icon' => '✉'],
    ['key' => 'payments', 'label' => 'Payments', 'url' => '/core/payment-management.php', 'icon' => '▣'],
    ['key' => 'reviews', 'label' => 'Reviews', 'url' => '#', 'icon' => '★'],
    ['key' => 'notifications', 'label' => 'Notifications', 'url' => '#', 'icon' => '♧']
];

$assignments = [];
$selectedAssignment = null;
$history = [];
$feedbackMessage = '';
$feedbackType = '';
$pageError = '';

$selectedAssignmentId = (int)($_GET['assignment'] ?? 0);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['work_review_token'])) {
    $_SESSION['work_review_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['work_review_token'];

function reviewEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

try {
    $pdo = getDatabaseConnection();

    /*
     * Load assignments that have at least one submitted work update.
     * ProjectAssignments -> Proposals -> FreelancerProfiles -> Users
     * Projects -> ClientProfiles -> Users
     */
    $sql = "
        SELECT
            pa.AssignmentID,
            pa.ProjectID,
            pa.ProposalID,
            pa.AssignedAt,
            p.Title AS ProjectName,
            p.Description AS ProjectDescription,
            prop.ProposedAmount,
            prop.DeliveryDays,
            freelancer.UserID AS FreelancerUserID,
            freelancer.FirstName AS FreelancerFirstName,
            freelancer.LastName AS FreelancerLastName,
            client.UserID AS ClientUserID,
            submission.UpdateID AS SubmissionID,
            submission.Description AS SubmissionNote,
            submission.AttachmentURL,
            submission.CreatedAt AS SubmittedAt,
            latest.UpdateType AS LatestUpdateType
        FROM dbo.ProjectAssignments pa
        INNER JOIN dbo.Projects p
            ON p.ProjectID = pa.ProjectID
        INNER JOIN dbo.ClientProfiles cp
            ON cp.ClientProfileID = p.ClientProfileID
        INNER JOIN dbo.Users client
            ON client.UserID = cp.UserID
        INNER JOIN dbo.Proposals prop
            ON prop.ProposalID = pa.ProposalID
        INNER JOIN dbo.FreelancerProfiles fp
            ON fp.FreelancerProfileID = prop.FreelancerProfileID
        INNER JOIN dbo.Users freelancer
            ON freelancer.UserID = fp.UserID
        CROSS APPLY (
            SELECT TOP 1
                pu.UpdateID,
                pu.Description,
                pu.AttachmentURL,
                pu.CreatedAt
            FROM dbo.ProjectUpdates pu
            WHERE pu.AssignmentID = pa.AssignmentID
              AND pu.UpdateType = 'Submission'
            ORDER BY pu.CreatedAt DESC, pu.UpdateID DESC
        ) submission
        OUTER APPLY (
            SELECT TOP 1 pu.UpdateType
            FROM dbo.ProjectUpdates pu
            WHERE pu.AssignmentID = pa.AssignmentID
            ORDER BY pu.CreatedAt DESC, pu.UpdateID DESC
        ) latest
        ORDER BY submission.CreatedAt DESC
    ";

    $stmt = $pdo->query($sql);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Select the requested assignment, or the first available one.
    if ($selectedAssignmentId === 0 && !empty($assignments)) {
        $selectedAssignmentId = (int)$assignments[0]['AssignmentID'];
    }

    foreach ($assignments as $assignment) {
        if ((int)$assignment['AssignmentID'] === $selectedAssignmentId) {
            $selectedAssignment = $assignment;
            break;
        }
    }

    // Process Approve / Request Revision.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postedToken = $_POST['csrf_token'] ?? '';
        $postedAssignmentId = (int)($_POST['assignment_id'] ?? 0);
        $action = $_POST['review_action'] ?? '';
        $revisionNote = trim($_POST['revision_note'] ?? '');

        if (!hash_equals($csrfToken, $postedToken)) {
            $feedbackMessage = 'Invalid request. Please refresh the page.';
            $feedbackType = 'error';
        } elseif (!in_array($action, ['approve', 'revision'], true)) {
            $feedbackMessage = 'Invalid review action.';
            $feedbackType = 'error';
        } elseif ($action === 'revision' && $revisionNote === '') {
            $feedbackMessage = 'Please enter a reason for requesting a revision.';
            $feedbackType = 'error';
        } else {
            // Confirm the assignment exists and has a submitted work.
            $assignmentCheck = $pdo->prepare("
                SELECT
                    pa.AssignmentID,
                    client.UserID AS ClientUserID
                FROM dbo.ProjectAssignments pa
                INNER JOIN dbo.Projects p
                    ON p.ProjectID = pa.ProjectID
                INNER JOIN dbo.ClientProfiles cp
                    ON cp.ClientProfileID = p.ClientProfileID
                INNER JOIN dbo.Users client
                    ON client.UserID = cp.UserID
                WHERE pa.AssignmentID = :assignment_id
                  AND EXISTS (
                      SELECT 1
                      FROM dbo.ProjectUpdates pu
                      WHERE pu.AssignmentID = pa.AssignmentID
                        AND pu.UpdateType = 'Submission'
                  )
            ");

            $assignmentCheck->execute([
                ':assignment_id' => $postedAssignmentId
            ]);

            $checkedAssignment = $assignmentCheck->fetch(PDO::FETCH_ASSOC);

            if (!$checkedAssignment) {
                $feedbackMessage = 'The selected assignment or submission could not be found.';
                $feedbackType = 'error';
            } else {
                // Prevent repeating an action on an already reviewed submission.
                $latestCheck = $pdo->prepare("
                    SELECT TOP 1 UpdateType
                    FROM dbo.ProjectUpdates
                    WHERE AssignmentID = :assignment_id
                    ORDER BY CreatedAt DESC, UpdateID DESC
                ");

                $latestCheck->execute([
                    ':assignment_id' => $postedAssignmentId
                ]);

                $latestType = $latestCheck->fetchColumn();

                if ($latestType !== 'Submission') {
                    $feedbackMessage = 'This submission has already been reviewed. Wait for the freelancer to submit revised work.';
                    $feedbackType = 'warning';
                } else {
                    $newType = $action === 'approve'
                        ? 'Approved'
                        : 'RevisionRequest';

                    $description = $action === 'approve'
                        ? 'Client approved the completed project.'
                        : $revisionNote;

                    /*
                     * Until the shared login/session contract is finalized,
                     * use the actual client UserID belonging to this project.
                     */
                    $reviewerId = (int)$checkedAssignment['ClientUserID'];

                    $insert = $pdo->prepare("
                        INSERT INTO dbo.ProjectUpdates
                        (
                            AssignmentID,
                            UpdatedBy,
                            UpdateType,
                            Description,
                            AttachmentURL,
                            CreatedAt
                        )
                        VALUES
                        (
                            :assignment_id,
                            :updated_by,
                            :update_type,
                            :description,
                            NULL,
                            SYSDATETIME()
                        )
                    ");

                    $insert->execute([
                        ':assignment_id' => $postedAssignmentId,
                        ':updated_by' => $reviewerId,
                        ':update_type' => $newType,
                        ':description' => $description
                    ]);

                    $result = $action === 'approve'
                        ? 'approved'
                        : 'revision-requested';

                    header(
                        'Location: work-submission-review.php?assignment=' .
                        $postedAssignmentId . '&result=' . $result
                    );
                    exit;
                }
            }
        }

        $selectedAssignmentId = $postedAssignmentId;

        // Keep the selected assignment after an unsuccessful POST.
        foreach ($assignments as $assignment) {
            if ((int)$assignment['AssignmentID'] === $selectedAssignmentId) {
                $selectedAssignment = $assignment;
                break;
            }
        }
    }

    if (isset($_GET['result'])) {
        if ($_GET['result'] === 'approved') {
            $feedbackMessage = 'Work approved successfully.';
            $feedbackType = 'success';
        } elseif ($_GET['result'] === 'revision-requested') {
            $feedbackMessage = 'Revision request saved successfully.';
            $feedbackType = 'warning';
        }
    }

    // Load submission and review history for the selected assignment.
    if ($selectedAssignment !== null) {
        $historyStmt = $pdo->prepare("
            SELECT
                pu.UpdateType,
                pu.Description,
                pu.CreatedAt,
                u.FirstName,
                u.LastName
            FROM dbo.ProjectUpdates pu
            INNER JOIN dbo.Users u
                ON u.UserID = pu.UpdatedBy
            WHERE pu.AssignmentID = :assignment_id
            ORDER BY pu.CreatedAt DESC, pu.UpdateID DESC
        ");

        $historyStmt->execute([
            ':assignment_id' => $selectedAssignmentId
        ]);

        $history = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (Throwable $e) {
    error_log('Work Submission Review: ' . $e->getMessage());
    $pageError = $e->getMessage();
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
body {
    margin: 0;
    background: #F5F7FA;
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
}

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
    z-index: 10;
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
    letter-spacing: .5px;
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
}

.topbar-user {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 11px;
    color: #FFFFFF;
}

.topbar-notification {
    color: #FFFFFF;
    font-size: 19px;
    margin-right: 8px;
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
    transition: background .2s ease;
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

.dashboard-main {
    margin-left: 220px;
    min-height: calc(100vh - 76px);
    padding: 55px 30px 45px;
    background: #F5F7FA;
}

.work-review-page .breadcrumb {
    color: #8A94A3;
    font-size: 12px;
    margin-bottom: 10px;
}

.work-review-page h1 {
    color: #0B1F3B;
    font-size: 27px;
    font-weight: 700;
    margin: 0 0 7px;
}

.work-review-subtitle {
    color: #8993A1;
    font-size: 13px;
    margin: 0 0 25px;
}

.assignment-selector {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 16px;
    margin-bottom: 20px;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
}

.assignment-selector label {
    font-size: 12px;
    font-weight: 700;
    color: #0B1F3B;
}

.assignment-selector select {
    flex: 1;
    min-width: 0;
    height: 40px;
    padding: 0 12px;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    background: #FFFFFF;
    font-size: 12px;
}

.work-project-header {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 18px 20px;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    margin-bottom: 22px;
}

.work-project-icon {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    background: #0B1F3B;
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    font-weight: 700;
}

.work-project-info {
    flex: 1;
}

.work-project-info h2 {
    margin: 0 0 6px;
    color: #0B1F3B;
    font-size: 16px;
}

.work-project-info p {
    margin: 0;
    color: #8993A1;
    font-size: 11px;
}

.work-status {
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.status-approved {
    background: #E4F7ED;
    color: #27845B;
}

.status-revision {
    background: #FFF4E5;
    color: #A65B00;
}

.status-review {
    background: #E5F3FC;
    color: #2782B6;
}

.work-review-grid {
    display: grid;
    grid-template-columns: 1.15fr .85fr;
    gap: 18px;
}

.work-panel {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 22px;
}

.work-panel h2 {
    margin: 0 0 18px;
    font-size: 16px;
    color: #0B1F3B;
}

.submitted-file {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 15px;
    border: 1px solid #E2E8F0;
    border-radius: 9px;
    background: #FAFBFD;
}

.file-icon {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    background: #E8F3FC;
    color: #2585B9;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
}

.file-details {
    flex: 1;
    min-width: 0;
}

.file-details strong {
    display: block;
    color: #0B1F3B;
    font-size: 13px;
    margin-bottom: 5px;
    overflow-wrap: anywhere;
}

.file-details small {
    color: #8993A1;
    font-size: 10px;
}

.download-link {
    text-decoration: none;
    color: #0B1F3B;
    font-size: 22px;
}

.submission-note {
    margin-top: 20px;
}

.submission-note h3 {
    margin: 0 0 9px;
    font-size: 13px;
    color: #0B1F3B;
}

.submission-note p {
    margin: 0;
    font-size: 12px;
    line-height: 1.7;
    color: #8993A1;
    overflow-wrap: anywhere;
}

.review-actions {
    display: flex;
    flex-direction: column;
    gap: 13px;
}

.review-actions p {
    margin: -8px 0 8px;
    color: #8993A1;
    font-size: 12px;
    line-height: 1.6;
}

.review-action-button {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 9px;
    width: 100%;
    min-height: 43px;
    border: 0;
    border-radius: 8px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 700;
}

.approve-button {
    background: #FF7A00;
    color: #FFFFFF;
}

.approve-button:hover {
    background: #E96D00;
}

.revision-button {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    color: #0B1F3B;
}

.revision-button:hover {
    background: #F3F6FA;
}

.revision-note {
    width: 100%;
    min-height: 90px;
    box-sizing: border-box;
    resize: vertical;
    padding: 11px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    font: inherit;
    font-size: 12px;
    margin-bottom: 10px;
}

.review-feedback {
    padding: 12px 15px;
    margin-bottom: 18px;
    border-radius: 8px;
    font-size: 12px;
}

.review-feedback.success {
    background: #E4F7ED;
    color: #27845B;
}

.review-feedback.warning {
    background: #FFF4E5;
    color: #A65B00;
}

.review-feedback.error {
    background: #FDECEC;
    color: #B42318;
}

.history-panel {
    margin-top: 18px;
}

.history-item {
    display: grid;
    grid-template-columns: 12px 1fr;
    gap: 12px;
    padding-bottom: 17px;
}

.history-marker {
    width: 9px;
    height: 9px;
    margin-top: 4px;
    border-radius: 50%;
    background: #00B8FF;
}

.history-item strong {
    display: block;
    color: #0B1F3B;
    font-size: 12px;
    margin-bottom: 4px;
}

.history-item p {
    margin: 0 0 4px;
    color: #6B7280;
    font-size: 11px;
    line-height: 1.6;
}

.history-item small {
    color: #8993A1;
    font-size: 10px;
}

.empty-state {
    padding: 28px 20px;
    text-align: center;
    background: #FFFFFF;
    border: 1px dashed #CBD5E1;
    border-radius: 12px;
    color: #6B7280;
    font-size: 13px;
}

.empty-state strong {
    display: block;
    color: #0B1F3B;
    margin-bottom: 7px;
    font-size: 15px;
}

@media (max-width: 900px) {
    .work-review-grid {
        grid-template-columns: 1fr;
    }

    .dashboard-main {
        padding: 24px 20px;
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
        padding: 20px 12px;
    }

    .work-project-header {
        flex-wrap: wrap;
    }

    .work-status {
        margin-left: 60px;
    }

    .assignment-selector {
        align-items: stretch;
        flex-direction: column;
    }
}
</style>

<!-- TOP BAR -->
<div class="trivex-topbar">
    <div class="topbar-logo">
        <img src="/assets/images/logo/trivex-logo-full.png" alt="TRIVEX Logo">
        <span>TRIVEX</span>
    </div>

    <input class="topbar-search"
           type="search"
           placeholder="Search projects, proposals...">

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
            <a href="<?= reviewEscape($link['url']) ?>"
               class="<?= $activePage === $link['key'] ? 'active' : '' ?>">
                <span class="menu-icon"><?= reviewEscape($link['icon']) ?></span>
                <span><?= reviewEscape($link['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>

<!-- MAIN CONTENT -->
<main class="dashboard-main work-review-page">

    <div class="breadcrumb">
        Assignments &nbsp;›&nbsp; Workspace &nbsp;›&nbsp; Submission
    </div>

    <h1>Work Submission &amp; Review</h1>

    <p class="work-review-subtitle">
        Review the submitted work and approve it or request revisions.
    </p>

    <?php if ($pageError !== ''): ?>
        <div class="review-feedback error">
            <?= reviewEscape($pageError) ?>
        </div>
    <?php endif; ?>

    <?php if ($feedbackMessage !== ''): ?>
        <div class="review-feedback <?= reviewEscape($feedbackType) ?>">
            <?= reviewEscape($feedbackMessage) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($assignments)): ?>

        <form method="get" class="assignment-selector">
            <label for="assignmentSelect">Select Assignment</label>

            <select name="assignment"
                    id="assignmentSelect"
                    onchange="this.form.submit()">

                <?php foreach ($assignments as $assignment): ?>
                    <option
                        value="<?= (int)$assignment['AssignmentID'] ?>"
                        <?= (int)$assignment['AssignmentID'] === $selectedAssignmentId ? 'selected' : '' ?>>

                        <?= reviewEscape($assignment['ProjectName']) ?>
                        — Assignment #<?= (int)$assignment['AssignmentID'] ?>

                    </option>
                <?php endforeach; ?>

            </select>
        </form>

        <?php if ($selectedAssignment !== null): ?>

            <?php
            $latestType = $selectedAssignment['LatestUpdateType'] ?? '';

            if ($latestType === 'Approved') {
                $statusLabel = 'Approved';
                $statusClass = 'status-approved';
            } elseif ($latestType === 'RevisionRequest') {
                $statusLabel = 'Revision Requested';
                $statusClass = 'status-revision';
            } else {
                $statusLabel = 'In Review';
                $statusClass = 'status-review';
            }

            $submittedAt = !empty($selectedAssignment['SubmittedAt'])
                ? date('d M Y, h:i A', strtotime($selectedAssignment['SubmittedAt']))
                : 'Date unavailable';

            $attachment = trim((string)($selectedAssignment['AttachmentURL'] ?? ''));
            ?>

            <!-- PROJECT HEADER -->
            <section class="work-project-header">

                <div class="work-project-icon">AI</div>

                <div class="work-project-info">
                    <h2><?= reviewEscape($selectedAssignment['ProjectName']) ?></h2>

                    <p>
                        PRJ-<?= (int)$selectedAssignment['ProjectID'] ?>
                        &nbsp;·&nbsp;
                        ASN-<?= (int)$selectedAssignment['AssignmentID'] ?>
                        &nbsp;·&nbsp;
                        <?= reviewEscape(
                            $selectedAssignment['FreelancerFirstName'] . ' ' .
                            $selectedAssignment['FreelancerLastName']
                        ) ?>
                    </p>
                </div>

                <span class="work-status <?= reviewEscape($statusClass) ?>">
                    <?= reviewEscape($statusLabel) ?>
                </span>

            </section>

            <!-- SUBMISSION AND REVIEW -->
            <div class="work-review-grid">

                <!-- SUBMITTED WORK -->
                <section class="work-panel">

                    <h2>Submitted Work</h2>

                    <div class="submitted-file">

                        <div class="file-icon">▤</div>

                        <div class="file-details">

                            <strong>
                                <?= $attachment !== ''
                                    ? reviewEscape(basename($attachment))
                                    : 'No attachment provided' ?>
                            </strong>

                            <small>
                                Submitted on <?= reviewEscape($submittedAt) ?>
                            </small>

                        </div>

                        <?php if ($attachment !== ''): ?>
                            <a class="download-link"
                               href="<?= reviewEscape($attachment) ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               title="Open submitted work">↓</a>
                        <?php else: ?>
                            <span class="file-unavailable">—</span>
                        <?php endif; ?>

                    </div>

                    <div class="submission-note">
                        <h3>Submission Note</h3>
                        <p>
                            <?= reviewEscape($selectedAssignment['SubmissionNote'] ?? '') ?>
                        </p>
                    </div>

                </section>

                <!-- REVIEW ACTIONS -->
                <section class="work-panel">

                    <h2>Review Actions</h2>

                    <div class="review-actions">

                        <?php if ($latestType === 'Submission'): ?>

                            <p>
                                Check the submitted project before choosing an action.
                                Your decision will be recorded in the project history.
                            </p>

                            <form method="post">
                                <input type="hidden" name="csrf_token"
                                       value="<?= reviewEscape($csrfToken) ?>">

                                <input type="hidden" name="assignment_id"
                                       value="<?= (int)$selectedAssignmentId ?>">

                                <input type="hidden" name="review_action"
                                       value="approve">

                                <button type="submit"
                                        class="review-action-button approve-button">
                                    ✓ &nbsp; Approve Work
                                </button>
                            </form>

                            <form method="post">
                                <input type="hidden" name="csrf_token"
                                       value="<?= reviewEscape($csrfToken) ?>">

                                <input type="hidden" name="assignment_id"
                                       value="<?= (int)$selectedAssignmentId ?>">

                                <input type="hidden" name="review_action"
                                       value="revision">

                                <textarea class="revision-note"
                                          name="revision_note"
                                          placeholder="Explain what needs to be improved..."
                                          required></textarea>

                                <button type="submit"
                                        class="review-action-button revision-button">
                                    ↻ &nbsp; Request Revision
                                </button>
                            </form>

                        <?php elseif ($latestType === 'Approved'): ?>

                            <p>
                                This submission has already been approved.
                            </p>

                            <button type="button"
                                    class="review-action-button approve-button"
                                    disabled>
                                ✓ &nbsp; Work Approved
                            </button>

                        <?php else: ?>

                            <p>
                                A revision has been requested. The freelancer
                                must submit the revised work before another review.
                            </p>

                            <button type="button"
                                    class="review-action-button revision-button"
                                    disabled>
                                Waiting for Revised Submission
                            </button>

                        <?php endif; ?>

                    </div>

                </section>

            </div>

            <!-- SUBMISSION / REVIEW HISTORY -->
            <section class="work-panel history-panel">

                <h2>Submission &amp; Review History</h2>

                <?php if (!empty($history)): ?>

                    <?php foreach ($history as $item): ?>

                        <?php
                        $historyLabel = match ($item['UpdateType']) {
                            'Submission' => 'Work Submitted',
                            'Approved' => 'Work Approved',
                            'RevisionRequest' => 'Revision Requested',
                            default => $item['UpdateType']
                        };

                        $historyDate = !empty($item['CreatedAt'])
                            ? date('d M Y, h:i A', strtotime($item['CreatedAt']))
                            : '';
                        ?>

                        <div class="history-item">

                            <span class="history-marker"></span>

                            <div>
                                <strong>
                                    <?= reviewEscape($historyLabel) ?>
                                    —
                                    <?= reviewEscape(
                                        $item['FirstName'] . ' ' . $item['LastName']
                                    ) ?>
                                </strong>

                                <p><?= reviewEscape($item['Description']) ?></p>

                                <small><?= reviewEscape($historyDate) ?></small>
                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-state">
                        No submission history available.
                    </div>

                <?php endif; ?>

            </section>

        <?php else: ?>

            <div class="empty-state">
                <strong>Submission not found</strong>
                Please select an available assignment.
            </div>

        <?php endif; ?>

    <?php else: ?>

        <div class="empty-state">
            <strong>No work submissions available yet</strong>
            There are currently no submitted works for the available assignments.
        </div>

    <?php endif; ?>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

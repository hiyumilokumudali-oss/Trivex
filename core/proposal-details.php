<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Proposal Details';

// Handle Accept / Reject requests before loading the HTML header.
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'update_proposal'
) {
    header('Content-Type: application/json; charset=utf-8');

    $proposalId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $newStatus = $_POST['status'] ?? '';

    if (!$proposalId || !in_array($newStatus, ['Accepted', 'Rejected'], true)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid proposal request.'
        ]);
        exit;
    }

    $pdo = null;

    try {
        $pdo = getDatabaseConnection();
        $pdo->beginTransaction();

        // Lock and retrieve the selected proposal.
        $checkStmt = $pdo->prepare("
            SELECT ProposalID, ProjectID, Status
            FROM dbo.Proposals WITH (UPDLOCK, HOLDLOCK)
            WHERE ProposalID = ?
        ");

        $checkStmt->execute([$proposalId]);
        $selectedProposal = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if (!$selectedProposal) {
            $pdo->rollBack();
            http_response_code(404);

            echo json_encode([
                'success' => false,
                'message' => 'Proposal not found.'
            ]);
            exit;
        }

        if ($selectedProposal['Status'] !== 'Pending') {
            $pdo->rollBack();
            http_response_code(409);

            echo json_encode([
                'success' => false,
                'message' => 'This proposal has already been processed.'
            ]);
            exit;
        }

        $projectId = $selectedProposal['ProjectID'];
        $rejectedCount = 0;

        // When accepting, reject all other pending proposals
        // belonging to the same project.
        if ($newStatus === 'Accepted') {

            $rejectOthersStmt = $pdo->prepare("
                UPDATE dbo.Proposals
                SET Status = 'Rejected'
                WHERE ProjectID = ?
                  AND ProposalID <> ?
                  AND Status = 'Pending'
            ");

            $rejectOthersStmt->execute([
                $projectId,
                $proposalId
            ]);

            $rejectedCount = $rejectOthersStmt->rowCount();
        }

        // Update the selected proposal.
        $updateStmt = $pdo->prepare("
            UPDATE dbo.Proposals
            SET Status = ?
            WHERE ProposalID = ?
              AND Status = 'Pending'
        ");

        $updateStmt->execute([
            $newStatus,
            $proposalId
        ]);

        if ($updateStmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Proposal status could not be updated.'
            );
        }

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'status' => $newStatus,
            'rejected_count' => $rejectedCount,
            'message' => $newStatus === 'Accepted'
                ? 'Proposal accepted successfully. ' .
                  $rejectedCount .
                  ' other pending proposal(s) rejected.'
                : 'Proposal rejected successfully.'
        ]);

    } catch (Throwable $e) {

        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('Proposal decision error: ' . $e->getMessage());

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Unable to save proposal decision. Please try again.'
        ]);
    }

    exit;
}

require_once __DIR__ . '/../includes/header.php';

$proposal = null;
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

try {
    if ($id) {
        $pdo = getDatabaseConnection();

        $sql = "
            SELECT
                p.ProposalID,
                p.ProjectID,
                p.CoverLetter,
                p.ProposedAmount,
                p.DeliveryDays,
                p.Status,
                p.SubmittedAt,
                pr.Title AS ProjectName,
                fp.FreelancerProfileID,
                u.UserID,
                u.FirstName,
                u.LastName,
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
                    AVG(CAST(Rating AS DECIMAL(10,2))) AS AverageRating,
                    COUNT(*) AS ReviewCount
                FROM dbo.Reviews
                GROUP BY RevieweeID
            ) rv
                ON rv.RevieweeID = u.UserID
            WHERE p.ProposalID = ?
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $firstName = trim($row['FirstName']);
            $lastName = trim($row['LastName']);
            $fullName = $firstName . ' ' . $lastName;

            $skillsStmt = $pdo->prepare("
                SELECT s.SkillName
                FROM dbo.FreelancerSkills fs
                INNER JOIN dbo.Skills s
                    ON fs.SkillID = s.SkillID
                WHERE fs.FreelancerProfileID = ?
                ORDER BY s.SkillName
            ");

            $skillsStmt->execute([$row['FreelancerProfileID']]);
            $skills = $skillsStmt->fetchAll(PDO::FETCH_COLUMN);

            $reviewCount = (int) $row['ReviewCount'];

            $proposal = [
                'title' => $row['ProjectName'],
                'project_id' => $row['ProjectID'],
                'proposal_id' => $row['ProposalID'],
                'freelancer' => $fullName,
                'initials' => strtoupper(
                    substr($firstName, 0, 1) .
                    substr($lastName, 0, 1)
                ),
                'rating' => $reviewCount > 0
                    ? number_format((float) $row['AverageRating'], 1)
                    : 'N/A',
                'reviews' => $reviewCount,
                'budget' => 'LKR ' . number_format((float) $row['ProposedAmount']),
                'duration' => $row['DeliveryDays'] . ' Days',
                'status' => $row['Status'],
                'date' => date(
                    'd F Y',
                    strtotime($row['SubmittedAt'])
                ),
                'description' => $row['CoverLetter'] ?? '',
                'skills' => $skills
            ];
        }
    }

} catch (PDOException $e) {
    error_log('Proposal details SQL error: ' . $e->getMessage());
} catch (RuntimeException $e) {
    error_log('Proposal details database error: ' . $e->getMessage());
}

$conversationId = null;

if ($proposal) {
    $conversationStmt = $pdo->prepare("
        SELECT TOP 1 c.ConversationID
        FROM dbo.ProjectAssignments pa
        INNER JOIN dbo.Conversations c
            ON c.AssignmentID = pa.AssignmentID
        WHERE pa.ProposalID = ?
        ORDER BY c.ConversationID DESC
    ");

    $conversationStmt->execute([$proposal['proposal_id']]);
    $conversationId = $conversationStmt->fetchColumn();

    $conversationId = $conversationId
        ? (int) $conversationId
        : null;
}

$dashboardLinks = [
    ['label' => 'Dashboard', 'url' => '#', 'icon' => '▦'],
    ['label' => 'Projects', 'url' => '#', 'icon' => '□'],
    ['label' => 'Proposals', 'url' => '/core/proposals.php', 'icon' => '▤'],
    ['label' => 'Assignments', 'url' => '#', 'icon' => '◫'],
    ['label' => 'Workspace', 'url' => '#', 'icon' => '▧'],
    ['label' => 'Messages', 'url' => '#', 'icon' => '✉'],
    ['label' => 'Payments', 'url' => '#', 'icon' => '▣'],
    ['label' => 'Reviews', 'url' => '#', 'icon' => '☆'],
    ['label' => 'Notifications', 'url' => '#', 'icon' => '♧']
];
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
    padding: 110px 30px 40px;
    min-height: 100vh;
}

.back-link {
    display: inline-block;
    color: #64748b;
    text-decoration: none;
    font-size: 13px;
    margin-bottom: 22px;
}

.back-link:hover {
    color: #ff7a00;
}

.page-heading {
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

.details-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.7fr) minmax(260px, 0.8fr);
    gap: 20px;
    align-items: start;
}

.details-card {
    background: white;
    border: 1px solid #e5e9ef;
    border-radius: 13px;
    padding: 24px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(11,31,59,.025);
}

.card-title {
    color: #0b1f3b;
    font-size: 17px;
    font-weight: 700;
    margin: 0 0 20px;
}

.project-title {
    color: #0b1f3b;
    font-size: 21px;
    font-weight: 700;
    margin-bottom: 8px;
}

.project-id {
    color: #9299a3;
    font-size: 12px;
}

.freelancer-profile {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.freelancer-avatar {
    width: 55px;
    height: 55px;
    background: #638c91;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 17px;
}

.freelancer-profile h3 {
    margin: 0 0 5px;
    color: #0b1f3b;
    font-size: 16px;
}

.rating {
    color: #d6a63b;
    font-size: 12px;
}

.description {
    color: #59616d;
    line-height: 1.8;
    font-size: 13px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 14px 0;
    border-bottom: 1px solid #edf0f3;
    font-size: 13px;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    color: #87909d;
}

.info-value {
    color: #172c46;
    font-weight: 600;
    text-align: right;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 11px;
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

.skills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.skill {
    background: #eaf7fc;
    color: #087da8;
    padding: 7px 11px;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 600;
}

.action-card {
    background: white;
    border: 1px solid #e5e9ef;
    border-radius: 13px;
    padding: 22px;
}

.action-card h2 {
    color: #0b1f3b;
    font-size: 16px;
    margin: 0 0 12px;
}

.action-card p {
    color: #87909d;
    font-size: 12px;
    line-height: 1.6;
    margin-bottom: 20px;
}

.action-btn {
    width: 100%;
    min-height: 42px;
    border: none;
    border-radius: 8px;
    padding: 11px;
    font-weight: 700;
    cursor: pointer;
    margin-bottom: 10px;
}

.accept-btn {
    background: #ff7a00;
    color: white;
}

.reject-btn {
    background: white;
    color: #dc3545;
    border: 1px solid #dc3545;
}

.message-btn {
    background: #0b1f3b;
    color: white;
}

.action-btn:hover {
    opacity: .88;
}

.action-btn:disabled {
    opacity: .55;
    cursor: not-allowed;
}

.notice {
    display: none;
    padding: 12px;
    border-radius: 8px;
    background: #eaf7fc;
    color: #087da8;
    font-size: 12px;
    margin-top: 10px;
}

.not-found {
    background: white;
    padding: 30px;
    border-radius: 12px;
}

@media(max-width: 900px) {
    .dashboard-sidebar {
        width: 180px;
    }

    .dashboard-main {
        margin-left: 180px;
        padding-left: 20px;
        padding-right: 20px;
    }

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

    .details-card,
    .action-card {
        padding: 16px;
    }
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
               placeholder="Search projects, proposals..."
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
                   class="<?= $link['label'] === 'Proposals' ? 'active' : '' ?>">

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

        <a href="/core/proposals.php" class="back-link">
            ← Back to Proposals
        </a>

        <?php if ($proposal): ?>

            <section class="page-heading">
                <h1>Proposal Details</h1>
                <p>Review the freelancer's proposal and project offer.</p>
            </section>

            <div class="details-grid">

                <div>

                    <section class="details-card">

                        <h2 class="card-title">Project Information</h2>

                        <div class="project-title">
                            <?= e($proposal['title']) ?>
                        </div>

                        <div class="project-id">
                            <?= e($proposal['project_id']) ?>
                        </div>

                    </section>

                    <section class="details-card">

                        <h2 class="card-title">Freelancer Information</h2>

                        <div class="freelancer-profile">

                            <div class="freelancer-avatar">
                                <?= e($proposal['initials']) ?>
                            </div>

                            <div>

                                <h3>
                                    <?= e($proposal['freelancer']) ?>
                                </h3>

                                <div class="rating">

                                    ★ <?= e($proposal['rating']) ?>

                                    <span style="color:#9299a3">
                                        (<?= (int)$proposal['reviews'] ?> reviews)
                                    </span>

                                </div>

                            </div>

                        </div>

                        <div class="info-row">

                            <span class="info-label">
                                Submitted date
                            </span>

                            <span class="info-value">
                                <?= e($proposal['date']) ?>
                            </span>

                        </div>

                    </section>

                    <section class="details-card">

                        <h2 class="card-title">
                            Cover Letter / Proposal
                        </h2>

                        <p class="description">
                            <?= e($proposal['description']) ?>
                        </p>

                    </section>

                    <section class="details-card">

                        <h2 class="card-title">
                            Skills & Technologies
                        </h2>

                        <div class="skills">

                            <?php foreach ($proposal['skills'] as $skill): ?>

                                <span class="skill">
                                    <?= e($skill) ?>
                                </span>

                            <?php endforeach; ?>

                        </div>

                    </section>

                </div>

                <div>

                    <section class="details-card">

                        <h2 class="card-title">
                            Proposal Summary
                        </h2>

                        <div class="info-row">

                            <span class="info-label">
                                Proposed Budget
                            </span>

                            <span class="info-value">
                                <?= e($proposal['budget']) ?>
                            </span>

                        </div>

                        <div class="info-row">

                            <span class="info-label">
                                Estimated Duration
                            </span>

                            <span class="info-value">
                                <?= e($proposal['duration']) ?>
                            </span>

                        </div>

                        <div class="info-row">

                            <span class="info-label">
                                Current Status
                            </span>

                            <span class="info-value">

                                <span id="proposalStatus"
                                      class="status status-<?= strtolower(e($proposal['status'])) ?>">

                                    <?= e($proposal['status']) ?>

                                </span>

                            </span>

                        </div>

                    </section>

                    <section class="action-card">

                        <h2>Manage Proposal</h2>

                        <p>
                            Review the offer before making a decision.
                        </p>

                        <button type="button"
                                class="action-btn accept-btn"
                                onclick="updateProposal('Accepted')"
                                <?= $proposal['status'] !== 'Pending' ? 'disabled' : '' ?>>

                            ✓ Accept Proposal

                        </button>

                        <button type="button"
                                class="action-btn reject-btn"
                                onclick="updateProposal('Rejected')"
                                <?= $proposal['status'] !== 'Pending' ? 'disabled' : '' ?>>

                            ✕ Reject Proposal

                        </button>

                       <?php if ($conversationId !== null): ?>

    <a href="/core/messages.php?conversation=<?= $conversationId ?>"
       class="action-btn message-btn"
       style="display:block; text-align:center; text-decoration:none;">
        ✉ Message Freelancer
    </a>

<?php else: ?>

    <button type="button" class="action-btn message-btn" disabled>
        ✉ No Conversation Available
    </button>

<?php endif; ?>

                        <div id="actionNotice" class="notice"></div>

                    </section>

                </div>

            </div>

        <?php else: ?>

            <div class="not-found">

                <h2>Proposal Not Found</h2>

                <p>
                    The requested proposal could not be found.
                </p>

                <a href="/core/proposals.php">
                    Return to Proposals
                </a>

            </div>

        <?php endif; ?>

    </main>

</div>

<script>
async function updateProposal(newStatus) {

    const confirmed = confirm(
        'Are you sure you want to ' +
        newStatus.toLowerCase() +
        ' this proposal?'
    );

    if (!confirmed) return;

    const notice = document.getElementById('actionNotice');
    const statusElement = document.getElementById('proposalStatus');

    const decisionButtons = document.querySelectorAll(
        '.accept-btn, .reject-btn'
    );

    decisionButtons.forEach(button => {
        button.disabled = true;
    });

    notice.textContent = 'Saving proposal decision...';
    notice.style.display = 'block';

    try {

        const formData = new FormData();

        formData.append('action', 'update_proposal');

        formData.append(
            'id',
            <?= json_encode($proposal['proposal_id'] ?? null) ?>
        );

        formData.append('status', newStatus);

        const response = await fetch(
            window.location.pathname + window.location.search,
            {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }
        );

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || 'Unable to update proposal.'
            );
        }

        statusElement.textContent = result.status;

        statusElement.className =
            'status status-' + result.status.toLowerCase();

        notice.textContent = result.message;
        notice.style.display = 'block';

        // Keep decision buttons disabled after successful update.
        decisionButtons.forEach(button => {
            button.disabled = true;
        });

    } catch (error) {

        notice.textContent = error.message ||
            'Something went wrong. Please try again.';

        notice.style.display = 'block';

        decisionButtons.forEach(button => {
            button.disabled = false;
        });
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
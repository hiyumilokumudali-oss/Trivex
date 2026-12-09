<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Reviews & Ratings';
$activePage = 'reviews';

/*
 * Temporary demo identity:
 * Manager UserID 10 is used for the Member 02 demonstration.
 * Replace with the authenticated user's ID after session integration.
 */
$reviewerUserId = 10;

$dashboardLinks = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '#', 'icon' => '▦'],
    ['key' => 'projects', 'label' => 'Projects', 'url' => '#', 'icon' => '◇'],
    ['key' => 'proposals', 'label' => 'Proposals', 'url' => '/core/proposals.php', 'icon' => '▤'],
    ['key' => 'assignments', 'label' => 'Assignments', 'url' => '/core/hiring-assignment.php', 'icon' => '◫'],
    ['key' => 'workspace', 'label' => 'Workspace', 'url' => '/core/project-workspace.php', 'icon' => '▧'],
    ['key' => 'messages', 'label' => 'Messages', 'url' => '/core/messages.php', 'icon' => '✉'],
    ['key' => 'payments', 'label' => 'Payments', 'url' => '/core/payment-management.php', 'icon' => '▣'],
    ['key' => 'reviews', 'label' => 'Reviews', 'url' => '/core/reviews.php', 'icon' => '★'],
    ['key' => 'notifications', 'label' => 'Notifications', 'url' => '/core/notifications.php', 'icon' => '♧']
];

$completedProjects = [];
$yourReviews = [];
$receivedReviews = [];
$successMessage = '';
$errorMessage = '';

function reviewInitials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $initials = '';

    foreach ($parts as $part) {
        if ($part !== '') {
            $initials .= strtoupper(substr($part, 0, 1));
        }
    }

    return $initials ?: 'U';
}

function reviewDate($date): string
{
    if ($date instanceof DateTimeInterface) {
        return $date->format('d M Y');
    }

    if (!empty($date)) {
        $timestamp = strtotime((string) $date);
        return $timestamp ? date('d M Y', $timestamp) : '—';
    }

    return '—';
}

/* LOAD REVIEW DATA */

try {
    $pdo = getDatabaseConnection();

    // Completed projects available for a new review.
    $completedSql = "
        SELECT
            pa.AssignmentID,
            p.Title AS ProjectTitle,
            fp.UserID AS FreelancerUserID,
            fu.FirstName + ' ' + fu.LastName AS FreelancerName
        FROM dbo.ProjectAssignments AS pa
        INNER JOIN dbo.Projects AS p
            ON pa.ProjectID = p.ProjectID
        INNER JOIN dbo.Proposals AS pr
            ON pa.ProposalID = pr.ProposalID
        INNER JOIN dbo.FreelancerProfiles AS fp
            ON pr.FreelancerProfileID = fp.FreelancerProfileID
        INNER JOIN dbo.Users AS fu
            ON fp.UserID = fu.UserID
        WHERE LOWER(LTRIM(RTRIM(p.Status))) = 'completed'
          AND NOT EXISTS (
              SELECT 1
              FROM dbo.Reviews AS existingReview
              WHERE existingReview.AssignmentID = pa.AssignmentID
                AND existingReview.ReviewerID = :reviewerId
          )
        ORDER BY pa.AssignmentID DESC
    ";

    $statement = $pdo->prepare($completedSql);
    $statement->execute([
        ':reviewerId' => $reviewerUserId
    ]);

    $completedProjects = $statement->fetchAll(PDO::FETCH_ASSOC);

    // Reviews submitted by the demo reviewer.
    $yourReviewsSql = "
        SELECT
            r.ReviewID,
            r.AssignmentID,
            r.Rating,
            r.Comment,
            r.CreatedAt,
            reviewer.FirstName + ' ' + reviewer.LastName AS ReviewerName,
            p.Title AS ProjectTitle
        FROM dbo.Reviews AS r
        INNER JOIN dbo.Users AS reviewer
            ON r.ReviewerID = reviewer.UserID
        INNER JOIN dbo.ProjectAssignments AS pa
            ON r.AssignmentID = pa.AssignmentID
        INNER JOIN dbo.Projects AS p
            ON pa.ProjectID = p.ProjectID
        WHERE r.ReviewerID = :reviewerId
        ORDER BY r.CreatedAt DESC
    ";

    $statement = $pdo->prepare($yourReviewsSql);
    $statement->execute([
        ':reviewerId' => $reviewerUserId
    ]);

    $yourReviews = $statement->fetchAll(PDO::FETCH_ASSOC);

    // Reviews received by the demo reviewer.
    $receivedReviewsSql = "
        SELECT
            r.ReviewID,
            r.AssignmentID,
            r.Rating,
            r.Comment,
            r.CreatedAt,
            reviewer.FirstName + ' ' + reviewer.LastName AS ReviewerName,
            p.Title AS ProjectTitle
        FROM dbo.Reviews AS r
        INNER JOIN dbo.Users AS reviewer
            ON r.ReviewerID = reviewer.UserID
        INNER JOIN dbo.ProjectAssignments AS pa
            ON r.AssignmentID = pa.AssignmentID
        INNER JOIN dbo.Projects AS p
            ON pa.ProjectID = p.ProjectID
        WHERE r.RevieweeID = :revieweeId
        ORDER BY r.CreatedAt DESC
    ";

    $statement = $pdo->prepare($receivedReviewsSql);
    $statement->execute([
        ':revieweeId' => $reviewerUserId
    ]);

    $receivedReviews = $statement->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $exception) {
    $errorMessage = 'Database Error: ' . $exception->getMessage();
}

/* SUBMIT REVIEW */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['review_action'] ?? '') === 'submit_review'
) {
    $assignmentId = filter_input(
        INPUT_POST,
        'assignment_id',
        FILTER_VALIDATE_INT
    );

    $rating = filter_input(
        INPUT_POST,
        'rating',
        FILTER_VALIDATE_INT
    );

    $comment = trim((string) ($_POST['comment'] ?? ''));

    if (
        !$assignmentId ||
        !$rating ||
        $rating < 1 ||
        $rating > 5 ||
        $comment === ''
    ) {
        $errorMessage = 'Please select a completed project, choose a rating, and enter your review.';

    } elseif (strlen($comment) > 2000) {
        $errorMessage = 'Your review must be 2,000 characters or fewer.';

    } else {
        try {
            $pdo = getDatabaseConnection();

            $insertSql = "
                INSERT INTO dbo.Reviews
                    (AssignmentID, ReviewerID, RevieweeID, Rating, Comment, CreatedAt)
                SELECT
                    pa.AssignmentID,
                    :reviewerId,
                    fp.UserID,
                    :rating,
                    :comment,
                    GETDATE()
                FROM dbo.ProjectAssignments AS pa
                INNER JOIN dbo.Projects AS p
                    ON pa.ProjectID = p.ProjectID
                INNER JOIN dbo.Proposals AS pr
                    ON pa.ProposalID = pr.ProposalID
                INNER JOIN dbo.FreelancerProfiles AS fp
                    ON pr.FreelancerProfileID = fp.FreelancerProfileID
                WHERE pa.AssignmentID = :assignmentId
                  AND LOWER(LTRIM(RTRIM(p.Status))) = 'completed'
                  AND NOT EXISTS (
                      SELECT 1
                      FROM dbo.Reviews AS existingReview
                      WHERE existingReview.AssignmentID = pa.AssignmentID
                        AND existingReview.ReviewerID = :duplicateReviewerId
                  )
            ";

            $statement = $pdo->prepare($insertSql);

            $statement->execute([
                ':reviewerId' => $reviewerUserId,
                ':rating' => $rating,
                ':comment' => $comment,
                ':assignmentId' => $assignmentId,
                ':duplicateReviewerId' => $reviewerUserId
            ]);

            if ($statement->rowCount() > 0) {
                header('Location: /core/reviews.php?submitted=1');
                exit;
            }

            $errorMessage = 'This assignment is not eligible for review or you have already reviewed it.';

        } catch (PDOException $exception) {
            error_log('Review submission database error: ' . $exception->getMessage());
            $errorMessage = 'Unable to submit your review at the moment. Please try again later.';
        }
    }
}

if (isset($_GET['submitted']) && $_GET['submitted'] === '1') {
    $successMessage = 'Your review has been submitted successfully.';
}
require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* DASHBOARD LAYOUT */

.trivex-topbar {
    height: 76px;
    width: 100%;
    background: var(--primary-navy);
    display: flex;
    align-items: center;
    padding: 0 28px;
    gap: 38px;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
}

.topbar-logo {
    width: 155px;
    min-width: 155px;
    display: flex;
    align-items: center;
    gap: 9px;
    color: #fff;
    font-size: 27px;
    font-weight: 700;
    letter-spacing: 1px;
}

.topbar-logo img {
    width: 40px;
    height: 40px;
    object-fit: contain;
}

.topbar-search {
    width: min(430px, 42vw);
    height: 43px;
    border: 0;
    outline: none;
    border-radius: 25px;
    padding: 0 20px;
    background: #fff;
    color: var(--text-primary);
    font-size: 13px;
}

.topbar-user {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 11px;
    color: #fff;
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #fff;
    color: var(--primary-navy);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 17px;
}

.topbar-user strong,
.topbar-user small {
    display: block;
}

.topbar-user strong {
    font-size: 12px;
}

.topbar-user small {
    margin-top: 3px;
    font-size: 10px;
    color: #D1D9E5;
}

.dashboard-sidebar {
    position: fixed;
    top: 76px;
    left: 0;
    bottom: 0;
    width: 220px;
    background: var(--primary-navy);
    padding: 17px 13px;
    overflow-y: auto;
    z-index: 4;
}

.dashboard-sidebar .sidebar-brand {
    display: none;
}

.dashboard-sidebar nav {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.dashboard-sidebar nav a {
    min-height: 43px;
    padding: 0 14px;
    display: flex;
    align-items: center;
    gap: 13px;
    border-radius: 9px;
    color: #E8EDF5;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: background .2s ease;
}

.dashboard-sidebar nav a:hover {
    background: rgba(255,255,255,.10);
}

.dashboard-sidebar nav a.active {
    background: var(--primary-orange);
    color: #fff;
}

.dashboard-sidebar .menu-icon {
    width: 18px;
    text-align: center;
    font-size: 17px;
}

.dashboard-sidebar nav a.active .menu-icon {
    color: #fff;
}

.dashboard-main {
    margin-left: 220px;
    min-height: calc(100vh - 76px);
    background: var(--page-bg);
    padding-top: 76px;
}

/* REVIEWS PAGE */

.reviews-page {
    padding: 104px 30px 45px;
}

.reviews-page h1 {
    margin: 0 0 7px;
    color: var(--primary-navy);
    font-size: 26px;
    font-weight: 700;
}

.reviews-subtitle {
    margin: 0 0 25px;
    color: var(--text-secondary);
    font-size: 13px;
}

/* TABS */

.review-tabs {
    display: flex;
    align-items: center;
    gap: 28px;
    border-bottom: 1px solid var(--border);
    margin-bottom: 22px;
}

.review-tab {
    position: relative;
    border: 0;
    background: transparent;
    padding: 13px 12px;
    color: var(--text-secondary);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.review-tab.active {
    color: var(--primary-navy);
}

.review-tab.active::after {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    bottom: -1px;
    height: 3px;
    background: var(--primary-orange);
    border-radius: 3px 3px 0 0;
}

/* SECTION HEADINGS */

.review-section {
    margin-bottom: 27px;
}

.review-section h2 {
    margin: 0 0 13px;
    color: var(--primary-navy);
    font-size: 16px;
    font-weight: 700;
}

/* COMPLETED PROJECT CARDS */

.completed-projects {
    display: flex;
    flex-direction: column;
    gap: 11px;
}

.completed-project-card {
    min-height: 68px;
    padding: 12px 15px;
    display: flex;
    align-items: center;
    gap: 14px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 11px;
}

.project-avatar {
    width: 39px;
    height: 39px;
    min-width: 39px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--primary-navy);
    color: #fff;
    font-size: 14px;
    font-weight: 700;
}

.project-details {
    flex: 1;
    min-width: 0;
}

.project-details strong {
    display: block;
    color: var(--primary-navy);
    font-size: 13px;
    margin-bottom: 5px;
}

.project-details small {
    color: var(--text-secondary);
    font-size: 11px;
}

.completed-badge {
    padding: 6px 12px;
    border-radius: 20px;
    background: #E4F6EC;
    color: #28865B;
    font-size: 10px;
    font-weight: 700;
}

.write-review-btn {
    border: 0;
    border-radius: 8px;
    background: var(--primary-orange);
    color: #fff;
    padding: 10px 17px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}

.write-review-btn:hover {
    background: #E96D00;
}

/* YOUR REVIEWS */

.your-review-card {
    padding: 17px 18px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 11px;
    display: flex;
    align-items: flex-start;
    gap: 14px;
}

.reviewer-avatar {
    width: 42px;
    height: 42px;
    min-width: 42px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #DCEFEA;
    color: #548B83;
    font-size: 13px;
    font-weight: 700;
}

.review-content {
    flex: 1;
    min-width: 0;
}

.review-content strong {
    display: block;
    color: var(--primary-navy);
    font-size: 13px;
    margin-bottom: 5px;
}

.review-content small {
    color: var(--text-secondary);
    font-size: 11px;
}

.review-content p {
    margin: 10px 0 0;
    color: var(--text-secondary);
    font-size: 12px;
    line-height: 1.7;
}

.review-rating {
    min-width: 145px;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    white-space: nowrap;
}

.review-stars {
    color: #E8AD35;
    font-size: 16px;
    letter-spacing: 1px;
}

.review-rating strong {
    color: var(--primary-navy);
    font-size: 12px;
}

.review-rating small {
    color: var(--text-secondary);
    font-size: 10px;
}

/* RECEIVED REVIEWS */

.received-review-card {
    padding: 17px;
    margin-bottom: 11px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 11px;
    display: flex;
    align-items: center;
    gap: 14px;
}

.received-review-card .reviewer-avatar {
    background: #E6EDF8;
    color: #496A9B;
}

.received-review-info {
    flex: 1;
}

.received-review-info strong {
    display: block;
    color: var(--primary-navy);
    font-size: 13px;
    margin-bottom: 5px;
}

.received-review-info small {
    color: var(--text-secondary);
    font-size: 11px;
}

.received-review-info p {
    margin: 9px 0 0;
    color: var(--text-secondary);
    font-size: 12px;
    line-height: 1.6;
}

/* REVIEW FORM */

.review-form-panel {
    display: none;
    margin-top: 20px;
    padding: 20px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 11px;
}

.review-form-panel.show {
    display: block;
}

.review-form-panel h3 {
    margin: 0 0 15px;
    color: var(--primary-navy);
    font-size: 16px;
}

.review-form-panel label {
    display: block;
    margin: 12px 0 7px;
    color: var(--text-primary);
    font-size: 12px;
    font-weight: 600;
}

.review-form-panel select,
.review-form-panel textarea {
    width: 100%;
    padding: 11px 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: #fff;
    font-family: inherit;
    font-size: 12px;
}

.review-form-panel textarea {
    min-height: 90px;
    resize: vertical;
}

.submit-review-btn {
    margin-top: 14px;
    padding: 11px 18px;
    border: 0;
    border-radius: 8px;
    background: var(--primary-orange);
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.cancel-review-btn {
    margin-top: 14px;
    margin-left: 8px;
    padding: 11px 18px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: #fff;
    color: var(--primary-navy);
    font-size: 12px;
    cursor: pointer;
}

.review-feedback {
    margin-bottom: 17px;
    padding: 12px 15px;
    border-radius: 8px;
    background: #E4F7ED;
    color: #27845B;
    font-size: 12px;
}

.empty-message {
    padding: 25px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 10px;
    color: var(--text-secondary);
    text-align: center;
    font-size: 13px;
}

/* RESPONSIVE */

@media(max-width: 900px) {
    .reviews-page {
        padding: 24px 20px;
    }

    .review-rating {
        min-width: auto;
        flex-wrap: wrap;
    }
}

@media(max-width: 650px) {
    .trivex-topbar {
        padding: 0 15px;
        gap: 12px;
    }

    .topbar-logo {
        width: auto;
        min-width: auto;
        font-size: 20px;
    }

    .topbar-logo img {
        width: 34px;
        height: 34px;
    }

    .topbar-search {
        width: 35vw;
        padding: 0 12px;
    }

    .topbar-user {
        display: none;
    }

    .dashboard-sidebar {
        width: 180px;
    }

    .dashboard-main {
        margin-left: 180px;
    }

    .reviews-page {
        padding: 22px 15px;
    }

    .completed-project-card {
        flex-wrap: wrap;
    }

    .write-review-btn {
        margin-left: 53px;
    }

    .your-review-card {
        flex-wrap: wrap;
    }

    .review-rating {
        width: 100%;
        justify-content: flex-start;
        padding-left: 56px;
    }
}
</style>

<!-- TOP NAVIGATION BAR -->

<div class="trivex-topbar">

    <div class="topbar-logo">
        <img src="/assets/images/logo/trivex-logo-full.png" alt="TRIVEX Logo">
        <span>TRIVEX</span>
    </div>

    <input
        class="topbar-search"
        type="search"
        placeholder="Search projects, proposals..."
        aria-label="Search projects and proposals"
    >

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

            <a
                href="<?= e($link['url']) ?>"
                class="<?= ($activePage === $link['key']) ? 'active' : '' ?>"
            >
                <span class="menu-icon">
                    <?= e($link['icon']) ?>
                </span>

                <span><?= e($link['label']) ?></span>
            </a>

        <?php endforeach; ?>

    </nav>

</aside>

<!-- MAIN CONTENT -->

<main class="dashboard-main reviews-page">

    <h1>Reviews &amp; Ratings</h1>

    <p class="reviews-subtitle">
        Give and view reviews for completed projects.
    </p>

    <?php if ($successMessage !== ''): ?>

        <div class="review-feedback">
            <?= e($successMessage) ?>
        </div>

    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>

        <div class="review-feedback"
             style="background:#FDECEC;color:#B42318;">

            <?= e($errorMessage) ?>

        </div>

    <?php endif; ?>

    <!-- REVIEW TABS -->

    <div class="review-tabs">

        <button
            type="button"
            class="review-tab active"
            id="giveTab"
            onclick="showReviewTab('give')"
        >
            Give Review
        </button>

        <button
            type="button"
            class="review-tab"
            id="receivedTab"
            onclick="showReviewTab('received')"
        >
            Received Reviews
        </button>

    </div>

    <!-- GIVE REVIEW SECTION -->

    <section id="giveReviewSection">

        <div class="review-section">

            <h2>Completed Projects</h2>

            <div class="completed-projects">

                <?php if (empty($completedProjects)): ?>

                    <div class="empty-message">
                        No completed projects are currently available for review.
                    </div>

                <?php else: ?>

                    <?php foreach ($completedProjects as $project): ?>

                        <article class="completed-project-card">

                            <div class="project-avatar">AI</div>

                            <div class="project-details">

                                <strong>
                                    ASN-<?= str_pad(
                                        (string) $project['AssignmentID'],
                                        4,
                                        '0',
                                        STR_PAD_LEFT
                                    ) ?>
                                </strong>

                                <small>
                                    <?= e($project['ProjectTitle']) ?>
                                    · <?= e($project['FreelancerName']) ?>
                                </small>

                            </div>

                            <span class="completed-badge">
                                Completed
                            </span>

                            <button
                                type="button"
                                class="write-review-btn"
                                onclick="openReviewForm(<?= (int) $project['AssignmentID'] ?>)"
                            >
                                Write Review
                            </button>

                        </article>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </div>

        <!-- WRITE REVIEW FORM -->

        <div class="review-form-panel" id="reviewFormPanel">

            <h3>Write a Review</h3>

            <form method="post">

                <input
                    type="hidden"
                    name="review_action"
                    value="submit_review"
                >

                <label for="reviewAssignment">
                    Assignment
                </label>

                <select
                    name="assignment_id"
                    id="reviewAssignment"
                    required
                >

                    <option value="">
                        Select a completed project
                    </option>

                    <?php foreach ($completedProjects as $project): ?>

                        <option value="<?= (int) $project['AssignmentID'] ?>">

                            ASN-<?= str_pad(
                                (string) $project['AssignmentID'],
                                4,
                                '0',
                                STR_PAD_LEFT
                            ) ?>

                            - <?= e($project['ProjectTitle']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <label for="reviewRating">
                    Your Rating
                </label>

                <select
                    name="rating"
                    id="reviewRating"
                    required
                >
                    <option value="">Select a rating</option>
                    <option value="5">5 - Excellent</option>
                    <option value="4">4 - Very Good</option>
                    <option value="3">3 - Good</option>
                    <option value="2">2 - Fair</option>
                    <option value="1">1 - Poor</option>
                </select>

                <label for="reviewComment">
                    Your Review
                </label>

                <textarea
                    name="comment"
                    id="reviewComment"
                    placeholder="Write your feedback about this project..."
                    maxlength="2000"
                    required
                ></textarea>

                <button
                    type="submit"
                    class="submit-review-btn"
                >
                    Submit Review
                </button>

                <button
                    type="button"
                    class="cancel-review-btn"
                    onclick="closeReviewForm()"
                >
                    Cancel
                </button>

            </form>

        </div>

        <!-- YOUR REVIEWS -->

        <div class="review-section">

            <h2>Your Reviews</h2>

            <?php if (empty($yourReviews)): ?>

                <div class="empty-message">
                    You have not submitted any reviews yet.
                </div>

            <?php else: ?>

                <?php foreach ($yourReviews as $review): ?>

                    <article class="your-review-card">

                        <div class="reviewer-avatar">
                            <?= e(reviewInitials($review['ReviewerName'])) ?>
                        </div>

                        <div class="review-content">

                            <strong>
                                <?= e($review['ReviewerName']) ?>
                            </strong>

                            <small>
                                ASN-<?= str_pad(
                                    (string) $review['AssignmentID'],
                                    4,
                                    '0',
                                    STR_PAD_LEFT
                                ) ?>

                                &nbsp;·&nbsp;

                                <?= e($review['ProjectTitle']) ?>
                            </small>

                            <p>
                                <?= e($review['Comment']) ?>
                            </p>

                        </div>

                        <div class="review-rating">

                            <span class="review-stars">
                                <?= str_repeat('★', (int) $review['Rating']) ?>
                            </span>

                            <strong>
                                <?= number_format(
                                    (float) $review['Rating'],
                                    1
                                ) ?>
                            </strong>

                            <small>
                                <?= e(reviewDate($review['CreatedAt'])) ?>
                            </small>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </section>

    <!-- RECEIVED REVIEWS SECTION -->

    <section id="receivedReviewSection" style="display:none;">

        <div class="review-section">

            <h2>Reviews Received</h2>

            <?php if (empty($receivedReviews)): ?>

                <div class="empty-message">
                    No reviews have been received yet.
                </div>

            <?php else: ?>

                <?php foreach ($receivedReviews as $review): ?>

                    <article class="received-review-card">

                        <div class="reviewer-avatar">
                            <?= e(reviewInitials($review['ReviewerName'])) ?>
                        </div>

                        <div class="received-review-info">

                            <strong>
                                <?= e($review['ReviewerName']) ?>
                            </strong>

                            <small>
                                ASN-<?= str_pad(
                                    (string) $review['AssignmentID'],
                                    4,
                                    '0',
                                    STR_PAD_LEFT
                                ) ?>

                                &nbsp;·&nbsp;

                                <?= e($review['ProjectTitle']) ?>
                            </small>

                            <p>
                                <?= e($review['Comment']) ?>
                            </p>

                            <span class="review-stars">
                                <?= str_repeat('★', (int) $review['Rating']) ?>
                            </span>

                            <small>
                                &nbsp;
                                <?= number_format(
                                    (float) $review['Rating'],
                                    1
                                ) ?>

                                &nbsp;·&nbsp;

                                <?= e(reviewDate($review['CreatedAt'])) ?>
                            </small>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </section>

</main>

<script>
function showReviewTab(tab) {

    const giveSection = document.getElementById('giveReviewSection');
    const receivedSection = document.getElementById('receivedReviewSection');

    const giveTab = document.getElementById('giveTab');
    const receivedTab = document.getElementById('receivedTab');

    if (tab === 'received') {

        giveSection.style.display = 'none';
        receivedSection.style.display = 'block';

        giveTab.classList.remove('active');
        receivedTab.classList.add('active');

    } else {

        giveSection.style.display = 'block';
        receivedSection.style.display = 'none';

        receivedTab.classList.remove('active');
        giveTab.classList.add('active');
    }
}

function openReviewForm(assignmentId) {

    const formPanel = document.getElementById('reviewFormPanel');
    const assignmentSelect = document.getElementById('reviewAssignment');

    assignmentSelect.value = String(assignmentId);

    formPanel.classList.add('show');

    formPanel.scrollIntoView({
        behavior: 'smooth',
        block: 'center'
    });
}

function closeReviewForm() {

    document.getElementById('reviewFormPanel').classList.remove('show');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
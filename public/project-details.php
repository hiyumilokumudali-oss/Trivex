
<?php
$pageTitle = 'Project Details';

require_once __DIR__ . '/../config/database.php';

$pdo = getDatabaseConnection();

$projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$project = null;
$skills = [];

if ($projectId && $projectId > 0) {

    try {
        // Get project details, category and client information
        $sql = "
            SELECT
                p.ProjectID,
                p.Title,
                p.Description,
                p.MinBudget,
                p.MaxBudget,
                p.Deadline,
                p.Status,
                p.CreatedAt,
                ac.CategoryName,
                u.FirstName,
                u.LastName
            FROM Projects p
            LEFT JOIN AICategories ac
                ON p.CategoryID = ac.CategoryID
            LEFT JOIN ClientProfiles cp
                ON p.ClientProfileID = cp.ClientProfileID
            LEFT JOIN Users u
                ON cp.UserID = u.UserID
            WHERE p.ProjectID = :projectId
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['projectId' => $projectId]);

        $project = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($project) {

            // Get required skills for this project
            $skillSql = "
                SELECT s.SkillName
                FROM ProjectSkills ps
                INNER JOIN Skills s
                    ON ps.SkillID = s.SkillID
                WHERE ps.ProjectID = :projectId
                ORDER BY s.SkillName
            ";

            $skillStmt = $pdo->prepare($skillSql);
            $skillStmt->execute(['projectId' => $projectId]);

            $skills = $skillStmt->fetchAll(PDO::FETCH_COLUMN);

            // Format budget
            $minBudget = $project['MinBudget'];
            $maxBudget = $project['MaxBudget'];

            if ($minBudget !== null && $maxBudget !== null) {
                if ((float)$minBudget === (float)$maxBudget) {
                    $budget = 'LKR ' . number_format((float)$minBudget, 0);
                } else {
                    $budget = 'LKR ' . number_format((float)$minBudget, 0)
                        . ' - ' . number_format((float)$maxBudget, 0);
                }
            } elseif ($minBudget !== null) {
                $budget = 'From LKR ' . number_format((float)$minBudget, 0);
            } elseif ($maxBudget !== null) {
                $budget = 'Up to LKR ' . number_format((float)$maxBudget, 0);
            } else {
                $budget = 'Not specified';
            }

            // Format deadline and posted date
            $deadline = !empty($project['Deadline'])
                ? date('d M Y', strtotime($project['Deadline']))
                : 'Not specified';

            $postedDate = !empty($project['CreatedAt'])
                ? date('d M Y', strtotime($project['CreatedAt']))
                : 'Not specified';

            // Client name
            $clientName = trim(
                ($project['FirstName'] ?? '') . ' ' .
                ($project['LastName'] ?? '')
            );

            $project = [
                'id' => $project['ProjectID'],
                'title' => $project['Title'],
                'category' => $project['CategoryName'] ?? 'Uncategorized',
                'icon' => 'AI',
                'budget' => $budget,
                'deadline' => $deadline,
                'client' => $clientName !== '' ? $clientName : 'Client',
                'posted_date' => $postedDate,
                'description' => $project['Description'] ?? '',
                'requirements' => $project['Description'] ?? '',
                'status' => $project['Status'] ?? '',
                'skills' => $skills
            ];
        }

    } catch (PDOException $e) {
        error_log('Project Details Error: ' . $e->getMessage());
        $project = null;
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="page-container project-details-page">

    <?php if (!$project): ?>

        <section class="project-tab-panel active">
            <h2>Project Not Found</h2>
            <p>
                This project may no longer be available or the project link is invalid.
            </p>
            <a href="/browse-projects.php" class="button button-primary">
                Browse Projects
            </a>
        </section>

    <?php else: ?>

        <!-- Breadcrumb -->
        <nav class="project-breadcrumb" aria-label="Breadcrumb">
            <a href="/browse-projects.php">Projects</a>
            <span>›</span>
            <span>Project Details</span>
        </nav>

        <!-- Project Header -->
        <section class="project-details-header">

            <div class="project-details-icon">
                <?= e($project['icon']) ?>
            </div>

            <div class="project-details-main">

                <h1><?= e($project['title']) ?></h1>

                <div class="project-details-tags">

                    <span class="project-category">
                        <?= e($project['category']) ?>
                    </span>

                    <?php foreach (array_slice($project['skills'], 0, 2) as $skill): ?>
                        <span><?= e($skill) ?></span>
                    <?php endforeach; ?>

                </div>

            </div>

            <!-- Budget and Deadline -->
            <div class="project-details-sidebar">

                <div class="project-info-item">
                    <span class="project-info-icon">◈</span>
                    <div>
                        <small>Budget</small>
                        <strong><?= e($project['budget']) ?></strong>
                    </div>
                </div>

                <div class="project-info-item">
                    <span class="project-info-icon">▣</span>
                    <div>
                        <small>Deadline</small>
                        <strong><?= e($project['deadline']) ?></strong>
                    </div>
                </div>

                <a
                    href="/login.php?redirect=<?= rawurlencode('/project-details.php?id=' . $project['id']) ?>"
                    class="button button-primary submit-proposal-button"
                >
                    Submit Proposal →
                </a>

            </div>

        </section>

        <!-- Client Information -->
        <section class="project-posted-info">

            <div>
                <span>♙</span>
                <p>
                    Posted by:
                    <strong><?= e($project['client']) ?></strong>
                </p>
            </div>

            <div>
                <span>▣</span>
                <p>
                    Posted:
                    <strong><?= e($project['posted_date']) ?></strong>
                </p>
            </div>

        </section>

        <!-- Project Content Tabs -->
        <section class="project-details-content">

            <div class="project-detail-tabs" role="tablist">

                <button
                    type="button"
                    class="project-tab active"
                    id="overview-tab"
                    role="tab"
                    aria-selected="true"
                    aria-controls="overview-panel"
                    onclick="showProjectTab('overview')"
                >
                    Project Overview
                </button>

                <button
                    type="button"
                    class="project-tab"
                    id="requirements-tab"
                    role="tab"
                    aria-selected="false"
                    aria-controls="requirements-panel"
                    onclick="showProjectTab('requirements')"
                >
                    Requirements
                </button>

                <button
                    type="button"
                    class="project-tab"
                    id="skills-tab"
                    role="tab"
                    aria-selected="false"
                    aria-controls="skills-panel"
                    onclick="showProjectTab('skills')"
                >
                    Required Skills
                </button>

            </div>

            <!-- Overview -->
            <div
                class="project-tab-panel active"
                id="overview-panel"
                role="tabpanel"
                aria-labelledby="overview-tab"
            >
                <h2>Project Overview</h2>

                <p><?= nl2br(e($project['description'])) ?></p>
            </div>

            <!-- Requirements -->
            <div
                class="project-tab-panel"
                id="requirements-panel"
                role="tabpanel"
                aria-labelledby="requirements-tab"
                hidden
            >
                <h2>Project Requirements</h2>

                <?php if (!empty($project['requirements'])): ?>
                    <p><?= nl2br(e($project['requirements'])) ?></p>
                <?php else: ?>
                    <p>No additional requirements have been provided.</p>
                <?php endif; ?>

            </div>

            <!-- Required Skills -->
            <div
                class="project-tab-panel"
                id="skills-panel"
                role="tabpanel"
                aria-labelledby="skills-tab"
                hidden
            >
                <h2>Required Skills</h2>

                <div class="project-required-skills">

                    <?php if (!empty($project['skills'])): ?>

                        <?php foreach ($project['skills'] as $skill): ?>
                            <span><?= e($skill) ?></span>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <p>No specific skills have been added.</p>

                    <?php endif; ?>

                </div>
            </div>

        </section>

    <?php endif; ?>

</main>

<script>
function showProjectTab(tabName) {

    const tabs = document.querySelectorAll('.project-tab');
    const panels = document.querySelectorAll('.project-tab-panel');

    tabs.forEach(tab => {
        tab.classList.remove('active');
        tab.setAttribute('aria-selected', 'false');
    });

    panels.forEach(panel => {
        panel.classList.remove('active');
        panel.hidden = true;
    });

    const selectedTab = document.getElementById(tabName + '-tab');
    const selectedPanel = document.getElementById(tabName + '-panel');

    if (!selectedTab || !selectedPanel) return;

    selectedTab.classList.add('active');
    selectedTab.setAttribute('aria-selected', 'true');

    selectedPanel.classList.add('active');
    selectedPanel.hidden = false;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

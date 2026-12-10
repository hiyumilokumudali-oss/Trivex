
<?php
$pageTitle = 'Browse Projects';

require_once __DIR__ . '/../config/database.php';

$projects = [];
$categories = [];
$projectSkills = [];
$keyword = trim($_GET['keyword'] ?? '');
$selectedCategory = trim($_GET['category'] ?? '');
$selectedSkills = trim($_GET['skills'] ?? '');
$databaseError = false;

try {
    $pdo = getDatabaseConnection();

    // 1. Load active AI categories
    $categoryQuery = "
        SELECT CategoryID, CategoryName
        FROM AICategories
        WHERE IsActive = 1
        ORDER BY CategoryName
    ";

    $categoryStatement = $pdo->query($categoryQuery);
    $categories = $categoryStatement->fetchAll(PDO::FETCH_ASSOC);

    // 2. Build project search conditions
    // Only Open projects will be displayed
    $conditions = ["p.Status = 'Open'"];
    $parameters = [];

    if ($keyword !== '') {
        $conditions[] = "(
            p.Title LIKE :keyword
            OR p.Description LIKE :keyword
            OR c.CategoryName LIKE :keyword
            OR EXISTS (
                SELECT 1
                FROM ProjectSkills ps
                INNER JOIN Skills s ON ps.SkillID = s.SkillID
                WHERE ps.ProjectID = p.ProjectID
                AND s.SkillName LIKE :keyword
            )
        )";

        $parameters[':keyword'] = '%' . $keyword . '%';
    }

    if ($selectedCategory !== '') {
        $conditions[] = "c.CategoryName = :category";
        $parameters[':category'] = $selectedCategory;
    }

    if ($selectedSkills !== '') {
        $conditions[] = "EXISTS (
            SELECT 1
            FROM ProjectSkills ps
            INNER JOIN Skills s ON ps.SkillID = s.SkillID
            WHERE ps.ProjectID = p.ProjectID
            AND s.SkillName LIKE :skills
            AND s.IsActive = 1
        )";

        $parameters[':skills'] = '%' . $selectedSkills . '%';
    }

    // 3. Load Open projects from the database
    $projectQuery = "
        SELECT
            p.ProjectID,
            p.Title,
            p.Description,
            p.MinBudget,
            p.MaxBudget,
            p.Deadline,
            p.Status,
            c.CategoryName
        FROM Projects p
        LEFT JOIN AICategories c
            ON p.CategoryID = c.CategoryID
        WHERE " . implode(" AND ", $conditions) . "
        ORDER BY p.CreatedAt DESC
    ";

    $projectStatement = $pdo->prepare($projectQuery);

    foreach ($parameters as $parameter => $value) {
        $projectStatement->bindValue($parameter, $value, PDO::PARAM_STR);
    }

    $projectStatement->execute();
    $projects = $projectStatement->fetchAll(PDO::FETCH_ASSOC);

    // 4. Load skills belonging to the displayed projects
    if (!empty($projects)) {
        $projectIds = array_column($projects, 'ProjectID');

        $skillStatement = $pdo->prepare("
            SELECT
                ps.ProjectID,
                s.SkillName
            FROM ProjectSkills ps
            INNER JOIN Skills s
                ON ps.SkillID = s.SkillID
            WHERE ps.ProjectID IN (" .
                implode(',', array_fill(0, count($projectIds), '?')) .
            ")
            AND s.IsActive = 1
            ORDER BY s.SkillName
        ");

        foreach ($projectIds as $index => $projectId) {
            $skillStatement->bindValue(
                $index + 1,
                $projectId,
                PDO::PARAM_INT
            );
        }

        $skillStatement->execute();

        foreach ($skillStatement->fetchAll(PDO::FETCH_ASSOC) as $skill) {
            $projectSkills[$skill['ProjectID']][] = $skill['SkillName'];
        }
    }

} catch (PDOException $exception) {
    error_log('Browse Projects Database Error: ' . $exception->getMessage());
    $databaseError = true;
}

// 5. Prepare project display values
foreach ($projects as &$project) {
    $project['skills'] = $projectSkills[$project['ProjectID']] ?? [];

    $minBudget = (float) $project['MinBudget'];
    $maxBudget = (float) $project['MaxBudget'];

    if ($minBudget == $maxBudget) {
        $project['budget'] = 'LKR ' . number_format($minBudget, 0);
    } else {
        $project['budget'] =
            'LKR ' . number_format($minBudget, 0) .
            ' - ' . number_format($maxBudget, 0);
    }

    $project['deadline'] = $project['Deadline']
        ? date('d M Y', strtotime($project['Deadline']))
        : 'Not specified';

    $project['icon'] = 'AI';
}
unset($project);

$filteredProjects = $projects;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="page-container browse-page">

    <!-- Page Heading -->
    <section class="browse-heading">
        <p class="eyebrow">DISCOVER OPPORTUNITIES</p>
        <h1>Browse Projects</h1>
        <p>
            Explore open AI projects posted by clients and find the right
            opportunity for your skills.
        </p>
    </section>

    <!-- Search Section -->
    <section class="browse-search">

        <form method="GET"
              action="/browse-projects.php"
              class="browse-search-form">

            <div class="browse-search-input">
                <span>⌕</span>

                <input
                    type="search"
                    name="keyword"
                    placeholder="Search projects by keywords..."
                    value="<?= e($keyword) ?>"
                >
            </div>

            <select name="category" aria-label="AI Category">
                <option value="">All AI Categories</option>

                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= e($category['CategoryName']) ?>"
                        <?= $selectedCategory === $category['CategoryName'] ? 'selected' : '' ?>
                    >
                        <?= e($category['CategoryName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input
                type="text"
                name="skills"
                placeholder="Required skills..."
                value="<?= e($selectedSkills) ?>"
            >

            <button type="submit" class="button button-primary">
                Search
            </button>

        </form>

    </section>

    <!-- Main Content -->
    <section class="browse-content">

        <!-- Filter Sidebar -->
        <aside class="browse-filters">

            <h3>☷ Filter Projects</h3>

            <form method="GET"
                  action="/browse-projects.php"
                  id="categoryFilter">

                <input
                    type="hidden"
                    name="keyword"
                    value="<?= e($keyword) ?>"
                >

                <input
                    type="hidden"
                    name="skills"
                    value="<?= e($selectedSkills) ?>"
                >

                <h4>AI Category</h4>

                <label class="filter-option">
                    <input
                        type="radio"
                        name="category"
                        value=""
                        <?= $selectedCategory === '' ? 'checked' : '' ?>
                        onchange="this.form.submit()"
                    >
                    All Categories
                </label>

                <?php foreach ($categories as $category): ?>

                    <label class="filter-option">
                        <input
                            type="radio"
                            name="category"
                            value="<?= e($category['CategoryName']) ?>"
                            <?= $selectedCategory === $category['CategoryName'] ? 'checked' : '' ?>
                            onchange="this.form.submit()"
                        >

                        <?= e($category['CategoryName']) ?>
                    </label>

                <?php endforeach; ?>

            </form>

            <a href="/browse-projects.php" class="clear-filters">
                Clear all filters
            </a>

        </aside>

        <!-- Project Results -->
        <section class="browse-results">

            <!-- Results Heading -->
            <div class="browse-results-heading">

                <div>
                    <h2>Available Projects</h2>
                    <p>Explore projects that match your expertise.</p>
                </div>

                <div class="browse-heading-actions">

                    <span class="project-count">
                        <?= count($filteredProjects) ?> Projects
                    </span>

                    <a
                        href="/login.php?redirect=%2Fpost-project.php"
                        class="add-project-button"
                    >
                        + Add Project
                    </a>

                </div>

            </div>

            <?php if ($databaseError): ?>

                <div class="browse-empty-state">
                    <div class="empty-project-icon">!</div>
                    <h3>Unable to Load Projects</h3>
                    <p>
                        We couldn't retrieve projects right now.
                        Please try again later.
                    </p>
                </div>

            <?php elseif (empty($filteredProjects)): ?>

                <!-- Empty State -->
                <div class="browse-empty-state">

                    <div class="empty-project-icon">✦</div>

                    <h3>No Projects Found</h3>

                    <p>
                        Try changing your search keywords or filters.
                    </p>

                    <a
                        href="/browse-projects.php"
                        class="button button-primary"
                    >
                        Clear Filters
                    </a>

                </div>

            <?php else: ?>

                <!-- Scrollable Project Cards -->
                <div class="project-card-list">

                    <?php foreach ($filteredProjects as $project): ?>

                        <article class="browse-project-card">

                            <!-- Project Icon -->
                            <div class="project-card-icon">
                                <?= e($project['icon']) ?>
                            </div>

                            <!-- Project Information -->
                            <div class="project-card-info">

                                <h3>
                                    <?= e($project['Title']) ?>
                                </h3>

                                <p class="project-card-description">
                                    <?= e($project['Description']) ?>
                                </p>

                                <div class="project-tags">

                                    <span class="project-category">
                                        <?= e($project['CategoryName'] ?? 'Uncategorized') ?>
                                    </span>

                                    <?php foreach ($project['skills'] as $skill): ?>

                                        <span class="project-skill">
                                            <?= e($skill) ?>
                                        </span>

                                    <?php endforeach; ?>

                                </div>

                            </div>

                            <!-- Project Details -->
                            <div class="project-card-details">

                                <div class="project-detail">

                                    <span>◈</span>

                                    <div>
                                        <small>Budget</small>

                                        <strong>
                                            <?= e($project['budget']) ?>
                                        </strong>
                                    </div>

                                </div>

                                <div class="project-detail">

                                    <span>▣</span>

                                    <div>
                                        <small>Deadline</small>

                                        <strong>
                                            <?= e($project['deadline']) ?>
                                        </strong>
                                    </div>

                                </div>

                                <a
                                    href="/project-details.php?id=<?= (int) $project['ProjectID'] ?>"
                                    class="button button-primary project-view-button"
                                >
                                    View Details →
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

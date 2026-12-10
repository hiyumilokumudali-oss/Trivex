<?php
$pageTitle = 'Manager Dashboard';
require_once __DIR__ . '/_layout.php';

$dbError = null;
$pdo = managerConnect($dbError);

$kpis = [
    'total_users'        => 0,
    'total_projects'     => 0,
    'open_projects'      => 0,
    'active_projects'    => 0,
    'completed_projects' => 0,
    'total_proposals'    => 0,
    'demo_revenue'       => 0.00,
];
$statusRows = [];

if ($pdo instanceof PDO) {
    try {
        // Primary query using Manager SQL Views
        $kpiStmt = $pdo->query("SELECT * FROM dbo.vw_ManagerDashboardKpis");
        $row = $kpiStmt->fetch();
        if ($row) {
            $kpis = $row;
        }

        $statusStmt = $pdo->query("
            SELECT Status, ProjectCount, DemoBudget
            FROM dbo.vw_ManagerProjectsByStatus
            ORDER BY ProjectCount DESC
        ");
        $statusRows = $statusStmt->fetchAll();
    } catch (Throwable $viewErr) {
        // Fallback to direct table queries if views are not yet created on TrivexDB
        try {
            $kpiStmt = $pdo->query("
                SELECT
                    (SELECT COUNT(*) FROM Users) AS total_users,
                    (SELECT COUNT(*) FROM Projects) AS total_projects,
                    (SELECT COUNT(*) FROM Projects WHERE Status = 'Open') AS open_projects,
                    (SELECT COUNT(*) FROM Projects WHERE Status IN ('In Progress', 'Submitted', 'Revision Requested', 'Approved')) AS active_projects,
                    (SELECT COUNT(*) FROM Projects WHERE Status = 'Completed') AS completed_projects,
                    (SELECT COUNT(*) FROM Proposals) AS total_proposals,
                    (SELECT COALESCE(SUM(Amount), 0) FROM Payments WHERE PaymentStatus = 'Completed') AS demo_revenue
            ");
            $row = $kpiStmt->fetch();
            if ($row) {
                $kpis = $row;
            }

            $statusStmt = $pdo->query("
                SELECT Status, COUNT(*) AS ProjectCount, COALESCE(SUM(Budget), 0) AS DemoBudget
                FROM Projects
                GROUP BY Status
                ORDER BY ProjectCount DESC
            ");
            $statusRows = $statusStmt->fetchAll();
        } catch (Throwable $e) {
            $dbError = 'Analytics query failed. Verify TrivexDB schema tables exist.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
  <main class="dashboard-main">
    <div class="page-header">
      <div>
        <h1>Manager Dashboard</h1>
        <p>Read-only platform monitoring and performance overview.</p>
      </div>
      <div>
        <span class="badge-readonly">Read-Only Role</span>
        <a class="button button-primary" href="../index.php">Home</a>
      </div>
    </div>

    <?php if ($dbError !== null): ?>
      <div class="alert alert-danger" role="alert"><?= e($dbError) ?></div>
    <?php endif; ?>

    <section class="kpi-grid" aria-label="Key metrics">
      <article class="kpi-card">
        <h3>Total Users</h3>
        <p class="kpi-value"><?= (int)$kpis['total_users'] ?></p>
      </article>
      <article class="kpi-card">
        <h3>Total Projects</h3>
        <p class="kpi-value"><?= (int)$kpis['total_projects'] ?></p>
      </article>
      <article class="kpi-card">
        <h3>Open Projects</h3>
        <p class="kpi-value"><?= (int)$kpis['open_projects'] ?></p>
      </article>
      <article class="kpi-card">
        <h3>Active Projects</h3>
        <p class="kpi-value"><?= (int)$kpis['active_projects'] ?></p>
      </article>
      <article class="kpi-card">
        <h3>Completed Projects</h3>
        <p class="kpi-value"><?= (int)$kpis['completed_projects'] ?></p>
      </article>
      <article class="kpi-card">
        <h3>Total Proposals</h3>
        <p class="kpi-value"><?= (int)$kpis['total_proposals'] ?></p>
      </article>
      <article class="kpi-card">
        <h3>Simulated Revenue</h3>
        <p class="kpi-value">$<?= number_format((float)$kpis['demo_revenue'], 2) ?></p>
        <span class="kpi-note">Demo / Simulated Data</span>
      </article>
    </section>

    <section class="data-panel" aria-label="Project status breakdown">
      <h2>Projects by Status (Demo / Simulated Budget Totals)</h2>
      <table class="analytics-table">
        <thead>
          <tr>
            <th>Status</th>
            <th>Projects</th>
            <th>Demo / Simulated Budget</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($statusRows)): ?>
            <tr><td colspan="3">No project status data available.</td></tr>
          <?php else: ?>
            <?php foreach ($statusRows as $s): ?>
              <tr>
                <td><?= e((string)$s['Status']) ?></td>
                <td><?= (int)$s['ProjectCount'] ?></td>
                <td>$<?= number_format((float)$s['DemoBudget'], 2) ?> (Demo/Simulated)</td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </section>
  </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
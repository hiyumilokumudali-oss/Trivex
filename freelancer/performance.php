<?php
require __DIR__ . '/includes/bootstrap.php';
require_profile($profileId);

$services     = my_services($pdo, $profileId, $schemaWarnings);
$skills       = my_skills($pdo, $profileId, $schemaWarnings);
$completeness = profile_completeness($profile, count($skills), count($services));

$prices = array_map('floatval', array_column($services, 'Price'));
$days   = array_map('intval', array_column($services, 'DeliveryDays'));

$stats = [
    'count'    => count($services),
    'avgPrice' => $prices ? array_sum($prices) / count($prices) : 0,
    'minPrice' => $prices ? min($prices) : 0,
    'maxPrice' => $prices ? max($prices) : 0,
    'avgDays'  => $days ? array_sum($days) / count($days) : 0,
    'fastest'  => $days ? min($days) : 0,
];

/* How this freelancer's average price compares with all freelancers */
$market = $pdo->query(
    'SELECT AVG(CAST(Price AS float)) AS avgPrice, AVG(CAST(DeliveryDays AS float)) AS avgDays, COUNT(*) AS total
       FROM FreelancerServices'
)->fetch();

$pageTitle  = 'Performance';
$activePage = 'performance';
require __DIR__ . '/includes/header.php';
?>

<div class="stats">
  <div class="stat-card">
    <span class="stat-label">Services offered</span>
    <span class="stat-value"><?= $stats['count'] ?></span>
  </div>
  <div class="stat-card">
    <span class="stat-label">Average price</span>
    <span class="stat-value stat-small"><?= money($stats['avgPrice']) ?></span>
    <?php if ($market && $market['avgPrice']): ?>
      <span class="stat-note">Platform average: <?= money($market['avgPrice']) ?></span>
    <?php endif; ?>
  </div>
  <div class="stat-card">
    <span class="stat-label">Average delivery</span>
    <span class="stat-value"><?= number_format($stats['avgDays'], 1) ?> <small>days</small></span>
    <?php if ($market && $market['avgDays']): ?>
      <span class="stat-note">Platform average: <?= number_format((float)$market['avgDays'], 1) ?> days</span>
    <?php endif; ?>
  </div>
  <div class="stat-card">
    <span class="stat-label">Profile strength</span>
    <span class="stat-value"><?= $completeness['percent'] ?>%</span>
    <div class="progress"><span style="width: <?= $completeness['percent'] ?>%"></span></div>
  </div>
</div>

<div class="grid-2">
  <section class="card">
    <h3>Price by service</h3>
    <?php if (!$services): ?>
      <p class="empty">Add services to see this chart.</p>
    <?php else: ?>
      <div class="bars">
        <?php foreach ($services as $s): ?>
          <?php $pct = $stats['maxPrice'] > 0 ? (float)$s['Price'] / $stats['maxPrice'] * 100 : 0; ?>
          <div class="bar-row">
            <span class="bar-label" title="<?= h($s['DisplayName']) ?>"><?= h($s['DisplayName']) ?></span>
            <div class="bar-track"><span class="bar-fill" style="width: <?= max(2, round($pct)) ?>%"></span></div>
            <span class="bar-value"><?= money($s['Price']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="muted mt">Price range: <?= money($stats['minPrice']) ?> to <?= money($stats['maxPrice']) ?>.
        Fastest delivery: <?= $stats['fastest'] ?> day<?= $stats['fastest'] === 1 ? '' : 's' ?>.</p>
    <?php endif; ?>
  </section>

  <section class="card">
    <h3>Ways to improve</h3>
    <ul class="checklist">
      <?php foreach ($completeness['items'] as $label => $done): ?>
        <li class="<?= $done ? 'done' : '' ?>"><?= h($label) ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($stats['count'] > 0 && $stats['count'] < 3): ?>
      <p class="tip">Freelancers with 3 or more services give clients more choice. Try adding another one.</p>
    <?php endif; ?>
    <?php if (count($skills) > 0 && count($skills) < 5): ?>
      <p class="tip">Add more skills so clients can find you in more searches.</p>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

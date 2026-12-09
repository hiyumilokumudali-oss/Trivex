<?php
require __DIR__ . '/includes/bootstrap.php';
require_profile($profileId);

$services     = my_services($pdo, $profileId, $schemaWarnings);
$skills       = my_skills($pdo, $profileId, $schemaWarnings);
$completeness = profile_completeness($profile, count($skills), count($services));

$prices   = array_map('floatval', array_column($services, 'Price'));
$avgPrice = $prices ? array_sum($prices) / count($prices) : 0;


$user['name'] = 'Freelancer';

$services = [
    ['FreelancerServiceID' => 1, 'DisplayName' => 'Machine Learning Model Development', 'Description' => 'Machine learning model development using Python.', 'Price' => 25000.00, 'DeliveryDays' => 10],
    ['FreelancerServiceID' => 2, 'DisplayName' => 'Data Analysis', 'Description' => 'Data analysis and reporting.', 'Price' => 12000.00, 'DeliveryDays' => 5],
    ['FreelancerServiceID' => 3, 'DisplayName' => 'Deep Learning Model Implementation', 'Description' => 'Deep learning model implementation.', 'Price' => 40000.00, 'DeliveryDays' => 14],
    ['FreelancerServiceID' => 4, 'DisplayName' => 'AI Chatbot Development', 'Description' => 'AI chatbot development.', 'Price' => 30000.00, 'DeliveryDays' => 10],
    ['FreelancerServiceID' => 5, 'DisplayName' => 'NLP Application Development', 'Description' => 'NLP application development.', 'Price' => 20000.00, 'DeliveryDays' => 7],
    ['FreelancerServiceID' => 6, 'DisplayName' => 'Generative AI Prototype Development', 'Description' => 'Generative AI prototype development.', 'Price' => 35000.00, 'DeliveryDays' => 12],
    ['FreelancerServiceID' => 7, 'DisplayName' => 'Computer Vision Solution Development', 'Description' => 'Computer vision solution development.', 'Price' => 28000.00, 'DeliveryDays' => 10],
    ['FreelancerServiceID' => 8, 'DisplayName' => 'Image Processing Solution', 'Description' => 'Image processing solution.', 'Price' => 15000.00, 'DeliveryDays' => 6],
    ['FreelancerServiceID' => 9, 'DisplayName' => 'Interactive Power BI Dashboards', 'Description' => 'Interactive Power BI dashboards.', 'Price' => 18000.00, 'DeliveryDays' => 7],
    ['FreelancerServiceID' => 10, 'DisplayName' => 'Predictive Analytics Model Development', 'Description' => 'Predictive analytics model development.', 'Price' => 32000.00, 'DeliveryDays' => 12],
];

$skills = [
    ['SkillID' => 1, 'SkillName' => 'Python'],
    ['SkillID' => 4, 'SkillName' => 'Scikit-learn'],
    ['SkillID' => 6, 'SkillName' => 'TensorFlow'],
];

$prices   = array_map('floatval', array_column($services, 'Price'));
$avgPrice = $prices ? array_sum($prices) / count($prices) : 0;

$completeness = [
    'percent' => 83,
    'items' => [
        'Profile picture' => false,
        'Bio' => true,
        'Experience level' => true,
        'Portfolio link' => true,
        'At least one skill' => true,
        'At least one service' => true,
    ],
];

$pageTitle  = 'Freelancer Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<section class="card welcome">
  <div>
    <h3>Welcome back, <?= h($user['name']) ?></h3>
    <p class="muted">Here is a quick look at your profile, skills and services.</p>
  </div>
  <div style="display:flex; gap:10px;">
    <a class="btn btn-primary" href="services.php">+ Add a service</a>
  </div>
</section>

<div class="stats">
  <div class="stat-card">
    <span class="stat-label">Services offered</span>
    <span class="stat-value"><?= count($services) ?></span>
  </div>
  <div class="stat-card">
    <span class="stat-label">Skills</span>
    <span class="stat-value"><?= count($skills) ?></span>
  </div>
  <div class="stat-card">
    <span class="stat-label">Average service price</span>
    <span class="stat-value stat-small"><?= money($avgPrice) ?></span>
  </div>
  <div class="stat-card">
    <span class="stat-label">Profile complete</span>
    <span class="stat-value"><?= $completeness['percent'] ?>%</span>
    <div class="progress"><span style="width: <?= $completeness['percent'] ?>%"></span></div>
  </div>
</div>

<div class="grid-2">
  <section class="card">
    <div class="card-head">
      <h3>Recent services</h3>
      <a href="services.php">Manage</a>
    </div>
    <?php if (!$services): ?>
      <p class="empty">You haven't added any services yet.</p>
    <?php else: ?>
      <table class="table">
        <thead><tr><th>Service</th><th>Price</th><th>Delivery</th></tr></thead>
        <tbody>
        <?php foreach (array_slice($services, 0, 5) as $s): ?>
          <tr>
            <td><?= h($s['DisplayName']) ?></td>
            <td><?= money($s['Price']) ?></td>
            <td><?= (int)$s['DeliveryDays'] ?> day<?= (int)$s['DeliveryDays'] === 1 ? '' : 's' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card-head">
      <h3>Profile checklist</h3>
      <a href="edit-profile.php">Edit profile</a>
    </div>
    <ul class="checklist">
      <?php foreach ($completeness['items'] as $label => $done): ?>
        <li class="<?= $done ? 'done' : '' ?>"><?= h($label) ?></li>
      <?php endforeach; ?>
    </ul>

    <div class="card-head mt">
      <h3>Your skills</h3>
      <a href="skills.php">Manage</a>
    </div>
    <?php if (!$skills): ?>
      <p class="empty">No skills added yet.</p>
    <?php else: ?>
      <div class="chips">
        <?php foreach ($skills as $sk): ?><span class="chip"><?= h($sk['SkillName']) ?></span><?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
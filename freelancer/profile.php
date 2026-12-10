
<?php
require __DIR__ . '/includes/bootstrap.php';
require_profile($profileId);

$skills   = my_skills($pdo, $profileId, $schemaWarnings);
$services = my_services($pdo, $profileId, $schemaWarnings);

$user['name'] = 'Nimal';
$user['email'] = 'nimal@example.com';

$profile['ExperienceLevel'] = 'Intermediate';
$profile['PortfolioURL'] = 'https://example.com/nimal';
$profile['Bio'] = 'Machine learning developer with Python experience.';

$skills = [
    ['SkillName' => 'Python'],
    ['SkillName' => 'Machine Learning'],
    ['SkillName' => 'Deep Learning'],
];

$services = [
    [
        'DisplayName' => 'ML Model Development',
        'Description' => 'Custom machine learning model with Python.',
        'Price' => 300,
        'DeliveryDays' => 7,
    ],
];

$pageTitle  = 'My Profile';
$activePage = 'profile';
require __DIR__ . '/includes/header.php';
?>

<section class="card profile-hero">
  <?= avatar_html($profile, $user['name'], 'avatar avatar-lg') ?>
  <div class="profile-info">
    <h3><?= h($user['name']) ?></h3>
    <?php if ($user['email'] !== ''): ?><p class="muted"><?= h($user['email']) ?></p><?php endif; ?>
    <div class="profile-meta">
      <span class="badge"><?= h($profile['ExperienceLevel']) ?></span>
      <?php if (!empty($profile['PortfolioURL'])): ?>
        <a href="<?= h($profile['PortfolioURL']) ?>" target="_blank" rel="noopener">View portfolio &rarr;</a>
      <?php endif; ?>
    </div>
  </div>
  <a class="btn" href="edit-profile.php">Edit profile</a>
</section>

<section class="card">
  <h3>About me</h3>
  <?php if (trim((string)$profile['Bio']) === ''): ?>
    <p class="empty">No bio yet. <a href="edit-profile.php">Add one</a> so clients know what you do.</p>
  <?php else: ?>
    <p class="bio"><?= nl2br(h($profile['Bio'])) ?></p>
  <?php endif; ?>
</section>

<section class="card">
  <div class="card-head">
    <h3>Skills</h3>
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

<section class="card">
  <div class="card-head">
    <h3>Services</h3>
    <a href="services.php">Manage</a>
  </div>
  <?php if (!$services): ?>
    <p class="empty">No services added yet.</p>
  <?php else: ?>
    <div class="service-grid">
      <?php foreach ($services as $s): ?>
        <article class="service-card">
          <h4><?= h($s['DisplayName']) ?></h4>
          <p><?= nl2br(h($s['Description'])) ?></p>
          <div class="service-foot">
            <strong><?= money($s['Price']) ?></strong>
            <span><?= (int)$s['DeliveryDays'] ?>-day delivery</span>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

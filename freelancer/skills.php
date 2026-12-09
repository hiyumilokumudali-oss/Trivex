<?php
require __DIR__ . '/includes/bootstrap.php';
require_profile($profileId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action  = $_POST['action'] ?? '';
    $skillId = (int)($_POST['skill_id'] ?? 0);

    try {
        if ($action === 'add' && $skillId > 0) {
            // FreelancerSkills has a composite primary key, so check first
            $check = $pdo->prepare('SELECT 1 FROM FreelancerSkills WHERE FreelancerProfileID = ? AND SkillID = ?');
            $check->execute([$profileId, $skillId]);
            if ($check->fetchColumn()) {
                flash('You already have that skill.', 'info');
            } else {
                $pdo->prepare('INSERT INTO FreelancerSkills (FreelancerProfileID, SkillID) VALUES (?, ?)')
                    ->execute([$profileId, $skillId]);
                flash('Skill added.');
            }
        } elseif ($action === 'remove' && $skillId > 0) {
            $pdo->prepare('DELETE FROM FreelancerSkills WHERE FreelancerProfileID = ? AND SkillID = ?')
                ->execute([$profileId, $skillId]);
            flash('Skill removed.');
        }
    } catch (PDOException $e) {
        flash('The database refused the change: ' . $e->getMessage(), 'error');
    }
    redirect('skills.php');
}

$mySkills  = my_skills($pdo, $profileId, $schemaWarnings);
$allSkills = all_skills($pdo, $schemaWarnings);

// --- SAMPLE DATA : ProfileID = 1 ge skills ---
$mySkills = [
    ['SkillID' => 1, 'SkillName' => 'Python'],
    ['SkillID' => 2, 'SkillName' => 'Machine Learning'],
];

$allSkills = [
    ['SkillID' => 1, 'SkillName' => 'Python'],
    ['SkillID' => 2, 'SkillName' => 'Machine Learning'],
    ['SkillID' => 3, 'SkillName' => 'Deep Learning'],
    ['SkillID' => 4, 'SkillName' => 'Data Analysis'],
    ['SkillID' => 5, 'SkillName' => 'NLP'],
    ['SkillID' => 6, 'SkillName' => 'Computer Vision'],
];

$mine      = array_map('intval', array_column($mySkills, 'SkillID'));
$available = array_values(array_filter($allSkills, fn($s) => !in_array((int)$s['SkillID'], $mine, true)));

$pageTitle  = 'Skills Management';
$activePage = 'skills';
require __DIR__ . '/includes/header.php';
?>

<div class="grid-2">
  <section class="card">
    <h3>Add a skill</h3>
    <?php if (!$allSkills): ?>
      <p class="empty">The skills list is empty or could not be loaded.</p>
    <?php elseif (!$available): ?>
      <p class="empty">You have added every skill in the list.</p>
    <?php else: ?>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <label for="skill-search">Search</label>
        <input type="search" id="skill-search" placeholder="Type to filter..." data-filter-select="skill_id">
        <label for="skill_id">Skill</label>
        <select id="skill_id" name="skill_id" size="8" required>
          <?php foreach ($available as $s): ?>
            <option value="<?= (int)$s['SkillID'] ?>"><?= h($s['SkillName']) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Add skill</button>
        </div>
      </form>
    <?php endif; ?>
  </section>

  <section class="card">
    <h3>My skills (<?= count($mySkills) ?>)</h3>
    <?php if (!$mySkills): ?>
      <p class="empty">No skills yet. Pick one from the list to get started.</p>
    <?php else: ?>
      <ul class="skill-list">
        <?php foreach ($mySkills as $s): ?>
          <li>
            <span><?= h($s['SkillName']) ?></span>
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="remove">
              <input type="hidden" name="skill_id" value="<?= (int)$s['SkillID'] ?>">
              <button type="submit" class="btn btn-small btn-danger"
                      data-confirm="Remove <?= h($s['SkillName']) ?> from your skills?">Remove</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
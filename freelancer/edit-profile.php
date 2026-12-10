<?php
require __DIR__ . '/includes/bootstrap.php';

/* Experience levels: suggested ones + any already stored in the table */
$levels = EXPERIENCE_LEVELS;
try {
    $stored = $pdo->query(
        'SELECT DISTINCT ExperienceLevel FROM FreelancerProfiles WHERE ExperienceLevel IS NOT NULL'
    )->fetchAll(PDO::FETCH_COLUMN);
    foreach ($stored as $level) {
        if ($level !== '' && !in_array($level, $levels, true)) {
            $levels[] = $level;
        }
    }
} catch (PDOException $e) {
    // keep the default list
}

$errors = [];
$form = [
    'Bio'             => $profile['Bio'] ?? '',
    'ExperienceLevel' => $profile['ExperienceLevel'] ?? '',
    'PortfolioURL'    => $profile['PortfolioURL'] ?? '',
    'ProfilePicture'  => $profile['ProfilePicture'] ?? null,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $form['Bio']             = trim($_POST['bio'] ?? '');
    $form['ExperienceLevel'] = trim($_POST['experience_level'] ?? '');
    $form['PortfolioURL']    = trim($_POST['portfolio_url'] ?? '');
    $pictureLink             = trim($_POST['picture_url'] ?? '');
    $removePicture           = !empty($_POST['remove_picture']);

    // Bio: nvarchar(1000), null allowed
    if (mb_strlen($form['Bio']) > 1000) {
        $errors[] = 'Bio can be at most 1000 characters.';
    }

    // ExperienceLevel: varchar(20), NOT NULL
    if ($form['ExperienceLevel'] === '') {
        $errors[] = 'Choose your experience level.';
    } elseif (strlen($form['ExperienceLevel']) > 20) {
        $errors[] = 'Experience level can be at most 20 characters.';
    }

    // PortfolioURL: nvarchar(500), null allowed
    if ($form['PortfolioURL'] !== '') {
        if (!filter_var($form['PortfolioURL'], FILTER_VALIDATE_URL)) {
            $errors[] = 'Portfolio link must be a full web address, for example https://example.com';
        } elseif (mb_strlen($form['PortfolioURL']) > 500) {
            $errors[] = 'Portfolio link can be at most 500 characters.';
        }
    }

    // ProfilePicture: nvarchar(500), null allowed. Upload > link > remove.
    $upload = $_FILES['picture'] ?? null;
    if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $info = $upload['error'] === UPLOAD_ERR_OK ? @getimagesize($upload['tmp_name']) : false;

        if ($upload['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The picture could not be uploaded. Try a smaller image.';
        } elseif ($upload['size'] > MAX_UPLOAD_BYTES) {
            $errors[] = 'The picture must be smaller than 2 MB.';
        } elseif (!$info || !isset($allowed[$info['mime']])) {
            $errors[] = 'The picture must be a JPG, PNG, WEBP or GIF image.';
        } else {
            if (!is_dir(UPLOAD_DIR_FS)) {
                mkdir(UPLOAD_DIR_FS, 0775, true);
            }
            $fileName = 'user' . $currentUserId . '_' . time() . '.' . $allowed[$info['mime']];
            if (move_uploaded_file($upload['tmp_name'], UPLOAD_DIR_FS . $fileName)) {
                $form['ProfilePicture'] = UPLOAD_DIR_WEB . $fileName;
            } else {
                $errors[] = 'The picture could not be saved on the server.';
            }
        }
    } elseif ($pictureLink !== '') {
        if (!filter_var($pictureLink, FILTER_VALIDATE_URL) || mb_strlen($pictureLink) > 500) {
            $errors[] = 'The picture link must be a full web address (max 500 characters).';
        } else {
            $form['ProfilePicture'] = $pictureLink;
        }
    } elseif ($removePicture) {
        $form['ProfilePicture'] = null;
    }

    if (!$errors) {
        $values = [
            $form['ProfilePicture'],
            $form['Bio'] !== '' ? $form['Bio'] : null,
            $form['ExperienceLevel'],
            $form['PortfolioURL'] !== '' ? $form['PortfolioURL'] : null,
        ];
        try {
            if ($profileId !== null) {
                $st = $pdo->prepare(
                    'UPDATE FreelancerProfiles
                        SET ProfilePicture = ?, Bio = ?, ExperienceLevel = ?, PortfolioURL = ?
                      WHERE FreelancerProfileID = ?'
                );
                $st->execute(array_merge($values, [$profileId]));
                flash('Your profile has been updated.');
            } else {
                $st = $pdo->prepare(
                    'INSERT INTO FreelancerProfiles (ProfilePicture, Bio, ExperienceLevel, PortfolioURL, UserID)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $st->execute(array_merge($values, [$currentUserId]));
                flash('Your freelancer profile has been created.');
            }
            redirect('profile.php');
        } catch (PDOException $e) {
            $errors[] = 'The database refused the change: ' . $e->getMessage();
        }
    }
}

$pageTitle  = $profileId ? 'Edit Profile' : 'Create Your Profile';
$activePage = 'edit-profile';
require __DIR__ . '/includes/header.php';
?>

<?php if ($errors): ?>
  <div class="alert alert-error">
    <ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form class="card form" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <div class="picture-row">
    <?php $previewUrl = picture_url($form['ProfilePicture']); ?>
    <img id="picture-preview" class="avatar avatar-lg <?= $previewUrl ? '' : 'hidden' ?>"
         src="<?= h($previewUrl ?? '') ?>" alt="Profile picture">
    <?php if (!$previewUrl): ?>
      <div id="picture-placeholder" class="avatar avatar-lg avatar-initials"><?= h(initials($user['name'])) ?></div>
    <?php endif; ?>

    <div class="picture-fields">
      <label for="picture">Profile picture</label>
      <input type="file" id="picture" name="picture" accept="image/jpeg,image/png,image/webp,image/gif"
             data-preview="picture-preview">
      <small class="muted">JPG, PNG, WEBP or GIF, up to 2 MB. Or paste a link to an image:</small>
      <input type="url" name="picture_url" placeholder="https://..." maxlength="500">
      <?php if (!empty($form['ProfilePicture'])): ?>
        <label class="inline"><input type="checkbox" name="remove_picture" value="1"> Remove current picture</label>
      <?php endif; ?>
    </div>
  </div>

  <label for="experience_level">Experience level <span class="req">*</span></label>
  <select id="experience_level" name="experience_level" required>
    <option value="">Choose...</option>
    <?php foreach ($levels as $level): ?>
      <option value="<?= h($level) ?>" <?= $level === $form['ExperienceLevel'] ? 'selected' : '' ?>><?= h($level) ?></option>
    <?php endforeach; ?>
  </select>

  <label for="bio">Bio</label>
  <textarea id="bio" name="bio" rows="6" maxlength="1000"
            placeholder="Tell clients what you do, what you're good at and how you work."><?= h($form['Bio']) ?></textarea>
  <small class="muted counter" data-for="bio"></small>

  <label for="portfolio_url">Portfolio link</label>
  <input type="url" id="portfolio_url" name="portfolio_url" maxlength="500"
         placeholder="https://github.com/yourname" value="<?= h($form['PortfolioURL']) ?>">

  <div class="form-actions">
    <button type="submit" class="btn btn-primary"><?= $profileId ? 'Save changes' : 'Create profile' ?></button>
    <?php if ($profileId): ?><a class="btn" href="profile.php">Cancel</a><?php endif; ?>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>

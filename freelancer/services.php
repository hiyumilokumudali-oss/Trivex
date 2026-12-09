<?php
require __DIR__ . '/includes/bootstrap.php';
require_profile($profileId);

$catalog = service_catalog($pdo, $schemaWarnings);
$errors  = [];
$editing = null;

$blank = ['FreelancerServiceID' => null, 'ServiceID' => null, 'CustomServiceName' => '',
          'Description' => '', 'Price' => '', 'DeliveryDays' => ''];
$form  = $blank;

function find_service(PDO $pdo, int $id, int $profileId): ?array
{
    $st = $pdo->prepare(
        'SELECT FreelancerServiceID, ServiceID, CustomServiceName, Description, Price, DeliveryDays
           FROM FreelancerServices
          WHERE FreelancerServiceID = ? AND FreelancerProfileID = ?'
    );
    $st->execute([$id, $profileId]);
    return $st->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['freelancer_service_id'] ?? 0);

    if ($action === 'delete' && $id > 0) {
        try {
            $pdo->prepare('DELETE FROM FreelancerServices WHERE FreelancerServiceID = ? AND FreelancerProfileID = ?')
                ->execute([$id, $profileId]);
            flash('Service deleted.');
        } catch (PDOException $e) {
            flash('This service could not be deleted: ' . $e->getMessage(), 'error');
        }
        redirect('services.php');
    }

    if ($action === 'save') {
        $form = [
            'FreelancerServiceID' => $id ?: null,
            'ServiceID'           => ($_POST['service_id'] ?? '') !== '' ? (int)$_POST['service_id'] : null,
            'CustomServiceName'   => trim($_POST['custom_name'] ?? ''),
            'Description'         => trim($_POST['description'] ?? ''),
            'Price'               => trim($_POST['price'] ?? ''),
            'DeliveryDays'        => trim($_POST['delivery_days'] ?? ''),
        ];

        if ($form['ServiceID'] === null && $form['CustomServiceName'] === '') {
            $errors[] = $catalog === null
                ? 'Enter a service name.'
                : 'Choose a service from the list or type your own service name.';
        }
        if (mb_strlen($form['CustomServiceName']) > 150) {
            $errors[] = 'Service name can be at most 150 characters.';
        }
        if ($form['Description'] === '') {
            $errors[] = 'Enter a description.';
        } elseif (mb_strlen($form['Description']) > 1000) {
            $errors[] = 'Description can be at most 1000 characters.';
        }
        if (!is_numeric($form['Price']) || (float)$form['Price'] <= 0) {
            $errors[] = 'Price must be a number greater than 0.';
        } elseif ((float)$form['Price'] >= 100000000) {
            $errors[] = 'Price is too large.';
        }
        if (filter_var($form['DeliveryDays'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 365]]) === false) {
            $errors[] = 'Delivery time must be a whole number of days between 1 and 365.';
        }
        if ($id > 0 && !find_service($pdo, $id, $profileId)) {
            $errors[] = 'That service was not found.';
        }

        if (!$errors) {
            $values = [
                $form['ServiceID'],
                $form['CustomServiceName'] !== '' ? $form['CustomServiceName'] : null,
                $form['Description'],
                round((float)$form['Price'], 2),
                (int)$form['DeliveryDays'],
            ];
            try {
                if ($id > 0) {
                    $pdo->prepare(
                        'UPDATE FreelancerServices
                            SET ServiceID = ?, CustomServiceName = ?, Description = ?, Price = ?, DeliveryDays = ?
                          WHERE FreelancerServiceID = ? AND FreelancerProfileID = ?'
                    )->execute(array_merge($values, [$id, $profileId]));
                    flash('Service updated.');
                } else {
                    $pdo->prepare(
                        'INSERT INTO FreelancerServices
                                (ServiceID, CustomServiceName, Description, Price, DeliveryDays, FreelancerProfileID)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    )->execute(array_merge($values, [$profileId]));
                    flash('Service added.');
                }
                redirect('services.php');
            } catch (PDOException $e) {
                $errors[] = 'The database refused the change: ' . $e->getMessage();
            }
        }
        $editing = $id > 0 ? $id : null;
    }
} elseif (isset($_GET['edit'])) {
    $row = find_service($pdo, (int)$_GET['edit'], $profileId);
    if ($row) {
        $form    = $row;
        $editing = (int)$row['FreelancerServiceID'];
    } else {
        flash('That service was not found.', 'error');
        redirect('services.php');
    }
}

$services = my_services($pdo, $profileId, $schemaWarnings);

$services = [
    [
        'FreelancerServiceID' => 1,
        'ServiceID' => 1,
        'CustomServiceName' => '',
        'DisplayName' => 'Machine learning model development using Python.',
        'Description' => 'Machine learning model development using Python.',
        'Price' => 25000.00,
        'DeliveryDays' => 10,
    ],
];

$pageTitle  = 'My Services';
$activePage = 'services';
require __DIR__ . '/includes/header.php';
?>

<div class="grid-services">
  <section class="card" id="service-form">
    <h3><?= $editing ? 'Edit service' : 'Add a new service' ?></h3>

    <?php if ($errors): ?>
      <div class="alert alert-error">
        <ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="freelancer_service_id" value="<?= (int)($editing ?? 0) ?>">

      <?php if ($catalog): ?>
        <label for="service_id">Service type</label>
        <select id="service_id" name="service_id">
          <option value="">Custom service (type a name below)</option>
          <?php foreach ($catalog as $c): ?>
            <option value="<?= (int)$c['ServiceID'] ?>"
              <?= (string)$c['ServiceID'] === (string)$form['ServiceID'] ? 'selected' : '' ?>><?= h($c['ServiceName']) ?></option>
          <?php endforeach; ?>
        </select>
        <label for="custom_name">Custom name <small class="muted">(optional if you chose a type)</small></label>
      <?php else: ?>
        <label for="custom_name">Service name <span class="req">*</span></label>
      <?php endif; ?>
      <input type="text" id="custom_name" name="custom_name" maxlength="150"
             placeholder="e.g. Responsive business website" value="<?= h($form['CustomServiceName']) ?>">

      <label for="description">Description <span class="req">*</span></label>
      <textarea id="description" name="description" rows="5" maxlength="1000" required
                placeholder="What exactly does the client get?"><?= h($form['Description']) ?></textarea>
      <small class="muted counter" data-for="description"></small>

      <div class="row-2">
        <div>
          <label for="price">Price (LKR) <span class="req">*</span></label>
          <input type="number" id="price" name="price" min="0.01" step="0.01" required
                 value="<?= h(is_numeric($form['Price']) ? $form['Price'] + 0 : $form['Price']) ?>">
        </div>
        <div>
          <label for="delivery_days">Delivery (days) <span class="req">*</span></label>
          <input type="number" id="delivery_days" name="delivery_days" min="1" max="365" step="1" required
                 value="<?= h($form['DeliveryDays']) ?>">
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $editing ? 'Save changes' : 'Add service' ?></button>
        <?php if ($editing): ?><a class="btn" href="services.php">Cancel</a><?php endif; ?>
      </div>
    </form>
  </section>

  <section class="card">
    <h3>My services (<?= count($services) ?>)</h3>
    <?php if (!$services): ?>
      <p class="empty">You haven't added any services yet.</p>
    <?php else: ?>
      <div class="service-grid">
        <?php foreach ($services as $s): ?>
          <article class="service-card <?= (int)$s['FreelancerServiceID'] === $editing ? 'is-editing' : '' ?>">
            <h4><?= h($s['DisplayName']) ?></h4>
            <p><?= nl2br(h($s['Description'])) ?></p>
            <div class="service-foot">
              <strong><?= money($s['Price']) ?></strong>
              <span><?= (int)$s['DeliveryDays'] ?>-day delivery</span>
            </div>
            <div class="service-actions">
              <a class="btn btn-small" href="services.php?edit=<?= (int)$s['FreelancerServiceID'] ?>#service-form">Edit</a>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="freelancer_service_id" value="<?= (int)$s['FreelancerServiceID'] ?>">
                <button type="submit" class="btn btn-small btn-danger"
                        data-confirm="Delete &quot;<?= h($s['DisplayName']) ?>&quot;? This cannot be undone.">Delete</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
// Shared dashboard shell; each role supplies its own permitted links.
$dashboardLinks = $dashboardLinks ?? [];
?>
<aside class="dashboard-sidebar">
<a class="brand" href="/index.php">TRIVEX</a>
<nav aria-label="Dashboard navigation">
<?php foreach ($dashboardLinks as $link): ?>
<a href="<?= e($link['url']) ?>"><?= e($link['label']) ?></a>
<?php endforeach; ?>
<a href="/index.php">Home</a>
</nav></aside>

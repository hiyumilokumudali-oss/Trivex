<?php

require_once __DIR__ . '/../config/database.php';

$pdo = getDatabaseConnection();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$rows = $pdo->query(
    "SELECT c.TABLE_NAME, c.COLUMN_NAME, c.DATA_TYPE, c.CHARACTER_MAXIMUM_LENGTH,
            c.NUMERIC_PRECISION, c.NUMERIC_SCALE, c.IS_NULLABLE
       FROM INFORMATION_SCHEMA.COLUMNS c
       JOIN INFORMATION_SCHEMA.TABLES t
         ON t.TABLE_NAME = c.TABLE_NAME AND t.TABLE_SCHEMA = c.TABLE_SCHEMA
      WHERE t.TABLE_TYPE = 'BASE TABLE'
      ORDER BY c.TABLE_NAME, c.ORDINAL_POSITION"
)->fetchAll(PDO::FETCH_ASSOC);

$tables = [];
foreach ($rows as $r) {
    $type = $r['DATA_TYPE'];
    if ($r['CHARACTER_MAXIMUM_LENGTH'] !== null) {
        $type .= '(' . ($r['CHARACTER_MAXIMUM_LENGTH'] == -1 ? 'max' : $r['CHARACTER_MAXIMUM_LENGTH']) . ')';
    } elseif (in_array($r['DATA_TYPE'], ['decimal', 'numeric'], true)) {
        $type .= '(' . $r['NUMERIC_PRECISION'] . ',' . $r['NUMERIC_SCALE'] . ')';
    }
    $tables[$r['TABLE_NAME']][] = [$r['COLUMN_NAME'], $type, $r['IS_NULLABLE'] === 'YES' ? 'null' : 'not null'];
}

$plain = '';
foreach ($tables as $table => $cols) {
    $plain .= $table . "\n";
    foreach ($cols as [$name, $type, $null]) {
        $plain .= "  - $name $type $null\n";
    }
}
$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>TrivexDB schema</title>
<style>
  body { font-family: system-ui, sans-serif; margin: 24px; color: #1f2937; background: #f5f6fa; }
  .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px; }
  .t { background: #fff; border-radius: 10px; padding: 14px 16px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
  .t h3 { margin: 0 0 8px; color: #f26b38; }
  .t div { font-size: 14px; padding: 2px 0; }
  .t span { color: #6b7280; }
  textarea { width: 100%; height: 220px; font-family: monospace; margin-bottom: 20px; }
</style>
</head>
<body>
  <h1>TrivexDB: <?= count($tables) ?> tables</h1>
  <p>Copy the text below and send it if you need the queries changed.</p>
  <textarea readonly onclick="this.select()"><?= $e($plain) ?></textarea>
  <div class="grid">
    <?php foreach ($tables as $table => $cols): ?>
      <div class="t">
        <h3><?= $e($table) ?></h3>
        <?php foreach ($cols as [$name, $type, $null]): ?>
          <div><b><?= $e($name) ?></b> <span><?= $e($type) ?>, <?= $e($null) ?></span></div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
</body>
</html>

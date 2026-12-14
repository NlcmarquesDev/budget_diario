<!doctype html>
<html lang="pt-PT">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($title) ?> · Budget Diário</title>
<meta name="theme-color" content="#0F172A">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Budget">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="manifest" href="manifest.webmanifest">
<link rel="icon" type="image/png" href="icons/icon-192.png">
<link rel="apple-touch-icon" href="icons/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap">
<link rel="stylesheet" href="assets/app.css?v=1">
</head>
<body class="<?= $tab ? 'com-nav' : 'sem-nav' ?>">
<?php if ($tab): ?>
<header class="topo">
  <div class="topo-in">
    <a class="marca" href="./"><span class="marca-ico"><?= icon('logo', 18) ?></span>Budget Diário</a>
    <nav class="nav-web" aria-label="Menu">
      <a href="./?p=mes" <?= $tab === 'mes' ? 'aria-current="page"' : '' ?>>Este mês</a>
      <a href="./?p=relatorios" <?= $tab === 'rel' ? 'aria-current="page"' : '' ?>>Relatórios</a>
      <a href="./?p=definicoes" <?= $tab === 'def' ? 'aria-current="page"' : '' ?>>Definições</a>
    </nav>
  </div>
</header>
<?php endif; ?>

<main class="app">
<?php if ($f = flash()): ?>
  <div class="flash <?= $f['type'] === 'erro' ? 'flash-erro' : '' ?>" role="status"><?= h($f['msg']) ?></div>
<?php endif; ?>
<?= $content ?>
</main>

<?php if ($tab): ?>
<nav class="tabs" aria-label="Menu">
  <a href="./?p=mes" <?= $tab === 'mes' ? 'aria-current="page"' : '' ?>><?= icon('mes', 22) ?>Este mês</a>
  <a href="./?p=relatorios" <?= $tab === 'rel' ? 'aria-current="page"' : '' ?>><?= icon('rel', 22) ?>Relatórios</a>
  <a href="./?p=definicoes" <?= $tab === 'def' ? 'aria-current="page"' : '' ?>><?= icon('def', 22) ?>Definições</a>
</nav>
<?php endif; ?>
<script src="assets/app.js?v=1" defer></script>
</body>
</html>

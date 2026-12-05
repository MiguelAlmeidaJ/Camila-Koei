<title><?= h($title) ?></title>
<?php if ($description !== ''): ?>
<meta name="description" content="<?= h($description) ?>">
<meta property="og:description" content="<?= h($description) ?>">
<?php endif; ?>
<link rel="canonical" href="<?= h($url) ?>">
<meta property="og:locale" content="pt_BR">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= h($name) ?>">
<meta property="og:title" content="<?= h($title) ?>">
<meta property="og:url" content="<?= h($url) ?>">
<meta property="og:image" content="<?= h($imageUrl) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php if ($home): ?>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => $name,
    'url' => $url,
    'description' => $description,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endif; ?>

<?php
$links = StoreContacts::publicLinks();
$cards = [
    'whatsapp' => ['WhatsApp', '#1F7F86', '#FFFFFF'],
    'email' => ['E-mail', '#AE4E30', '#FAF3E8'],
    'instagram' => ['Instagram', '#F2C14E', '#2A1F17'],
    'tiktok' => ['TikTok', '#F4ECE1', '#2A1F17'],
];
?>
<?php if ($links): ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap: 20px; margin-top: 44px">
        <?php foreach ($cards as $channel => [$title, $background, $text]): ?>
            <?php if (!isset($links[$channel])) { continue; } ?>
            <a href="<?= h($links[$channel]['url']) ?>"<?= $channel === 'email' ? '' : ' target="_blank" rel="noopener"' ?> style="min-width: 0; display: flex; flex-direction: column; gap: 10px; padding: 28px; border-radius: 24px; background: <?= h($background) ?>; color: <?= h($text) ?>; text-decoration: none; box-shadow: 0 14px 30px -18px rgba(42,31,23,.45)">
                <span class="k-hand" style="font-size: 34px; line-height: 1.1"><?= h($title) ?></span>
                <span style="font-size: 15px; overflow-wrap: anywhere"><?= h($links[$channel]['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

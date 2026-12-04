<?php $links = StoreContacts::publicLinks(); ?>
<?php if (isset($links['whatsapp'])): ?>
    <a href="<?= h($links['whatsapp']['url']) ?>" target="_blank" rel="noopener" style="color: #FAF3E8; text-decoration: none">WhatsApp <?= h($links['whatsapp']['label']) ?></a>
<?php endif; ?>
<?php if (isset($links['email'])): ?>
    <a href="<?= h($links['email']['url']) ?>" style="color: #FAF3E8; text-decoration: none; overflow-wrap: anywhere"><?= h($links['email']['label']) ?></a>
<?php endif; ?>

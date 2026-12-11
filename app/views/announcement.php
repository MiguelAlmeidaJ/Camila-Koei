<?php $announcementText = StoreSettings::announcement(); ?>
<?php if ($announcementText !== ''): ?>
<div class="k-announcement" style="position:relative;z-index:3;background:#1F7F86;color:#fff;text-align:center;padding:10px 20px;font-size:14px;line-height:1.4;overflow-wrap:anywhere"><?= h($announcementText) ?></div>
<?php endif; ?>

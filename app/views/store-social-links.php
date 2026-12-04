<?php $links = StoreContacts::publicLinks(); ?>
<?php if (isset($links['instagram']) || isset($links['tiktok'])): ?>
<div style="display: flex; flex-wrap: wrap; gap: 12px; margin-top: 24px">
    <?php if (isset($links['instagram'])): ?>
        <a href="<?= h($links['instagram']['url']) ?>" target="_blank" rel="noopener" style="color: #FAF3E8; text-decoration: none; display: inline-flex; align-items: center; height: 44px; padding: 0 20px; border-radius: 999px; background: rgba(250,243,232,.14); font-size: 15px; font-weight: 500; gap: 8px"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="5"></rect><circle cx="12" cy="12" r="4"></circle><circle cx="17.3" cy="6.7" r="0.6" fill="currentColor"></circle></svg>Instagram</a>
    <?php endif; ?>
    <?php if (isset($links['tiktok'])): ?>
        <a href="<?= h($links['tiktok']['url']) ?>" target="_blank" rel="noopener" style="color: #FAF3E8; text-decoration: none; display: inline-flex; align-items: center; height: 44px; padding: 0 20px; border-radius: 999px; background: rgba(250,243,232,.14); font-size: 15px; font-weight: 500; gap: 8px"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"></path><path d="M14 3c.4 2.6 2.2 4.4 5 4.6"></path></svg>TikTok</a>
    <?php endif; ?>
</div>
<?php endif; ?>

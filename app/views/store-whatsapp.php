<?php $whatsapp = StoreContacts::publicLinks()['whatsapp'] ?? null; ?>
<?php if ($whatsapp): ?>
<a href="<?= h($whatsapp['url']) ?>" target="_blank" rel="noopener" class="k-wa" aria-label="Falar com a Camila no WhatsApp">
    <svg aria-hidden="true" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l1.3-3.9A8 8 0 1 1 8 19.1z"></path><path d="M9 9.5c.3 2 1.8 3.8 4 4.5l1-1 2 .8-.4 1.7c-3.4.2-7.6-3.6-7.6-7.4l1.7-.4.8 2z"></path></svg>
    <span class="k-wa-t">fala comigo!</span>
</a>
<?php endif; ?>

<?php
$store = StoreSettings::publicValues();
$streetLine = implode(', ', array_filter([$store['street'] ?? '', $store['number'] ?? ''], 'strlen'));
$cityLine = implode(' – ', array_filter([$store['city'] ?? '', $store['state'] ?? ''], 'strlen'));
$addressLines = array_filter([
    $streetLine,
    $store['complement'] ?? '',
    $store['district'] ?? '',
    $cityLine,
    empty($store['postal_code']) ? '' : 'CEP ' . $store['postal_code'],
], 'strlen');
?>
<?php if ($addressLines || !empty($store['legal_name']) || !empty($store['cnpj'])): ?>
    <section aria-labelledby="endereco-loja" style="margin-top: 20px">
        <h2 class="k-hand" id="endereco-loja" style="margin: 0 0 8px; font-size: 32px; color: #AE4E30">Informações da loja</h2>
        <?php if (!empty($store['legal_name'])): ?><p style="margin: 0"><?= h($store['legal_name']) ?></p><?php endif; ?>
        <?php if ($addressLines): ?>
            <address style="font-style: normal; line-height: 1.6">
                <?= implode('<br>', array_map('h', $addressLines)) ?>
            </address>
        <?php endif; ?>
        <?php if (!empty($store['cnpj'])): ?><p style="margin: 8px 0 0">CNPJ <?= h($store['cnpj']) ?></p><?php endif; ?>
    </section>
<?php endif; ?>

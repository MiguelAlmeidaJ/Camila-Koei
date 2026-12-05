<?php $publicCnpj = StoreSettings::publicValues()['cnpj'] ?? ''; ?>
<?php if ($publicCnpj !== ''): ?>CNPJ <?= h($publicCnpj) ?><?php endif; ?>

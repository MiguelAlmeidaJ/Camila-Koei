<?php if (!isset($collectionProducts, $collectionPage)) { return; } ?>
<section id="dona-ge" class="dona-ge">
    <div class="dona-ge-frame">
        <span class="k-hand dona-ge-ribbon">a coleção da minha mãe</span>
        <p class="dona-ge-kicker">Coleção</p>
        <?php if ($collectionPage): ?><h1>Dona Gê</h1><?php else: ?><h2>Dona Gê</h2><?php endif; ?>
        <div class="dona-ge-rule" aria-hidden="true"></div>
        <p class="dona-ge-story">A mãe da Camila também é ceramista, e as duas não podiam ser mais diferentes. Enquanto a filha ama textura, marca de dedo e o imprevisto do esmalte, Dona Gê gosta de tudo certinho. Borda alinhada, forma simétrica, acabamento impecável. Peças clássicas, para quem ama uma mesa posta como manda o figurino.</p>
        <?php if ($collectionProducts): ?>
            <ul class="dona-ge-grid">
                <?php foreach ($collectionProducts as $product): ?>
                    <li><a href="produto?slug=<?= rawurlencode($product['id']) ?>" class="dona-ge-piece">
                        <div class="dona-ge-stock-photo k-stock-photo<?= $product['stock'] < 1 ? ' k-sold-out' : '' ?>"><img src="<?= h($product['img']) ?>" alt="" loading="lazy"><?php if ($product['stock'] < 1): ?><span class="k-sold-ribbon" aria-hidden="true">Esgotado</span><?php endif; ?></div>
                        <strong><?= h($product['nome']) ?></strong>
                        <span><?= Catalog::formatPrice($product['price']) ?></span>
                        <?php if ($product['stock'] < 1): ?><span class="dona-ge-sold-out">Esgotado</span><?php endif; ?>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        <?php elseif ($collectionPage): ?>
            <p class="dona-ge-empty">As primeiras peças da coleção serão publicadas em breve.</p>
        <?php endif; ?>
        <?php if (!$collectionPage): ?><a class="dona-ge-cta" href="dona-ge">Ver a coleção</a><?php endif; ?>
    </div>
</section>

<?php
declare(strict_types=1);

final class SiteSeo
{
    public static function render(string $path, string $pageName = '', string $description = '', string $image = ''): void
    {
        $settings = StoreSettings::publicValues();
        $name = ($settings['site_name'] ?? '') ?: 'Camila Koei';
        $home = $path === '';
        $title = $home ? (($settings['home_title'] ?? '') ?: $name) : $pageName . ' · ' . $name;
        if ($home) {
            $description = ($settings['site_description'] ?? '') ?: 'Cerâmica artesanal de Minas Gerais. Conheça as peças feitas à mão por Camila Koei.';
        }
        $url = appUrl($path);
        $imageUrl = StoreSettings::imageUrl($image)
            ?: StoreSettings::imageUrl($settings['share_image'] ?? '')
            ?: appUrl('assets/fotos/hero-brinde.jpg');
        require ROOT_PATH . '/app/views/site-seo.php';
    }
}

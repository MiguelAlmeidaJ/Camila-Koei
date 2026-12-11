<?php
declare(strict_types=1);

final class StoreSettings
{
    public const ANNOUNCEMENT_DEFAULT = 'Cada peça é feita à mão, uma de cada vez. Quando acaba, acabou.';
    public const FIELDS = [
        'textos' => ['announcement' => ['Barra de anúncio', 240]],
        'loja' => [
            'legal_name' => ['Razão social', 160],
            'cnpj' => ['CNPJ', 18],
            'street' => ['Endereço', 160],
            'number' => ['Número', 24],
            'complement' => ['Complemento', 100],
            'district' => ['Bairro', 100],
            'city' => ['Cidade', 100],
            'state' => ['UF', 2],
            'postal_code' => ['CEP', 9],
        ],
        'seo' => [
            'site_name' => ['Nome do site', 80],
            'home_title' => ['Título da página inicial', 100],
            'site_description' => ['Descrição do site', 320],
            'share_image' => ['Imagem para compartilhamento', 512],
        ],
    ];
    private static ?array $settings = null;

    public static function get(): ?array
    {
        try {
            return self::$settings ??= Database::connection()
                ->query('SELECT setting_key, setting_value FROM store_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (PDOException $error) {
            if ($error->getCode() !== '42S02') {
                throw $error;
            }
            return null;
        }
    }

    public static function publicValues(): array
    {
        static $values = null;
        if ($values === null) {
            try {
                $values = self::get() ?? [];
            } catch (PDOException $error) {
                error_log('Informações da loja: ' . $error->getCode());
                $values = [];
            }
        }
        return $values;
    }

    public static function save(string $group, array $submitted): void
    {
        $values = [];
        foreach (self::FIELDS[$group] as $key => [$label, $limit]) {
            $value = $submitted[$key] ?? '';
            if (!is_string($value) || preg_match('/\A.{0,' . $limit . '}\z/us', trim($value)) !== 1) {
                throw new InvalidArgumentException("Confira o campo $label. O limite é de $limit caracteres.");
            }
            $values[$key] = trim($value);
        }
        if ($group === 'loja') {
            $values['cnpj'] = self::formatCnpj($values['cnpj']);
            $cep = $values['postal_code'];
            if ($cep !== '' && !preg_match('/\A[0-9]{5}-?[0-9]{3}\z/', $cep)) {
                throw new InvalidArgumentException('Informe um CEP com oito números.');
            }
            $values['postal_code'] = preg_replace('/\A(\d{5})(\d{3})\z/', '$1-$2', $cep);
            $values['state'] = strtoupper($values['state']);
            if ($values['state'] !== '' && !preg_match('/\A[A-Z]{2}\z/', $values['state'])) {
                throw new InvalidArgumentException('Informe a sigla do estado com duas letras.');
            }
        } elseif ($group === 'seo' && $values['share_image'] !== '' && self::imageUrl($values['share_image']) === '') {
            throw new InvalidArgumentException('Informe uma URL HTTPS ou um caminho de imagem começando com /assets/.');
        }
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $write = $db->prepare('INSERT INTO store_settings (setting_key, setting_value) VALUES (?, ?)
                ON DUPLICATE KEY UPDATE setting_value = ?');
            foreach ($values as $key => $value) {
                $write->execute([$key, $value, $value]);
            }
            AdminAuth::audit('admin.store_settings_updated', 'store_settings', $group);
            $db->commit();
            self::$settings = null;
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
    }

    public static function announcement(): string
    {
        return self::publicValues()['announcement'] ?? self::ANNOUNCEMENT_DEFAULT;
    }

    public static function imageUrl(string $value): string
    {
        if (preg_match('~\A/?assets/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_.-]+\.(?:jpe?g|png|webp|gif)\z~i', $value)) {
            return appUrl(ltrim($value, '/'));
        }
        $parts = parse_url($value);
        return filter_var($value, FILTER_VALIDATE_URL) && ($parts['scheme'] ?? '') === 'https'
            && !isset($parts['user']) && !isset($parts['pass']) ? $value : '';
    }

    private static function formatCnpj(string $value): string
    {
        if ($value === '') {
            return '';
        }
        $cnpj = strtoupper(str_replace(['.', '/', '-'], '', $value));
        if (!preg_match('/\A[A-Z0-9]{12}[0-9]{2}\z/', $cnpj) || count(array_unique(str_split($cnpj))) === 1) {
            throw new InvalidArgumentException('Informe um CNPJ válido.');
        }
        for ($length = 12; $length <= 13; $length++) {
            $sum = 0;
            for ($i = 0; $i < $length; $i++) {
                $weight = ($length - 1 - $i) % 8 + 2;
                $sum += (ord($cnpj[$i]) - 48) * $weight;
            }
            $remainder = $sum % 11;
            if ((int) $cnpj[$length] !== ($remainder < 2 ? 0 : 11 - $remainder)) {
                throw new InvalidArgumentException('Confira os dígitos verificadores do CNPJ.');
            }
        }
        return sprintf('%s.%s.%s/%s-%s', substr($cnpj, 0, 2), substr($cnpj, 2, 3), substr($cnpj, 5, 3),
            substr($cnpj, 8, 4), substr($cnpj, 12));
    }
}

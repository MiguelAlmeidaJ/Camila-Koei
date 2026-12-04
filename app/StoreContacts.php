<?php
declare(strict_types=1);

final class StoreContacts
{
    public const EMPTY = ['whatsapp' => '', 'instagram' => '', 'tiktok' => '', 'email' => ''];
    private static ?array $contacts = null;

    public static function get(): ?array
    {
        try {
            return self::$contacts ??= Database::connection()
                ->query('SELECT whatsapp, instagram, tiktok, email FROM store_contacts WHERE id = 1')
                ->fetch() ?: self::EMPTY;
        } catch (PDOException $error) {
            if ($error->getCode() !== '42S02') {
                throw $error;
            }
            return null;
        }
    }

    public static function save(array $data): void
    {
        $whatsapp = $data['whatsapp'];
        if ($whatsapp !== '') {
            $digits = preg_replace('/[().\s-]/', '', $whatsapp);
            if (preg_match('/\A[1-9][0-9]{9,10}\z/', $digits)) {
                $digits = '+55' . $digits;
            } elseif (preg_match('/\A55[1-9][0-9]{9,10}\z/', $digits)) {
                $digits = '+' . $digits;
            }
            if (!preg_match('/\A\+[1-9][0-9]{7,14}\z/', $digits)) {
                throw new InvalidArgumentException('Informe o WhatsApp com DDD e inclua +DDI se o número for internacional.');
            }
            $whatsapp = $digits;
        }
        $instagram = self::handle($data['instagram'], 'instagram.com', 'Instagram');
        $tiktok = self::handle($data['tiktok'], 'tiktok.com', 'TikTok', '@');
        $email = $data['email'];
        if ($email !== '' && (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            throw new InvalidArgumentException('Informe um e-mail de contato válido.');
        }

        $db = Database::connection();
        $db->beginTransaction();
        try {
            $db->prepare('
                INSERT INTO store_contacts (id, whatsapp, instagram, tiktok, email) VALUES (1, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE whatsapp = ?, instagram = ?, tiktok = ?, email = ?
            ')->execute([$whatsapp, $instagram, $tiktok, $email, $whatsapp, $instagram, $tiktok, $email]);
            AdminAuth::audit('admin.store_contacts_updated', 'store_contacts', '1');
            $db->commit();
            self::$contacts = null;
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
    }

    public static function publicLinks(): array
    {
        static $links = null;
        if ($links !== null) {
            return $links;
        }
        $links = [];
        try {
            $contacts = self::get() ?? self::EMPTY;
        } catch (PDOException $error) {
            error_log('Contatos da loja: ' . $error->getCode());
            return $links;
        }
        if ($contacts['whatsapp'] !== '') {
            $links['whatsapp'] = ['url' => 'https://wa.me/' . substr($contacts['whatsapp'], 1), 'label' => $contacts['whatsapp']];
        }
        foreach (['instagram' => 'https://www.instagram.com/', 'tiktok' => 'https://www.tiktok.com/@'] as $network => $base) {
            if ($contacts[$network] !== '') {
                $links[$network] = ['url' => $base . rawurlencode($contacts[$network]), 'label' => '@' . $contacts[$network]];
            }
        }
        if ($contacts['email'] !== '') {
            $email = $contacts['email'];
            $links['email'] = ['url' => 'mailto:' . str_replace('%40', '@', rawurlencode($email)), 'label' => $email];
        }
        return $links;
    }

    private static function handle(string $value, string $domain, string $label, string $prefix = ''): string
    {
        if ($value === '') {
            return '';
        }
        $handle = str_starts_with($value, '@') ? substr($value, 1) : $value;
        if (str_contains($value, '/')) {
            $url = parse_url($value);
            $path = rtrim($url['path'] ?? '', '/');
            $validHost = in_array(strtolower($url['host'] ?? ''), [$domain, 'www.' . $domain], true);
            $validScheme = in_array(strtolower($url['scheme'] ?? ''), ['http', 'https'], true);
            $expected = '/' . $prefix;
            $handle = $validHost && $validScheme && str_starts_with($path, $expected) ? substr($path, strlen($expected)) : '';
        }
        if (!preg_match('/\A[A-Za-z0-9_][A-Za-z0-9_.]{0,63}\z/', $handle)) {
            throw new InvalidArgumentException('Informe o perfil ou a URL de perfil do ' . $label . '.');
        }
        return $handle;
    }
}

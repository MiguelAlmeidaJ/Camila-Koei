<?php
declare(strict_types=1);

final class GoogleAdminAuth
{
    private const AUTHORIZATION_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';
    private const FLOW_TTL = 600;

    public static function enabled(): bool
    {
        if (!env('GOOGLE_CLIENT_ID') || !env('GOOGLE_CLIENT_SECRET')) {
            return false;
        }
        $url = parse_url(appUrl());
        $host = $url['host'] ?? '';
        $scheme = $url['scheme'] ?? '';
        return $host !== '' && $scheme === 'https';
    }

    public static function start(?int $adminId, string $next): string
    {
        $state = bin2hex(random_bytes(32));
        $verifier = bin2hex(random_bytes(32));
        $_SESSION['admin_google_flow'] = [
            'state' => $state,
            'verifier' => $verifier,
            'expires' => time() + self::FLOW_TTL,
            'admin_id' => $adminId,
            'next' => $next,
        ];
        return self::AUTHORIZATION_URL . '?' . http_build_query([
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'redirect_uri' => appUrl('admin/google'),
            'response_type' => 'code',
            'scope' => 'openid email',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public static function consume(mixed $state): ?array
    {
        $flow = $_SESSION['admin_google_flow'] ?? null;
        if (!$flow || !is_string($state) || !hash_equals($flow['state'], $state)) {
            return null;
        }
        unset($_SESSION['admin_google_flow']);
        return $flow['expires'] >= time() ? $flow : null;
    }

    public static function identity(string $code, string $verifier): array
    {
        $tokens = ApiClient::postForm(self::TOKEN_URL, [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'code_verifier' => $verifier,
            'redirect_uri' => appUrl('admin/google'),
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        ]);
        $token = $tokens['access_token'] ?? null;
        if (!is_string($token) || !preg_match('~\A[A-Za-z0-9._+/\~-]+=*\z~', $token)) {
            throw new RuntimeException('O Google não retornou um token de acesso válido.');
        }
        $profile = ApiClient::request('GET', self::USERINFO_URL, ['Authorization: Bearer ' . $token]);
        $subject = $profile['sub'] ?? null;
        $email = $profile['email'] ?? null;
        if (!is_string($subject) || !preg_match('/\A[\x21-\x7E]{1,255}\z/', $subject)
            || !is_string($email) || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($profile['email_verified'] ?? false) !== true) {
            throw new RuntimeException('O Google não confirmou a identidade da conta.');
        }
        return ['subject' => $subject, 'email' => $email];
    }

    public static function linkedEmail(int $adminId): ?string
    {
        $query = Database::connection()->prepare('SELECT google_email FROM admin_google_accounts WHERE user_id = ?');
        $query->execute([$adminId]);
        return $query->fetchColumn() ?: null;
    }

    public static function link(int $adminId, array $identity): bool
    {
        $query = Database::connection()->prepare("
            INSERT INTO admin_google_accounts (user_id, google_sub, google_email)
            SELECT id, ?, ? FROM users WHERE id = ? AND active = 1 AND role IN ('admin', 'dev')
        ");
        try {
            $query->execute([$identity['subject'], $identity['email'], $adminId]);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                return false;
            }
            throw $error;
        }
        if ($query->rowCount() !== 1) {
            return false;
        }
        AdminAuth::audit('admin.google_linked');
        return true;
    }

    public static function unlink(int $adminId): void
    {
        $query = Database::connection()->prepare('DELETE FROM admin_google_accounts WHERE user_id = ?');
        $query->execute([$adminId]);
        if ($query->rowCount() > 0) {
            AdminAuth::audit('admin.google_unlinked');
        }
    }
}

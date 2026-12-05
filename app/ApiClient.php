<?php
declare(strict_types=1);

final class ApiClient
{
    public static function postForm(string $url, array $fields): array
    {
        return self::request('POST', $url, ['Content-Type: application/x-www-form-urlencoded'], http_build_query($fields));
    }

    public static function request(string $method, string $url, array $headers = [], array|string|null $body = null): array
    {
        $handle = curl_init($url);
        $headers[] = 'Accept: application/json';
        if (is_array($body)) {
            $headers[] = 'Content-Type: application/json';
            $body = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }
        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 25,
        ]);
        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_errno($handle);
        curl_close($handle);

        if ($raw === false || $error !== 0) {
            throw new ExternalApiException('Não foi possível conectar ao serviço externo.', curlCode: $error);
        }
        $decoded = json_decode($raw, true);
        if ($status < 200 || $status >= 300) {
            $message = is_array($decoded) ? ($decoded['message'] ?? $decoded['error'] ?? 'Erro na integração externa.') : 'Erro na integração externa.';
            $codes = [];
            $causes = $decoded['cause'] ?? [];
            foreach (is_array($causes) ? $causes : [] as $cause) {
                $code = is_array($cause) ? ($cause['code'] ?? null) : null;
                if ((is_int($code) || is_string($code)) && preg_match('/^[0-9]{1,6}$/D', (string) $code)) {
                    $codes[] = (int) $code;
                }
            }
            throw new ExternalApiException(is_string($message) ? $message : 'Erro na integração externa.', $status, causeCodes: $codes);
        }
        return is_array($decoded) ? $decoded : [];
    }
}


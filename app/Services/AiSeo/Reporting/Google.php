<?php

namespace App\Services\AiSeo\Reporting;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class Google
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const SCOPES = [
        'search' => 'https://www.googleapis.com/auth/webmasters.readonly',
        'merchant' => 'https://www.googleapis.com/auth/content',
    ];

    public function credentials(array $json): array
    {
        $email = $json['client_email'] ?? null;
        $pem = $json['private_key'] ?? null;
        if (($json['type'] ?? null) !== 'service_account' || !is_string($email)
            || !filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '.iam.gserviceaccount.com')
            || !is_string($pem) || ($key = openssl_pkey_get_private($pem)) === false
            || (openssl_pkey_get_details($key)['type'] ?? null) !== OPENSSL_KEYTYPE_RSA) {
            throw new RuntimeException('Upload a Google service account JSON file with its RSA private key.');
        }

        return ['client_email' => $email, 'private_key' => $pem];
    }

    public function token(string $source, array $credentials): string
    {
        $time = time();
        $header = $this->encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $claims = $this->encode(json_encode([
            'iss' => $credentials['client_email'], 'scope' => self::SCOPES[$source],
            'aud' => self::TOKEN_URL, 'iat' => $time, 'exp' => $time + 900,
        ], JSON_THROW_ON_ERROR));
        $message = $header.'.'.$claims;
        if (!openssl_sign($message, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Could not sign the Google service account request. Replace the key.');
        }
        $data = $this->post(self::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $message.'.'.$this->encode($signature),
        ], null);
        if (!is_string($data['access_token'] ?? null)) {
            throw new RuntimeException('Google did not return an access token.');
        }

        return $data['access_token'];
    }

    public function search(string $property, string $token, string $from, string $to, array $dimensions, int $rowLimit): array
    {
        return $this->post('https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($property).'/searchAnalytics/query', [
            'startDate' => $from, 'endDate' => $to, 'type' => 'web', 'dataState' => 'final',
            'dimensions' => $dimensions, 'rowLimit' => $rowLimit,
        ], $token)['rows'] ?? [];
    }

    public function merchant(string $account, string $token, string $query, int $maxPages = 5, int $pageSize = 500): array
    {
        $rows = [];
        $pageToken = null;
        for ($page = 0; $page < $maxPages; $page++) {
            $body = ['query' => $query, 'pageSize' => $pageSize];
            if ($pageToken) {
                $body['pageToken'] = $pageToken;
            }
            $result = $this->post('https://merchantapi.googleapis.com/reports/v1/accounts/'.$account.'/reports:search', $body, $token);
            array_push($rows, ...($result['results'] ?? []));
            $pageToken = $result['nextPageToken'] ?? null;
            if (!$pageToken || $pageSize === 1) {
                break;
            }
        }

        return ['rows' => $rows, 'truncated' => $pageSize > 1 && (bool) $pageToken];
    }

    private function post(string $url, array $body, ?string $token): array
    {
        $request = Http::acceptJson()->connectTimeout(4)->timeout(12)->withoutRedirecting();
        try {
            $response = $token === null
                ? $request->asForm()->post($url, $body)
                : $request->withToken($token)->post($url, $body);
        } catch (ConnectionException) {
            throw new RuntimeException('Could not connect to Google. Check outbound HTTPS connectivity.');
        }
        if (!$response->successful()) {
            $status = $response->status();
            $message = match ($status) {
                400 => 'Check the credential, property or account ID, and server clock.',
                401, 403 => 'Check API activation, account access, and Merchant developer registration where applicable.',
                404 => 'Check the configured property or account ID.',
                429 => 'Google rate limit reached. Try again later.',
                default => 'Try again later.',
            };
            throw new RuntimeException('Google returned HTTP '.$status.'. '.$message);
        }
        $data = $response->json();
        if (!is_array($data)) {
            throw new RuntimeException('Google returned an unreadable response.');
        }

        return $data;
    }

    private function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}

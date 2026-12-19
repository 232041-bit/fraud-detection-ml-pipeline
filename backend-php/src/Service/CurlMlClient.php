<?php

declare(strict_types=1);

namespace App\Service;

final class CurlMlClient implements MlClientInterface
{
    public function __construct(private readonly string $baseUrl, private readonly int $timeoutSeconds = 30)
    {
    }

    public function request(string $method, string $path, array $query = [], ?array $body = null): MlResponse
    {
        $url = $this->baseUrl . $path . ($query === [] ? '' : '?' . http_build_query($query));
        $ch = curl_init($url);
        if ($ch === false) {
            throw new MlServiceUnavailable('Could not initialise cURL');
        }
        $options = [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json'],
        ];
        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_THROW_ON_ERROR);
        }
        curl_setopt_array($ch, $options);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if (!is_string($raw) || $status === 0) {
            throw new MlServiceUnavailable('ML service unreachable: ' . ($error !== '' ? $error : 'no response'));
        }
        $data = json_decode($raw, true);

        return new MlResponse($status, is_array($data) ? $data : ['raw' => $raw]);
    }
}

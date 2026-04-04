<?php

class VnpayApiClient
{
    /**
     * @param string $url
     * @param array<string, scalar> $payload
     * @return array<string, mixed>
     */
    public function postJson($url, array $payload)
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('cURL extension is not available.');
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 30,
        ]);

        $body = curl_exec($curl);
        if ($body === false) {
            $error = curl_error($curl);
            curl_close($curl);

            throw new RuntimeException('Connection Failure: ' . $error);
        }

        $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $decoded = json_decode($body, true);

        return [
            'status' => $status,
            'body' => $body,
            'data' => is_array($decoded) ? $decoded : null,
        ];
    }
}

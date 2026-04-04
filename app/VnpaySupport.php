<?php

class VnpaySupport
{
    /**
     * @param array<string, mixed> $source
     * @return array<string, string>
     */
    public static function extractInputData(array $source)
    {
        $inputData = [];

        foreach ($source as $key => $value) {
            if (strncmp((string)$key, 'vnp_', 4) === 0) {
                $inputData[(string)$key] = is_scalar($value) ? (string)$value : '';
            }
        }

        return $inputData;
    }

    /**
     * @param array<string, string> $inputData
     * @return array<string, string>
     */
    public static function stripSignatureFields(array $inputData)
    {
        unset($inputData['vnp_SecureHash'], $inputData['vnp_SecureHashType']);

        return $inputData;
    }

    /**
     * @param array<string, string> $inputData
     * @return string
     */
    public static function buildQueryString(array $inputData)
    {
        $filtered = self::stripSignatureFields($inputData);
        ksort($filtered);

        $pairs = [];
        foreach ($filtered as $key => $value) {
            $pairs[] = urlencode((string)$key) . '=' . urlencode((string)$value);
        }

        return implode('&', $pairs);
    }

    /**
     * @param array<string, string> $inputData
     * @param string $hashSecret
     * @return string
     */
    public static function computeSecureHash(array $inputData, $hashSecret)
    {
        return hash_hmac('sha512', self::buildQueryString($inputData), (string)$hashSecret);
    }

    /**
     * @param array<string, mixed> $source
     * @param string $hashSecret
     * @return array<string, mixed>
     */
    public static function verifySignature(array $source, $hashSecret)
    {
        $inputData = self::extractInputData($source);
        $receivedHash = isset($inputData['vnp_SecureHash']) ? (string)$inputData['vnp_SecureHash'] : '';
        $computedHash = self::computeSecureHash($inputData, $hashSecret);

        return [
            'valid' => $receivedHash !== '' && hash_equals($computedHash, $receivedHash),
            'inputData' => self::stripSignatureFields($inputData),
            'receivedHash' => $receivedHash,
            'computedHash' => $computedHash,
        ];
    }

    /**
     * @param array<string, string> $inputData
     * @return bool
     */
    public static function isSuccessfulResponse(array $inputData)
    {
        if (($inputData['vnp_ResponseCode'] ?? null) !== '00') {
            return false;
        }

        $transactionStatus = $inputData['vnp_TransactionStatus'] ?? null;

        return $transactionStatus === null || $transactionStatus === '' || $transactionStatus === '00';
    }

    /**
     * @param array<string, string> $inputData
     * @return float
     */
    public static function getReportedAmount(array $inputData)
    {
        if (!isset($inputData['vnp_Amount'])) {
            return 0.0;
        }

        return round(((float)$inputData['vnp_Amount']) / 100, 2);
    }

    /**
     * @param mixed $value
     * @return string|null
     */
    public static function normalizeTxnRef($value)
    {
        if (!is_scalar($value)) {
            return null;
        }

        $ref = trim(urldecode((string)$value));

        return $ref === '' ? null : $ref;
    }

    /**
     * @return string
     */
    public static function createRequestId()
    {
        return (string)random_int(100000, 999999);
    }

    /**
     * @return string
     */
    public static function getClientIp()
    {
        return isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '127.0.0.1';
    }

    /**
     * @param float|int|string $expectedAmount
     * @param float|int|string $reportedAmount
     * @return bool
     */
    public static function amountsMatch($expectedAmount, $reportedAmount)
    {
        return abs(round((float)$expectedAmount, 2) - round((float)$reportedAmount, 2)) < 0.01;
    }

    /**
     * @param VnpayConfig $config
     * @param array<string, string> $inputData
     * @return string
     */
    public static function buildPaymentUrl(VnpayConfig $config, array $inputData)
    {
        $paymentUrl = rtrim($config->paymentUrl(), '?');
        $query = self::buildQueryString($inputData);
        $secureHash = self::computeSecureHash($inputData, $config->hashSecret());
        $separator = strpos($paymentUrl, '?') === false ? '?' : '&';

        return $paymentUrl . $separator . $query . '&vnp_SecureHash=' . urlencode($secureHash);
    }

    /**
     * @param array<string, scalar> $payload
     * @param array<int, string> $orderedKeys
     * @param string $hashSecret
     * @return string
     */
    public static function buildPipeHash(array $payload, array $orderedKeys, $hashSecret)
    {
        $parts = [];

        foreach ($orderedKeys as $key) {
            $parts[] = isset($payload[$key]) ? (string)$payload[$key] : '';
        }

        return hash_hmac('sha512', implode('|', $parts), (string)$hashSecret);
    }
}

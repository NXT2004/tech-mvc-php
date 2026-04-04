<?php

class VnpayLogger
{
    /**
     * Write a structured VNPay log entry.
     * @param string $channel
     * @param string $level
     * @param string $message
     * @param array $data
     * @return void
     */
    public static function log($channel, $level, $message, array $data = [])
    {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }

        $entry = [
            'ts' => date('Y-m-d H:i:s'),
            'level' => $level,
            'message' => $message,
            'data' => $data,
        ];

        $logFile = $logDir . '/' . trim((string)$channel, " \t\n\r\0\x0B./") . '.log';
        @file_put_contents($logFile, json_encode($entry, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

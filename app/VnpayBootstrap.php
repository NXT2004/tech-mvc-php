<?php

class VnpayBootstrap
{
    /**
     * @param string|null $configPath
     * @return VnpayConfig
     */
    public static function boot($configPath = null)
    {
        $resolvedPath = is_string($configPath) && $configPath !== ''
            ? $configPath
            : __DIR__ . '/../vnpay_php/config.php';

        return VnpayConfig::load($resolvedPath);
    }

    /**
     * @return void
     */
    public static function ensureSessionStarted()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}

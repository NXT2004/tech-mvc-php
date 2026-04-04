<?php

class VnpayConfig
{
    /** @var array<string, mixed> */
    private $values;

    /**
     * @param array<string, mixed> $values
     */
    public function __construct(array $values)
    {
        $this->values = $values;
    }

    /**
     * @param string $configPath
     * @return self
     */
    public static function load($configPath)
    {
        $values = [
            'tmnCode' => '',
            'hashSecret' => '',
            'paymentUrl' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
            'returnUrl' => '',
            'apiUrl' => 'https://sandbox.vnpayment.vn/merchant_webapi/api/transaction',
            'startTime' => date('YmdHis'),
            'expireDate' => date('YmdHis', strtotime('+15 minutes')),
        ];

        if (!is_string($configPath) || $configPath === '' || !is_file($configPath)) {
            return new self($values);
        }

        $loaded = (static function ($file) {
            $vnp_TmnCode = '';
            $vnp_HashSecret = '';
            $vnp_Url = '';
            $vnp_Returnurl = '';
            $apiUrl = '';
            $startTime = date('YmdHis');
            $expire = date('YmdHis', strtotime('+15 minutes'));

            require $file;

            return [
                'tmnCode' => (string)$vnp_TmnCode,
                'hashSecret' => (string)$vnp_HashSecret,
                'paymentUrl' => (string)$vnp_Url,
                'returnUrl' => (string)$vnp_Returnurl,
                'apiUrl' => (string)$apiUrl,
                'startTime' => (string)$startTime,
                'expireDate' => (string)$expire,
            ];
        })($configPath);

        foreach ($loaded as $key => $value) {
            if ($value !== '') {
                $values[$key] = $value;
            }
        }

        return new self($values);
    }

    /**
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function get($key, $default = null)
    {
        return array_key_exists($key, $this->values) ? $this->values[$key] : $default;
    }

    /**
     * @return string
     */
    public function tmnCode()
    {
        return (string)$this->get('tmnCode', '');
    }

    /**
     * @return string
     */
    public function hashSecret()
    {
        return (string)$this->get('hashSecret', '');
    }

    /**
     * @return string
     */
    public function paymentUrl()
    {
        return (string)$this->get('paymentUrl', '');
    }

    /**
     * @return string
     */
    public function returnUrl()
    {
        return (string)$this->get('returnUrl', '');
    }

    /**
     * @return string
     */
    public function apiUrl()
    {
        return (string)$this->get('apiUrl', '');
    }

    /**
     * @return string
     */
    public function startTime()
    {
        return (string)$this->get('startTime', '');
    }

    /**
     * @return string
     */
    public function expireDate()
    {
        return (string)$this->get('expireDate', '');
    }
}

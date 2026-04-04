<?php

require_once __DIR__ . '/../app/composer_autoload.php';
require_once __DIR__ . '/../app/bootstrap.php';

return VnpayBootstrap::boot(__DIR__ . '/config.php');

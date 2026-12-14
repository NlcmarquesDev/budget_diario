<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

require __DIR__ . '/config.php';
date_default_timezone_set(APP_TIMEZONE);

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/calc.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/push.php';
require __DIR__ . '/export.php';

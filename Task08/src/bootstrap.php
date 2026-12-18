<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');
date_default_timezone_set('Europe/Moscow');

define('APP_ROOT', dirname(__DIR__));
define('DB_PATH', APP_ROOT . '/data/hairdressing.db');

require_once APP_ROOT . '/src/database.php';
require_once APP_ROOT . '/src/helpers.php';
require_once APP_ROOT . '/src/masters.php';
require_once APP_ROOT . '/src/schedules.php';
require_once APP_ROOT . '/src/services.php';
require_once APP_ROOT . '/src/appointments.php';
require_once APP_ROOT . '/src/visits.php';
require_once APP_ROOT . '/src/layout.php';

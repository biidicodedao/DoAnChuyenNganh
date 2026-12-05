<?php
// tests/bootstrap.php — Nạp autoloader, biến môi trường và các tệp hàm dùng chung cho PHPUnit CLI
require_once __DIR__ . '/../vendor/autoload.php';

$rootDir = dirname(__DIR__);
if (is_file($rootDir . '/.env')) {
    $env = Dotenv\Dotenv::createImmutable($rootDir);
    $env->safeLoad();
}

require_once $rootDir . '/inc/ham.php';
require_once $rootDir . '/inc/csrf.php';
require_once $rootDir . '/inc/kiem-tra.php';
require_once $rootDir . '/inc/db.php';

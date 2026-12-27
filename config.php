<?php

if (PHP_SAPI === 'cli-server') {
    $host = '127.0.0.1';
    $port = '3307';
} else {
    $host = 'localhost';
    $port = '3306';
}

$db = 'np02cs4a250116';
$user = 'np02cs4a250116';
$pass = '25sLzB5ntozNHn';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
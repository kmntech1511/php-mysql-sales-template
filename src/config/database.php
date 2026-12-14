<?php

$host = 'db';
$database = getenv('MYSQL_DATABASE');
$username = getenv('MYSQL_USER');
$password = getenv('MYSQL_PASSWORD');

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database
);

if ($conn->connect_error) {
    die('Kết nối cơ sở dữ liệu thất bại: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

function parseProductPrice(mixed $value): ?string
{
    if (!is_string($value)) {
        return null;
    }

    $value = trim($value);
    $pricePattern = '/\A(?:(?:[0-9]+|[0-9]{1,3}(?:,[0-9]{3})+)(?:\.[0-9]{0,2})?|\.[0-9]{1,2})\z/';
    if (!preg_match($pricePattern, $value)) {
        return null;
    }

    [$integer, $fraction] = array_pad(explode('.', str_replace(',', '', $value), 2), 2, '');
    $integer = ltrim($integer, '0');
    if (strlen($integer) > 10) {
        return null;
    }

    return ($integer === '' ? '0' : $integer) . ($fraction === '' ? '' : '.' . $fraction);
}

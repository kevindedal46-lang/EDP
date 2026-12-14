<?php

/* Shared EDP MySQL database connection. */
$dbHost = 'localhost';
$dbName = 'EDP';
$dbUser = 'root';
$dbPassword = '';

$conn = new mysqli($dbHost, $dbUser, $dbPassword, $dbName);

if ($conn->connect_error) {
    exit('Database connection failed. Please try again later.');
}

if (!$conn->set_charset('utf8mb4')) {
    exit('Database connection failed. Please try again later.');
}

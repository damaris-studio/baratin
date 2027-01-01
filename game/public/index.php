<?php

declare(strict_types=1);

$database = getenv('POSTGRES_DB');
$user = getenv('POSTGRES_USER');
$password = getenv('POSTGRES_PASSWORD');

header('Content-Type: text/plain; charset=utf-8');

try {
    new PDO("pgsql:host=db;dbname={$database}", $user, $password);
    echo "Connexion à la base réussie\n";
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    echo "Connexion à la base impossible\n";
}

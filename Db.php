<?php
function requiredEnv(string $key): string {
    $value = getenv($key);
    if ($value === false || trim($value) === '') {
        http_response_code(500);
        exit("Falta configurar $key.\n");
    }
    return $value;
}

$user = requiredEnv('CLINICA_DB_USER');
$password = requiredEnv('CLINICA_DB_PASSWORD');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $MySQLiconn = new mysqli(getenv('CLINICA_DB_HOST') ?: 'localhost',
        $user, $password, getenv('CLINICA_DB_NAME') ?: 'dbtest', 3306);
    $MySQLiconn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit("No se pudo conectar a MySQL. Revisa la configuración local.\n");
}
unset($user, $password);

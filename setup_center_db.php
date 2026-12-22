<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/Db.php';
$admin = requiredEnv('CLINICA_ADMIN_USER');
$secret = requiredEnv('CLINICA_ADMIN_PASSWORD');
if (strlen($secret) > 72 || strlen($secret) < 12) {
    fwrite(STDERR, "Usa de 12 a 72 bytes para la clave de la aplicación.\n");
    exit(1);
}

// Crear tabla PACIENTES
$sqlPacientes = "CREATE TABLE IF NOT EXISTS pacientes (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    observaciones TEXT
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;";

if ($MySQLiconn->query($sqlPacientes) === TRUE) {
    echo "Tabla 'pacientes' creada o verificada correctamente.\n";
} else {
    echo "Error creando tabla pacientes: " . $MySQLiconn->error . "\n";
}

// Crear tabla ESPECIALISTAS
$sqlEspecialistas = "CREATE TABLE IF NOT EXISTS especialistas (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    especialidad VARCHAR(50) NOT NULL,
    telefono VARCHAR(20) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;";

if ($MySQLiconn->query($sqlEspecialistas) === TRUE) {
    echo "Tabla 'especialistas' creada o verificada correctamente.\n";
} else {
    echo "Error creando tabla especialistas: " . $MySQLiconn->error . "\n";
}

// Crear tabla USUARIOS
$sqlUsuarios = "CREATE TABLE IF NOT EXISTS usuarios (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;";

$MySQLiconn->query($sqlUsuarios);
$hash = password_hash($secret, PASSWORD_BCRYPT);
$stmt = $MySQLiconn->prepare(
    "INSERT INTO usuarios (usuario, password) VALUES (?, ?) ON DUPLICATE KEY UPDATE password = ?"
);
$stmt->bind_param('sss', $admin, $hash, $hash);
$stmt->execute();
echo "Cuenta creada o contraseña actualizada.\n";

<?php
require_once __DIR__ . '/../vendor/autoload.php';

function getConnection() {
    static $pdo = null;
    if ($pdo === null) {
        $host = getenv('MYSQL_HOST') ?? '';
        $db   = getenv('MYSQL_DATABASE') ?? '';
        $user = getenv('MYSQL_USER') ?? '';
        $pass = getenv('MYSQL_PASSWORD') ?? '';

        $dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";

        try {
            $pdo = new PDO($dsn, $user, $pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            die("Error de conexión: " . $e->getMessage());
        }
    }
    return $pdo;
}

function insertarUsuario($email, $apellido, $nombre, $fechaNacimiento, $passhash, $estado, $token) {
    $conn = getConnection();

    $sql = "INSERT INTO usuarios (email, apellido, nombre, fecha_nac, passhash, id_estado, activacion_token)
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    return $stmt->execute([
        $email,
        $apellido,
        $nombre,
        $fechaNacimiento,
        $passhash,
        $estado,
        $token
    ]);
}

function usuarioExiste($email) {
    $pdo = getConnection();
    $stmt = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch() !== false;
}

function obtenerUsuarioPorEmail($email) {
    $pdo = getConnection();
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function obtenerUsuarioPorToken($token) {
    $pdo = getConnection();
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE activacion_token = ?");
    $stmt->execute([$token]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function activarUsuario($token) {
    $pdo = getConnection();
    $stmt = $pdo->prepare("UPDATE usuarios SET id_estado = 1, activacion_token = NULL WHERE activacion_token = ?");
    return $stmt->execute([$token]);
}

function actualizarPassword($email, $nuevoHash) {
    $pdo = getConnection();
    $stmt = $pdo->prepare("UPDATE usuarios SET passhash = ? WHERE email = ?");
    return $stmt->execute([$nuevoHash, $email]);
}

function generateSecurePassword($length = 12) {
    $upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $lower = 'abcdefghijklmnopqrstuvwxyz';
    $numbers = '0123456789';
    $special = '!@#$%^&*()-_=+';

    $all = $upper . $lower . $numbers . $special;
    $password = '';
    $password .= $upper[random_int(0, strlen($upper)-1)];
    $password .= $lower[random_int(0, strlen($lower)-1)];
    $password .= $numbers[random_int(0, strlen($numbers)-1)];
    $password .= $special[random_int(0, strlen($special)-1)];

    for ($i = 4; $i < $length; $i++) {
        $password .= $all[random_int(0, strlen($all)-1)];
    }

    return str_shuffle($password);
}

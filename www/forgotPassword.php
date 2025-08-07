<?php
require_once __DIR__ . '/../models/mailer.php';
require_once __DIR__ . '/../models/funciones.php'; // Aquí está tu función getConnection()

$message = "";
$messageClass = "";

function generateToken($length = 40) {
    return bin2hex(random_bytes($length));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    try {
        $conn = getConnection();

        // Buscar usuario por email
        $stmt = $conn->prepare("SELECT nombre, apellido FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $token = generateToken(20);
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);

            // Guardar el token en la base de datos
            $stmt = $conn->prepare("INSERT INTO reset_tokens (email, token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$email, $token, $expiresAt]);

            $fromEmail = getenv('MAIL_FROM_EMAIL') ?: '';
            $fromPassword = getenv('MAIL_FROM_PASS') ?: '';

            if (!$fromEmail || !$fromPassword) {
                $message = "No están configuradas las credenciales de email.";
                $messageClass = "danger";
            } else {
                $resetLink = "http://localhost:1992/resetPassword.php?email=" . urlencode($email) . "&token=$token";

                $body = "<html><body>
                <p>Hola <b>{$user['nombre']} {$user['apellido']}</b>,</p>
                <p>Recibimos una solicitud para recuperar tu contraseña.</p>
                <p>Para crear una nueva contraseña, haz clic en este enlace:</p>
                <p><a href='$resetLink'>$resetLink</a></p>
                <p>Este enlace expirará en 4 horas.</p>
                </body></html>";

                $subject = "Recuperar tu contraseña";

                $sent = enviarMail($email, $body, $subject, '', $fromEmail, $fromPassword);

                if ($sent === true) {
                    $message = "Se enviaron las instrucciones a tu correo.";
                    $messageClass = "success";
                } else {
                    $message = "No se pudo enviar el correo: $sent";
                    $messageClass = "danger";
                }
            }
        } else {
            $message = "El correo ingresado no está registrado.";
            $messageClass = "warning";
        }

    } catch (PDOException $e) {
        $message = "Error en la base de datos: " . $e->getMessage();
        $messageClass = "danger";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Recuperar Contraseña</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <h2 class="mb-4 text-center">Recuperar Contraseña</h2>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= $messageClass ?> text-center" role="alert">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="border p-4 bg-white shadow rounded">
                <div class="mb-3">
                    <label class="form-label">Correo electrónico</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Enviar instrucciones</button>
            </form>

            <div class="mt-3 text-center">
                <a href="/controllers/index.php" class="btn btn-link">Volver al inicio</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>

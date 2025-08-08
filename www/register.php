<?php
session_start();
require_once __DIR__ . '/../models/funciones.php';
require_once __DIR__ . '/../models/mailer.php';

$message = '';
$messageType = 'danger';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $name = trim($_POST['name']);
    $lastname = trim($_POST['lastname']);
    $birthdate = trim($_POST['birthdate']);

    $birthTimestamp = strtotime($birthdate);
    $todayTimestamp = strtotime(date('Y-m-d'));
    $minBirthTimestamp = strtotime('1900-01-01');

    if ($birthTimestamp === false) {
        $message = "La fecha de nacimiento no es válida.";
    } elseif ($birthTimestamp > $todayTimestamp) {
        $message = "La fecha de nacimiento no puede ser en el futuro.";
    } elseif ($birthTimestamp < $minBirthTimestamp) {
        $message = "La fecha de nacimiento debe ser posterior al 1 de enero de 1900.";
    }

    if (empty($message)) {
        $password = generateSecurePassword();
        $hashPassword = password_hash($password, PASSWORD_DEFAULT);
        $status = 0;
        $activationToken = bin2hex(random_bytes(16));
//        echo $activationToken;
        if (usuarioExiste($email)) {
            $message = "El usuario ya está registrado.";
        } else {
            $registrado = insertarUsuario($email, $lastname, $name, $birthdate, $hashPassword, $status, $activationToken);

            if (!$registrado) {
                $message = "Error al registrar usuario en la base de datos.";
            } else {
                $fromEmail = getenv('MAIL_FROM_EMAIL');
                $fromPassword = getenv('MAIL_FROM_PASS');

                if (!$fromEmail || !$fromPassword) {
                    $message = "No están configuradas las variables de entorno necesarias.";
                } else {
                    $baseUrl = getenv('URL_PHP_APACHE').'/activate.php';
                    $queryString = http_build_query([
                        'email' => $email,
                        'token' => $activationToken
                    ]);
                    $activationLink = $baseUrl . '?' . $queryString;

                    $body = "<html><body>
                        <p>Hola <b>$name $lastname</b>,</p>
                        <p>Gracias por registrarte.</p>
                        <p>Tu contraseña provisoria es:</p>
                        <h2>$password</h2>
                        <p>Para activar tu cuenta, haz clic en el siguiente botón:</p>
                        <p><a href='$activationLink' style='padding:10px 20px; background:#007BFF; color:#fff; text-decoration:none; border-radius:4px;'>Activar Cuenta</a></p>
                        <p>Si no solicitaste este registro, puedes ignorar este mensaje.</p>
                        </body></html>";

                    $subject = "Activación de cuenta";
                    $sent = enviarMail($email, $body, $subject, '', $fromEmail, $fromPassword);

                    if ($sent === true) {
                        $_SESSION['user_email'] = $email;
                        $_SESSION['user_name'] = $name;
                        $_SESSION['user_lastname'] = $lastname;
                        $message = "Registro exitoso. Revisa tu correo para activar tu cuenta.";
                        $messageType = 'success';
                    } else {
                        $message = "No se pudo enviar el correo: $sent";
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Registro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <h2 class="mb-4 text-center">Formulario de Registro</h2>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= htmlspecialchars($messageType) ?> text-center" role="alert">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form action="./register.php" method="POST" class="border p-4 bg-white shadow rounded">
                <div class="mb-3">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="name" class="form-control" required />
                </div>

                <div class="mb-3">
                    <label class="form-label">Apellido</label>
                    <input type="text" name="lastname" class="form-control" required />
                </div>

                <div class="mb-3">
                    <label class="form-label">Correo electrónico</label>
                    <input type="email" name="email" class="form-control" required />
                </div>

                <div class="mb-3">
                    <label class="form-label">Fecha de nacimiento</label>
                    <input type="date" name="birthdate" class="form-control" required />
                </div>

                <button type="submit" class="btn btn-primary w-100">Registrar</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
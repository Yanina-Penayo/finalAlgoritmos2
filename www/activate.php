<?php
require_once '../models/funciones.php';
session_start();

$message = '';
$messageType = '';
$formStep = '';
$email = '';
$token = $_GET['token'] ?? '';
//echo 'Email recibido: ' . $_GET['email'] . '<br>';
//echo 'Token recibido: ' . $_GET['token'] . '<br>';


if (!$token) {
    $message = "Error: Falta el parámetro 'token' en la URL.";
    $messageType = 'danger';
} else {
    $token = trim($token);
    $usuario = obtenerUsuarioPorToken($token);

    if ($usuario) {
        $email = $usuario['email'];

        if ($usuario['id_estado'] == 1) {
            $message = "Tu cuenta ya estaba activada. Puedes cambiar tu contraseña provisoria.";
            $messageType = 'info';
            $formStep = 'changePassword';
        } else {
            activarUsuario($token);
            $message = "Cuenta activada correctamente. Por favor, cambia tu contraseña.";
            $messageType = 'success';
            $formStep = 'changePassword';
        }
    } else {
        $message = "El enlace de activación no es válido o ya expiró.";
        $messageType = 'danger';
    }
}

// Cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['current_password'])) {
    $email = trim($_POST['email']);
    $currentPassword = trim($_POST['current_password']);
    $newPassword = trim($_POST['new_password']);
    $confirmPassword = trim($_POST['confirm_password']);

    $errors = [];

    if (strlen($newPassword) < 14) {
        $errors[] = "La contraseña debe tener al menos 14 caracteres.";
    }
    if (!preg_match('/[A-Z]/', $newPassword)) {
        $errors[] = "Debe contener al menos una letra mayúscula.";
    }
    if (!preg_match('/[a-z]/', $newPassword)) {
        $errors[] = "Debe contener al menos una letra minúscula.";
    }
    if (!preg_match('/[0-9]/', $newPassword)) {
        $errors[] = "Debe contener al menos un número.";
    }
    if (!preg_match('/[\W_]/', $newPassword)) {
        $errors[] = "Debe contener al menos un carácter especial.";
    }
    if ($newPassword !== $confirmPassword) {
        $errors[] = "Las contraseñas no coinciden.";
    }

    $usuario = obtenerUsuarioPorEmail($email);
    if (!$usuario) {
        $errors[] = "Usuario no encontrado.";
    } elseif (!password_verify($currentPassword, $usuario['passhash'])) {
        $errors[] = "La contraseña actual no es correcta.";
    }

    if ($errors) {
        $message = implode("<br>", $errors);
        $messageType = 'danger';
        $formStep = 'changePassword';
    } else {
        $nuevoHash = password_hash($newPassword, PASSWORD_DEFAULT);
        if (actualizarPassword($email, $nuevoHash)) {
            $message = "Contraseña cambiada correctamente. Redirigiendo al inicio de sesión...";
            $messageType = 'success';
            $formStep = '';
            echo "<meta http-equiv='refresh' content='2;url=index.php'>";
        } else {
            $message = "Hubo un error al actualizar la contraseña.";
            $messageType = 'danger';
            $formStep = 'changePassword';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Activación de Cuenta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        .toggle-password-btn {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #0d6efd;
            font-size: 0.9rem;
            padding: 0;
            cursor: pointer;
        }
    </style>
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= htmlspecialchars($messageType) ?>" role="alert">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <?php if ($formStep === 'changePassword'): ?>
                <div class="card shadow">
                    <div class="card-body">
                        <h4 class="card-title mb-3 text-center">Cambiar Contraseña Provisoria</h4>

                        <?php if (!empty($messageType) && $messageType === 'danger'): ?>
                            <div class="password-errors">
                                <?= $message ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" novalidate>
                            <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">

                            <div class="mb-3 input-password-wrapper">
                                <label class="form-label">Contraseña Provisoria</label>
                                <input type="password" name="current_password" class="form-control" required id="currentPassword">
                                <span toggle="#currentPassword" class="toggle-password">Ver</span>
                            </div>

                            <div class="mb-3 input-password-wrapper">
                                <label class="form-label">Nueva Contraseña</label>
                                <input type="password" name="new_password" class="form-control" required id="newPassword">
                                <span toggle="#newPassword" class="toggle-password">Ver</span>
                            </div>

                            <div class="mb-3 input-password-wrapper">
                                <label class="form-label">Confirmar Nueva Contraseña</label>
                                <input type="password" name="confirm_password" class="form-control" required id="confirmPassword">
                                <span toggle="#confirmPassword" class="toggle-password">Ver</span>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">Guardar Contraseña</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center mt-3">
                    <a href="../controllers/index.php" class="btn btn-primary">Iniciar sesión</a>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const passwordInput = document.getElementById('password');
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        this.textContent = 'Ocultar';
    } else {
        passwordInput.type = 'password';
        this.textContent = 'Mostrar';
    }
});
</script>
</body>
</html>

<?php
session_start();
require_once __DIR__ . '/../models/funciones.php';


$message = "";
$messageClass = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Correo no válido.";
        $messageClass = "warning";
    } else {
        $usuario = obtenerUsuarioPorEmail($email);

        if ($usuario) {
            if (password_verify($password, $usuario['passhash'])) {
                $_SESSION['user_id'] = $usuario['id_usuario'];
                $_SESSION['user_email'] = $usuario['email'];
                $_SESSION['nombre'] = $usuario['nombre'];
                $_SESSION['apellido'] = $usuario['apellido'];
                $_SESSION['estado'] = $usuario['id_estado'];

                header("Location: searchRadio.php");
                exit();
            } else {
                $message = "Contraseña incorrecta.";
                $messageClass = "danger";
            }
        } else {
            $message = "El usuario no existe.";
            $messageClass = "warning";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Iniciar sesión</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="card-title mb-4 text-center">Iniciar Sesión</h2>

                    <?php if (!empty($message)): ?>
                        <div class="alert alert-<?= htmlspecialchars($messageClass) ?> text-center">
                            <?= htmlspecialchars($message) ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST" class="border p-3 bg-white rounded">
                        <div class="mb-3">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" name="email" id="email" required>
                        </div>
                        <div class="mb-3 position-relative">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" name="password" id="password" required>
                            <button type="button" class="toggle-password-btn" id="togglePassword">Mostrar</button>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Ingresar</button>
                    </form>

                    <div class="mt-3 text-center">
                        <a href="register.php" class="btn btn-link">Registrarse</a> |
                        <a href="forgotPassword.php" class="btn btn-link">¿Olvidaste tu contraseña?</a>
                    </div>
                </div>
            </div>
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

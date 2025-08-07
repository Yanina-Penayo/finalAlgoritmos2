<?php 
require_once __DIR__ . '/../models/funciones.php';

$message = "";
$messageClass = "";

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $email = $_GET['email'] ?? '';
    $token = $_GET['token'] ?? '';

    if (empty($email) || empty($token)) {
        $message = "Link inválido.";
        $messageClass = "danger";
    } else {
        $pdo = getConnection();
        $stmt = $pdo->prepare("SELECT * FROM reset_tokens WHERE email = ? AND token = ? AND expires_at >= NOW()");
        $stmt->execute([$email, $token]);
        $tokenData = $stmt->fetch();

        if ($tokenData) {
            $tokenValid = true;
        } else {
            $message = "El enlace es inválido o ha expirado.";
            $messageClass = "danger";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $token = $_POST['token'] ?? '';
    $newPassword = $_POST['newPassword'] ?? '';
    $repeatPassword = $_POST['repeatPassword'] ?? '';
    $pdo = getConnection();
    $stmt = $pdo->prepare("SELECT * FROM reset_tokens WHERE email = ? AND token = ? AND expires_at >= NOW()");
    $stmt->execute([$email, $token]);
    $tokenData = $stmt->fetch();

    if ($tokenData) {
        if ($newPassword !== $repeatPassword) {
            $message = "Las contraseñas no coinciden.";
            $messageClass = "warning";
        } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{14,}$/', $newPassword)) {
            $message = "La contraseña debe tener al menos 14 caracteres, incluyendo mayúsculas, minúsculas, números y símbolos.";
            $messageClass = "warning";
        } else {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE usuarios SET passhash = ? WHERE email = ?");
            $update->execute([$hashedPassword, $email]);

            // Borra el token
            $pdo->prepare("DELETE FROM reset_tokens WHERE email = ?")->execute([$email]);

            $message = "✅ Contraseña actualizada correctamente. Ahora puedes iniciar sesión.";
            $messageClass = "success";
            $tokenValid = false;
        }
    } else {
        $message = "El enlace es inválido o ha expirado.";
        $messageClass = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Restablecer Contraseña</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        .password-wrapper {
            position: relative;
        }
        .toggle-password {
            position: absolute;
            top: 50%;
            right: 5px;              
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #0d6efd;           /
            cursor: pointer;
            font-size: 0.75rem;       
            padding: 0 5px;           
            line-height: 1;           
            width: 60px;              
            text-align: center;
        }      
        .toggle-password:focus {
            outline: none;
            text-decoration: underline;
        }
    </style>

</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">

            <h2 class="mb-4 text-center">Restablecer Contraseña</h2>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= htmlspecialchars($messageClass) ?> text-center" role="alert">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <?php if (isset($tokenValid) && $tokenValid): ?>
            <form action="" method="POST" class="border p-4 bg-white shadow rounded" novalidate>
                <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <div class="mb-3 password-wrapper">
                    <label for="newPassword" class="form-label">Nueva Contraseña</label>
                    <input type="password" id="newPassword" name="newPassword" class="form-control" required aria-describedby="passwordHelp">
                    <button type="button" class="toggle-password" aria-label="Mostrar contraseña" onclick="togglePasswordVisibility('newPassword', this)">Mostrar</button>
                </div>

                <div class="mb-3 password-wrapper">
                    <label for="repeatPassword" class="form-label">Repetir Contraseña</label>
                    <input type="password" id="repeatPassword" name="repeatPassword" class="form-control" required>
                    <button type="button" class="toggle-password" aria-label="Mostrar contraseña" onclick="togglePasswordVisibility('repeatPassword', this)">Mostrar</button>
                </div>


                <div id="passwordHelp" class="password-requirements">
                    <ul class="password-rules text-muted small mt-2">
                        <li>Al menos 14 caracteres</li>
                        <li>Una letra mayúscula</li>
                        <li>Una letra minúscula</li>
                        <li>Un número</li>
                        <li>Un carácter especial</li>
                    </ul>
                </div>

                <button type="submit" class="btn btn-primary w-100">Guardar nueva contraseña</button>
            </form>
            <?php endif; ?>

            <div class="mt-3 text-center">
                <a href="index.php" class="btn btn-link">Volver al inicio</a>
            </div>

        </div>
    </div>
</div>

<script>
function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = 'Ocultar';
        btn.setAttribute('aria-label', 'Ocultar contraseña');
    } else {
        input.type = 'password';
        btn.textContent = 'Mostrar';
        btn.setAttribute('aria-label', 'Mostrar contraseña');
    }
}
</script>
</body>
</html>

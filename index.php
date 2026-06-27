<?php
session_start();

if (isset($_SESSION["id_usuario"])) {
    header("Location: dashboard.php");
    exit;
}

$error = $_GET["error"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - Hotel Sumaq</title>
    <link rel="stylesheet" href="public/css/estilos.css">
</head>
<body class="login-body">

    <div class="login-container">

        <div class="login-card">

            <div class="login-logo">
                <h1>Hotel Sumaq</h1>
                <p>Sistema de Gestión Hotelera</p>
            </div>

            <?php if ($error == "credenciales"): ?>
                <div class="alerta-error">
                    Usuario o contraseña incorrectos.
                </div>
            <?php endif; ?>

            <?php if ($error == "campos"): ?>
                <div class="alerta-error">
                    Complete todos los campos.
                </div>
            <?php endif; ?>

            <form action="app/controllers/AuthController.php" method="POST">

                <label>Usuario</label>
                <input type="text" name="usuario" placeholder="Ingrese su usuario">

                <label>Contraseña</label>
                <input type="password" name="clave" placeholder="Ingrese su contraseña">

                <button type="submit">
                    Iniciar sesión
                </button>

            </form>

            <div class="usuarios-prueba">
                <p><strong>Admin:</strong> admin / 1234</p>
                <p><strong>Recepción:</strong> recep / 1234</p>
            </div>

        </div>

    </div>

</body>
</html>
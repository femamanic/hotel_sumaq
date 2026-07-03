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

    <main class="login-wrapper">

        <section class="login-brand">

            <div class="brand-logo">
                <div class="brand-icon">▌▌</div>

                <div>
                    <span>HOTEL</span>
                    <h1>SUMAQ</h1>
                </div>
            </div>

            <h2>Sistema de Gestión Hotelera</h2>

            <p>
                Plataforma interna para administrar clientes, habitaciones,
                reservas, pagos, empleados y reportes del hotel.
            </p>

            <div class="brand-info">
                <span>Gestión segura</span>
                <span>Acceso por roles</span>
                <span>Administración hotelera</span>
            </div>

        </section>

        <section class="login-card">

            <div class="login-logo">
                <h1>Iniciar sesión</h1>
                <p>Ingrese sus credenciales para acceder al sistema</p>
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

            <form action="app/controllers/AuthController.php" method="POST" class="login-form">

                <div class="campo-login">
                    <label for="usuario">Usuario</label>
                    <input 
                        type="text" 
                        id="usuario"
                        name="usuario" 
                        placeholder="Ingrese su usuario"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="campo-login">
                    <label for="clave">Contraseña</label>
                    <input 
                        type="password" 
                        id="clave"
                        name="clave" 
                        placeholder="Ingrese su contraseña"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="btn-login">
                    Acceder al sistema
                </button>

            </form>

            <p class="login-nota">
                Acceso permitido solo para personal autorizado.
            </p>

        </section>

    </main>

    <script src="public/js/app.js"></script>

</body>
</html>
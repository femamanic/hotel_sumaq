<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

if ($_SESSION["rol"] !== "Administrador") {
    header("Location: dashboard.php");
    exit;
}

require_once "app/config/database.php";

$mensaje = $_GET["mensaje"] ?? "";

$rol = $_SESSION["rol"];
$nombreUsuario = $_SESSION["nombre"];

/* Obtener configuración actual del hotel */
$sql = "SELECT * FROM parametros_hotel WHERE id_parametro = 1";
$stmt = $pdo->query($sql);
$configuracion = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$configuracion) {
    die("No se encontró la configuración del hotel.");
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Configuración - Hotel Sumaq</title>
    <link rel="stylesheet" href="public/css/estilos.css">
</head>
<body>

<header class="topbar">

    <button class="menu-btn" onclick="toggleMenu()">☰</button>

    <h2>Configuración del Hotel</h2>

    <div class="usuario-info">
        <span><?php echo htmlspecialchars($nombreUsuario); ?></span>
        <small><?php echo htmlspecialchars($rol); ?></small>
    </div>

</header>

<aside id="sidebar" class="sidebar">

    <a href="dashboard.php">Inicio</a>
    <a href="clientes.php">Clientes</a>
    <a href="habitaciones.php">Habitaciones</a>
    <a href="reservas.php">Reservas</a>
    <a href="pagos.php">Pagos</a>
    <a href="reportes.php">Reportes</a>

    <?php if ($rol === "Administrador"): ?>
        <a href="empleados.php">Empleados</a>
        <a href="configuracion.php">Configuración</a>
    <?php endif; ?>

    <a href="logout.php" class="salir">Cerrar sesión</a>

</aside>

<main class="contenido">

    <h1>Configuración</h1>
    <p class="subtitulo">Parámetros generales utilizados por el sistema hotelero.</p>

    <?php if ($mensaje === "actualizado"): ?>
        <div class="alerta-exito">Configuración actualizada correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "error"): ?>
        <div class="alerta-error">No se pudo actualizar la configuración.</div>
    <?php endif; ?>

    <section class="panel">

        <h2>Datos generales del hotel</h2>

        <form action="app/controllers/ConfiguracionController.php" method="POST" class="form-grid">

            <input type="hidden" name="accion" value="actualizar">

            <div>
                <label>Nombre del hotel</label>
                <input type="text" name="nombre_hotel" required
                       value="<?php echo htmlspecialchars($configuracion["nombre_hotel"]); ?>">
            </div>

            <div>
                <label>Moneda</label>
                <select name="moneda" required>
                    <option value="PEN" <?php echo $configuracion["moneda"] === "PEN" ? "selected" : ""; ?>>
                        Sol peruano (PEN)
                    </option>

                    <option value="USD" <?php echo $configuracion["moneda"] === "USD" ? "selected" : ""; ?>>
                        Dólar estadounidense (USD)
                    </option>
                </select>
            </div>

            <div>
                <label>Impuesto (%)</label>
                <input type="number" name="impuesto" step="0.01" min="0" max="100" required
                       value="<?php echo htmlspecialchars($configuracion["impuesto"]); ?>">
            </div>

            <div>
                <label>Hora de check-in</label>
                <input type="time" name="hora_checkin" required
                       value="<?php echo substr($configuracion["hora_checkin"], 0, 5); ?>">
            </div>

            <div>
                <label>Hora de check-out</label>
                <input type="time" name="hora_checkout" required
                       value="<?php echo substr($configuracion["hora_checkout"], 0, 5); ?>">
            </div>

            <div class="campo-completo">
                <label>Política de cancelación</label>
                <textarea name="politica_cancelacion" rows="5" required><?php echo htmlspecialchars($configuracion["politica_cancelacion"]); ?></textarea>
            </div>

            <div class="form-boton">
                <button type="submit">Guardar configuración</button>
            </div>

        </form>

    </section>

    <section class="panel">

        <h2>Configuración actual</h2>

        <table>
            <thead>
                <tr>
                    <th>Parámetro</th>
                    <th>Valor</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>Nombre del hotel</td>
                    <td><?php echo htmlspecialchars($configuracion["nombre_hotel"]); ?></td>
                </tr>

                <tr>
                    <td>Moneda</td>
                    <td><?php echo htmlspecialchars($configuracion["moneda"]); ?></td>
                </tr>

                <tr>
                    <td>Impuesto</td>
                    <td><?php echo number_format($configuracion["impuesto"], 2); ?>%</td>
                </tr>

                <tr>
                    <td>Horario de check-in</td>
                    <td><?php echo htmlspecialchars($configuracion["hora_checkin"]); ?></td>
                </tr>

                <tr>
                    <td>Horario de check-out</td>
                    <td><?php echo htmlspecialchars($configuracion["hora_checkout"]); ?></td>
                </tr>

                <tr>
                    <td>Última actualización</td>
                    <td><?php echo htmlspecialchars($configuracion["fecha_actualizacion"]); ?></td>
                </tr>
            </tbody>
        </table>

    </section>

</main>

<script>
    function toggleMenu() {
        document.getElementById("sidebar").classList.toggle("mostrar");
    }
</script>

</body>
</html>
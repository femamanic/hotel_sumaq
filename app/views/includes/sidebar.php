<?php

$rol = $_SESSION["rol"] ?? "";

?>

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
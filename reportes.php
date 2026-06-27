<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

require_once "app/config/database.php";

$rol = $_SESSION["rol"];
$nombreUsuario = $_SESSION["nombre"];

/* Resumen general */
$totalClientes = $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();
$clientesActivos = $pdo->query("SELECT COUNT(*) FROM clientes WHERE estado = 'Activo'")->fetchColumn();

$totalHabitaciones = $pdo->query("SELECT COUNT(*) FROM habitaciones")->fetchColumn();
$habitacionesDisponibles = $pdo->query("SELECT COUNT(*) FROM habitaciones WHERE estado = 'Disponible'")->fetchColumn();
$habitacionesOcupadas = $pdo->query("SELECT COUNT(*) FROM habitaciones WHERE estado = 'Ocupada'")->fetchColumn();
$habitacionesReservadas = $pdo->query("SELECT COUNT(*) FROM habitaciones WHERE estado = 'Reservada'")->fetchColumn();
$habitacionesLimpieza = $pdo->query("SELECT COUNT(*) FROM habitaciones WHERE estado = 'Limpieza'")->fetchColumn();
$habitacionesMantenimiento = $pdo->query("SELECT COUNT(*) FROM habitaciones WHERE estado = 'Mantenimiento'")->fetchColumn();

$totalReservas = $pdo->query("SELECT COUNT(*) FROM reservas")->fetchColumn();
$reservasActivas = $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado IN ('Reservada', 'Check-in')")->fetchColumn();
$reservasFinalizadas = $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado = 'Finalizada'")->fetchColumn();
$reservasCanceladas = $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado = 'Cancelada'")->fetchColumn();

$totalPagos = $pdo->query("SELECT COUNT(*) FROM pagos")->fetchColumn();
$ingresosTotales = $pdo->query("SELECT IFNULL(SUM(monto_final), 0) FROM pagos WHERE estado = 'Pagado'")->fetchColumn();
$pagosPendientes = $pdo->query("SELECT COUNT(*) FROM pagos WHERE estado = 'Pendiente'")->fetchColumn();
$pagosReembolsados = $pdo->query("SELECT COUNT(*) FROM pagos WHERE estado = 'Reembolsado'")->fetchColumn();

/* Últimas reservas */
$sqlUltimasReservas = "SELECT 
                            r.id_reserva,
                            r.fecha_ingreso,
                            r.fecha_salida,
                            r.estado,
                            c.nombre,
                            c.apellido,
                            h.numero,
                            h.tipo
                       FROM reservas r
                       INNER JOIN clientes c ON r.id_cliente = c.id_cliente
                       INNER JOIN habitaciones h ON r.id_habitacion = h.id_habitacion
                       ORDER BY r.id_reserva DESC
                       LIMIT 5";

$ultimasReservas = $pdo->query($sqlUltimasReservas)->fetchAll(PDO::FETCH_ASSOC);

/* Últimos pagos */
$sqlUltimosPagos = "SELECT 
                        p.id_pago,
                        p.monto_final,
                        p.metodo_pago,
                        p.estado,
                        p.fecha_pago,
                        c.nombre,
                        c.apellido,
                        b.numero_boleta
                    FROM pagos p
                    INNER JOIN reservas r ON p.id_reserva = r.id_reserva
                    INNER JOIN clientes c ON r.id_cliente = c.id_cliente
                    LEFT JOIN boletas b ON p.id_pago = b.id_pago
                    ORDER BY p.id_pago DESC
                    LIMIT 5";

$ultimosPagos = $pdo->query($sqlUltimosPagos)->fetchAll(PDO::FETCH_ASSOC);

/* Mantenimientos recientes */
$sqlMantenimientos = "SELECT 
                            m.id_mantenimiento,
                            m.descripcion,
                            m.fecha_programada,
                            m.estado,
                            h.numero
                      FROM mantenimientos m
                      INNER JOIN habitaciones h ON m.id_habitacion = h.id_habitacion
                      ORDER BY m.id_mantenimiento DESC
                      LIMIT 5";

$mantenimientos = $pdo->query($sqlMantenimientos)->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes - Hotel Sumaq</title>
    <link rel="stylesheet" href="public/css/estilos.css">
</head>
<body>

<header class="topbar">

    <button class="menu-btn" onclick="toggleMenu()">☰</button>

    <h2>Reportes del Sistema</h2>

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

    <h1>Reportes</h1>
    <p class="subtitulo">Indicadores generales de clientes, habitaciones, reservas, pagos y mantenimiento.</p>

    <section class="cards">

        <div class="card">
            <h3>Clientes</h3>
            <p><?php echo $totalClientes; ?></p>
        </div>

        <div class="card">
            <h3>Clientes Activos</h3>
            <p><?php echo $clientesActivos; ?></p>
        </div>

        <div class="card">
            <h3>Habitaciones</h3>
            <p><?php echo $totalHabitaciones; ?></p>
        </div>

        <div class="card">
            <h3>Reservas Activas</h3>
            <p><?php echo $reservasActivas; ?></p>
        </div>

        <div class="card">
            <h3>Pagos Registrados</h3>
            <p><?php echo $totalPagos; ?></p>
        </div>

        <div class="card">
            <h3>Ingresos Totales</h3>
            <p>S/ <?php echo number_format($ingresosTotales, 2); ?></p>
        </div>

    </section>

    <section class="panel">

        <h2>Estado de Habitaciones</h2>

        <table>
            <thead>
                <tr>
                    <th>Estado</th>
                    <th>Cantidad</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>Disponible</td>
                    <td><?php echo $habitacionesDisponibles; ?></td>
                </tr>

                <tr>
                    <td>Ocupada</td>
                    <td><?php echo $habitacionesOcupadas; ?></td>
                </tr>

                <tr>
                    <td>Reservada</td>
                    <td><?php echo $habitacionesReservadas; ?></td>
                </tr>

                <tr>
                    <td>Limpieza</td>
                    <td><?php echo $habitacionesLimpieza; ?></td>
                </tr>

                <tr>
                    <td>Mantenimiento</td>
                    <td><?php echo $habitacionesMantenimiento; ?></td>
                </tr>
            </tbody>
        </table>

    </section>

    <section class="panel">

        <h2>Resumen de Reservas</h2>

        <table>
            <thead>
                <tr>
                    <th>Tipo</th>
                    <th>Cantidad</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>Total de reservas</td>
                    <td><?php echo $totalReservas; ?></td>
                </tr>

                <tr>
                    <td>Reservas activas</td>
                    <td><?php echo $reservasActivas; ?></td>
                </tr>

                <tr>
                    <td>Reservas finalizadas</td>
                    <td><?php echo $reservasFinalizadas; ?></td>
                </tr>

                <tr>
                    <td>Reservas canceladas</td>
                    <td><?php echo $reservasCanceladas; ?></td>
                </tr>
            </tbody>
        </table>

    </section>

    <section class="panel">

        <h2>Resumen de Pagos</h2>

        <table>
            <thead>
                <tr>
                    <th>Indicador</th>
                    <th>Resultado</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>Ingresos pagados</td>
                    <td>S/ <?php echo number_format($ingresosTotales, 2); ?></td>
                </tr>

                <tr>
                    <td>Pagos pendientes</td>
                    <td><?php echo $pagosPendientes; ?></td>
                </tr>

                <tr>
                    <td>Pagos reembolsados</td>
                    <td><?php echo $pagosReembolsados; ?></td>
                </tr>
            </tbody>
        </table>

    </section>

    <section class="panel">

        <h2>Últimas Reservas</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Habitación</th>
                    <th>Ingreso</th>
                    <th>Salida</th>
                    <th>Estado</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($ultimasReservas) > 0): ?>

                <?php foreach ($ultimasReservas as $reserva): ?>

                    <?php
                        if ($reserva["estado"] === "Reservada") {
                            $claseEstado = "reservada";
                        } elseif ($reserva["estado"] === "Check-in") {
                            $claseEstado = "checkin";
                        } elseif ($reserva["estado"] === "Finalizada") {
                            $claseEstado = "finalizada";
                        } else {
                            $claseEstado = "cancelada";
                        }
                    ?>

                    <tr>
                        <td><?php echo $reserva["id_reserva"]; ?></td>

                        <td>
                            <?php echo htmlspecialchars($reserva["nombre"] . " " . $reserva["apellido"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($reserva["numero"] . " - " . $reserva["tipo"]); ?>
                        </td>

                        <td><?php echo htmlspecialchars($reserva["fecha_ingreso"]); ?></td>

                        <td><?php echo htmlspecialchars($reserva["fecha_salida"]); ?></td>

                        <td>
                            <span class="estado <?php echo $claseEstado; ?>">
                                <?php echo htmlspecialchars($reserva["estado"]); ?>
                            </span>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="texto-centro">
                        No hay reservas registradas.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </section>

    <section class="panel">

        <h2>Últimos Pagos</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Boleta</th>
                    <th>Cliente</th>
                    <th>Monto</th>
                    <th>Método</th>
                    <th>Estado</th>
                    <th>Fecha</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($ultimosPagos) > 0): ?>

                <?php foreach ($ultimosPagos as $pago): ?>

                    <?php
                        if ($pago["estado"] === "Pagado") {
                            $clasePago = "pagado";
                        } elseif ($pago["estado"] === "Pendiente") {
                            $clasePago = "pendiente";
                        } else {
                            $clasePago = "reembolsado";
                        }
                    ?>

                    <tr>
                        <td><?php echo $pago["id_pago"]; ?></td>

                        <td>
                            <?php echo htmlspecialchars($pago["numero_boleta"] ?? "Sin boleta"); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($pago["nombre"] . " " . $pago["apellido"]); ?>
                        </td>

                        <td>S/ <?php echo number_format($pago["monto_final"], 2); ?></td>

                        <td><?php echo htmlspecialchars($pago["metodo_pago"]); ?></td>

                        <td>
                            <span class="estado <?php echo $clasePago; ?>">
                                <?php echo htmlspecialchars($pago["estado"]); ?>
                            </span>
                        </td>

                        <td><?php echo htmlspecialchars($pago["fecha_pago"]); ?></td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7" class="texto-centro">
                        No hay pagos registrados.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </section>

    <section class="panel">

        <h2>Mantenimientos Recientes</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Habitación</th>
                    <th>Descripción</th>
                    <th>Fecha Programada</th>
                    <th>Estado</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($mantenimientos) > 0): ?>

                <?php foreach ($mantenimientos as $mantenimiento): ?>

                    <tr>
                        <td><?php echo $mantenimiento["id_mantenimiento"]; ?></td>

                        <td><?php echo htmlspecialchars($mantenimiento["numero"]); ?></td>

                        <td><?php echo htmlspecialchars($mantenimiento["descripcion"]); ?></td>

                        <td><?php echo htmlspecialchars($mantenimiento["fecha_programada"]); ?></td>

                        <td>
                            <span class="estado pendiente">
                                <?php echo htmlspecialchars($mantenimiento["estado"]); ?>
                            </span>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5" class="texto-centro">
                        No hay mantenimientos registrados.
                    </td>
                </tr>

            <?php endif; ?>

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
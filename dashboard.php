<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

require_once "app/config/database.php";

$tituloPagina = "Dashboard";

$totalClientes = $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();
$totalHabitaciones = $pdo->query("SELECT COUNT(*) FROM habitaciones")->fetchColumn();
$habitacionesDisponibles = $pdo->query("SELECT COUNT(*) FROM habitaciones WHERE estado = 'Disponible'")->fetchColumn();
$habitacionesOcupadas = $pdo->query("SELECT COUNT(*) FROM habitaciones WHERE estado = 'Ocupada'")->fetchColumn();
$totalReservas = $pdo->query("SELECT COUNT(*) FROM reservas")->fetchColumn();
$reservasActivas = $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado IN ('Reservada', 'Check-in')")->fetchColumn();
$pagosPendientes = $pdo->query("SELECT COUNT(*) FROM pagos WHERE estado = 'Pendiente'")->fetchColumn();
$totalIngresos = $pdo->query("SELECT IFNULL(SUM(monto_final), 0) FROM pagos WHERE estado = 'Pagado'")->fetchColumn();

$ultimasReservas = $pdo->query("
    SELECT 
        r.id_reserva,
        c.nombre,
        c.apellido,
        h.numero,
        r.fecha_ingreso,
        r.fecha_salida,
        r.estado
    FROM reservas r
    INNER JOIN clientes c ON r.id_cliente = c.id_cliente
    INNER JOIN habitaciones h ON r.id_habitacion = h.id_habitacion
    ORDER BY r.id_reserva DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

require_once "app/views/includes/header.php";
require_once "app/views/includes/sidebar.php";

?>

<main class="contenido">

    <section class="dashboard-hero">

        <div>
            <h1>Resumen del día</h1>
            <p class="subtitulo">Panel general de operaciones del Hotel Sumaq.</p>
        </div>

        <div class="dashboard-fecha">
            <span>Fecha actual</span>
            <strong><?php echo date("d/m/Y"); ?></strong>
        </div>

    </section>

    <section class="dashboard-cards">

        <div class="metric-card">
            <div class="metric-icon">👥</div>
            <div>
                <h3>Clientes</h3>
                <p><?php echo $totalClientes; ?></p>
                <small>Huéspedes registrados</small>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-icon">🛏️</div>
            <div>
                <h3>Habitaciones</h3>
                <p><?php echo $totalHabitaciones; ?></p>
                <small>Total registradas</small>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-icon disponible">✓</div>
            <div>
                <h3>Disponibles</h3>
                <p><?php echo $habitacionesDisponibles; ?></p>
                <small>Listas para reservar</small>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-icon ocupada">●</div>
            <div>
                <h3>Ocupadas</h3>
                <p><?php echo $habitacionesOcupadas; ?></p>
                <small>En uso actualmente</small>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-icon">📋</div>
            <div>
                <h3>Reservas</h3>
                <p><?php echo $totalReservas; ?></p>
                <small>Reservas registradas</small>
            </div>
        </div>

        <div class="metric-card ingreso">
            <div class="metric-icon">S/</div>
            <div>
                <h3>Ingresos</h3>
                <p>S/ <?php echo number_format($totalIngresos, 2); ?></p>
                <small>Pagos confirmados</small>
            </div>
        </div>

    </section>

    <section class="dashboard-grid">

        <div class="panel">

            <div class="panel-header">
                <div>
                    <h2>Estado operativo</h2>
                    <p>Resumen de módulos principales del sistema.</p>
                </div>
            </div>

            <div class="tabla-responsive">

                <table>
                    <thead>
                        <tr>
                            <th>Módulo</th>
                            <th>Estado</th>
                            <th>Descripción</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td>Clientes</td>
                            <td><span class="estado activo">Activo</span></td>
                            <td>Registro y consulta de huéspedes.</td>
                        </tr>

                        <tr>
                            <td>Habitaciones</td>
                            <td><span class="estado activo">Activo</span></td>
                            <td>Control de disponibilidad, limpieza y mantenimiento.</td>
                        </tr>

                        <tr>
                            <td>Reservas</td>
                            <td><span class="estado activo">Activo</span></td>
                            <td>Registro de reservas, check-in y finalización.</td>
                        </tr>

                        <tr>
                            <td>Pagos</td>
                            <td><span class="estado activo">Activo</span></td>
                            <td>Registro de pagos, descuentos, boletas y reembolsos.</td>
                        </tr>
                    </tbody>
                </table>

            </div>

        </div>

        <div class="panel">

            <div class="panel-header">
                <div>
                    <h2>Indicadores rápidos</h2>
                    <p>Datos importantes para recepción y administración.</p>
                </div>
            </div>

            <div class="indicadores-lista">

                <div class="indicador-item">
                    <span>Reservas activas</span>
                    <strong><?php echo $reservasActivas; ?></strong>
                </div>

                <div class="indicador-item">
                    <span>Pagos pendientes</span>
                    <strong><?php echo $pagosPendientes; ?></strong>
                </div>

                <div class="indicador-item">
                    <span>Habitaciones disponibles</span>
                    <strong><?php echo $habitacionesDisponibles; ?></strong>
                </div>

                <div class="indicador-item">
                    <span>Habitaciones ocupadas</span>
                    <strong><?php echo $habitacionesOcupadas; ?></strong>
                </div>

            </div>

            <div class="acciones-rapidas">
                <a href="clientes.php">Registrar cliente</a>
                <a href="habitaciones.php">Ver habitaciones</a>
                <a href="reservas.php">Nueva reserva</a>
                <a href="pagos.php">Registrar pago</a>
            </div>

        </div>

    </section>

    <section class="panel">

        <div class="panel-header">
            <div>
                <h2>Últimas reservas</h2>
                <p>Reservas registradas recientemente en el sistema.</p>
            </div>
        </div>

        <div class="tabla-responsive">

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
                                $estadoClase = strtolower(str_replace("-", "", $reserva["estado"]));
                            ?>

                            <tr>
                                <td><?php echo $reserva["id_reserva"]; ?></td>

                                <td>
                                    <?php echo htmlspecialchars($reserva["nombre"] . " " . $reserva["apellido"]); ?>
                                </td>

                                <td><?php echo htmlspecialchars($reserva["numero"]); ?></td>

                                <td><?php echo htmlspecialchars($reserva["fecha_ingreso"]); ?></td>

                                <td><?php echo htmlspecialchars($reserva["fecha_salida"]); ?></td>

                                <td>
                                    <span class="estado <?php echo $estadoClase; ?>">
                                        <?php echo htmlspecialchars($reserva["estado"]); ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="texto-centro">
                                No hay reservas registradas recientemente.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </section>

</main>

<?php require_once "app/views/includes/footer.php"; ?>
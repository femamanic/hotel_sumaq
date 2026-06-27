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
$totalIngresos = $pdo->query("SELECT IFNULL(SUM(monto_final), 0) FROM pagos WHERE estado = 'Pagado'")->fetchColumn();

require_once "app/views/includes/header.php";
require_once "app/views/includes/sidebar.php";

?>

<main class="contenido">

    <h1>Resumen del día</h1>
    <p class="subtitulo">Panel general de operaciones del hotel.</p>

    <section class="cards">

        <div class="card">
            <h3>Clientes</h3>
            <p><?php echo $totalClientes; ?></p>
        </div>

        <div class="card">
            <h3>Habitaciones</h3>
            <p><?php echo $totalHabitaciones; ?></p>
        </div>

        <div class="card">
            <h3>Disponibles</h3>
            <p><?php echo $habitacionesDisponibles; ?></p>
        </div>

        <div class="card">
            <h3>Ocupadas</h3>
            <p><?php echo $habitacionesOcupadas; ?></p>
        </div>

        <div class="card">
            <h3>Reservas</h3>
            <p><?php echo $totalReservas; ?></p>
        </div>

        <div class="card">
            <h3>Ingresos</h3>
            <p>S/ <?php echo number_format($totalIngresos, 2); ?></p>
        </div>

    </section>

    <section class="panel">

        <h2>Actividad del sistema</h2>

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
                    <td>Control de disponibilidad y estados.</td>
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

    </section>

</main>

<?php require_once "app/views/includes/footer.php"; ?>
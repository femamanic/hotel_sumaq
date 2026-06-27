<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

require_once "app/config/database.php";

$tituloPagina = "Gestión de Reservas";

$mensaje = $_GET["mensaje"] ?? "";
$buscar = $_GET["buscar"] ?? "";
$habitacionSeleccionada = $_GET["id_habitacion"] ?? "";

$rol = $_SESSION["rol"];
$nombreUsuario = $_SESSION["nombre"];

/* Clientes activos */
$sqlClientes = "SELECT id_cliente, nombre, apellido, dni 
                FROM clientes 
                WHERE estado = 'Activo'
                ORDER BY nombre ASC";

$clientes = $pdo->query($sqlClientes)->fetchAll(PDO::FETCH_ASSOC);

/* Habitaciones */
$sqlHabitaciones = "SELECT id_habitacion, numero, tipo, capacidad, precio_noche, estado
                    FROM habitaciones
                    ORDER BY numero ASC";

$habitaciones = $pdo->query($sqlHabitaciones)->fetchAll(PDO::FETCH_ASSOC);

/* Búsqueda de reservas */
if ($buscar !== "") {
    $sqlReservas = "SELECT 
                        r.id_reserva,
                        r.fecha_ingreso,
                        r.fecha_salida,
                        r.cantidad_personas,
                        r.estado,
                        r.fecha_registro,
                        c.nombre,
                        c.apellido,
                        c.dni,
                        h.numero,
                        h.tipo,
                        h.precio_noche
                    FROM reservas r
                    INNER JOIN clientes c ON r.id_cliente = c.id_cliente
                    INNER JOIN habitaciones h ON r.id_habitacion = h.id_habitacion
                    WHERE c.nombre LIKE :buscar
                    OR c.apellido LIKE :buscar
                    OR c.dni LIKE :buscar
                    OR h.numero LIKE :buscar
                    OR r.estado LIKE :buscar
                    ORDER BY r.id_reserva DESC";

    $stmtReservas = $pdo->prepare($sqlReservas);
    $stmtReservas->execute([":buscar" => "%$buscar%"]);

} else {
    $sqlReservas = "SELECT 
                        r.id_reserva,
                        r.fecha_ingreso,
                        r.fecha_salida,
                        r.cantidad_personas,
                        r.estado,
                        r.fecha_registro,
                        c.nombre,
                        c.apellido,
                        c.dni,
                        h.numero,
                        h.tipo,
                        h.precio_noche
                    FROM reservas r
                    INNER JOIN clientes c ON r.id_cliente = c.id_cliente
                    INNER JOIN habitaciones h ON r.id_habitacion = h.id_habitacion
                    ORDER BY r.id_reserva DESC";

    $stmtReservas = $pdo->query($sqlReservas);
}

$reservas = $stmtReservas->fetchAll(PDO::FETCH_ASSOC);

$totalReservas = $pdo->query("SELECT COUNT(*) FROM reservas")->fetchColumn();
$totalReservadas = $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado = 'Reservada'")->fetchColumn();
$totalCheckin = $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado = 'Check-in'")->fetchColumn();
$totalFinalizadas = $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado = 'Finalizada'")->fetchColumn();

require_once "app/views/includes/header.php";
require_once "app/views/includes/sidebar.php";

?>

<main class="contenido">

    <h1>Reservas</h1>
    <p class="subtitulo">Registro de reservas, control de fechas, check-in y finalización de estadías.</p>

    <?php if ($mensaje === "registrado"): ?>
        <div class="alerta-exito">Reserva registrada correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "checkin"): ?>
        <div class="alerta-exito">Check-in realizado correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "finalizada"): ?>
        <div class="alerta-exito">Reserva finalizada correctamente. La habitación pasó a limpieza.</div>
    <?php endif; ?>

    <?php if ($mensaje === "cancelada"): ?>
        <div class="alerta-exito">Reserva cancelada correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "ocupada"): ?>
        <div class="alerta-error">La habitación no está disponible para el rango de fechas seleccionado.</div>
    <?php endif; ?>

    <?php if ($mensaje === "fechas"): ?>
        <div class="alerta-error">La fecha de salida debe ser mayor que la fecha de ingreso.</div>
    <?php endif; ?>

    <?php if ($mensaje === "capacidad"): ?>
        <div class="alerta-error">La cantidad de personas supera la capacidad de la habitación.</div>
    <?php endif; ?>

    <?php if ($mensaje === "error"): ?>
        <div class="alerta-error">No se pudo procesar la operación.</div>
    <?php endif; ?>

    <section class="cards">

        <div class="card">
            <h3>Total Reservas</h3>
            <p><?php echo $totalReservas; ?></p>
        </div>

        <div class="card">
            <h3>Reservadas</h3>
            <p><?php echo $totalReservadas; ?></p>
        </div>

        <div class="card">
            <h3>Check-in</h3>
            <p><?php echo $totalCheckin; ?></p>
        </div>

        <div class="card">
            <h3>Finalizadas</h3>
            <p><?php echo $totalFinalizadas; ?></p>
        </div>

    </section>

    <section class="panel">

        <div class="panel-header">
            <div>
                <h2>Nueva Reserva</h2>
                <p>Registre una nueva estadía seleccionando cliente, habitación, fechas y cantidad de personas.</p>
            </div>
        </div>

        <form action="app/controllers/ReservaController.php" method="POST" class="form-grid">

            <input type="hidden" name="accion" value="registrar">

            <div>
                <label for="id_cliente">Cliente</label>
                <select id="id_cliente" name="id_cliente" required>
                    <option value="">Seleccione cliente</option>

                    <?php foreach ($clientes as $cliente): ?>
                        <option value="<?php echo $cliente["id_cliente"]; ?>">
                            <?php echo htmlspecialchars($cliente["nombre"] . " " . $cliente["apellido"] . " - DNI: " . $cliente["dni"]); ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div>
                <label for="id_habitacion">Habitación</label>
                <select id="id_habitacion" name="id_habitacion" required>
                    <option value="">Seleccione habitación</option>

                    <?php foreach ($habitaciones as $habitacion): ?>
                        <option value="<?php echo $habitacion["id_habitacion"]; ?>"
                            <?php echo $habitacionSeleccionada == $habitacion["id_habitacion"] ? "selected" : ""; ?>>
                            Hab. <?php echo htmlspecialchars($habitacion["numero"]); ?>
                            -
                            <?php echo htmlspecialchars($habitacion["tipo"]); ?>
                            -
                            Cap. <?php echo htmlspecialchars($habitacion["capacidad"]); ?>
                            -
                            S/ <?php echo number_format($habitacion["precio_noche"], 2); ?>
                            -
                            <?php echo htmlspecialchars($habitacion["estado"]); ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div>
                <label for="fecha_ingreso">Fecha de ingreso</label>
                <input type="date" id="fecha_ingreso" name="fecha_ingreso" required>
            </div>

            <div>
                <label for="fecha_salida">Fecha de salida</label>
                <input type="date" id="fecha_salida" name="fecha_salida" required>
            </div>

            <div>
                <label for="cantidad_personas">Cantidad de personas</label>
                <input type="number" id="cantidad_personas" name="cantidad_personas" min="1" required>
            </div>

            <div class="form-boton">
                <button type="submit">Registrar Reserva</button>
            </div>

        </form>

    </section>

    <section class="panel panel-busqueda">

        <div class="panel-header">
            <div>
                <h2>Buscar Reserva</h2>
                <p>Filtre reservas por cliente, DNI, habitación o estado.</p>
            </div>
        </div>

        <form method="GET" action="reservas.php" class="busqueda-form">

            <input type="text" id="buscar" name="buscar"
                   placeholder="Buscar por cliente, DNI, habitación o estado"
                   value="<?php echo htmlspecialchars($buscar); ?>">

            <button type="submit">Buscar</button>

            <a href="reservas.php" class="btn-secundario">Limpiar</a>

        </form>

    </section>

    <section class="panel">

        <div class="panel-header">
            <div>
                <h2>Lista de Reservas</h2>
                <p>Reservas registradas con estado, fechas y acciones disponibles.</p>
            </div>
        </div>

        <div class="tabla-responsive">

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cliente</th>
                        <th>DNI</th>
                        <th>Habitación</th>
                        <th>Ingreso</th>
                        <th>Salida</th>
                        <th>Personas</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($reservas) > 0): ?>

                        <?php foreach ($reservas as $reserva): ?>

                            <?php
                            $claseEstado = "";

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

                                <td><?php echo htmlspecialchars($reserva["dni"]); ?></td>

                                <td>
                                    <?php echo htmlspecialchars($reserva["numero"] . " - " . $reserva["tipo"]); ?>
                                </td>

                                <td><?php echo htmlspecialchars($reserva["fecha_ingreso"]); ?></td>

                                <td><?php echo htmlspecialchars($reserva["fecha_salida"]); ?></td>

                                <td><?php echo htmlspecialchars($reserva["cantidad_personas"]); ?></td>

                                <td>
                                    <span class="estado <?php echo $claseEstado; ?>">
                                        <?php echo htmlspecialchars($reserva["estado"]); ?>
                                    </span>
                                </td>

                                <td>

                                    <?php if ($reserva["estado"] === "Reservada"): ?>

                                        <form action="app/controllers/ReservaController.php"
                                              method="POST"
                                              class="form-inline"
                                              data-confirm="¿Confirmar check-in de esta reserva?">

                                            <input type="hidden" name="accion" value="checkin">
                                            <input type="hidden" name="id_reserva" value="<?php echo $reserva["id_reserva"]; ?>">

                                            <button type="submit" class="btn-tabla checkin">
                                                Check-in
                                            </button>

                                        </form>

                                        <form action="app/controllers/ReservaController.php"
                                              method="POST"
                                              class="form-inline"
                                              data-confirm="¿Desea cancelar esta reserva?">

                                            <input type="hidden" name="accion" value="cancelar">
                                            <input type="hidden" name="id_reserva" value="<?php echo $reserva["id_reserva"]; ?>">

                                            <button type="submit" class="btn-tabla eliminar">
                                                Cancelar
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                    <?php if ($reserva["estado"] === "Check-in"): ?>

                                        <form action="app/controllers/ReservaController.php"
                                              method="POST"
                                              class="form-inline"
                                              data-confirm="¿Finalizar esta reserva?">

                                            <input type="hidden" name="accion" value="finalizar">
                                            <input type="hidden" name="id_reserva" value="<?php echo $reserva["id_reserva"]; ?>">

                                            <button type="submit" class="btn-tabla finalizar">
                                                Finalizar
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                    <?php if ($reserva["estado"] === "Finalizada" || $reserva["estado"] === "Cancelada"): ?>
                                        <span class="texto-suave">Sin acciones</span>
                                    <?php endif; ?>

                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="texto-centro">
                                No se encontraron reservas registradas.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </section>

</main>

<?php require_once "app/views/includes/footer.php"; ?>
<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

require_once "app/config/database.php";

$tituloPagina = "Gestión de Pagos";

$mensaje = $_GET["mensaje"] ?? "";
$buscar = $_GET["buscar"] ?? "";

$rol = $_SESSION["rol"];
$nombreUsuario = $_SESSION["nombre"];

/* Reservas válidas para registrar pagos */
$sqlReservas = "SELECT 
                    r.id_reserva,
                    r.fecha_ingreso,
                    r.fecha_salida,
                    r.estado,
                    c.nombre,
                    c.apellido,
                    c.dni,
                    h.numero,
                    h.tipo
                FROM reservas r
                INNER JOIN clientes c ON r.id_cliente = c.id_cliente
                INNER JOIN habitaciones h ON r.id_habitacion = h.id_habitacion
                WHERE r.estado IN ('Reservada', 'Check-in', 'Finalizada')
                ORDER BY r.id_reserva DESC";

$reservas = $pdo->query($sqlReservas)->fetchAll(PDO::FETCH_ASSOC);

/* Consulta y búsqueda de pagos */
if ($buscar !== "") {

    $sqlPagos = "SELECT 
                    p.id_pago,
                    p.monto_total,
                    p.descuento,
                    p.monto_final,
                    p.metodo_pago,
                    p.estado,
                    p.fecha_pago,
                    r.id_reserva,
                    c.nombre,
                    c.apellido,
                    c.dni,
                    h.numero,
                    b.numero_boleta
                FROM pagos p
                INNER JOIN reservas r ON p.id_reserva = r.id_reserva
                INNER JOIN clientes c ON r.id_cliente = c.id_cliente
                INNER JOIN habitaciones h ON r.id_habitacion = h.id_habitacion
                LEFT JOIN boletas b ON p.id_pago = b.id_pago
                WHERE c.nombre LIKE :buscar
                OR c.apellido LIKE :buscar
                OR c.dni LIKE :buscar
                OR h.numero LIKE :buscar
                OR p.metodo_pago LIKE :buscar
                OR p.estado LIKE :buscar
                OR b.numero_boleta LIKE :buscar
                ORDER BY p.id_pago DESC";

    $stmtPagos = $pdo->prepare($sqlPagos);
    $stmtPagos->execute([":buscar" => "%$buscar%"]);

} else {

    $sqlPagos = "SELECT 
                    p.id_pago,
                    p.monto_total,
                    p.descuento,
                    p.monto_final,
                    p.metodo_pago,
                    p.estado,
                    p.fecha_pago,
                    r.id_reserva,
                    c.nombre,
                    c.apellido,
                    c.dni,
                    h.numero,
                    b.numero_boleta
                FROM pagos p
                INNER JOIN reservas r ON p.id_reserva = r.id_reserva
                INNER JOIN clientes c ON r.id_cliente = c.id_cliente
                INNER JOIN habitaciones h ON r.id_habitacion = h.id_habitacion
                LEFT JOIN boletas b ON p.id_pago = b.id_pago
                ORDER BY p.id_pago DESC";

    $stmtPagos = $pdo->query($sqlPagos);
}

$pagos = $stmtPagos->fetchAll(PDO::FETCH_ASSOC);

$totalPagos = $pdo->query("SELECT COUNT(*) FROM pagos")->fetchColumn();
$totalIngresos = $pdo->query("SELECT IFNULL(SUM(monto_final), 0) FROM pagos WHERE estado = 'Pagado'")->fetchColumn();
$totalReembolsado = $pdo->query("SELECT IFNULL(SUM(monto_final), 0) FROM pagos WHERE estado = 'Reembolsado'")->fetchColumn();
$totalPendientes = $pdo->query("SELECT COUNT(*) FROM pagos WHERE estado = 'Pendiente'")->fetchColumn();

require_once "app/views/includes/header.php";
require_once "app/views/includes/sidebar.php";

?>

<main class="contenido">

    <h1>Pagos</h1>
    <p class="subtitulo">Registro de cobros, descuentos, métodos de pago y generación de boletas.</p>

    <?php if ($mensaje === "registrado"): ?>
        <div class="alerta-exito">Pago registrado correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "pagado"): ?>
        <div class="alerta-exito">Pago pendiente marcado como pagado correctamente. Se generó la boleta correspondiente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "reembolsado"): ?>
        <div class="alerta-exito">Pago marcado como reembolsado correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "monto"): ?>
        <div class="alerta-error">El monto debe ser mayor que cero y el descuento no puede superar el monto total.</div>
    <?php endif; ?>

    <?php if ($mensaje === "error"): ?>
        <div class="alerta-error">No se pudo procesar la operación.</div>
    <?php endif; ?>

    <section class="cards">

        <div class="card">
            <h3>Total Pagos</h3>
            <p><?php echo $totalPagos; ?></p>
        </div>

        <div class="card">
            <h3>Ingresos</h3>
            <p>S/ <?php echo number_format($totalIngresos, 2); ?></p>
        </div>

        <div class="card">
            <h3>Pendientes</h3>
            <p><?php echo $totalPendientes; ?></p>
        </div>

        <div class="card">
            <h3>Reembolsado</h3>
            <p>S/ <?php echo number_format($totalReembolsado, 2); ?></p>
        </div>

    </section>

    <section class="panel">

        <div class="panel-header">
            <div>
                <h2>Nuevo Pago</h2>
                <p>Registre pagos asociados a reservas activas o finalizadas.</p>
            </div>
        </div>

        <form action="app/controllers/PagoController.php" method="POST" class="form-grid">

            <input type="hidden" name="accion" value="registrar">

            <div>
                <label for="id_reserva">Reserva</label>
                <select id="id_reserva" name="id_reserva" required>
                    <option value="">Seleccione reserva</option>

                    <?php foreach ($reservas as $reserva): ?>
                        <option value="<?php echo $reserva["id_reserva"]; ?>">
                            Reserva #<?php echo $reserva["id_reserva"]; ?>
                            -
                            <?php echo htmlspecialchars($reserva["nombre"] . " " . $reserva["apellido"]); ?>
                            -
                            Hab. <?php echo htmlspecialchars($reserva["numero"]); ?>
                            -
                            <?php echo htmlspecialchars($reserva["estado"]); ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div>
                <label for="monto_total">Monto total</label>
                <input type="number" id="monto_total" name="monto_total" step="0.01" min="0" required>
            </div>

            <div>
                <label for="descuento">Descuento</label>
                <input type="number" id="descuento" name="descuento" step="0.01" min="0" value="0">
            </div>

            <div>
                <label for="metodo_pago">Método de pago</label>
                <select id="metodo_pago" name="metodo_pago" required>
                    <option value="Efectivo">Efectivo</option>
                    <option value="Tarjeta">Tarjeta</option>
                    <option value="Yape">Yape</option>
                    <option value="Plin">Plin</option>
                    <option value="Transferencia">Transferencia</option>
                </select>
            </div>

            <div>
                <label for="estado">Estado</label>
                <select id="estado" name="estado" required>
                    <option value="Pagado">Pagado</option>
                    <option value="Pendiente">Pendiente</option>
                </select>
            </div>

            <div class="form-boton">
                <button type="submit">Registrar Pago</button>
            </div>

        </form>

    </section>

    <section class="panel panel-busqueda">

        <div class="panel-header">
            <div>
                <h2>Buscar Pago</h2>
                <p>Filtre pagos por cliente, documento, habitación, boleta, método o estado.</p>
            </div>
        </div>

        <form method="GET" action="pagos.php" class="busqueda-form">

            <input type="text" id="buscar" name="buscar"
                   placeholder="Buscar por cliente, DNI, habitación, boleta o método"
                   value="<?php echo htmlspecialchars($buscar); ?>">

            <button type="submit">Buscar</button>

            <a href="pagos.php" class="btn-secundario">Limpiar</a>

        </form>

    </section>

    <section class="panel">

        <div class="panel-header">
            <div>
                <h2>Historial de Pagos</h2>
                <p>Listado de pagos registrados, boletas generadas, estados y acciones disponibles.</p>
            </div>
        </div>

        <div class="tabla-responsive">

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Boleta</th>
                        <th>Reserva</th>
                        <th>Cliente</th>
                        <th>Habitación</th>
                        <th>Monto</th>
                        <th>Descuento</th>
                        <th>Total Final</th>
                        <th>Método</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                        <th>Acción</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($pagos) > 0): ?>

                        <?php foreach ($pagos as $pago): ?>

                            <?php
                            if ($pago["estado"] === "Pagado") {
                                $claseEstado = "pagado";
                            } elseif ($pago["estado"] === "Pendiente") {
                                $claseEstado = "pendiente";
                            } else {
                                $claseEstado = "reembolsado";
                            }
                            ?>

                            <tr>
                                <td><?php echo $pago["id_pago"]; ?></td>

                                <td>
                                    <?php echo htmlspecialchars($pago["numero_boleta"] ?? "Sin boleta"); ?>
                                </td>

                                <td>#<?php echo $pago["id_reserva"]; ?></td>

                                <td>
                                    <?php echo htmlspecialchars($pago["nombre"] . " " . $pago["apellido"]); ?>
                                </td>

                                <td><?php echo htmlspecialchars($pago["numero"]); ?></td>

                                <td>S/ <?php echo number_format($pago["monto_total"], 2); ?></td>

                                <td>S/ <?php echo number_format($pago["descuento"], 2); ?></td>

                                <td>S/ <?php echo number_format($pago["monto_final"], 2); ?></td>

                                <td><?php echo htmlspecialchars($pago["metodo_pago"]); ?></td>

                                <td>
                                    <span class="estado <?php echo $claseEstado; ?>">
                                        <?php echo htmlspecialchars($pago["estado"]); ?>
                                    </span>
                                </td>

                                <td><?php echo htmlspecialchars($pago["fecha_pago"]); ?></td>

                                <td>

                                    <?php if ($pago["estado"] === "Pendiente"): ?>

                                        <form action="app/controllers/PagoController.php"
                                              method="POST"
                                              class="form-inline"
                                              data-confirm="¿Confirmar este pago como pagado?">

                                            <input type="hidden" name="accion" value="marcar_pagado">
                                            <input type="hidden" name="id_pago" value="<?php echo $pago["id_pago"]; ?>">

                                            <button type="submit" class="btn-tabla pagar">
                                                Marcar pagado
                                            </button>

                                        </form>

                                    <?php elseif ($pago["estado"] === "Pagado"): ?>

                                        <form action="app/controllers/PagoController.php"
                                              method="POST"
                                              class="form-inline"
                                              data-confirm="¿Marcar este pago como reembolsado?">

                                            <input type="hidden" name="accion" value="reembolsar">
                                            <input type="hidden" name="id_pago" value="<?php echo $pago["id_pago"]; ?>">

                                            <button type="submit" class="btn-tabla eliminar">
                                                Reembolso
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="texto-suave">Sin acciones</span>

                                    <?php endif; ?>

                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="12" class="texto-centro">
                                No se encontraron pagos registrados.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </section>

</main>

<?php require_once "app/views/includes/footer.php"; ?>
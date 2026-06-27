<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

require_once "app/config/database.php";

$mensaje = $_GET["mensaje"] ?? "";
$buscar = $_GET["buscar"] ?? "";
$editar = $_GET["editar"] ?? "";

$habitacionEditar = null;

if ($editar !== "") {
    $sqlEditar = "SELECT * FROM habitaciones WHERE id_habitacion = :id_habitacion";
    $stmtEditar = $pdo->prepare($sqlEditar);
    $stmtEditar->execute([":id_habitacion" => $editar]);
    $habitacionEditar = $stmtEditar->fetch(PDO::FETCH_ASSOC);
}

if ($buscar !== "") {
    $sql = "SELECT * FROM habitaciones
            WHERE numero LIKE :buscar
            OR tipo LIKE :buscar
            OR estado LIKE :buscar
            ORDER BY numero ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([":buscar" => "%$buscar%"]);
} else {
    $sql = "SELECT * FROM habitaciones ORDER BY numero ASC";
    $stmt = $pdo->query($sql);
}

$habitaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalHabitaciones = $pdo->query("SELECT COUNT(*) FROM habitaciones")->fetchColumn();
$totalDisponibles = $pdo->query("SELECT COUNT(*) FROM habitaciones WHERE estado = 'Disponible'")->fetchColumn();
$totalOcupadas = $pdo->query("SELECT COUNT(*) FROM habitaciones WHERE estado = 'Ocupada'")->fetchColumn();
$totalMantenimiento = $pdo->query("SELECT COUNT(*) FROM habitaciones WHERE estado = 'Mantenimiento'")->fetchColumn();

$rol = $_SESSION["rol"];
$nombreUsuario = $_SESSION["nombre"];

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Habitaciones - Hotel Sumaq</title>
    <link rel="stylesheet" href="public/css/estilos.css">
</head>
<body>

<header class="topbar">

    <button class="menu-btn" onclick="toggleMenu()">☰</button>

    <h2>Gestión de Habitaciones</h2>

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

    <h1>Habitaciones</h1>
    <p class="subtitulo">Control de habitaciones, precios, disponibilidad y mantenimiento.</p>

    <?php if ($mensaje === "registrado"): ?>
        <div class="alerta-exito">Habitación registrada correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "actualizado"): ?>
        <div class="alerta-exito">Habitación actualizada correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "estado"): ?>
        <div class="alerta-exito">Estado de habitación actualizado correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "mantenimiento"): ?>
        <div class="alerta-exito">Habitación enviada a mantenimiento correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "duplicado"): ?>
        <div class="alerta-error">Ya existe una habitación con ese número.</div>
    <?php endif; ?>

    <?php if ($mensaje === "error"): ?>
        <div class="alerta-error">No se pudo procesar la operación.</div>
    <?php endif; ?>

    <section class="cards">

        <div class="card">
            <h3>Total Habitaciones</h3>
            <p><?php echo $totalHabitaciones; ?></p>
        </div>

        <div class="card">
            <h3>Disponibles</h3>
            <p><?php echo $totalDisponibles; ?></p>
        </div>

        <div class="card">
            <h3>Ocupadas</h3>
            <p><?php echo $totalOcupadas; ?></p>
        </div>

        <div class="card">
            <h3>Mantenimiento</h3>
            <p><?php echo $totalMantenimiento; ?></p>
        </div>

    </section>

    <section class="panel">

        <h2>
            <?php echo $habitacionEditar ? "Editar Habitación" : "Nueva Habitación"; ?>
        </h2>

        <form action="app/controllers/HabitacionController.php" method="POST" class="form-grid">

            <input type="hidden" name="accion" value="<?php echo $habitacionEditar ? "actualizar" : "registrar"; ?>">

            <?php if ($habitacionEditar): ?>
                <input type="hidden" name="id_habitacion" value="<?php echo $habitacionEditar["id_habitacion"]; ?>">
            <?php endif; ?>

            <div>
                <label>Número</label>
                <input type="text" name="numero" required
                       value="<?php echo htmlspecialchars($habitacionEditar["numero"] ?? ""); ?>">
            </div>

            <div>
                <label>Tipo</label>
                <select name="tipo" required>
                    <?php
                    $tipoActual = $habitacionEditar["tipo"] ?? "";
                    $tipos = ["Simple", "Doble", "Matrimonial", "Suite"];
                    foreach ($tipos as $tipo):
                    ?>
                        <option value="<?php echo $tipo; ?>" <?php echo $tipoActual === $tipo ? "selected" : ""; ?>>
                            <?php echo $tipo; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Capacidad</label>
                <input type="number" name="capacidad" min="1" required
                       value="<?php echo htmlspecialchars($habitacionEditar["capacidad"] ?? "1"); ?>">
            </div>

            <div>
                <label>Precio por noche</label>
                <input type="number" name="precio_noche" step="0.01" min="0" required
                       value="<?php echo htmlspecialchars($habitacionEditar["precio_noche"] ?? "0.00"); ?>">
            </div>

            <div>
                <label>Estado</label>
                <select name="estado" required>
                    <?php
                    $estadoActual = $habitacionEditar["estado"] ?? "Disponible";
                    $estados = ["Disponible", "Ocupada", "Reservada", "Limpieza", "Mantenimiento"];
                    foreach ($estados as $estado):
                    ?>
                        <option value="<?php echo $estado; ?>" <?php echo $estadoActual === $estado ? "selected" : ""; ?>>
                            <?php echo $estado; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-boton">
                <button type="submit">
                    <?php echo $habitacionEditar ? "Actualizar Habitación" : "Registrar Habitación"; ?>
                </button>
            </div>

            <?php if ($habitacionEditar): ?>
                <div class="form-boton">
                    <a href="habitaciones.php" class="btn-secundario">Cancelar edición</a>
                </div>
            <?php endif; ?>

        </form>

    </section>

    <section class="panel">

        <h2>Buscar Habitación</h2>

        <form method="GET" action="habitaciones.php" class="busqueda-form">

            <input type="text" name="buscar" placeholder="Buscar por número, tipo o estado"
                   value="<?php echo htmlspecialchars($buscar); ?>">

            <button type="submit">Buscar</button>

            <a href="habitaciones.php" class="btn-secundario">Limpiar</a>

        </form>

    </section>

    <section class="panel">

        <h2>Lista de Habitaciones</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Número</th>
                    <th>Tipo</th>
                    <th>Capacidad</th>
                    <th>Precio</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($habitaciones) > 0): ?>

                <?php foreach ($habitaciones as $habitacion): ?>

                    <tr>
                        <td><?php echo $habitacion["id_habitacion"]; ?></td>

                        <td><?php echo htmlspecialchars($habitacion["numero"]); ?></td>

                        <td><?php echo htmlspecialchars($habitacion["tipo"]); ?></td>

                        <td><?php echo htmlspecialchars($habitacion["capacidad"]); ?></td>

                        <td>S/ <?php echo number_format($habitacion["precio_noche"], 2); ?></td>

                        <td>
                            <?php
                            $claseEstado = strtolower($habitacion["estado"]);
                            ?>

                            <span class="estado <?php echo $claseEstado; ?>">
                                <?php echo htmlspecialchars($habitacion["estado"]); ?>
                            </span>
                        </td>

                        <td>
                            <a class="btn-tabla editar"
                               href="habitaciones.php?editar=<?php echo $habitacion["id_habitacion"]; ?>">
                                Editar
                            </a>

                            <form action="app/controllers/HabitacionController.php"
                                  method="POST"
                                  class="form-inline">

                                <input type="hidden" name="accion" value="cambiar_estado">
                                <input type="hidden" name="id_habitacion" value="<?php echo $habitacion["id_habitacion"]; ?>">
                                <input type="hidden" name="estado" value="Disponible">

                                <button type="submit" class="btn-tabla disponible">
                                    Disponible
                                </button>

                            </form>

                            <form action="app/controllers/HabitacionController.php"
                                  method="POST"
                                  class="form-inline">

                                <input type="hidden" name="accion" value="cambiar_estado">
                                <input type="hidden" name="id_habitacion" value="<?php echo $habitacion["id_habitacion"]; ?>">
                                <input type="hidden" name="estado" value="Limpieza">

                                <button type="submit" class="btn-tabla limpieza">
                                    Limpieza
                                </button>

                            </form>

                            <form action="app/controllers/HabitacionController.php"
                                  method="POST"
                                  class="form-inline"
                                  onsubmit="return confirm('¿Enviar esta habitación a mantenimiento?');">

                                <input type="hidden" name="accion" value="mantenimiento">
                                <input type="hidden" name="id_habitacion" value="<?php echo $habitacion["id_habitacion"]; ?>">

                                <button type="submit" class="btn-tabla mantenimiento">
                                    Mantenimiento
                                </button>

                            </form>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7" class="texto-centro">
                        No se encontraron habitaciones registradas.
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
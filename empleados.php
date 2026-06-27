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
$buscar = $_GET["buscar"] ?? "";
$editar = $_GET["editar"] ?? "";

$rol = $_SESSION["rol"];
$nombreUsuario = $_SESSION["nombre"];

$empleadoEditar = null;

if ($editar !== "") {
    $sqlEditar = "SELECT * FROM empleados WHERE id_empleado = :id_empleado";
    $stmtEditar = $pdo->prepare($sqlEditar);
    $stmtEditar->execute([":id_empleado" => $editar]);
    $empleadoEditar = $stmtEditar->fetch(PDO::FETCH_ASSOC);
}

if ($buscar !== "") {
    $sql = "SELECT * FROM empleados
            WHERE nombre LIKE :buscar
            OR apellido LIKE :buscar
            OR dni LIKE :buscar
            OR cargo LIKE :buscar
            OR estado LIKE :buscar
            ORDER BY id_empleado DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([":buscar" => "%$buscar%"]);
} else {
    $sql = "SELECT * FROM empleados ORDER BY id_empleado DESC";
    $stmt = $pdo->query($sql);
}

$empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalEmpleados = $pdo->query("SELECT COUNT(*) FROM empleados")->fetchColumn();
$totalActivos = $pdo->query("SELECT COUNT(*) FROM empleados WHERE estado = 'Activo'")->fetchColumn();
$totalInactivos = $pdo->query("SELECT COUNT(*) FROM empleados WHERE estado = 'Inactivo'")->fetchColumn();

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Empleados - Hotel Sumaq</title>
    <link rel="stylesheet" href="public/css/estilos.css">
</head>
<body>

<header class="topbar">

    <button class="menu-btn" onclick="toggleMenu()">☰</button>

    <h2>Gestión de Empleados</h2>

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

    <h1>Empleados</h1>
    <p class="subtitulo">Registro y control del personal interno del hotel.</p>

    <?php if ($mensaje === "registrado"): ?>
        <div class="alerta-exito">Empleado registrado correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "actualizado"): ?>
        <div class="alerta-exito">Empleado actualizado correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "desactivado"): ?>
        <div class="alerta-exito">Empleado desactivado correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "reactivado"): ?>
        <div class="alerta-exito">Empleado reactivado correctamente.</div>
    <?php endif; ?>

    <?php if ($mensaje === "duplicado"): ?>
        <div class="alerta-error">Ya existe un empleado registrado con ese DNI.</div>
    <?php endif; ?>

    <?php if ($mensaje === "error"): ?>
        <div class="alerta-error">No se pudo procesar la operación.</div>
    <?php endif; ?>

    <section class="cards">

        <div class="card">
            <h3>Total Empleados</h3>
            <p><?php echo $totalEmpleados; ?></p>
        </div>

        <div class="card">
            <h3>Activos</h3>
            <p><?php echo $totalActivos; ?></p>
        </div>

        <div class="card">
            <h3>Inactivos</h3>
            <p><?php echo $totalInactivos; ?></p>
        </div>

    </section>

    <section class="panel">

        <h2>
            <?php echo $empleadoEditar ? "Editar Empleado" : "Nuevo Empleado"; ?>
        </h2>

        <form action="app/controllers/EmpleadoController.php" method="POST" class="form-grid">

            <input type="hidden" name="accion" value="<?php echo $empleadoEditar ? "actualizar" : "registrar"; ?>">

            <?php if ($empleadoEditar): ?>
                <input type="hidden" name="id_empleado" value="<?php echo $empleadoEditar["id_empleado"]; ?>">
            <?php endif; ?>

            <div>
                <label>Nombre</label>
                <input type="text" name="nombre" required
                       value="<?php echo htmlspecialchars($empleadoEditar["nombre"] ?? ""); ?>">
            </div>

            <div>
                <label>Apellido</label>
                <input type="text" name="apellido" required
                       value="<?php echo htmlspecialchars($empleadoEditar["apellido"] ?? ""); ?>">
            </div>

            <div>
                <label>DNI</label>
                <input type="text" name="dni" required
                       value="<?php echo htmlspecialchars($empleadoEditar["dni"] ?? ""); ?>">
            </div>

            <div>
                <label>Cargo</label>
                <select name="cargo" required>
                    <?php
                    $cargoActual = $empleadoEditar["cargo"] ?? "";
                    $cargos = ["Administrador", "Recepcionista", "Limpieza", "Mantenimiento", "Cocina"];
                    foreach ($cargos as $cargo):
                    ?>
                        <option value="<?php echo $cargo; ?>" <?php echo $cargoActual === $cargo ? "selected" : ""; ?>>
                            <?php echo $cargo; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Teléfono</label>
                <input type="text" name="telefono"
                       value="<?php echo htmlspecialchars($empleadoEditar["telefono"] ?? ""); ?>">
            </div>

            <div>
                <label>Correo</label>
                <input type="email" name="email"
                       value="<?php echo htmlspecialchars($empleadoEditar["email"] ?? ""); ?>">
            </div>

            <div class="form-boton">
                <button type="submit">
                    <?php echo $empleadoEditar ? "Actualizar Empleado" : "Registrar Empleado"; ?>
                </button>
            </div>

            <?php if ($empleadoEditar): ?>
                <div class="form-boton">
                    <a href="empleados.php" class="btn-secundario">Cancelar edición</a>
                </div>
            <?php endif; ?>

        </form>

    </section>

    <section class="panel">

        <h2>Buscar Empleado</h2>

        <form method="GET" action="empleados.php" class="busqueda-form">

            <input type="text" name="buscar" placeholder="Buscar por nombre, DNI, cargo o estado"
                   value="<?php echo htmlspecialchars($buscar); ?>">

            <button type="submit">Buscar</button>

            <a href="empleados.php" class="btn-secundario">Limpiar</a>

        </form>

    </section>

    <section class="panel">

        <h2>Lista de Empleados</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Empleado</th>
                    <th>DNI</th>
                    <th>Cargo</th>
                    <th>Teléfono</th>
                    <th>Correo</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($empleados) > 0): ?>

                <?php foreach ($empleados as $empleado): ?>

                    <tr>
                        <td><?php echo $empleado["id_empleado"]; ?></td>

                        <td>
                            <?php echo htmlspecialchars($empleado["nombre"] . " " . $empleado["apellido"]); ?>
                        </td>

                        <td><?php echo htmlspecialchars($empleado["dni"]); ?></td>

                        <td><?php echo htmlspecialchars($empleado["cargo"]); ?></td>

                        <td><?php echo htmlspecialchars($empleado["telefono"]); ?></td>

                        <td><?php echo htmlspecialchars($empleado["email"]); ?></td>

                        <td>
                            <?php if ($empleado["estado"] === "Activo"): ?>
                                <span class="estado activo">Activo</span>
                            <?php else: ?>
                                <span class="estado inactivo">Inactivo</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <a class="btn-tabla editar"
                               href="empleados.php?editar=<?php echo $empleado["id_empleado"]; ?>">
                                Editar
                            </a>

                            <?php if ($empleado["estado"] === "Activo"): ?>

                                <form action="app/controllers/EmpleadoController.php"
                                      method="POST"
                                      class="form-inline"
                                      onsubmit="return confirm('¿Desea desactivar este empleado?');">

                                    <input type="hidden" name="accion" value="desactivar">
                                    <input type="hidden" name="id_empleado" value="<?php echo $empleado["id_empleado"]; ?>">

                                    <button type="submit" class="btn-tabla eliminar">
                                        Desactivar
                                    </button>

                                </form>

                            <?php else: ?>

                                <form action="app/controllers/EmpleadoController.php"
                                      method="POST"
                                      class="form-inline">

                                    <input type="hidden" name="accion" value="reactivar">
                                    <input type="hidden" name="id_empleado" value="<?php echo $empleado["id_empleado"]; ?>">

                                    <button type="submit" class="btn-tabla reactivar">
                                        Reactivar
                                    </button>

                                </form>

                            <?php endif; ?>

                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8" class="texto-centro">
                        No se encontraron empleados registrados.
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
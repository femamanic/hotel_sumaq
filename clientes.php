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

$clienteEditar = null;

if ($editar !== "") {
    $sqlEditar = "SELECT * FROM clientes WHERE id_cliente = :id_cliente";
    $stmtEditar = $pdo->prepare($sqlEditar);
    $stmtEditar->execute([":id_cliente" => $editar]);
    $clienteEditar = $stmtEditar->fetch(PDO::FETCH_ASSOC);
}

if ($buscar !== "") {
    $sql = "SELECT * FROM clientes
            WHERE nombre LIKE :buscar
            OR apellido LIKE :buscar
            OR dni LIKE :buscar
            ORDER BY id_cliente DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([":buscar" => "%$buscar%"]);
} else {
    $sql = "SELECT * FROM clientes ORDER BY id_cliente DESC";
    $stmt = $pdo->query($sql);
}

$clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$rol = $_SESSION["rol"];
$nombreUsuario = $_SESSION["nombre"];

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Clientes - Hotel Sumaq</title>
    <link rel="stylesheet" href="public/css/estilos.css">
</head>
<body>

    <header class="topbar">

        <button class="menu-btn" onclick="toggleMenu()">☰</button>

        <h2>Gestión de Clientes</h2>

        <div class="usuario-info">
            <span><?php echo htmlspecialchars($nombreUsuario); ?></span>
            <small><?php echo htmlspecialchars($rol); ?></small>
        </div>

    </header>

    <aside id="sidebar" class="sidebar">

        <a href="dashboard.php">Inicio</a>
        <a href="clientes.php">Clientes</a>
        <a href="#">Habitaciones</a>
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

        <h1>Clientes</h1>
        <p class="subtitulo">Registro, consulta y mantenimiento de huéspedes del hotel.</p>

        <?php if ($mensaje === "registrado"): ?>
            <div class="alerta-exito">Cliente registrado correctamente.</div>
        <?php endif; ?>

        <?php if ($mensaje === "actualizado"): ?>
            <div class="alerta-exito">Cliente actualizado correctamente.</div>
        <?php endif; ?>

        <?php if ($mensaje === "eliminado"): ?>
            <div class="alerta-exito">Cliente desactivado correctamente.</div>
        <?php endif; ?>

        <?php if ($mensaje === "reactivado"): ?>
            <div class="alerta-exito">Cliente reactivado correctamente.</div>
        <?php endif; ?>

        <?php if ($mensaje === "duplicado"): ?>
            <div class="alerta-error">Ya existe un cliente registrado con ese DNI.</div>
        <?php endif; ?>

        <?php if ($mensaje === "error"): ?>
            <div class="alerta-error">No se pudo procesar la operación.</div>
        <?php endif; ?>

        <section class="panel">

            <h2>
                <?php echo $clienteEditar ? "Editar Cliente" : "Nuevo Cliente"; ?>
            </h2>

            <form action="app/controllers/ClienteController.php" method="POST" class="form-grid">

                <input type="hidden" name="accion" value="<?php echo $clienteEditar ? "actualizar" : "registrar"; ?>">

                <?php if ($clienteEditar): ?>
                    <input type="hidden" name="id_cliente" value="<?php echo $clienteEditar["id_cliente"]; ?>">
                <?php endif; ?>

                <div>
                    <label>Nombre</label>
                    <input type="text" name="nombre" required
                           value="<?php echo htmlspecialchars($clienteEditar["nombre"] ?? ""); ?>">
                </div>

                <div>
                    <label>Apellido</label>
                    <input type="text" name="apellido" required
                           value="<?php echo htmlspecialchars($clienteEditar["apellido"] ?? ""); ?>">
                </div>

                <div>
                    <label>DNI / Pasaporte</label>
                    <input type="text" name="dni" required
                           value="<?php echo htmlspecialchars($clienteEditar["dni"] ?? ""); ?>">
                </div>

                <div>
                    <label>Teléfono</label>
                    <input type="text" name="telefono"
                           value="<?php echo htmlspecialchars($clienteEditar["telefono"] ?? ""); ?>">
                </div>

                <div>
                    <label>Correo</label>
                    <input type="email" name="email"
                           value="<?php echo htmlspecialchars($clienteEditar["email"] ?? ""); ?>">
                </div>

                <div>
                    <label>Puntos</label>
                    <input type="number" name="puntos" min="0"
                           value="<?php echo htmlspecialchars($clienteEditar["puntos"] ?? "0"); ?>">
                </div>

                <div class="form-boton">
                    <button type="submit">
                        <?php echo $clienteEditar ? "Actualizar Cliente" : "Registrar Cliente"; ?>
                    </button>
                </div>

                <?php if ($clienteEditar): ?>
                    <div class="form-boton">
                        <a href="clientes.php" class="btn-secundario">Cancelar edición</a>
                    </div>
                <?php endif; ?>

            </form>

        </section>

        <section class="panel">

            <h2>Buscar Cliente</h2>

            <form method="GET" action="clientes.php" class="busqueda-form">

                <input type="text" name="buscar" placeholder="Buscar por nombre, apellido o DNI"
                       value="<?php echo htmlspecialchars($buscar); ?>">

                <button type="submit">Buscar</button>

                <a href="clientes.php" class="btn-secundario">Limpiar</a>

            </form>

        </section>

        <section class="panel">

            <h2>Lista de Clientes</h2>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cliente</th>
                        <th>DNI</th>
                        <th>Teléfono</th>
                        <th>Correo</th>
                        <th>Puntos</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($clientes) > 0): ?>

                        <?php foreach ($clientes as $cliente): ?>

                            <tr>
                                <td><?php echo $cliente["id_cliente"]; ?></td>

                                <td>
                                    <?php echo htmlspecialchars($cliente["nombre"] . " " . $cliente["apellido"]); ?>
                                </td>

                                <td><?php echo htmlspecialchars($cliente["dni"]); ?></td>

                                <td><?php echo htmlspecialchars($cliente["telefono"]); ?></td>

                                <td><?php echo htmlspecialchars($cliente["email"]); ?></td>

                                <td><?php echo htmlspecialchars($cliente["puntos"]); ?></td>

                                <td>
                                    <?php if ($cliente["estado"] === "Activo"): ?>
                                        <span class="estado activo">Activo</span>
                                    <?php else: ?>
                                        <span class="estado inactivo">Inactivo</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a class="btn-tabla editar"
                                       href="clientes.php?editar=<?php echo $cliente["id_cliente"]; ?>">
                                        Editar
                                    </a>

                                    <?php if ($cliente["estado"] === "Activo"): ?>

                                        <form action="app/controllers/ClienteController.php"
                                              method="POST"
                                              class="form-inline"
                                              onsubmit="return confirm('¿Desea desactivar este cliente?');">

                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id_cliente" value="<?php echo $cliente["id_cliente"]; ?>">

                                            <button type="submit" class="btn-tabla eliminar">
                                                Desactivar
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <form action="app/controllers/ClienteController.php"
                                              method="POST"
                                              class="form-inline">

                                            <input type="hidden" name="accion" value="reactivar">
                                            <input type="hidden" name="id_cliente" value="<?php echo $cliente["id_cliente"]; ?>">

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
                                No se encontraron clientes registrados.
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
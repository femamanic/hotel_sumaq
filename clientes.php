<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

require_once "app/config/database.php";

$tituloPagina = "Gestión de Clientes";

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

require_once "app/views/includes/header.php";
require_once "app/views/includes/sidebar.php";

?>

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

        <div class="panel-header">
            <div>
                <h2>
                    <?php echo $clienteEditar ? "Editar Cliente" : "Nuevo Cliente"; ?>
                </h2>
                <p>
                    <?php echo $clienteEditar ? "Actualice la información del huésped seleccionado." : "Registre un nuevo huésped en el sistema."; ?>
                </p>
            </div>
        </div>

        <form action="app/controllers/ClienteController.php" method="POST" class="form-grid">

            <input type="hidden" name="accion" value="<?php echo $clienteEditar ? "actualizar" : "registrar"; ?>">

            <?php if ($clienteEditar): ?>
                <input type="hidden" name="id_cliente" value="<?php echo $clienteEditar["id_cliente"]; ?>">
            <?php endif; ?>

            <div>
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" required
                       value="<?php echo htmlspecialchars($clienteEditar["nombre"] ?? ""); ?>">
            </div>

            <div>
                <label for="apellido">Apellido</label>
                <input type="text" id="apellido" name="apellido" required
                       value="<?php echo htmlspecialchars($clienteEditar["apellido"] ?? ""); ?>">
            </div>

            <div>
                <label for="dni">DNI / Pasaporte</label>
                <input type="text" id="dni" name="dni" required
                       value="<?php echo htmlspecialchars($clienteEditar["dni"] ?? ""); ?>">
            </div>

            <div>
                <label for="telefono">Teléfono</label>
                <input type="text" id="telefono" name="telefono"
                       value="<?php echo htmlspecialchars($clienteEditar["telefono"] ?? ""); ?>">
            </div>

            <div>
                <label for="email">Correo</label>
                <input type="email" id="email" name="email"
                       value="<?php echo htmlspecialchars($clienteEditar["email"] ?? ""); ?>">
            </div>

            <div>
                <label for="puntos">Puntos</label>
                <input type="number" id="puntos" name="puntos" min="0"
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

    <section class="panel panel-busqueda">

        <div class="panel-header">
            <div>
                <h2>Buscar Cliente</h2>
                <p>Filtre huéspedes por nombre, apellido o documento.</p>
            </div>
        </div>

        <form method="GET" action="clientes.php" class="busqueda-form">

            <input type="text" id="buscar" name="buscar"
                   placeholder="Buscar por nombre, apellido o DNI"
                   value="<?php echo htmlspecialchars($buscar); ?>">

            <button type="submit">Buscar</button>

            <a href="clientes.php" class="btn-secundario">Limpiar</a>

        </form>

    </section>

    <section class="panel">

        <div class="panel-header">
            <div>
                <h2>Lista de Clientes</h2>
                <p>Clientes registrados en el sistema hotelero.</p>
            </div>
        </div>

        <div class="tabla-responsive">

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
                                              data-confirm="¿Desea desactivar este cliente?">

                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id_cliente" value="<?php echo $cliente["id_cliente"]; ?>">

                                            <button type="submit" class="btn-tabla eliminar">
                                                Desactivar
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <form action="app/controllers/ClienteController.php"
                                              method="POST"
                                              class="form-inline"
                                              data-confirm="¿Desea reactivar este cliente?">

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

        </div>

    </section>

</main>

<?php require_once "app/views/includes/footer.php"; ?>
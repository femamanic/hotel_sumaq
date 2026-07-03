<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

require_once "app/config/database.php";

$tituloPagina = "Gestión de Habitaciones";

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

$habitacionesPorPiso = [];

foreach ($habitaciones as $habitacion) {
    $numeroHabitacion = (string) $habitacion["numero"];
    $piso = substr($numeroHabitacion, 0, 1);

    if ($piso === "") {
        $piso = "Sin piso";
    }

    $habitacionesPorPiso[$piso][] = $habitacion;
}

ksort($habitacionesPorPiso);

$totalHabitaciones = $pdo->query("SELECT COUNT(*) FROM habitaciones")->fetchColumn();
$totalDisponibles = $pdo->query("SELECT COUNT(*) FROM habitaciones WHERE estado = 'Disponible'")->fetchColumn();
$totalOcupadas = $pdo->query("SELECT COUNT(*) FROM habitaciones WHERE estado = 'Ocupada'")->fetchColumn();
$totalMantenimiento = $pdo->query("SELECT COUNT(*) FROM habitaciones WHERE estado = 'Mantenimiento'")->fetchColumn();

$rol = $_SESSION["rol"];
$nombreUsuario = $_SESSION["nombre"];

require_once "app/views/includes/header.php";
require_once "app/views/includes/sidebar.php";

?>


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
                <label for="numero">Número</label>
                <input type="text" id="numero" name="numero" required
                        value="<?php echo htmlspecialchars($habitacionEditar["numero"] ?? ""); ?>">
            </div>

            <div>
                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo" required>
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
                <label for="capacidad">Capacidad</label>
                <input type="number" id="capacidad" name="capacidad" min="1" required
                       value="<?php echo htmlspecialchars($habitacionEditar["capacidad"] ?? "1"); ?>">
            </div>

            <div>
                <label for="precio_noche">Precio por noche</label>
                <input type="number" id="precio_noche" name="precio_noche" step="0.01" min="0" required
                       value="<?php echo htmlspecialchars($habitacionEditar["precio_noche"] ?? "0.00"); ?>">
            </div>

            <div>
                <label for="estado">Estado</label>
                <select id="estado" name="estado" required>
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

            <input type="text" id="buscar" name="buscar" placeholder="Buscar por número, tipo o estado"
                   value="<?php echo htmlspecialchars($buscar); ?>">

            <button type="submit">Buscar</button>

            <a href="habitaciones.php" class="btn-secundario">Limpiar</a>

        </form>

    </section>

    <section class="panel habitaciones-panel">

        <div class="habitaciones-encabezado">
            <h2>Vista de Habitaciones</h2>
            <p>Distribución visual por piso, estado y disponibilidad.</p>
        </div>

        <?php if (count($habitacionesPorPiso) > 0): ?>

            <?php foreach ($habitacionesPorPiso as $piso => $listaHabitaciones): ?>

                <section class="piso-seccion">

                    <h2 class="piso-titulo">PISO <?php echo htmlspecialchars($piso); ?></h2>

                    <div class="habitaciones-grid">

                        <?php foreach ($listaHabitaciones as $habitacion): ?>

                            <?php
                                $estadoOriginal = $habitacion["estado"];
                                $estadoClase = strtolower(str_replace(" ", "", $estadoOriginal));

                                $icono = "🛏️";

                                if ($estadoOriginal === "Disponible") {
                                    $icono = "✅";
                                } elseif ($estadoOriginal === "Ocupada") {
                                    $icono = "🛏️";
                                } elseif ($estadoOriginal === "Reservada") {
                                    $icono = "📌";
                                } elseif ($estadoOriginal === "Limpieza") {
                                    $icono = "🧹";
                                } elseif ($estadoOriginal === "Mantenimiento") {
                                    $icono = "🛠️";
                                }
                            ?>

                            <article class="habitacion-card">

                                <div class="habitacion-card-header">

                                    <div class="habitacion-info">
                                        <h3>NRO: <?php echo htmlspecialchars($habitacion["numero"]); ?></h3>
                                        <p>Tipo: <?php echo htmlspecialchars($habitacion["tipo"]); ?></p>
                                        <small>Capacidad: <?php echo htmlspecialchars($habitacion["capacidad"]); ?> persona(s)</small>
                                    </div>

                                    <div class="habitacion-icono <?php echo $estadoClase; ?>">
                                        <?php echo $icono; ?>
                                    </div>

                                </div>

                                <div class="habitacion-estado <?php echo $estadoClase; ?>">
                                    <?php echo htmlspecialchars($estadoOriginal); ?>
                                </div>

                                <div class="habitacion-card-footer">

                                    <div class="habitacion-precio">
                                        S/ <?php echo number_format($habitacion["precio_noche"], 2); ?>
                                    </div>

                                    <div class="habitacion-acciones">
                                        <a class="btn-card"
                                        href="habitaciones.php?editar=<?php echo $habitacion["id_habitacion"]; ?>">
                                            Editar
                                        </a>

                                        <?php if ($estadoOriginal === "Disponible"): ?>
                                            <a class="btn-card"
                                            href="reservas.php">
                                                Reservar
                                            </a>
                                        <?php else: ?>
                                            <button type="button" class="btn-card deshabilitado" disabled>
                                                Reservar
                                            </button>
                                        <?php endif; ?>
                                    </div>

                                </div>

                                <div class="habitacion-admin-actions">

                                    <form action="app/controllers/HabitacionController.php"
                                        method="POST"
                                        class="form-inline"
                                        data-confirm="¿Cambiar esta habitación a disponible?">

                                        <input type="hidden" name="accion" value="cambiar_estado">
                                        <input type="hidden" name="id_habitacion" value="<?php echo $habitacion["id_habitacion"]; ?>">
                                        <input type="hidden" name="estado" value="Disponible">

                                        <button type="submit" class="btn-mini disponible">
                                            Disponible
                                        </button>

                                    </form>

                                    <form action="app/controllers/HabitacionController.php"
                                        method="POST"
                                        class="form-inline"
                                        data-confirm="¿Cambiar esta habitación a limpieza?">

                                        <input type="hidden" name="accion" value="cambiar_estado">
                                        <input type="hidden" name="id_habitacion" value="<?php echo $habitacion["id_habitacion"]; ?>">
                                        <input type="hidden" name="estado" value="Limpieza">

                                        <button type="submit" class="btn-mini limpieza">
                                            Limpieza
                                        </button>

                                    </form>

                                    <form action="app/controllers/HabitacionController.php"
                                        method="POST"
                                        class="form-inline"
                                        data-confirm="¿Enviar esta habitación a mantenimiento?">

                                        <input type="hidden" name="accion" value="mantenimiento">
                                        <input type="hidden" name="id_habitacion" value="<?php echo $habitacion["id_habitacion"]; ?>">

                                        <button type="submit" class="btn-mini mantenimiento">
                                            Mantenimiento
                                        </button>

                                    </form>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                </section>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="texto-centro">
                No se encontraron habitaciones registradas.
            </p>

        <?php endif; ?>

    </section>

</main>

<?php require_once "app/views/includes/footer.php"; ?>
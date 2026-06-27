<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../../index.php");
    exit;
}

require_once "../config/database.php";

$accion = $_POST["accion"] ?? "";

try {

    if ($accion === "registrar") {

        $numero = trim($_POST["numero"] ?? "");
        $tipo = trim($_POST["tipo"] ?? "");
        $capacidad = intval($_POST["capacidad"] ?? 0);
        $precio_noche = floatval($_POST["precio_noche"] ?? 0);
        $estado = trim($_POST["estado"] ?? "Disponible");

        if ($numero === "" || $tipo === "" || $capacidad <= 0 || $precio_noche < 0) {
            header("Location: ../../habitaciones.php?mensaje=error");
            exit;
        }

        $sqlVerificar = "SELECT COUNT(*) FROM habitaciones WHERE numero = :numero";
        $stmtVerificar = $pdo->prepare($sqlVerificar);
        $stmtVerificar->execute([":numero" => $numero]);

        if ($stmtVerificar->fetchColumn() > 0) {
            header("Location: ../../habitaciones.php?mensaje=duplicado");
            exit;
        }

        $sql = "INSERT INTO habitaciones(numero, tipo, capacidad, precio_noche, estado)
                VALUES(:numero, :tipo, :capacidad, :precio_noche, :estado)";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":numero" => $numero,
            ":tipo" => $tipo,
            ":capacidad" => $capacidad,
            ":precio_noche" => $precio_noche,
            ":estado" => $estado
        ]);

        header("Location: ../../habitaciones.php?mensaje=registrado");
        exit;
    }

    if ($accion === "actualizar") {

        $id_habitacion = intval($_POST["id_habitacion"] ?? 0);
        $numero = trim($_POST["numero"] ?? "");
        $tipo = trim($_POST["tipo"] ?? "");
        $capacidad = intval($_POST["capacidad"] ?? 0);
        $precio_noche = floatval($_POST["precio_noche"] ?? 0);
        $estado = trim($_POST["estado"] ?? "Disponible");

        if ($id_habitacion <= 0 || $numero === "" || $tipo === "" || $capacidad <= 0 || $precio_noche < 0) {
            header("Location: ../../habitaciones.php?mensaje=error");
            exit;
        }

        $sqlVerificar = "SELECT COUNT(*) FROM habitaciones
                         WHERE numero = :numero
                         AND id_habitacion != :id_habitacion";

        $stmtVerificar = $pdo->prepare($sqlVerificar);

        $stmtVerificar->execute([
            ":numero" => $numero,
            ":id_habitacion" => $id_habitacion
        ]);

        if ($stmtVerificar->fetchColumn() > 0) {
            header("Location: ../../habitaciones.php?mensaje=duplicado");
            exit;
        }

        $sql = "UPDATE habitaciones
                SET numero = :numero,
                    tipo = :tipo,
                    capacidad = :capacidad,
                    precio_noche = :precio_noche,
                    estado = :estado
                WHERE id_habitacion = :id_habitacion";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":numero" => $numero,
            ":tipo" => $tipo,
            ":capacidad" => $capacidad,
            ":precio_noche" => $precio_noche,
            ":estado" => $estado,
            ":id_habitacion" => $id_habitacion
        ]);

        header("Location: ../../habitaciones.php?mensaje=actualizado");
        exit;
    }

    if ($accion === "cambiar_estado") {

        $id_habitacion = intval($_POST["id_habitacion"] ?? 0);
        $estado = trim($_POST["estado"] ?? "");

        $estadosPermitidos = ["Disponible", "Ocupada", "Reservada", "Limpieza", "Mantenimiento"];

        if ($id_habitacion <= 0 || !in_array($estado, $estadosPermitidos)) {
            header("Location: ../../habitaciones.php?mensaje=error");
            exit;
        }

        $sql = "UPDATE habitaciones
                SET estado = :estado
                WHERE id_habitacion = :id_habitacion";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":estado" => $estado,
            ":id_habitacion" => $id_habitacion
        ]);

        header("Location: ../../habitaciones.php?mensaje=estado");
        exit;
    }

    if ($accion === "mantenimiento") {

        $id_habitacion = intval($_POST["id_habitacion"] ?? 0);

        if ($id_habitacion <= 0) {
            header("Location: ../../habitaciones.php?mensaje=error");
            exit;
        }

        $pdo->beginTransaction();

        $sqlMantenimiento = "INSERT INTO mantenimientos(id_habitacion, descripcion, fecha_programada, estado)
                             VALUES(:id_habitacion, :descripcion, CURDATE(), 'Pendiente')";

        $stmtMantenimiento = $pdo->prepare($sqlMantenimiento);

        $stmtMantenimiento->execute([
            ":id_habitacion" => $id_habitacion,
            ":descripcion" => "Mantenimiento programado desde el módulo de habitaciones."
        ]);

        $sqlHabitacion = "UPDATE habitaciones
                          SET estado = 'Mantenimiento'
                          WHERE id_habitacion = :id_habitacion";

        $stmtHabitacion = $pdo->prepare($sqlHabitacion);
        $stmtHabitacion->execute([":id_habitacion" => $id_habitacion]);

        $pdo->commit();

        header("Location: ../../habitaciones.php?mensaje=mantenimiento");
        exit;
    }

    header("Location: ../../habitaciones.php?mensaje=error");
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header("Location: ../../habitaciones.php?mensaje=error");
    exit;
}
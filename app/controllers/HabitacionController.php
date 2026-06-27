<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../../index.php");
    exit;
}

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../habitaciones.php?mensaje=error");
    exit;
}

function redirigirHabitacion($mensaje)
{
    header("Location: ../../habitaciones.php?mensaje=" . $mensaje);
    exit;
}

$accion = $_POST["accion"] ?? "";

$tiposPermitidos = ["Simple", "Doble", "Matrimonial", "Suite"];
$estadosPermitidos = ["Disponible", "Ocupada", "Reservada", "Limpieza", "Mantenimiento"];

try {

    if ($accion === "registrar") {

        $numero = trim($_POST["numero"] ?? "");
        $tipo = trim($_POST["tipo"] ?? "");
        $capacidad = intval($_POST["capacidad"] ?? 0);
        $precio_noche = floatval($_POST["precio_noche"] ?? 0);
        $estado = trim($_POST["estado"] ?? "Disponible");

        if (
            $numero === "" ||
            $tipo === "" ||
            $capacidad <= 0 ||
            $precio_noche < 0 ||
            !in_array($tipo, $tiposPermitidos, true) ||
            !in_array($estado, $estadosPermitidos, true)
        ) {
            redirigirHabitacion("error");
        }

        $sqlVerificar = "SELECT COUNT(*) 
                         FROM habitaciones 
                         WHERE numero = :numero";

        $stmtVerificar = $pdo->prepare($sqlVerificar);
        $stmtVerificar->execute([
            ":numero" => $numero
        ]);

        if ($stmtVerificar->fetchColumn() > 0) {
            redirigirHabitacion("duplicado");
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

        redirigirHabitacion("registrado");
    }

    if ($accion === "actualizar") {

        $id_habitacion = intval($_POST["id_habitacion"] ?? 0);
        $numero = trim($_POST["numero"] ?? "");
        $tipo = trim($_POST["tipo"] ?? "");
        $capacidad = intval($_POST["capacidad"] ?? 0);
        $precio_noche = floatval($_POST["precio_noche"] ?? 0);
        $estado = trim($_POST["estado"] ?? "Disponible");

        if (
            $id_habitacion <= 0 ||
            $numero === "" ||
            $tipo === "" ||
            $capacidad <= 0 ||
            $precio_noche < 0 ||
            !in_array($tipo, $tiposPermitidos, true) ||
            !in_array($estado, $estadosPermitidos, true)
        ) {
            redirigirHabitacion("error");
        }

        $sqlVerificar = "SELECT COUNT(*) 
                         FROM habitaciones
                         WHERE numero = :numero
                         AND id_habitacion != :id_habitacion";

        $stmtVerificar = $pdo->prepare($sqlVerificar);

        $stmtVerificar->execute([
            ":numero" => $numero,
            ":id_habitacion" => $id_habitacion
        ]);

        if ($stmtVerificar->fetchColumn() > 0) {
            redirigirHabitacion("duplicado");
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

        redirigirHabitacion("actualizado");
    }

    if ($accion === "cambiar_estado") {

        $id_habitacion = intval($_POST["id_habitacion"] ?? 0);
        $estado = trim($_POST["estado"] ?? "");

        if (
            $id_habitacion <= 0 ||
            !in_array($estado, $estadosPermitidos, true)
        ) {
            redirigirHabitacion("error");
        }

        $sql = "UPDATE habitaciones
                SET estado = :estado
                WHERE id_habitacion = :id_habitacion";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":estado" => $estado,
            ":id_habitacion" => $id_habitacion
        ]);

        redirigirHabitacion("estado");
    }

    if ($accion === "mantenimiento") {

        $id_habitacion = intval($_POST["id_habitacion"] ?? 0);

        if ($id_habitacion <= 0) {
            redirigirHabitacion("error");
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

        $stmtHabitacion->execute([
            ":id_habitacion" => $id_habitacion
        ]);

        $pdo->commit();

        redirigirHabitacion("mantenimiento");
    }

    redirigirHabitacion("error");

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    redirigirHabitacion("error");

}
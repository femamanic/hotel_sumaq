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

        $id_cliente = intval($_POST["id_cliente"] ?? 0);
        $id_habitacion = intval($_POST["id_habitacion"] ?? 0);
        $fecha_ingreso = $_POST["fecha_ingreso"] ?? "";
        $fecha_salida = $_POST["fecha_salida"] ?? "";
        $cantidad_personas = intval($_POST["cantidad_personas"] ?? 0);

        if ($id_cliente <= 0 || $id_habitacion <= 0 || $fecha_ingreso === "" || $fecha_salida === "" || $cantidad_personas <= 0) {
            header("Location: ../../reservas.php?mensaje=error");
            exit;
        }

        if ($fecha_salida <= $fecha_ingreso) {
            header("Location: ../../reservas.php?mensaje=fechas");
            exit;
        }

        $sqlHabitacion = "SELECT capacidad, estado 
                          FROM habitaciones 
                          WHERE id_habitacion = :id_habitacion";

        $stmtHabitacion = $pdo->prepare($sqlHabitacion);
        $stmtHabitacion->execute([":id_habitacion" => $id_habitacion]);
        $habitacion = $stmtHabitacion->fetch(PDO::FETCH_ASSOC);

        if (!$habitacion) {
            header("Location: ../../reservas.php?mensaje=error");
            exit;
        }

        if ($cantidad_personas > intval($habitacion["capacidad"])) {
            header("Location: ../../reservas.php?mensaje=capacidad");
            exit;
        }

        if ($habitacion["estado"] === "Mantenimiento") {
            header("Location: ../../reservas.php?mensaje=ocupada");
            exit;
        }

        /*
            Verificación de choque de fechas.
            Detecta si existe otra reserva activa para la misma habitación
            dentro del rango solicitado.
        */
        $sqlDisponibilidad = "SELECT COUNT(*) 
                              FROM reservas
                              WHERE id_habitacion = :id_habitacion
                              AND estado IN ('Reservada', 'Check-in')
                              AND (
                                    :fecha_ingreso < fecha_salida
                                    AND :fecha_salida > fecha_ingreso
                                  )";

        $stmtDisponibilidad = $pdo->prepare($sqlDisponibilidad);

        $stmtDisponibilidad->execute([
            ":id_habitacion" => $id_habitacion,
            ":fecha_ingreso" => $fecha_ingreso,
            ":fecha_salida" => $fecha_salida
        ]);

        if ($stmtDisponibilidad->fetchColumn() > 0) {
            header("Location: ../../reservas.php?mensaje=ocupada");
            exit;
        }

        $pdo->beginTransaction();

        $sqlReserva = "INSERT INTO reservas(
                            id_cliente,
                            id_habitacion,
                            fecha_ingreso,
                            fecha_salida,
                            cantidad_personas,
                            estado
                       )
                       VALUES(
                            :id_cliente,
                            :id_habitacion,
                            :fecha_ingreso,
                            :fecha_salida,
                            :cantidad_personas,
                            'Reservada'
                       )";

        $stmtReserva = $pdo->prepare($sqlReserva);

        $stmtReserva->execute([
            ":id_cliente" => $id_cliente,
            ":id_habitacion" => $id_habitacion,
            ":fecha_ingreso" => $fecha_ingreso,
            ":fecha_salida" => $fecha_salida,
            ":cantidad_personas" => $cantidad_personas
        ]);

        $sqlActualizarHabitacion = "UPDATE habitaciones
                                    SET estado = 'Reservada'
                                    WHERE id_habitacion = :id_habitacion";

        $stmtActualizarHabitacion = $pdo->prepare($sqlActualizarHabitacion);
        $stmtActualizarHabitacion->execute([":id_habitacion" => $id_habitacion]);

        $pdo->commit();

        header("Location: ../../reservas.php?mensaje=registrado");
        exit;
    }

    if ($accion === "checkin") {

        $id_reserva = intval($_POST["id_reserva"] ?? 0);

        if ($id_reserva <= 0) {
            header("Location: ../../reservas.php?mensaje=error");
            exit;
        }

        $sqlBuscar = "SELECT id_habitacion 
                      FROM reservas 
                      WHERE id_reserva = :id_reserva
                      AND estado = 'Reservada'";

        $stmtBuscar = $pdo->prepare($sqlBuscar);
        $stmtBuscar->execute([":id_reserva" => $id_reserva]);
        $reserva = $stmtBuscar->fetch(PDO::FETCH_ASSOC);

        if (!$reserva) {
            header("Location: ../../reservas.php?mensaje=error");
            exit;
        }

        $pdo->beginTransaction();

        $sqlReserva = "UPDATE reservas
                       SET estado = 'Check-in'
                       WHERE id_reserva = :id_reserva";

        $stmtReserva = $pdo->prepare($sqlReserva);
        $stmtReserva->execute([":id_reserva" => $id_reserva]);

        $sqlHabitacion = "UPDATE habitaciones
                          SET estado = 'Ocupada'
                          WHERE id_habitacion = :id_habitacion";

        $stmtHabitacion = $pdo->prepare($sqlHabitacion);
        $stmtHabitacion->execute([":id_habitacion" => $reserva["id_habitacion"]]);

        $pdo->commit();

        header("Location: ../../reservas.php?mensaje=checkin");
        exit;
    }

    if ($accion === "finalizar") {

        $id_reserva = intval($_POST["id_reserva"] ?? 0);

        if ($id_reserva <= 0) {
            header("Location: ../../reservas.php?mensaje=error");
            exit;
        }

        $sqlBuscar = "SELECT id_habitacion 
                      FROM reservas 
                      WHERE id_reserva = :id_reserva
                      AND estado = 'Check-in'";

        $stmtBuscar = $pdo->prepare($sqlBuscar);
        $stmtBuscar->execute([":id_reserva" => $id_reserva]);
        $reserva = $stmtBuscar->fetch(PDO::FETCH_ASSOC);

        if (!$reserva) {
            header("Location: ../../reservas.php?mensaje=error");
            exit;
        }

        $pdo->beginTransaction();

        $sqlReserva = "UPDATE reservas
                       SET estado = 'Finalizada'
                       WHERE id_reserva = :id_reserva";

        $stmtReserva = $pdo->prepare($sqlReserva);
        $stmtReserva->execute([":id_reserva" => $id_reserva]);

        /*
            Al finalizar, la habitación pasa a Limpieza.
            Luego desde el módulo Habitaciones se puede volver a Disponible.
        */
        $sqlHabitacion = "UPDATE habitaciones
                          SET estado = 'Limpieza'
                          WHERE id_habitacion = :id_habitacion";

        $stmtHabitacion = $pdo->prepare($sqlHabitacion);
        $stmtHabitacion->execute([":id_habitacion" => $reserva["id_habitacion"]]);

        $pdo->commit();

        header("Location: ../../reservas.php?mensaje=finalizada");
        exit;
    }

    if ($accion === "cancelar") {

        $id_reserva = intval($_POST["id_reserva"] ?? 0);

        if ($id_reserva <= 0) {
            header("Location: ../../reservas.php?mensaje=error");
            exit;
        }

        $sqlBuscar = "SELECT id_habitacion 
                      FROM reservas 
                      WHERE id_reserva = :id_reserva
                      AND estado = 'Reservada'";

        $stmtBuscar = $pdo->prepare($sqlBuscar);
        $stmtBuscar->execute([":id_reserva" => $id_reserva]);
        $reserva = $stmtBuscar->fetch(PDO::FETCH_ASSOC);

        if (!$reserva) {
            header("Location: ../../reservas.php?mensaje=error");
            exit;
        }

        $pdo->beginTransaction();

        $sqlReserva = "UPDATE reservas
                       SET estado = 'Cancelada'
                       WHERE id_reserva = :id_reserva";

        $stmtReserva = $pdo->prepare($sqlReserva);
        $stmtReserva->execute([":id_reserva" => $id_reserva]);

        $sqlHabitacion = "UPDATE habitaciones
                          SET estado = 'Disponible'
                          WHERE id_habitacion = :id_habitacion";

        $stmtHabitacion = $pdo->prepare($sqlHabitacion);
        $stmtHabitacion->execute([":id_habitacion" => $reserva["id_habitacion"]]);

        $pdo->commit();

        header("Location: ../../reservas.php?mensaje=cancelada");
        exit;
    }

    header("Location: ../../reservas.php?mensaje=error");
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header("Location: ../../reservas.php?mensaje=error");
    exit;
}
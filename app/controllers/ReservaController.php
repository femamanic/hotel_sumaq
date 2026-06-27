<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../../index.php");
    exit;
}

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../reservas.php?mensaje=error");
    exit;
}

function redirigirReserva($mensaje)
{
    header("Location: ../../reservas.php?mensaje=" . $mensaje);
    exit;
}

function fechaValida($fecha)
{
    $formato = DateTime::createFromFormat("Y-m-d", $fecha);
    return $formato && $formato->format("Y-m-d") === $fecha;
}

$accion = $_POST["accion"] ?? "";

try {

    if ($accion === "registrar") {

        $id_cliente = intval($_POST["id_cliente"] ?? 0);
        $id_habitacion = intval($_POST["id_habitacion"] ?? 0);
        $fecha_ingreso = $_POST["fecha_ingreso"] ?? "";
        $fecha_salida = $_POST["fecha_salida"] ?? "";
        $cantidad_personas = intval($_POST["cantidad_personas"] ?? 0);

        if (
            $id_cliente <= 0 ||
            $id_habitacion <= 0 ||
            $fecha_ingreso === "" ||
            $fecha_salida === "" ||
            $cantidad_personas <= 0
        ) {
            redirigirReserva("error");
        }

        if (!fechaValida($fecha_ingreso) || !fechaValida($fecha_salida)) {
            redirigirReserva("fechas");
        }

        if ($fecha_salida <= $fecha_ingreso) {
            redirigirReserva("fechas");
        }

        $sqlCliente = "SELECT id_cliente 
                       FROM clientes 
                       WHERE id_cliente = :id_cliente
                       AND estado = 'Activo'";

        $stmtCliente = $pdo->prepare($sqlCliente);

        $stmtCliente->execute([
            ":id_cliente" => $id_cliente
        ]);

        $cliente = $stmtCliente->fetch(PDO::FETCH_ASSOC);

        if (!$cliente) {
            redirigirReserva("error");
        }

        $sqlHabitacion = "SELECT capacidad, estado 
                          FROM habitaciones 
                          WHERE id_habitacion = :id_habitacion";

        $stmtHabitacion = $pdo->prepare($sqlHabitacion);

        $stmtHabitacion->execute([
            ":id_habitacion" => $id_habitacion
        ]);

        $habitacion = $stmtHabitacion->fetch(PDO::FETCH_ASSOC);

        if (!$habitacion) {
            redirigirReserva("error");
        }

        if ($cantidad_personas > intval($habitacion["capacidad"])) {
            redirigirReserva("capacidad");
        }

        if ($habitacion["estado"] === "Mantenimiento") {
            redirigirReserva("ocupada");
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
            redirigirReserva("ocupada");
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

        $stmtActualizarHabitacion->execute([
            ":id_habitacion" => $id_habitacion
        ]);

        $pdo->commit();

        redirigirReserva("registrado");
    }

    if ($accion === "checkin") {

        $id_reserva = intval($_POST["id_reserva"] ?? 0);

        if ($id_reserva <= 0) {
            redirigirReserva("error");
        }

        $sqlBuscar = "SELECT id_habitacion 
                      FROM reservas 
                      WHERE id_reserva = :id_reserva
                      AND estado = 'Reservada'";

        $stmtBuscar = $pdo->prepare($sqlBuscar);

        $stmtBuscar->execute([
            ":id_reserva" => $id_reserva
        ]);

        $reserva = $stmtBuscar->fetch(PDO::FETCH_ASSOC);

        if (!$reserva) {
            redirigirReserva("error");
        }

        $pdo->beginTransaction();

        $sqlReserva = "UPDATE reservas
                       SET estado = 'Check-in'
                       WHERE id_reserva = :id_reserva";

        $stmtReserva = $pdo->prepare($sqlReserva);

        $stmtReserva->execute([
            ":id_reserva" => $id_reserva
        ]);

        $sqlHabitacion = "UPDATE habitaciones
                          SET estado = 'Ocupada'
                          WHERE id_habitacion = :id_habitacion";

        $stmtHabitacion = $pdo->prepare($sqlHabitacion);

        $stmtHabitacion->execute([
            ":id_habitacion" => $reserva["id_habitacion"]
        ]);

        $pdo->commit();

        redirigirReserva("checkin");
    }

    if ($accion === "finalizar") {

        $id_reserva = intval($_POST["id_reserva"] ?? 0);

        if ($id_reserva <= 0) {
            redirigirReserva("error");
        }

        $sqlBuscar = "SELECT id_habitacion 
                      FROM reservas 
                      WHERE id_reserva = :id_reserva
                      AND estado = 'Check-in'";

        $stmtBuscar = $pdo->prepare($sqlBuscar);

        $stmtBuscar->execute([
            ":id_reserva" => $id_reserva
        ]);

        $reserva = $stmtBuscar->fetch(PDO::FETCH_ASSOC);

        if (!$reserva) {
            redirigirReserva("error");
        }

        $pdo->beginTransaction();

        $sqlReserva = "UPDATE reservas
                       SET estado = 'Finalizada'
                       WHERE id_reserva = :id_reserva";

        $stmtReserva = $pdo->prepare($sqlReserva);

        $stmtReserva->execute([
            ":id_reserva" => $id_reserva
        ]);

        /*
            Al finalizar, la habitación pasa a Limpieza.
            Luego desde el módulo Habitaciones se puede volver a Disponible.
        */
        $sqlHabitacion = "UPDATE habitaciones
                          SET estado = 'Limpieza'
                          WHERE id_habitacion = :id_habitacion";

        $stmtHabitacion = $pdo->prepare($sqlHabitacion);

        $stmtHabitacion->execute([
            ":id_habitacion" => $reserva["id_habitacion"]
        ]);

        $pdo->commit();

        redirigirReserva("finalizada");
    }

    if ($accion === "cancelar") {

        $id_reserva = intval($_POST["id_reserva"] ?? 0);

        if ($id_reserva <= 0) {
            redirigirReserva("error");
        }

        $sqlBuscar = "SELECT id_habitacion 
                      FROM reservas 
                      WHERE id_reserva = :id_reserva
                      AND estado = 'Reservada'";

        $stmtBuscar = $pdo->prepare($sqlBuscar);

        $stmtBuscar->execute([
            ":id_reserva" => $id_reserva
        ]);

        $reserva = $stmtBuscar->fetch(PDO::FETCH_ASSOC);

        if (!$reserva) {
            redirigirReserva("error");
        }

        $pdo->beginTransaction();

        $sqlReserva = "UPDATE reservas
                       SET estado = 'Cancelada'
                       WHERE id_reserva = :id_reserva";

        $stmtReserva = $pdo->prepare($sqlReserva);

        $stmtReserva->execute([
            ":id_reserva" => $id_reserva
        ]);

        $sqlHabitacion = "UPDATE habitaciones
                          SET estado = 'Disponible'
                          WHERE id_habitacion = :id_habitacion";

        $stmtHabitacion = $pdo->prepare($sqlHabitacion);

        $stmtHabitacion->execute([
            ":id_habitacion" => $reserva["id_habitacion"]
        ]);

        $pdo->commit();

        redirigirReserva("cancelada");
    }

    redirigirReserva("error");

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    redirigirReserva("error");

}
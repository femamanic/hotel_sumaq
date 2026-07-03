<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../../index.php");
    exit;
}

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../pagos.php?mensaje=error");
    exit;
}

function redirigirPago($mensaje)
{
    header("Location: ../../pagos.php?mensaje=" . $mensaje);
    exit;
}

/*
    Función para generar un número de boleta único
    usando la fecha actual y el ID del pago.
*/
function generarNumeroBoleta($id_pago)
{
    return "BOL-" . date("Ymd") . "-" . str_pad($id_pago, 5, "0", STR_PAD_LEFT);
}

$accion = $_POST["accion"] ?? "";

$metodosPermitidos = ["Efectivo", "Tarjeta", "Yape", "Plin", "Transferencia"];
$estadosPermitidos = ["Pagado", "Pendiente"];

try {

    /*
        Registrar un nuevo pago.
        Si el estado es Pagado, también se genera una boleta.
        Si el estado es Pendiente, la boleta se genera luego al marcarlo como Pagado.
    */
    if ($accion === "registrar") {

        $id_reserva = intval($_POST["id_reserva"] ?? 0);
        $monto_total = floatval($_POST["monto_total"] ?? 0);
        $descuento = floatval($_POST["descuento"] ?? 0);
        $metodo_pago = trim($_POST["metodo_pago"] ?? "");
        $estado = trim($_POST["estado"] ?? "Pagado");

        if (
            $id_reserva <= 0 ||
            $monto_total <= 0 ||
            $descuento < 0 ||
            $descuento > $monto_total ||
            !in_array($metodo_pago, $metodosPermitidos, true) ||
            !in_array($estado, $estadosPermitidos, true)
        ) {
            redirigirPago("monto");
        }

        $monto_final = $monto_total - $descuento;

        /*
            Verificar que la reserva exista antes de registrar el pago.
        */
        $sqlReserva = "SELECT id_reserva 
                       FROM reservas 
                       WHERE id_reserva = :id_reserva";

        $stmtReserva = $pdo->prepare($sqlReserva);

        $stmtReserva->execute([
            ":id_reserva" => $id_reserva
        ]);

        $reserva = $stmtReserva->fetch(PDO::FETCH_ASSOC);

        if (!$reserva) {
            redirigirPago("error");
        }

        $pdo->beginTransaction();

        $sqlPago = "INSERT INTO pagos(
                        id_reserva,
                        monto_total,
                        descuento,
                        monto_final,
                        metodo_pago,
                        estado
                    )
                    VALUES(
                        :id_reserva,
                        :monto_total,
                        :descuento,
                        :monto_final,
                        :metodo_pago,
                        :estado
                    )";

        $stmtPago = $pdo->prepare($sqlPago);

        $stmtPago->execute([
            ":id_reserva" => $id_reserva,
            ":monto_total" => $monto_total,
            ":descuento" => $descuento,
            ":monto_final" => $monto_final,
            ":metodo_pago" => $metodo_pago,
            ":estado" => $estado
        ]);

        $id_pago = $pdo->lastInsertId();

        /*
            Solo se genera boleta si el pago ya está confirmado como Pagado.
        */
        if ($estado === "Pagado") {

            $numero_boleta = generarNumeroBoleta($id_pago);

            $sqlBoleta = "INSERT INTO boletas(
                            id_pago,
                            numero_boleta,
                            total
                          )
                          VALUES(
                            :id_pago,
                            :numero_boleta,
                            :total
                          )";

            $stmtBoleta = $pdo->prepare($sqlBoleta);

            $stmtBoleta->execute([
                ":id_pago" => $id_pago,
                ":numero_boleta" => $numero_boleta,
                ":total" => $monto_final
            ]);
        }

        $pdo->commit();

        redirigirPago("registrado");
    }

    /*
        Cambiar un pago Pendiente a Pagado.
        En este momento se genera la boleta si aún no existe.
    */
    if ($accion === "marcar_pagado") {

        $id_pago = intval($_POST["id_pago"] ?? 0);

        if ($id_pago <= 0) {
            redirigirPago("error");
        }

        $sqlBuscar = "SELECT id_pago, monto_final
                      FROM pagos
                      WHERE id_pago = :id_pago
                      AND estado = 'Pendiente'";

        $stmtBuscar = $pdo->prepare($sqlBuscar);

        $stmtBuscar->execute([
            ":id_pago" => $id_pago
        ]);

        $pago = $stmtBuscar->fetch(PDO::FETCH_ASSOC);

        if (!$pago) {
            redirigirPago("error");
        }

        $pdo->beginTransaction();

        $sqlActualizar = "UPDATE pagos
                          SET estado = 'Pagado'
                          WHERE id_pago = :id_pago";

        $stmtActualizar = $pdo->prepare($sqlActualizar);

        $stmtActualizar->execute([
            ":id_pago" => $id_pago
        ]);

        /*
            Verificar si el pago ya tenía boleta.
            Si no tenía, se crea una nueva boleta.
        */
        $sqlExisteBoleta = "SELECT COUNT(*) 
                            FROM boletas 
                            WHERE id_pago = :id_pago";

        $stmtExisteBoleta = $pdo->prepare($sqlExisteBoleta);

        $stmtExisteBoleta->execute([
            ":id_pago" => $id_pago
        ]);

        if ($stmtExisteBoleta->fetchColumn() == 0) {

            $numero_boleta = generarNumeroBoleta($id_pago);

            $sqlBoleta = "INSERT INTO boletas(
                            id_pago,
                            numero_boleta,
                            total
                          )
                          VALUES(
                            :id_pago,
                            :numero_boleta,
                            :total
                          )";

            $stmtBoleta = $pdo->prepare($sqlBoleta);

            $stmtBoleta->execute([
                ":id_pago" => $id_pago,
                ":numero_boleta" => $numero_boleta,
                ":total" => $pago["monto_final"]
            ]);
        }

        $pdo->commit();

        redirigirPago("pagado");
    }

    /*
        Reembolsar un pago.
        Solo se puede reembolsar si el pago está en estado Pagado.
    */
    if ($accion === "reembolsar") {

        $id_pago = intval($_POST["id_pago"] ?? 0);

        if ($id_pago <= 0) {
            redirigirPago("error");
        }

        $sqlBuscar = "SELECT monto_final 
                      FROM pagos 
                      WHERE id_pago = :id_pago
                      AND estado = 'Pagado'";

        $stmtBuscar = $pdo->prepare($sqlBuscar);

        $stmtBuscar->execute([
            ":id_pago" => $id_pago
        ]);

        $pago = $stmtBuscar->fetch(PDO::FETCH_ASSOC);

        if (!$pago) {
            redirigirPago("error");
        }

        $pdo->beginTransaction();

        $sqlPago = "UPDATE pagos
                    SET estado = 'Reembolsado'
                    WHERE id_pago = :id_pago";

        $stmtPago = $pdo->prepare($sqlPago);

        $stmtPago->execute([
            ":id_pago" => $id_pago
        ]);

        $sqlReembolso = "INSERT INTO reembolsos(
                            id_pago,
                            motivo,
                            monto,
                            estado
                         )
                         VALUES(
                            :id_pago,
                            :motivo,
                            :monto,
                            'Aprobado'
                         )";

        $stmtReembolso = $pdo->prepare($sqlReembolso);

        $stmtReembolso->execute([
            ":id_pago" => $id_pago,
            ":motivo" => "Reembolso registrado desde el módulo de pagos.",
            ":monto" => $pago["monto_final"]
        ]);

        $pdo->commit();

        redirigirPago("reembolsado");
    }

    redirigirPago("error");

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    redirigirPago("error");

}
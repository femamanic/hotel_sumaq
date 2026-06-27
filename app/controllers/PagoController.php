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

        $id_reserva = intval($_POST["id_reserva"] ?? 0);
        $monto_total = floatval($_POST["monto_total"] ?? 0);
        $descuento = floatval($_POST["descuento"] ?? 0);
        $metodo_pago = trim($_POST["metodo_pago"] ?? "");
        $estado = trim($_POST["estado"] ?? "Pagado");

        $metodosPermitidos = ["Efectivo", "Tarjeta", "Yape", "Plin", "Transferencia"];
        $estadosPermitidos = ["Pagado", "Pendiente"];

        if (
            $id_reserva <= 0 ||
            $monto_total <= 0 ||
            $descuento < 0 ||
            $descuento > $monto_total ||
            !in_array($metodo_pago, $metodosPermitidos) ||
            !in_array($estado, $estadosPermitidos)
        ) {
            header("Location: ../../pagos.php?mensaje=monto");
            exit;
        }

        $monto_final = $monto_total - $descuento;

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

        $numero_boleta = "BOL-" . date("Ymd") . "-" . str_pad($id_pago, 5, "0", STR_PAD_LEFT);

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

        $pdo->commit();

        header("Location: ../../pagos.php?mensaje=registrado");
        exit;
    }

    if ($accion === "reembolsar") {

        $id_pago = intval($_POST["id_pago"] ?? 0);

        if ($id_pago <= 0) {
            header("Location: ../../pagos.php?mensaje=error");
            exit;
        }

        $sqlBuscar = "SELECT monto_final 
                      FROM pagos 
                      WHERE id_pago = :id_pago
                      AND estado = 'Pagado'";

        $stmtBuscar = $pdo->prepare($sqlBuscar);
        $stmtBuscar->execute([":id_pago" => $id_pago]);
        $pago = $stmtBuscar->fetch(PDO::FETCH_ASSOC);

        if (!$pago) {
            header("Location: ../../pagos.php?mensaje=error");
            exit;
        }

        $pdo->beginTransaction();

        $sqlPago = "UPDATE pagos
                    SET estado = 'Reembolsado'
                    WHERE id_pago = :id_pago";

        $stmtPago = $pdo->prepare($sqlPago);
        $stmtPago->execute([":id_pago" => $id_pago]);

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

        header("Location: ../../pagos.php?mensaje=reembolsado");
        exit;
    }

    header("Location: ../../pagos.php?mensaje=error");
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header("Location: ../../pagos.php?mensaje=error");
    exit;
}
<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../../index.php");
    exit;
}

if ($_SESSION["rol"] !== "Administrador") {
    header("Location: ../../dashboard.php");
    exit;
}

require_once "../config/database.php";

$accion = $_POST["accion"] ?? "";

try {

    if ($accion === "actualizar") {

        // Obtener y limpiar los datos enviados desde el formulario
        $nombre_hotel = trim($_POST["nombre_hotel"] ?? "");
        $moneda = trim($_POST["moneda"] ?? "");
        $impuesto = floatval($_POST["impuesto"] ?? 0);
        $hora_checkin = trim($_POST["hora_checkin"] ?? "");
        $hora_checkout = trim($_POST["hora_checkout"] ?? "");
        $politica_cancelacion = trim($_POST["politica_cancelacion"] ?? "");

        $monedasPermitidas = ["PEN", "USD"];

        if (
            $nombre_hotel === "" ||
            !in_array($moneda, $monedasPermitidas) ||
            $impuesto < 0 ||
            $impuesto > 100 ||
            $hora_checkin === "" ||
            $hora_checkout === "" ||
            $politica_cancelacion === ""
        ) {
            header("Location: ../../configuracion.php?mensaje=error");
            exit;
        }

        // Actualizar los parámetros generales del hotel
        $sql = "UPDATE parametros_hotel
                SET nombre_hotel = :nombre_hotel,
                    moneda = :moneda,
                    impuesto = :impuesto,
                    hora_checkin = :hora_checkin,
                    hora_checkout = :hora_checkout,
                    politica_cancelacion = :politica_cancelacion
                WHERE id_parametro = 1";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":nombre_hotel" => $nombre_hotel,
            ":moneda" => $moneda,
            ":impuesto" => $impuesto,
            ":hora_checkin" => $hora_checkin,
            ":hora_checkout" => $hora_checkout,
            ":politica_cancelacion" => $politica_cancelacion
        ]);

        header("Location: ../../configuracion.php?mensaje=actualizado");
        exit;
    }

    header("Location: ../../configuracion.php?mensaje=error");
    exit;

} catch (PDOException $e) {

    header("Location: ../../configuracion.php?mensaje=error");
    exit;
}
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

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../configuracion.php?mensaje=error");
    exit;
}

function redirigirConfiguracion($mensaje)
{
    header("Location: ../../configuracion.php?mensaje=" . $mensaje);
    exit;
}

function horaValida($hora)
{
    return preg_match("/^([01][0-9]|2[0-3]):[0-5][0-9]$/", $hora);
}

$accion = $_POST["accion"] ?? "";

$monedasPermitidas = ["PEN", "USD"];

try {

    if ($accion === "actualizar") {

        $nombre_hotel = trim($_POST["nombre_hotel"] ?? "");
        $moneda = trim($_POST["moneda"] ?? "");
        $impuesto = floatval($_POST["impuesto"] ?? 0);
        $hora_checkin = trim($_POST["hora_checkin"] ?? "");
        $hora_checkout = trim($_POST["hora_checkout"] ?? "");
        $politica_cancelacion = trim($_POST["politica_cancelacion"] ?? "");

        if (
            $nombre_hotel === "" ||
            !in_array($moneda, $monedasPermitidas, true) ||
            $impuesto < 0 ||
            $impuesto > 100 ||
            $hora_checkin === "" ||
            $hora_checkout === "" ||
            !horaValida($hora_checkin) ||
            !horaValida($hora_checkout) ||
            $politica_cancelacion === ""
        ) {
            redirigirConfiguracion("error");
        }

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

        redirigirConfiguracion("actualizado");
    }

    redirigirConfiguracion("error");

} catch (PDOException $e) {

    redirigirConfiguracion("error");

}
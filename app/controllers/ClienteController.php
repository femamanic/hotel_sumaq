<?php

session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../../index.php");
    exit;
}

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../clientes.php?mensaje=error");
    exit;
}

function redirigirCliente($mensaje)
{
    header("Location: ../../clientes.php?mensaje=" . $mensaje);
    exit;
}

$accion = $_POST["accion"] ?? "";

try {

    if ($accion === "registrar") {

        $nombre = trim($_POST["nombre"] ?? "");
        $apellido = trim($_POST["apellido"] ?? "");
        $dni = trim($_POST["dni"] ?? "");
        $telefono = trim($_POST["telefono"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $puntos = intval($_POST["puntos"] ?? 0);

        if ($puntos < 0) {
            $puntos = 0;
        }

        if ($nombre === "" || $apellido === "" || $dni === "") {
            redirigirCliente("error");
        }

        if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirigirCliente("error");
        }

        $sqlVerificar = "SELECT COUNT(*) 
                         FROM clientes 
                         WHERE dni = :dni";

        $stmtVerificar = $pdo->prepare($sqlVerificar);
        $stmtVerificar->execute([
            ":dni" => $dni
        ]);

        if ($stmtVerificar->fetchColumn() > 0) {
            redirigirCliente("duplicado");
        }

        $sql = "INSERT INTO clientes(nombre, apellido, dni, telefono, email, puntos, estado)
                VALUES(:nombre, :apellido, :dni, :telefono, :email, :puntos, 'Activo')";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":nombre" => $nombre,
            ":apellido" => $apellido,
            ":dni" => $dni,
            ":telefono" => $telefono,
            ":email" => $email,
            ":puntos" => $puntos
        ]);

        redirigirCliente("registrado");
    }

    if ($accion === "actualizar") {

        $id_cliente = intval($_POST["id_cliente"] ?? 0);
        $nombre = trim($_POST["nombre"] ?? "");
        $apellido = trim($_POST["apellido"] ?? "");
        $dni = trim($_POST["dni"] ?? "");
        $telefono = trim($_POST["telefono"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $puntos = intval($_POST["puntos"] ?? 0);

        if ($puntos < 0) {
            $puntos = 0;
        }

        if ($id_cliente <= 0 || $nombre === "" || $apellido === "" || $dni === "") {
            redirigirCliente("error");
        }

        if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirigirCliente("error");
        }

        $sqlVerificar = "SELECT COUNT(*) 
                         FROM clientes 
                         WHERE dni = :dni 
                         AND id_cliente != :id_cliente";

        $stmtVerificar = $pdo->prepare($sqlVerificar);

        $stmtVerificar->execute([
            ":dni" => $dni,
            ":id_cliente" => $id_cliente
        ]);

        if ($stmtVerificar->fetchColumn() > 0) {
            redirigirCliente("duplicado");
        }

        $sql = "UPDATE clientes
                SET nombre = :nombre,
                    apellido = :apellido,
                    dni = :dni,
                    telefono = :telefono,
                    email = :email,
                    puntos = :puntos
                WHERE id_cliente = :id_cliente";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":nombre" => $nombre,
            ":apellido" => $apellido,
            ":dni" => $dni,
            ":telefono" => $telefono,
            ":email" => $email,
            ":puntos" => $puntos,
            ":id_cliente" => $id_cliente
        ]);

        redirigirCliente("actualizado");
    }

    if ($accion === "eliminar") {

        $id_cliente = intval($_POST["id_cliente"] ?? 0);

        if ($id_cliente <= 0) {
            redirigirCliente("error");
        }

        $sql = "UPDATE clientes
                SET estado = 'Inactivo'
                WHERE id_cliente = :id_cliente";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":id_cliente" => $id_cliente
        ]);

        redirigirCliente("eliminado");
    }

    if ($accion === "reactivar") {

        $id_cliente = intval($_POST["id_cliente"] ?? 0);

        if ($id_cliente <= 0) {
            redirigirCliente("error");
        }

        $sql = "UPDATE clientes
                SET estado = 'Activo'
                WHERE id_cliente = :id_cliente";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":id_cliente" => $id_cliente
        ]);

        redirigirCliente("reactivado");
    }

    redirigirCliente("error");

} catch (PDOException $e) {

    redirigirCliente("error");

}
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

    if ($accion === "registrar") {

        $nombre = trim($_POST["nombre"] ?? "");
        $apellido = trim($_POST["apellido"] ?? "");
        $dni = trim($_POST["dni"] ?? "");
        $cargo = trim($_POST["cargo"] ?? "");
        $telefono = trim($_POST["telefono"] ?? "");
        $email = trim($_POST["email"] ?? "");

        if ($nombre === "" || $apellido === "" || $dni === "" || $cargo === "") {
            header("Location: ../../empleados.php?mensaje=error");
            exit;
        }

        $sqlVerificar = "SELECT COUNT(*) FROM empleados WHERE dni = :dni";
        $stmtVerificar = $pdo->prepare($sqlVerificar);
        $stmtVerificar->execute([":dni" => $dni]);

        if ($stmtVerificar->fetchColumn() > 0) {
            header("Location: ../../empleados.php?mensaje=duplicado");
            exit;
        }

        $sql = "INSERT INTO empleados(nombre, apellido, dni, cargo, telefono, email, estado)
                VALUES(:nombre, :apellido, :dni, :cargo, :telefono, :email, 'Activo')";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":nombre" => $nombre,
            ":apellido" => $apellido,
            ":dni" => $dni,
            ":cargo" => $cargo,
            ":telefono" => $telefono,
            ":email" => $email
        ]);

        header("Location: ../../empleados.php?mensaje=registrado");
        exit;
    }

    if ($accion === "actualizar") {

        $id_empleado = intval($_POST["id_empleado"] ?? 0);
        $nombre = trim($_POST["nombre"] ?? "");
        $apellido = trim($_POST["apellido"] ?? "");
        $dni = trim($_POST["dni"] ?? "");
        $cargo = trim($_POST["cargo"] ?? "");
        $telefono = trim($_POST["telefono"] ?? "");
        $email = trim($_POST["email"] ?? "");

        if ($id_empleado <= 0 || $nombre === "" || $apellido === "" || $dni === "" || $cargo === "") {
            header("Location: ../../empleados.php?mensaje=error");
            exit;
        }

        $sqlVerificar = "SELECT COUNT(*) FROM empleados 
                         WHERE dni = :dni 
                         AND id_empleado != :id_empleado";

        $stmtVerificar = $pdo->prepare($sqlVerificar);

        $stmtVerificar->execute([
            ":dni" => $dni,
            ":id_empleado" => $id_empleado
        ]);

        if ($stmtVerificar->fetchColumn() > 0) {
            header("Location: ../../empleados.php?mensaje=duplicado");
            exit;
        }

        $sql = "UPDATE empleados
                SET nombre = :nombre,
                    apellido = :apellido,
                    dni = :dni,
                    cargo = :cargo,
                    telefono = :telefono,
                    email = :email
                WHERE id_empleado = :id_empleado";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":nombre" => $nombre,
            ":apellido" => $apellido,
            ":dni" => $dni,
            ":cargo" => $cargo,
            ":telefono" => $telefono,
            ":email" => $email,
            ":id_empleado" => $id_empleado
        ]);

        header("Location: ../../empleados.php?mensaje=actualizado");
        exit;
    }

    if ($accion === "desactivar") {

        $id_empleado = intval($_POST["id_empleado"] ?? 0);

        if ($id_empleado <= 0) {
            header("Location: ../../empleados.php?mensaje=error");
            exit;
        }

        $sql = "UPDATE empleados
                SET estado = 'Inactivo'
                WHERE id_empleado = :id_empleado";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([":id_empleado" => $id_empleado]);

        header("Location: ../../empleados.php?mensaje=desactivado");
        exit;
    }

    if ($accion === "reactivar") {

        $id_empleado = intval($_POST["id_empleado"] ?? 0);

        if ($id_empleado <= 0) {
            header("Location: ../../empleados.php?mensaje=error");
            exit;
        }

        $sql = "UPDATE empleados
                SET estado = 'Activo'
                WHERE id_empleado = :id_empleado";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([":id_empleado" => $id_empleado]);

        header("Location: ../../empleados.php?mensaje=reactivado");
        exit;
    }

    header("Location: ../../empleados.php?mensaje=error");
    exit;

} catch (PDOException $e) {

    header("Location: ../../empleados.php?mensaje=error");
    exit;
}
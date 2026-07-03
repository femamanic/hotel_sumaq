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
    header("Location: ../../empleados.php?mensaje=error");
    exit;
}

function redirigirEmpleado($mensaje)
{
    header("Location: ../../empleados.php?mensaje=" . $mensaje);
    exit;
}

$accion = $_POST["accion"] ?? "";

$cargosPermitidos = [
    "Administrador",
    "Recepcionista",
    "Limpieza",
    "Mantenimiento",
    "Cocina"
];

try {

    if ($accion === "registrar") {

        $nombre = trim($_POST["nombre"] ?? "");
        $apellido = trim($_POST["apellido"] ?? "");
        $dni = trim($_POST["dni"] ?? "");
        $cargo = trim($_POST["cargo"] ?? "");
        $telefono = trim($_POST["telefono"] ?? "");
        $email = trim($_POST["email"] ?? "");

        if (
            $nombre === "" ||
            $apellido === "" ||
            $dni === "" ||
            $cargo === "" ||
            !in_array($cargo, $cargosPermitidos, true)
        ) {
            redirigirEmpleado("error");
        }

        if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirigirEmpleado("error");
        }

        $sqlVerificar = "SELECT COUNT(*) 
                         FROM empleados 
                         WHERE dni = :dni";

        $stmtVerificar = $pdo->prepare($sqlVerificar);

        $stmtVerificar->execute([
            ":dni" => $dni
        ]);

        if ($stmtVerificar->fetchColumn() > 0) {
            redirigirEmpleado("duplicado");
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

        redirigirEmpleado("registrado");
    }

    if ($accion === "actualizar") {

        $id_empleado = intval($_POST["id_empleado"] ?? 0);
        $nombre = trim($_POST["nombre"] ?? "");
        $apellido = trim($_POST["apellido"] ?? "");
        $dni = trim($_POST["dni"] ?? "");
        $cargo = trim($_POST["cargo"] ?? "");
        $telefono = trim($_POST["telefono"] ?? "");
        $email = trim($_POST["email"] ?? "");

        if (
            $id_empleado <= 0 ||
            $nombre === "" ||
            $apellido === "" ||
            $dni === "" ||
            $cargo === "" ||
            !in_array($cargo, $cargosPermitidos, true)
        ) {
            redirigirEmpleado("error");
        }

        if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirigirEmpleado("error");
        }

        $sqlVerificar = "SELECT COUNT(*) 
                         FROM empleados 
                         WHERE dni = :dni 
                         AND id_empleado != :id_empleado";

        $stmtVerificar = $pdo->prepare($sqlVerificar);

        $stmtVerificar->execute([
            ":dni" => $dni,
            ":id_empleado" => $id_empleado
        ]);

        if ($stmtVerificar->fetchColumn() > 0) {
            redirigirEmpleado("duplicado");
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

        redirigirEmpleado("actualizado");
    }

    if ($accion === "desactivar") {

        $id_empleado = intval($_POST["id_empleado"] ?? 0);

        if ($id_empleado <= 0) {
            redirigirEmpleado("error");
        }

        $sql = "UPDATE empleados
                SET estado = 'Inactivo'
                WHERE id_empleado = :id_empleado";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":id_empleado" => $id_empleado
        ]);

        redirigirEmpleado("desactivado");
    }

    if ($accion === "reactivar") {

        $id_empleado = intval($_POST["id_empleado"] ?? 0);

        if ($id_empleado <= 0) {
            redirigirEmpleado("error");
        }

        $sql = "UPDATE empleados
                SET estado = 'Activo'
                WHERE id_empleado = :id_empleado";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":id_empleado" => $id_empleado
        ]);

        redirigirEmpleado("reactivado");
    }

    redirigirEmpleado("error");

} catch (PDOException $e) {

    redirigirEmpleado("error");

}
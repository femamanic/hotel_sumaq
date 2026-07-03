<?php

session_start();

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../index.php");
    exit;
}

$usuario = trim($_POST["usuario"] ?? "");
$clave = $_POST["clave"] ?? "";

if ($usuario === "" || $clave === "") {
    header("Location: ../../index.php?error=campos");
    exit;
}

$sql = "SELECT 
            u.id_usuario,
            u.nombre,
            u.usuario,
            u.clave,
            u.estado,
            r.nombre AS rol
        FROM usuarios u
        INNER JOIN roles r ON u.id_rol = r.id_rol
        WHERE u.usuario = :usuario
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ":usuario" => $usuario
]);

$datos = $stmt->fetch(PDO::FETCH_ASSOC);

if (
    $datos &&
    $datos["estado"] === "Activo" &&
    password_verify($clave, $datos["clave"])
) {
    session_regenerate_id(true);

    $_SESSION["id_usuario"] = $datos["id_usuario"];
    $_SESSION["nombre"] = $datos["nombre"];
    $_SESSION["usuario"] = $datos["usuario"];
    $_SESSION["rol"] = $datos["rol"];

    header("Location: ../../dashboard.php");
    exit;
}

header("Location: ../../index.php?error=credenciales");
exit;
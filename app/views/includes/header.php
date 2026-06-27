<?php

if (!isset($tituloPagina)) {
    $tituloPagina = "Hotel Sumaq";
}

$nombreUsuario = $_SESSION["nombre"] ?? "Usuario";
$rol = $_SESSION["rol"] ?? "Sin rol";

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($tituloPagina); ?> - Hotel Sumaq</title>
    <link rel="stylesheet" href="public/css/estilos.css">
</head>
<body>

<header class="topbar">

    <button class="menu-btn" onclick="toggleMenu()">☰</button>

    <h2><?php echo htmlspecialchars($tituloPagina); ?></h2>

    <div class="usuario-info">
        <span><?php echo htmlspecialchars($nombreUsuario); ?></span>
        <small><?php echo htmlspecialchars($rol); ?></small>
    </div>

</header>
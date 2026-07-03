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
    <div class="topbar-left">
        <div class="logo-box">
            <div class="logo-icon">▌▌</div>
            <div class="logo-texto">
                <span class="logo-small">HOTEL</span>
                <span class="logo-big">SUMAQ</span>
            </div>
        </div>
    </div>

    <div class="topbar-center">
        <h2><?php echo htmlspecialchars($tituloPagina); ?></h2>
    </div>

    <div class="topbar-right">
        <div class="usuario-mini">
            <div class="usuario-icono">◯</div>
            <div class="usuario-datos">
                <span><?php echo htmlspecialchars($rol); ?></span>
                <small><?php echo htmlspecialchars($nombreUsuario); ?></small>
            </div>
        </div>

        <button type="button" class="menu-btn" onclick="toggleMenu()">☰</button>

    </div>
</header>
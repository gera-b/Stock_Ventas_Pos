<?php
// Cabecera HTML y barra de navegación compartida por las vistas del sistema.
// Cada página puede definir $tituloPagina y $paginaActiva antes de incluir este archivo.

$tituloPagina = $tituloPagina ?? 'Stock & Ventas POS';
$paginaActiva = $paginaActiva ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Título dinámico según la pantalla actual -->
    <title><?= escapar($tituloPagina) ?> - Stock & Ventas POS</title>
    <!-- Framework visual Bootstrap 5 desde CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<!-- Barra de navegación principal -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Stock & Ventas POS</a>
        <div class="navbar-nav gap-2">
            <!-- Se marca como 'active' el enlace de la sección abierta -->
            <a class="nav-link <?= $paginaActiva === 'index' ? 'active' : '' ?>" href="index.php">Panel</a>
            <a class="nav-link <?= $paginaActiva === 'productos' ? 'active' : '' ?>" href="productos.php">Productos</a>
            <a class="nav-link <?= $paginaActiva === 'ventas' ? 'active' : '' ?>" href="ventas.php">Nueva Venta</a>
        </div>
    </div>
</nav>
<!-- Contenedor principal que se cierra en layout_bottom.php -->
<main class="container pb-5">
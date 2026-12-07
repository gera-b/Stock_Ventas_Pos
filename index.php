<?php
// Panel principal (Dashboard): resumen de stock, alertas de reposición y ventas recientes

// Iniciar sesión para poder leer alertas flash si alguna vista redirige aquí
session_start();

// Cargar conexión PDO y funciones auxiliares compartidas
require_once 'config/conexion.php';
require_once 'includes/helpers.php';

// Recuperar y limpiar cualquier alerta flash pendiente
$alerta = consumirAlertaFlash();
$mensaje = $alerta['mensaje'];
$tipo_alerta = $alerta['tipo'];

// Valores por defecto de los indicadores del panel
$totalProductos = 0;
$productosBajoStock = 0;
$cantidadVentas = 0;
$totalVendido = 0.0;
$alertasStock = [];
$ultimasVentas = [];

try {
    // 1. Total de productos registrados en el catálogo
    $totalProductos = (int)$pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();

    // 2. Cantidad de productos con stock igual o menor al stock mínimo
    $productosBajoStock = (int)$pdo->query(
        "SELECT COUNT(*) FROM productos WHERE stock <= stock_minimo"
    )->fetchColumn();

    // 3. Listado de productos a reponer o sin stock (hasta 5 para vista rápida)
    $alertasStock = $pdo->query(
        "SELECT id, codigo, nombre, stock, stock_minimo
         FROM productos
         WHERE stock <= stock_minimo
         ORDER BY stock ASC, nombre ASC
         LIMIT 5"
    )->fetchAll();

    // 4. Resumen general de ventas (cantidad de tickets y monto acumulado)
    $resumenVentas = $pdo->query(
        "SELECT COUNT(*) AS cantidad_ventas, COALESCE(SUM(total), 0) AS total_vendido FROM ventas"
    )->fetch();

    if ($resumenVentas) {
        $cantidadVentas = (int)$resumenVentas['cantidad_ventas'];
        $totalVendido = (float)$resumenVentas['total_vendido'];
    }

    // 5. Últimas 5 ventas registradas
    $ultimasVentas = $pdo->query(
        "SELECT id, total, creado_en FROM ventas ORDER BY id DESC LIMIT 5"
    )->fetchAll();
} catch (PDOException $e) {
    // Mostrar aviso amigable si ocurre algún problema al consultar las tablas
    $mensaje = 'No se pudieron cargar todos los indicadores: ' . $e->getMessage();
    $tipo_alerta = 'warning';
}

// Variables para la cabecera compartida
$tituloPagina = 'Panel';
$paginaActiva = 'index';
require_once 'includes/layout_top.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h3 mb-0">Panel General</h1>
    <!-- Accesos rápidos a las pantallas operativas -->
    <div class="d-flex gap-2">
        <a href="productos.php" class="btn btn-outline-primary">Gestionar Productos</a>
        <a href="ventas.php" class="btn btn-success">+ Nueva Venta</a>
    </div>
</div>

<!-- Alerta informativa o de error si corresponde -->
<?php if ($mensaje !== ''): ?>
    <div class="alert alert-<?= escapar($tipo_alerta) ?> alert-dismissible fade show">
        <?= escapar($mensaje) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Tarjetas de métricas clave del sistema -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <div class="text-muted small">Productos en Catálogo</div>
                <div class="fs-3 fw-bold mt-1"><?= $totalProductos ?></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <div class="text-muted small">Stock Bajo / Sin Stock</div>
                <div class="fs-3 fw-bold mt-1 <?= $productosBajoStock > 0 ? 'text-danger' : 'text-success' ?>">
                    <?= $productosBajoStock ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <div class="text-muted small">Ventas Registradas</div>
                <div class="fs-3 fw-bold mt-1"><?= $cantidadVentas ?></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <div class="text-muted small">Total Facturado</div>
                <div class="fs-3 fw-bold mt-1 text-success"><?= escapar(formatearPrecio($totalVendido)) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Secciones detalladas: alertas de reposición y últimas ventas -->
<div class="row g-4">
    <!-- Columna izquierda: productos que requieren reposición -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">Alertas de Stock</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Código</th>
                            <th>Producto</th>
                            <th>Stock</th>
                            <th>Mín.</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($alertasStock)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Todos los productos tienen stock por encima del mínimo.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($alertasStock as $item): ?>
                                <?php
                                    $stockActual = (int)$item['stock'];
                                    $stockMin    = (int)$item['stock_minimo'];
                                    $badge = $stockActual === 0
                                        ? '<span class="badge bg-danger">Sin stock</span>'
                                        : '<span class="badge bg-warning text-dark">Reponer</span>';
                                ?>
                                <tr>
                                    <td><code><?= escapar($item['codigo']) ?></code></td>
                                    <td><?= escapar($item['nombre']) ?></td>
                                    <td class="fw-bold text-danger"><?= $stockActual ?></td>
                                    <td><?= $stockMin ?></td>
                                    <td><?= $badge ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Columna derecha: historial reciente de ventas -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">Últimas Ventas</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th># Venta</th>
                            <th>Fecha / Hora</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ultimasVentas)): ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">
                                    Todavía no hay ventas registradas.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ultimasVentas as $venta): ?>
                                <tr>
                                    <td><strong>#<?= (int)$venta['id'] ?></strong></td>
                                    <td><?= escapar($venta['creado_en']) ?></td>
                                    <td class="text-end fw-semibold text-success">
                                        <?= escapar(formatearPrecio($venta['total'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/layout_bottom.php'; ?>
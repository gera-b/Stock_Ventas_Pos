<?php
// Módulo de punto de venta (POS): armado de ticket en sesión y registro de ventas con transacción PDO

// Iniciar sesión para conservar el ticket temporal del cliente
session_start();

// Cargar conexión a la base de datos y funciones auxiliares
require_once 'config/conexion.php';
require_once 'includes/helpers.php';

// Inicializar el carrito en sesión si aún no existe
if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// Recuperar y limpiar cualquier mensaje flash de una acción previa
$alerta = consumirAlertaFlash();
$mensaje = $alerta['mensaje'];
$tipo_alerta = $alerta['tipo'];

// Procesar acciones enviadas por POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // 1. Agregar un producto al ticket actual
    if ($accion === 'agregar_item') {
        $producto_id = (int)($_POST['producto_id'] ?? 0);
        $cantidad    = (int)($_POST['cantidad'] ?? 1);

        if ($producto_id <= 0 || $cantidad <= 0) {
            redirigirConAlerta('ventas.php', 'Seleccioná un producto y una cantidad válida (mayor a 0).', 'danger');
        }

        try {
            // Consultar datos y stock actual del producto en MySQL
            $stmt = $pdo->prepare("SELECT id, codigo, nombre, precio, stock FROM productos WHERE id = ? LIMIT 1");
            $stmt->execute([$producto_id]);
            $prod = $stmt->fetch();

            if (!$prod) {
                redirigirConAlerta('ventas.php', 'El producto seleccionado no existe.', 'danger');
            }

            $stockDisponible = (int)$prod['stock'];
            $enCarrito = (int)($_SESSION['carrito'][$producto_id]['cantidad'] ?? 0);
            $nuevaCantidad = $enCarrito + $cantidad;

            // Verificar que la suma en el ticket no supere el stock disponible
            if ($nuevaCantidad > $stockDisponible) {
                redirigirConAlerta(
                    'ventas.php',
                    "Stock insuficiente para '{$prod['nombre']}'. Disponible: {$stockDisponible}, ya en ticket: {$enCarrito}.",
                    'warning'
                );
            }

            // Guardar o actualizar el ítem en el carrito de sesión
            $_SESSION['carrito'][$producto_id] = [
                'id'     => (int)$prod['id'],
                'codigo' => $prod['codigo'],
                'nombre' => $prod['nombre'],
                'precio' => (float)$prod['precio'],
                'cantidad' => $nuevaCantidad,
            ];

            redirigirConAlerta('ventas.php', "Se agregó '{$prod['nombre']}' al ticket.", 'success');
        } catch (PDOException $e) {
            redirigirConAlerta('ventas.php', 'Error al consultar el producto: ' . $e->getMessage(), 'danger');
        }
    }

    // 2. Quitar un ítem del ticket
    if ($accion === 'quitar_item') {
        $producto_id = (int)($_POST['producto_id'] ?? 0);

        if (isset($_SESSION['carrito'][$producto_id])) {
            unset($_SESSION['carrito'][$producto_id]);
            redirigirConAlerta('ventas.php', 'Producto quitado del ticket.', 'info');
        }

        redirigirConAlerta('ventas.php', 'Ese producto no estaba en el ticket.', 'warning');
    }

    // 3. Vaciar todo el ticket actual
    if ($accion === 'vaciar_ticket') {
        $_SESSION['carrito'] = [];
        redirigirConAlerta('ventas.php', 'Ticket vaciado.', 'info');
    }

    // 4. Confirmar y registrar la venta completa en una transacción PDO
    if ($accion === 'confirmar_venta') {
        if (empty($_SESSION['carrito'])) {
            redirigirConAlerta('ventas.php', 'No podés confirmar una venta con el ticket vacío.', 'warning');
        }

        try {
            // Iniciar transacción: si algo falla, se revierte todo (ningún cambio queda a medias)
            $pdo->beginTransaction();

            $totalVenta = 0.0;
            $itemsValidados = [];

            // Revalidar precios y stock real dentro de la transacción para evitar inconsistencias
            $stmtProd = $pdo->prepare("SELECT id, nombre, precio, stock FROM productos WHERE id = ? FOR UPDATE");

            foreach ($_SESSION['carrito'] as $item) {
                $idProd = (int)$item['id'];
                $cant   = (int)$item['cantidad'];

                $stmtProd->execute([$idProd]);
                $prodActual = $stmtProd->fetch();

                if (!$prodActual) {
                    throw new RuntimeException("Uno de los productos del ticket ya no existe.");
                }

                if ($cant <= 0 || $cant > (int)$prodActual['stock']) {
                    throw new RuntimeException(
                        "Stock insuficiente para '{$prodActual['nombre']}' al confirmar la venta (disponible: {$prodActual['stock']})."
                    );
                }

                $precioUnitario = (float)$prodActual['precio'];
                $subtotal = $precioUnitario * $cant;
                $totalVenta += $subtotal;

                $itemsValidados[] = [
                    'producto_id'     => $idProd,
                    'cantidad'        => $cant,
                    'precio_unitario' => $precioUnitario,
                    'subtotal'        => $subtotal,
                ];
            }

            // Insertar cabecera de la venta en la tabla ventas
            $stmtVenta = $pdo->prepare("INSERT INTO ventas (total) VALUES (?)");
            $stmtVenta->execute([$totalVenta]);
            $ventaId = (int)$pdo->lastInsertId();

            // Preparar inserción del detalle y descuento de stock
            $stmtDetalle = $pdo->prepare(
                "INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmtStock = $pdo->prepare(
                "UPDATE productos SET stock = stock - ? WHERE id = ?"
            );

            foreach ($itemsValidados as $det) {
                $stmtDetalle->execute([
                    $ventaId,
                    $det['producto_id'],
                    $det['cantidad'],
                    $det['precio_unitario'],
                    $det['subtotal'],
                ]);

                $stmtStock->execute([
                    $det['cantidad'],
                    $det['producto_id'],
                ]);
            }

            // Confirmar todos los cambios en la base de datos
            $pdo->commit();

            // Limpiar el carrito de la sesión tras registrar la venta
            $_SESSION['carrito'] = [];

            $totalFormateado = formatearPrecio($totalVenta);
            redirigirConAlerta('ventas.php', "Venta #{$ventaId} registrada correctamente por {$totalFormateado}.", 'success');
        } catch (Throwable $e) {
            // Revertir la transacción si hubo cualquier error o falta de stock
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            redirigirConAlerta('ventas.php', 'No se pudo registrar la venta: ' . $e->getMessage(), 'danger');
        }
    }
}

// Consultar productos disponibles para el selector de venta
$productosDisponibles = $pdo->query(
    "SELECT id, codigo, nombre, precio, stock FROM productos WHERE stock > 0 ORDER BY nombre ASC"
)->fetchAll();

// Calcular total acumulado del ticket actual
$totalTicket = 0.0;
foreach ($_SESSION['carrito'] as $item) {
    $totalTicket += (float)$item['precio'] * (int)$item['cantidad'];
}

// Variables para la cabecera compartida
$tituloPagina = 'Nueva Venta';
$paginaActiva = 'ventas';
require_once 'includes/layout_top.php';
?>

<h1 class="h3 mb-4">Nueva Venta</h1>

<!-- Alerta de feedback tras agregar ítems o confirmar/cancelar venta -->
<?php if ($mensaje !== ''): ?>
    <div class="alert alert-<?= escapar($tipo_alerta) ?> alert-dismissible fade show">
        <?= escapar($mensaje) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Columna izquierda: selector de producto y cantidad -->
    <div class="col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-semibold">Agregar Producto al Ticket</div>
            <div class="card-body">
                <?php if (empty($productosDisponibles)): ?>
                    <div class="alert alert-warning mb-0">
                        No hay productos con stock disponible. Andá a <strong>Productos</strong> para cargar o reponer stock.
                    </div>
                <?php else: ?>
                    <form method="POST">
                        <input type="hidden" name="accion" value="agregar_item">

                        <div class="mb-3">
                            <label class="form-label">Producto</label>
                            <select name="producto_id" class="form-select" required>
                                <option value="">-- Elegí un producto --</option>
                                <?php foreach ($productosDisponibles as $prod): ?>
                                    <option value="<?= (int)$prod['id'] ?>">
                                        <?= escapar($prod['codigo']) ?> - <?= escapar($prod['nombre']) ?>
                                        (<?= escapar(formatearPrecio($prod['precio'])) ?> | Stock: <?= (int)$prod['stock'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Cantidad</label>
                            <input type="number" name="cantidad" min="1" value="1" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Agregar al Ticket</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Columna derecha: detalle del ticket y confirmación de venta -->
    <div class="col-lg-7">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Detalle del Ticket</span>
                <?php if (!empty($_SESSION['carrito'])): ?>
                    <!-- Botón para vaciar todo el ticket -->
                    <form method="POST" class="m-0">
                        <input type="hidden" name="accion" value="vaciar_ticket">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Vaciar</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Producto</th>
                            <th>Precio</th>
                            <th>Cant.</th>
                            <th>Subtotal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($_SESSION['carrito'])): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    El ticket está vacío. Agregá productos desde el panel izquierdo.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($_SESSION['carrito'] as $item): ?>
                                <?php $subtotal = (float)$item['precio'] * (int)$item['cantidad']; ?>
                                <tr>
                                    <td>
                                        <code><?= escapar($item['codigo']) ?></code><br>
                                        <span><?= escapar($item['nombre']) ?></span>
                                    </td>
                                    <td><?= escapar(formatearPrecio($item['precio'])) ?></td>
                                    <td><?= (int)$item['cantidad'] ?></td>
                                    <td class="fw-semibold"><?= escapar(formatearPrecio($subtotal)) ?></td>
                                    <td class="text-end">
                                        <!-- Quitar un producto específico del ticket -->
                                        <form method="POST" class="m-0">
                                            <input type="hidden" name="accion" value="quitar_item">
                                            <input type="hidden" name="producto_id" value="<?= (int)$item['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">&times;</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($_SESSION['carrito'])): ?>
                <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted">Total a cobrar:</span>
                        <strong class="fs-4 ms-2 text-success"><?= escapar(formatearPrecio($totalTicket)) ?></strong>
                    </div>

                    <!-- Confirmar venta y descontar stock en la base de datos -->
                    <form method="POST" class="m-0">
                        <input type="hidden" name="accion" value="confirmar_venta">
                        <button type="submit" class="btn btn-success btn-lg">Confirmar Venta</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/layout_bottom.php'; ?>
<?php
// Módulo de gestión de productos y control de stock (CRUD completo con PRG)

// Iniciar sesión para manejar mensajes flash entre redirecciones
session_start();

// Cargar conexión PDO y funciones auxiliares compartidas
require_once 'config/conexion.php';
require_once 'includes/helpers.php';

// Obtener y limpiar alerta pendiente de la sesión (si hubo redirección previa)
$alerta = consumirAlertaFlash();
$mensaje = $alerta['mensaje'];
$tipo_alerta = $alerta['tipo'];

// Procesar peticiones POST enviadas desde formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // 1. Alta de nuevo producto
    if ($accion === 'crear') {
        $codigo       = trim($_POST['codigo'] ?? '');
        $nombre       = trim($_POST['nombre'] ?? '');
        $precio       = (float)($_POST['precio'] ?? 0);
        $stock        = (int)($_POST['stock'] ?? 0);
        $stock_minimo = (int)($_POST['stock_minimo'] ?? 0);

        // Validar datos antes de consultar la base
        $errorValidacion = validarDatosProducto($codigo, $nombre, $precio, $stock, $stock_minimo);
        if ($errorValidacion !== null) {
            redirigirConAlerta('productos.php', $errorValidacion, 'danger');
        }

        try {
            // Verificar que el código no esté ya registrado
            $stmtCheck = $pdo->prepare("SELECT id FROM productos WHERE codigo = ? LIMIT 1");
            $stmtCheck->execute([$codigo]);

            if ($stmtCheck->fetch()) {
                redirigirConAlerta('productos.php', "Ya existe un producto con el código '{$codigo}'.", 'danger');
            }

            // Insertar el nuevo producto en MySQL
            $stmt = $pdo->prepare(
                "INSERT INTO productos (codigo, nombre, precio, stock, stock_minimo) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$codigo, $nombre, $precio, $stock, $stock_minimo]);

            redirigirConAlerta('productos.php', "Producto '{$nombre}' agregado correctamente.", 'success');
        } catch (PDOException $e) {
            redirigirConAlerta('productos.php', 'Error al guardar el producto: ' . $e->getMessage(), 'danger');
        }
    }

    // 2. Edición de un producto existente
    if ($accion === 'editar') {
        $id           = (int)($_POST['id'] ?? 0);
        $codigo       = trim($_POST['codigo'] ?? '');
        $nombre       = trim($_POST['nombre'] ?? '');
        $precio       = (float)($_POST['precio'] ?? 0);
        $stock        = (int)($_POST['stock'] ?? 0);
        $stock_minimo = (int)($_POST['stock_minimo'] ?? 0);

        // Validar ID y campos del producto
        $errorValidacion = validarDatosProducto($codigo, $nombre, $precio, $stock, $stock_minimo);
        if ($id <= 0 || $errorValidacion !== null) {
            redirigirConAlerta('productos.php', $errorValidacion ?? 'Producto inválido para editar.', 'danger');
        }

        try {
            // Comprobar que otro producto distinto no use ese mismo código
            $stmtDup = $pdo->prepare("SELECT id FROM productos WHERE codigo = ? AND id <> ? LIMIT 1");
            $stmtDup->execute([$codigo, $id]);

            if ($stmtDup->fetch()) {
                redirigirConAlerta('productos.php', "Otro producto ya usa el código '{$codigo}'.", 'danger');
            }

            // Actualizar datos del producto seleccionado
            $stmt = $pdo->prepare(
                "UPDATE productos
                 SET codigo = ?, nombre = ?, precio = ?, stock = ?, stock_minimo = ?
                 WHERE id = ?"
            );
            $stmt->execute([$codigo, $nombre, $precio, $stock, $stock_minimo, $id]);

            redirigirConAlerta('productos.php', "Producto '{$nombre}' actualizado correctamente.", 'success');
        } catch (PDOException $e) {
            redirigirConAlerta('productos.php', 'Error al actualizar el producto: ' . $e->getMessage(), 'danger');
        }
    }

    // 3. Eliminación segura (solo si el producto no tiene ventas asociadas)
    if ($accion === 'eliminar') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            redirigirConAlerta('productos.php', 'Producto inválido para eliminar.', 'danger');
        }

        try {
            // Verificar si el producto aparece en detalle_ventas para proteger el historial
            $stmtVentas = $pdo->prepare("SELECT COUNT(*) FROM detalle_ventas WHERE producto_id = ?");
            $stmtVentas->execute([$id]);
            $tieneVentas = (int)$stmtVentas->fetchColumn() > 0;

            if ($tieneVentas) {
                redirigirConAlerta(
                    'productos.php',
                    'No se puede eliminar este producto porque ya figura en ventas registradas. Podés editarlo o dejar su stock en 0.',
                    'warning'
                );
            }

            // Eliminar registro si no tiene ventas vinculadas
            $stmtDel = $pdo->prepare("DELETE FROM productos WHERE id = ?");
            $stmtDel->execute([$id]);

            if ($stmtDel->rowCount() > 0) {
                redirigirConAlerta('productos.php', 'Producto eliminado correctamente.', 'success');
            }

            redirigirConAlerta('productos.php', 'No se encontró el producto seleccionado.', 'warning');
        } catch (PDOException $e) {
            redirigirConAlerta('productos.php', 'Error al eliminar el producto: ' . $e->getMessage(), 'danger');
        }
    }

    // 4. Reposición rápida de stock
    if ($accion === 'reponer') {
        $producto_id = (int)($_POST['producto_id'] ?? 0);
        $cantidad    = (int)($_POST['cantidad'] ?? 0);

        if ($producto_id <= 0 || $cantidad <= 0) {
            redirigirConAlerta('productos.php', 'Ingresá una cantidad mayor a 0 para reponer stock.', 'danger');
        }

        try {
            // Sumar unidades al stock actual de forma atómica en la fila
            $stmt = $pdo->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?");
            $stmt->execute([$cantidad, $producto_id]);

            if ($stmt->rowCount() > 0) {
                redirigirConAlerta('productos.php', "Se sumaron {$cantidad} unidades al stock.", 'success');
            }

            redirigirConAlerta('productos.php', 'No se encontró el producto seleccionado.', 'warning');
        } catch (PDOException $e) {
            redirigirConAlerta('productos.php', 'Error al reponer stock: ' . $e->getMessage(), 'danger');
        }
    }
}

// Consultar listado de productos ordenado por último agregado
$productos = $pdo->query(
    "SELECT id, codigo, nombre, precio, stock, stock_minimo, creado_en FROM productos ORDER BY id DESC"
)->fetchAll();

// Configurar variables del layout antes de incluir la cabecera
$tituloPagina = 'Productos';
$paginaActiva = 'productos';
require_once 'includes/layout_top.php';
?>

<h1 class="h3 mb-4">Gestión de Productos</h1>

<!-- Alerta de resultado tras crear, editar, eliminar o reponer -->
<?php if ($mensaje !== ''): ?>
    <div class="alert alert-<?= escapar($tipo_alerta) ?> alert-dismissible fade show">
        <?= escapar($mensaje) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Columna izquierda: formulario para dar de alta un producto -->
    <div class="col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-semibold">Nuevo Producto</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="accion" value="crear">
                    <div class="mb-3">
                        <label class="form-label">Código</label>
                        <input type="text" name="codigo" class="form-control" placeholder="Ej: PROD-001" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="nombre" class="form-control" placeholder="Ej: Cuaderno A4" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Precio</label>
                        <input type="number" step="0.01" min="0.01" name="precio" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Stock inicial</label>
                            <input type="number" min="0" name="stock" value="10" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Stock mínimo</label>
                            <input type="number" min="0" name="stock_minimo" value="5" class="form-control" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Guardar Producto</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Columna derecha: tabla de productos, reposición rápida y acciones CRUD -->
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-semibold">Listado, Reposición y Acciones</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Código</th>
                            <th>Producto</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Mín.</th>
                            <th>Estado</th>
                            <th>Reponer</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($productos)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    Todavía no hay productos cargados. Usá el formulario de la izquierda para agregar el primero.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($productos as $p): ?>
                                <?php
                                    // Determinar etiqueta de estado según stock actual y mínimo
                                    $stock  = (int)$p['stock'];
                                    $minimo = (int)$p['stock_minimo'];

                                    if ($stock === 0) {
                                        $badge = '<span class="badge bg-danger">Sin stock</span>';
                                    } elseif ($stock <= $minimo) {
                                        $badge = '<span class="badge bg-warning text-dark">Reponer</span>';
                                    } else {
                                        $badge = '<span class="badge bg-success">OK</span>';
                                    }
                                ?>
                                <tr>
                                    <td><code><?= escapar($p['codigo']) ?></code></td>
                                    <td><?= escapar($p['nombre']) ?></td>
                                    <td><?= escapar(formatearPrecio($p['precio'])) ?></td>
                                    <td class="fw-bold <?= $stock <= $minimo ? 'text-danger' : '' ?>"><?= $stock ?></td>
                                    <td><?= $minimo ?></td>
                                    <td><?= $badge ?></td>
                                    <td>
                                        <!-- Formulario de reposición rápida de stock -->
                                        <form method="POST" class="d-flex gap-1 m-0">
                                            <input type="hidden" name="accion" value="reponer">
                                            <input type="hidden" name="producto_id" value="<?= (int)$p['id'] ?>">
                                            <input type="number" name="cantidad" min="1" value="5" class="form-control form-control-sm" style="width:65px" required>
                                            <button type="submit" class="btn btn-sm btn-outline-success">Sumar</button>
                                        </form>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <!-- Botón que abre el modal de edición cargando los datos del producto -->
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-primary btn-editar"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEditar"
                                                data-id="<?= (int)$p['id'] ?>"
                                                data-codigo="<?= escapar($p['codigo']) ?>"
                                                data-nombre="<?= escapar($p['nombre']) ?>"
                                                data-precio="<?= escapar($p['precio']) ?>"
                                                data-stock="<?= $stock ?>"
                                                data-minimo="<?= $minimo ?>"
                                            >
                                                Editar
                                            </button>

                                            <!-- Formulario para eliminar el producto -->
                                            <form method="POST" class="m-0" onsubmit="return confirm('¿Seguro que querés eliminar este producto?');">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                            </form>
                                        </div>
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

<!-- Modal de Bootstrap para editar un producto existente -->
<div class="modal fade" id="modalEditar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Editar Producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="id" id="edit-id">

                <div class="mb-3">
                    <label class="form-label">Código</label>
                    <input type="text" name="codigo" id="edit-codigo" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="nombre" id="edit-nombre" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Precio</label>
                    <input type="number" step="0.01" min="0.01" name="precio" id="edit-precio" class="form-control" required>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label">Stock</label>
                        <input type="number" min="0" name="stock" id="edit-stock" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Stock mínimo</label>
                        <input type="number" min="0" name="stock_minimo" id="edit-minimo" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<!-- Copiar los valores del botón 'Editar' hacia los campos del modal -->
<script>
document.querySelectorAll('.btn-editar').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.getElementById('edit-id').value = btn.dataset.id;
        document.getElementById('edit-codigo').value = btn.dataset.codigo;
        document.getElementById('edit-nombre').value = btn.dataset.nombre;
        document.getElementById('edit-precio').value = btn.dataset.precio;
        document.getElementById('edit-stock').value = btn.dataset.stock;
        document.getElementById('edit-minimo').value = btn.dataset.minimo;
    });
});
</script>

<?php require_once 'includes/layout_bottom.php'; ?>
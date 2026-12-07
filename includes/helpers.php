<?php
// Funciones auxiliares compartidas por todo el sistema POS

/**
 * Guarda un mensaje en sesión y redirige a una ruta (patrón Post/Redirect/Get).
 * Evita que al apretar F5 se reenvíe un formulario POST por error.
 */
function redirigirConAlerta(string $ruta, string $mensaje, string $tipo = 'success'): void
{
    // Guardar mensaje y tipo de alerta (success, danger, warning, info)
    $_SESSION['flash_mensaje'] = $mensaje;
    $_SESSION['flash_tipo'] = $tipo;

    // Redirigir por GET y detener la ejecución del script actual
    header("Location: {$ruta}");
    exit;
}

/**
 * Obtiene el mensaje flash pendiente y lo borra de la sesión para no repetirlo.
 */
function consumirAlertaFlash(): array
{
    $alerta = [
        'mensaje' => $_SESSION['flash_mensaje'] ?? '',
        'tipo'    => $_SESSION['flash_tipo'] ?? 'success',
    ];

    // Limpiar variables de sesión una vez leídas
    unset($_SESSION['flash_mensaje'], $_SESSION['flash_tipo']);

    return $alerta;
}

/**
 * Escapa texto para mostrarlo seguro en HTML y prevenir ataques XSS.
 */
function escapar(mixed $valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

/**
 * Formatea un número como moneda en formato local (ej: $1.250,00).
 */
function formatearPrecio(float|int|string $monto): string
{
    return '$' . number_format((float)$monto, 2, ',', '.');
}

/**
 * Valida los datos de un producto antes de guardar o actualizar.
 * Devuelve un string con el error si algo está mal, o null si está todo bien.
 */
function validarDatosProducto(string $codigo, string $nombre, float $precio, int $stock, int $stockMinimo): ?string
{
    // Validar campos obligatorios
    if ($codigo === '' || $nombre === '') {
        return 'El código y el nombre del producto son obligatorios.';
    }

    // Validar que el precio sea positivo
    if ($precio <= 0) {
        return 'El precio debe ser mayor a 0.';
    }

    // Validar que no haya cantidades negativas
    if ($stock < 0 || $stockMinimo < 0) {
        return 'El stock y el stock mínimo no pueden ser negativos.';
    }

    return null;
}
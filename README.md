# Stock & Ventas POS

Sistema web de **Punto de Venta (POS) y Control de Inventario** desarrollado en **PHP 8 (PDO)**, **MySQL** y **Bootstrap 5**.  
Diseñado con una arquitectura modular y buenas prácticas de seguridad y mantenimiento para entornos locales (XAMPP).

---

## Características Principales

* **Panel General (`index.php`):** métricas en tiempo real de productos en catálogo, alertas de stock bajo o sin stock, cantidad de ventas y total facturado.
* **Gestión de Productos (`productos.php`):**
  * Alta, edición y reposición rápida de stock.
  * Eliminación protegida (impide borrar productos que ya figuran en ventas registradas para preservar la integridad del historial).
  * Indicadores visuales de estado (`OK`, `Reponer`, `Sin stock`).
* **Punto de Venta (`ventas.php`):**
  * Armado de ticket multi-producto en sesión (`$_SESSION`).
  * Validación de stock disponible antes y durante la confirmación de la venta.
  * Registro atómico de ventas y descuento de inventario mediante **transacciones PDO** (`beginTransaction`, `commit`, `rollBack`).
* **Patrón Post / Redirect / Get (PRG):** alertas flash en sesión que evitan el reenvío duplicado de formularios al recargar la página (`F5`).

---

## Estructura del Proyecto

```text
Stock_Ventas_Pos/
├── config/
│   └── conexion.php        # Conexión centralizada a MySQL con PDO y manejo de excepciones
├── database/
│   └── schema.sql          # Script SQL con la estructura de tablas y claves foráneas
├── includes/
│   ├── helpers.php         # Funciones auxiliares (PRG, escape XSS, formato de moneda y validaciones)
│   ├── layout_top.php      # Cabecera HTML, Bootstrap 5 y barra de navegación compartida
│   └── layout_bottom.php   # Cierre de contenedor principal y scripts JS comunes
├── index.php               # Dashboard con indicadores y alertas de reposición
├── productos.php           # CRUD completo de productos y control de stock
├── ventas.php              # Carrito en sesión y confirmación de ventas con transacción PDO
└── README.md               # Documentación del proyecto 

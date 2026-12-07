# Stock & Ventas POS

Sistema de punto de venta (POS) y control de inventario desarrollado en **PHP 8**, **MySQL (InnoDB)** con **PDO** y **Bootstrap 5**. Diseñado con arquitectura modular para gestionar catálogo de productos, alertas de stock mínimo y registro de ventas.

## Características principales

* **Panel general (`index.php`):** KPIs en tiempo real de productos en catálogo, alertas de stock bajo/sin stock, cantidad de ventas registradas y total facturado.
* **Gestión de productos (`productos.php`):** Alta, edición, control de existencias y umbral de `stock_minimo`.
* **Registro de ventas (`ventas.php`):** Carga de ventas con método de pago (`efectivo`, `transferencia`, `tarjeta`) y seguimiento en base de datos relacional.
* **Configuración segura:** Credenciales excluidas mediante `.gitignore` y plantilla de referencia en `config/conexion.example.php`.

## Stack tecnológico

* **Backend:** PHP 8+ (PDO)
* **Base de datos:** MySQL / MariaDB (InnoDB)
* **Frontend:** HTML5, CSS3, JavaScript, Bootstrap 5
* **Entorno local:** XAMPP (Apache + MySQL)

## Estructura del proyecto

```text
Stock_Ventas_Pos/
├── config/
│   └── conexion.example.php
├── database/
│   └── schema.sql
├── includes/
├── screenshots/
│   ├── panel.png
│   ├── productos.png
│   └── ventas.png
├── .gitignore
├── index.php
├── LICENSE
├── productos.php
├── README.md
└── ventas.php

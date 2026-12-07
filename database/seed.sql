-- Datos iniciales de ejemplo para probar Stock & Ventas POS
-- Ejecutar después de database/schema.sql

USE stock_ventas_db;

-- Insertar productos de ejemplo cubriendo distintos estados de stock:
--   * Stock normal (por encima de stock_minimo)
--   * Stock bajo / a reponer (entre 1 y stock_minimo)
--   * Sin stock (0 unidades)
INSERT INTO productos (codigo, nombre, precio, stock, stock_minimo) VALUES
    ('PROD-001', 'Teclado Mecánico Switch Red', 48500.00, 15, 5),
    ('PROD-002', 'Mouse Inalámbrico Ergonómico', 23900.00, 4, 5),
    ('PROD-003', 'Auriculares Gamer USB', 36200.00, 12, 4),
    ('PROD-004', 'Cable HDMI 2.0 Mallado 2m', 9500.00, 0, 6),
    ('PROD-005', 'Hub USB 3.0 de 4 Puertos', 18750.00, 3, 5),
    ('PROD-006', 'Pad Mouse XL Antideslizante', 11200.00, 20, 5)
ON DUPLICATE KEY UPDATE
    nombre       = VALUES(nombre),
    precio       = VALUES(precio),
    stock_minimo = VALUES(stock_minimo);
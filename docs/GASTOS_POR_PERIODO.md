# Gastos por período (reparto proporcional al costo de compra)

Menú: **Compras → Gastos por período** (permiso `compras.gestionar`).

## Cómo funciona
1. Registras la compra en **Compras** como siempre. Entra sola al período que contiene su fecha (si no hay, se abre uno de 30 días).
2. En el período cargas los gastos: **viaje** (transporte, taxi…) y **fijos** (alquiler, internet…).
3. `factor = gastos / total_compra` y `costo con gastos = costo_compra × (1 + factor_viaje + factor_fijo)`.
4. Cada producto guarda `factor_gastos` (el del último período en que se compró) y `Producto::costo_total` lo aplica:
   `costo_total = precio_compra × (1 + factor_gastos) + costos propios`. Ventas, inventario y reportes ya leen `costo_total`.
5. El precio de venta NO cambia solo: se actualiza con "Recalcular precio de venta" al comprar, o con el botón
   "Actualizar precios de venta" del período. Queda en el historial de precios.

## Reglas
- Período cerrado: no se editan sus gastos ni se registran compras con fechas dentro de él.
- Los períodos no se cruzan. Solo se elimina un período abierto y sin compras.
- Si un costo cambia más de 30% respecto al actual, la compra pide "Confirmo los costos".
- `precio_compra` sigue siendo el costo promedio ponderado de lo realmente pagado (CompraService no cambió esa lógica).
- Las compras anteriores quedan sin período (sin gastos repartidos): al migrar no cambia ningún costo ni precio.

## Límite
Los gastos fijos se reparten asumiendo que se vende todo lo comprado en el período. Si se vende menos, el costo real por unidad es mayor.

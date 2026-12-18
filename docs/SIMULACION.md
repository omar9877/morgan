# Simulación del negocio (datos ficticios)

Panel: **Admin → Finanzas y análisis → Simulación (datos ficticios)** (`/admin/simulacion`). Permiso: `simulacion.gestionar`.

## Cómo se separa de lo real
- Todo se guarda en tablas propias `sim_corridas`, `sim_dias`, `sim_ventas`, `sim_compras`.
- No hay llaves foráneas hacia `ordens`, inventario, compras ni finanzas. La simulación solo LEE productos (precio, costo, stock, estrellas, venta diaria).
- **Deshacer toda la simulación** borra únicamente esas 4 tablas (pide escribir DESHACER).

## Qué simula
- **Modelo A**: inventario y ventas (demanda Poisson-Gamma ligada a los vivos, reposición con demora, pagos QR que vencen). Compara reposición manual, punto de reorden y punto de reorden con alerta temprana con los mismos datos aleatorios.
- **Modelo B**: cola de pedidos tras una transmisión (1 atendedor manual, 1 con sistema, 2 con sistema).
- **Modelo C**: Monte Carlo del período de recuperación de la inversión.
- Escenarios «¿y si…?»: demanda ×N, proveedor más lento, más/menos vivos por semana, días de seguridad.

## Qué es real y qué es supuesto
- Real: precio, costo con gastos, stock de hoy, estrellas, días de reposición y ventas diarias de cada producto (si ya tiene ventas).
- Supuesto: productos sin ventas (demanda según estrellas), probabilidad de QR/vencimiento, variabilidad de los vivos, tiempos de atención.

## Archivos
`app/Support/Simulacion/{Aleatorio,MotorSimulacion}.php`, `app/Services/SimulacionService.php`, `app/Http/Controllers/SimulacionController.php`,
`app/Models/SimCorrida.php`, `resources/views/admin/simulacion/*`, migración `2026_12_08_100000_crear_tablas_de_simulacion.php`,
`tests/Unit/MotorSimulacionTest.php`.

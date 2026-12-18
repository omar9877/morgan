# Respaldos de la base de datos

## Cómo se crean
- **Automático:** todos los días a las 02:30 (`routes/console.php`). Para que corra solo debe estar activo el *scheduler*:
  - En tu PC (WAMP): deja abierta una terminal con `php artisan schedule:work`, o crea una tarea de Windows que ejecute cada minuto `php artisan schedule:run` dentro de `C:\wamp64\www\morgan`.
  - En un hosting: agrega al cron `* * * * * cd /ruta/morgan && php artisan schedule:run >> /dev/null 2>&1`.
- **A mano, cuando quieras:** `php artisan tienda:respaldo`

Los archivos quedan en `storage/app/respaldos/` (no son públicos) con este formato:
`respaldo_NOMBREBD_AAAAMMDD_HHMMSS.sql.gz` y su huella `.sha256`.

## Cómo se comprueba que sirven
Cada respaldo se verifica al crearlo: huella SHA-256, lectura completa del archivo comprimido y una marca final con el número de tablas.
Si algo falla, el respaldo se borra, se crea una alerta en el panel y el comando termina con error.
Para revisar uno antiguo: `php artisan tienda:respaldo --verificar=storage/app/respaldos/ARCHIVO.sql.gz`

Se conservan 14 días (cámbialo con `TIENDA_RESPALDOS_DIAS` en `.env`) y **siempre** los 3 más recientes.

> Importante: un respaldo guardado en el mismo disco del servidor no te protege si el disco falla. Copia la carpeta `storage/app/respaldos` de vez en cuando a otra computadora, un USB o la nube.

## Cómo restaurar
1. **Antes de nada**, haz un respaldo del estado actual: `php artisan tienda:respaldo`.
2. Descomprime el archivo `.sql.gz` (con 7-Zip: clic derecho → Extraer aquí). Obtienes un `.sql`.
3. Restaura con el cliente de MySQL de WAMP (ajusta la versión de la carpeta):
   ```
   C:\wamp64\bin\mysql\mysql8.0.xx\bin\mysql.exe -u root -p NOMBRE_BD < respaldo_NOMBREBD_AAAAMMDD_HHMMSS.sql
   ```
   (En Linux: `gunzip -c respaldo.sql.gz | mysql -u USUARIO -p NOMBRE_BD`)
4. El archivo borra y recrea cada tabla (`DROP TABLE IF EXISTS` + `CREATE TABLE`), así que **reemplaza** los datos actuales por los del respaldo.
5. Entra a la tienda y revisa pedidos, productos e inventario. Después ejecuta `php artisan optimize:clear`.

Las imágenes de productos, fotos de perfil y comprobantes **no** están en la base de datos: viven en `storage/app/public`. Copia también esa carpeta si quieres un respaldo completo.

## Subir un respaldo exportado desde tu base de datos (.sql)
En el panel: **Respaldos → Subir un respaldo**. Acepta:
- el archivo **.sql** que exportas desde phpMyAdmin (Exportar → formato SQL) o con mysqldump;
- el **.sql.gz** que descargas desde esta misma pantalla.

El sistema revisa que el archivo esté completo y que solo traiga tablas y datos (rechaza usuarios de MySQL, triggers, lecturas de archivos del servidor, etc.), lo guarda comprimido y aparece en la lista. Luego pulsa **Restaurar** y escribe RESTAURAR. Antes de pisar nada se guarda una copia automática del estado actual.
- Cada tabla del archivo reemplaza a la actual (aunque el .sql no traiga `DROP TABLE`).
- `CREATE DATABASE` y `USE` del archivo se ignoran: siempre se restaura en la base que usa el sistema.
- Si tu hosting limita la subida (ver `public/.user.ini`, hoy 64 MB), comprime el .sql en .sql.gz antes de subirlo.

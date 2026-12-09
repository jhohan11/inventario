
<?php

// ============================================
// 1. IDENTIFICADOR Y TIEMPO DE LA SOLICITUD
// ============================================
// Configurar la zona horaria de México (Chiapas)
date_default_timezone_set('America/Mexico_City');
// Generar un identificador único para la solicitud.
$idSolicitud = bin2hex(random_bytes(8));

// Guardar el momento en que inicia la solicitud.
$inicioSolicitud = microtime(true);

// Ubicación del archivo de registros en Laragon.
$rutaLog = 'C:/laragon/inventario-logs/eventos.log';

// ============================================
// 2. FUNCIÓN PARA REGISTRAR EVENTOS
// ============================================

function registrarEvento(
    string $nivel,
    string $mensaje,
    string $id,
    string $ruta
): void {

    // Fecha y hora del evento.
    $registro = date('c')
        . " | $nivel"
        . " | solicitud=$id"
        . " | $mensaje"
        . PHP_EOL;

    // Escribir al final del archivo sin borrar registros.
    error_log($registro, 3, $ruta);
}

// ============================================
// 3. FUNCIÓN PARA REGISTRAR TRAZAS
// ============================================

function registrarEtapa(
    string $id,
    string $etapa,
    float $inicio,
    string $ruta
): void {

    // Calcular milisegundos transcurridos.
    $tiempoMs = round(
        (microtime(true) - $inicio) * 1000,
        2
    );

    $mensaje = date('c')
        . " | TRACE"
        . " | solicitud=$id"
        . " | etapa=$etapa"
        . " | transcurrido_ms=$tiempoMs"
        . PHP_EOL;

    error_log($mensaje, 3, $ruta);
}

// ============================================
// 4. CARGAR ARCHIVOS NECESARIOS
// ============================================

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/src/validaciones.php';

// Verificar que la solicitud sea POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Registrar la recepción de la solicitud.
registrarEtapa(
    $idSolicitud,
    'recepcion',
    $inicioSolicitud,
    $rutaLog
);

// ============================================
// 5. OBTENER Y VALIDAR LOS DATOS
// ============================================

$nombre = $_POST['nombre'] ?? '';
$cantidad = $_POST['cantidad'] ?? '';

// Comprobar tipos de datos.
if (!is_string($nombre) || !is_string($cantidad)) {
    registrarEvento(
        'WARNING',
        'Registro rechazado: datos incorrectos',
        $idSolicitud,
        $rutaLog
    );

    header('Location: index.php?estado=incompleto');
    exit;
}

// Eliminar espacios innecesarios.
$nombre = trim($nombre);
$cantidad = trim($cantidad);

// Verificar campos obligatorios.
if ($nombre === '' || $cantidad === '') {
    registrarEvento(
        'WARNING',
        'Registro rechazado: campos vacios',
        $idSolicitud,
        $rutaLog
    );

    header('Location: index.php?estado=incompleto');
    exit;
}

// Validar nombre del producto.
if (!validarNombreProducto($nombre)) {
    registrarEvento(
        'WARNING',
        'Registro rechazado: nombre invalido',
        $idSolicitud,
        $rutaLog
    );

    header('Location: index.php?estado=nombre_invalido');
    exit;
}

// Validar cantidad.
if (!validarCantidadProducto($cantidad)) {
    registrarEvento(
        'WARNING',
        'Registro rechazado: cantidad invalida',
        $idSolicitud,
        $rutaLog
    );

    header('Location: index.php?estado=cantidad_invalida');
    exit;
}

// Registrar que los datos pasaron las validaciones.
registrarEtapa(
    $idSolicitud,
    'validacion_correcta',
    $inicioSolicitud,
    $rutaLog
);

// ============================================
// 6. GUARDAR PRODUCTO EN MYSQL
// ============================================

try {

    $sentencia = $conexion->prepare(
        'INSERT INTO productos (nombre, cantidad)
         VALUES (:nombre, :cantidad)'
    );

    // Registrar inicio de inserción.
    registrarEtapa(
        $idSolicitud,
        'inicio_insercion',
        $inicioSolicitud,
        $rutaLog
    );

    $sentencia->execute([
        'nombre' => $nombre,
        'cantidad' => (int) $cantidad
    ]);

    // Registrar operación exitosa.
    registrarEvento(
        'INFO',
        'Producto registrado correctamente',
        $idSolicitud,
        $rutaLog
    );

} catch (PDOException $error) {

    // Guardar detalle técnico en el log interno.
    registrarEvento(
        'ERROR',
        'Error al insertar producto: ' . $error->getMessage(),
        $idSolicitud,
        $rutaLog
    );

    header('Location: index.php?estado=error_bd');
    exit;
}

// ============================================
// 7. REDIRECCIÓN FINAL
// ============================================

registrarEtapa(
    $idSolicitud,
    'envio_redireccion',
    $inicioSolicitud,
    $rutaLog
);

header('Location: index.php?estado=guardado');
exit;

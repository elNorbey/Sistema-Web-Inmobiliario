<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| CONFIGURACIÓN DE FFPROBE
|--------------------------------------------------------------------------
*/

// En producción define la variable de entorno FFPROBE_BIN con la ruta instalada en el servidor.
// El valor alternativo conserva la configuración local actual.
if (!defined('FFPROBE_BIN')) {
    define(
        'FFPROBE_BIN',
        getenv('FFPROBE_BIN') ?: ''
    );
}

/**
 * Comprueba que el archivo sea un contenedor MP4 legible
 * y que contenga al menos una pista de video.
 */
function validarVideoMp4ConFFprobe(string $rutaArchivo, ?string &$error = null): bool
{
    $error = null;

    if (!is_file(FFPROBE_BIN) || !is_readable(FFPROBE_BIN)) {
        $error = 'El servicio de validación no está disponible.';
        error_log('FFprobe no está disponible en la ruta configurada: ' . FFPROBE_BIN);
        return false;
    }

    if (!is_file($rutaArchivo) || !is_readable($rutaArchivo)) {
        $error = 'El archivo de video no se puede leer.';
        return false;
    }

    $tamano = filesize($rutaArchivo);
    if ($tamano === false || $tamano <= 0) {
        $error = 'El archivo de video está vacío o no se puede leer.';
        return false;
    }

    if (!function_exists('proc_open')) {
        $error = 'La validación no está habilitada en el servidor.';
        return false;
    }

    $comando = [
        FFPROBE_BIN,
        '-v', 'error',
        '-protocol_whitelist', 'file,pipe',
        '-show_entries', 'format=format_name:stream=codec_type',
        '-of', 'json',
        $rutaArchivo,
    ];

    $descriptores = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $proceso = null;
    $pipes = [];
    $procesoCerrado = false;

    try {
        $proceso = proc_open(
            $comando,
            $descriptores,
            $pipes,
            null,
            null,
            ['bypass_shell' => true]
        );

        if (!is_resource($proceso)) {
            $error = 'No fue posible iniciar el servicio de validación.';
            return false;
        }

        if (isset($pipes[0]) && is_resource($pipes[0])) {
            fclose($pipes[0]);
            unset($pipes[0]);
        }

        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $salida = '';
        $salidaError = '';
        $inicio = microtime(true);
        $tiempoLimite = 30;
        $codigoSalida = null;

        do {
            $fragmentoSalida = stream_get_contents($pipes[1]);
            $fragmentoError = stream_get_contents($pipes[2]);

            if ($fragmentoSalida !== false) {
                $salida .= $fragmentoSalida;
            }
            if ($fragmentoError !== false) {
                $salidaError .= $fragmentoError;
            }

            if (strlen($salida) > 65536 || strlen($salidaError) > 65536) {
                $error = 'La respuesta del servicio de validación superó el límite permitido.';
                proc_terminate($proceso);
                return false;
            }

            $estado = proc_get_status($proceso);
            if (!$estado['running']) {
                $codigoSalida = $estado['exitcode'];
                break;
            }

            if ((microtime(true) - $inicio) > $tiempoLimite) {
                $error = 'La validación excedió el tiempo permitido.';
                proc_terminate($proceso);
                return false;
            }

            usleep(100000);
        } while (true);

        // Leer cualquier dato que haya quedado en los búferes.
        $restoSalida = stream_get_contents($pipes[1]);
        $restoError = stream_get_contents($pipes[2]);
        if ($restoSalida !== false) {
            $salida .= $restoSalida;
        }
        if ($restoError !== false) {
            $salidaError .= $restoError;
        }

        fclose($pipes[1]);
        fclose($pipes[2]);
        unset($pipes[1], $pipes[2]);

        // En algunos entornos proc_close() devuelve -1 después de proc_get_status().
        // Por eso usamos el código capturado cuando el proceso terminó.
        $codigoCierre = proc_close($proceso);
        $procesoCerrado = true;
        if (($codigoSalida === null || $codigoSalida === -1) && $codigoCierre !== -1) {
            $codigoSalida = $codigoCierre;
        }

        if ($codigoSalida !== 0) {
            $error = 'FFprobe no pudo interpretar correctamente el video.';
            error_log(
                'FFprobe finalizó con código: ' . var_export($codigoSalida, true)
                . '. Detalle: ' . substr($salidaError, 0, 2000)
            );
            return false;
        }

        $datos = json_decode($salida, true);
        if (!is_array($datos)) {
            $error = 'La respuesta del servicio de validación no es válida.';
            error_log('FFprobe devolvió una respuesta JSON inválida.');
            return false;
        }

        $formatos = $datos['format']['format_name'] ?? '';
        $esMp4 = is_string($formatos)
            && in_array('mp4', explode(',', $formatos), true);

        $tieneVideo = false;
        foreach (($datos['streams'] ?? []) as $pista) {
            if (($pista['codec_type'] ?? '') === 'video') {
                $tieneVideo = true;
                break;
            }
        }

        if (!$esMp4 || !$tieneVideo) {
            $error = 'El archivo no es un MP4 válido o no contiene video.';
            return false;
        }

        return true;
    } catch (Throwable $e) {
        $error = 'Ocurrió un error durante la validación.';
        error_log('Error FFprobe: ' . $e->getMessage());
        return false;
    } finally {
        foreach ($pipes as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }

        if (is_resource($proceso) && !$procesoCerrado) {
            @proc_terminate($proceso);
            @proc_close($proceso);
        }
    }
}

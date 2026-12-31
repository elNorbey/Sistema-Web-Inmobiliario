<?php
declare(strict_types=1);

/**
 * Validación estructural de videos MP4 mediante lectura de cajas ISO Base Media File Format.
 *
 * No ejecuta FFmpeg/FFprobe ni requiere proc_open(), shell_exec() u otros procesos externos.
 * Comprueba que el archivo tenga una marca compatible con MP4, cajas ftyp/moov/mdat
 * correctamente delimitadas y al menos una pista cuyo handler sea "vide".
 *
 * Nota: esta comprobación valida la estructura del contenedor y la presencia de una pista
 * de video; no decodifica todos los fotogramas ni garantiza que el códec esté íntegro.
 */
function validarVideoMp4(string $rutaArchivo, ?string &$error = null): bool
{
    $error = null;

    if (!is_file($rutaArchivo) || !is_readable($rutaArchivo)) {
        $error = 'El archivo de video no se puede leer.';
        return false;
    }

    $tamanoArchivo = filesize($rutaArchivo);
    if ($tamanoArchivo === false || $tamanoArchivo < 24) {
        $error = 'El archivo está vacío o es demasiado pequeño para ser un MP4.';
        return false;
    }

    $archivo = @fopen($rutaArchivo, 'rb');
    if ($archivo === false) {
        $error = 'No fue posible abrir el archivo de video.';
        return false;
    }

    try {
        /**
         * Lee únicamente la cabecera de una caja y valida que quede dentro del contenedor padre.
         * Devuelve null cuando la estructura o los tamaños no son válidos.
         */
        $leerCaja = static function (int $desplazamiento, int $limite) use ($archivo): ?array {
            if ($desplazamiento < 0 || $limite < $desplazamiento || ($limite - $desplazamiento) < 8) {
                return null;
            }

            if (fseek($archivo, $desplazamiento, SEEK_SET) !== 0) {
                return null;
            }

            $cabecera = fread($archivo, 8);
            if ($cabecera === false || strlen($cabecera) !== 8) {
                return null;
            }

            $tamano32 = unpack('Ntamaño', substr($cabecera, 0, 4))['tamaño'];
            $tipo = substr($cabecera, 4, 4);
            $longitudCabecera = 8;

            if ($tamano32 === 1) {
                $tamanoExtendido = fread($archivo, 8);
                if ($tamanoExtendido === false || strlen($tamanoExtendido) !== 8) {
                    return null;
                }

                $partes = unpack('Nalto/Nbajo', $tamanoExtendido);

                // El proyecto admite como máximo 400 MB por video; no necesita cajas > 4 GB.
                if ($partes['alto'] !== 0) {
                    return null;
                }

                $tamanoCaja = $partes['bajo'];
                $longitudCabecera = 16;
            } elseif ($tamano32 === 0) {
                $tamanoCaja = $limite - $desplazamiento;
            } else {
                $tamanoCaja = $tamano32;
            }

            if (
                $tamanoCaja < $longitudCabecera ||
                $tamanoCaja > ($limite - $desplazamiento)
            ) {
                return null;
            }

            return [
                'tipo' => $tipo,
                'inicio' => $desplazamiento,
                'datos' => $desplazamiento + $longitudCabecera,
                'fin' => $desplazamiento + $tamanoCaja,
                'tamaño' => $tamanoCaja,
                'cabecera' => $longitudCabecera,
            ];
        };

        $marcasMp4Permitidas = [
            'isom', 'iso2', 'iso3', 'iso4', 'iso5', 'iso6', 'iso7', 'iso8', 'iso9', 'iso10',
            'mp41', 'mp42', 'mp71', 'avc1', 'M4V ', 'MSNV', 'dash', 'cmfc', 'cmfs', 'F4V ',
            '3gp4', '3gp5', '3gp6', '3gp7', '3g2a', '3g2b', '3g2c',
        ];

        $tieneFtyp = false;
        $tieneMdat = false;
        $cajaMoov = null;
        $posicion = 0;
        $cantidadCajas = 0;

        // Recorre las cajas principales sin cargar el contenido multimedia en memoria.
        while ($posicion < $tamanoArchivo) {
            if (++$cantidadCajas > 10000) {
                $error = 'El archivo contiene demasiadas cajas MP4.';
                return false;
            }

            $caja = $leerCaja($posicion, $tamanoArchivo);
            if ($caja === null) {
                $error = 'La estructura de cajas MP4 está dañada o incompleta.';
                return false;
            }

            if ($caja['tipo'] === 'ftyp') {
                if ($tieneFtyp || ($caja['tamaño'] - $caja['cabecera']) < 8) {
                    $error = 'La identificación del contenedor MP4 no es válida.';
                    return false;
                }

                $longitudDatos = $caja['tamaño'] - $caja['cabecera'];
                if ($longitudDatos > 4096 || ($longitudDatos % 4) !== 0) {
                    $error = 'La caja ftyp del archivo MP4 no es válida.';
                    return false;
                }

                if (fseek($archivo, $caja['datos'], SEEK_SET) !== 0) {
                    $error = 'No fue posible leer la identificación del MP4.';
                    return false;
                }

                $datosFtyp = fread($archivo, $longitudDatos);
                if ($datosFtyp === false || strlen($datosFtyp) !== $longitudDatos) {
                    $error = 'La identificación del MP4 está incompleta.';
                    return false;
                }

                $marcas = [substr($datosFtyp, 0, 4)];
                for ($i = 8; $i + 4 <= strlen($datosFtyp); $i += 4) {
                    $marcas[] = substr($datosFtyp, $i, 4);
                }

                if (count(array_intersect($marcasMp4Permitidas, $marcas)) === 0) {
                    $error = 'El contenedor no declara una marca compatible con MP4.';
                    return false;
                }

                $tieneFtyp = true;
            } elseif ($caja['tipo'] === 'moov') {
                if ($cajaMoov !== null) {
                    $error = 'El archivo contiene más de una caja moov.';
                    return false;
                }
                $cajaMoov = $caja;
            } elseif ($caja['tipo'] === 'mdat') {
                if ($caja['tamaño'] <= $caja['cabecera']) {
                    $error = 'La caja mdat no contiene datos multimedia.';
                    return false;
                }
                $tieneMdat = true;
            }

            $posicion = $caja['fin'];
        }

        if (!$tieneFtyp || $cajaMoov === null || !$tieneMdat) {
            $error = 'El archivo no contiene todas las estructuras necesarias de un MP4.';
            return false;
        }

        // Recorre moov -> trak -> mdia -> hdlr para comprobar una pista de video.
        $tienePistaVideo = false;
        $posicionMoov = $cajaMoov['datos'];
        $cajasMoov = 0;

        while ($posicionMoov < $cajaMoov['fin']) {
            if (++$cajasMoov > 10000) {
                $error = 'La caja moov contiene demasiados elementos.';
                return false;
            }

            $cajaTrak = $leerCaja($posicionMoov, $cajaMoov['fin']);
            if ($cajaTrak === null) {
                $error = 'La estructura interna de moov está dañada.';
                return false;
            }

            if ($cajaTrak['tipo'] === 'trak') {
                $posicionTrak = $cajaTrak['datos'];
                $cajasTrak = 0;

                while ($posicionTrak < $cajaTrak['fin']) {
                    if (++$cajasTrak > 10000) {
                        $error = 'Una pista MP4 contiene demasiados elementos.';
                        return false;
                    }

                    $cajaMdia = $leerCaja($posicionTrak, $cajaTrak['fin']);
                    if ($cajaMdia === null) {
                        $error = 'La estructura interna de una pista MP4 está dañada.';
                        return false;
                    }

                    if ($cajaMdia['tipo'] === 'mdia') {
                        $posicionMdia = $cajaMdia['datos'];
                        $cajasMdia = 0;

                        while ($posicionMdia < $cajaMdia['fin']) {
                            if (++$cajasMdia > 10000) {
                                $error = 'La información multimedia contiene demasiados elementos.';
                                return false;
                            }

                            $cajaInterna = $leerCaja($posicionMdia, $cajaMdia['fin']);
                            if ($cajaInterna === null) {
                                $error = 'La estructura interna de mdia está dañada.';
                                return false;
                            }

                            if ($cajaInterna['tipo'] === 'hdlr') {
                                // hdlr: FullBox (4) + pre_defined (4) + handler_type (4).
                                if (($cajaInterna['tamaño'] - $cajaInterna['cabecera']) < 12) {
                                    $error = 'La información de una pista MP4 está incompleta.';
                                    return false;
                                }

                                if (fseek($archivo, $cajaInterna['datos'] + 8, SEEK_SET) !== 0) {
                                    $error = 'No fue posible leer el tipo de pista MP4.';
                                    return false;
                                }

                                $tipoPista = fread($archivo, 4);
                                if ($tipoPista === 'vide') {
                                    $tienePistaVideo = true;
                                    break 3;
                                }
                            }

                            $posicionMdia = $cajaInterna['fin'];
                        }
                    }

                    $posicionTrak = $cajaMdia['fin'];
                }
            }

            $posicionMoov = $cajaTrak['fin'];
        }

        if (!$tienePistaVideo) {
            $error = 'El MP4 no contiene una pista de video.';
            return false;
        }

        return true;
    } catch (Throwable $e) {
        $error = 'Ocurrió un error al validar la estructura del MP4.';
        error_log('Error en validación estructural MP4: ' . $e->getMessage());
        return false;
    } finally {
        fclose($archivo);
    }
}

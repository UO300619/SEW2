<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez 
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    /* Datos de conexión: servidor, usuario, contraseña y nombre de la base de datos */
    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        $this->server = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";

        /* mysqli lanza excepciones ante errores (en PHP 8.0 no lo hace por defecto) */
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    }
    
    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript; /* Ruta absoluta: la clase se usa desde php/ y desde la raíz */

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* Ejecuta un script con varias sentencias SQL y consume todos sus resultados */
    private function ejecutarScript(mysqli $conexion, string $script): void
    {
        $conexion->multi_query($script);
        do {
            $resultado = $conexion->store_result();
            if ($resultado instanceof mysqli_result) {
                $resultado->free();
            }
        } while ($conexion->more_results() && $conexion->next_result());
    }

    /* Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    public function crearBaseDatos(): string
    {
        $conexion = null;
        try {
            $script = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, $script);
            return "Base de datos '{$this->database}' creada correctamente.";
        } catch (Exception $e) {
            return "Error al crear la base de datos: " . $e->getMessage();
        } finally {
            $conexion?->close();
        }
    }

    /* Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    public function borrarBaseDatos(): string
    {
        $conexion = null;
        try {
            $script = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, $script);
            return "Base de datos '{$this->database}' borrada correctamente.";
        } catch (Exception $e) {
            return "Error al borrar la base de datos: " . $e->getMessage();
        } finally {
            $conexion?->close();
        }
    }

    /* Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Las claves foráneas se reactivan en el finally aunque el script falle a mitad */
    public function inicializarBaseDatos(): string
    {
        $conexion = null;
        try {
            $script = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, $script);
            return "Base de datos '{$this->database}' inicializada correctamente: todas las tablas están vacías.";
        } catch (Exception $e) {
            return "Error al inicializar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->query("SET FOREIGN_KEY_CHECKS = 1");
                $conexion->close();
            }
        }
    }

    /* Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    /* Formato de cada línea: num;fecha;salida;llegada;distancia;tipo */
    public function cargarCSV(): string
    {
        $conexion = null;
        $sentencia = null;
        $archivo = false;
        try {
            $consulta = $this->leerScriptSQL("insertarEtapa.sql");

            $archivo = fopen(__DIR__ . "/etapas.csv", "r");
            if ($archivo === false) {
                throw new Exception("No se pudo abrir el archivo 'etapas.csv'.");
            }

            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($consulta);

            fgetcsv($archivo, null, ";", "\"", "\\"); /* Salta la línea de cabecera */

            $insertadas = 0;
            while (($linea = fgetcsv($archivo, null, ";", "\"", "\\")) !== false) {
                if (count($linea) < 5) {
                    continue; /* Línea vacía o incompleta */
                }

                $numEtapa = (int) $linea[0];
                $fecha = trim($linea[1]);
                $salida = trim($linea[2]);
                $llegada = trim($linea[3]);
                $kilometros = (float) trim(str_replace("km", "", $linea[4]));

                $sentencia->bind_param("isssd", $numEtapa, $fecha, $salida, $llegada, $kilometros);
                $sentencia->execute();
                $insertadas++;
            }

            return "Etapas cargadas correctamente desde etapas.csv: $insertadas etapas insertadas.";
        } catch (Exception $e) {
            return "Error al cargar el archivo CSV: " . $e->getMessage();
        } finally {
            $sentencia?->close();
            $conexion?->close();
            if ($archivo !== false) {
                fclose($archivo);
            }
        }
    }

    /* Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    /* El identificador de cada equipo es su posición en el archivo (1, 2, 3...) */
    public function cargarJSON(): string
    {
        $conexion = null;
        $sentenciaEquipo = null;
        $sentenciaCorredor = null;
        try {
            $consultaEquipo = $this->leerScriptSQL("insertarEquipo.sql");
            $consultaCorredor = $this->leerScriptSQL("insertarCorredor.sql");

            $contenido = file_get_contents(__DIR__ . "/../js/recursos/lavuelta.json");
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo 'lavuelta.json'.");
            }
            $datos = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);

            $conexion = $this->conectarBaseDatos();
            $sentenciaEquipo = $conexion->prepare($consultaEquipo);
            $sentenciaCorredor = $conexion->prepare($consultaCorredor);

            $numEquipos = 0;
            $numCorredores = 0;
            foreach ($datos["equipos"] as $indice => $equipo) {
                $idEquipo = $indice + 1;
                $codigoUci = $equipo["codigo_uci"];
                $nombreEquipo = $equipo["nombre"];

                $sentenciaEquipo->bind_param("iss", $idEquipo, $codigoUci, $nombreEquipo);
                $sentenciaEquipo->execute();
                $numEquipos++;

                foreach ($equipo["corredores"] as $corredor) {
                    $dorsal = (int) $corredor["dorsal"];
                    $nombre = $corredor["nombre"] . " " . $corredor["apellidos"];
                    $nacionalidad = $corredor["nacionalidad_codigo"];

                    $sentenciaCorredor->bind_param("issi", $dorsal, $nombre, $nacionalidad, $idEquipo);
                    $sentenciaCorredor->execute();
                    $numCorredores++;
                }
            }

            return "Datos cargados correctamente desde lavuelta.json: $numEquipos equipos y $numCorredores corredores insertados.";
        } catch (Exception $e) {
            return "Error al cargar el archivo JSON: " . $e->getMessage();
        } finally {
            $sentenciaCorredor?->close();
            $sentenciaEquipo?->close();
            $conexion?->close();
        }
    }

    /* Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    /* Formato: <etapa numero="N"><abandono dorsal="D">motivo</abandono></etapa> */
    public function cargarXML(): string
    {
        $conexion = null;
        $sentencia = null;
        try {
            $consulta = $this->leerScriptSQL("insertarAbandono.sql");

            $contenido = file_get_contents(__DIR__ . "/abandonos.xml");
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo 'abandonos.xml'.");
            }
            $xml = new SimpleXMLElement($contenido);

            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($consulta);

            $insertados = 0;
            foreach ($xml->etapa as $etapa) {
                $numEtapa = (int) $etapa["numero"];

                foreach ($etapa->abandono as $abandono) {
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = trim((string) $abandono);

                    $sentencia->bind_param("iis", $dorsal, $numEtapa, $motivo);
                    $sentencia->execute();
                    $insertados++;
                }
            }

            return "Abandonos cargados correctamente desde abandonos.xml: $insertados abandonos insertados.";
        } catch (Exception $e) {
            return "Error al cargar el archivo XML: " . $e->getMessage();
        } finally {
            $sentencia?->close();
            $conexion?->close();
        }
    }

    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    /* Devuelve un array de objetos Corredor en ambos casos */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            /* Lee la información de la etapa 21 desde el fichero etapa21.csv y la devuelve */
            /* Formato: Puesto;Corredor;Dorsal;Equipo;Tiempo;Diferencia;Bonificacion;Penalizacion */
            $archivo = false;
            try {
                $archivo = fopen(__DIR__ . "/etapa21.csv", "r");
                if ($archivo === false) {
                    throw new Exception("No se pudo abrir el archivo 'etapa21.csv'.");
                }

                fgetcsv($archivo, null, ";", "\"", "\\"); /* Salta la línea de cabecera */

                $corredores = [];
                while (($linea = fgetcsv($archivo, null, ";", "\"", "\\")) !== false) {
                    if (count($linea) < 8) {
                        continue; /* Línea vacía o incompleta */
                    }
                    $corredores[] = new Corredor(...array_map("trim", array_slice($linea, 0, 8)));
                }
                return $corredores;
            } catch (Exception $e) {
                throw new Exception("Error al leer los datos de la etapa 21: " . $e->getMessage());
            } finally {
                if ($archivo !== false) {
                    fclose($archivo);
                }
            }
        }

        /* Procesa la información de la etapa desde ScraperVuelta y la devuelve */
        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }

    /* Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    /* Se configura el tiempo límite con set_time_limit porque el scraping de varias etapas es una operación larga */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        $conexion = null;
        $sentencia = null;
        try {
            set_time_limit(600);

            $consultaVaciar = $this->leerScriptSQL("vaciarClasificacionEtapa.sql");
            $consultaInsertar = $this->leerScriptSQL("insertarClasificacionEtapa.sql");

            $conexion = $this->conectarBaseDatos();
            $conexion->query($consultaVaciar);
            $sentencia = $conexion->prepare($consultaInsertar);

            $insertados = 0;
            for ($numEtapa = 1; $numEtapa <= $etapa; $numEtapa++) {
                foreach ($this->descargarDatosEtapa($numEtapa) as $corredor) {
                    $dorsal = (int) $corredor->dorsal;
                    if ($dorsal === 0) {
                        continue; /* Registro "Sin datos" de una etapa sin clasificación publicada */
                    }

                    $posicion = (int) $corredor->puesto;
                    $tiempo = $this->tiempoEnSegundos($corredor->tiempo);
                    $bonificacion = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($corredor->penalizacion);

                    $sentencia->bind_param("iiiiii", $numEtapa, $dorsal, $posicion, $tiempo, $bonificacion, $penalizacion);
                    $sentencia->execute();
                    $insertados++;
                }
            }

            return "Clasificaciones cargadas correctamente desde la etapa 1 hasta la etapa $etapa: $insertados registros insertados.";
        } catch (Exception $e) {
            return "Error al obtener las clasificaciones de las etapas: " . $e->getMessage();
        } finally {
            $sentencia?->close();
            $conexion?->close();
        }
    }
    
    /* Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    public function obtenerDatosClasificaciones(): array
    {
        $conexion = null;
        try {
            $conexion = $this->conectarBaseDatos();

            $resultado = $conexion->query($this->leerScriptSQL("consultarUltimaEtapa.sql"));
            $etapaActual = (int) ($resultado->fetch_assoc()["ultima"] ?? 0);
            $resultado->free();

            if ($etapaActual === 0) {
                return [
                    'etapaActual' => 0,
                    'infoEtapa'   => '',
                    'etapa'       => [],
                    'general'     => [],
                    'equipos'     => []
                ];
            }

            return [
                'etapaActual' => $etapaActual,
                'infoEtapa'   => $this->obtenerInfoEtapa($conexion, $etapaActual),
                'etapa'       => $this->obtenerClasificacionEtapaIndividual($conexion, $etapaActual),
                'general'     => $this->obtenerClasificacionGeneral($conexion, $etapaActual),
                'equipos'     => $this->obtenerClasificacionEquipos($conexion, $etapaActual)
            ];
        } catch (Exception $e) {
            throw new Exception("Error al consultar las clasificaciones: " . $e->getMessage());
        } finally {
            $conexion?->close();
        }
    }

    /* Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarInfoEtapa.sql"));
        try {
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();
            $fila = $sentencia->get_result()->fetch_assoc();

            if ($fila === null) {
                return "";
            }

            $fecha = DateTime::createFromFormat("Y-m-d", $fila["fecha"])->format("d/m/Y");
            return "{$fila['salida']} > {$fila['llegada']} - $fecha";
        } finally {
            $sentencia->close();
        }
    }

    /* Clasificación individual de una etapa concreta */
    /* Cada corredor: posicion, dorsal, ciclista, nacionalidad, equipo y tiempo */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEtapaIndividual.sql"));
        try {
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();
            $resultado = $sentencia->get_result();

            $clasificacion = [];
            while ($fila = $resultado->fetch_assoc()) {
                $clasificacion[] = [
                    'posicion'     => $fila['posicion'],
                    'dorsal'       => $fila['dorsal'],
                    'ciclista'     => $fila['ciclista'],
                    'nacionalidad' => $fila['nacionalidad'],
                    'equipo'       => $fila['equipo'],
                    'tiempo'       => $fila['tiempo']
                ];
            }
            return $clasificacion;
        } finally {
            $sentencia->close();
        }
    }

    /* Clasificación general individual acumulada hasta $hastaEtapa */
    /* El tiempo ya incluye bonificaciones y penalizaciones; la posición es el orden por tiempo total */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionGeneral.sql"));
        try {
            $sentencia->bind_param("ii", $hastaEtapa, $hastaEtapa);
            $sentencia->execute();
            $resultado = $sentencia->get_result();

            $clasificacion = [];
            $posicion = 1;
            while ($fila = $resultado->fetch_assoc()) {
                $clasificacion[] = [
                    'posicion'     => $posicion++,
                    'dorsal'       => $fila['dorsal'],
                    'ciclista'     => $fila['ciclista'],
                    'nacionalidad' => $fila['nacionalidad'],
                    'equipo'       => $fila['equipo'],
                    'tiempo'       => $fila['tiempo_total']
                ];
            }
            return $clasificacion;
        } finally {
            $sentencia->close();
        }
    }

    /* Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    /* Cada equipo: posicion, codigo_uci, equipo y tiempo */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEquipos.sql"));
        try {
            $sentencia->bind_param("i", $hastaEtapa);
            $sentencia->execute();
            $resultado = $sentencia->get_result();

            /* Agrupa los tiempos por etapa y equipo (la consulta ya los devuelve ordenados de menor a mayor) */
            $tiemposPorEtapa = [];
            $equipos = [];
            while ($fila = $resultado->fetch_assoc()) {
                $idEquipo = $fila['id_equipo'];
                $tiemposPorEtapa[$fila['etapa']][$idEquipo][] = (int) $fila['tiempo_segundos'];
                $equipos[$idEquipo] = ['codigo_uci' => $fila['codigo_uci'], 'equipo' => $fila['equipo'], 'total' => 0];
            }

            /* Suma los 3 mejores tiempos de cada equipo en cada etapa y acumula el total de todas las etapas */
            foreach ($tiemposPorEtapa as $tiemposEquipos) {
                foreach ($tiemposEquipos as $idEquipo => $tiempos) {
                    $equipos[$idEquipo]['total'] += array_sum(array_slice($tiempos, 0, 3));
                }
            }

            usort($equipos, fn(array $a, array $b): int => $a['total'] <=> $b['total']);

            $clasificacion = [];
            foreach ($equipos as $indice => $equipo) {
                $total = $equipo['total'];
                $clasificacion[] = [
                    'posicion'   => $indice + 1,
                    'codigo_uci' => $equipo['codigo_uci'],
                    'equipo'     => $equipo['equipo'],
                    'tiempo'     => sprintf("%02d:%02d:%02d", intdiv($total, 3600), intdiv($total % 3600, 60), $total % 60)
                ];
            }
            return $clasificacion;
        } finally {
            $sentencia->close();
        }
    }


    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

} // Fin de la clase GestorBaseDatos

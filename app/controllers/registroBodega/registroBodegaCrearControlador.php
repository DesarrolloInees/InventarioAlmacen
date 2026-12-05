<?php
if (!defined('ENTRADA_PRINCIPAL')) die("Acceso denegado.");

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../models/registroBodega/registroBodegaCrearModelo.php';

class registroBodegaCrearControlador
{
    private $db, $modelo;

    public function __construct()
    {
        $conexionObj = new Conexion();
        $this->db = $conexionObj->getConexion();
        $this->modelo = new RegistroBodegaCrearModelo($this->db);
    }

    public function index()
    {
        // Solo administradores (1 = SuperAdmin, 2 = Supervisor) pueden crear.
        $nivel_acceso = (int) ($_SESSION['nivel_acceso'] ?? 0);
        if ($nivel_acceso !== 1 && $nivel_acceso !== 2) {
            die("No tienes permisos para realizar esta acción.");
        }

        $error = null;
        $registro = $this->valoresIniciales();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $registro = $this->normalizarDatos($_POST);
            $error = $this->validar($registro);

            if ($error === null) {
                $resultado = $this->modelo->insertarRegistrosMultiples(
                    $this->datosGlobales($registro),
                    $registro['items']
                );

                if ($resultado['ok']) {
                    $mensaje = $resultado['insertados'] > 1 ? 'creado_multiple' : 'creado';
                    header('Location: ' . BASE_URL . 'registroBodegaVer?msg=' . $mensaje);
                    exit();
                }

                $error = "No fue posible guardar los registros. Revisa la conexión e intenta nuevamente.";
            }
        }

        $data = [
            'titulo'      => 'Registrar Entrada / Salida de Bodega',
            'error'       => $error,
            'registro'    => $registro,
            'bodegas'     => $this->modelo->obtenerBodegasActivas(),
            'sugerencias' => $this->modelo->sugerenciasArticulos(),
        ];

        $vistaContenido = "app/views/registroBodega/registroBodegaCrearVista.php";
        $titulo = 'Registrar Entrada / Salida de Bodega';
        include "app/views/plantillaVista.php";
    }

    private function valoresIniciales()
    {
        return [
            'tipo_movimiento'     => 'ENTRADA',
            'fecha_movimiento'    => date('Y-m-d H:i:s'),
            'id_bodega'           => '',
            'destino'             => '',
            'remision'            => '',
            'cotizacion'          => '',
            'novedad'             => '',
            'observacion'         => '',
            'id_usuario_registra' => (int) ($_SESSION['usuario_id'] ?? 0),
            'items'               => [
                ['nombre_articulo' => '', 'codigo_referencia' => '', 'cantidad' => '1'],
            ],
        ];
    }

    private function normalizarDatos(array $post)
    {
        $fecha = $this->textoPost($post, 'fecha_movimiento');
        if ($fecha !== '' && strtotime($fecha) !== false) {
            $fecha = date('Y-m-d H:i:s', strtotime($fecha));
        }

        $idBodega = $this->textoPost($post, 'id_bodega');
        $idBodega = ($idBodega === '' || !ctype_digit($idBodega) || (int) $idBodega <= 0) ? '' : (int) $idBodega;

        return [
            'tipo_movimiento'     => strtoupper($this->textoPost($post, 'tipo_movimiento')),
            'fecha_movimiento'    => $fecha,
            'id_bodega'           => $idBodega,
            'destino'             => $this->textoPost($post, 'destino'),
            'remision'            => $this->textoPost($post, 'remision'),
            'cotizacion'          => $this->textoPost($post, 'cotizacion'),
            'novedad'             => $this->textoPost($post, 'novedad'),
            'observacion'         => $this->textoPost($post, 'observacion'),
            'id_usuario_registra' => (int) ($_SESSION['usuario_id'] ?? 0),
            'items'               => $this->normalizarItems($post),
        ];
    }

    /**
     * Convierte los arrays paralelos del formulario (nombre_articulo[],
     * codigo_referencia[], cantidad[]) en una lista de ítems limpia.
     * Las filas totalmente vacías se descartan.
     */
    private function normalizarItems(array $post)
    {
        $nombres = $post['nombre_articulo'] ?? [];
        $codigos = $post['codigo_referencia'] ?? [];
        $cantidades = $post['cantidad'] ?? [];

        // Compatibilidad con el formato antiguo (un único artículo como string).
        if (!is_array($nombres)) $nombres = [$nombres];
        if (!is_array($codigos)) $codigos = [$codigos];
        if (!is_array($cantidades)) $cantidades = [$cantidades];

        $nombres = array_values($nombres);
        $codigos = array_values($codigos);
        $cantidades = array_values($cantidades);

        $items = [];
        foreach ($nombres as $indice => $nombre) {
            $nombre = is_string($nombre) ? trim($nombre) : '';
            $codigo = is_string($codigos[$indice] ?? null) ? trim($codigos[$indice]) : '';
            $cantidad = is_scalar($cantidades[$indice] ?? null) ? trim((string) $cantidades[$indice]) : '';

            // Fila sin datos: se omite (el usuario pudo dejar una línea de más).
            if ($nombre === '' && $codigo === '' && $cantidad === '') {
                continue;
            }

            $items[] = [
                'nombre_articulo'   => $nombre,
                'codigo_referencia' => $codigo,
                'cantidad'          => $cantidad,
            ];
        }

        return $items;
    }

    /**
     * Datos compartidos por todas las filas de la operación.
     */
    private function datosGlobales(array $registro)
    {
        $remision = $registro['remision'];

        // Operación con varios artículos y sin remisión: se genera un documento
        // interno para que todas las filas queden agrupadas en el listado.
        if ($remision === '' && count($registro['items']) > 1) {
            $remision = 'INT-' . date('ymdHis');
        }

        return [
            'tipo_movimiento'     => $registro['tipo_movimiento'],
            'fecha_movimiento'    => $registro['fecha_movimiento'],
            'id_bodega'           => $registro['id_bodega'],
            'destino'             => $registro['destino'],
            'remision'            => $remision,
            'cotizacion'          => $registro['cotizacion'],
            'novedad'             => $registro['novedad'],
            'observacion'         => $registro['observacion'],
            'id_usuario_registra' => $registro['id_usuario_registra'],
        ];
    }

    /**
     * Devuelve solo valores escalares y recortados del POST.
     */
    private function textoPost(array $post, $clave)
    {
        return (isset($post[$clave]) && is_string($post[$clave])) ? trim($post[$clave]) : '';
    }

    private function validar(array $datos)
    {
        if (!in_array($datos['tipo_movimiento'], ['ENTRADA', 'SALIDA'], true)) {
            return "Debes seleccionar el tipo de movimiento (Entrada o Salida).";
        }

        if ($datos['fecha_movimiento'] === '' || strtotime($datos['fecha_movimiento']) === false) {
            return "La fecha del movimiento es obligatoria y debe ser válida.";
        }

        if ($datos['id_usuario_registra'] <= 0) {
            return "No se pudo identificar al usuario que registra. Vuelve a iniciar sesión.";
        }

        if (empty($datos['items']) || !is_array($datos['items'])) {
            return "Debes agregar al menos un artículo al registro.";
        }

        foreach ($datos['items'] as $indice => $item) {
            $fila = $indice + 1;

            if ($item['nombre_articulo'] === '') {
                return "Fila $fila: el nombre del artículo es obligatorio.";
            }

            if (mb_strlen($item['nombre_articulo'], 'UTF-8') > 200) {
                return "Fila $fila: el nombre del artículo no puede superar los 200 caracteres.";
            }

            if ($item['cantidad'] === '' || !is_numeric($item['cantidad']) || (float) $item['cantidad'] <= 0) {
                return "Fila $fila: la cantidad debe ser un número mayor que cero.";
            }
        }

        return null;
    }
}


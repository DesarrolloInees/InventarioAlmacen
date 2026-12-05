<?php
if (!defined('ENTRADA_PRINCIPAL')) die("Acceso denegado.");

$registro = $data['registro'] ?? [];
$bodegas = $data['bodegas'] ?? [];
$sugerencias = $data['sugerencias'] ?? [];

$itemsForm = $registro['items'] ?? [];
if (!is_array($itemsForm) || empty($itemsForm)) {
    $itemsForm = [['nombre_articulo' => '', 'codigo_referencia' => '', 'cantidad' => '1']];
}

$fechaValor = !empty($registro['fecha_movimiento'])
    ? date('Y-m-d\TH:i', strtotime($registro['fecha_movimiento']))
    : date('Y-m-d\TH:i');

$tipoActual = strtoupper($registro['tipo_movimiento'] ?? 'ENTRADA');
if (!in_array($tipoActual, ['ENTRADA', 'SALIDA'], true)) {
    $tipoActual = 'ENTRADA';
}
$idBodegaActual = (string) ($registro['id_bodega'] ?? '');
?>

<!-- Select2: búsqueda escribiendo en el campo de artículo -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* Adaptación de Select2 a Tailwind (claro / oscuro) */
    .select2-container { width: 100% !important; }
    .select2-container .select2-selection--single {
        height: 42px !important;
        background-color: #f9fafb !important; /* bg-gray-50 */
        border: 1px solid #d1d5db !important; /* border-gray-300 */
        border-radius: 0.5rem !important;
        display: flex !important;
        align-items: center !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #111827 !important;
        line-height: 40px !important;
        padding-left: 0.75rem !important;
        padding-right: 2rem !important;
        font-size: 0.875rem !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #6b7280 !important; /* text-gray-500 */
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__clear {
        margin-right: 1.25rem;
        font-size: 1.1rem;
        color: #9ca3af;
    }
    .select2-container--default.select2-container--focus .select2-selection--single,
    .select2-container--default.select2-container--open .select2-selection--single {
        border-color: #f97316 !important; /* orange-500 */
        box-shadow: 0 0 0 1px #f97316 !important;
    }
    .select2-dropdown {
        border-color: #d1d5db !important;
        border-radius: 0.5rem !important;
    }
    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background-color: #f97316 !important;
        color: #ffffff !important;
    }

    /* --- MODO OSCURO --- */
    .dark .select2-container .select2-selection--single {
        background-color: #374151 !important; /* bg-gray-700 */
        border-color: #4b5563 !important; /* border-gray-600 */
    }
    .dark .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #ffffff !important;
    }
    .dark .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #9ca3af !important; /* text-gray-400 */
    }
    .dark .select2-dropdown {
        background-color: #111827 !important; /* bg-gray-900 */
        border-color: #374151 !important; /* border-gray-700 */
    }
    .dark .select2-search--dropdown .select2-search__field {
        background-color: #1f2937 !important; /* bg-gray-800 */
        border: 1px solid #4b5563 !important; /* border-gray-600 */
        color: #ffffff !important;
        border-radius: 0.375rem !important;
        outline: none !important;
    }
    .dark .select2-results__option {
        background-color: #111827 !important;
        color: #d1d5db !important; /* text-gray-300 */
    }
    .dark .select2-results__option[aria-selected="true"] {
        background-color: #1f2937 !important; /* bg-gray-800 */
        color: #ffffff !important;
    }
    .dark .select2-results__option--highlighted[aria-selected] {
        background-color: #374151 !important; /* bg-gray-700 */
        color: #ffffff !important;
    }
</style>

<div class="w-full px-4 md:px-6">
    <div class="bg-white dark:bg-gray-800 p-6 sm:p-8 rounded-xl shadow-md border border-gray-100 dark:border-gray-700 max-w-5xl mx-auto transition-colors">

        <div class="mb-6 border-b border-gray-200 dark:border-gray-700 pb-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
                    <i class="fas fa-clipboard-list text-orange-500 mr-2"></i> Registrar Entrada / Salida de Bodega
                </h1>
                <p class="text-gray-500 dark:text-gray-400 mt-1 text-sm">
                    Libro manual de novedades de bodega. No modifica el stock del sistema.
                </p>
            </div>
            <a href="<?= BASE_URL ?>registroBodegaVer"
                class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>

        <?php if (!empty($data['error'])): ?>
            <div class="mb-4 p-4 text-sm text-red-800 rounded-lg bg-red-50 dark:bg-gray-800 dark:text-red-400" role="alert">
                <span class="font-medium">¡Error!</span> <?= htmlspecialchars($data['error']) ?>
            </div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>registroBodegaCrear" method="POST" class="space-y-6" id="formRegistroBodega">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="tipo_movimiento" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                        Tipo de movimiento <span class="text-red-500">*</span>
                    </label>
                    <select name="tipo_movimiento" id="tipo_movimiento" required
                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-orange-500 focus:border-orange-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        <option value="ENTRADA" <?= $tipoActual === 'ENTRADA' ? 'selected' : '' ?>>ENTRADA (ingresa a bodega)</option>
                        <option value="SALIDA" <?= $tipoActual === 'SALIDA' ? 'selected' : '' ?>>SALIDA (egresa de bodega)</option>
                    </select>
                </div>

                <div>
                    <label for="fecha_movimiento" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                        Fecha y hora <span class="text-red-500">*</span>
                    </label>
                    <input type="datetime-local" name="fecha_movimiento" id="fecha_movimiento" required
                        value="<?= htmlspecialchars($fechaValor) ?>"
                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-orange-500 focus:border-orange-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                </div>
            </div>

            <!-- ===================== ARTÍCULOS DE LA OPERACIÓN ===================== -->
            <div class="border border-gray-200 dark:border-gray-700 rounded-xl p-4 bg-gray-50 dark:bg-gray-900/40">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
                    <div>
                        <p class="text-sm font-bold text-gray-900 dark:text-white">
                            <i class="fas fa-boxes-stacked text-orange-500 mr-1"></i>
                            Artículos de la operación <span class="text-red-500">*</span>
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            Agrega todos los artículos de esta entrada o salida. Se guardan juntos como una sola operación
                            (no se pueden mezclar entradas y salidas en el mismo formulario).
                        </p>
                    </div>
                    <button type="button" id="btnAgregarFila"
                        class="px-4 py-2 bg-emerald-600 text-white text-sm font-bold rounded-lg hover:bg-emerald-700 transition-colors shadow-sm whitespace-nowrap">
                        <i class="fas fa-plus mr-1"></i> Agregar artículo
                    </button>
                </div>

                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-100 dark:bg-gray-700 dark:text-gray-400">
                            <tr>
                                <th class="px-3 py-2">Artículo</th>
                                <th class="px-3 py-2 w-44">Código / Serial</th>
                                <th class="px-3 py-2 w-24 text-center">Cantidad</th>
                                <th class="px-3 py-2 w-12 text-center"></th>
                            </tr>
                        </thead>
                        <tbody id="filasArticulos" class="divide-y divide-gray-100 dark:divide-gray-700 bg-white dark:bg-gray-800"></tbody>
                    </table>
                </div>

                <p id="error_items" class="mt-2 text-xs font-medium text-red-500 hidden">
                    Agrega al menos un artículo con su cantidad.
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Escribe para filtrar la lista de artículos. Para uno nuevo, digita su nombre y presiona <strong>Enter</strong>.
                </p>
            </div>


            <!-- Plantilla de fila (se clona con JS para cada artículo) -->
            <template id="plantillaFila">
                <tr class="fila-articulo">
                    <td class="px-3 py-2 min-w-[220px]">
                        <select class="rb-articulo bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-orange-500 focus:border-orange-500 block w-full p-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="">— Escribe o selecciona un artículo —</option>
                            <?php foreach ($sugerencias as $s): ?>
                                <?php
                                $nombreOpcion = trim((string) ($s['nombre'] ?? ''));
                                if ($nombreOpcion === '') {
                                    continue;
                                }
                                $codigoOpcion = trim((string) ($s['codigo'] ?? ''));
                                $textoOpcion = $nombreOpcion . ($codigoOpcion !== '' ? ' — ' . $codigoOpcion : '');
                                ?>
                                <option value="<?= htmlspecialchars($nombreOpcion) ?>"
                                    data-nombre="<?= htmlspecialchars($nombreOpcion) ?>"
                                    data-codigo="<?= htmlspecialchars($codigoOpcion) ?>"><?= htmlspecialchars($textoOpcion) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="px-3 py-2">
                        <input type="text" maxlength="100" placeholder="Serial / Ref."
                            class="rb-codigo bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-orange-500 focus:border-orange-500 block w-full p-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </td>
                    <td class="px-3 py-2">
                        <input type="number" min="0.01" step="0.01" value="1"
                            class="rb-cantidad bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-orange-500 focus:border-orange-500 block w-full p-2 text-center dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </td>
                    <td class="px-3 py-2 text-center">
                        <button type="button" class="rb-quitar text-red-500 hover:text-red-700 transition-colors" title="Quitar artículo">
                            <i class="fas fa-times-circle text-lg"></i>
                        </button>
                    </td>
                </tr>
            </template>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label for="id_bodega" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Bodega</label>
                    <select name="id_bodega" id="id_bodega"
                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-orange-500 focus:border-orange-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        <option value="">— Sin bodega —</option>
                        <?php foreach ($bodegas as $b): ?>
                            <option value="<?= (int) $b['id_bodega'] ?>" <?= $idBodegaActual === (string) $b['id_bodega'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($b['nombre_bodega']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="destino" id="label_destino" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Procedencia / Proveedor</label>
                    <input type="text" name="destino" id="destino" maxlength="200"
                        value="<?= htmlspecialchars($registro['destino'] ?? '') ?>"
                        placeholder="Ej: Proveedor XYZ"
                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-orange-500 focus:border-orange-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                </div>

                <div>
                    <label for="remision" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Remisión</label>
                    <input type="text" name="remision" id="remision" maxlength="100"
                        value="<?= htmlspecialchars($registro['remision'] ?? '') ?>"
                        placeholder="Ej: REM-2026-001"
                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-orange-500 focus:border-orange-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                </div>
            </div>


            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label for="cotizacion" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Cotización</label>
                    <input type="text" name="cotizacion" id="cotizacion" maxlength="100"
                        value="<?= htmlspecialchars($registro['cotizacion'] ?? '') ?>"
                        placeholder="Ej: COT-8891"
                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-orange-500 focus:border-orange-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                </div>

                <div class="md:col-span-2">
                    <label for="novedad" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Novedad</label>
                    <input type="text" name="novedad" id="novedad" maxlength="255"
                        value="<?= htmlspecialchars($registro['novedad'] ?? '') ?>"
                        placeholder="Ej: Equipo con golpe leve, faltó un accesorio..."
                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-orange-500 focus:border-orange-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                </div>
            </div>

            <div>
                <label for="observacion" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Observación</label>
                <textarea name="observacion" id="observacion" rows="3"
                    placeholder="Detalle adicional del movimiento..."
                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-orange-500 focus:border-orange-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white"><?= htmlspecialchars($registro['observacion'] ?? '') ?></textarea>
            </div>

            <p class="text-xs text-gray-500 dark:text-gray-400">
                <i class="fas fa-circle-info mr-1"></i>
                Si registras varios artículos sin remisión, la operación se agrupa automáticamente con un documento interno (INT-...).
            </p>

            <div class="pt-4 border-t border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row justify-end gap-3">
                <a href="<?= BASE_URL ?>registroBodegaVer"
                    class="px-6 py-2.5 bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-white font-bold rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors text-center">
                    Cancelar
                </a>
                <button type="submit"
                    class="px-6 py-2.5 bg-orange-500 text-white font-bold rounded-lg shadow-md hover:bg-orange-600 transition-transform transform hover:scale-105">
                    <i class="fas fa-save mr-2"></i> Guardar Registros (<span id="contadorItems">1</span>)
                </button>
            </div>
        </form>
    </div>
</div>


<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    function actualizarEtiquetaDestino() {
        const tipo = document.getElementById('tipo_movimiento').value;
        const label = document.getElementById('label_destino');
        const input = document.getElementById('destino');

        if (tipo === 'SALIDA') {
            label.textContent = 'Destino / Área que recibe';
            input.placeholder = 'Ej: Taller Norte, Técnico Juan Pérez';
        } else {
            label.textContent = 'Procedencia / Proveedor';
            input.placeholder = 'Ej: Proveedor XYZ';
        }
    }

    document.getElementById('tipo_movimiento').addEventListener('change', actualizarEtiquetaDestino);
    actualizarEtiquetaDestino();

    (function () {
        const tbody = document.getElementById('filasArticulos');
        const plantilla = document.getElementById('plantillaFila');
        const formulario = document.getElementById('formRegistroBodega');
        const contador = document.getElementById('contadorItems');
        const errorItems = document.getElementById('error_items');
        const btnAgregar = document.getElementById('btnAgregarFila');

        const MAX_FILAS = 100;
        const TEXTO_ERROR_DEFAULT = 'Agrega al menos un artículo con su cantidad.';

        if (!tbody || !plantilla || !formulario) return;

        function normalizarTexto(texto) {
            return String(texto || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        }

        let adaptadorTagsListo = false;

        function prepararSelect2() {
            if (adaptadorTagsListo || !window.jQuery || !jQuery.fn.select2) return;

            // Las coincidencias existentes deben aparecer antes que la opción "(nuevo)",
            // así Enter selecciona el artículo real y no crea un duplicado.
            try {
                const AdaptadorTags = jQuery.fn.select2.amd.require('select2/data/tags');
                AdaptadorTags.prototype.insertTag = function (_, datos, etiqueta) {
                    datos.push(etiqueta);
                };
            } catch (e) {
                // Si cambia la versión de Select2 se conserva el orden por defecto.
            }
            adaptadorTagsListo = true;
        }

        function ocultarErrorItems() {
            if (!errorItems) return;
            errorItems.textContent = TEXTO_ERROR_DEFAULT;
            errorItems.classList.add('hidden');
        }

        function mostrarErrorItems(texto) {
            if (!errorItems) return;
            errorItems.textContent = texto || TEXTO_ERROR_DEFAULT;
            errorItems.classList.remove('hidden');
        }


        function inicializarSelect($select) {
            prepararSelect2();
            if (!window.jQuery || !jQuery.fn.select2) return;

            $select.select2({
                width: '100%',
                placeholder: 'Escribe o selecciona un artículo...',
                allowClear: true,
                tags: true,
                maximumInputLength: 200,
                language: {
                    noResults: function () {
                        return 'Sin coincidencias. Presiona Enter para usar este nombre.';
                    },
                    searching: function () {
                        return 'Buscando...';
                    }
                },
                matcher: function (params, data) {
                    const termino = normalizarTexto(params.term);
                    if (termino === '') return data;
                    return normalizarTexto(data.text).indexOf(termino) > -1 ? data : null;
                },
                createTag: function (params) {
                    const texto = jQuery.trim(params.term);
                    if (texto === '') return null;
                    return { id: texto, text: texto, newTag: true };
                },
                templateResult: function (data) {
                    return data.newTag ? data.text + ' (nuevo)' : data.text;
                },
                templateSelection: function (data) {
                    if (!data.id) return data.text;
                    const opcion = data.element;
                    const nombre = opcion && opcion.getAttribute ? opcion.getAttribute('data-nombre') : '';
                    return nombre || data.text;
                }
            });

            // Autocompleta el código/serial de SU PROPIA fila al elegir un artículo del catálogo.
            $select.on('select2:select', function (evento) {
                const fila = $select.closest('tr');
                const codigo = fila.find('.rb-codigo')[0];
                const opcion = evento.params.data.element;
                const sugerido = opcion && opcion.getAttribute ? (opcion.getAttribute('data-codigo') || '') : '';

                if (codigo && codigo.value.trim() === '' && sugerido !== '') {
                    codigo.value = sugerido;
                }
                ocultarErrorItems();
            });

            $select.on('select2:clear', ocultarErrorItems);
        }

        function crearFila(datos) {
            const fila = plantilla.content.firstElementChild.cloneNode(true);
            const select = fila.querySelector('select');

            select.id = 'rb_articulo_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
            select.name = 'nombre_articulo[]';
            fila.querySelector('.rb-codigo').name = 'codigo_referencia[]';
            fila.querySelector('.rb-cantidad').name = 'cantidad[]';

            const nombre = datos && datos.nombre_articulo ? String(datos.nombre_articulo) : '';
            const codigo = datos && datos.codigo_referencia ? String(datos.codigo_referencia) : '';
            const cantidad = datos && datos.cantidad !== undefined && datos.cantidad !== null ? String(datos.cantidad) : '1';

            if (nombre !== '') {
                const existe = Array.prototype.some.call(select.options, function (opcion) {
                    return opcion.value === nombre;
                });

                if (!existe) {
                    const opcion = document.createElement('option');
                    opcion.value = nombre;
                    opcion.textContent = nombre;
                    opcion.setAttribute('data-nombre', nombre);
                    opcion.setAttribute('data-codigo', codigo);
                    select.appendChild(opcion);
                }
                select.value = nombre;
            }

            fila.querySelector('.rb-codigo').value = codigo;
            fila.querySelector('.rb-cantidad').value = cantidad !== '' ? cantidad : '1';

            tbody.appendChild(fila);
            inicializarSelect(jQuery(select));
            return fila;
        }

        function actualizarContador() {
            const total = tbody.querySelectorAll('tr.fila-articulo').length;
            if (contador) contador.textContent = total;
            if (btnAgregar) btnAgregar.disabled = total >= MAX_FILAS;
        }


        // --- Agregar fila ---
        if (btnAgregar) {
            btnAgregar.addEventListener('click', function () {
                crearFila(null);
                actualizarContador();

                const filas = tbody.querySelectorAll('tr.fila-articulo');
                const $ultimo = jQuery(filas[filas.length - 1]).find('select');
                if ($ultimo.length && $ultimo.data('select2')) $ultimo.select2('open');
            });
        }

        // --- Quitar fila ---
        tbody.addEventListener('click', function (evento) {
            const btn = evento.target.closest('.rb-quitar');
            if (!btn) return;

            const fila = btn.closest('tr');
            const filas = tbody.querySelectorAll('tr.fila-articulo');
            const $select = jQuery(fila.querySelector('select'));

            if (filas.length <= 1) {
                // Siempre debe quedar una fila disponible: se limpia en lugar de eliminarla.
                $select.val(null).trigger('change');
                fila.querySelector('.rb-codigo').value = '';
                fila.querySelector('.rb-cantidad').value = '1';
            } else {
                if ($select.data('select2')) $select.select2('destroy');
                fila.remove();
            }

            actualizarContador();
            ocultarErrorItems();
        });

        // --- Validación antes de enviar ---
        formulario.addEventListener('submit', function (evento) {
            // Las filas completamente vacías no se envían.
            Array.prototype.slice.call(tbody.querySelectorAll('tr.fila-articulo')).forEach(function (fila) {
                if (tbody.querySelectorAll('tr.fila-articulo').length <= 1) return;

                const nombre = String(fila.querySelector('select').value || '').trim();
                const codigo = String(fila.querySelector('.rb-codigo').value || '').trim();
                const cantidad = String(fila.querySelector('.rb-cantidad').value || '').trim();

                if (nombre === '' && codigo === '' && (cantidad === '' || cantidad === '1')) {
                    const $select = jQuery(fila.querySelector('select'));
                    if ($select.data('select2')) $select.select2('destroy');
                    fila.remove();
                }
            });

            const filas = Array.prototype.slice.call(tbody.querySelectorAll('tr.fila-articulo'));

            const hayArticulo = filas.some(function (fila) {
                return String(fila.querySelector('select').value || '').trim() !== '';
            });

            if (!hayArticulo) {
                evento.preventDefault();
                mostrarErrorItems(TEXTO_ERROR_DEFAULT);
                return;
            }

            for (let i = 0; i < filas.length; i++) {
                const cantidad = parseFloat(filas[i].querySelector('.rb-cantidad').value);
                if (!(cantidad > 0)) {
                    evento.preventDefault();
                    mostrarErrorItems('La fila ' + (i + 1) + ' necesita una cantidad mayor que cero.');
                    return;
                }
            }

            ocultarErrorItems();
            actualizarContador();
        });

        // --- Render inicial (una fila vacía o las filas previas si hubo error del servidor) ---
        const itemsIniciales = <?= json_encode($itemsForm, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

        if (Array.isArray(itemsIniciales) && itemsIniciales.length > 0) {
            itemsIniciales.forEach(function (item) {
                crearFila(item);
            });
        } else {
            crearFila(null);
        }
        actualizarContador();
    })();
</script>


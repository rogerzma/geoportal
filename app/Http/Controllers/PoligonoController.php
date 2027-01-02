<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Poligono;
use App\Models\UnidadProduccion;
use App\Models\User;
use App\Models\Cultivo;
use App\Models\VarianteCultivo;
use App\Models\PracticaImplementada;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PoligonoController extends Controller
{
    /**
     * Mostrar todos los polígonos.
     */
    public function index()
    {
        $auth = auth()->user();

        if (!$auth) {
            return response()->json([]);
        }

        /*
        * Root y administrador pueden consultar
        * todos los polígonos del sistema.
        */
        if (in_array(
            $auth->tipo_usuario,
            ['root', 'administrador'],
            true
        )) {
            return response()->json(
                Poligono::with(
                    $this->relacionesPoligono()
                )->get()
            );
        }

        /*
        * Técnico: polígonos propios, de sus jefes
        * operativos y de los capturistas asociados.
        */
        if ($auth->tipo_usuario === 'tecnico') {
            $jefesOperativos = User::where(
                    'tipo_usuario',
                    'jefe_operativo'
                )
                ->where('created_by', $auth->id)
                ->pluck('id');

            $capturistas = User::where(
                    'tipo_usuario',
                    'capturista'
                )
                ->where(function ($query) use (
                    $auth,
                    $jefesOperativos
                ) {
                    $query
                        ->where(
                            'created_by',
                            $auth->id
                        )
                        ->orWhereIn(
                            'created_by',
                            $jefesOperativos
                        );
                })
                ->pluck('id');

            $usuariosPermitidos = collect([
                    $auth->id
                ])
                ->merge($jefesOperativos)
                ->merge($capturistas)
                ->unique()
                ->values();

            return response()->json(
                Poligono::with(
                        $this->relacionesPoligono()
                    )
                    ->whereIn(
                        'user_id',
                        $usuariosPermitidos
                    )
                    ->get()
            );
        }

        /*
        * Jefe operativo: polígonos propios y de
        * sus capturistas.
        */
        if (
            $auth->tipo_usuario ===
            'jefe_operativo'
        ) {
            $capturistas = User::where(
                    'tipo_usuario',
                    'capturista'
                )
                ->where(
                    'created_by',
                    $auth->id
                )
                ->pluck('id');

            $usuariosPermitidos = collect([
                    $auth->id
                ])
                ->merge($capturistas)
                ->unique()
                ->values();

            return response()->json(
                Poligono::with(
                        $this->relacionesPoligono()
                    )
                    ->whereIn(
                        'user_id',
                        $usuariosPermitidos
                    )
                    ->get()
            );
        }

        /*
        * Capturista: únicamente sus propios polígonos.
        */
        if (
            $auth->tipo_usuario ===
            'capturista'
        ) {
            return response()->json(
                Poligono::with(
                        $this->relacionesPoligono()
                    )
                    ->where(
                        'user_id',
                        $auth->id
                    )
                    ->get()
            );
        }

        return response()->json([]);
    }

    /**
     * Mostrar los polígonos para la vista inicial.
     */
    public function mapaInicial()
    {
        // Ruta pública: no incluir usuarios, UP ni otros datos personales.
        return Poligono::select([
            'id',
            'nombre',
            'cultivo',
            'coordenadas',
            'fecha_creacion',
            'up_id',
        ])->get();
    }

    /**
     * Mostrar los polígonos de una unidad
     * de producción específica.
     */
    public function porUP($up_id)
    {
        $poligonos = Poligono::with(
                $this->relacionesPoligono()
            )
            ->where('up_id', $up_id)
            ->when(
                !$this->puedeAccederUnidad(
                    auth()->user(),
                    UnidadProduccion::find($up_id)
                ),
                // Sin acceso a la UP: solo los polígonos de su jerarquía.
                fn ($query) => $query->whereIn(
                    'user_id',
                    $this->usuariosPermitidosPoligonos(auth()->user()) ?? []
                )
            )
            ->get();

        return response()->json($poligonos);
    }

    /**
     * Guardar un nuevo polígono.
     */
    public function store(Request $request)
    {
        /*
         * La validación queda fuera del try para que
         * Laravel regrese 422 en errores de validación.
         */
        $datosValidados = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255'
            ],

            'coordenadas' => [
                'required',
                'json'
            ],

            'cultivo_id' => [
                'required',
                'integer',
                'exists:cultivos,id'
            ],

            'variante_cultivo_id' => [
                'nullable',
                'integer',
                'exists:variantes_cultivo,id'
            ],

            'practica_implementada_id' => [
                'required',
                'integer',
                'exists:practicas_implementadas,id'
            ],

            'geom' => [
                'required',
                'string'
            ],

            'fecha_creacion' => [
                'required',
                'date'
            ],

            'up_id' => [
                'required',
                'exists:unidad_produccion,id'
            ]
        ]);

        if (
            !$this->puedeAccederUnidad(
                auth()->user(),
                UnidadProduccion::find($datosValidados['up_id'])
            )
        ) {
            return response()->json([
                'message' =>
                    'No tiene permisos para registrar polígonos en esta unidad de producción.'
            ], 403);
        }

        try {
            /*
             * Obtener el cultivo desde la base de datos.
             * El nombre no se toma directamente del JS.
             */
            $cultivo = Cultivo::findOrFail(
                $datosValidados['cultivo_id']
            );

            /*
             * Comprobar que la variante seleccionada
             * pertenezca al cultivo seleccionado.
             */
            if (
                !empty(
                    $datosValidados[
                        'variante_cultivo_id'
                    ]
                )
            ) {
                $varianteValida =
                    VarianteCultivo::where(
                        'id',
                        $datosValidados[
                            'variante_cultivo_id'
                        ]
                    )
                    ->where(
                        'cultivo_id',
                        $cultivo->id
                    )
                    ->exists();

                if (!$varianteValida) {
                    return response()->json([
                        'message' =>
                            'La variante seleccionada no pertenece al cultivo.'
                    ], 422);
                }
            }

            // Verificar que el nuevo polígono no se superponga
            // con polígonos pertenecientes a otra UP.
            if (
                $this->existeSolapamientoConOtraUP(
                    $datosValidados['geom'],
                    $datosValidados['up_id']
                )
            ) {
                return response()->json([
                    'message' =>
                        'No se puede registrar el polígono porque el área seleccionada ya está ocupada por otra unidad de producción.'
                ], 422);
            }

            $poligono = Poligono::create([
                'nombre' =>
                    $datosValidados['nombre'],

                'coordenadas' =>
                    $datosValidados['coordenadas'],

                /*
                 * Se conservan cultivo y cultivo_id
                 * durante la transición.
                 */
                'cultivo' =>
                    $cultivo->nombre,

                'cultivo_id' =>
                    $cultivo->id,

                'variante_cultivo_id' =>
                    $datosValidados[
                        'variante_cultivo_id'
                    ] ?? null,

                'practica_implementada_id' =>
                    $datosValidados['practica_implementada_id'],

                'geom' => DB::raw(
                    "ST_GeomFromText(" .
                    DB::getPdo()->quote(
                        $datosValidados['geom']
                    ) .
                    ", 4326)"
                ),

                'fecha_creacion' =>
                    $datosValidados[
                        'fecha_creacion'
                    ],

                'up_id' =>
                    $datosValidados['up_id'],

                // Siempre el usuario autenticado, no lo que envíe el navegador.
                'user_id' =>
                    auth()->id()
            ]);

            $poligono->load(
                $this->relacionesPoligono()
            );

            return response()->json([
                'message' =>
                    'Polígono guardado correctamente.',

                'poligono' =>
                    $poligono,

                'refresh' =>
                    true
            ], 201);

        } catch (\Exception $e) {
            Log::error(
                'Error al guardar polígono: ' .
                $e->getMessage()
            );

            return response()->json([
                'message' =>
                    'Error interno del servidor.',

                'error' =>
                    $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verificar, antes de guardar, si el polígono dibujado
     * se superpone con un polígono de otra UP.
     */
    public function verificarSolapamiento(Request $request)
    {
        $datosValidados = $request->validate([
            'geom' => [
                'required',
                'string'
            ],

            'up_id' => [
                'required',
                'exists:unidad_produccion,id'
            ]
        ]);

        $solapado = $this->existeSolapamientoConOtraUP(
            $datosValidados['geom'],
            $datosValidados['up_id']
        );

        return response()->json([
            'solapado' => $solapado
        ]);
    }

    /**
     * Determinar si el geom recibido se superpone con
     * polígonos registrados en una UP distinta.
     */
    private function existeSolapamientoConOtraUP(
        string $geom,
        $upId
    ): bool {
        return Poligono::where(
                'up_id',
                '<>',
                $upId
            )
            ->whereRaw(
                "
                ST_Area(
                    ST_Intersection(
                        geom,
                        ST_GeomFromText(?, 4326)
                    )::geography
                ) > 0.01
                ",
                [$geom]
            )
            ->exists();
    }

    /**
     * Mostrar un polígono específico.
     */
    public function show($id)
    {
        $poligono = Poligono::with(
            $this->relacionesPoligono()
        )->find($id);

        if ($poligono) {
            if (!$this->puedeAccederPoligono(auth()->user(), $poligono)) {
                return response()->json([
                    'error' =>
                        'No tiene permisos para consultar este polígono.'
                ], 403);
            }

            return response()->json($poligono);
        } else {
            return response()->json([
                'error' =>
                    'Polígono no encontrado.'
            ], 404);
        }
    }

    /**
     * Actualizar un polígono existente.
     */
    public function update(
        Request $request,
        $id
    ) {
        $datosValidados = $request->validate([
            'nombre' => [
                'sometimes',
                'string',
                'max:255'
            ],

            'coordenadas' => [
                'sometimes',
                'json'
            ],

            'cultivo_id' => [
                'sometimes',
                'integer',
                'exists:cultivos,id'
            ],

            'variante_cultivo_id' => [
                'nullable',
                'integer',
                'exists:variantes_cultivo,id'
            ],

            'practica_implementada_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:practicas_implementadas,id'
            ],

            'geom' => [
                'sometimes',
                'string'
            ],

            'fecha_creacion' => [
                'sometimes',
                'date'
            ],

            'up_id' => [
                'sometimes',
                'exists:unidad_produccion,id'
            ]
        ]);

        $poligono = Poligono::find($id);

        if (!$poligono) {
            return response()->json([
                'error' =>
                    'Polígono no encontrado.'
            ], 404);
        }

        if (!$this->puedeAccederPoligono(auth()->user(), $poligono)) {
            return response()->json([
                'message' =>
                    'No tiene permisos para modificar este polígono.'
            ], 403);
        }

        // Si se mueve a otra UP, también debe tener acceso a ella.
        if (
            isset($datosValidados['up_id']) &&
            (int) $datosValidados['up_id'] !== (int) $poligono->up_id &&
            !$this->puedeAccederUnidad(
                auth()->user(),
                UnidadProduccion::find($datosValidados['up_id'])
            )
        ) {
            return response()->json([
                'message' =>
                    'No tiene permisos sobre la unidad de producción seleccionada.'
            ], 403);
        }

        /*
         * Si no llega cultivo_id, se conserva
         * el cultivo actual.
         */
        $cultivoId =
            $datosValidados['cultivo_id']
            ?? $poligono->cultivo_id;

        $cultivo = Cultivo::find($cultivoId);

        if (!$cultivo) {
            return response()->json([
                'message' =>
                    'El cultivo seleccionado no existe.'
            ], 422);
        }

        /*
         * Si cambia el cultivo y no se envía una
         * variante nueva, se elimina la variante
         * anterior para evitar inconsistencias.
         */
        if (
            array_key_exists(
                'variante_cultivo_id',
                $datosValidados
            )
        ) {
            $varianteId =
                $datosValidados[
                    'variante_cultivo_id'
                ];
        } elseif (
            isset($datosValidados['cultivo_id']) &&
            (int) $datosValidados['cultivo_id'] !==
            (int) $poligono->cultivo_id
        ) {
            $varianteId = null;
        } else {
            $varianteId =
                $poligono->variante_cultivo_id;
        }

        /*
         * Validar que la variante pertenezca
         * al cultivo seleccionado.
         */
        if ($varianteId) {
            $varianteValida =
                VarianteCultivo::where(
                    'id',
                    $varianteId
                )
                ->where(
                    'cultivo_id',
                    $cultivo->id
                )
                ->exists();

            if (!$varianteValida) {
                return response()->json([
                    'message' =>
                        'La variante seleccionada no pertenece al cultivo.'
                ], 422);
            }
        }

        $datosActualizacion = [
            'nombre' =>
                $datosValidados['nombre']
                ?? $poligono->nombre,

            'coordenadas' =>
                $datosValidados['coordenadas']
                ?? $poligono->coordenadas,

            /*
             * El texto cultivo se actualiza
             * desde el catálogo.
             */
            'cultivo' =>
                $cultivo->nombre,

            'cultivo_id' =>
                $cultivo->id,

            'variante_cultivo_id' =>
                $varianteId,
            
            'practica_implementada_id' =>
                array_key_exists('practica_implementada_id', $datosValidados)
                    ? $datosValidados['practica_implementada_id']
                    : $poligono->practica_implementada_id,

            'fecha_creacion' =>
                $datosValidados[
                    'fecha_creacion'
                ]
                ?? $poligono->fecha_creacion,

            'up_id' =>
                $datosValidados['up_id']
                ?? $poligono->up_id
        ];

        /*
         * La geometría solamente se modifica
         * cuando viene en la solicitud.
         */
        if (!empty($datosValidados['geom'])) {
            $datosActualizacion['geom'] =
                DB::raw(
                    "ST_GeomFromText(" .
                    DB::getPdo()->quote(
                        $datosValidados['geom']
                    ) .
                    ", 4326)"
                );
        }

        $poligono->update(
            $datosActualizacion
        );

        return response()->json([
            'message' =>
                'Polígono actualizado correctamente.',

            'poligono' =>
                $poligono
                    ->fresh()
                    ->load(
                        $this->relacionesPoligono()
                    )
        ]);
    }

    /**
     * Eliminar un polígono.
     */
    public function destroy($id)
    {
        $poligono = Poligono::find($id);

        if ($poligono) {
            if (!$this->puedeAccederPoligono(auth()->user(), $poligono)) {
                return response()->json([
                    'message' =>
                        'No tiene permisos para eliminar este polígono.'
                ], 403);
            }

            $poligono->delete();

            return response()->json([
                'message' =>
                    'Polígono eliminado correctamente.'
            ]);
        } else {
            return response()->json([
                'error' =>
                    'Polígono no encontrado.'
            ], 404);
        }
    }

    /**
     * Exportar todos los polígonos del sistema
     * a un archivo KML descargable.
     * Solo disponible para el superusuario (root).
     */
    public function exportarKml()
    {
        $auth = auth()->user();

        // Segunda barrera además del middleware role:root.
        if (!$auth || $auth->tipo_usuario !== 'root') {
            abort(403, 'Solo el superusuario puede exportar los polígonos.');
        }

        $poligonos = DB::table('poligono as p')
            ->leftJoin('unidad_produccion as up', 'up.id', '=', 'p.up_id')
            ->leftJoin('cultivos as c', 'c.id', '=', 'p.cultivo_id')
            ->leftJoin('variantes_cultivo as v', 'v.id', '=', 'p.variante_cultivo_id')
            ->leftJoin('practicas_implementadas as pi', 'pi.id', '=', 'p.practica_implementada_id')
            ->leftJoin('users as u', 'u.id', '=', 'p.user_id')
            ->whereNotNull('p.geom')
            // La columna geom es geography; ST_IsValid/ST_AsKML trabajan sobre geometry.
            ->whereRaw('ST_IsValid(p.geom::geometry)')
            ->select([
                'p.id',
                'p.nombre',
                'p.fecha_creacion',
                'p.up_id',
                'up.nombre_up',
                'up.localidad',
                DB::raw('COALESCE(c.nombre, p.cultivo) as cultivo'),
                'c.color as cultivo_color',
                'v.nombre as variante',
                'pi.nombre as practica',
                'u.name as usuario',
                DB::raw('ROUND((ST_Area(p.geom::geography) / 10000)::numeric, 4) as hectareas'),
                DB::raw('ST_AsKML(p.geom::geometry) as kml_geom'),
            ])
            ->orderBy('up.nombre_up')
            ->orderBy('p.nombre')
            ->get();

        $nombreArchivo = 'poligonos_geoportal_' . now()->format('Y-m-d_His') . '.kml';

        return response()->streamDownload(function () use ($poligonos) {
            $esc = fn ($valor) => htmlspecialchars(
                (string) ($valor ?? ''),
                ENT_XML1 | ENT_QUOTES,
                'UTF-8'
            );

            echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            echo '<kml xmlns="http://www.opengis.net/kml/2.2">' . "\n";
            echo "<Document>\n";
            echo '<name>Polígonos Geoportal</name>' . "\n";
            echo '<description>Exportado el ' . $esc(now()->format('Y-m-d H:i')) . "</description>\n";

            // Un estilo por color de cultivo.
            $colores = $poligonos
                ->pluck('cultivo_color')
                ->map(fn ($c) => $this->normalizarColorHex($c))
                ->unique();

            foreach ($colores as $hex) {
                echo '<Style id="c_' . $hex . '">'
                    . '<LineStyle><color>' . $this->hexAKmlColor($hex, 'ff') . '</color><width>2</width></LineStyle>'
                    . '<PolyStyle><color>' . $this->hexAKmlColor($hex, '80') . '</color></PolyStyle>'
                    . "</Style>\n";
            }

            // Una carpeta por Unidad de Producción.
            foreach ($poligonos->groupBy('up_id') as $grupo) {
                $primero = $grupo->first();

                echo '<Folder><name>' . $esc($primero->nombre_up ?? 'Sin UP') . "</name>\n";

                foreach ($grupo as $p) {
                    $datos = [
                        'Unidad de producción' => $p->nombre_up,
                        'Localidad' => $p->localidad,
                        'Cultivo' => $p->cultivo,
                        'Variante' => $p->variante,
                        'Práctica implementada' => $p->practica,
                        'Fecha de creación' => $p->fecha_creacion,
                        'Registrado por' => $p->usuario,
                        'Hectáreas' => $p->hectareas,
                    ];

                    echo '<Placemark>';
                    echo '<name>' . $esc($p->nombre) . '</name>';
                    echo '<styleUrl>#c_' . $this->normalizarColorHex($p->cultivo_color) . '</styleUrl>';
                    echo '<ExtendedData>';
                    foreach ($datos as $campo => $valor) {
                        echo '<Data name="' . $esc($campo) . '"><value>' . $esc($valor) . '</value></Data>';
                    }
                    echo '</ExtendedData>';
                    // ST_AsKML ya devuelve <Polygon>/<MultiPolygon> válido.
                    echo $p->kml_geom;
                    echo "</Placemark>\n";
                }

                echo "</Folder>\n";
            }

            echo "</Document>\n</kml>\n";
        }, $nombreArchivo, [
            'Content-Type' => 'application/vnd.google-earth.kml+xml; charset=UTF-8',
        ]);
    }

    /**
     * Devuelve el color como RRGGBB (sin #) o un gris por defecto.
     */
    private function normalizarColorHex(?string $color): string
    {
        $hex = strtoupper(ltrim((string) $color, '#'));

        return preg_match('/^[0-9A-F]{6}$/', $hex) ? $hex : '808080';
    }

    /**
     * Convierte RRGGBB al formato de KML (aabbggrr).
     */
    private function hexAKmlColor(string $hex, string $alpha): string
    {
        return strtolower(
            $alpha . substr($hex, 4, 2) . substr($hex, 2, 2) . substr($hex, 0, 2)
        );
    }

    /**
     * Obtener el total de hectáreas
     * de todos los polígonos.
     */
    public function hectareasTotales()
    {
        $total = DB::table('poligono')
            ->selectRaw(
                'SUM(ST_Area(geom::geography) / 10000) as hectareas'
            )
            ->value('hectareas');

        return response()->json([
            'hectareas_totales' =>
                round($total, 2)
        ]);
    }

    /**
     * Obtener hectáreas por cada cultivo.
     */
    public function hectareasPorCultivo()
    {
        $resultados = DB::table(
                'poligono as p'
            )
            ->leftJoin(
                'cultivos as c',
                'c.id',
                '=',
                'p.cultivo_id'
            )
            ->select(
                'p.cultivo_id',

                DB::raw(
                    'COALESCE(c.nombre, p.cultivo) as cultivo'
                ),

                DB::raw(
                    "COALESCE(c.color, '#000000') as color"
                ),

                DB::raw(
                    'SUM(ST_Area(p.geom::geography) / 10000) as hectareas'
                )
            )
            ->groupBy(
                'p.cultivo_id',
                'c.nombre',
                'c.color',
                'p.cultivo'
            )
            ->get();

        return response()->json($resultados);
    }

    /**
     * Obtener el total de hectáreas de los
     * polígonos creados por el usuario
     * autenticado y sus usuarios a cargo.
     */
    public function hectareasTotalesUsuario()
    {
        $auth = auth()->user();

        if (!$auth) {
            return response()->json([
                'hectareas_totales' => 0
            ]);
        }

        /* ===============================
        ROOT → TODO
        =============================== */
        if ($auth->tipo_usuario === 'root') {
            $total = DB::table('poligono')
                ->selectRaw(
                    'SUM(ST_Area(geom::geography) / 10000)'
                )
                ->value('sum');

            return response()->json([
                'hectareas_totales' =>
                    round($total ?? 0, 2)
            ]);
        }

        /* ===============================
        USUARIOS PERMITIDOS
        =============================== */
        $usuariosPermitidos = collect([
            $auth->id
        ]);

        if (
            $auth->tipo_usuario ===
            'administrador'
        ) {
            $tecnicos = User::where(
                    'tipo_usuario',
                    'tecnico'
                )
                ->where('created_by', $auth->id)
                ->pluck('id');

            $jefesOperativos = User::where(
                    'tipo_usuario',
                    'jefe_operativo'
                )
                ->where(function ($query) use ($auth, $tecnicos) {
                    $query
                        ->whereIn('created_by', $tecnicos)
                        ->orWhere('created_by', $auth->id);
                })
                ->pluck('id');

            $capturistas = User::where(
                    'tipo_usuario',
                    'capturista'
                )
                ->where(function ($query) use (
                    $auth,
                    $tecnicos,
                    $jefesOperativos
                ) {
                    $query
                        ->whereIn('created_by', $jefesOperativos)
                        ->orWhereIn('created_by', $tecnicos)
                        ->orWhere('created_by', $auth->id);
                })
                ->pluck('id');

            $usuariosPermitidos =
                $usuariosPermitidos
                    ->merge($tecnicos)
                    ->merge($jefesOperativos)
                    ->merge($capturistas)
                    ->unique();
        }

        if ($auth->tipo_usuario === 'tecnico') {
            $jefesOperativos = User::where(
                    'tipo_usuario',
                    'jefe_operativo'
                )
                ->where(
                    'created_by',
                    $auth->id
                )
                ->pluck('id');

            $capturistas = User::where(
                    'tipo_usuario',
                    'capturista'
                )
                ->whereIn(
                    'created_by',
                    $jefesOperativos
                )
                ->pluck('id');

            $usuariosPermitidos =
                $usuariosPermitidos
                    ->merge($jefesOperativos)
                    ->merge($capturistas)
                    ->unique();
        }

        if (
            $auth->tipo_usuario ===
            'jefe_operativo'
        ) {
            $capturistas = User::where(
                    'tipo_usuario',
                    'capturista'
                )
                ->where(
                    'created_by',
                    $auth->id
                )
                ->pluck('id');

            $usuariosPermitidos =
                $usuariosPermitidos
                    ->merge($capturistas)
                    ->unique();
        }

        /* ===============================
        SUMA REAL DE HECTÁREAS
        =============================== */
        $total = DB::table('poligono')
            ->whereIn(
                'user_id',
                $usuariosPermitidos
            )
            ->selectRaw(
                'SUM(ST_Area(geom::geography) / 10000)'
            )
            ->value('sum');

        return response()->json([
            'hectareas_totales' =>
                round($total ?? 0, 2)
        ]);
    }

    public function hectareasPorCultivoUsuario()
    {
        $auth = auth()->user();

        if (!$auth) {
            return response()->json([]);
        }

        $query = DB::table('poligono as p')
            ->leftJoin(
                'cultivos as c',
                'c.id',
                '=',
                'p.cultivo_id'
            );

        $usuariosPermitidos =
            $this->usuariosPermitidosPoligonos($auth);

        /*
        * Root y administrador reciben null, por lo que
        * no se aplica filtro y consultan todos los datos.
        */
        if ($usuariosPermitidos !== null) {
            $query->whereIn(
                'p.user_id',
                $usuariosPermitidos
            );
        }

        $resultados = $query
            ->select(
                'p.cultivo_id',

                DB::raw(
                    'COALESCE(c.nombre, p.cultivo) as cultivo'
                ),

                DB::raw(
                    "COALESCE(c.color, '#000000') as color"
                ),

                DB::raw(
                    'SUM(ST_Area(p.geom::geography) / 10000) as hectareas'
                ),

                DB::raw(
                    'COUNT(p.id) as total_poligonos'
                )
            )
            ->groupBy(
                'p.cultivo_id',
                'c.nombre',
                'c.color',
                'p.cultivo'
            )
            ->orderByRaw(
                'COALESCE(c.nombre, p.cultivo)'
            )
            ->get()
            ->map(function ($resultado) {
                $resultado->hectareas = round(
                    (float) $resultado->hectareas,
                    2
                );

                $resultado->total_poligonos =
                    (int) $resultado->total_poligonos;

                return $resultado;
            });

        return response()->json($resultados);
    }

    /**
     * Obtener el número total de polígonos.
     */
    public function poligonosTotales()
    {
        $total = DB::table(
            'poligono'
        )->count();

        return response()->json([
            'poligonos_totales' =>
                $total
        ]);
    }

        // Mostrar poligonos de otras UP
    public function poligonosOtrasUP($up_id)
    {
        // Lógica para obtener los polígonos de otras UP basados en $up_id
        // El mapa solo pinta estas áreas como ocupadas; no necesita más datos.
        $poligonos = Poligono::select(['id', 'up_id', 'coordenadas'])
            ->where('up_id', '<>', $up_id)
            ->get();

        return response()->json($poligonos);
    }


    private function usuariosPermitidosPoligonos(User $auth): ?\Illuminate\Support\Collection
    {
        if (in_array(
            $auth->tipo_usuario,
            ['root', 'administrador'],
            true
        )) {
            return null;
        }

        $usuariosPermitidos = collect([
            (int) $auth->id
        ]);

        if ($auth->tipo_usuario === 'tecnico') {
            $jefesOperativos = User::where(
                    'tipo_usuario',
                    'jefe_operativo'
                )
                ->where(
                    'created_by',
                    $auth->id
                )
                ->pluck('id');

            $capturistas = User::where(
                    'tipo_usuario',
                    'capturista'
                )
                ->where(function ($query) use (
                    $auth,
                    $jefesOperativos
                ) {
                    $query
                        ->where(
                            'created_by',
                            $auth->id
                        )
                        ->orWhereIn(
                            'created_by',
                            $jefesOperativos
                        );
                })
                ->pluck('id');

            return $usuariosPermitidos
                ->merge($jefesOperativos)
                ->merge($capturistas)
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();
        }

        if ($auth->tipo_usuario === 'jefe_operativo') {
            $capturistas = User::where(
                    'tipo_usuario',
                    'capturista'
                )
                ->where(
                    'created_by',
                    $auth->id
                )
                ->pluck('id');

            return $usuariosPermitidos
                ->merge($capturistas)
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();
        }

        if ($auth->tipo_usuario === 'capturista') {
            return $usuariosPermitidos;
        }

        return collect();
    }

    /**
     * Determinar si el usuario puede consultar o modificar
     * un polígono, siguiendo la misma jerarquía del listado:
     *
     * - root y administrador: cualquier polígono.
     * - técnico / jefe operativo / capturista: polígonos
     *   trazados por alguien de su jerarquía, o que estén
     *   en una UP creada por alguien de su jerarquía.
     * - capturista: además, polígonos de las UP que tiene asignadas.
     */
    private function puedeAccederPoligono(?User $auth, Poligono $poligono): bool
    {
        if (!$auth) {
            return false;
        }

        $usuariosPermitidos =
            $this->usuariosPermitidosPoligonos($auth);

        // null = sin restricción (root y administrador).
        if ($usuariosPermitidos === null) {
            return true;
        }

        if ($usuariosPermitidos->contains((int) $poligono->user_id)) {
            return true;
        }

        return $this->puedeAccederUnidad(
            $auth,
            $poligono->unidadProduccion
        );
    }

    /**
     * Determinar si el usuario puede trabajar con los polígonos
     * de una UP, con la misma jerarquía del listado de UP.
     */
    private function puedeAccederUnidad(
        ?User $auth,
        ?UnidadProduccion $unidad
    ): bool {
        if (!$auth || !$unidad) {
            return false;
        }

        $usuariosPermitidos =
            $this->usuariosPermitidosPoligonos($auth);

        // null = sin restricción (root y administrador).
        if ($usuariosPermitidos === null) {
            return true;
        }

        if ($usuariosPermitidos->contains((int) $unidad->created_by)) {
            return true;
        }

        return $auth->tipo_usuario === 'capturista'
            && (int) $unidad->capturista_id === (int) $auth->id;
    }

    /**
     * Relaciones utilizadas al consultar polígonos.
     */
    private function relacionesPoligono(): array
    {
        return [
            'user:id,name',
            'unidadProduccion',
            'cultivoCatalogo',
            'varianteCultivo',
            'practicaImplementada',
        ];
    }
}
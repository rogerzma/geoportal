// ========================================================
// MAPA DE POLÍGONOS DE UNA UP — JEFE OPERATIVO
// Basado en public/js/root/poligonoRoot.js.
// Las rutas de consulta/edición llegan desde la vista en
// window.rutasPoligonos, por lo que este archivo es igual
// para todos los roles.
// ========================================================

// ========================================================
// INICIALIZACIÓN DEL MAPA
// ========================================================

var map = L.map('map').setView(
    [22.9011, -102.6581],
    15
);

L.tileLayer(
    'https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}&key=TU_API_KEY',
    {
        attribution: '&copy; Google Maps'
    }
).addTo(map);

// Grupo que contiene los polígonos registrados
// y el polígono nuevo que se esté dibujando.
var drawnItems = new L.FeatureGroup();

map.addLayer(drawnItems);

// Poligonos que pertenecen a otras UP

var poligonosOcupados = new L.FeatureGroup();
map.addLayer(poligonosOcupados);


// ========================================================
// COORDENADAS EN TIEMPO REAL
// ========================================================

map.on('mousemove', function (event) {
    const latitud =
        event.latlng.lat.toFixed(6);

    const longitud =
        event.latlng.lng.toFixed(6);

    const elementoCoordenadas =
        document.getElementById('lat-lng');

    if (elementoCoordenadas) {
        elementoCoordenadas.textContent =
            `Lat: ${latitud}, Lng: ${longitud}`;
    }
});

// ========================================================
// BUSCADOR POR COORDENADAS
// ========================================================

let marcadorBusquedaCoordenadas = null;

const inputBuscadorCoordenadas =
    document.getElementById(
        'buscador-coordenadas'
    );

const botonBuscarCoordenadas =
    document.getElementById(
        'btn-buscar-coordenadas'
    );

const mensajeBusquedaCoordenadas =
    document.getElementById(
        'mensaje-busqueda-coordenadas'
    );

/**
 * Limpiar el mensaje mostrado debajo del buscador.
 */
function limpiarMensajeBusquedaCoordenadas() {
    if (!mensajeBusquedaCoordenadas) {
        return;
    }

    mensajeBusquedaCoordenadas.textContent = '';
    mensajeBusquedaCoordenadas.className = '';
}

/**
 * Mostrar mensaje del buscador.
 */
function mostrarMensajeBusquedaCoordenadas(
    mensaje,
    tipo = 'error'
) {
    if (!mensajeBusquedaCoordenadas) {
        return;
    }

    mensajeBusquedaCoordenadas.textContent =
        mensaje;

    mensajeBusquedaCoordenadas.className =
        tipo === 'exito'
            ? 'mensaje-coordenadas-exito'
            : 'mensaje-coordenadas-error';
}

/**
 * Buscar una ubicación utilizando el formato:
 *
 * latitud, longitud
 *
 * Ejemplo:
 * 22.7700, -102.5700
 */
function buscarPorCoordenadas() {
    limpiarMensajeBusquedaCoordenadas();

    if (!inputBuscadorCoordenadas) {
        return;
    }

    const valor =
        inputBuscadorCoordenadas
            .value
            .trim();

    if (!valor) {
        mostrarMensajeBusquedaCoordenadas(
            'Ingrese una latitud y una longitud.'
        );

        return;
    }

    const partes = valor
        .split(',')
        .map(function (parte) {
            return parte.trim();
        });

    if (partes.length !== 2) {
        mostrarMensajeBusquedaCoordenadas(
            'Utilice el formato latitud, longitud. Ejemplo: 22.7700, -102.5700.'
        );

        return;
    }

    const latitud =
        Number(partes[0]);

    const longitud =
        Number(partes[1]);

    if (
        !Number.isFinite(latitud) ||
        !Number.isFinite(longitud)
    ) {
        mostrarMensajeBusquedaCoordenadas(
            'La latitud y la longitud deben ser valores numéricos.'
        );

        return;
    }

    if (
        latitud < -90 ||
        latitud > 90
    ) {
        mostrarMensajeBusquedaCoordenadas(
            'La latitud debe encontrarse entre -90 y 90.'
        );

        return;
    }

    if (
        longitud < -180 ||
        longitud > 180
    ) {
        mostrarMensajeBusquedaCoordenadas(
            'La longitud debe encontrarse entre -180 y 180.'
        );

        return;
    }

    /*
     * Centrar el mapa sin eliminar
     * los polígonos cargados.
     */
    map.setView(
        [latitud, longitud],
        18
    );

    /*
     * Eliminar el marcador anterior.
     */
    if (marcadorBusquedaCoordenadas) {
        map.removeLayer(
            marcadorBusquedaCoordenadas
        );
    }

    marcadorBusquedaCoordenadas =
        L.circleMarker(
            [latitud, longitud],
            {
                radius: 8,
                color: '#9d2449',
                fillColor: '#9d2449',
                fillOpacity: 0.8,
                weight: 3
            }
        )
        .addTo(map)
        .bindPopup(`
            <strong>Coordenada buscada</strong>
            <br>
            Latitud: ${latitud.toFixed(6)}
            <br>
            Longitud: ${longitud.toFixed(6)}
        `)
        .openPopup();

    const elementoCoordenadas =
        document.getElementById('lat-lng');

    if (elementoCoordenadas) {
        elementoCoordenadas.textContent =
            `Lat: ${latitud.toFixed(6)}, ` +
            `Lng: ${longitud.toFixed(6)}`;
    }

    mostrarMensajeBusquedaCoordenadas(
        'Coordenadas localizadas correctamente.',
        'exito'
    );
}

if (botonBuscarCoordenadas) {
    botonBuscarCoordenadas.addEventListener(
        'click',
        buscarPorCoordenadas
    );
}

if (inputBuscadorCoordenadas) {
    inputBuscadorCoordenadas.addEventListener(
        'keydown',
        function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                buscarPorCoordenadas();
            }
        }
    );

    inputBuscadorCoordenadas.addEventListener(
        'input',
        limpiarMensajeBusquedaCoordenadas
    );
}

// ========================================================
// COLORES DE CULTIVO
// ========================================================

const COLORES_CULTIVO = {
    'Alfalfa': '#00692C',
    'Algodon': '#EDEDED',
    'Ajo': '#FFE880',
    'Avena': '#B2BABB',
    'Cebada': '#A0522D',
    'Cebolla': '#D7BDE2',
    'Chile': '#1A6E0D',
    'Ciruela': '#7E57C2',
    'Durazno': '#FFB74D',
    'En descanso': '#7D7D7D',
    'Fresa': '#FF0D3D',
    'Frijol': '#57352B',
    'Guayaba': '#E91E63',
    'Maiz': '#F9A825',
    'Manzana': '#8BC34A',
    'Nogal': '#8B4513',
    'Nopal': '#388E3C',
    'Pepino': '#4CAF50',
    'Sorgo': '#8D5524',
    'Tomate': '#E53935',
    'Tomatillo': '#32CD32',
    'Trigo': '#F4D03F',
    'Uva': '#360869',
    'Zanahoria': '#FF9800',
    'Sin cultivo': '#000000'
};

function colorPorCultivo(cultivo) {
    return COLORES_CULTIVO[cultivo]
        || '#000000';
}


// ========================================================
// ESTILO GRIS PARA POLÍGONOS REGISTRADOS
// ========================================================

const ESTILO_GRIS_REGISTRO = {
    color: '#666666',
    fillColor: '#808080',
    fillOpacity: 0.65,
    weight: 2
};

/**
 * Cambiar temporalmente a gris los polígonos
 * registrados mientras está activo el modo dibujo.
 */
function pintarRegistradosEnGris() {
    drawnItems.eachLayer(function (layer) {
        if (
            !layer._esRegistrado ||
            !layer.setStyle
        ) {
            return;
        }

        if (!layer._estiloOriginal) {
            layer._estiloOriginal = {
                color:
                    layer.options.color,

                fillColor:
                    layer.options.fillColor
                    || layer.options.color,

                fillOpacity:
                    layer.options.fillOpacity,

                weight:
                    layer.options.weight || 2
            };
        }

        layer.setStyle(
            ESTILO_GRIS_REGISTRO
        );
    });
}

/**
 * Recuperar el color original
 * de los polígonos registrados.
 */
function restaurarColorRegistrados() {
    drawnItems.eachLayer(function (layer) {
        if (
            !layer._esRegistrado ||
            !layer.setStyle ||
            !layer._estiloOriginal
        ) {
            return;
        }

        layer.setStyle(
            layer._estiloOriginal
        );
    });
}


// ========================================================
// PARÁMETRO DE LA UNIDAD DE PRODUCCIÓN
// ========================================================

function getUpIdFromUrl() {
    const parametros =
        new URLSearchParams(
            window.location.search
        );

    return parametros.get('up_id');
}


// ========================================================
// ESTADOS DE LAS HERRAMIENTAS
// ========================================================

let drawMode = false;
let drawControl = null;

let deleteMode = false;

let poligonoIdAEliminar = null;
let poligonoLayerAEliminar = null;

let drawnLayer = null;


// ========================================================
// ALERTAS: SOLO UNA VISIBLE
// ========================================================

let temporizadorAlerta = null;

/**
 * Mostrar una sola alerta.
 *
 * Si ya existe otra, se sustituye y no se acumula.
 */
function mostrarAlerta(
    mensaje,
    tipo = 'success'
) {
    const alertContainer =
        document.getElementById(
            'alertContainer'
        );

    if (!alertContainer) {
        return;
    }

    /*
     * Cancelar el temporizador anterior.
     */
    if (temporizadorAlerta) {
        clearTimeout(
            temporizadorAlerta
        );

        temporizadorAlerta = null;
    }

    /*
     * Reemplazar cualquier alerta previa.
     */
    alertContainer.innerHTML = `
        <div
            id="alerta-mapa"
            class="alert alert-${tipo} alert-dismissible fade show"
            role="alert"
        >
            <span>
                ${escaparHtmlAlerta(mensaje)}
            </span>

            <button
                type="button"
                class="btn-close"
                aria-label="Cerrar"
            ></button>
        </div>
    `;

    const alerta =
        document.getElementById(
            'alerta-mapa'
        );

    if (!alerta) {
        return;
    }

    const botonCerrar =
        alerta.querySelector(
            '.btn-close'
        );

    if (botonCerrar) {
        botonCerrar.addEventListener(
            'click',
            ocultarAlertaMapa
        );
    }

    /*
     * Ocultar automáticamente.
     */
    temporizadorAlerta = setTimeout(
        ocultarAlertaMapa,
        3000
    );
}

/**
 * Ocultar la alerta actual.
 */
function ocultarAlertaMapa() {
    const alertContainer =
        document.getElementById(
            'alertContainer'
        );

    const alerta =
        document.getElementById(
            'alerta-mapa'
        );

    if (!alertContainer) {
        return;
    }

    if (temporizadorAlerta) {
        clearTimeout(
            temporizadorAlerta
        );

        temporizadorAlerta = null;
    }

    if (!alerta) {
        alertContainer.innerHTML = '';
        return;
    }

    alerta.classList.remove('show');

    setTimeout(function () {
        alertContainer.innerHTML = '';
    }, 200);
}

/**
 * Evitar insertar HTML inesperado
 * en los mensajes.
 */
function escaparHtmlAlerta(valor) {
    return String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}


// ========================================================
// MODO DIBUJO
// ========================================================

const botonDibujar =
    document.getElementById(
        'draw-poligono'
    );

if (botonDibujar) {
    botonDibujar.addEventListener(
        'click',
        function () {
            if (drawMode) {
                drawMode = false;

                if (drawControl) {
                    drawControl.disable();
                    drawControl = null;
                }

                restaurarColorRegistrados();

                map.getContainer().style.cursor =
                    '';

                mostrarAlerta(
                    'Modo dibujo desactivado.',
                    'info'
                );

                return;
            }

            /*
             * Desactivar modo eliminación
             * sin mostrar otra alerta intermedia.
             */
            deleteMode = false;

            poligonoIdAEliminar = null;
            poligonoLayerAEliminar = null;

            drawMode = true;

            const polygonOptions = {
                allowIntersection: false,
                showArea: true,

                shapeOptions: {
                    color: '#9d2449',
                    fillColor: '#9d2449',
                    fillOpacity: 0.45,
                    weight: 3
                }
            };

            drawControl =
                new L.Draw.Polygon(
                    map,
                    polygonOptions
                );

            drawControl.enable();

            pintarRegistradosEnGris();

            map.getContainer().style.cursor =
                'crosshair';

            mostrarAlerta(
                'Modo dibujo activado.',
                'info'
            );
        }
    );
}


// ========================================================
// MODO ELIMINACIÓN
// ========================================================

const botonEliminar =
    document.getElementById(
        'delete-poligono'
    );

if (botonEliminar) {
    botonEliminar.addEventListener(
        'click',
        function () {
            if (deleteMode) {
                deleteMode = false;

                map.getContainer().style.cursor =
                    '';

                poligonoIdAEliminar = null;
                poligonoLayerAEliminar = null;

                mostrarAlerta(
                    'Modo eliminación desactivado.',
                    'info'
                );

                return;
            }

            /*
             * Desactivar dibujo sin mostrar
             * una alerta adicional.
             */
            if (drawMode) {
                drawMode = false;

                if (drawControl) {
                    drawControl.disable();
                    drawControl = null;
                }

                restaurarColorRegistrados();
            }

            deleteMode = true;

            map.getContainer().style.cursor =
                'crosshair';

            mostrarAlerta(
                'Modo eliminación activado. Seleccione un polígono.',
                'warning'
            );
        }
    );
}


// ========================================================
// CARGAR POLÍGONOS DE UNA UP
// ========================================================


function cargarPoligonosPorUP(upId) {
    drawnItems.clearLayers();

    // Se regresa la promesa para poder esperar
    // la recarga (por ejemplo, después de editar).
    return fetch(`/api/poligonos/up/${upId}`, {
        headers: {
            Accept: 'application/json'
        }
    })
        .then(function (response) {
            if (!response.ok) {
                throw new Error(
                    'No fue posible cargar los polígonos.'
                );
            }

            return response.json();
        })
        .then(function (poligonos) {
            let allCoords = [];

            poligonos.forEach(
                function (poligono) {
                    let coords;

                    try {
                        coords = JSON
                            .parse(
                                poligono.coordenadas
                            )
                            .map(
                                function (
                                    coordenada
                                ) {
                                    return [
                                        Number(
                                            coordenada.lat
                                        ),

                                        Number(
                                            coordenada.lng
                                        )
                                    ];
                                }
                            );
                    } catch (error) {
                        console.error(
                            'Coordenadas inválidas:',
                            poligono.id,
                            error
                        );

                        return;
                    }

                    allCoords =
                        allCoords.concat(coords);

                    const color =
                        poligono
                            .cultivo_catalogo
                            ?.color
                        || colorPorCultivo(
                            poligono.cultivo
                        );

                    const estiloOriginal = {
                        color: color,
                        fillColor: color,
                        fillOpacity: 0.9,
                        weight: 2
                    };

                    const polygon =
                        L.polygon(
                            coords,
                            estiloOriginal
                        )
                        .addTo(drawnItems);

                    polygon._esRegistrado = true;

                    polygon._estiloOriginal = {
                        ...estiloOriginal
                    };

                    const nombreCultivo =
                        poligono
                            .cultivo_catalogo
                            ?.nombre
                        || poligono.cultivo
                        || 'Sin cultivo';

                    const varianteCultivo =
                        poligono.variante_cultivo
                            ? poligono.variante_cultivo.nombre
                            : null;

                    const lineaVariante =
                        varianteCultivo
                            ? `
                                <strong>Variante:</strong>
                                ${escaparHtmlAlerta(varianteCultivo)}
                                <br>
                            `
                            : '';

                    const practicaImplementada =
                        poligono.practica_implementada
                            ? poligono.practica_implementada.nombre
                            : null;

                    const lineaPractica =
                        practicaImplementada
                            ? `
            <strong>Práctica implementada:</strong>
            ${escaparHtmlAlerta(practicaImplementada)}
            <br>
        `
                            : '';

                    polygon.bindPopup(`
                        <div class="popup-poligono">

                            <div class="popup-poligono-info">

                                <div>
                                    <strong>Nombre:</strong>
                                    ${escaparHtmlAlerta(poligono.nombre)}
                                </div>

                                <div>
                                    <strong>Cultivo:</strong>
                                    ${escaparHtmlAlerta(nombreCultivo)}
                                </div>

                                ${varianteCultivo ? `
                                    <div>
                                        <strong>Variante:</strong>
                                        ${escaparHtmlAlerta(varianteCultivo)}
                                    </div>
                                ` : ''}

                                ${practicaImplementada ? `
                                    <div>
                                        <strong>Práctica implementada:</strong>
                                        ${escaparHtmlAlerta(practicaImplementada)}
                                    </div>
                                ` : ''}

                                <div>
                                    <strong>Fecha de creación:</strong>
                                    ${escaparHtmlAlerta(poligono.fecha_creacion)}
                                </div>

                            </div>

                            <div class="popup-poligono-acciones">

                                <button
                                    type="button"
                                    class="btn-editar-poligono"
                                    data-poligono-id="${Number(poligono.id)}"
                                    title="Modificar datos del cultivo"
                                    aria-label="Modificar datos del cultivo"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg"
                                         width="16" height="16" viewBox="0 0 16 16"
                                         fill="currentColor" aria-hidden="true">
                                        <path d="M12.854.146a.5.5 0 0 0-.708 0l-1 1L14.854 4.854l1-1a.5.5 0 0 0 0-.708zM13.793 5.914 10.086 2.207 1 11.293V15h3.707zM0 11.086v4.414a.5.5 0 0 0 .5.5h4.414z"/>
                                    </svg>
                                </button>

                            </div>

                        </div>
                    `);

                    polygon.on(
                        'click',
                        function () {
                            if (!deleteMode) {
                                return;
                            }

                            poligonoIdAEliminar =
                                poligono.id;

                            poligonoLayerAEliminar =
                                polygon;

                            const modalElement =
                                document.getElementById(
                                    'modalEliminarPoligono'
                                );

                            const modal =
                                bootstrap.Modal
                                    .getOrCreateInstance(
                                        modalElement
                                    );

                            modal.show();
                        }
                    );
                }
            );

            if (drawMode) {
                pintarRegistradosEnGris();
            }

            if (allCoords.length > 0) {
                const bounds =
                    L.latLngBounds(allCoords);

                map.fitBounds(bounds, {
                    padding: [30, 30]
                });
            }
        })
        .catch(function (error) {
            console.error(
                'Error al cargar los polígonos:',
                error
            );

            mostrarAlerta(
                'Error al cargar los polígonos.',
                'danger'
            );
        });
}

// ========================================================
// CARGAR POLÍGONOS DE OTRAS UP
// ========================================================

function cargarPoligonosOtrasUP(upId) {

    poligonosOcupados.clearLayers();

    fetch(`/api/poligonos/otras-up/${upId}`, {
        headers: {
            Accept: 'application/json'
        }
    })
        .then(function (response) {

            if (!response.ok) {
                throw new Error(
                    'No fue posible cargar las áreas ocupadas.'
                );
            }

            return response.json();
        })
        .then(function (poligonos) {

            poligonos.forEach(function (poligono) {

                let coords;

                try {

                    coords = JSON
                        .parse(poligono.coordenadas)
                        .map(function (coordenada) {
                            return [
                                Number(coordenada.lat),
                                Number(coordenada.lng)
                            ];
                        });

                } catch (error) {

                    console.error(
                        'Coordenadas inválidas:',
                        poligono.id,
                        error
                    );

                    return;
                }

                const polygon = L.polygon(
                    coords,
                    {
                        color: '#666666',
                        fillColor: '#808080',
                        fillOpacity: 0.55,
                        weight: 2
                    }
                ).addTo(poligonosOcupados);

                polygon._esAreaOcupada = true;
                polygon._poligonoId = poligono.id;
                polygon._upId = poligono.up_id;

                // Fin de la iteración para cada polígono
            });

        })
        .catch(function (error) {

            console.error(
                'Error al cargar áreas ocupadas:',
                error
            );

        });
}


// ========================================================
// CARGAR TODOS LOS POLÍGONOS
// ========================================================

function cargarPoligonos() {
    drawnItems.clearLayers();

    return fetch('/api/poligonos', {
        headers: {
            Accept: 'application/json'
        }
    })
        .then(function (response) {
            if (!response.ok) {
                throw new Error(
                    'No fue posible cargar los polígonos.'
                );
            }

            return response.json();
        })
        .then(function (poligonos) {
            let allCoords = [];

            poligonos.forEach(
                function (poligono) {
                    let coords;

                    try {
                        coords = JSON
                            .parse(
                                poligono.coordenadas
                            )
                            .map(
                                function (
                                    coordenada
                                ) {
                                    return [
                                        Number(
                                            coordenada.lat
                                        ),

                                        Number(
                                            coordenada.lng
                                        )
                                    ];
                                }
                            );
                    } catch (error) {
                        console.error(
                            'Coordenadas inválidas:',
                            poligono.id,
                            error
                        );

                        return;
                    }

                    allCoords =
                        allCoords.concat(coords);

                    const color =
                        poligono
                            .cultivo_catalogo
                            ?.color
                        || colorPorCultivo(
                            poligono.cultivo
                        );

                    const estiloOriginal = {
                        color: color,
                        fillColor: color,
                        fillOpacity: 0.9,
                        weight: 2
                    };

                    const polygon =
                        L.polygon(
                            coords,
                            estiloOriginal
                        )
                        .addTo(drawnItems);

                    polygon._esRegistrado = true;

                    polygon._estiloOriginal = {
                        ...estiloOriginal
                    };

                    polygon.bindPopup(`
                        <strong>Nombre:</strong>
                        ${escaparHtmlAlerta(
                            poligono.nombre
                        )}
                        <br>

                        <strong>Cultivo:</strong>
                        ${escaparHtmlAlerta(
                            poligono.cultivo
                        )}
                        <br>

                        <strong>Unidad de producción:</strong>
                        ${escaparHtmlAlerta(
                            poligono.up_id
                        )}
                        <br>

                        <strong>Usuario:</strong>
                        ${escaparHtmlAlerta(
                            poligono.user
                                ? poligono.user.name
                                : 'N/A'
                        )}
                        <br>

                        <strong>Fecha de creación:</strong>
                        ${escaparHtmlAlerta(
                            poligono.fecha_creacion
                        )}
                    `);

                    polygon.on(
                        'click',
                        function () {
                            if (!deleteMode) {
                                return;
                            }

                            poligonoIdAEliminar =
                                poligono.id;

                            poligonoLayerAEliminar =
                                polygon;

                            const modalElement =
                                document.getElementById(
                                    'modalEliminarPoligono'
                                );

                            const modal =
                                bootstrap.Modal
                                    .getOrCreateInstance(
                                        modalElement
                                    );

                            modal.show();
                        }
                    );
                }
            );

            if (drawMode) {
                pintarRegistradosEnGris();
            }

            if (allCoords.length > 0) {
                const bounds =
                    L.latLngBounds(allCoords);

                map.fitBounds(bounds, {
                    padding: [30, 30]
                });
            }
        })
        .catch(function (error) {
            console.error(
                'Error al cargar los polígonos:',
                error
            );

            mostrarAlerta(
                'Error al cargar los polígonos.',
                'danger'
            );
        });
}


// ========================================================
// CARGA INICIAL
// ========================================================

const upId = getUpIdFromUrl();

if (upId) {
    cargarPoligonosPorUP(upId);
    cargarPoligonosOtrasUP(upId);
} else {
    cargarPoligonos();
}


// ========================================================
// CULTIVOS, VARIANTES Y PRÁCTICAS
// ========================================================

const selectorCultivo =
    document.getElementById('cultivo_id');

const selectorVariante =
    document.getElementById('variante_cultivo_id');

const selectorPractica =
    document.getElementById('practica_implementada_id');

function cargarVariantes() {

    if (!selectorCultivo || !selectorVariante) {
        return;
    }

    selectorVariante.innerHTML = '';

    const cultivo =
        window.cultivosCatalogo.find(function (c) {
            return Number(c.id) === Number(selectorCultivo.value);
        });

    if (!cultivo) {

        selectorVariante.disabled = true;

        selectorVariante.innerHTML =
            '<option value="">Primero seleccione un cultivo</option>';

        return;
    }

    if (!cultivo.variantes.length) {

        selectorVariante.disabled = true;

        selectorVariante.innerHTML =
            '<option value="">No existen variantes</option>';

        return;
    }

    selectorVariante.disabled = false;

    selectorVariante.innerHTML =
        '<option value="">Seleccione...</option>';

    cultivo.variantes.forEach(function (v) {

        const opcion = document.createElement('option');

        opcion.value = v.id;
        opcion.textContent = v.nombre;

        selectorVariante.appendChild(opcion);

    });

}

function cargarPracticas() {

    if (!selectorCultivo || !selectorPractica) {
        return;
    }

    selectorPractica.innerHTML = '';

    // Esperar a que el usuario seleccione un cultivo.
    if (!selectorCultivo.value) {

        selectorPractica.disabled = true;

        selectorPractica.innerHTML =
            '<option value="">Primero seleccione un cultivo</option>';

        return;
    }

    // Catálogo de prácticas obtenido desde Laravel.
    const practicas = window.practicasCatalogo || [];

    if (!practicas.length) {

        selectorPractica.disabled = true;

        selectorPractica.innerHTML =
            '<option value="">No existen prácticas registradas</option>';

        return;
    }

    selectorPractica.disabled = false;

    selectorPractica.innerHTML =
        '<option value="">Seleccione una práctica...</option>';

    practicas.forEach(function (practica) {

        const opcion = document.createElement('option');

        opcion.value = practica.id;

        opcion.textContent =
            practica.clave + ' - ' + practica.nombre;

        selectorPractica.appendChild(opcion);

    });
}

if (selectorCultivo) {

    selectorCultivo.addEventListener('change', function () {

        cargarVariantes();

        cargarPracticas();

    });

}

// ========================================================
// POLÍGONO DIBUJADO
// ========================================================

/**
 * Crear y activar nuevamente el control de dibujo,
 * usado tanto al cancelar como al rechazar un polígono.
 */
function activarControlDibujo() {
    const polygonOptions = {
        allowIntersection: false,
        showArea: true,

        shapeOptions: {
            color: '#9d2449',
            fillColor: '#9d2449',
            fillOpacity: 0.45,
            weight: 3
        }
    };

    drawControl =
        new L.Draw.Polygon(
            map,
            polygonOptions
        );

    drawControl.enable();
}

/**
 * Mostrar el modal de error de registro
 * por solapamiento con otra UP.
 */
function mostrarErrorSolapamiento() {
    const modalElement =
        document.getElementById(
            'modalErrorSolapamiento'
        );

    if (!modalElement) {
        mostrarAlerta(
            'No se puede registrar el polígono porque el área seleccionada ya está ocupada por otra unidad de producción.',
            'danger'
        );

        return;
    }

    const modal =
        bootstrap.Modal
            .getOrCreateInstance(
                modalElement
            );

    modal.show();
}

map.on(
    L.Draw.Event.CREATED,
    function (event) {
        if (drawnLayer) {
            drawnItems.removeLayer(
                drawnLayer
            );
        }

        drawnLayer = event.layer;

        drawnItems.addLayer(
            drawnLayer
        );

        const latlngs =
            drawnLayer.getLatLngs()[0];

        const coords = latlngs
            .map(function (coordenada) {
                return (
                    `${coordenada.lng} ` +
                    `${coordenada.lat}`
                );
            })
            .join(', ');

        const wktPolygon =
            `POLYGON((${coords}, ` +
            `${latlngs[0].lng} ` +
            `${latlngs[0].lat}))`;

        const upIdActual =
            document.getElementById('up_id')
                .value;

        fetch('/api/poligonos/verificar-solapamiento', {
            method: 'POST',

            headers: {
                'Content-Type':
                    'application/json',

                Accept:
                    'application/json',

                'X-CSRF-TOKEN':
                    document.querySelector(
                        'meta[name="csrf-token"]'
                    )?.content ?? ''
            },

            body: JSON.stringify({
                geom: wktPolygon,
                up_id: upIdActual
            })
        })
            .then(function (response) {
                return response.json();
            })
            .then(function (json) {
                if (json.solapado) {
                    drawnItems.removeLayer(
                        drawnLayer
                    );

                    drawnLayer = null;

                    mostrarErrorSolapamiento();

                    if (drawMode) {
                        activarControlDibujo();
                    }

                    return;
                }

                document
                    .getElementById('geom')
                    .value =
                        wktPolygon;

                document
                    .getElementById('coordenadas')
                    .value =
                        JSON.stringify(latlngs);

                document
                    .getElementById(
                        'fecha_creacion'
                    )
                    .value =
                        new Date()
                            .toISOString()
                            .slice(0, 10);

                const modalElement =
                    document.getElementById(
                        'parcelaModal'
                    );

                const modal =
                    bootstrap.Modal
                        .getOrCreateInstance(
                            modalElement
                        );

                modal.show();
            })
            .catch(function (error) {
                console.error(
                    'Error al verificar el solapamiento:',
                    error
                );

                drawnItems.removeLayer(
                    drawnLayer
                );

                drawnLayer = null;

                mostrarAlerta(
                    'No fue posible validar el polígono. Intente nuevamente.',
                    'danger'
                );

                if (drawMode) {
                    activarControlDibujo();
                }
            });
    }
);



// ========================================================
// CANCELAR REGISTRO DEL POLÍGONO
// ========================================================

const botonCancelarParcela =
    document.querySelector(
        '#parcelaModal .btn-secondary'
    );

if (botonCancelarParcela) {
    botonCancelarParcela.addEventListener(
        'click',
        function () {
            const modalElement =
                document.getElementById(
                    'parcelaModal'
                );

            const modal =
                bootstrap.Modal
                    .getInstance(
                        modalElement
                    );

            if (modal) {
                modal.hide();
            }

            if (drawnLayer) {
                drawnItems.removeLayer(
                    drawnLayer
                );

                drawnLayer = null;
            }

            /*
             * Reactivar el controlador actual,
             * no crear uno nuevo sin referencia.
             */
            if (drawMode) {
                activarControlDibujo();

                mostrarAlerta(
                    'Modo dibujo activado nuevamente.',
                    'info'
                );
            }
        }
    );
}


// ========================================================
// CANCELAR ELIMINACIÓN
// ========================================================

const botonCancelarEliminacion =
    document.querySelector(
        '#modalEliminarPoligono .btn-secondary'
    );

if (botonCancelarEliminacion) {
    botonCancelarEliminacion.addEventListener(
        'click',
        function () {
            const modalElement =
                document.getElementById(
                    'modalEliminarPoligono'
                );

            const modal =
                bootstrap.Modal
                    .getInstance(
                        modalElement
                    );

            if (modal) {
                modal.hide();
            }

            deleteMode = true;

            map.getContainer().style.cursor =
                'crosshair';

            poligonoIdAEliminar = null;
            poligonoLayerAEliminar = null;

            mostrarAlerta(
                'Modo eliminación continúa activo.',
                'info'
            );
        }
    );
}


// ========================================================
// CONFIRMAR ELIMINACIÓN
// ========================================================

const botonConfirmarEliminar =
    document.getElementById(
        'btnConfirmarEliminarPoligono'
    );

if (botonConfirmarEliminar) {
    botonConfirmarEliminar.addEventListener(
        'click',
        function () {
            if (!poligonoIdAEliminar) {
                return;
            }

            fetch(
                `/api/poligonos/${poligonoIdAEliminar}`,
                {
                    method: 'DELETE',

                    headers: {
                        Accept:
                            'application/json',

                        'X-CSRF-TOKEN':
                            document.querySelector(
                                'meta[name="csrf-token"]'
                            )?.content ?? ''
                    }
                }
            )
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error(
                            'No fue posible eliminar el polígono.'
                        );
                    }

                    return response.json();
                })
                .then(function (json) {
                    const modalElement =
                        document.getElementById(
                            'modalEliminarPoligono'
                        );

                    const modal =
                        bootstrap.Modal
                            .getInstance(
                                modalElement
                            );

                    if (modal) {
                        modal.hide();
                    }

                    mostrarAlerta(
                        json.message,
                        'success'
                    );

                    if (
                        poligonoLayerAEliminar
                    ) {
                        drawnItems.removeLayer(
                            poligonoLayerAEliminar
                        );
                    }

                    poligonoIdAEliminar = null;
                    poligonoLayerAEliminar = null;
                    deleteMode = false;

                    map.getContainer().style.cursor =
                        '';
                })
                .catch(function (error) {
                    console.error(
                        'Error al eliminar:',
                        error
                    );

                    mostrarAlerta(
                        'Error al eliminar el polígono.',
                        'danger'
                    );
                });
        }
    );
}


// ========================================================
// GUARDAR POLÍGONO
// ========================================================

const formularioPoligono =
    document.getElementById(
        'poligonoForm'
    );

if (formularioPoligono) {
    formularioPoligono.addEventListener(
        'submit',
        function (event) {
            event.preventDefault();

            const campoCultivoId =
                document.getElementById(
                    'cultivo_id'
                );

            const campoVarianteId =
                document.getElementById(
                    'variante_cultivo_id'
                );

            const campoCultivoTexto =
                document.getElementById(
                    'cultivo'
                );

            const campoPracticaId =
                document.getElementById('practica_implementada_id');

            const data = {
                nombre:
                    document
                        .getElementById(
                            'nombre'
                        )
                        .value
                        .trim(),

                coordenadas:
                    document
                        .getElementById(
                            'coordenadas'
                        )
                        .value,

                geom:
                    document
                        .getElementById(
                            'geom'
                        )
                        .value
                        .trim(),

                fecha_creacion:
                    document
                        .getElementById(
                            'fecha_creacion'
                        )
                        .value
                        .trim(),

                up_id:
                    Number(
                        document
                            .getElementById(
                                'up_id'
                            )
                            .value
                    ),

                user_id:
                    Number(
                        document
                            .getElementById(
                                'user_id'
                            )
                            .value
                    )
            };

            /*
             * Compatible temporalmente con:
             *
             * 1. Selector nuevo cultivo_id.
             * 2. Selector anterior cultivo.
             */
            if (campoCultivoId) {
                data.cultivo_id =
                    Number(
                        campoCultivoId.value
                    );

                data.variante_cultivo_id =
                    campoVarianteId &&
                    campoVarianteId.value
                        ? Number(
                            campoVarianteId.value
                        )
                        : null;
            } else if (campoCultivoTexto) {
                data.cultivo =
                    campoCultivoTexto
                        .value
                        .trim();
            }

            data.practica_implementada_id =
                campoPracticaId && campoPracticaId.value
                    ? Number(campoPracticaId.value)
                    : null;

            const submitBtn =
                formularioPoligono
                    .querySelector(
                        'button[type="submit"]'
                    );

            submitBtn.disabled = true;
            submitBtn.textContent =
                'Guardando...';

            fetch('/api/poligonos', {
                method: 'POST',

                headers: {
                    'Content-Type':
                        'application/json',

                    Accept:
                        'application/json',

                    'X-CSRF-TOKEN':
                        document.querySelector(
                            'meta[name="csrf-token"]'
                        )?.content ?? ''
                },

                body:
                    JSON.stringify(data)
            })
                .then(function (response) {
                    return response
                        .json()
                        .then(function (json) {
                            if (!response.ok) {
                                throw json;
                            }

                            return json;
                        });
                })
                .then(function (json) {
                    const modalElement =
                        document.getElementById(
                            'parcelaModal'
                        );

                    const modal =
                        bootstrap.Modal
                            .getInstance(
                                modalElement
                            );

                    if (modal) {
                        modal.hide();
                    }

                    mostrarAlerta(
                        json.message,
                        'success'
                    );

                    formularioPoligono.reset();

                    if (drawnLayer) {
                        drawnItems.removeLayer(
                            drawnLayer
                        );

                        drawnLayer = null;
                    }

                    submitBtn.disabled = false;
                    submitBtn.textContent =
                        'Guardar parcela';

                    setTimeout(function () {
                        if (json.refresh) {
                            window.location.reload();
                        }
                    }, 1800);
                })
                .catch(function (error) {
                    console.error(
                        'Error del backend:',
                        error
                    );

                    const mensaje =
                        error.message
                        || error.error
                        || obtenerPrimerErrorValidacion(
                            error.errors
                        )
                        || 'Error al guardar el polígono.';

                    // Si el backend detectó que el área está ocupada
                    if (
                        error.message &&
                        error.message.includes('área seleccionada ya está ocupada')
                    ) {
                        const modalElement =
                            document.getElementById(
                                'parcelaModal'
                            );

                        const modal =
                            bootstrap.Modal.getInstance(
                                modalElement
                            );

                        if (modal) {
                            modal.hide();
                        }

                        // Eliminar del mapa el polígono rechazado
                        if (drawnLayer) {
                            drawnItems.removeLayer(
                                drawnLayer
                            );

                            drawnLayer = null;
                        }

                        // Limpiar el formulario
                        formularioPoligono.reset();

                        // Permitir dibujar nuevamente
                        if (drawMode && drawControl) {
                            drawControl.enable();
                        }
                    }

                    mostrarAlerta(
                        mensaje,
                        'danger'
                    );

                    submitBtn.disabled = false;
                    submitBtn.textContent =
                        'Guardar parcela';
                });
        }
    );
}

/**
 * Obtener el primer mensaje de validación
 * devuelto por Laravel.
 */
function obtenerPrimerErrorValidacion(
    errores
) {
    if (
        !errores ||
        typeof errores !== 'object'
    ) {
        return null;
    }

    for (
        const mensajes
        of Object.values(errores)
    ) {
        if (
            Array.isArray(mensajes) &&
            mensajes.length > 0
        ) {
            return mensajes[0];
        }
    }

    return null;
}

// ========================================================
// MODIFICAR INFORMACIÓN DE UN POLÍGONO
// ========================================================

function cargarVariantesEdicion(cultivoId, varianteSeleccionada = null) {

    const select = document.getElementById('editar_variante_cultivo_id');

    select.innerHTML = '<option value="">Sin variante</option>';

    const cultivo = (window.cultivosCatalogo || []).find(
        c => String(c.id) === String(cultivoId)
    );

    if (!cultivo) {
        select.disabled = true;
        return;
    }

    const variantes = cultivo.variantes || [];

    variantes.forEach(variante => {

        const option = document.createElement('option');

        option.value = variante.id;
        option.textContent = variante.nombre;

        select.appendChild(option);

    });

    select.disabled = variantes.length === 0;

    select.value = varianteSeleccionada || '';
}

function cargarPracticasEdicion(practicaSeleccionada = null) {

    const select = document.getElementById(
        'editar_practica_implementada_id'
    );

    select.innerHTML = '<option value="">Seleccione...</option>';

    const practicas = window.practicasCatalogo || [];

    practicas.forEach(practica => {

        const option = document.createElement('option');

        option.value = practica.id;

        // Mismo formato que en el formulario de registro.
        option.textContent = practica.clave
            ? practica.clave + ' - ' + practica.nombre
            : practica.nombre;

        select.appendChild(option);

    });

    select.disabled = practicas.length === 0;

    select.value = practicaSeleccionada || '';
}

async function abrirModalEditarPoligono(id) {

    const errorDiv = document.getElementById('editar_poligono_error');

    errorDiv.style.display = 'none';
    errorDiv.textContent = '';

    try {

        if (!window.rutasPoligonos?.show) {
            throw new Error('No está configurada la ruta de consulta.');
        }

        const url = window.rutasPoligonos.show.replace(
            '__ID__',
            encodeURIComponent(id)
        );

        const respuesta = await fetch(url, {
            headers: {
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        });

        if (respuesta.status === 403) {
            throw new Error('No tiene permisos para modificar este polígono.');
        }

        if (respuesta.status === 404) {
            throw new Error('El polígono ya no existe. Recargue la página.');
        }

        if (!respuesta.ok) {
            throw new Error('No fue posible consultar los datos del polígono.');
        }

        const poligono = await respuesta.json();

        document.getElementById('editar_poligono_id').value =
            poligono.id;

        document.getElementById('editar_nombre').value =
            poligono.nombre || '';

        document.getElementById('editar_cultivo_id').value =
            poligono.cultivo_id || '';

        cargarVariantesEdicion(
            poligono.cultivo_id,
            poligono.variante_cultivo_id
        );

        cargarPracticasEdicion(
            poligono.practica_implementada_id
        );

        const modalElement = document.getElementById(
            'modalEditarPoligono'
        );

        bootstrap.Modal.getOrCreateInstance(modalElement).show();

    } catch (error) {

        console.error('Error al cargar polígono:', error);

        mostrarAlerta(error.message, 'danger');

    }
}

document.addEventListener('click', function (event) {

    const boton = event.target.closest('.btn-editar-poligono');

    if (!boton) return;

    event.preventDefault();
    event.stopPropagation();

    if (drawMode || deleteMode) {
        mostrarAlerta(
            'Desactive el modo dibujo o eliminación para modificar un polígono.',
            'warning'
        );

        return;
    }

    const poligonoId = Number(boton.dataset.poligonoId);

    // Cerrar el popup para que no quede encima del modal.
    map.closePopup();

    abrirModalEditarPoligono(poligonoId);
});

document.getElementById('editar_cultivo_id')
    ?.addEventListener('change', function () {

        cargarVariantesEdicion(this.value);

    });

document.getElementById('formEditarPoligono')
    ?.addEventListener('submit', async function (event) {

        event.preventDefault();

        const id = document.getElementById('editar_poligono_id').value;

        const errorDiv = document.getElementById('editar_poligono_error');
        const botonGuardar = document.getElementById('btnGuardarEdicionPoligono');

        errorDiv.style.display = 'none';
        errorDiv.textContent = '';

        const datos = {
            nombre: document.getElementById('editar_nombre').value.trim(),

            cultivo_id: document.getElementById('editar_cultivo_id').value,

            variante_cultivo_id:
                document.getElementById('editar_variante_cultivo_id').value || null,

            practica_implementada_id:
                document.getElementById('editar_practica_implementada_id').value || null
        };

        try {

            botonGuardar.disabled = true;
            botonGuardar.textContent = 'Guardando...';

            const url = window.rutasPoligonos.update.replace(
                '__ID__',
                encodeURIComponent(id)
            );

            const csrfToken = document.querySelector(
                'meta[name="csrf-token"]'
            )?.content;

            if (!csrfToken) {
                throw new Error('No se encontró el token CSRF.');
            }

            const respuesta = await fetch(url, {
                method: 'PUT',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(datos)
            });

            // Si la sesión expiró (419) o hubo un error del servidor,
            // Laravel puede responder HTML en lugar de JSON.
            const resultado = await respuesta.json().catch(() => ({}));

            if (respuesta.status === 419) {
                throw new Error('La sesión expiró. Recargue la página e intente de nuevo.');
            }

            if (respuesta.status === 403) {
                throw new Error('No tiene permisos para modificar este polígono.');
            }

            if (!respuesta.ok) {

                const errores = resultado.errors
                    ? Object.values(resultado.errors).flat().join(' ')
                    : resultado.message || 'No se pudo actualizar el polígono.';

                throw new Error(errores);
            }

            const modalElement = document.getElementById('modalEditarPoligono');

            bootstrap.Modal.getOrCreateInstance(modalElement).hide();

            // Recargar los polígonos para visualizar los datos actualizados.
            const upId = getUpIdFromUrl();

            if (upId) {
                await cargarPoligonosPorUP(upId);
            } else {
                await cargarPoligonos();
            }

            mostrarAlerta('Datos del polígono actualizados correctamente.', 'success');

        } catch (error) {

            console.error('Error al actualizar:', error);

            errorDiv.textContent = error.message;
            errorDiv.style.display = 'block';

        } finally {

            botonGuardar.disabled = false;
            botonGuardar.textContent = 'Guardar cambios';

        }

    });
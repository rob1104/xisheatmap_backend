<template>
    <Head title="Mapa de Calor" />

    <AdminLayout>
        <template #header>
            Mapa de Calor de Simpatizantes
        </template>

        <div class="py-6 px-4 sm:px-6 lg:px-8 bg-gray-50 min-h-screen flex flex-col">

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 mb-6 flex flex-col md:flex-row justify-between items-center gap-4">

                <div class="flex flex-col sm:flex-row items-center gap-6 w-full md:w-auto">
                    <div class="flex items-center">
                        <div class="bg-red-100 p-3 rounded-full mr-4">
                            <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">Concentración Territorial</h2>
                            <p class="text-sm text-gray-500">Total capturado: <span class="font-bold text-gray-700">{{ coordenadas.length }}</span></p>
                        </div>
                    </div>

                    <div class="bg-white border border-gray-200 px-4 py-2 rounded-lg flex items-center shadow-sm w-full sm:w-auto justify-center gap-4">
                        <span class="text-xs text-gray-800 font-bold uppercase tracking-wider">En esta vista:</span>
                        
                        <div v-if="viendoSimpatizantes" class="flex items-baseline bg-indigo-50 px-2 py-0.5 rounded border border-indigo-100">
                            <span class="text-xl font-extrabold text-indigo-600">{{ puntosVisibles }}</span>
                            <span class="text-xs text-indigo-600 ml-1 font-semibold">simpatizantes</span>
                        </div>

                        <div v-if="viendoApoyos" class="flex items-baseline bg-amber-50 px-2 py-0.5 rounded border border-amber-100">
                            <span class="text-xl font-extrabold text-amber-600">{{ apoyosVisibles }}</span>
                            <span class="text-xs text-amber-600 ml-1 font-semibold">apoyos</span>
                        </div>
                        <div v-if="viendoCasas" class="flex items-baseline bg-blue-50 px-2 py-0.5 rounded border border-blue-100">
                            <span class="text-xl font-extrabold text-blue-600">{{ casasVisibles }}</span>
                            <span class="text-xs text-blue-600 ml-1 font-semibold">casas</span>
                        </div>

                    </div>
                </div>

                <div class="flex flex-wrap gap-2 w-full md:w-auto justify-end">
                    <button @click="toggleHeatmap" :class="viendoSimpatizantes ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-white border-gray-300 text-gray-700'" class="px-4 py-2 border rounded-lg text-sm font-semibold transition-colors flex items-center gap-2">
                        <div :class="viendoSimpatizantes ? 'bg-indigo-500 animate-pulse' : 'bg-gray-300'" class="w-2 h-2 rounded-full"></div>
                        Simpatizantes
                    </button>

                    <button @click="toggleBrigadistas" :class="viendoBrigadistas ? 'bg-green-50 text-green-700 border-green-200' : 'bg-white border-gray-300 text-gray-700'" class="px-4 py-2 border rounded-lg text-sm font-semibold transition-colors flex items-center gap-2">
                        <div :class="viendoBrigadistas ? 'bg-green-500 animate-pulse' : 'bg-gray-300'" class="w-2 h-2 rounded-full"></div>
                        Brigadistas
                    </button>

                    <button @click="toggleApoyos" :class="viendoApoyos ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-white border-gray-300 text-gray-700'" class="px-4 py-2 border rounded-lg text-sm font-semibold transition-colors flex items-center gap-2">
                        <div :class="viendoApoyos ? 'bg-amber-500 animate-pulse' : 'bg-gray-300'" class="w-2 h-2 rounded-full"></div>
                        Apoyos
                    </button>
                    <button @click="toggleCasas" :class="viendoCasas ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-white border-gray-300 text-gray-700'" class="px-4 py-2 border rounded-lg text-sm font-semibold transition-colors flex items-center gap-2">
                        <div :class="viendoCasas ? 'bg-blue-500 animate-pulse' : 'bg-gray-300'" class="w-2 h-2 rounded-full"></div>
                        Casas Mesil
                    </button>


                    <button @click="changeRadius" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-sm font-semibold transition-colors">
                        Radio
                    </button>

                    <!-- botón Capa Secciones Electorales -->
                    <button
                        @click="toggleSecciones"
                        :class="viendoSecciones ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-white border-gray-300 text-gray-700'"
                        class="px-4 py-2 border rounded-lg text-sm font-semibold transition-colors flex items-center gap-2"
                    >
                        <div :class="viendoSecciones ? 'bg-blue-500 animate-pulse' : 'bg-gray-300'" class="w-2 h-2 rounded-full"></div>
                        <span v-if="cargandoSecciones" class="inline-flex items-center">
                            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Cargando...
                        </span>
                        <span v-else>Secciones</span>
                    </button>

                    <!-- Selector de vista de la capa de secciones -->
                    <div
                        v-if="viendoSecciones && resumenSecciones"
                        class="inline-flex rounded-lg border border-gray-300 overflow-hidden text-sm font-semibold"
                        role="group"
                        aria-label="Colorear secciones por"
                    >
                        <button
                            type="button"
                            @click="modoSecciones = 'cobertura'"
                            :aria-pressed="modoSecciones === 'cobertura'"
                            :class="modoSecciones === 'cobertura' ? 'bg-blue-700 text-white' : 'bg-white text-gray-700 hover:bg-gray-50'"
                            class="px-3 py-2 transition-colors"
                        >
                            Cobertura LN%
                        </button>
                        <button
                            type="button"
                            @click="modoSecciones = 'simpatizantes'"
                            :aria-pressed="modoSecciones === 'simpatizantes'"
                            :class="modoSecciones === 'simpatizantes' ? 'bg-blue-700 text-white' : 'bg-white text-gray-700 hover:bg-gray-50'"
                            class="px-3 py-2 border-l border-gray-300 transition-colors"
                        >
                            Simpatizantes
                        </button>
                    </div>
                </div>
            </div>

            <div @mouseenter="mapHoverActivo = true" @mouseleave="mapHoverActivo = false" class="flex-1 bg-white rounded-xl shadow-md border border-gray-200 overflow-hidden relative min-h-[600px]">
                <div
                    ref="mapContainer"
                    @mouseenter="mapHoverActivo = true"
                    @mouseleave="mapHoverActivo = false"
                    class="absolute inset-0 w-full h-full"
                ></div>

                <!-- Buscador agregado a los controles de Google Maps para que sobreviva a pantalla completa -->
                <div
                    ref="searchMapControl"
                    @mouseenter="mapHoverActivo = true"
                    @mouseleave="mapHoverActivo = false"
                    class="section-search-control m-2 w-72 max-w-[90vw]"
                    :class="mapHoverActivo || buscadorSeccionesAbierto ? 'opacity-100 pointer-events-auto' : 'opacity-0 pointer-events-none'"
                >
                    <button
                        v-if="!buscadorSeccionesAbierto"
                        type="button"
                        @click="abrirBuscadorSecciones"
                        :disabled="cargandoSecciones"
                        class="w-full flex items-center gap-2 rounded-xl border border-gray-200 bg-white/95 px-3 py-2.5 text-sm font-semibold text-slate-700 shadow-lg backdrop-blur-sm transition-colors hover:bg-white"
                        aria-label="Buscar una sección electoral"
                    >
                        <svg class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" stroke-width="2"></circle>
                            <path stroke-linecap="round" stroke-width="2" d="m16 16 4 4"></path>
                        </svg>
                        <span>{{ cargandoSecciones ? 'Cargando secciones…' : 'Buscar sección' }}</span>
                    </button>

                    <div v-else class="overflow-hidden rounded-xl border border-gray-200 bg-white/95 shadow-xl backdrop-blur-sm">
                        <div class="flex items-center gap-2 p-2">
                            <label class="sr-only" for="busqueda-seccion">Buscar por número de sección</label>
                            <input
                                id="busqueda-seccion"
                                ref="inputBusquedaSeccion"
                                v-model="busquedaSeccion"
                                type="search"
                                autocomplete="off"
                                placeholder="Número de sección"
                                class="min-w-0 flex-1 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-slate-800 outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-100"
                                @focus="listaSeccionesAbierta = true"
                                @input="listaSeccionesAbierta = true"
                                @keydown.enter.prevent="seleccionarPrimeraSeccion"
                                @keydown.esc="cerrarBuscadorSecciones"
                            >
                            <button
                                type="button"
                                @click="listaSeccionesAbierta = !listaSeccionesAbierta"
                                :aria-expanded="listaSeccionesAbierta"
                                :aria-label="listaSeccionesAbierta ? 'Ocultar lista de secciones' : 'Mostrar lista de secciones'"
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-slate-500 transition hover:bg-slate-50"
                            >
                                <svg class="h-4 w-4 transition-transform" :class="listaSeccionesAbierta ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7"></path>
                                </svg>
                            </button>
                            <button
                                type="button"
                                @click="cerrarBuscadorSecciones"
                                aria-label="Cerrar búsqueda de secciones"
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 6 12 12M18 6 6 18"></path>
                                </svg>
                            </button>
                        </div>

                        <div v-if="listaSeccionesAbierta" class="border-t border-gray-100">
                            <div class="px-3 py-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                                <span v-if="busquedaSeccion">{{ seccionesFiltradas.length }} coincidencias</span>
                                <span v-else>Secciones disponibles: {{ catalogoSecciones.length }}</span>
                            </div>
                            <div class="max-h-48 overflow-y-auto">
                                <button
                                    v-for="item in seccionesFiltradas"
                                    :key="item.seccion"
                                    type="button"
                                    @click="seleccionarSeccion(item)"
                                    class="flex w-full items-center justify-between gap-3 border-t border-gray-50 px-3 py-2.5 text-left transition hover:bg-blue-50 focus:bg-blue-50 focus:outline-none"
                                >
                                    <span class="text-sm font-semibold text-slate-700">Sección {{ item.seccion }}</span>
                                    <span class="text-right text-[11px] text-slate-500">{{ mostrarMetricaSeccion(item) }}</span>
                                </button>
                                <p v-if="seccionesFiltradas.length === 0" class="px-3 py-4 text-center text-sm text-slate-500">
                                    No hay secciones que coincidan.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- simpatizantes sin clasificación territorial -->
                <div
                    v-if="viendoSecciones && resumenSecciones?.simpatizantes"
                    :class="buscadorSeccionesAbierto && listaSeccionesAbierta ? 'top-[22rem]' : 'top-16'"
                    class="absolute right-3 z-[5] transition-all duration-200"
                >
                    <WidgetSinClasificacion :simpatizantes="resumenSecciones.simpatizantes" />
                </div>

                <!-- leyenda de la capa de secciones -->
                <div v-if="viendoSecciones && resumenSecciones" class="absolute bottom-6 left-3 z-[5]">
                    <LeyendaCobertura
                        :modo="modoSecciones"
                        :tope="topeCobertura"
                        :corte-activo="resumenSecciones.corte_activo || null"
                    />
                </div>

                <div v-if="cargando" class="absolute inset-0 bg-white bg-opacity-75 backdrop-blur-sm flex flex-col items-center justify-center z-10">
                    <svg class="animate-spin h-10 w-10 text-indigo-600 mb-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span class="text-indigo-900 font-semibold">Cargando motor geográfico...</span>
                </div>
            </div>

        </div>

        <Modal :show="mostrarModalApoyo" @close="cerrarModalApoyo">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 mb-4">
                    Registrar Nuevo Apoyo
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <InputLabel for="nombre" value="Nombre del Solicitante" />
                        <TextInput id="nombre" ref="nombreInput" v-model="formApoyo.nombre" type="text" class="mt-1 block w-full" />
                        <InputError :message="formApoyo.errors.nombre ? formApoyo.errors.nombre[0] : ''" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="telefono" value="Teléfono" />
                        <TextInput id="telefono" v-model="formApoyo.telefono" type="text" class="mt-1 block w-full" />
                        <InputError :message="formApoyo.errors.telefono ? formApoyo.errors.telefono[0] : ''" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="colonia" value="Colonia" />
                        <TextInput id="colonia" v-model="formApoyo.colonia" type="text" class="mt-1 block w-full" />
                        <InputError :message="formApoyo.errors.colonia ? formApoyo.errors.colonia[0] : ''" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="calle" value="Calle y Número" />
                        <TextInput id="calle" v-model="formApoyo.calle_y_numero" type="text" class="mt-1 block w-full" />
                        <InputError :message="formApoyo.errors.calle_y_numero ? formApoyo.errors.calle_y_numero[0] : ''" class="mt-2" />
                    </div>

                    <div class="md:col-span-2">
                        <InputLabel for="apoyo" value="Apoyo Solicitado" />
                        <TextInput id="apoyo" v-model="formApoyo.apoyo" type="text" class="mt-1 block w-full" />
                        <InputError :message="formApoyo.errors.apoyo ? formApoyo.errors.apoyo[0] : ''" class="mt-2" />
                    </div>
                    
                    <div>
                        <InputLabel for="estatus" value="Estatus" />
                        <select id="estatus" v-model="formApoyo.estatus_de_apoyo" class="mt-1 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full">
                            <option value="Pendiente">Pendiente</option>
                            <option value="Atendido">Atendido</option>
                        </select>
                        <InputError :message="formApoyo.errors.estatus_de_apoyo ? formApoyo.errors.estatus_de_apoyo[0] : ''" class="mt-2" />
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <SecondaryButton @click="cerrarModalApoyo">
                        Cancelar
                    </SecondaryButton>

                    <PrimaryButton class="ml-3" :class="{ 'opacity-25': formApoyo.processing }" :disabled="formApoyo.processing" @click="guardarApoyo">
                        Guardar Apoyo
                    </PrimaryButton>
                </div>
            </div>
        </Modal>

        <Modal :show="mostrarModalCasa" @close="cerrarModalCasa">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 mb-4">
                    Registrar Nueva Casa Mesil
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <InputLabel for="nombre_casa" value="Nombre" />
                        <TextInput id="nombre_casa" v-model="formCasa.nombre" type="text" class="mt-1 block w-full" />
                        <InputError :message="formCasa.errors.nombre ? formCasa.errors.nombre[0] : ''" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="telefono_casa" value="Teléfono" />
                        <TextInput id="telefono_casa" v-model="formCasa.telefono" type="text" class="mt-1 block w-full" />
                        <InputError :message="formCasa.errors.telefono ? formCasa.errors.telefono[0] : ''" class="mt-2" />
                    </div>

                    <div>
                        <InputLabel for="direccion_casa" value="Dirección" />
                        <TextInput id="direccion_casa" v-model="formCasa.direccion" type="text" class="mt-1 block w-full" />
                        <InputError :message="formCasa.errors.direccion ? formCasa.errors.direccion[0] : ''" class="mt-2" />
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <SecondaryButton @click="cerrarModalCasa">
                        Cancelar
                    </SecondaryButton>

                    <PrimaryButton class="ml-3" :class="{ 'opacity-25': formCasa.processing }" :disabled="formCasa.processing" @click="guardarCasa">
                        Guardar Casa Mesil
                    </PrimaryButton>
                </div>
            </div>
        </Modal>


    </AdminLayout>
</template>

<script setup>
import { computed, ref, reactive, watch, onMounted, onUnmounted, nextTick } from 'vue'
import { Head } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import Modal from '@/Components/Modal.vue'
import TextInput from '@/Components/TextInput.vue'
import InputLabel from '@/Components/InputLabel.vue'
import InputError from '@/Components/InputError.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'
import axios from 'axios'
import LeyendaCobertura from '@/Components/Mapa/LeyendaCobertura.vue'
import WidgetSinClasificacion from '@/Components/Mapa/WidgetSinClasificacion.vue'
import { COLOR_LN_CERO, COLOR_SIN_DATO, calcularTopeEscala, colorPorCobertura, estadoListaNominal, obtenerCobertura } from '@/Utils/coberturaEscala.js'
import { construirInfoWindowSeccion } from '@/Utils/infoWindowSeccion.js'
import { enriquecerGeoJsonConMock, mockActivo } from '@/Utils/listaNominalMock.js'

const props = defineProps({
    coordenadas: Array,
    apoyos: Array,
    casas: Array,
    googleApiKey: String
})

const mapContainer = ref(null)
const searchMapControl = ref(null)
const cargando = ref(true)

// Variables reactivas
const puntosVisibles = ref(props.coordenadas.length)
const apoyosVisibles = ref(props.apoyos ? props.apoyos.length : 0)
const casasVisibles = ref(props.casas ? props.casas.length : 0)
const viendoSimpatizantes = ref(true)
const viendoBrigadistas = ref(false)
const viendoApoyos = ref(false)
const viendoCasas = ref(false)

let map = null
let heatmap = null
let heatMapData = []

// Variables para brigadistas y apoyos
let marcadoresBrigadistas = {}
let marcadoresApoyos = []
let marcadoresCasas = []
let intervaloRastreo = null
let infoWindow = null
let contextMenu = null
let geocoder = null

const mostrarModalApoyo = ref(false)
const nombreInput = ref(null)
const formApoyo = reactive({
    nombre: '',
    telefono: '',
    colonia: '',
    calle_y_numero: '',
    latitud: '',
    longitud: '',
    apoyo: '',
    estatus_de_apoyo: 'Pendiente',
    processing: false,
    errors: {}
})

const mostrarModalCasa = ref(false)
const formCasa = reactive({
    nombre: '',
    telefono: '',
    direccion: '',
    latitud: '',
    longitud: '',
    processing: false,
    errors: {}
})

const cerrarModalCasa = () => {
    mostrarModalCasa.value = false;
    formCasa.errors = {};
}

const guardarCasa = async () => {
    formCasa.processing = true;
    try {
        const res = await axios.post('/casas-mesil', formCasa, {
            headers: { 'Accept': 'application/json' }
        });
        if (res.data.success) {
            cerrarModalCasa();
            const nuevaCasa = res.data.casa;
            if (props.casas) {
                props.casas.push(nuevaCasa);
            }
            if (viendoCasas.value) {
                agregarUnMarcadorCasa(nuevaCasa);
                if (map) window.google.maps.event.trigger(map, 'idle');
            }
        }
    } catch (error) {
        if (error.response && error.response.status === 422) {
            formCasa.errors = error.response.data.errors;
        } else {
            console.error(error);
        }
    } finally {
        formCasa.processing = false;
    }
}


const cerrarModalApoyo = () => {
    mostrarModalApoyo.value = false;
    formApoyo.errors = {};
}

const guardarApoyo = async () => {
    formApoyo.processing = true;
    formApoyo.errors = {};
    
    try {
        const res = await axios.post('/apoyos', formApoyo, {
            headers: { 'Accept': 'application/json' }
        });
        
        if (res.data.success) {
            const nuevoApoyo = res.data.apoyo;
            props.apoyos.push(nuevoApoyo);
            
            if (viendoApoyos.value) {
                agregarUnMarcador(nuevoApoyo);
                if (map) window.google.maps.event.trigger(map, 'idle');
            }
            cerrarModalApoyo();
        }
    } catch (error) {
        if (error.response && error.response.status === 422) {
            formApoyo.errors = error.response.data.errors;
        }
        console.error(error);
    } finally {
        formApoyo.processing = false;
    }
}

const initMap = () => {
    let centerLat = 23.7369
    let centerLng = -99.1411
    
    geocoder = new window.google.maps.Geocoder();

    if (props.coordenadas && props.coordenadas.length > 0) {
        centerLat = parseFloat(props.coordenadas[0].latitud)
        centerLng = parseFloat(props.coordenadas[0].longitud)
    }

    map = new window.google.maps.Map(mapContainer.value, {
        zoom: 13,
        center: { lat: centerLat, lng: centerLng },
        mapTypeId: 'roadmap',
        mapId: 'DEMO_MAP_ID' // Requerido para Advanced Markers
    })

    if (searchMapControl.value) {
        map.controls[window.google.maps.ControlPosition.TOP_RIGHT].push(searchMapControl.value)
    }

    heatMapData = props.coordenadas.map(coord => {
        return new window.google.maps.LatLng(
            parseFloat(coord.latitud),
            parseFloat(coord.longitud)
        )
    })

    try {
        if (window.google.maps.visualization && window.google.maps.visualization.HeatmapLayer) {
            heatmap = new window.google.maps.visualization.HeatmapLayer({
                data: heatMapData,
                map: map,
                radius: 25,
                opacity: 0.8
            })
        }
    } catch (err) {
        console.warn("HeatmapLayer no está disponible en esta versión de Google Maps (v3.65+):", err)
        heatmap = null
        viendoSimpatizantes.value = false
    }

    if (props.coordenadas.length > 1) {
        const bounds = new window.google.maps.LatLngBounds()
        heatMapData.forEach(point => bounds.extend(point))
        map.fitBounds(bounds)
    }

    map.addListener('idle', () => {
        const bounds = map.getBounds()
        if (!bounds) return
        
        // Conteo de Simpatizantes
        let countSimpatizantes = 0
        if (viendoSimpatizantes.value) {
            heatMapData.forEach(point => {
                if (bounds.contains(point)) countSimpatizantes++
            })
        }
        puntosVisibles.value = countSimpatizantes

        // Conteo de Apoyos
        let countApoyos = 0
        if (viendoApoyos.value) {
            marcadoresApoyos.forEach(marker => {
                if (bounds.contains(marker.position)) countApoyos++
            })
        }
        apoyosVisibles.value = countApoyos

        let countCasas = 0
        if (viendoCasas.value) {
            marcadoresCasas.forEach(marker => {
                if (bounds.contains(marker.position)) countCasas++
            })
        }
        casasVisibles.value = countCasas

    })

    contextMenu = new window.google.maps.InfoWindow();

    map.addListener('contextmenu', (e) => {
        if (!viendoApoyos.value && !viendoCasas.value) return;

        const lat = e.latLng.lat();
        const lng = e.latLng.lng();

        const contentString = `
            <div class="p-1 space-y-2">
                <button id="btn-add-context" class="w-full text-white text-xs px-4 py-2 rounded font-semibold shadow-sm transition-colors bg-indigo-600 hover:bg-indigo-700 flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Registrar Apoyo Aquí
                </button>
                <button id="btn-add-context-casa" class="w-full text-white text-xs px-4 py-2 rounded font-semibold shadow-sm transition-colors bg-blue-600 hover:bg-blue-700 flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    Registrar Casa Mesil Aquí
                </button>
            </div>
        `;

        contextMenu.setContent(contentString);
        contextMenu.setPosition(e.latLng);
        contextMenu.open(map);

        setTimeout(() => {
            const btn = document.getElementById('btn-add-context');
            if (btn) {
                btn.addEventListener('click', async () => {
                    contextMenu.close();
                    
                    formApoyo.nombre = '';
                    formApoyo.telefono = '';
                    formApoyo.colonia = 'Buscando...';
                    formApoyo.calle_y_numero = 'Buscando...';
                    formApoyo.apoyo = '';
                    formApoyo.latitud = lat;
                    formApoyo.longitud = lng;
                    formApoyo.estatus_de_apoyo = 'Pendiente';
                    
                    mostrarModalApoyo.value = true;
                    
                    // Geocoding reverso
                    try {
                        const response = await geocoder.geocode({ location: { lat, lng } });
                        if (response.results && response.results.length > 0) {
                            const result = response.results[0];
                            let route = '';
                            let streetNumber = '';
                            let neighborhood = '';

                            result.address_components.forEach(component => {
                                if (component.types.includes('route')) {
                                    route = component.long_name;
                                }
                                if (component.types.includes('street_number')) {
                                    streetNumber = component.long_name;
                                }
                                if (component.types.includes('sublocality') || component.types.includes('sublocality_level_1') || component.types.includes('neighborhood')) {
                                    neighborhood = component.long_name;
                                }
                            });

                            if (route || streetNumber) {
                                formApoyo.calle_y_numero = route + (streetNumber ? ' ' + streetNumber : '');
                            } else {
                                formApoyo.calle_y_numero = '';
                            }
                            
                            if (neighborhood) {
                                formApoyo.colonia = neighborhood;
                            } else {
                                formApoyo.colonia = '';
                            }
                        } else {
                            formApoyo.calle_y_numero = '';
                            formApoyo.colonia = '';
                        }
                    } catch (error) {
                        console.warn("Error en geocodificación inversa", error);
                        formApoyo.calle_y_numero = '';
                        formApoyo.colonia = '';
                    }
                    
                    nextTick(() => {
                        if (nombreInput.value) {
                            nombreInput.value.focus();
                        }
                    });
                });
            }
        }, 100);
    });

    cargando.value = false
}

const obtenerBrigadistas = async () => {
    if (!viendoBrigadistas.value) return;

    try {
        const response = await axios.get(route('rastreo-brigadistas'));
        const activosEnCalle = response.data;

        activosEnCalle.forEach(brigadista => {
            const posicion = new window.google.maps.LatLng(brigadista.lat, brigadista.lng);

            if (marcadoresBrigadistas[brigadista.id]) {
                // Actualizamos posición usando la nueva API
                marcadoresBrigadistas[brigadista.id].position = posicion;
            } else {
                // Creamos el marcador avanzado con HTML y Tailwind
                const pinElement = document.createElement('div');
                pinElement.className = 'relative flex flex-col items-center justify-center cursor-pointer';
                pinElement.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#10B981" stroke="#064E3B" stroke-width="1" class="w-10 h-10 drop-shadow-lg">
                        <path d="M12 2.016q2.906 0 4.945 2.039t2.039 4.945q0 1.453-0.727 3.328t-1.758 3.516-2.039 3.070-1.711 2.273l-0.75 0.797q-0.281-0.328-0.75-0.867t-1.688-2.156-2.133-3.141-1.664-3.445-0.75-3.375q0-2.906 2.039-4.945t4.945-2.039zM10.453 14.016l6.563-6.609-1.406-1.406-5.156 5.203-2.063-2.109-1.406 1.406z"/>
                    </svg>
                    <div class="absolute top-10 bg-white px-2 py-1 rounded shadow-md border border-gray-200 text-sm font-bold text-emerald-900 whitespace-nowrap z-10">
                        ${brigadista.name}
                    </div>
                `;

                const marker = new window.google.maps.marker.AdvancedMarkerElement({
                    position: posicion,
                    map: map,
                    content: pinElement,
                    title: `Última conexión: ${brigadista.ultima_conexion}`
                });

                marcadoresBrigadistas[brigadista.id] = marker;
            }
        });

        // Limpiar desconectados
        const idsActivos = activosEnCalle.map(b => b.id);
        Object.keys(marcadoresBrigadistas).forEach(id => {
            if (!idsActivos.includes(parseInt(id))) {
                marcadoresBrigadistas[id].map = null; // En AdvancedMarkers se ocultan así
                delete marcadoresBrigadistas[id];
            }
        });

    } catch (error) {
        console.error("Error al obtener la ubicación de brigadistas:", error);
    }
}

const toggleBrigadistas = () => {
    viendoBrigadistas.value = !viendoBrigadistas.value;

    if (viendoBrigadistas.value) {
        obtenerBrigadistas();
        intervaloRastreo = setInterval(obtenerBrigadistas, 10000);
    } else {
        clearInterval(intervaloRastreo);
        Object.values(marcadoresBrigadistas).forEach(marker => marker.map = null);
        marcadoresBrigadistas = {};
    }
}


const toggleCasas = () => {
    viendoCasas.value = !viendoCasas.value;
    
    if (viendoCasas.value) {
        renderizarCasas();
    } else {
        marcadoresCasas.forEach(marker => marker.map = null);
        marcadoresCasas = [];
    }
    if (map) window.google.maps.event.trigger(map, 'idle');
}

const toggleApoyos = () => {
    viendoApoyos.value = !viendoApoyos.value;
    
    if (viendoApoyos.value) {
        renderizarApoyos();
    } else {
        marcadoresApoyos.forEach(marker => marker.map = null);
        marcadoresApoyos = [];
    }
    // Forzar actualización de conteo
    if (map) window.google.maps.event.trigger(map, 'idle')
}

const buildPinHtml = (apoyo) => {
    const isAtendido = apoyo.estatus_de_apoyo === 'Atendido';
    let checkmarkSvg = '';
    if (isAtendido) {
        checkmarkSvg = `
            <div class="absolute -top-2 -right-2 bg-emerald-500 text-white rounded-full p-0.5 border-2 border-white shadow-md z-20">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                </svg>
            </div>
        `;
    }

    return `
        ${checkmarkSvg}
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#F59E0B" stroke="#78350F" stroke-width="1.5" class="w-10 h-10 drop-shadow-lg relative z-10 transition-transform duration-200 hover:scale-110">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
        </svg>
        <div class="absolute top-11 bg-slate-900 text-white px-3 py-1.5 rounded-lg shadow-xl border border-slate-700 text-xs font-bold whitespace-nowrap z-30 opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none mt-1">
            ${apoyo.nombre} <br/> <span class="text-amber-400 font-medium">${apoyo.apoyo}</span>
        </div>
    `;
};

const agregarUnMarcador = (apoyo) => {
    if (!infoWindow) {
        infoWindow = new window.google.maps.InfoWindow();
    }
    
    const posicion = new window.google.maps.LatLng(parseFloat(apoyo.latitud), parseFloat(apoyo.longitud));
    
    const pinElement = document.createElement('div');
    pinElement.className = 'relative flex flex-col items-center justify-center cursor-pointer group';
    pinElement.innerHTML = buildPinHtml(apoyo);

    const marker = new window.google.maps.marker.AdvancedMarkerElement({
        position: posicion,
        map: map,
        content: pinElement,
        title: ''
    });

    marker.addListener('click', () => {
        const isAtendido = apoyo.estatus_de_apoyo === 'Atendido';
        const nextStatus = isAtendido ? 'Pendiente' : 'Atendido';
        const btnColor = isAtendido ? 'bg-red-500 hover:bg-red-600' : 'bg-emerald-500 hover:bg-emerald-600';
        const btnText = isAtendido ? 'Marcar como Pendiente' : 'Marcar como Atendido';
        
        const contentString = `
            <div class="p-2 text-slate-800" style="min-width: 150px;">
                <h3 class="font-bold text-sm mb-1 text-indigo-900">${apoyo.nombre}</h3>
                <p class="text-xs mb-3 text-slate-600">Estatus: <span class="font-bold ${isAtendido ? 'text-emerald-600' : 'text-amber-600'}">${apoyo.estatus_de_apoyo}</span></p>
                <button id="btn-toggle-${apoyo.id}" class="w-full text-white text-xs px-3 py-2 rounded font-semibold shadow-sm transition-colors cursor-pointer ${btnColor}">
                    ${btnText}
                </button>
            </div>
        `;
        
        infoWindow.setContent(contentString);
        infoWindow.open({
            anchor: marker,
            map,
        });

        setTimeout(() => {
            const btn = document.getElementById(`btn-toggle-${apoyo.id}`);
            if (btn) {
                btn.addEventListener('click', async () => {
                    btn.disabled = true;
                    btn.innerText = 'Actualizando...';
                    try {
                        const res = await axios.post(`/apoyos/${apoyo.id}/toggle-status`, {
                            estatus_de_apoyo: nextStatus
                        }, {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (res.data.success) {
                            apoyo.estatus_de_apoyo = nextStatus;
                            pinElement.innerHTML = buildPinHtml(apoyo);
                            infoWindow.close();
                        }
                    } catch (err) {
                        console.error(err);
                        btn.disabled = false;
                        btn.innerText = 'Error';
                    }
                });
            }
        }, 100);
    });

    pinElement.addEventListener('contextmenu', (e) => {
        e.preventDefault();
        e.stopPropagation();

        const contentString = `
            <div class="p-1">
                <button id="btn-delete-${apoyo.id}" class="w-full text-white text-xs px-4 py-2 rounded font-semibold shadow-sm transition-colors bg-red-600 hover:bg-red-700 flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    Eliminar Apoyo
                </button>
            </div>
        `;
        
        contextMenu.setContent(contentString);
        contextMenu.open({
            anchor: marker,
            map: map
        });

        setTimeout(() => {
            const btn = document.getElementById(`btn-delete-${apoyo.id}`);
            if (btn) {
                btn.addEventListener('click', async () => {
                    if (!confirm('¿Estás seguro de eliminar este apoyo?')) {
                        contextMenu.close();
                        return;
                    }
                    
                    btn.disabled = true;
                    btn.innerText = 'Eliminando...';
                    try {
                        const res = await axios.delete(`/apoyos/${apoyo.id}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (res.data.success) {
                            marker.map = null;
                            marcadoresApoyos = marcadoresApoyos.filter(m => m !== marker);
                            const index = props.apoyos.findIndex(a => a.id === apoyo.id);
                            if (index !== -1) {
                                props.apoyos.splice(index, 1);
                            }
                            contextMenu.close();
                            if (map) window.google.maps.event.trigger(map, 'idle');
                        }
                    } catch (err) {
                        console.error(err);
                        btn.disabled = false;
                        btn.innerText = 'Error';
                    }
                });
            }
        }, 100);
    });

    marcadoresApoyos.push(marker);
};


const buildCasaHtml = (casa) => {
    return `
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#3B82F6" stroke="#1E3A8A" stroke-width="1.5" class="w-10 h-10 drop-shadow-lg relative z-10 transition-transform duration-200 hover:scale-110">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
        </svg>
        <div class="absolute top-11 bg-slate-900 text-white px-3 py-1.5 rounded-lg shadow-xl border border-slate-700 text-xs font-bold whitespace-nowrap z-30 opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none mt-1">
            ${casa.nombre || 'Casa Mesil'}
        </div>
    `;
};

const agregarUnMarcadorCasa = (casa) => {
    if (!infoWindow) {
        infoWindow = new window.google.maps.InfoWindow();
    }
    
    const posicion = new window.google.maps.LatLng(parseFloat(casa.latitud), parseFloat(casa.longitud));
    
    const pinElement = document.createElement('div');
    pinElement.className = 'relative flex flex-col items-center justify-center cursor-pointer group';
    pinElement.innerHTML = buildCasaHtml(casa);

    const marker = new window.google.maps.marker.AdvancedMarkerElement({
        position: posicion,
        map: map,
        content: pinElement,
        title: ''
    });

    pinElement.addEventListener('contextmenu', (e) => {
        e.preventDefault();
        e.stopPropagation();

        const contentString = `
            <div class="p-1">
                <button id="btn-delete-casa-${casa.id}" class="w-full text-white text-xs px-4 py-2 rounded font-semibold shadow-sm transition-colors bg-red-600 hover:bg-red-700 flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    Eliminar Casa Mesil
                </button>
            </div>
        `;
        
        contextMenu.setContent(contentString);
        contextMenu.open({
            anchor: marker,
            map: map
        });

        setTimeout(() => {
            const btn = document.getElementById(`btn-delete-casa-${casa.id}`);
            if (btn) {
                btn.addEventListener('click', async () => {
                    if (!confirm('¿Estás seguro de eliminar esta casa mesil?')) {
                        contextMenu.close();
                        return;
                    }
                    
                    btn.disabled = true;
                    btn.innerText = 'Eliminando...';
                    try {
                        const res = await axios.delete(`/casas-mesil/${casa.id}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (res.data.success) {
                            marker.map = null;
                            marcadoresCasas = marcadoresCasas.filter(m => m !== marker);
                            const index = props.casas.findIndex(a => a.id === casa.id);
                            if (index !== -1) {
                                props.casas.splice(index, 1);
                            }
                            contextMenu.close();
                            if (map) window.google.maps.event.trigger(map, 'idle');
                        }
                    } catch (err) {
                        console.error(err);
                        btn.disabled = false;
                        btn.innerText = 'Error';
                    }
                });
            }
        }, 100);
    });

    marcadoresCasas.push(marker);
};

const renderizarCasas = () => {
    if (!props.casas) return;
    props.casas.forEach(casa => {
        agregarUnMarcadorCasa(casa);
    });
}

const renderizarApoyos = () => {
    if (!props.apoyos) {
        console.warn("No hay apoyos en props");
        return;
    }
    
    console.log("Renderizando " + props.apoyos.length + " apoyos");

    props.apoyos.forEach(apoyo => {
        agregarUnMarcador(apoyo);
    });
}

const toggleHeatmap = () => {
    if (heatmap) {
        heatmap.setMap(heatmap.getMap() ? null : map)
        viendoSimpatizantes.value = heatmap.getMap() !== null
        // Forzar actualización de conteo
        if (map) window.google.maps.event.trigger(map, 'idle')
    }
}

const changeRadius = () => {
    if (heatmap) {
        const currentRadius = heatmap.get('radius') || 25
        heatmap.set('radius', currentRadius === 25 ? 50 : 25)
    }
}

/** 
 * Data Layer
 * 
 * Aqui van todos los Layers del mapa
 */

// Estados reactivos y referencias para la capa de secciones
const viendoSecciones = ref(false)
const cargandoSecciones = ref(false)
let seccionesLayer = null
let geoJsonSeccionesCache = null
let seccionInfoWindow = null

// Lista Nominal (FE-2, FE-3, FE-4)
const modoSecciones = ref('cobertura')   // 'cobertura' | 'simpatizantes'
const resumenSecciones = ref(null)       // summary del endpoint secciones-geojson
const topeCobertura = ref(10)            // tope de la escala continua (%)
const mapHoverActivo = ref(false)
const buscadorSeccionesAbierto = ref(false)
const listaSeccionesAbierta = ref(false)
const busquedaSeccion = ref('')
const inputBusquedaSeccion = ref(null)
const seccionSeleccionada = ref(null)
const catalogoSecciones = ref([])
const seccionesFiltradas = computed(() => {
    const consulta = busquedaSeccion.value.trim().toLocaleLowerCase('es-MX')
    return catalogoSecciones.value.filter(item => item.seccion.toLocaleLowerCase('es-MX').includes(consulta))
})

// Función de color temático (Coropletas)
const obtenerColorPorMetrica = (simpatizantes) => {
    if (simpatizantes >= 100) return "#1e3a8a"; // Azul marino 
    if (simpatizantes >= 50)  return '#2563eb'; // Azul intenso
    if (simpatizantes >= 20)  return '#60a5fa'; // Azul medio
    if (simpatizantes > 0)   return '#93c5fd'; // Azul claro
    return '#e2e8f0';                          // Gris claro neutro
}

// estilo de cada sección. En vista "cobertura" usa la escala continua;
// las secciones sin Lista Nominal quedan sin relleno y con borde gris.
const estiloSeccion = (feature) => {
    const base = { strokeWeight: 1.2, strokeOpacity: 0.8, cursor: 'pointer' }
    if (String(feature.getProperty('seccion')) === String(seccionSeleccionada.value)) {
        return {
            ...base,
            fillColor: '#f59e0b',
            fillOpacity: 0.35,
            strokeColor: '#b45309',
            strokeOpacity: 1,
            strokeWeight: 3,
            zIndex: 3,
        }
    }

    if (modoSecciones.value === 'cobertura') {
        const propiedades = {
            total_lista_nominal: feature.getProperty('total_lista_nominal'),
            porcentaje_cobertura: feature.getProperty('porcentaje_cobertura'),
            total_simpatizantes: feature.getProperty('total_simpatizantes'),
        }
        const estadoLN = estadoListaNominal(propiedades)

        // null/undefined: sin dato en el corte activo -> solo borde gris
        if (estadoLN === 'sin_dato') {
            return { ...base, fillColor: '#ffffff', fillOpacity: 0, strokeColor: COLOR_SIN_DATO, strokeWeight: 1.5 }
        }
        // 0 electores: hay dato, pero la cobertura no aplica -> relleno gris
        if (estadoLN === 'cero') {
            return { ...base, fillColor: COLOR_LN_CERO, fillOpacity: 0.45, strokeColor: COLOR_SIN_DATO }
        }

        const cobertura = obtenerCobertura(propiedades) ?? 0
        return {
            ...base,
            fillColor: colorPorCobertura(cobertura, topeCobertura.value),
            fillOpacity: 0.6,
            strokeColor: '#0d366b',
            strokeOpacity: 0.55,
        }
    }

    const simpatizantes = feature.getProperty('total_simpatizantes') || 0
    return { ...base, fillColor: obtenerColorPorMetrica(simpatizantes), fillOpacity: 0.35, strokeColor: '#1e40af' }
}

// Al cambiar de vista se vuelve a pintar la capa
watch([modoSecciones, seccionSeleccionada], () => {
    if (seccionesLayer) seccionesLayer.setStyle(estiloSeccion)
})

const initSeccionesLayer = () => {
    // Instanciar capa independiente y ventana de información
    seccionesLayer = new window.google.maps.Data({ map: null })
    seccionInfoWindow = new window.google.maps.InfoWindow()

    // Estilo de polígono según la vista elegida (cobertura % o conteo absoluto)
    seccionesLayer.setStyle(estiloSeccion)

    // Hover: Resalta los polígonos al pasar el cursor y restaura al salir
    seccionesLayer.addListener('mouseover', (event) => {
        seccionesLayer.overrideStyle(event.feature, {
            fillOpacity: 0.65,
            strokeWeight: 2.5,
            strokeColor: '#0f172a'
        })
    })

    seccionesLayer.addListener('mouseout', () => {
        seccionesLayer.revertStyle()
    })

    // Mostrar popup InfoWindow con cobertura electoral 
    seccionesLayer.addListener('click', (event) => {
        const propiedades = {}
        event.feature.forEachProperty((valor, clave) => { propiedades[clave] = valor })

        const contenido = construirInfoWindowSeccion(propiedades, resumenSecciones.value?.corte_activo || null)

        seccionInfoWindow.setContent(contenido)
        seccionInfoWindow.setPosition(event.latLng)
        seccionInfoWindow.open(map)
    })
}

const mostrarMetricaSeccion = (item) => {
    if (modoSecciones.value === 'cobertura' && item.cobertura !== null && item.cobertura !== undefined) {
        return Number(item.cobertura).toLocaleString('es-MX', { maximumFractionDigits: 2 }) + '% LN'
    }
    return Number(item.simpatizantes || 0).toLocaleString('es-MX') + ' simpatizantes'
}

const abrirBuscadorSecciones = async () => {
    if (cargandoSecciones.value) return
    if (!viendoSecciones.value) {
        await toggleSecciones()
        if (!viendoSecciones.value) return
    }

    buscadorSeccionesAbierto.value = true
    listaSeccionesAbierta.value = false
    await nextTick()
    inputBusquedaSeccion.value?.focus()
}

const cerrarBuscadorSecciones = () => {
    buscadorSeccionesAbierto.value = false
    listaSeccionesAbierta.value = false
    busquedaSeccion.value = ''
}

const seleccionarPrimeraSeccion = () => {
    if (seccionesFiltradas.value.length > 0) {
        seleccionarSeccion(seccionesFiltradas.value[0])
    }
}

const seleccionarSeccion = (item) => {
    if (!map || !seccionesLayer) return

    let featureSeleccionada = null
    seccionesLayer.forEach((feature) => {
        if (String(feature.getProperty('seccion')) === String(item.seccion)) {
            featureSeleccionada = feature
        }
    })

    const geometria = featureSeleccionada?.getGeometry()
    if (!geometria) return

    const bounds = new window.google.maps.LatLngBounds()
    geometria.forEachLatLng((latLng) => bounds.extend(latLng))
    if (bounds.isEmpty()) return

    seccionSeleccionada.value = String(item.seccion)
    seccionesLayer.setStyle(estiloSeccion)
    map.fitBounds(bounds, 56)
    window.google.maps.event.addListenerOnce(map, 'idle', () => {
        if ((map.getZoom() || 0) > 17) map.setZoom(17)
    })

    const propiedades = {}
    featureSeleccionada.forEachProperty((valor, clave) => { propiedades[clave] = valor })
    const contenido = construirInfoWindowSeccion(propiedades, resumenSecciones.value?.corte_activo || null)
    seccionInfoWindow.setContent(contenido)
    seccionInfoWindow.setPosition(bounds.getCenter())
    seccionInfoWindow.open(map)

    cerrarBuscadorSecciones()
}

const toggleSecciones = async () => {
    viendoSecciones.value = !viendoSecciones.value

    if (viendoSecciones.value) {
        if (!seccionesLayer) {
            initSeccionesLayer()
        }
        // Si ya está descargado, solo reactivamos la capa en el mapa
        if (geoJsonSeccionesCache) {
            seccionesLayer.setMap(map)
            return
        }
        // Primera descarga desde el endpoint
        try {
            cargandoSecciones.value = true
            let response
            try {
                response = await axios.get('/spatial/secciones-geojson')
            } catch (errWeb) {
                response = await axios.get('/api/spatial/secciones-geojson')
            }
            // Mientras BE-3 no esté listo, VITE_LISTA_NOMINAL_MOCK=true agrega datos de ejemplo
            geoJsonSeccionesCache = mockActivo() ? enriquecerGeoJsonConMock(response.data) : response.data

            const features = geoJsonSeccionesCache.features || []
            catalogoSecciones.value = [...new Map(
                features
                    .filter(feature => feature?.properties?.seccion !== null && feature?.properties?.seccion !== undefined)
                    .map(feature => {
                        const propiedades = feature.properties
                        const seccion = String(propiedades.seccion)
                        return [seccion, {
                            seccion,
                            simpatizantes: Number(propiedades.total_simpatizantes || 0),
                            cobertura: propiedades.porcentaje_cobertura,
                        }]
                    })
            ).values()].sort((a, b) => Number(a.seccion) - Number(b.seccion))
            topeCobertura.value = calcularTopeEscala(features.map((f) => obtenerCobertura(f.properties)))
            resumenSecciones.value = geoJsonSeccionesCache.summary || {}

            // Si el backend aún no manda Lista Nominal, se abre en la vista de conteo
            const hayListaNominal = features.some((f) => estadoListaNominal(f.properties) !== 'sin_dato')
            modoSecciones.value = hayListaNominal ? 'cobertura' : 'simpatizantes'
            seccionesLayer.setStyle(estiloSeccion)

            const geoData = {
                type: 'FeatureCollection',
                features: geoJsonSeccionesCache.features || []
            }
            seccionesLayer.addGeoJson(geoData)
            seccionesLayer.setMap(map)
        } catch (error) {
            console.error('Error al cargar polígonos de secciones: ', error)
            viendoSecciones.value = false
        } finally {
            cargandoSecciones.value = false
        }

    } else {
        cerrarBuscadorSecciones()
        seccionSeleccionada.value = null
        if (seccionesLayer) {
            seccionesLayer.setMap(null)
        }
        if (seccionInfoWindow) {
            seccionInfoWindow.close()
        }
    }
}

onMounted(() => {
    if (window.google && window.google.maps) {
        initMap()
        return
    }

    // Carga de Google Maps forzando v=3.64 (última versión con soporte HeatmapLayer) y loading=async
    window.initGoogleMap = initMap
    const script = document.createElement('script')
    script.src = `https://maps.googleapis.com/maps/api/js?v=3.64&key=${props.googleApiKey}&loading=async&libraries=visualization,marker&callback=initGoogleMap`
    script.async = true
    script.defer = true
    document.head.appendChild(script)
})

onUnmounted(() => {
    delete window.initGoogleMap
    if (intervaloRastreo) clearInterval(intervaloRastreo)
    
    // Limpiar marcadores de apoyos si quedaron activos
    if (marcadoresApoyos.length > 0) {
        marcadoresApoyos.forEach(marker => marker.map = null);
        marcadoresApoyos = [];
    }

    if (seccionesLayer) {
        seccionesLayer.setMap(null)
        seccionesLayer = null
    }
    
    if (seccionInfoWindow) {
        seccionInfoWindow.close()
        seccionInfoWindow = null
    }
})
</script>

<style scoped>
@media (hover: none) {
    .section-search-control {
        opacity: 1 !important;
        pointer-events: auto !important;
    }
}
</style>

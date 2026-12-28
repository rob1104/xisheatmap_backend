<template>
  <Head title="Participación ciudadana" />

  <AdminLayout>
    <template #header>Participación ciudadana</template>

    <div class="mx-auto max-w-7xl space-y-6 text-slate-200">
      <section class="flex flex-col gap-3 rounded-2xl border border-slate-800 bg-slate-900 p-5 shadow-xl sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-lg font-bold text-white">Seguimiento de jornada</h1>
          <p class="mt-1 text-sm text-slate-400">Los reportes muestran conteos agregados y no incluyen datos de identidad ciudadana.</p>
        </div>
        <a
          v-if="puede_exportar"
          :href="route('participacion.export', exportFilters)"
          class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-indigo-500"
        >
          Exportar solicitudes CSV
        </a>
      </section>

      <form class="grid gap-3 rounded-2xl border border-slate-800 bg-slate-900 p-5 md:grid-cols-4" @submit.prevent="applyFilters">
        <label class="space-y-1 text-xs font-semibold uppercase tracking-wide text-slate-400">
          Folio
          <input v-model="form.buscar" type="search" maxlength="80" placeholder="Buscar folio" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm normal-case text-slate-100 placeholder:text-slate-600">
        </label>
        <label class="space-y-1 text-xs font-semibold uppercase tracking-wide text-slate-400">
          Estatus de solicitud
          <select v-model="form.estatus" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm normal-case text-slate-100">
            <option value="">Todos</option>
            <option v-for="status in opciones.estatus" :key="status" :value="status">{{ formatStatus(status) }}</option>
          </select>
        </label>
        <label class="space-y-1 text-xs font-semibold uppercase tracking-wide text-slate-400">
          Sección electoral
          <select v-model="form.seccion_electoral_id" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm normal-case text-slate-100">
            <option value="">Todas las disponibles</option>
            <option v-for="section in opciones.secciones" :key="section.id" :value="String(section.id)">Sección {{ section.seccion }} · Municipio {{ section.municipio }}</option>
          </select>
        </label>
        <label class="space-y-1 text-xs font-semibold uppercase tracking-wide text-slate-400">
          Tipo de apoyo
          <select v-model="form.tipo_apoyo_id" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm normal-case text-slate-100">
            <option value="">Todos</option>
            <option v-for="type in opciones.tipos_apoyo" :key="type.id" :value="String(type.id)">{{ type.nombre }}</option>
          </select>
        </label>
        <label class="space-y-1 text-xs font-semibold uppercase tracking-wide text-slate-400">
          Jornada
          <select v-model="form.jornada_id" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm normal-case text-slate-100">
            <option value="">Todas</option>
            <option v-for="journey in opciones.jornadas" :key="journey.id" :value="String(journey.id)">{{ journey.nombre }}</option>
          </select>
        </label>
        <label class="space-y-1 text-xs font-semibold uppercase tracking-wide text-slate-400">
          Desde
          <input v-model="form.fecha_desde" type="date" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm normal-case text-slate-100">
        </label>
        <label class="space-y-1 text-xs font-semibold uppercase tracking-wide text-slate-400">
          Hasta
          <input v-model="form.fecha_hasta" type="date" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm normal-case text-slate-100">
        </label>
        <div class="flex items-end gap-2">
          <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-indigo-500">Filtrar</button>
          <button type="button" class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-300 transition hover:bg-slate-800" @click="clearFilters">Limpiar</button>
        </div>
      </form>

      <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
        <article v-for="card in summaryCards" :key="card.label" class="rounded-2xl border border-slate-800 bg-slate-900 p-4 shadow-lg">
          <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ card.label }}</p>
          <p class="mt-2 text-2xl font-black text-white">{{ card.value }}</p>
        </article>
      </section>

      <section class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 shadow-xl">
        <div class="flex flex-col gap-2 border-b border-slate-800 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h2 class="font-bold text-white">Solicitudes logísticas</h2>
            <p class="text-xs text-slate-500">{{ solicitudes.meta?.total ?? 0 }} resultados con los filtros seleccionados</p>
          </div>
          <span class="text-xs text-slate-500">El cambio de estatus se registra en la bitácora.</span>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-800 text-sm">
            <thead class="bg-slate-950/60 text-left text-xs uppercase tracking-wide text-slate-500">
              <tr>
                <th class="px-4 py-3">Folio / fecha</th>
                <th class="px-4 py-3">Sección</th>
                <th class="px-4 py-3">Solicitud</th>
                <th class="px-4 py-3">Estatus</th>
                <th class="px-4 py-3">Atendida por</th>
                <th class="px-4 py-3">Acción</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
              <tr v-for="request in solicitudes.data" :key="request.id" class="align-top hover:bg-slate-800/30">
                <td class="whitespace-nowrap px-4 py-4">
                  <div class="font-mono font-bold text-indigo-300">{{ request.folio || 'Sin folio' }}</div>
                  <div class="mt-1 text-xs text-slate-500">{{ formatDate(request.fecha_servidor) }}</div>
                </td>
                <td class="whitespace-nowrap px-4 py-4 text-slate-300">
                  {{ request.seccion ? `Sección ${request.seccion}` : '—' }}
                  <div class="text-xs text-slate-500">Municipio {{ request.municipio ?? '—' }}</div>
                </td>
                <td class="max-w-sm px-4 py-4">
                  <div class="font-semibold text-slate-200">{{ request.tipo_apoyo || 'Apoyo' }}</div>
                  <div v-if="request.descripcion_operativa" class="mt-1 whitespace-pre-wrap text-xs text-slate-400">{{ request.descripcion_operativa }}</div>
                  <div v-if="request.jornada" class="mt-1 text-xs text-slate-500">{{ request.jornada }}</div>
                </td>
                <td class="whitespace-nowrap px-4 py-4">
                  <span class="rounded-full border px-2.5 py-1 text-xs font-bold" :class="statusClass(request.estatus)">{{ formatStatus(request.estatus) }}</span>
                </td>
                <td class="whitespace-nowrap px-4 py-4 text-slate-400">{{ request.atendido_por || 'Pendiente' }}</td>
                <td class="min-w-48 px-4 py-4">
                  <div v-if="request.transiciones.length" class="flex items-center gap-2">
                    <select v-model="statusDrafts[request.id]" class="min-w-32 rounded-lg border border-slate-700 bg-slate-950 px-2 py-2 text-xs text-slate-100">
                      <option value="">Cambiar a…</option>
                      <option v-for="status in request.transiciones" :key="status" :value="status">{{ formatStatus(status) }}</option>
                    </select>
                    <button type="button" :disabled="!statusDrafts[request.id] || updatingId === request.id" class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-bold text-white disabled:cursor-not-allowed disabled:opacity-40" @click="saveStatus(request)">
                      {{ updatingId === request.id ? 'Guardando' : 'Guardar' }}
                    </button>
                  </div>
                  <span v-else class="text-xs text-slate-600">Estado final</span>
                </td>
              </tr>
              <tr v-if="!solicitudes.data.length">
                <td colspan="6" class="px-4 py-10 text-center text-slate-500">No hay solicitudes para estos filtros.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <nav v-if="solicitudes.links.length > 3" class="flex flex-wrap justify-end gap-1 border-t border-slate-800 px-4 py-3">
          <Link v-for="(link, index) in solicitudes.links" :key="index" :href="link.url || '#'" class="rounded-md border px-3 py-1.5 text-xs" :class="link.active ? 'border-indigo-500 bg-indigo-600 text-white' : 'border-slate-700 text-slate-400 hover:bg-slate-800'" v-html="link.label" />
        </nav>
      </section>

      <section class="grid gap-6 xl:grid-cols-2">
        <div class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 shadow-xl">
          <div class="border-b border-slate-800 px-5 py-4">
            <h2 class="font-bold text-white">Resumen por sección electoral</h2>
            <p class="text-xs text-slate-500">Contactos y solicitudes agrupados, sin identidad ciudadana.</p>
          </div>
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-800 text-sm">
              <thead class="bg-slate-950/60 text-left text-xs uppercase text-slate-500">
                <tr><th class="px-4 py-3">Sección</th><th class="px-4 py-3">Contactos</th><th class="px-4 py-3">Solicitudes</th><th class="px-4 py-3">Pendientes</th><th class="px-4 py-3">En proceso</th><th class="px-4 py-3">Atendidas</th></tr>
              </thead>
              <tbody class="divide-y divide-slate-800">
                <tr v-for="row in estadisticas.por_seccion" :key="row.seccion_id">
                  <td class="px-4 py-3 text-slate-300">{{ row.seccion ?? '—' }} <span class="text-xs text-slate-600">· {{ row.municipio }}</span></td>
                  <td class="px-4 py-3">{{ row.contactos }}</td><td class="px-4 py-3">{{ row.solicitudes }}</td><td class="px-4 py-3">{{ row.pendientes }}</td><td class="px-4 py-3">{{ row.en_proceso }}</td><td class="px-4 py-3">{{ row.atendidas }}</td>
                </tr>
                <tr v-if="!estadisticas.por_seccion.length"><td colspan="6" class="px-4 py-8 text-center text-slate-500">Sin datos para resumir.</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 shadow-xl">
          <div class="border-b border-slate-800 px-5 py-4">
            <h2 class="font-bold text-white">Resumen por coordinador territorial</h2>
            <p class="text-xs text-slate-500">Agrupa contactos por la relación jerárquica del operador.</p>
          </div>
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-800 text-sm">
              <thead class="bg-slate-950/60 text-left text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Coordinador</th><th class="px-4 py-3">Contactos</th></tr></thead>
              <tbody class="divide-y divide-slate-800">
                <tr v-for="row in estadisticas.por_coordinador" :key="row.id ?? row.coordinador"><td class="px-4 py-3">{{ row.coordinador }}</td><td class="px-4 py-3">{{ row.contactos }}</td></tr>
                <tr v-if="!estadisticas.por_coordinador.length"><td colspan="2" class="px-4 py-8 text-center text-slate-500">Sin datos para resumir.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <section class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 shadow-xl">
        <div class="border-b border-slate-800 px-5 py-4">
          <h2 class="font-bold text-white">Historial de interacciones</h2>
          <p class="text-xs text-slate-500">Folio, persona contactada, hora oficial del servidor, método de validación y operador responsable.</p>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-800 text-sm">
            <thead class="bg-slate-950/60 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Folio</th><th class="px-4 py-3">Fecha servidor</th><th class="px-4 py-3">Jornada</th><th class="px-4 py-3">Sección</th><th class="px-4 py-3">Validación</th><th class="px-4 py-3">Operador</th><th class="px-4 py-3">Solicitudes</th></tr></thead>
            <tbody class="divide-y divide-slate-800">
              <tr v-for="interaction in interacciones.data" :key="interaction.id">
                <td class="whitespace-nowrap px-4 py-3 font-mono text-indigo-300">{{ interaction.folio }}<div class="mt-1 font-sans text-xs text-slate-400">{{ interaction.ciudadano || 'Ciudadano no disponible' }}</div></td>
                <td class="whitespace-nowrap px-4 py-3 text-slate-400">{{ formatDate(interaction.fecha_servidor) }}</td>
                <td class="px-4 py-3">{{ interaction.jornada || '—' }}</td>
                <td class="px-4 py-3">{{ interaction.seccion || '—' }}</td>
                <td class="px-4 py-3">{{ interaction.metodo_validacion || '—' }}</td>
                <td class="px-4 py-3">{{ interaction.operador || '—' }}</td>
                <td class="px-4 py-3">{{ interaction.solicitudes_count }}</td>
              </tr>
              <tr v-if="!interacciones.data.length"><td colspan="7" class="px-4 py-8 text-center text-slate-500">No hay interacciones para estos filtros.</td></tr>
            </tbody>
          </table>
        </div>
        <nav v-if="interacciones.links.length > 3" class="flex flex-wrap justify-end gap-1 border-t border-slate-800 px-4 py-3">
          <Link v-for="(link, index) in interacciones.links" :key="index" :href="link.url || '#'" class="rounded-md border px-3 py-1.5 text-xs" :class="link.active ? 'border-indigo-500 bg-indigo-600 text-white' : 'border-slate-700 text-slate-400 hover:bg-slate-800'" v-html="link.label" />
        </nav>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'

const props = defineProps({
  solicitudes: { type: Object, required: true },
  interacciones: { type: Object, required: true },
  estadisticas: { type: Object, required: true },
  filtros: { type: Object, required: true },
  opciones: { type: Object, required: true },
  puede_exportar: { type: Boolean, default: false }
})

const form = useForm({
  buscar: props.filtros.buscar || '',
  estatus: props.filtros.estatus || '',
  seccion_electoral_id: props.filtros.seccion_electoral_id ? String(props.filtros.seccion_electoral_id) : '',
  tipo_apoyo_id: props.filtros.tipo_apoyo_id ? String(props.filtros.tipo_apoyo_id) : '',
  jornada_id: props.filtros.jornada_id ? String(props.filtros.jornada_id) : '',
  fecha_desde: props.filtros.fecha_desde || '',
  fecha_hasta: props.filtros.fecha_hasta || ''
})
const statusDrafts = reactive({})
const updatingId = ref(null)

const exportFilters = computed(() => cleanFilters({ ...form.data() }))
const summaryCards = computed(() => [
  { label: 'Contactos', value: props.estadisticas.contactos },
  { label: 'Solicitudes', value: props.estadisticas.solicitudes },
  { label: 'Pendientes', value: props.estadisticas.por_estatus.PENDIENTE || 0 },
  { label: 'En proceso', value: props.estadisticas.por_estatus.EN_PROCESO || 0 },
  { label: 'Atendidas', value: props.estadisticas.por_estatus.ATENDIDA || 0 },
  { label: 'Canceladas', value: props.estadisticas.por_estatus.CANCELADA || 0 }
])

function cleanFilters(filters) {
  return Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== '' && value !== null && value !== undefined))
}

function applyFilters() {
  router.get(route('participacion.index'), cleanFilters(form.data()), {
    preserveState: true,
    preserveScroll: true,
    replace: true
  })
}

function clearFilters() {
  form.buscar = ''
  form.estatus = ''
  form.seccion_electoral_id = ''
  form.tipo_apoyo_id = ''
  form.jornada_id = ''
  form.fecha_desde = ''
  form.fecha_hasta = ''
  applyFilters()
}

function saveStatus(request) {
  const status = statusDrafts[request.id]
  if (!status) return
  updatingId.value = request.id
  router.patch(route('participacion.solicitudes.estatus', request.id), { estatus: status }, {
    preserveScroll: true,
    onFinish: () => {
      updatingId.value = null
      delete statusDrafts[request.id]
    }
  })
}

function formatStatus(status) {
  return ({ PENDIENTE: 'Pendiente', EN_PROCESO: 'En proceso', ATENDIDA: 'Atendida', CANCELADA: 'Cancelada' })[status] || status
}

function statusClass(status) {
  return ({
    PENDIENTE: 'border-amber-500/30 bg-amber-500/10 text-amber-300',
    EN_PROCESO: 'border-sky-500/30 bg-sky-500/10 text-sky-300',
    ATENDIDA: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300',
    CANCELADA: 'border-slate-600 bg-slate-800 text-slate-400'
  })[status] || 'border-slate-700 bg-slate-800 text-slate-300'
}

function formatDate(value) {
  if (!value) return '—'
  return new Intl.DateTimeFormat('es-MX', { dateStyle: 'short', timeStyle: 'short', timeZone: 'UTC' }).format(new Date(value)) + ' UTC'
}

</script>

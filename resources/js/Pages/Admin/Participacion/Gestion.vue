<template>
  <Head title="Gestión de participación" />
  <AdminLayout>
    <template #header>Gestión de participación</template>
    <div class="mx-auto max-w-7xl space-y-8 text-slate-200">
      <section class="rounded-2xl border border-slate-800 bg-slate-900 p-5 shadow-xl">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div><h1 class="text-xl font-bold text-white">Configuración del módulo</h1><p class="mt-1 text-sm text-slate-400">Administra jornadas y apoyos, asigna secciones al personal y emite QR firmados.</p></div>
          <Link :href="route('participacion.index')" class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800">Volver al panel</Link>
        </div>
      </section>

      <section class="rounded-2xl border border-slate-800 bg-slate-900 p-5 shadow-xl">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-lg font-bold text-white">Jornadas</h2><p class="text-sm text-slate-400">Solo una jornada puede estar activa. La versión del aviso queda asociada a cada jornada.</p></div><button v-if="jornadaEditing" type="button" class="rounded-lg border border-slate-700 px-3 py-2 text-sm" @click="resetJornada">Cancelar edición</button></div>
        <form class="grid gap-3 md:grid-cols-3" @submit.prevent="saveJornada">
          <label class="text-xs font-semibold uppercase text-slate-400">Nombre<input v-model="jornadaForm.nombre" required maxlength="150" class="field"></label>
          <label class="text-xs font-semibold uppercase text-slate-400">Tipo de jornada<input v-model="jornadaForm.tipo_jornada" required maxlength="50" class="field" placeholder="GENERAL"></label>
          <label class="text-xs font-semibold uppercase text-slate-400">Aviso de privacidad<input v-model="jornadaForm.aviso_privacidad_version" required maxlength="20" class="field" placeholder="1.0"></label>
          <label class="text-xs font-semibold uppercase text-slate-400">Inicio<input v-model="jornadaForm.fecha_inicio" required type="datetime-local" class="field"></label>
          <label class="text-xs font-semibold uppercase text-slate-400">Fin<input v-model="jornadaForm.fecha_fin" required type="datetime-local" class="field"></label>
          <label class="flex items-center gap-2 self-end rounded-lg border border-slate-800 px-3 py-2 text-sm"><input v-model="jornadaForm.activo" type="checkbox" class="rounded border-slate-600 bg-slate-950 text-indigo-500">Jornada activa</label>
          <div class="md:col-span-3"><button :disabled="jornadaForm.processing" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white hover:bg-indigo-500 disabled:opacity-50">{{ jornadaEditing ? 'Guardar jornada' : 'Crear jornada' }}</button></div>
        </form>
        <div class="mt-5 overflow-x-auto rounded-xl border border-slate-800"><table class="min-w-full divide-y divide-slate-800 text-sm">
          <thead class="bg-slate-950/70 text-left text-xs uppercase text-slate-500"><tr><th class="px-3 py-3">Jornada</th><th class="px-3 py-3">Fechas</th><th class="px-3 py-3">Aviso</th><th class="px-3 py-3">Estado</th><th class="px-3 py-3">Acciones</th></tr></thead>
          <tbody class="divide-y divide-slate-800"><tr v-for="jornada in jornadas.data" :key="jornada.id">
            <td class="px-3 py-3"><div class="font-semibold text-white">{{ jornada.nombre }}</div><div class="text-xs text-slate-500">{{ jornada.tipo_jornada }}</div></td><td class="whitespace-nowrap px-3 py-3 text-slate-400">{{ formatDate(jornada.fecha_inicio) }}<br>{{ formatDate(jornada.fecha_fin) }}</td><td class="px-3 py-3">{{ jornada.aviso_privacidad_version }}</td>
            <td class="px-3 py-3"><span class="rounded-full px-2 py-1 text-xs" :class="jornada.activo ? 'bg-emerald-500/10 text-emerald-300' : 'bg-slate-800 text-slate-400'">{{ jornada.activo ? 'Activa' : 'Inactiva' }}</span></td>
            <td class="whitespace-nowrap px-3 py-3"><button type="button" class="mr-3 text-indigo-300" @click="editJornada(jornada)">Editar</button><button type="button" class="text-rose-300" @click="deleteJornada(jornada)">Eliminar / desactivar</button></td>
          </tr><tr v-if="!jornadas.data.length"><td colspan="5" class="px-3 py-6 text-center text-slate-500">Todavía no hay jornadas.</td></tr></tbody>
        </table></div><nav v-if="jornadas.links.length > 3" class="mt-3 flex flex-wrap justify-end gap-1"><Link v-for="(link, index) in jornadas.links" :key="index" :href="link.url || '#'" class="rounded-md border px-3 py-1.5 text-xs" :class="link.active ? 'border-indigo-500 bg-indigo-600 text-white' : 'border-slate-700 text-slate-400 hover:bg-slate-800'" v-html="link.label" /></nav>
      </section>

      <section class="rounded-2xl border border-slate-800 bg-slate-900 p-5 shadow-xl">
        <div class="mb-4"><h2 class="text-lg font-bold text-white">Tipos de apoyo</h2><p class="text-sm text-slate-400">Los tipos ya utilizados se desactivan para conservar el historial.</p></div>
        <form class="grid gap-3 md:grid-cols-4" @submit.prevent="saveTipo">
          <label class="text-xs font-semibold uppercase text-slate-400">Nombre<input v-model="tipoForm.nombre" required maxlength="100" class="field"></label>
          <label class="text-xs font-semibold uppercase text-slate-400 md:col-span-2">Descripción<input v-model="tipoForm.descripcion" maxlength="255" class="field"></label>
          <label class="flex items-center gap-2 self-end rounded-lg border border-slate-800 px-3 py-2 text-sm"><input v-model="tipoForm.activo" type="checkbox" class="rounded border-slate-600 bg-slate-950 text-indigo-500">Activo</label>
          <div class="md:col-span-4"><button :disabled="tipoForm.processing" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white disabled:opacity-50">{{ tipoEditing ? 'Guardar tipo' : 'Crear tipo' }}</button><button v-if="tipoEditing" type="button" class="ml-2 rounded-lg border border-slate-700 px-4 py-2 text-sm" @click="resetTipo">Cancelar</button></div>
        </form>
        <div class="mt-5 overflow-x-auto rounded-xl border border-slate-800"><table class="min-w-full divide-y divide-slate-800 text-sm">
          <thead class="bg-slate-950/70 text-left text-xs uppercase text-slate-500"><tr><th class="px-3 py-3">Nombre</th><th class="px-3 py-3">Descripción</th><th class="px-3 py-3">Estado</th><th class="px-3 py-3">Acciones</th></tr></thead>
          <tbody class="divide-y divide-slate-800"><tr v-for="tipo in tipos_apoyo.data" :key="tipo.id"><td class="px-3 py-3 font-semibold text-white">{{ tipo.nombre }}</td><td class="px-3 py-3 text-slate-400">{{ tipo.descripcion || '—' }}</td><td class="px-3 py-3">{{ tipo.activo ? 'Activo' : 'Inactivo' }}</td><td class="whitespace-nowrap px-3 py-3"><button type="button" class="mr-3 text-indigo-300" @click="editTipo(tipo)">Editar</button><button type="button" class="text-rose-300" @click="deleteTipo(tipo)">Eliminar / desactivar</button></td></tr><tr v-if="!tipos_apoyo.data.length"><td colspan="4" class="px-3 py-6 text-center text-slate-500">Todavía no hay tipos.</td></tr></tbody>
        </table></div><nav v-if="tipos_apoyo.links.length > 3" class="mt-3 flex flex-wrap justify-end gap-1"><Link v-for="(link, index) in tipos_apoyo.links" :key="index" :href="link.url || '#'" class="rounded-md border px-3 py-1.5 text-xs" :class="link.active ? 'border-indigo-500 bg-indigo-600 text-white' : 'border-slate-700 text-slate-400 hover:bg-slate-800'" v-html="link.label" /></nav>
      </section>

      <section class="rounded-2xl border border-slate-800 bg-slate-900 p-5 shadow-xl">
        <div class="mb-4"><h2 class="text-lg font-bold text-white">Asignación territorial</h2><p class="text-sm text-slate-400">El rol de coordinador territorial representa al sector. Las asignaciones limitan el acceso del personal a sus secciones.</p></div>
        <div class="space-y-3"><article v-for="usuario in usuarios.data" :key="usuario.id" class="grid gap-3 rounded-xl border border-slate-800 p-4 md:grid-cols-[1fr_2fr_auto] md:items-center">
          <div><div class="font-semibold text-white">{{ usuario.name }}</div><div class="text-xs text-slate-500">{{ usuario.role }}</div></div>
          <select v-model="assignmentForms[usuario.id]" multiple class="min-h-24 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100" aria-label="Secciones asignadas"><option v-for="seccion in secciones" :key="seccion.id" :value="seccion.id">Sección {{ seccion.seccion }} · Municipio {{ seccion.municipio }}</option></select>
          <button type="button" :disabled="savingAssignment === usuario.id" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white disabled:opacity-50" @click="saveAssignment(usuario)">{{ savingAssignment === usuario.id ? 'Guardando…' : 'Guardar secciones' }}</button>
        </article><p v-if="!usuarios.data.length" class="py-5 text-center text-slate-500">No hay usuarios operativos.</p></div><nav v-if="usuarios.links.length > 3" class="mt-3 flex flex-wrap justify-end gap-1"><Link v-for="(link, index) in usuarios.links" :key="index" :href="link.url || '#'" class="rounded-md border px-3 py-1.5 text-xs" :class="link.active ? 'border-indigo-500 bg-indigo-600 text-white' : 'border-slate-700 text-slate-400 hover:bg-slate-800'" v-html="link.label" /></nav>
      </section>

      <section class="rounded-2xl border border-slate-800 bg-slate-900 p-5 shadow-xl">
        <div class="mb-4"><h2 class="text-lg font-bold text-white">QR firmados de ciudadanos</h2><p class="text-sm text-slate-400">El QR contiene únicamente la clave única, su versión y la firma Ed25519.</p></div>
        <form class="mb-4 flex flex-wrap gap-2" @submit.prevent="searchCitizens"><input v-model="citizenSearch" maxlength="80" type="search" placeholder="Buscar por nombre o clave única" class="min-w-64 flex-1 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white">Buscar</button></form>
        <div class="overflow-x-auto rounded-xl border border-slate-800"><table class="min-w-full divide-y divide-slate-800 text-sm">
          <thead class="bg-slate-950/70 text-left text-xs uppercase text-slate-500"><tr><th class="px-3 py-3">Ciudadano</th><th class="px-3 py-3">Clave única</th><th class="px-3 py-3">Sección</th><th class="px-3 py-3">Versión QR</th><th class="px-3 py-3">Acción</th></tr></thead>
          <tbody class="divide-y divide-slate-800"><tr v-for="ciudadano in ciudadanos.data" :key="ciudadano.id"><td class="px-3 py-3 font-semibold text-white">{{ ciudadano.nombre }}</td><td class="px-3 py-3 font-mono text-xs text-slate-400">{{ ciudadano.clave_unica }}</td><td class="px-3 py-3">{{ ciudadano.seccion || '—' }} <span class="text-xs text-slate-500">{{ ciudadano.municipio }}</span></td><td class="px-3 py-3">{{ ciudadano.qr_version }}</td><td class="px-3 py-3"><Link :href="route('participacion.ciudadanos.qr', ciudadano.id)" class="rounded-lg border border-indigo-500/40 px-3 py-2 text-xs font-bold text-indigo-300 hover:bg-indigo-500/10">Generar / imprimir QR</Link></td></tr><tr v-if="!ciudadanos.data.length"><td colspan="5" class="px-3 py-6 text-center text-slate-500">Sin ciudadanos activos para mostrar.</td></tr></tbody>
        </table></div><nav v-if="ciudadanos.links.length > 3" class="mt-3 flex flex-wrap justify-end gap-1"><Link v-for="(link, index) in ciudadanos.links" :key="index" :href="link.url || '#'" class="rounded-md border px-3 py-1.5 text-xs" :class="link.active ? 'border-indigo-500 bg-indigo-600 text-white' : 'border-slate-700 text-slate-400 hover:bg-slate-800'" v-html="link.label" /></nav>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'

const props = defineProps({ jornadas: Object, tipos_apoyo: Object, usuarios: Object, ciudadanos: Object, secciones: Array, filtros: { type: Object, default: () => ({}) } })
const jornadas = computed(() => props.jornadas)
const tipos_apoyo = computed(() => props.tipos_apoyo)
const usuarios = computed(() => props.usuarios)
const ciudadanos = computed(() => props.ciudadanos)
const secciones = computed(() => props.secciones)
const jornadaEditing = ref(null)
const tipoEditing = ref(null)
const savingAssignment = ref(null)
const citizenSearch = ref(props.filtros.ciudadanos_buscar || '')
const assignmentForms = reactive(Object.fromEntries(props.usuarios.data.map((user) => [user.id, [...user.secciones_ids]])))
watch(() => props.usuarios.data, (users) => {
  const currentIds = new Set(users.map((user) => user.id))
  Object.keys(assignmentForms).forEach((id) => { if (!currentIds.has(Number(id))) delete assignmentForms[id] })
  users.forEach((user) => { assignmentForms[user.id] = [...user.secciones_ids] })
})
const jornadaForm = useForm(emptyJornada())
const tipoForm = useForm(emptyTipo())

function emptyJornada() { return { nombre: '', tipo_jornada: 'GENERAL', fecha_inicio: '', fecha_fin: '', aviso_privacidad_version: '1', activo: false } }
function emptyTipo() { return { nombre: '', descripcion: '', activo: true } }
function resetJornada() { jornadaEditing.value = null; jornadaForm.defaults(emptyJornada()); jornadaForm.reset() }
function resetTipo() { tipoEditing.value = null; tipoForm.defaults(emptyTipo()); tipoForm.reset() }
function localDateTime(value) { if (!value) return ''; const date = new Date(value); return new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16) }
function editJornada(item) { jornadaEditing.value = item.id; jornadaForm.defaults({ nombre: item.nombre, tipo_jornada: item.tipo_jornada, fecha_inicio: localDateTime(item.fecha_inicio), fecha_fin: localDateTime(item.fecha_fin), aviso_privacidad_version: item.aviso_privacidad_version, activo: Boolean(item.activo) }); jornadaForm.reset() }
function saveJornada() { const options = { preserveScroll: true, onSuccess: resetJornada }; jornadaEditing.value ? jornadaForm.put(route('participacion.jornadas.update', jornadaEditing.value), options) : jornadaForm.post(route('participacion.jornadas.store'), options) }
function deleteJornada(item) { if (window.confirm(`¿Eliminar la jornada “${item.nombre}”? Si tiene historial, se desactivará para conservarlo.`)) router.delete(route('participacion.jornadas.destroy', item.id), { preserveScroll: true }) }
function editTipo(item) { tipoEditing.value = item.id; tipoForm.defaults({ nombre: item.nombre, descripcion: item.descripcion || '', activo: Boolean(item.activo) }); tipoForm.reset() }
function saveTipo() { const options = { preserveScroll: true, onSuccess: resetTipo }; tipoEditing.value ? tipoForm.put(route('participacion.tipos.update', tipoEditing.value), options) : tipoForm.post(route('participacion.tipos.store'), options) }
function deleteTipo(item) { if (window.confirm(`¿Eliminar el tipo de apoyo “${item.nombre}”? Si tiene solicitudes, se desactivará para conservarlas.`)) router.delete(route('participacion.tipos.destroy', item.id), { preserveScroll: true }) }
function saveAssignment(user) { savingAssignment.value = user.id; router.put(route('participacion.usuarios.secciones', user.id), { secciones_ids: assignmentForms[user.id] || [] }, { preserveScroll: true, onFinish: () => { savingAssignment.value = null } }) }
function searchCitizens() { router.get(route('participacion.gestion'), citizenSearch.value ? { ciudadanos_buscar: citizenSearch.value } : {}, { preserveState: true, preserveScroll: true, replace: true }) }
function formatDate(value) { return value ? new Intl.DateTimeFormat('es-MX', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(value)) : '—' }
</script>

<style scoped>
.field { @apply mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm normal-case text-white; }
</style>

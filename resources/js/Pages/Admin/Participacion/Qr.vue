<template>
  <Head title="QR de participación" />
  <AdminLayout>
    <template #header>QR firmado de participación</template>
    <main class="mx-auto max-w-3xl rounded-2xl border border-slate-800 bg-slate-900 p-6 text-center text-slate-200 shadow-xl print:border-0 print:bg-white print:text-black print:shadow-none">
      <div class="mb-5 flex justify-between gap-3 print:hidden"><Link :href="route('participacion.gestion')" class="rounded-lg border border-slate-700 px-4 py-2 text-sm hover:bg-slate-800">Volver a gestión</Link><div class="flex gap-2"><a :href="qrDataUrl" :download="filename" class="rounded-lg border border-indigo-500/40 px-4 py-2 text-sm font-bold text-indigo-300">Descargar SVG</a><button type="button" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white" @click="printQr">Imprimir</button></div></div>
      <h1 class="text-2xl font-black">{{ ciudadano.nombre }}</h1><p class="mt-2 text-sm text-slate-400 print:text-gray-700">Sección {{ ciudadano.seccion || '—' }} · {{ ciudadano.municipio || '' }} · QR v{{ ciudadano.qr_version }}</p>
      <img :src="qrDataUrl" alt="Código QR firmado del ciudadano" class="mx-auto my-6 h-80 w-80 max-w-full bg-white p-3"><p class="text-xs text-slate-500 print:text-gray-600">Código firmado digitalmente para validar el registro en el módulo de participación.</p>
    </main>
  </AdminLayout>
</template>

<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'

const props = defineProps({ ciudadano: Object, qr_svg_base64: String, filename: String })
const ciudadano = computed(() => props.ciudadano)
const filename = computed(() => props.filename)
const qrDataUrl = computed(() => `data:image/svg+xml;base64,${props.qr_svg_base64}`)
function printQr() { window.print() }
</script>

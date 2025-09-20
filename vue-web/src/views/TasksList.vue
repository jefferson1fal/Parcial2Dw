<template>
  <v-data-table
    :headers="headers"
    :items="filtered"
    :loading="loading"
    class="elevation-1"
  >
    <template #top>
      <div class="d-flex flex-wrap gap-3 pa-3 align-center">
        <v-text-field
          v-model="search"
          label="Buscar"
          density="comfortable"
          hide-details
          style="max-width: 260px"
          prepend-inner-icon="mdi-magnify"
        />
        <v-select
          v-model="estadoFilter"
          :items="estados"
          label="Estado"
          density="comfortable"
          hide-details
          clearable
          style="max-width: 200px"
        />
        <v-btn color="primary" @click="goNew">Nueva Tarea</v-btn>
        <v-btn variant="tonal" @click="refrescar">Refrescar</v-btn>
        <v-btn color="success" @click="descargar" :loading="downloading"
          >Descargar CSV</v-btn
        >
      </div>
    </template>
    <template #item.estado="{ item }">
      <v-chip :color="colorEstado(item.estado)" size="small" variant="flat">{{
        labelEstado(item.estado)
      }}</v-chip>
    </template>
    <template #item.usuario="{ item }">
      <span>{{ item.usuario?.nombre }}</span>
    </template>
    <template #item.fecha_vencimiento="{ item }">
      <span>{{ item.fecha_vencimiento || "—" }}</span>
    </template>
    <template #no-data>
      <div class="pa-6 text-center">No hay tareas</div>
    </template>
  </v-data-table>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from "vue";
import {
  listarTareas,
  type TareaItem,
  exportarPendientes,
} from "@/services/tareasService";
import { useRouter } from "vue-router";

const router = useRouter();
const items = ref<TareaItem[]>([]);
const loading = ref(false);
const downloading = ref(false);
const search = ref("");
const estadoFilter = ref<string | null>(null);
const estados = [
  { title: "Pendiente", value: "pendiente" },
  { title: "En Progreso", value: "en_progreso" },
  { title: "Completada", value: "completada" },
];

const headers = [
  { title: "Título", value: "titulo" },
  { title: "Descripción", value: "descripcion" },
  { title: "Estado", value: "estado" },
  { title: "Usuario", value: "usuario" },
  { title: "Vence", value: "fecha_vencimiento" },
  { title: "Creada", value: "created_at_formatted" },
];

async function cargar() {
  loading.value = true;
  try {
    const data = await listarTareas();
    items.value = data;
  } finally {
    loading.value = false;
  }
}

const filtered = computed(() => {
  let data = [...items.value];
  const q = search.value.toLowerCase().trim();
  if (q) {
    data = data.filter(
      (t) =>
        t.titulo.toLowerCase().includes(q) ||
        (t.descripcion || "").toLowerCase().includes(q) ||
        t.usuario?.nombre.toLowerCase().includes(q)
    );
  }
  if (estadoFilter.value) {
    data = data.filter((t) => t.estado === estadoFilter.value);
  }
  return data;
});

function refrescar() {
  cargar();
}
function goNew() {
  router.push("/tareas/nueva");
}

async function descargar() {
  downloading.value = true;
  try {
    const blob = await exportarPendientes();
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = "tareas_pendientes.csv";
    document.body.appendChild(a);
    a.click();
    a.remove();
    window.URL.revokeObjectURL(url);
  } catch (e) {
    console.error("Error descargando CSV", e);
  } finally {
    downloading.value = false;
  }
}

function colorEstado(e: string) {
  switch (e) {
    case "pendiente":
      return "orange";
    case "en_progreso":
      return "blue";
    case "completada":
      return "green";
    default:
      return "grey";
  }
}
function labelEstado(e: string) {
  switch (e) {
    case "pendiente":
      return "Pendiente";
    case "en_progreso":
      return "En Progreso";
    case "completada":
      return "Completada";
    default:
      return e;
  }
}

onMounted(cargar);

// Exponer filtered como items al data-table (Vuetify 3 permite items prop reactiva)
const itemsRef = computed(() => filtered.value);
// pero el componente actual ya usa :items="items"; podemos simplemente hacer watch, pero preferimos reemplazar binding
// Simplificación: reemplazamos binding arriba a :items="filtered" directamente (hecho)
</script>

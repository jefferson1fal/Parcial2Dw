<template>
  <v-container class="py-6" style="max-width: 780px">
    <v-card class="pa-6">
      <div class="d-flex align-center mb-4">
        <v-btn
          icon="mdi-arrow-left"
          variant="text"
          @click="volver"
          class="mr-2"
        />
        <h2 class="text-h6 mb-0">Crear Tarea</h2>
      </div>

      <v-alert v-if="error" type="error" variant="tonal" class="mb-4">{{
        error
      }}</v-alert>
      <v-alert v-if="success" type="success" variant="tonal" class="mb-4">{{
        success
      }}</v-alert>

      <v-form ref="formRef" v-model="formValid" @submit.prevent="onSubmit">
        <v-row dense>
          <v-col cols="12" md="6">
            <v-text-field
              v-model="form.titulo"
              label="Título"
              :rules="[
                (v) => !!v || 'Requerido',
                (v) => v.length <= 150 || 'Máx 150',
              ]"
              required
            />
          </v-col>
          <v-col cols="12" md="6">
            <v-select
              v-model="form.usuario_id"
              :items="usuariosOptions"
              item-title="nombre"
              item-value="id"
              label="Usuario asignado"
              :rules="[(v) => !!v || 'Seleccione usuario']"
              :loading="loadingUsuarios"
              required
            />
          </v-col>
          <v-col cols="12" md="12">
            <v-textarea
              v-model="form.descripcion"
              label="Descripción"
              auto-grow
              rows="2"
            />
          </v-col>
          <v-col cols="12" md="4">
            <v-select
              v-model="form.estado"
              :items="estadoItems"
              label="Estado"
              :rules="[(v) => !!v || 'Seleccione estado']"
              required
            />
          </v-col>
          <v-col cols="12" md="4">
            <v-text-field
              v-model="form.fecha_vencimiento"
              type="date"
              label="Fecha vencimiento"
            />
          </v-col>
        </v-row>

        <div class="d-flex gap-2 mt-4">
          <v-btn
            color="primary"
            type="submit"
            :loading="loading"
            :disabled="!formValid || loading"
            >Crear</v-btn
          >
          <v-btn variant="tonal" @click="limpiar" :disabled="loading"
            >Limpiar</v-btn
          >
        </div>
      </v-form>
    </v-card>
  </v-container>
</template>

<script setup lang="ts">
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import { crearTarea } from "@/services/tareasService";
import api from "@/services/api";

interface Usuario {
  id: number;
  nombre: string;
  email: string;
}

const router = useRouter();
const formRef = ref();
const formValid = ref(false);
const loading = ref(false);
const loadingUsuarios = ref(false);
const error = ref("");
const success = ref("");

const usuariosOptions = ref<Usuario[]>([]);

const estadoItems = [
  { title: "Pendiente", value: "pendiente" },
  { title: "En Progreso", value: "en_progreso" },
  { title: "Completada", value: "completada" },
];

const form = ref({
  titulo: "",
  descripcion: "",
  usuario_id: null as number | null,
  estado: "pendiente",
  fecha_vencimiento: "",
});

function resetMsg() {
  error.value = "";
  success.value = "";
}
function volver() {
  router.push("/tareas");
}
function limpiar() {
  form.value = {
    titulo: "",
    descripcion: "",
    usuario_id: null,
    estado: "pendiente",
    fecha_vencimiento: "",
  };
  resetMsg();
}

async function cargarUsuarios() {
  loadingUsuarios.value = true;
  try {
    const { data } = await api.get<Usuario[]>("/usuarios/listUsers");
    usuariosOptions.value = data;
  } finally {
    loadingUsuarios.value = false;
  }
}

async function onSubmit() {
  const valid = await formRef.value?.validate();
  if (!valid) return;
  resetMsg();
  loading.value = true;
  try {
    if (!form.value.usuario_id) {
      error.value = "Seleccione un usuario";
      return;
    }
    const payload = {
      usuario_id: form.value.usuario_id,
      titulo: form.value.titulo,
      descripcion: form.value.descripcion || undefined,
      estado: form.value.estado,
      fecha_vencimiento: form.value.fecha_vencimiento || undefined,
    };
    const resp = await crearTarea(payload);
    if (!resp.status) {
      error.value = resp.message || "Error al crear";
    } else {
      success.value = "Tarea creada";
      setTimeout(() => router.push("/tareas"), 800);
    }
  } catch (e: any) {
    if (e.response?.data?.message) error.value = e.response.data.message;
    else if (e.response?.data?.errors) {
      const first = Object.values(e.response.data.errors)[0];
      error.value = Array.isArray(first) ? first[0] : "Error de validación";
    } else error.value = "Error inesperado";
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  cargarUsuarios();
});
</script>

<style scoped>
.gap-2 {
  gap: 8px;
}
</style>

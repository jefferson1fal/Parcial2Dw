<template>
  <v-container class="py-6" style="max-width: 640px">
    <v-card class="pa-6">
      <div class="text-h6 mb-4">
        {{ isEdit ? "Editar usuario" : "Nuevo usuario" }}
      </div>

      <v-form @submit.prevent="onSubmit" :disabled="loading" v-model="valid">
        <v-text-field
          v-model="form.nombre"
          label="Nombre"
          :rules="[(v) => !!v || 'Requerido']"
          required
        />
        <v-text-field
          v-model="form.email"
          label="Email"
          type="email"
          :rules="[(v) => !!v || 'Requerido']"
          required
        />
        <v-select
          v-model="form.rol"
          :items="roles"
          label="Rol"
          :rules="[(v) => !!v || 'Requerido']"
          required
        />
        <v-text-field
          v-model="form.password"
          label="Password"
          type="password"
          :rules="passwordRules"
          :required="!isEdit"
        />

        <v-alert v-if="error" type="error" class="mb-4" density="compact">{{
          error
        }}</v-alert>
        <v-alert v-if="success" type="success" class="mb-4" density="compact">{{
          success
        }}</v-alert>

        <div class="d-flex gap-3 mt-2">
          <v-btn type="submit" color="primary" :loading="loading">
            {{ isEdit ? "Guardar cambios" : "Crear usuario" }}
          </v-btn>
          <v-btn variant="text" @click="goBack">Cancelar</v-btn>
        </div>
      </v-form>
    </v-card>
  </v-container>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from "vue";
import { useRoute, useRouter } from "vue-router";
import api from "@/services/api";

interface UsuarioForm {
  nombre: string;
  email: string;
  rol: "admin" | "usuario" | "";
  password: string;
}

const roles = ["admin", "usuario"];
const route = useRoute();
const router = useRouter();

const idParam = computed(() => route.params.id as string | undefined);
const isEdit = computed(() => !!idParam.value);

const form = ref<UsuarioForm>({ nombre: "", email: "", rol: "", password: "" });
const loading = ref(false);
const error = ref("");
const success = ref("");
const valid = ref(false);

const passwordRules = [
  (v: string) =>
    !isEdit.value
      ? !!v || "Requerido"
      : v.length === 0 || v.length >= 6 || "Min 6 caracteres",
];

const fetchUser = async () => {
  if (!isEdit.value) return;
  loading.value = true;
  try {
    const { data } = await api.get(`/usuarios/getUser/${idParam.value}`);
    form.value.nombre = data.nombre;
    form.value.email = data.email;
    form.value.rol = data.rol;
  } catch (e: any) {
    error.value = e.response?.data?.message || "Error cargando usuario";
  } finally {
    loading.value = false;
  }
};

onMounted(fetchUser);

const onSubmit = async () => {
  error.value = "";
  success.value = "";
  if (!valid.value) return;
  loading.value = true;
  try {
    if (isEdit.value) {
      await api.put(`/usuarios/updateUser/${idParam.value}`, {
        nombre: form.value.nombre,
        email: form.value.email,
        rol: form.value.rol,
        ...(form.value.password ? { password: form.value.password } : {}),
      });
      success.value = "Usuario actualizado";
    } else {
      await api.post("/usuarios/addUser", form.value);
      success.value = "Usuario creado";
      // limpiar
      form.value = { nombre: "", email: "", rol: "", password: "" };
    }
    // opcional redirigir
    setTimeout(() => router.push("/usuarios"), 800);
  } catch (e: any) {
    error.value = e.response?.data?.message || "Error guardando usuario";
  } finally {
    loading.value = false;
  }
};

const goBack = () => router.push("/usuarios");
</script>

<style scoped>
.gap-3 {
  gap: 12px;
}
</style>

import api from "./api";

export interface TareaInput {
  usuario_id: number;
  titulo: string;
  descripcion?: string;
  estado?: "pendiente" | "en_progreso" | "completada";
  fecha_vencimiento?: string | null;
}

export interface TareaItem {
  id: number;
  titulo: string;
  descripcion?: string | null;
  estado: string;
  fecha_vencimiento?: string | null;
  usuario: { id: number; nombre: string; email: string };
  created_at: string;
  created_at_formatted: string;
}

export async function listarTareas() {
  const { data } = await api.get<TareaItem[]>("/tareas");
  return data;
}

export async function crearTarea(payload: TareaInput) {
  const { data } = await api.post("/tareas", payload);
  return data;
}

export async function exportarPendientes(): Promise<Blob> {
  // Devuelve un Blob CSV generado por el backend
  const response = await api.get("/tareas/export/pendientes", {
    responseType: "blob",
  });
  return response.data as Blob;
}

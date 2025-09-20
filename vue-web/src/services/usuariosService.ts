import api from "./api";

export interface UsuarioInput {
  nombre: string;
  email: string;
  password: string;
  rol: "admin" | "usuario";
}

export interface UsuarioItem {
  id: number;
  nombre: string;
  email: string;
  rol: "admin" | "usuario";
  created_at?: string;
  created_at_formatted?: string;
}

export async function crearUsuario(payload: UsuarioInput) {
  const { data } = await api.post("/usuarios/addUser", payload);
  return data;
}

export async function listarUsuarios(): Promise<UsuarioItem[]> {
  const { data } = await api.get("/usuarios/listUsers");
  return data;
}

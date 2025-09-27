import axios from "axios";

// Build a sensible default base URL using the current subdomain host.
// When running at http://empresa2.localhost:5173, API default is http://empresa2.localhost:8000/api
// If running at http://localhost:5173, you can override the tenant via ?tenant=empresaX
function resolveApiHost() {
  const { hostname, search } = window.location;
  // If we are on localhost/127.0.0.1, allow a fallback using ?tenant=empresaX
  if (hostname === "localhost" || hostname === "127.0.0.1") {
    const q = new URLSearchParams(search);
    const tenant = q.get("tenant") || localStorage.getItem("tenant") || "";
    if (tenant) {
      // Persist choice so subsequent navigations keep working
      localStorage.setItem("tenant", tenant);
      return `${tenant}.localhost`;
    }
  }
  return hostname;
}

const defaultApiBase = `http://${resolveApiHost()}:8000/api`;

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || defaultApiBase,
});

// Debug in development: show which baseURL/host is being used
if (import.meta.env.DEV) {
  // eslint-disable-next-line no-console
  console.log(
    "[API] baseURL =",
    import.meta.env.VITE_API_URL || defaultApiBase,
    "hostname =",
    window.location.hostname
  );
  const u = new URL(window.location.href);
  const tenant = u.searchParams.get("tenant") || localStorage.getItem("tenant");
  if (tenant) {
    // eslint-disable-next-line no-console
    console.log("[API] tenant override =", tenant);
  }
}

api.interceptors.request.use((config) => {
  // rutas que no deben llevar token
  const noAuthEndpoints = ["/login", "/register"];

  if (!noAuthEndpoints.includes(config.url || "")) {
    const token = localStorage.getItem("token");
    if (token) config.headers.Authorization = `Bearer ${token}`;
  }

  return config;
});

export default api;

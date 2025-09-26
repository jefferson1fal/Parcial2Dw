import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import path from 'path'
// https://vite.dev/config/
export default defineConfig({
  plugins: [vue()],
  resolve: { alias: { '@': path.resolve(__dirname, './src') } },
  server: {
    host: true,      // acepta empresaX.localhost
    port: 5173,      // puerto fijo
    strictPort: true // si 5173 está ocupado, falla (no cambia a 5174)
  }
})

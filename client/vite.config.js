import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// Requests the SPA sends with relative paths are forwarded to the Laravel
// `api` container, so the browser only ever talks to one origin (no CORS) and
// Sanctum session cookies work exactly like in production.
const target = process.env.VITE_PROXY_TARGET ?? 'http://api:80'
const toApi = { target, changeOrigin: false, xfwd: true }

// https://vite.dev/config/
export default defineConfig({
  plugins: [react(), tailwindcss()],
  server: {
    host: true, // listen on 0.0.0.0 inside the container
    port: 5173,
    strictPort: true,
    watch: {
      usePolling: process.env.VITE_USE_POLLING === 'true',
    },
    proxy: {
      '/api': toApi,
      '/sanctum': toApi,
      // Only /auth/... (GitHub OAuth) goes to Laravel; the bare /auth path is
      // the React login/register page and must stay in the SPA.
      '^/auth/': toApi,
      '/admin': toApi,
      '/livewire': toApi, // Filament admin panel (Livewire) requests
    },
  },
})

import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig, loadEnv } from 'vite'

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')

  return {
    plugins: [react(), tailwindcss()],
    server: {
      // Écoute sur toutes les interfaces : l'app est testable depuis une autre machine du même Wi-Fi.
      host: true,
      port: 5173,
      strictPort: true,
      // Les appels /api sont relayés vers Laravel : seul le port 5173 doit être joignable sur le réseau.
      proxy: {
        '/api': {
          target: env.VITE_API_PROXY_TARGET || 'http://127.0.0.1:8001',
          changeOrigin: true,
        },
      },
    },
  }
})

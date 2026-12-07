import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { URL, fileURLToPath } from 'node:url'
import { defineConfig } from 'vite'
import { robots } from 'vite-plugin-robots'

// SPA admin — no SSR. Robots policy is copied from `.robots.<mode>.txt` at build time only.
export default defineConfig(({ mode }) => ({
  plugins: [
    vue(),
    tailwindcss(),
    robots({
      robotsDir: '.',
      outputRobotsFileName: 'robots.txt',
      enableDebug: mode !== 'production'
    })
  ],
  server: {
    host: '0.0.0.0',
    port: 5180
  },
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url))
    }
  }
}))

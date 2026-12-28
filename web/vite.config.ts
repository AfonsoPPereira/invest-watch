import solid from 'vite-plugin-solid'
import { defineConfig } from 'vitest/config'

export default defineConfig({
  plugins: [solid()],
  server: {
    // The browser only talks to this server, so the API needs no CORS rules.
    proxy: { '/api': { target: process.env.API_URL ?? 'http://localhost:3020' } },
  },
  test: {
    // The end-to-end tests in e2e/ run with Playwright.
    dir: './src',
    environment: 'jsdom',
    setupFiles: './src/test-setup.ts',
  },
})

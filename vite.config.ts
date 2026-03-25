import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { resolve } from 'path';

export default defineConfig({
  plugins: [react()],
  resolve: {
    alias: {
      '@': resolve(__dirname, './src'),
    },
  },
  build: {
    rollupOptions: {
      output: {
        manualChunks: {
          vendor: ['react', 'react-dom', 'react-router-dom'],
          'ui-vendor': ['@tanstack/react-query', '@tanstack/react-table', 'zustand'],
          'ui': ['@radix-ui/react-avatar', '@radix-ui/react-button', '@radix-ui/react-dialog',
                 '@radix-ui/react-dropdown-menu', '@radix-ui/react-form', '@radix-ui/react-label',
                 '@radix-ui/react-select', '@radix-ui/react-slot', '@radix-ui/react-switch',
                 '@radix-ui/react-tabs', '@radix-ui/react-toast', '@radix-ui/react-tooltip'],
          date: ['date-fns'],
        },
      },
    },
    chunkSizeWarningLimit: 1000,
    target: 'es2022',
    minify: 'terser',
    terserOptions: {
      compress: {
        drop_console: true,
        drop_debugger: true,
      },
    },
  },
  server: {
    port: 5173,
    open: true,
    proxy: {
      '/api': {
        target: 'http://localhost:8000', // Laravel backend
        changeOrigin: true,
      },
    },
  },
});

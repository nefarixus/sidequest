// vite.config.js
import { defineConfig, loadEnv } from "file:///home/runner/workspace/node_modules/vite/dist/node/index.js";
import laravel from "file:///home/runner/workspace/node_modules/laravel-vite-plugin/dist/index.js";
import vue from "file:///home/runner/workspace/node_modules/@vitejs/plugin-vue/dist/index.mjs";
var vite_config_default = defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), "");
  const backendUrl = "http://localhost:8000";
  const port = parseInt(process.env.VITE_PORT || env.VITE_PORT || "5000");
  const replitDomain = process.env.REPLIT_DEV_DOMAIN;
  return {
    plugins: [
      laravel({
        input: ["resources/js/app.js"],
        refresh: ["resources/**"]
      }),
      vue({
        template: {
          transformAssetUrls: {
            base: null,
            includeAbsolute: false
          }
        }
      })
    ],
    server: {
      host: "0.0.0.0",
      port,
      allowedHosts: true,
      cors: {
        origin: "*"
      },
      ...replitDomain ? {
        origin: `https://${replitDomain}`,
        hmr: {
          protocol: "wss",
          host: replitDomain,
          clientPort: 443
        }
      } : {},
      watch: {
        ignored: [
          "**/vendor/**",
          "**/node_modules/**",
          "**/storage/**",
          "**/public/**",
          "**/.git/**"
        ]
      },
      proxy: {
        "/api": { target: backendUrl, changeOrigin: true, secure: false },
        "/sanctum": { target: backendUrl, changeOrigin: true, secure: false },
        "/storage": { target: backendUrl, changeOrigin: true, secure: false },
        "^/(?!@vite|@fs|resources|node_modules).*": {
          target: backendUrl,
          changeOrigin: true,
          secure: false
        }
      }
    },
    build: {
      outDir: "public/build",
      assetsDir: "assets"
    }
  };
});
export {
  vite_config_default as default
};
//# sourceMappingURL=data:application/json;base64,ewogICJ2ZXJzaW9uIjogMywKICAic291cmNlcyI6IFsidml0ZS5jb25maWcuanMiXSwKICAic291cmNlc0NvbnRlbnQiOiBbImNvbnN0IF9fdml0ZV9pbmplY3RlZF9vcmlnaW5hbF9kaXJuYW1lID0gXCIvaG9tZS9ydW5uZXIvd29ya3NwYWNlXCI7Y29uc3QgX192aXRlX2luamVjdGVkX29yaWdpbmFsX2ZpbGVuYW1lID0gXCIvaG9tZS9ydW5uZXIvd29ya3NwYWNlL3ZpdGUuY29uZmlnLmpzXCI7Y29uc3QgX192aXRlX2luamVjdGVkX29yaWdpbmFsX2ltcG9ydF9tZXRhX3VybCA9IFwiZmlsZTovLy9ob21lL3J1bm5lci93b3Jrc3BhY2Uvdml0ZS5jb25maWcuanNcIjtpbXBvcnQgeyBkZWZpbmVDb25maWcsIGxvYWRFbnYgfSBmcm9tICd2aXRlJztcbmltcG9ydCBsYXJhdmVsIGZyb20gJ2xhcmF2ZWwtdml0ZS1wbHVnaW4nO1xuaW1wb3J0IHZ1ZSBmcm9tICdAdml0ZWpzL3BsdWdpbi12dWUnO1xuXG5leHBvcnQgZGVmYXVsdCBkZWZpbmVDb25maWcoKHsgbW9kZSB9KSA9PiB7XG4gICAgY29uc3QgZW52ID0gbG9hZEVudihtb2RlLCBwcm9jZXNzLmN3ZCgpLCAnJyk7XG4gICAgY29uc3QgYmFja2VuZFVybCA9ICdodHRwOi8vbG9jYWxob3N0OjgwMDAnO1xuICAgIGNvbnN0IHBvcnQgPSBwYXJzZUludChwcm9jZXNzLmVudi5WSVRFX1BPUlQgfHwgZW52LlZJVEVfUE9SVCB8fCAnNTAwMCcpO1xuICAgIGNvbnN0IHJlcGxpdERvbWFpbiA9IHByb2Nlc3MuZW52LlJFUExJVF9ERVZfRE9NQUlOO1xuXG4gICAgcmV0dXJuIHtcbiAgICAgICAgcGx1Z2luczogW1xuICAgICAgICAgICAgbGFyYXZlbCh7XG4gICAgICAgICAgICAgICAgaW5wdXQ6IFsncmVzb3VyY2VzL2pzL2FwcC5qcyddLFxuICAgICAgICAgICAgICAgIHJlZnJlc2g6IFsncmVzb3VyY2VzLyoqJ10sXG4gICAgICAgICAgICB9KSxcbiAgICAgICAgICAgIHZ1ZSh7XG4gICAgICAgICAgICAgICAgdGVtcGxhdGU6IHtcbiAgICAgICAgICAgICAgICAgICAgdHJhbnNmb3JtQXNzZXRVcmxzOiB7XG4gICAgICAgICAgICAgICAgICAgICAgICBiYXNlOiBudWxsLFxuICAgICAgICAgICAgICAgICAgICAgICAgaW5jbHVkZUFic29sdXRlOiBmYWxzZSxcbiAgICAgICAgICAgICAgICAgICAgfSxcbiAgICAgICAgICAgICAgICB9LFxuICAgICAgICAgICAgfSksXG4gICAgICAgIF0sXG4gICAgICAgIHNlcnZlcjoge1xuICAgICAgICAgICAgaG9zdDogJzAuMC4wLjAnLFxuICAgICAgICAgICAgcG9ydCxcbiAgICAgICAgICAgIGFsbG93ZWRIb3N0czogdHJ1ZSxcbiAgICAgICAgICAgIGNvcnM6IHtcbiAgICAgICAgICAgICAgICBvcmlnaW46ICcqJyxcbiAgICAgICAgICAgIH0sXG4gICAgICAgICAgICAuLi4ocmVwbGl0RG9tYWluID8ge1xuICAgICAgICAgICAgICAgIG9yaWdpbjogYGh0dHBzOi8vJHtyZXBsaXREb21haW59YCxcbiAgICAgICAgICAgICAgICBobXI6IHtcbiAgICAgICAgICAgICAgICAgICAgcHJvdG9jb2w6ICd3c3MnLFxuICAgICAgICAgICAgICAgICAgICBob3N0OiByZXBsaXREb21haW4sXG4gICAgICAgICAgICAgICAgICAgIGNsaWVudFBvcnQ6IDQ0MyxcbiAgICAgICAgICAgICAgICB9LFxuICAgICAgICAgICAgfSA6IHt9KSxcbiAgICAgICAgICAgIHdhdGNoOiB7XG4gICAgICAgICAgICAgICAgaWdub3JlZDogW1xuICAgICAgICAgICAgICAgICAgICAnKiovdmVuZG9yLyoqJyxcbiAgICAgICAgICAgICAgICAgICAgJyoqL25vZGVfbW9kdWxlcy8qKicsXG4gICAgICAgICAgICAgICAgICAgICcqKi9zdG9yYWdlLyoqJyxcbiAgICAgICAgICAgICAgICAgICAgJyoqL3B1YmxpYy8qKicsXG4gICAgICAgICAgICAgICAgICAgICcqKi8uZ2l0LyoqJyxcbiAgICAgICAgICAgICAgICBdLFxuICAgICAgICAgICAgfSxcbiAgICAgICAgICAgIHByb3h5OiB7XG4gICAgICAgICAgICAgICAgJy9hcGknOiB7IHRhcmdldDogYmFja2VuZFVybCwgY2hhbmdlT3JpZ2luOiB0cnVlLCBzZWN1cmU6IGZhbHNlIH0sXG4gICAgICAgICAgICAgICAgJy9zYW5jdHVtJzogeyB0YXJnZXQ6IGJhY2tlbmRVcmwsIGNoYW5nZU9yaWdpbjogdHJ1ZSwgc2VjdXJlOiBmYWxzZSB9LFxuICAgICAgICAgICAgICAgICcvc3RvcmFnZSc6IHsgdGFyZ2V0OiBiYWNrZW5kVXJsLCBjaGFuZ2VPcmlnaW46IHRydWUsIHNlY3VyZTogZmFsc2UgfSxcbiAgICAgICAgICAgICAgICAnXi8oPyFAdml0ZXxAZnN8cmVzb3VyY2VzfG5vZGVfbW9kdWxlcykuKic6IHtcbiAgICAgICAgICAgICAgICAgICAgdGFyZ2V0OiBiYWNrZW5kVXJsLFxuICAgICAgICAgICAgICAgICAgICBjaGFuZ2VPcmlnaW46IHRydWUsXG4gICAgICAgICAgICAgICAgICAgIHNlY3VyZTogZmFsc2UsXG4gICAgICAgICAgICAgICAgfSxcbiAgICAgICAgICAgIH0sXG4gICAgICAgIH0sXG4gICAgICAgIGJ1aWxkOiB7XG4gICAgICAgICAgICBvdXREaXI6ICdwdWJsaWMvYnVpbGQnLFxuICAgICAgICAgICAgYXNzZXRzRGlyOiAnYXNzZXRzJyxcbiAgICAgICAgfSxcbiAgICB9O1xufSk7XG4iXSwKICAibWFwcGluZ3MiOiAiO0FBQW9QLFNBQVMsY0FBYyxlQUFlO0FBQzFSLE9BQU8sYUFBYTtBQUNwQixPQUFPLFNBQVM7QUFFaEIsSUFBTyxzQkFBUSxhQUFhLENBQUMsRUFBRSxLQUFLLE1BQU07QUFDdEMsUUFBTSxNQUFNLFFBQVEsTUFBTSxRQUFRLElBQUksR0FBRyxFQUFFO0FBQzNDLFFBQU0sYUFBYTtBQUNuQixRQUFNLE9BQU8sU0FBUyxRQUFRLElBQUksYUFBYSxJQUFJLGFBQWEsTUFBTTtBQUN0RSxRQUFNLGVBQWUsUUFBUSxJQUFJO0FBRWpDLFNBQU87QUFBQSxJQUNILFNBQVM7QUFBQSxNQUNMLFFBQVE7QUFBQSxRQUNKLE9BQU8sQ0FBQyxxQkFBcUI7QUFBQSxRQUM3QixTQUFTLENBQUMsY0FBYztBQUFBLE1BQzVCLENBQUM7QUFBQSxNQUNELElBQUk7QUFBQSxRQUNBLFVBQVU7QUFBQSxVQUNOLG9CQUFvQjtBQUFBLFlBQ2hCLE1BQU07QUFBQSxZQUNOLGlCQUFpQjtBQUFBLFVBQ3JCO0FBQUEsUUFDSjtBQUFBLE1BQ0osQ0FBQztBQUFBLElBQ0w7QUFBQSxJQUNBLFFBQVE7QUFBQSxNQUNKLE1BQU07QUFBQSxNQUNOO0FBQUEsTUFDQSxjQUFjO0FBQUEsTUFDZCxNQUFNO0FBQUEsUUFDRixRQUFRO0FBQUEsTUFDWjtBQUFBLE1BQ0EsR0FBSSxlQUFlO0FBQUEsUUFDZixRQUFRLFdBQVcsWUFBWTtBQUFBLFFBQy9CLEtBQUs7QUFBQSxVQUNELFVBQVU7QUFBQSxVQUNWLE1BQU07QUFBQSxVQUNOLFlBQVk7QUFBQSxRQUNoQjtBQUFBLE1BQ0osSUFBSSxDQUFDO0FBQUEsTUFDTCxPQUFPO0FBQUEsUUFDSCxTQUFTO0FBQUEsVUFDTDtBQUFBLFVBQ0E7QUFBQSxVQUNBO0FBQUEsVUFDQTtBQUFBLFVBQ0E7QUFBQSxRQUNKO0FBQUEsTUFDSjtBQUFBLE1BQ0EsT0FBTztBQUFBLFFBQ0gsUUFBUSxFQUFFLFFBQVEsWUFBWSxjQUFjLE1BQU0sUUFBUSxNQUFNO0FBQUEsUUFDaEUsWUFBWSxFQUFFLFFBQVEsWUFBWSxjQUFjLE1BQU0sUUFBUSxNQUFNO0FBQUEsUUFDcEUsWUFBWSxFQUFFLFFBQVEsWUFBWSxjQUFjLE1BQU0sUUFBUSxNQUFNO0FBQUEsUUFDcEUsNENBQTRDO0FBQUEsVUFDeEMsUUFBUTtBQUFBLFVBQ1IsY0FBYztBQUFBLFVBQ2QsUUFBUTtBQUFBLFFBQ1o7QUFBQSxNQUNKO0FBQUEsSUFDSjtBQUFBLElBQ0EsT0FBTztBQUFBLE1BQ0gsUUFBUTtBQUFBLE1BQ1IsV0FBVztBQUFBLElBQ2Y7QUFBQSxFQUNKO0FBQ0osQ0FBQzsiLAogICJuYW1lcyI6IFtdCn0K

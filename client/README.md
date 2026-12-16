# Years Apart — Client (React + Vite + Tailwind CSS)

React 19 SPA built with Vite 8 and Tailwind CSS 4 (`@tailwindcss/vite`).

In local development the Vite dev server runs in the `client` container and
proxies `/api`, `/sanctum`, `/auth/*`, `/admin` and `/livewire` to the Laravel
`api` container, so the app always uses relative URLs (no CORS).

`node_modules` lives in a Docker volume (Linux-native binaries), so install
packages through the container. See the [root README](../README.md).

```bash
docker compose run --rm client npm install
docker compose exec client npm install <package>
```

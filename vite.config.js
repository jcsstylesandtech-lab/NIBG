import { defineConfig } from "vite";
import react from "@vitejs/plugin-react";
import tailwindcss from "@tailwindcss/vite";

// Pages use clean addresses (/about, /contact …), so asset paths must be
// absolute. The site lives at the domain root ("/") by default; the GitHub
// Pages copy is built with BASE_PATH=/NIBG/ (see README).
export default defineConfig({
  base: process.env.BASE_PATH || "/",
  plugins: [react(), tailwindcss()],
});

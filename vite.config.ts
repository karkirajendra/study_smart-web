import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import vue from "@vitejs/plugin-vue";
import tailwindcss from "@tailwindcss/vite";
import svgLoader from "vite-svg-loader";
import AutoImport from "unplugin-auto-import/vite";
import Components from "unplugin-vue-components/vite";
import vuetify from "vite-plugin-vuetify";
import { fileURLToPath } from "url";

export default defineConfig({
    plugins: [
        tailwindcss(),
        svgLoader(),
        laravel({
            input: [
                "resources/ts/studysmart.ts",
                "resources/css/app.css",
                "resources/sass/app.scss",
            ],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        vuetify(),
        Components({
            dirs: ["resources/ts/components"],
            dts: true,
        }),
        AutoImport({
            imports: [
                "vue",
                "@vueuse/core",
                "@vueuse/math",
                {
                    "@inertiajs/vue3": ["router", "useForm", "usePage"],
                },
                {
                    "ziggy-js": ["route"],
                },
                {
                    "@unhead/vue": ["useHead"],
                },
            ],
            dirs: ["./resources/ts/composable/**", "./resources/ts/utils/**"],
            dts: true,
            vueTemplate: true,
            ignore: ["useCookie", "useStorage"],
        }),
    ],
    resolve: {
        alias: {
            "@": fileURLToPath(new URL("resources/ts", import.meta.url)),
            "@styles": fileURLToPath(
                new URL("resources/ts/assets/styles", import.meta.url),
            ),
            "@mypr": fileURLToPath(
                new URL("resources/ts/pages/mypr", import.meta.url),
            ),
            "@theme-variables": fileURLToPath(
                new URL(
                    "resources/ts/assets/styles/variables/_template.scss",
                    import.meta.url,
                ),
            ),
        },
    },
    server: {
        host: "consultancy.local",
        port: 5173,
        strictPort: true,
        cors: true,
    },

    build: {
        rollupOptions: {
            onLog(level, log, handler) {
                if (
                    log.message.includes(
                        "contains an annotation that Rollup cannot interpret",
                    )
                ) {
                    return;
                }

                handler(level, log);
            },
        },
    },
});

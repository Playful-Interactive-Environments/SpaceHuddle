import { defineConfig, loadEnv } from 'vite';
import vue from '@vitejs/plugin-vue';
import Components from 'unplugin-vue-components/vite';
import { ElementPlusResolver } from 'unplugin-vue-components/resolvers';
import { fileURLToPath, URL } from 'node:url';

// Tags rendered by vue3-pixi instead of being resolved as Vue components.
const pixiTags = [
  'container',
  'sprite',
  'graphics',
  'animated-sprite',
  'animatedsprite',
  'particle-container',
  'particlecontainer',
  'simple-rope',
  'simplerope',
  'game-object',
  'gameobject',
  'sprite-converter',
  'spriteconverter',
  'particle-player',
  'particleplayer',
];

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), ['VUE_APP_']);
  return {
    base: '/',
    envPrefix: 'VUE_APP_',
    plugins: [
      vue({
        template: {
          compilerOptions: {
            isCustomElement: (tag) => pixiTags.includes(tag.toLowerCase()),
          },
        },
      }),
      // imports only the Element Plus components / directives used in templates
      // (styles come complete from assets/styles/element-plus.scss)
      Components({
        resolvers: [ElementPlusResolver({ importStyle: false })],
        dirs: [],
        dts: false,
      }),
    ],
    resolve: {
      alias: [
        {
          find: '@',
          replacement: fileURLToPath(new URL('./src', import.meta.url)),
        },
        {
          // the active theme's sass variables, e.g. @use "@theme" as *;
          find: /^@theme$/,
          replacement: fileURLToPath(
            new URL(
              `./src/assets/themes/${env.VUE_APP_THEME}.scss`,
              import.meta.url
            )
          ),
        },
        // vue-maplibre-gl 5 imports the type-only package "geojson" at runtime
        {
          find: /^geojson$/,
          replacement: fileURLToPath(
            new URL('./src/utils/shims/geojson.ts', import.meta.url)
          ),
        },
      ],
      extensions: ['.mjs', '.js', '.ts', '.jsx', '.tsx', '.json', '.vue'],
    },
    css: {
      preprocessorOptions: {
        scss: {
          additionalData: `@use "@theme" as *;\n`,
          // bulma 1.0.4 (latest) still uses the old if() function; our own styles
          // do not. Remove once bulma is updated.
          silenceDeprecations: ['if-function'],
        },
      },
    },
    // Modules are loaded lazily; scan all of them at startup so the dev server
    // does not re-bundle dependencies and reload the page while navigating.
    optimizeDeps: {
      entries: ['index.html', 'src/**/*.vue'],
      // vue-three-round-slider is imported as raw .vue source (DriveToLocation);
      // its CommonJS imports are not found by the dep scan and must be prebundled
      include: [
        'vue-three-round-slider > object.assign',
        'vue-three-round-slider > jquery',
        'vue-three-round-slider > round-slider',
      ],
    },
    server: { port: 8080 },
  };
});

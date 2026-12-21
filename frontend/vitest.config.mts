import { defineConfig, mergeConfig } from 'vitest/config';
import viteConfig from './vite.config.mts';

// unit tests: same aliases and plugins as the app (vite.config.mts)
export default defineConfig((configEnv) =>
  mergeConfig(viteConfig(configEnv), {
    test: {
      environment: 'happy-dom',
      include: ['tests/unit/**/*.spec.ts'],
      restoreMocks: true,
    },
  })
);

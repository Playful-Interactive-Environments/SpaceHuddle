import pluginVue from 'eslint-plugin-vue';
import {
  defineConfigWithVueTs,
  vueTsConfigs,
} from '@vue/eslint-config-typescript';
import skipFormatting from '@vue/eslint-config-prettier/skip-formatting';
import prettierRecommended from 'eslint-plugin-prettier/recommended';
import globals from 'globals';

const production = process.env.NODE_ENV === 'production';

export default defineConfigWithVueTs(
  { ignores: ['dist/**', 'node_modules/**', 'public/**'] },
  pluginVue.configs['flat/essential'],
  vueTsConfigs.recommended,
  skipFormatting,
  prettierRecommended,
  {
    languageOptions: {
      ecmaVersion: 'latest',
      globals: { ...globals.browser, ...globals.node },
    },
    rules: {
      'no-console': production ? 'warn' : 'off',
      'no-debugger': production ? 'warn' : 'off',
      // formatting comes from .prettierrc; only warn, like before
      'prettier/prettier': 'warn',
      // rules that are new in typescript-eslint 8 and would flag existing code;
      // kept as warnings so they can be cleaned up step by step
      '@typescript-eslint/no-unused-expressions': 'warn',
      '@typescript-eslint/no-unsafe-function-type': 'warn',
      '@typescript-eslint/no-empty-object-type': 'warn',
      '@typescript-eslint/no-require-imports': 'warn',
      'vue/multi-word-component-names': 'off',
      // as in typescript-eslint 5: unused catch variables are fine
      '@typescript-eslint/no-unused-vars': ['error', { caughtErrors: 'none' }],
    },
  }
);

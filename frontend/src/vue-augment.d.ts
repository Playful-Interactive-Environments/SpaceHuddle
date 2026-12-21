/*
 * vue-i18n and vue-router extend ComponentCustomProperties via `declare module 'vue'`.
 * The class components (vue-class-component) are typed via ComponentPublicInstance
 * from '@vue/runtime-core', which does not see these extensions. This bridge passes
 * them on, so $t, $i18n, $router and $route are known in templates and classes.
 */
import type { ComponentCustomProperties as VueComponentCustomProperties } from 'vue';

declare module '@vue/runtime-core' {
  // empty on purpose: declaration merging passes the members on
  // eslint-disable-next-line @typescript-eslint/no-empty-object-type
  interface ComponentCustomProperties extends VueComponentCustomProperties {}
}

if (!Object.hasOwn) {
  Object.hasOwn = (obj, prop) =>
    Object.prototype.hasOwnProperty.call(obj, prop);
}

// must be the first import: hides third-party warnings written while the packages are loaded
import '@/utils/consoleFilter';
import { createApp } from 'vue';
import VueCookies from 'vue3-cookies';
import setViewportVariables from '@/vunit';
import App from './App.vue';
import router from './router';
import { Emitter, EventType } from 'mitt';
import eventBus from '@/utils/eventBus';
import VueObserveVisibility from 'vue3-observe-visibility2';
import * as i18n from '@/i18n';
import * as authService from '@/services/auth-service';

import '@/assets/styles/global.scss';
import '@/assets/styles/element-plus.scss';

import { library } from '@fortawesome/fontawesome-svg-core';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
// only the Font Awesome icons the app references (see scripts/gen-icons.mjs)
import { regularIcons, solidIcons } from '@/assets/icons/fontawesome-used';
// internal icons
import { fac } from '@/assets/icons/fac';

library.add(...solidIcons, ...regularIcons);
library.add(fac);

/* eslint-disable @typescript-eslint/no-explicit-any*/

declare module '@vue/runtime-core' {
  interface ComponentCustomProperties {
    eventBus: Emitter<Record<EventType, unknown>>;
  }
}

const app = createApp(App);
app.component('font-awesome-icon', FontAwesomeIcon);
app.use(router);
app.use(VueCookies as any, {
  expireTimes: '356d',
  secure: true,
  sameSite: 'Strict', // "Lax"
});
app.config.globalProperties.eventBus = eventBus;
app.use(VueObserveVisibility);
app.use(i18n.customI18n(authService.getLocale()));

app.mount('#app');

setViewportVariables();
window.history.scrollRestoration = 'manual';

export default app;

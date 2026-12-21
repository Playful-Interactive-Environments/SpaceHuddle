import { createRouter, createWebHistory, RouteRecordRaw } from 'vue-router';
import { getRoutes } from '@/modules';

const ParticipantJoin = () => import('@/views/participant/ParticipantJoin.vue');
const ParticipantOverview = () =>
  import('@/views/participant/ParticipantOverview.vue');
const Home = () => import('@/views/shared/Home.vue');
const ModeratorLogin = () =>
  import('@/views/moderator/User/ModeratorLogin.vue');
const ModeratorRegister = () =>
  import('@/views/moderator/User/ModeratorRegister.vue');
const ModeratorSessionDetails = () =>
  import('@/views/moderator/ModeratorSessionDetails.vue');
const ModeratorTopicDetails = () =>
  import('@/views/moderator/ModeratorTopicDetails.vue');
const ModeratorSessionOverview = () =>
  import('@/views/moderator/ModeratorSessionOverview.vue');
const ModeratorProfile = () =>
  import('@/views/moderator/User/ModeratorProfile.vue');
const ConfirmEmail = () => import('@/views/moderator/User/ConfirmEmail.vue');
const ChangePassword = () =>
  import('@/views/moderator/User/ChangePassword.vue');
const ForgetPassword = () =>
  import('@/views/moderator/User/ForgetPassword.vue');
const ResetPassword = () => import('@/views/moderator/User/ResetPassword.vue');
const UserList = () => import('@/views/moderator/Admin/UserList.vue');
const NotFound = () => import('@/views/shared/NotFound.vue');
const PublicScreen = () => import('@/views/PublicScreen.vue');
const ParticipantModuleContent = () =>
  import('@/views/participant/ParticipantModuleContent.vue');
const Imprint = () => import('@/views/shared/Imprint.vue');

import {
  getUserRole,
  isAuthenticated,
  isParticipant,
  isUser,
  removeAccessToken,
} from '@/services/auth-service';
import { activeI18n } from '@/i18n';
import { ElMessage } from 'element-plus';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { useI18n } from 'vue-i18n';
import { RouteName } from '@/types/enum/RouteName';
import { UserRoleType } from '@/types/enum/UserRoleType';

/* eslint-disable @typescript-eslint/no-explicit-any*/

const routes: Array<RouteRecordRaw> = [
  {
    path: '/',
    name: 'home',
    component: Home,
  },
  {
    path: '/imprint',
    name: 'imprint',
    component: Imprint,
  },
  {
    path: '/login',
    name: 'moderator-login',
    component: ModeratorLogin,
  },
  {
    path: '/register',
    name: 'moderator-register',
    component: ModeratorRegister,
  },
  {
    path: '/reset-password/',
    name: 'moderator-reset-password',
    component: ResetPassword,
  },
  {
    path: '/confirm-email/:token',
    name: 'moderator-confirm',
    component: ConfirmEmail,
    props: (route) => ({
      token: route.params.token,
    }),
  },
  {
    path: '/forget-password/:token',
    name: 'moderator-forget-password',
    component: ForgetPassword,
    props: (route) => ({
      token: route.params.token,
    }),
  },
  {
    path: '/invite/:token',
    name: 'moderator-invite',
    component: ForgetPassword,
    props: (route) => ({
      token: route.params.token,
      invitation: true,
    }),
  },
  {
    path: '/profile',
    name: 'moderator-profile',
    component: ModeratorProfile,
    meta: {
      requiresAuth: true,
      requiresUser: true,
    },
  },
  {
    path: '/change-password',
    name: 'moderator-change-password',
    component: ChangePassword,
    meta: {
      requiresAuth: true,
      requiresUser: true,
    },
  },
  {
    path: '/sessions',
    name: RouteName.MODERATOR_SESSION_OVERVIEW,
    component: ModeratorSessionOverview,
    meta: {
      requiresAuth: true,
      requiresUser: true,
    },
  },
  {
    path: '/session/:sessionId',
    name: 'moderator-session-details',
    component: ModeratorSessionDetails,
    props: (route) => ({ sessionId: route.params.sessionId }),
    meta: {
      requiresAuth: true,
      requiresUser: true,
    },
  },
  {
    path: '/topic/:sessionId/:topicId/:taskId?',
    name: 'moderator-topic-details',
    component: ModeratorTopicDetails,
    props: (route) => ({
      sessionId: route.params.sessionId,
      topicId: route.params.topicId,
      taskId: route.params.taskId,
    }),
    meta: {
      requiresAuth: true,
      requiresUser: true,
    },
  },
  {
    path: '/join/:connectionKey?',
    name: 'participant-join',
    component: ParticipantJoin,
    props: (route) => ({
      connectionKey: route.params.connectionKey,
    }),
  },
  {
    path: '/overview',
    name: RouteName.PARTICIPANT_OVERVIEW,
    component: ParticipantOverview,
    meta: {
      requiresAuth: true,
      requiresParticipant: true,
    },
  },
  {
    path: '/participant-module-content/:taskId',
    name: 'participant-module-content',
    component: ParticipantModuleContent,
    props: (route) => ({
      taskId: route.params.taskId,
    }),
    meta: {
      requiresAuth: true,
      requiresParticipant: true,
    },
  },
  {
    path: '/public-screen/:sessionId/:authHeaderTyp?',
    name: RouteName.PUBLIC_SCREEN,
    component: PublicScreen,
    meta: {
      requiresAuth: false,
    },
    props: (route) => ({
      sessionId: route.params.sessionId,
      authHeaderTyp: route.params.authHeaderTyp
        ? route.params.authHeaderTyp === 'everyone'
          ? EndpointAuthorisationType.UNAUTHORISED
          : route.params.authHeaderTyp
        : EndpointAuthorisationType.MODERATOR,
    }),
  },
  {
    path: '/user-list',
    name: 'user-list',
    component: UserList,
    meta: {
      requiresAuth: true,
      requiresUser: true,
      requiresAdmin: true,
    },
  },
  {
    path: '/:catchAll(.*)',
    component: NotFound,
  },
];

let allRoutesLoaded = false;

getRoutes().then((moduleRoutes) => {
  moduleRoutes.forEach((item) => {
    router.addRoute(item);
  });
  allRoutesLoaded = true;
});

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: routes,
  /*scrollBehavior(to, from, savedPosition): Promise<any | false | void> {
    return new Promise((resolve) => {
      setTimeout(() => {
        if (savedPosition) {
          resolve(savedPosition);
        } else {
          resolve({ x: 0, y: 0 });
        }
      }, 100);
    });
  },*/
});

router.beforeEach(async (to) => {
  if (!allRoutesLoaded) {
    // module routes are added asynchronously: retry once they may be there
    await new Promise((resolve) => setTimeout(resolve, 200));
    return { path: to.path, query: to.query };
  }
  if (to.query.locale) {
    const locale = to.query.locale as string;
    const i18n = useI18n();
    if (i18n.availableLocales.includes(locale)) {
      i18n.locale.value = locale;
    }
  }

  const requiresAuth = to.matched.some((record) => record.meta.requiresAuth);
  const requiresUser = to.matched.some((record) => record.meta.requiresUser);
  const requiresParticipant = to.matched.some(
    (record) => record.meta.requiresParticipant
  );
  const requiresAdmin = to.matched.some((record) => record.meta.requiresAdmin);
  const role = getUserRole();

  if (
    (requiresAuth && !isAuthenticated()) ||
    (requiresUser && !isUser()) ||
    (requiresParticipant && !isParticipant()) ||
    (requiresAdmin && role !== UserRoleType.ADMIN)
  ) {
    let errorMessage = 'authorisationExpired';
    if (isAuthenticated()) errorMessage = 'incorrectAuthorisationType';
    ElMessage({
      message: (activeI18n?.global as any).t(`error.route.${errorMessage}`),
      type: 'error',
      showClose: true,
    });
    removeAccessToken();
    return { name: 'home' };
  }
  return true;
});

export default router;

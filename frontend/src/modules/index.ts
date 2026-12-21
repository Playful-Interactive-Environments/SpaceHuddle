import { defineAsyncComponent } from 'vue';
import config from './config.json';
import ModuleComponentType from '@/modules/ModuleComponentType';
import { RouteRecordRaw } from 'vue-router';
import TaskType from '@/types/enum/TaskType';
import { ModuleType } from '@/types/enum/ModuleType';
import { until } from '@/utils/wait';

// Vite can only resolve dynamic imports with nested variable paths via import.meta.glob.
const moduleFiles = import.meta.glob(['./**/*.vue', './**/locales/**/*.json']);
// eslint-disable-next-line @typescript-eslint/no-explicit-any
const loadModuleFile = (path: string): Promise<any> => {
  const loader = moduleFiles[`./${path}`];
  return loader
    ? loader()
    : Promise.reject(new Error(`module file not found: ${path}`));
};

/* eslint-disable @typescript-eslint/no-explicit-any*/

const defaultModuleName = 'default';

const hiddenModuleList = JSON.parse(import.meta.env.VUE_APP_HIDDEN_MODULES);

const isObject = (item) => {
  return item && typeof item === 'object' && !Array.isArray(item);
};

const mergeDeep = (target, ...sources) => {
  if (!sources.length) return target;
  const source = sources.shift();

  if (isObject(target) && isObject(source)) {
    for (const key in source) {
      if (isObject(source[key])) {
        if (!target[key])
          Object.assign(target, {
            [key]: {},
          });
        mergeDeep(target[key], source[key]);
      } else {
        Object.assign(target, {
          [key]: source[key],
        });
      }
    }
  }
  return mergeDeep(target, ...sources);
};

const readConfig = async (): Promise<any> => {
  let jsonResult: any = config;
  const configPath = import.meta.env.VUE_APP_MODULE_CONFIG_PATH;
  if (configPath) {
    try {
      const serverConfig = await fetch(configPath).then((res) => res.json());
      jsonResult = mergeDeep({}, config, serverConfig);
    } catch (error) {
      // without the server config the bundled config is used, so the app still starts
      console.error('module config could not be loaded', configPath, error);
    }
  }

  return jsonResult;
};

interface ModuleConfigItem {
  publicScreen?: string;
  participant?: string;
  moderatorContent?: string;
  locales?: string;
  icon?: string;
  iconPrefix?: string;
  type?: string;
  input?: string;
  syncPublicParticipant?: boolean;
  finishManuel?: boolean;
  path: string;
  parameter?: string;
}

let moduleConfig: any = config;
let moduleConfigLoaded = false;
readConfig().then((config) => {
  moduleConfig = config;
  moduleConfigLoaded = true;
});

export const getAsyncTaskParameter = async (
  taskType: string | null = null
): Promise<any> => {
  await until(() => moduleConfigLoaded);
  if (taskType) {
    const module = moduleConfig[taskType];
    if (module && module.settings && module.settings.parameter) {
      return defineAsyncComponent(() =>
        loadModuleFile(
          `${module.settings.path}/${module.settings.parameter}.vue`
        )
      );
    }
  }
  return null;
};

export const getEmptyComponent = (): any => {
  return defineAsyncComponent(() => loadModuleFile(`empty.vue`));
};

export const getAsyncDefaultModule = async (
  componentType: string
): Promise<any> => {
  await until(() => moduleConfigLoaded);
  const module = moduleConfig.none as any;
  if (module[componentType]) {
    return defineAsyncComponent(() =>
      loadModuleFile(`${module.path}/${module[componentType]}.vue`)
    );
  }
  return null;
};

export const getAsyncModule = async (
  componentType: string,
  taskType: string | null = null,
  moduleName: string | string[] = defaultModuleName,
  useAddOns = true
): Promise<any> => {
  await until(() => moduleConfigLoaded);
  if (taskType) {
    const moduleList = Array.isArray(moduleName) ? moduleName : [moduleName];
    if (moduleList.length > 0) {
      const modules: { order: number; module: any }[] = [];
      let moduleIndex = 0;
      let fallback = defaultModuleName;
      while (moduleIndex < moduleList.length) {
        const module = moduleConfig[taskType]?.[moduleList[moduleIndex]];
        moduleIndex++;
        // modules which no longer exist in the frontend (old data, e.g. card_shuffle_animation) are skipped
        if (!module) continue;
        if (module.fallback) fallback = module.fallback;
        if (module[componentType] && (useAddOns || module.type !== 'addOn'))
          modules.push({
            order:
              module.type == 'addOn'
                ? 1
                : !module.path.endsWith(defaultModuleName)
                  ? 2
                  : 3,
            module: module,
          });
      }
      if (modules.length > 0) {
        const module = modules.sort((a, b) => a.order - b.order)[0].module;
        return defineAsyncComponent(() =>
          loadModuleFile(`${module.path}/${module[componentType]}.vue`)
        );
      } else if (moduleName != defaultModuleName) {
        return await getAsyncModule(componentType, taskType, fallback);
      }
    }
  }
  return await getAsyncDefaultModule(componentType);
};

const getDefaultModule = async (componentType: string): Promise<any> => {
  await until(() => moduleConfigLoaded);
  const module = moduleConfig.none as any;
  if (module[componentType]) {
    let vue: any;
    await loadModuleFile(`${module.path}/${module[componentType]}.vue`).then(
      (value) => {
        vue = value.default;
      }
    );
    return vue;
  }
  return null;
};

const getModule = async (
  componentType: string,
  taskType: string | null = null,
  moduleName = defaultModuleName
): Promise<any> => {
  await until(() => moduleConfigLoaded);
  if (taskType) {
    const module = moduleConfig[taskType]?.[moduleName];
    if (module && module[componentType]) {
      let vue: any;
      await loadModuleFile(`${module.path}/${module[componentType]}.vue`).then(
        (value) => {
          vue = value.default;
        }
      );
      return vue;
    } else if (moduleName != defaultModuleName) {
      return await getModule(
        componentType,
        taskType,
        getFallback(taskType, moduleName)
      );
    }
  }
  return await getDefaultModule(componentType);
};

const getFallback = (
  taskType: string | null = null,
  moduleName = defaultModuleName
): string => {
  if (taskType) {
    const module = moduleConfig[taskType]?.[moduleName];
    return module && module.fallback && module.fallback !== moduleName
      ? module.fallback.toString()
      : defaultModuleName;
  }
  return defaultModuleName;
};

export const getModuleConfig = async (
  componentType: string,
  taskType: string | null = null,
  moduleName = defaultModuleName,
  includeFallback = true
): Promise<any> => {
  await until(() => moduleConfigLoaded);
  if (taskType) {
    const module = moduleConfig[taskType]?.[moduleName];
    // modules which no longer exist in the frontend (old data) use the fallback
    if (module && Object.hasOwn(module, componentType)) {
      return module[componentType];
    } else if (moduleName != defaultModuleName && includeFallback) {
      return getModuleConfig(
        componentType,
        taskType,
        getFallback(taskType, moduleName)
      );
    }
  }
  return null;
};

export const getModuleConfigWithoutWait = (
  componentType: string,
  taskType: string | null = null,
  moduleName = defaultModuleName,
  includeFallback = true
): any => {
  if (taskType) {
    const module = moduleConfig[taskType]?.[moduleName];
    // modules which no longer exist in the frontend (old data) use the fallback
    if (module && Object.hasOwn(module, componentType)) {
      return module[componentType];
    } else if (moduleName != defaultModuleName && includeFallback) {
      return getModuleConfigWithoutWait(
        componentType,
        taskType,
        getFallback(taskType, moduleName)
      );
    }
  }
  return null;
};

export const hasModule = async (
  componentType: string,
  taskType: string | null = null,
  moduleName = defaultModuleName,
  includeFallback = true
): Promise<boolean> => {
  return getModuleConfig(
    componentType,
    taskType,
    moduleName,
    includeFallback
  ).then((result) => !!result);
};

export const getLocales = async (locale = 'en'): Promise<any> => {
  await until(() => moduleConfigLoaded);
  const locales: any = {};
  for (const taskKey in moduleConfig) {
    if (taskKey != 'none') {
      locales[taskKey] = {};
      const taskType = moduleConfig[taskKey];
      for (const moduleKey in taskType) {
        const module = moduleConfig[taskKey][moduleKey];
        if (module.locales && module.locales.includes(locale)) {
          await loadModuleFile(`${module.path}/locales/${locale}.json`).then(
            (value) => {
              locales[taskKey][moduleKey] = value.default;
            }
          );
          if (module.sub_locales) {
            const list = module.sub_locales
              .split(',')
              .map((item) => item.trim());
            for (const item of list) {
              if (item.length > 0) {
                await loadModuleFile(
                  `${module.path}/locales/${item}/${locale}.json`
                ).then((value) => {
                  locales[taskKey][moduleKey][item] = value.default;
                });
              }
            }
          }
        }
      }
    } else {
      const module = moduleConfig[taskKey];
      if (module.locales && module.locales.includes(locale)) {
        await loadModuleFile(`none/locales/${locale}.json`).then((value) => {
          locales[taskKey] = value.default;
        });
      }
    }
  }
  return locales;
};

export const getEnumLocales = async (locale = 'en'): Promise<any> => {
  await until(() => moduleConfigLoaded);
  let locales: any = {};
  await loadModuleFile(`locales/${locale}.json`)
    .then((value) => {
      locales = value.default;
    })
    .catch(() => {
      locales = {};
    });
  return locales;
};

export const getRoutes = async (): Promise<Array<RouteRecordRaw>> => {
  await until(() => moduleConfigLoaded);
  const routes: Array<RouteRecordRaw> = [];
  let taskKey: string;
  let moduleKey: string;
  for (taskKey in moduleConfig) {
    if (taskKey != 'none') {
      const taskType = moduleConfig[taskKey];
      for (moduleKey in taskType) {
        // loaded lazily on first navigation instead of loading every module at startup
        const task = taskKey;
        const name = moduleKey;
        routes.push(
          getRouteItem(task, name, () =>
            getModule(ModuleComponentType.PARTICIPANT, task, name)
          )
        );
      }
    } else {
      routes.push(
        getRouteItem(taskKey, defaultModuleName, () =>
          getDefaultModule(ModuleComponentType.PARTICIPANT)
        )
      );
    }
  }
  return routes;
};

const getRouteItem = (
  taskType: string,
  moduleName: string,
  loadComponent: () => Promise<any>
): RouteRecordRaw => {
  return {
    path: `/task/${taskType}/${moduleName}/:taskId`,
    name: `participant-${taskType}-${moduleName}`,
    component: loadComponent,
    meta: {
      requiresAuth: true,
      requiresParticipant: true,
    },
    props: (route) => ({ taskId: route.params.taskId }),
  };
};

export class ModuleTask {
  taskType: string;
  moduleName: string;

  constructor(taskType: string, moduleName: string) {
    this.taskType = taskType;
    this.moduleName = moduleName;
  }

  get key(): string {
    return `${this.taskType}-${this.moduleName}`;
  }

  static createEmpty(): ModuleTask {
    return new ModuleTask('', '');
  }

  eq(value: ModuleTask): boolean {
    const taskTypeEq =
      value.taskType && this.taskType
        ? value.taskType.toUpperCase() === this.taskType.toUpperCase()
        : value.taskType === this.taskType;
    const moduleNameEq =
      value.moduleName && this.moduleName
        ? value.moduleName.toUpperCase() === this.moduleName.toUpperCase()
        : value.moduleName === this.moduleName;
    return taskTypeEq && moduleNameEq;
  }

  like(taskType: string | undefined, moduleName: string): boolean {
    if (taskType)
      return (
        taskType.toUpperCase() === this.taskType.toUpperCase() &&
        moduleName.toUpperCase() === this.moduleName.toUpperCase()
      );
    return false;
  }
}

export const getModulesForTaskType = async (
  // TaskType values or keys, case-insensitive
  taskTypes: string[],
  moduleType: string = ModuleType.MAIN
): Promise<ModuleTask[]> => {
  await until(() => moduleConfigLoaded);
  const modules: {
    taskType: string;
    moduleName: string;
    module: ModuleConfigItem;
  }[] = [];
  for (const taskType of taskTypes) {
    const taskTypeName = TaskType[taskType.toUpperCase()];
    for (const moduleName in moduleConfig[taskTypeName]) {
      const moduleParameter = moduleConfig[taskTypeName][moduleName];
      const usable =
        !!moduleParameter &&
        (!Object.hasOwn(moduleParameter, 'usable') || moduleParameter.usable);
      const searchName = `${taskType.toLowerCase()}:${moduleName}`;
      const active = !hiddenModuleList.includes(searchName);
      if (usable && active) {
        modules.push({
          taskType: taskType,
          moduleName: moduleName,
          module: moduleParameter,
        });
      }
    }
  }
  return modules
    .filter((obj) => obj.module.type && obj.module.type === moduleType)
    .map((obj) => new ModuleTask(obj.taskType, obj.moduleName));
};

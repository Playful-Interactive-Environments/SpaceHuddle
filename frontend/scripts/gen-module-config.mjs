// Generates src/modules/config.json from the module folder structure
// (platform-independent replacement for src/modules/config.bat).
import fs from 'node:fs';
import path from 'node:path';

const modulesDir = path.resolve('src/modules');
const VIS_MASTER_TASKS = [
  'brainstorming',
  'information',
  'selection',
  'categorisation',
  'voting',
];
const COMPONENTS = {
  publicScreen: 'PublicScreen',
  participant: 'Participant',
  participantFinished: 'ParticipantFinished',
  moderatorContent: 'ModeratorContent',
  moderatorConfig: 'ModeratorConfig',
  moduleStatistic: 'ModuleStatistic',
};

const exists = (...p) => fs.existsSync(path.join(...p));
const subDirs = (dir) =>
  fs
    .readdirSync(dir, { withFileTypes: true })
    .filter((e) => e.isDirectory())
    .map((e) => e.name)
    .sort();
const localeList = (dir) =>
  fs
    .readdirSync(dir)
    .filter((f) => f.endsWith('.json'))
    .sort()
    .map((f) => `${f.slice(0, 2)},`)
    .join('');

function moduleConfig(moduleDir, dictPath) {
  const result = {};
  for (const [key, file] of Object.entries(COMPONENTS)) {
    if (exists(moduleDir, 'output', `${file}.vue`)) result[key] = `output/${file}`;
  }
  const localesDir = path.join(moduleDir, 'locales');
  if (exists(localesDir)) {
    result.locales = localeList(localesDir);
    const sub = subDirs(localesDir);
    if (sub.length) result.sub_locales = sub.map((s) => `${s},`).join('');
  }
  if (exists(moduleDir, 'config.json')) {
    Object.assign(
      result,
      JSON.parse(fs.readFileSync(path.join(moduleDir, 'config.json'), 'utf8'))
    );
  }
  result.path = dictPath;
  return result;
}

function settingsConfig(taskDir, task) {
  const settingsDir = path.join(taskDir, 'settings');
  const result = {};
  if (exists(settingsDir, 'TaskParameter.vue')) result.parameter = 'TaskParameter';
  if (exists(settingsDir, 'locales')) {
    result.locales = localeList(path.join(settingsDir, 'locales'));
  }
  result.path = `${task}/settings`;
  return result;
}

const config = {};
for (const task of subDirs(modulesDir)) {
  if (task === 'locales') continue;
  const taskDir = path.join(modulesDir, task);
  let entry = {};
  if (task === 'none') {
    entry = moduleConfig(taskDir, 'none');
  } else {
    if (
      VIS_MASTER_TASKS.includes(task) &&
      exists(modulesDir, 'common', 'visualisation_master')
    ) {
      entry.visualisation_master = moduleConfig(
        path.join(modulesDir, 'common', 'visualisation_master'),
        'common/visualisation_master'
      );
    }
    for (const module of subDirs(taskDir)) {
      if (module === 'settings' || module === 'output') continue;
      entry[module] = moduleConfig(
        path.join(taskDir, module),
        `${task}/${module}`
      );
    }
  }
  if (exists(taskDir, 'settings')) entry.settings = settingsConfig(taskDir, task);
  config[task] = entry;
}

const target = path.join(modulesDir, 'config.json');
const json = JSON.stringify(config, null, 2) + '\n';
if (process.argv.includes('--check')) {
  const current = JSON.parse(fs.readFileSync(target, 'utf8'));
  const same = JSON.stringify(sortKeys(current)) === JSON.stringify(sortKeys(config));
  console.log(same ? 'config.json is up to date' : 'config.json differs');
  process.exit(same ? 0 : 1);
}
// only write on changes: a rewrite makes a running dev server reload the page
const previous = fs.existsSync(target) ? fs.readFileSync(target, 'utf8') : '';
if (previous.replace(/\r\n/g, '\n') === json) {
  console.log(`${path.relative(process.cwd(), target)} is up to date`);
} else {
  fs.writeFileSync(target, json);
  console.log(`written ${path.relative(process.cwd(), target)}`);
}

function sortKeys(value) {
  if (!value || typeof value !== 'object' || Array.isArray(value)) return value;
  return Object.fromEntries(
    Object.keys(value)
      .sort()
      .map((k) => [k, sortKeys(value[k])])
  );
}

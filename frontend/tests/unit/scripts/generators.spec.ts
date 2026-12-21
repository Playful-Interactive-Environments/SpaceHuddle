import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { beforeAll, describe, expect, it } from 'vitest';

/* eslint-disable @typescript-eslint/no-explicit-any*/

const root = path.resolve(__dirname, '../../..');
const runScript = (script: string, ...args: string[]): string =>
  execFileSync(process.execPath, [`scripts/${script}`, ...args], {
    cwd: root,
    encoding: 'utf8',
  });

const walk = (dir: string): string[] =>
  fs.readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) return walk(full);
    return /\.(vue|ts)$/.test(entry.name) ? [full] : [];
  });

describe('gen-module-config', () => {
  it('config.json matches the module folders', () => {
    // exit code 1 (exception) if the file is outdated: run npm run gen:modules
    expect(runScript('gen-module-config.mjs', '--check')).toContain(
      'up to date'
    );
  });

  it('all components listed in config.json exist', () => {
    const config = JSON.parse(
      fs.readFileSync(path.join(root, 'src/modules/config.json'), 'utf8')
    );
    const missing: string[] = [];
    const check = (entry: any): void => {
      if (!entry || typeof entry !== 'object') return;
      if (typeof entry.path === 'string') {
        for (const key of [
          'publicScreen',
          'participant',
          'participantFinished',
          'moderatorContent',
          'moderatorConfig',
          'moduleStatistic',
        ]) {
          if (!entry[key]) continue;
          const file = path.join(
            root,
            'src/modules',
            entry.path,
            `${entry[key]}.vue`
          );
          if (!fs.existsSync(file)) missing.push(`${entry.path}/${entry[key]}`);
        }
      }
      for (const value of Object.values(entry)) check(value);
    };
    check(config);
    expect(missing).toEqual([]);
  });
});

describe('gen-icons', () => {
  let solid: Set<string>;
  let regular: Set<string>;
  let custom: Set<string>;

  // icon names and aliases of the generated subset
  const names = (icons: any[]): Set<string> => {
    const result = new Set<string>();
    for (const icon of icons) {
      result.add(icon.iconName);
      for (const alias of icon.icon[2] ?? [])
        if (typeof alias === 'string') result.add(alias);
    }
    return result;
  };

  beforeAll(async () => {
    runScript('gen-icons.mjs');
    const used = await import('@/assets/icons/fontawesome-used');
    solid = names(used.solidIcons);
    regular = names(used.regularIcons);
    const { fac } = await import('@/assets/icons/fac');
    custom = names(Object.values(fac));
  });

  it('contains every icon written as [prefix, name] in the code', () => {
    const missing: string[] = [];
    for (const file of walk(path.join(root, 'src'))) {
      const text = fs.readFileSync(file, 'utf8');
      for (const match of text.matchAll(
        /\[\s*'(fas|far)',\s*'([a-z0-9-]+)'\s*\]/g
      )) {
        const [, prefix, name] = match;
        if (!(prefix === 'fas' ? solid : regular).has(name))
          missing.push(`${prefix} ${name} (${path.relative(root, file)})`);
      }
    }
    expect(missing).toEqual([]);
  });

  it('contains the icons of the module configs', () => {
    const missing: string[] = [];
    const modulesDir = path.join(root, 'src/modules');
    for (const task of fs.readdirSync(modulesDir)) {
      const taskDir = path.join(modulesDir, task);
      if (!fs.statSync(taskDir).isDirectory()) continue;
      for (const module of fs.readdirSync(taskDir)) {
        const file = path.join(taskDir, module, 'config.json');
        if (!fs.existsSync(file)) continue;
        const { icon, iconPrefix } = JSON.parse(fs.readFileSync(file, 'utf8'));
        const icons = { fas: solid, far: regular, fac: custom }[
          (iconPrefix ?? 'fas') as 'fas' | 'far' | 'fac'
        ];
        if (icon && !icons?.has(icon))
          missing.push(`${task}/${module}: ${iconPrefix ?? 'fas'} ${icon}`);
      }
    }
    expect(missing).toEqual([]);
  });

  const avatarFile = path.join(
    root,
    '../api/src/Domain/Participant/Type/AvatarSymbol.php'
  );
  it.skipIf(!fs.existsSync(avatarFile))(
    'contains all avatar symbols of the backend',
    () => {
      const symbols = [
        ...fs
          .readFileSync(avatarFile, 'utf8')
          .matchAll(/public const \w+ = "([a-z0-9-]+)";/g),
      ].map((match) => match[1]);
      expect(symbols.length).toBeGreaterThan(50);
      expect(symbols.filter((symbol) => !solid.has(symbol))).toEqual([]);
    }
  );
});

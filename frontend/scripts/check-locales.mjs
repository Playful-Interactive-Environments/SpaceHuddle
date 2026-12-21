// Lists keys that exist in a de.json but are missing in the en.json next to it.
import fs from 'node:fs';
import path from 'node:path';

const flat = (o, pre = '') =>
  Object.entries(o).reduce((r, [k, v]) => {
    const key = pre ? `${pre}.${k}` : k;
    return v && typeof v === 'object' ? { ...r, ...flat(v, key) } : { ...r, [key]: v };
  }, {});
const walk = (dir) =>
  fs.readdirSync(dir, { withFileTypes: true }).flatMap((e) => {
    const p = path.join(dir, e.name);
    return e.isDirectory() ? walk(p) : e.name === 'de.json' ? [p] : [];
  });

let missing = 0;
for (const de of walk('src')) {
  const en = de.replace(/de\.json$/, 'en.json');
  if (!fs.existsSync(en)) {
    console.log(`no en.json: ${de}`);
    missing++;
    continue;
  }
  const enKeys = flat(JSON.parse(fs.readFileSync(en, 'utf8')));
  for (const key of Object.keys(flat(JSON.parse(fs.readFileSync(de, 'utf8'))))) {
    if (!(key in enKeys)) {
      console.log(`${en}: ${key}`);
      missing++;
    }
  }
}
console.log(`${missing} missing translation(s)`);
process.exit(missing ? 1 : 0);

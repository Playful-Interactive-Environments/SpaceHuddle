/* eslint-disable @typescript-eslint/no-explicit-any*/

/*
 * Hides known deprecation warnings of third-party packages that cannot be fixed in this project
 * (pixi-filters 5 still uses APIs that PixiJS 7 marks as deprecated).
 *
 * This module has to be imported before any other module in main.ts: the warnings are written
 * while the packages are loaded.
 */

const IGNORED_PIXI_DEPRECATIONS = [
  'settings.FILTER_RESOLUTION is deprecated',
  'utils.rgb2hex is deprecated',
  'utils.hex2rgb is deprecated',
];

const groupCollapsed = console.groupCollapsed.bind(console);
const groupEnd = console.groupEnd.bind(console);
const warn = console.warn.bind(console);

// PixiJS writes a deprecation as groupCollapsed(message) + warn(stack) + groupEnd()
let suppressGroup = false;

const isIgnoredDeprecation = (data: any[]): boolean => {
  const text = data.filter((item) => typeof item === 'string').join(' ');
  return (
    text.includes('PixiJS Deprecation Warning') &&
    IGNORED_PIXI_DEPRECATIONS.some((warning) => text.includes(warning))
  );
};

console.groupCollapsed = (...data: any[]): void => {
  if (isIgnoredDeprecation(data)) {
    suppressGroup = true;
    return;
  }
  groupCollapsed(...data);
};

console.warn = (...data: any[]): void => {
  if (suppressGroup || isIgnoredDeprecation(data)) return;
  warn(...data);
};

console.groupEnd = (): void => {
  if (suppressGroup) {
    suppressGroup = false;
    return;
  }
  groupEnd();
};

export {};

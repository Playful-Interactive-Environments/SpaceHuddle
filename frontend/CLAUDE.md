# Frontend – Coding Guidelines

Vue 3 + Vite + TypeScript, class components (vue-class-component / vue-property-decorator),
Element Plus + Bulma, vue-i18n, SCSS, Pixi (vue3-pixi) and matter-js for the games, ESLint +
Prettier. The general guidelines of `../CLAUDE.md` (English only, secret files, immediate
feedback, no commits) apply here as well. Design system: `docs/design-system.md`.

The app has three audiences with different devices: **moderators** (desktop, laptop),
**participants** (mostly phones, also tablets) and the **public screen** (projector or large
screen, no interaction).

## Configuration (.env)

- Files: `.env.example` (template, in git), `.env` / `.env.local` (`npm run dev`),
  `.env.production` (`npm run build`). Never read or edit them except `.env.example`.
- Variables have the prefix `VUE_APP_` (`envPrefix` in `vite.config.mts`); only those reach the
  browser and are therefore **public**. Secret keys never belong in the frontend.
- Everything that can differ between installations (API path, theme, title, hidden modules,
  tile server, feature switches) is an env variable. Add new variables to `.env.example`
  (comment + default) and read them through `src/utils/env.ts` (`getString`, which also
  allows overriding at runtime via `public/assets/config.json`) or one typed getter, with a
  default. Do not scatter `import.meta.env.X` / `JSON.parse(import.meta.env.X)` over
  components; when touching such a place, move it into `utils/env.ts`.

## Packages

- Used: vue, vite, vue-class-component, vue-property-decorator, vue-router, vue-i18n,
  element-plus (on demand via unplugin-vue-components), bulma, sass, Font Awesome, chart.js,
  pixi.js 7 / vue3-pixi, matter-js, maplibre, axios, mitt, vitest.
- **No Tailwind.** Install new packages only after asking; prefer what is already there.
- Never edit generated files by hand: `src/modules/config.json` (`npm run gen:modules`) and
  `src/assets/icons/fontawesome-used.ts` (`npm run gen:icons`). Both run before dev/build.

## Vue files

- Structure:
  ```vue
  <template></template>
  <script lang="ts"></script>
  <style lang="scss" scoped></style>
  ```
  If the component needs no styles of its own, the `<style>` block is left out.
- Class component syntax: `@Options` only for `components` and `emits` (and `directives`);
  props with `@Prop`, watchers with `@Watch` from `vue-property-decorator`. No
  `<script setup>`, no `defineComponent`.
- Base classes of components (shared getters/methods) use **no decorators** if a subclass has
  decorators of its own: vue-class-component keeps the decorators of a subclass in the list of
  its base class, so they get lost. Declare the props in each subclass with `@Prop` and only
  type them in the base class (`declare readonly task: Task;`).
- Controls (buttons, inputs, dialogs, selects, ...) with Element Plus. Own elements (only where
  the design needs them) use native HTML elements (`<button>`, `<input>`, ...), never clickable
  `<div>`s, so they stay usable with keyboard and screen readers (focus style, `aria-label`).
- Icons with Font Awesome (`font-awesome-icon`, only the icons listed by `gen:icons`) and the
  custom pack `fac` in `src/assets/icons/fac/`.

## Folder structure

```
src/
├─ App.vue, main.ts, i18n.ts      entry points
├─ assets/          fonts, icons, illustrations, map-style, styles/, themes/
├─ components/      atomic design: atoms/ → molecules/ → organisms/
│  ├─ moderator/    only used by moderator views
│  ├─ participant/  only used by participant views
│  └─ shared/       used by more than one audience (incl. game/ engine)
├─ locales/         app translations (de.json, en.json)
├─ modules/<type>/<module>/   one folder per task module (see "Modules")
├─ router/          routing
├─ services/        API calls, cache/change feed, auth, errors, state
├─ types/           api/ (backend data), enum/, game/, input/, tracking/, ui/
├─ utils/           project independent helpers
└─ views/           pages reached through routes (moderator/, participant/, shared/)
```

- Folder names lowercase except existing module/component folders; no two files share a name
  (except `index.ts`). Imports via the alias `@/`.
- Layers: `types`, `utils` → `services` → components, modules and views. `types/` holds only
  types, enums and constant lists; logic goes to `services/` or `utils/`.
- Keep `.ts` files under about 300 lines and components under about 400 lines; split before
  they grow (sub-components, services, utils). When changing a file that is too large, split it
  too.

## Modules

A task module lives in `src/modules/<type>/<module>/` with `config.json`, `locales/de.json` +
`locales/en.json` and `output/` (`ModeratorContent.vue`, `ModeratorConfig.vue`,
`Participant.vue`, `PublicScreen.vue`, statistics/analytics as needed). A new or changed module
needs:

- `config.json` (icon, type, input, sync settings), then `npm run gen:modules`,
- `description.title` and `description.description` in both locale files (shown when the
  moderator picks a module),
- participant info / tutorial entries (see "Help and tutorials"),
- a check on all three audiences (moderator, participant phone, public screen).

## Data loading and immediate feedback

- Server data is loaded through `services/cash-service.ts` (`registerGet...` with a callback)
  and kept up to date by the change feed (`services/sync-service.ts`). **No own polling with
  `setInterval`.** Every component that registers calls `deregisterAllGet` (or the matching
  deregister) in `unmounted`.
- Server errors are already shown globally by the axios interceptor
  (`services/exception-service.ts` → `ElMessage`). Do not show them a second time.
- Immediate feedback, using `services/feedback-service.ts`:
  - Changes are shown at once (optimistic update) and corrected if the server rejects them.
  - Where the result is only known after the response (creating, deleting, starting, joining,
    logging in, ...), the triggering control shows that it is busy at once and cannot be
    clicked twice: `busy = new Busy()` as a field, `:loading="busy.is('save')"` on the button,
    `await this.busy.attempt('save', () => service.save())` in the handler (returns whether it
    succeeded). Then the result is confirmed (`ElMessage`, changed view).
  - `withScreenLoading()` for actions without a control of their own (e.g. a menu item).
  - No hand-written busy flags for new or changed code.
- While data is loaded, show a loading state (`v-loading` of Element Plus) – never an empty
  page or a misleading "nothing here" message.

## Games (Pixi / matter-js)

- Pixi and matter objects and lists iterated every frame are `markRaw` (no Vue proxies in the
  hot loop); no watchers on positions.
- Tickers, runners, timers and listeners are stopped and removed in `unmounted`; textures are
  unloaded with `Assets.unload`.
- `GameContainer` is registered locally in the components that need it (keeps Pixi out of the
  main bundle). Measure with `VUE_APP_SHOW_FPS=true` when changing the engine.

## Styles

- Theme constants (colours, fonts, radii, sizes) live in `src/assets/themes/default.scss` and
  `ecopolis.scss` (same variable names in both) plus `themes/variables.scss`; shared styles in
  `src/assets/styles/` (`global.scss`, `layout.scss`, `element-plus.scss`, `breakpoints.scss`).
  A colour or size needed in more than one place is a variable there; only one-off values may
  stay in the Vue file.
- **Both themes** (`VUE_APP_THEME=default` and `ecopolis`) must work: never hard-code a theme
  colour, always use the variables.
- Styles used only once go into the `<style lang="scss" scoped>` of the Vue file; `:deep()` for
  child components.
- Mixins instead of repeated patterns; hover effects only for devices that can hover
  (`@media (hover: hover)`), animations respect `prefers-reduced-motion`.

## Design

- **The design system is `docs/design-system.md`** (tokens of both themes, typography,
  shapes, imagery, Element Plus mapping, building blocks, audiences). Read it before
  designing or restyling anything and keep it up to date when tokens or shared building
  blocks change.
- Two themes, one system: **Default** (playful space look, cool grey, navy contrast, vivid
  category colours) and **Ecopolis** (nature look, warm beige, forest green contrast, earthy
  category colours). Pick tokens by meaning (`--color-structuring`), never by hue – the same
  token is blue in one theme and ochre in the other.
- A new token goes into both theme files and `themes/variables.scss`; no theme checks
  (`VUE_APP_THEME === …`) for colours or images.
- New elements follow the existing screens; nothing gets a look of its own. Before designing
  something, look at comparable screens and reuse their building blocks (layout components in
  `components/moderator/organisms/layout`, cards, settings dialogs, `TaskInfo`,
  `ValidationForm`, `MarkdownEditor`).
- **No standard controls**: every control is themed (`element-plus.scss`), never a plain
  browser default.
- Same kind of element = same shape, colour and size; colours of a module follow its category.
- Dialogs are opened with `v-model` (a boolean or the thing they show) and take what they show
  as props.
- A class that holds state for a view (`Busy`, a drag handler, ...) is a field of the component
  and changed only through its methods.

## Responsive design

- **Every page and component is responsive** for its audience: participant views from 360px
  width (portrait and landscape), moderator views from tablet width up, the public screen from
  laptop to projector (scale with the screen, large readable texts).
- No horizontal scrolling of the page. Wide content (tables, timelines, boards) scrolls inside
  its own container or changes its layout.
- Prefer layouts that adapt by themselves (flex with `flex-wrap`, grid with
  `repeat(auto-fill, minmax(min(100%, …), 1fr))`, `min()`/`clamp()`, `max-width`).
- Media queries only with the mixins of `assets/styles/breakpoints.scss`
  (`@include md { … }`, ...), never a width written into a query.
- Controls stay usable by touch (targets of about 2.5rem), dialogs fit the screen, long texts
  wrap (`overflow-wrap: anywhere`).
- Check every new or changed screen in the browser at phone width (375px) and desktop width
  (participant views) or desktop and projector size (moderator, public screen).

## Texts and i18n

- No hard-coded UI texts: everything through vue-i18n (`$t`), also default names and alt texts.
- Always add new keys in **de and en** – app texts in `src/locales/`, module texts in
  `src/modules/<type>/<module>/locales/`. `npm run check:locales` must pass.
- Error keys from the API are mapped under `error.api.*`; a new API error code needs its
  translation in both languages.

## Help and tutorials

When a feature is added or changed, update in the same change, in de and en:

1. **Module description** (`description.title` / `description.description` in the module
   locales) – what the moderator sees when choosing the module.
2. **Participant info and tutorial** of the module (`ModuleInfo` / `ParticipantTutorial`,
   the info entries and images of the module) – what participants see before they start.
3. **Moderator tutorial steps** (`TutorialStep`, texts under `tutorial.<type>.<step>` in
   `src/locales/`) – add a step for a new control, change or remove steps whose control
   changed or disappeared.
4. **In-game tutorials** of game modules (e.g. `modules/playing/coolit/organisms/tutorial/`).
5. **Documentation**: `../README.md` and the API docs when setup or endpoints change.

Name in the summary of the change which of these were updated or why none was needed.

## TypeScript

- No `any` in new or changed code; if a type is really unknown, use `unknown` and narrow it.
  Existing `any` is removed when touching the code.
- Types of backend data in `types/api/`, enums in `types/enum/`.
- Domain values are typed with their enums, never as `string`; compare with the enum member
  (`state === IdeaStates.NEW`), not with a string literal.

## Code quality

- Comments only where they add value (the why, a domain rule, something not obvious).
- No magic numbers: timings, limits and sizes are named constants at the top of their file or
  in a shared constants file.
- No nested ternaries: a named getter or function with early returns instead.
- Data from the change feed is patched into the existing state, so only what shows a changed
  value renders again; watch a derived value or key, never a large object deeply without need.
- What can be clicked is a `<button>` (or a link): no `role="button"`, no `tabindex` on a
  `div`.
- Reuse: before writing or copying code twice, create a base component, function or class.
- Remove service functions, types and components that are no longer used (also when the API
  drops an endpoint).

## Finishing every change

1. `npm run lint` (ESLint + Prettier): fix all errors and warnings in the changed files.
2. `npm run typecheck`: no new type errors in the changed files.
3. `npm run test` (vitest) and `npm run check:locales` pass.
4. Visible changes are checked in the browser (`frontend` preview, both audiences that use the
   screen, phone and desktop width).

# SpaceHuddle Design System

One design system, two themes. Every screen is built from the same tokens and building blocks;
a theme only changes the **values** of the tokens and a few images, logos and texts. New UI must
look right in both themes without any theme check in its code.

| Theme                     | `VUE_APP_THEME` | Character                                                                                                                                                                      |
| ------------------------- | --------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Default (SpaceHuddle)** | `default`       | Playful space theme: telescope and night sky illustrations, cool light grey surfaces, dark navy contrast, vivid saturated category colours.                                    |
| **Ecopolis**              | `ecopolis`      | Nature / climate theme: hedge and city illustrations, warm beige surfaces, dark green contrast, earthy muted category colours (leaf green, ochre, terracotta, teal, lavender). |

## 1. How theming works

- Theme files: `src/assets/themes/default.scss` and `ecopolis.scss` define the **same set of
  Sass variables** with different values. The active file is chosen at build time
  (`@theme` alias in `vite.config.mts`, from `VUE_APP_THEME`).
- `src/assets/themes/variables.scss` turns every Sass variable into a **CSS custom property**
  (`$color-brainstorming` → `--color-brainstorming`). Components use the CSS properties:
  `color: var(--color-dark-contrast)`.
- In TypeScript (charts, Pixi, canvas) read colours with `src/utils/themeColors.ts`
  (`getBrainstormingColor('-light')`, `getContrastColor()`, ...), never as hex literals.
- `App.vue` sets `<html theme="default|ecopolis">`. Theme-specific CSS (rarely needed) uses
  `html[theme='ecopolis'] & { … }`; prefer a token.
- Element Plus is themed in `src/assets/styles/element-plus.scss` from the same tokens.

### Rules

1. **Never hard-code a colour, font size, radius or theme image.** Use a token. One-off values
   (a single shadow, a specific transparency) may stay in a component's scoped style.
2. **A new token is added to both theme files** (with a value that fits each theme) **and to
   `variables.scss`**. Keep the variable lists of both files in the same order.
3. **No `if (theme === 'ecopolis')` for colours or images.** Theme-dependent images are CSS
   tokens (see 5.); theme-dependent logos go through one helper instead of a check per
   component (today 4 components check `VUE_APP_THEME` for the logo – consolidate when
   touching them).
4. Check every new or changed screen in **both themes** (build/dev with
   `VUE_APP_THEME=default` and `ecopolis`).

## 2. Colours

### 2.1 Category colours (module types)

Every task module belongs to a category (`src/types/enum/TaskCategory.ts`). The category
colour marks everything about that module: module cards, the sidebar entry (`--module-color`),
timeline items, charts of the module. Each colour has `-light` (backgrounds, tags, chart
fills) and `-dark` (text or border on light, pressed states) variants.

| Token                         | Category                       | Default           | Ecopolis             |
| ----------------------------- | ------------------------------ | ----------------- | -------------------- |
| `--color-brainstorming`       | Brainstorming                  | `#01cf9e` mint    | `#7bc168` leaf green |
| `--color-brainstorming-light` |                                | `#9fdcc5`         | `#add3a4`            |
| `--color-brainstorming-dark`  |                                | `#3f5d6f`         | `#507148`            |
| `--color-structuring`         | Structuring (categorisation)   | `#0192d0` blue    | `#e7a320` ochre      |
| `--color-structuring-light`   |                                | `#67c2d0`         | `#e2d08c`            |
| `--color-structuring-dark`    |                                | `#01648f`         | `#9b864c`            |
| `--color-evaluating`          | Evaluating (voting, selection) | `#fe6e5d` coral   | `#c55e44` terracotta |
| `--color-evaluating-light`    |                                | `#ff8273`         | `#d88e81`            |
| `--color-evaluating-dark`     |                                | `#992a2a`         | `#9b5144`            |
| `--color-informing`           | Informing (information, quiz)  | `#f3a40a` amber   | `#63c3cb` teal       |
| `--color-informing-light`     |                                | `#f3cf71`         | `#a0d4d9`            |
| `--color-informing-dark`      |                                | `#be8008`         | `#467276`            |
| `--color-playing`             | Playing (games)                | `#d355b5` magenta | `#ac7dbc` lavender   |
| `--color-playing-light`       |                                | `#e086cb`         | `#d9b9e4`            |
| `--color-playing-dark`        |                                | `#871a70`         | `#6b4278`            |

Do not reason with the hue ("make it blue"): structuring is blue in Default but ochre in
Ecopolis. Always pick the token by **meaning**.

### 2.2 Contrast, highlight and status

| Token                                               | Use                                                                                     | Default                           | Ecopolis                          |
| --------------------------------------------------- | --------------------------------------------------------------------------------------- | --------------------------------- | --------------------------------- |
| `--color-dark-contrast` (`-light`, `-dark`)         | Main text colour, primary buttons, sidebar background, icons                            | `#1d2948` navy                    | `#263527` forest                  |
| `--color-darkblue` (`-light`, `-dark`)              | Legacy, hardly used (only `-light` in one game); use `--color-dark-contrast` for new UI | `#1d2948`                         | `#1a313c`                         |
| `--color-highlight` (`-light`, `-lighter`, `-dark`) | Attention: errors in forms, `danger` buttons, active markers, badges                    | `#d355b5`                         | `#d355b5` (dark `#945d89`)        |
| `--color-green` / `--color-yellow` / `--color-red`  | Status: correct / pending / wrong (quiz, validation, traffic lights)                    | `#01cf9e` / `#f3a40a` / `#fe6e5d` | `#7bc168` / `#e7a320` / `#c55e44` |
| `--color-brown` (`-xlight`, `-light`, `-dark`)      | Game and illustration accents (wood, earth)                                             | `#543b31`                         | `#543b31`                         |

Status colours share their values with category colours (green = brainstorming, red =
evaluating); still use the status token where the meaning is a status, so a theme can change
them independently.

### 2.3 Surfaces and neutrals

| Token                                      | Use                                                             | Default               | Ecopolis        |
| ------------------------------------------ | --------------------------------------------------------------- | --------------------- | --------------- |
| `--color-background`                       | Page background (moderator content, participant, public screen) | `#f4f4f4`             | `#ede7e3` beige |
| `--color-background-dark`                  | Hover / selected rows, secondary panels                         | `#e3e3e3`             | `#ded8d5`       |
| `--color-background-darker`                | Strong separators                                               | `#999999`             | `#a09a95`       |
| `--color-background-blue`                  | Tinted info panels                                              | `#f0f6f6`             | `#cfe2e5`       |
| `--color-gray`                             | Borders of inputs and cards                                     | `#e4e4e4`             | `#b9b0aa`       |
| `--color-gray-dark`                        | Secondary text                                                  | `#666666`             | `#72625c`       |
| `--color-gray-inactive` (`-light`)         | Disabled, inactive modules                                      | `#999999` (`#cccccc`) | same            |
| `--color-transparent` / `-light` / `-dark` | Overlays on illustrations (white 47 % / 20 %, navy 47 %)        | same in both          |                 |

Cards and dialogs are white (`#ffffff`) on `--color-background`.

### 2.4 Contrast

Light category colours (`-light`, mint, amber, ochre) do not carry white text. Put white text
only on `-dark` variants, `--color-dark-contrast` or the base colour when it is dark enough in
**both** themes; otherwise use `--color-dark-contrast` text. Check text contrast in both themes
(WCAG AA: 4.5:1 for body text, 3:1 for large text and icons).

## 3. Typography

Same in both themes. Font: **Work Sans** (400, 600, 700, bundled in `src/assets/fonts`),
line height 1.3, automatic hyphenation (`hyphens: auto`) for long German words.

| Token                              | Size      | Typical use                           |
| ---------------------------------- | --------- | ------------------------------------- |
| `--font-size-xxsmall`              | 10px      | Fine print, chart ticks               |
| `--font-size-xsmall`               | 12px      | Meta information, `.info` hints       |
| `--font-size-small`                | 14px      | Secondary text, tags, dense lists     |
| `--font-size-default`              | 16px      | Body text, inputs, buttons            |
| `--font-size-large`                | 18px      | Card titles, `.heading--small`        |
| `--font-size-xlarge`               | 24px      | Section headings (`.heading--medium`) |
| `--font-size-xxlarge` / `xxxlarge` | 32 / 36px | Page titles, public screen headings   |
| `--font-size-xxxxlarge`            | 72px      | Public screen numbers, timers, codes  |

Weights: `--font-weight-default` (400) for text, `--font-weight-semibold` (600) for headings,
labels and card titles, `--font-weight-bold` (700) only for numbers and short emphasis.

Heading classes (`global.scss`): `.heading` + `--big` (40px, 28px below 768px), `--medium`,
`--regular`, `--small`, `--xs`, `--white` (on dark or illustrated backgrounds). Labels:
`.label`; hints: `.info`; errors: `.error` (highlight colour). Text clamping:
`.oneLineText`, `.twoLineText`, `.threeLineText`.

The public screen is read from a distance: at least `--font-size-xlarge` for content text.

## 4. Shape, spacing and layout

- Radii (same in both themes): `--border-radius` 1.5rem (cards, panels, dialogs, large
  buttons), `--border-radius-small` 1rem (Element Plus controls, inputs, tags),
  `--border-radius-xs` 0.5rem (images, thumbnails, small chips). Same kind of element = same
  radius.
- Spacing in `rem`, in steps of 0.25rem (0.5rem, 1rem, 1.5rem, 2rem); dialogs use 30px
  padding (`$dialog-padding`).
- Layout tokens: `--header-height` 90px, `--sidebar-width` (a quarter of the app width),
  `--sidebar-min-width` 300px.
- Breakpoints (`src/assets/styles/breakpoints.scss`, mobile first): `sm` 640, `md` 768,
  `lg` 1024, `xl` 1280, `xxl` 1536 – use the mixins (`@include md { … }`). The moderator
  sidebar collapses into a mobile header below 650px (`layout.scss`).

## 5. Imagery, logos and theme texts

Theme images are CSS tokens; use them as `background-image: var(--…)`:

| Token                            | Where                     | Default                        | Ecopolis                    |
| -------------------------------- | ------------------------- | ------------------------------ | --------------------------- |
| `--participant-background-image` | Participant pages         | `illustrations/background.png` | `Ecopolis/hedge.jpg`        |
| `--home-image`                   | Home page illustration    | `telescope_round.png`          | `Ecopolis_Color.png`        |
| `--home-background`              | Home page background      | none                           | `EcopolisHomeBG.png`        |
| `--login-image`                  | Moderator login           | `telescope.png`                | `EcopolisLogin.png`         |
| `--public-screen-corner-image`   | Public screen corner      | `telescope_corner.png`         | `Ecopolis/publicScreen.png` |
| `--public-screen-sky`            | Public screen header band | `sky.png`                      | `Ecopolis/sky.png`          |

- Logos: `src/assets/icons/svg/logo.svg` (Default) and `svg/Ecopolis/ecopolis.svg` /
  `Ecopolis_text.svg`. Favicon and title come from `VUE_APP_ICON` / `VUE_APP_TITLE`.
- Theme texts (product name, home page wording): `src/locales/themes/<theme>/<lang>.json`
  overrides keys of `src/locales/<lang>.json`; only override what differs.
- Imprint: `public/assets/theme/<theme>/imprint.json`.
- Illustrations are flat, friendly and colourful; module illustrations live in
  `src/assets/illustrations/<Module>/` and must work on both theme backgrounds (no
  theme-coloured backgrounds baked into module images).
- Icons: Font Awesome (solid / regular) plus the custom `fac` pack; an icon per category is
  defined in `TaskCategory.ts`. Icons take the colour of their text or category token.

## 6. Components (Element Plus mapping)

Element Plus colours are mapped to tokens, so standard controls follow the theme:

| Element Plus | Token                   | Use                                         |
| ------------ | ----------------------- | ------------------------------------------- |
| `primary`    | `--color-dark-contrast` | Main action of a screen (save, start, join) |
| `success`    | `--color-brainstorming` | Positive confirmation                       |
| `warning`    | `--color-informing`     | Caution                                     |
| `danger`     | `--color-highlight`     | Destructive actions (delete)                |
| `error`      | `--color-evaluating`    | Error messages                              |
| `info`       | `--color-structuring`   | Neutral information                         |

Buttons (`element-plus.scss`): `type="primary"` dark contrast; the submit button of forms
(`.el-button--submit`) is brainstorming colour; `.is-plain` for secondary actions; `.correct`
/ `.wrong` for quiz feedback. One primary action per screen or dialog.

Building blocks to reuse instead of new markup:

- **Moderator frame**: `ModeratorNavigationLayout`, `Sidebar` (dark contrast background,
  module entries in their category colour), `SidebarHeader`, `PublicHeader`.
- **Cards**: `SessionCard`, `TopicCard`, `ModuleCard`, `IdeaCard` (white, `--border-radius`,
  category colour as accent), `.card__title` / `.card__content` from `layout.scss`.
- **Session overview**: `SessionGroupSection` (collapsible group), `SessionCard` / `SessionRow`,
  `SessionStateTags` (state as tinted tag with icon and text), `SessionTaskBar` (one section per
  task in its category colour, pale = open), `SessionIcon` (most frequent category).
- **Settings dialogs**: `components/moderator/organisms/settings/*` (`el-dialog` with the
  shared dialog padding); forms with `ValidationForm` + `FromSubmitItem`.
- **Participant frame**: `ParticipantDefaultContainer`, `ParticipantModuleDefaultContainer`
  (`participant/organisms/layout`), `Menubar`, `DrawerBottomOverlay`,
  `.participant-container` (max 760px, centred), `.participant-background`.
- **Help**: `ModuleInfo` / `ParticipantTutorial` (participants), `TutorialStep` (moderators),
  `ToolTip`.
- **Content**: `TaskInfo`, `MarkdownEditor` / `MarkdownRender`, `Timer` / `TimerProgress`,
  `IdeaMap`, `ImageUploader`.
- **Loading**: `v-loading` of Element Plus.

## 7. Audiences

| Audience      | Device                     | Look                                                                                                                       |
| ------------- | -------------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| Moderator     | Desktop, laptop, tablet    | Dark contrast sidebar, light content area on `--color-background`, dense cards and settings dialogs.                       |
| Participant   | Phone (from 360px), tablet | Theme background illustration, one centred column (max 760px), large touch targets (≥ 2.5rem), one main action per screen. |
| Public screen | Projector, large screen    | Theme sky band and corner illustration, very large type, no controls, high contrast; readable from the back of the room.   |

## 8. Motion

- Short, functional transitions (Element Plus `--el-transition-duration`); feedback
  animations like `last-moved-idea-pulse` only to point at a change.
- Respect `prefers-reduced-motion` for decorative animation (games excepted where motion is
  the game).

## 9. Adding a theme

1. Copy `src/assets/themes/default.scss` to `<theme>.scss` and set every variable.
2. Add the theme images under `src/assets/illustrations/<Theme>/`, logo under
   `src/assets/icons/svg/<Theme>/`, favicon under `public/themes/`.
3. Add text overrides `src/locales/themes/<theme>/de.json` + `en.json` and the imprint
   `public/assets/theme/<theme>/imprint.json`.
4. Build with `VUE_APP_THEME=<theme>` and check moderator, participant and public screen,
   including a module of every category and a game.
5. Add the theme to the tables of this document.

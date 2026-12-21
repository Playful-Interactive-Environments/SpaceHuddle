# Frontend-Verbesserung (SpaceHuddle/frontend)

## Context
Backend v2 ist fertig (Branch `feature/backend-v2`, Change-Feed `sync-service.ts` ersetzt das alte Polling). Das Frontend soll nachziehen: toten Code entfernen, Packages aktualisieren, von Vue CLI (webpack) auf Vite umstellen (Class Components bleiben), Performance verbessern, Übersetzungen ergänzen, Pixi-Warnungen und Game-Engine optimieren.
Token-Budget ist knapp → Plan ist in **unabhängige Phasen** geteilt. Jede Phase endet mit lauffähigem Build + eigenem Commit, damit nächste Woche nahtlos weitergemacht werden kann. Fortschritt wird unten in der Checkliste abgehakt.

**Ist-Stand (erhoben):** 261 .vue / 171 .ts, Vue 3.3.6, vue-class-component 8 RC + vue-property-decorator 9, Vue CLI 5, TS 4.9, pixi.js 7.3.2 über vue3-pixi 0.8.4, `node-sass` + `sass`, `canvas` (Node-Native) in dependencies. Modul-Konfig wird per `src/modules/config.bat` generiert, Module per Template-`import()` in `src/modules/index.ts` geladen. 27× `process.env.VUE_APP_*`, 4× `require()`. 25 fehlende EN-Keys (24 in `modules/common/visualisation_master/locales`, 1 in `modules/playing/findit/locales`). `GameContainer.vue` hat 2710 Zeilen.

## Reihenfolge (begründet)
1 → 5 → 3 → 2 → 6 → 4 → 7. Toter Code zuerst (weniger zu migrieren), Übersetzungen sind billig/unabhängig, Vite vor Package-Update (Vue-CLI-Plugins fallen dann weg statt aktualisiert zu werden).

---

## Phase 1 – Toten Code der alten API entfernen
- `src/services/cash-service.ts` (664 Z.): Reste des alten Polling-Cachings entfernen, die durch `sync-service.ts` überflüssig sind (Intervall-Timer pro GET, alte Refresh-Logik). `registerGet`/`deregisterGet`-API beibehalten (150 Nutzer).
- Services in `src/services/*.ts` gegen aktuelle Backend-Routen (`api/config/routes.php`) abgleichen: Funktionen, deren Endpunkt nicht mehr existiert oder die nirgends importiert werden → löschen.
- Ungenutzte Dateien: `src/modules/config_old.json`, `src/vunit.ts` (prüfen), auskommentierter Block in `vue.config.js`, ungenutzte Types in `src/types/`.
- Werkzeug: `npx ts-prune` / `npx knip` (nur lesen) für unbenutzte Exports, dann manuell prüfen.
- Verifikation: `npm run build` + `npm run lint` grün.

## Phase 5 – Fehlende EN-Übersetzungen
- Fehlende Keys aus `de.json` nach `en.json` übersetzen (gleiche Struktur/Reihenfolge):
  - `src/modules/common/visualisation_master/locales/en.json` (24 Keys)
  - `src/modules/playing/findit/locales/en.json` (1 Key)
- Kleines Prüfskript (Node, verschachtelte Keys flach vergleichen über alle `de.json`/`en.json` unter `src/`) als `scripts/check-locales.mjs` + npm-Script `check:locales` ablegen.

## Phase 3 – Vue CLI → Vite (Class Components bleiben)
- Neu: `vite.config.ts` mit `@vitejs/plugin-vue` (Decorators über `esbuild`/TS `experimentalDecorators`), Alias `@ → src`, `css.preprocessorOptions.scss.additionalData` für Theme (`@/assets/themes/${VITE_APP_THEME}.scss`), `template.compilerOptions.isCustomElement` mit der Pixi-Tag-Liste aus `vue.config.js`.
- `public/index.html` → `index.html` im Root (`<script type="module" src="/src/main.ts">`, `<%= BASE_URL %>` ersetzen).
- Env: `VUE_APP_*` → `VITE_APP_*` in `.env*`; alle `process.env.X` → `import.meta.env.X` (zentral über `src/utils/env.ts`, App.vue/Layouts darauf umstellen).
- `require(...)` (4 Stellen: `brainstorming/game/output/Participant.vue`, `information/quiz/output/Participant.vue`) → ES-`import` bzw. `new URL(..., import.meta.url)`.
- `src/modules/index.ts`: Template-`import()` funktioniert in Vite nur eingeschränkt → `import.meta.glob('./**/*.vue')` und `import.meta.glob('./**/locales/*.json')` verwenden.
- `config.bat` durch plattformunabhängiges `scripts/gen-module-config.mjs` ersetzen (gleiche JSON-Ausgabe), Aufruf in `prebuild`/`predev`.
- `tsconfig.json`: `types: ["vite/client"]`, `moduleResolution: "bundler"`, `useDefineForClassFields: false` (wichtig für vue-class-component!). `shims-vue.d.ts` anpassen.
- Entfernen: `babel.config.js`, `vue.config.js`, alle `@vue/cli-*`, `sass-loader`, `node-sass`.
- Scripts: `dev`/`serve` → `vite`, `build` → `vue-tsc --noEmit && vite build`, `preview`.
- ESLint: bei eslint 8 + `.eslintrc` bleiben (Flat-Config-Umstellung erst in Phase 2).
- Verifikation: `npm run dev`, Moderator-Login, Session öffnen, Teilnehmer-Join, je ein Modul pro Typ (brainstorming/game, information/quiz, voting) im Browser-Pane testen; Konsole fehlerfrei; `npm run build` mit beiden Themes.

## Phase 2 – Packages auf neuesten Stand
- `npx npm-check-updates` zur Übersicht; in Gruppen updaten und nach jeder Gruppe builden:
  1. Vue-Kern: `vue`, `vue-router`, `vue-i18n`, `element-plus`, `typescript`, `vue-tsc`.
  2. Tooling: eslint 9 (Flat Config), `typescript-eslint`, `eslint-plugin-vue`, prettier 3.
  3. Libs: chart.js, axios, uuid, jwt-decode (v4: named export `jwtDecode`!), turf, md-editor-v3, fontawesome, maplibre.
  4. Pixi-Stack separat (siehe Phase 6) – vue3-pixi/pixi-filters/@pixi/particle-emitter sind an Pixi-Major gekoppelt.
- Entfernen/ersetzen: `canvas` (Node-only, im Browser unnötig), `node-sass`, doppelte Drag&Drop-Libs (`vuedraggable`, `vue-draggable-next`, `vue3-draggable` → auf eine konsolidieren), `@types/*` in devDependencies verschieben.
- `vue-class-component` bleibt auf 8.0.0-rc.1 (kein Nachfolger), `vue-property-decorator` 10 RC prüfen.

## Phase 6 – Pixi-Warnungen
- App starten, Konsole in Game-Modulen sammeln (Deprecations, `Texture`-/`BaseTexture`-Warnungen, doppelte Pixi-Instanzen durch mehrere Pixi-Versionen in node_modules → `npm ls pixi.js`).
- Fixes: Deprecated APIs ersetzen, Texturen über `Assets` laden, `destroy({children:true})` bei Unmount, Pixi-Versionen dedupen (`overrides` in package.json).
- Upgrade auf Pixi 8 nur, wenn vue3-pixi/Filter/Particle-Emitter kompatibel sind – sonst auf neuestes 7.x bleiben (Entscheidung bei Phasenbeginn).

## Phase 4 – Performance: Daten im Hintergrund laden
- `cash-service.ts` + `sync-service.ts` nutzen: beim Öffnen einer Session/Topic Daten parallel vorladen (bestehende Preload-Funktion bei Zeile ~609 wiederverwenden) statt sequenziell in `mounted`.
- Komponenten mit eigenem `setInterval` (13 .vue-Dateien) auf `registerGet` / Change-Feed umstellen.
- Route-Level Lazy Loading in `src/router/index.ts` (`() => import(...)`), Vite `manualChunks` für große Libs (pixi, maplibre, chart.js, element-plus, turf).
- Element-Plus/FontAwesome nur benötigte Teile importieren.
- Messen: Bundle-Größe (`vite build` Report / `rollup-plugin-visualizer`), Netzwerk-Requests beim Session-Öffnen vorher/nachher.

## Phase 7 – Performance Game Engine
Dateien: `src/components/shared/atoms/game/GameContainer.vue` (2710 Z.), `src/types/game/gameObject/GameObject.ts`, `ObjectPhysics.ts`, `ObjectTransform.ts`, `ParticlePlayer.ts`, `SpriteCanvas.vue`.
- Hot-Loop analysieren (Ticker/`requestAnimationFrame`, matter-js `Engine.update`): Allokationen pro Frame vermeiden, Vue-Reaktivität aus Spielobjekten heraushalten (`markRaw`/`shallowRef` für Pixi- und Matter-Objekte), Watcher auf Positionsdaten entfernen.
- Kollisionen/Sichtbarkeit: Culling für Objekte außerhalb des Viewports, Physik-Bodies schlafen lassen (`enableSleeping`).
- Ticker stoppen, wenn Tab unsichtbar / Komponente unmounted; Event-Listener sauber entfernen.
- GameContainer aufteilen (Physik, Kamera/Viewport, Input) in TS-Klassen, ohne öffentliche Props/Events zu ändern.
- Messen: FPS/Frame-Time im Chrome-Performance-Profil in einem Game-Modul vorher/nachher.

---

## Fortschritt (für Fortsetzung nächste Woche)
- [x] Phase 1 – toter Code (7 Dateien, Selection-CRUD + vote_result_parent ohne Backend-Route entfernt; cash-service bewusst unverändert, da gerade für Change-Feed neu geschrieben. Offen: Export-Analyse pro Funktion mit knip in Phase 2)
- [x] Phase 5 – Übersetzungen (findit: DE-Tippfehler lotText→lostText korrigiert)
- [x] Phase 3 – Vite (fertig 11.12.): vue-property-decorator 10 RC, Modul- und View-Routen lazy, Vue CLI + config.bat entfernt (→ scripts/gen-module-config.mjs, läuft vor dev/build), process.env → import.meta.env (Präfix VUE_APP_ bleibt), ::v-deep → :deep(), base "/", Router importiert main.ts nicht mehr, Modul-Config fällt bei Server-Fehler auf gebündelte config.json zurück. vue-tsc: 372 echte Typfehler (strict null), nicht im build-Script.
- [x] Phase 2 – Packages (11.12.): Vue 3.5, vue-router 5, vue-i18n 11, element-plus 2.14, axios, chart.js, jwt-decode 4, uuid 14, turf 7 (Typen jetzt aus geojson), matter-js 0.20, colorjs 0.7, html2pdf 0.14, md-editor-v3 7, ESLint 9 Flat-Config (eslint.config.mjs) + typescript-eslint 8 + Prettier 3, vue-tsc. Entfernt: canvas (→ document.createElement), core-js, vue3-draggable, vue-draggable-next (→ vuedraggable), @types/uuid. src/vue-augment.d.ts: $t/$router/$i18n-Typen für Klassenkomponenten. ElMessage center entfernt (gibt es nicht mehr). Unused: PhysicBodies.ts, States.ts gelöscht. OFFEN: ~~vue-maplibre-gl 5 (+maplibre-gl 5)~~ (erledigt 11.12.) und FontAwesome 7 (bewusst nicht, siehe Stand 11.12. Abschlussrunde); ESLint 10 sobald @vue/eslint-config-* es unterstützen; ~~knip meldet ~150 ungenutzte Service-/Util-Funktionen~~ (erledigt, siehe Abschlussrunde).
- [x] Phase 6 – Pixi-Warnungen (11.12.): eigener Code nutzt bereits Pixi-7.4-APIs (generateTexture mit Optionen, Assets.unload). Verbleibend nur Fremdcode: pixi-filters 5 (bloom, drop-shadow: rgb2hex/hex2rgb/FILTER_RESOLUTION) – in utils/consoleFilter.ts gefiltert; vue3-pixi 0.8 "App already provides pixi_application" bei verschachtelten <Application> (nur Dev-Warnung). Beides erst mit Pixi 8 lösbar = vue3-pixi 1.x + pixi-filters 6 + Ersatz für @pixi/particle-emitter (unterstützt nur Pixi <8). Toter auskommentierter Filter-Code in main.ts entfernt.
- [x] Phase 4 – Hintergrund-Laden / Bundle (11.12.): Start-Download 4,0 MB → 2,7 MB (JS 2,85 MB → 1,1 MB Haupt-Chunk). GameContainer nicht mehr global (lokal registriert in 7 Komponenten, initCustomPixiRenderer idempotent beim ersten Laden) → Pixi/matter erst bei Spielen. Element Plus on-demand (unplugin-vue-components, Styles weiter komplett aus element-plus.scss). chart.js-Registrierung → utils/chartSetup.ts (in 45 Chart-Komponenten importiert). md-editor-CSS → MarkdownEditor.vue. lodash → lodash-es. Zyklische Imports von @/main entfernt (api, exception-service, formRules, pixi → activeI18n, router, utils/eventBus.ts). 4 Komponenten ohne deregisterAllGet behoben. setInterval: keine Server-Pollings mehr, alle Timer werden beim Unmount gestoppt. ~~OFFEN: FontAwesome fas+far komplett~~ (Subset, Haupt-Chunk 1,1 MB → 257 kB); ~~Daten beim Session-Öffnen parallel vorladen~~ (Session lädt schon parallel; N+1 im Topic behoben) – siehe Abschlussrunde.
- [~] Phase 7 – Game Engine (11.12., teilweise): GameContainer-Listen, die jeden Physik-Frame durchlaufen werden (gameObjects, spaceObjects, freePoolBody, frameDeltaList) + Pixi-App + activeComposition sind markRaw → keine Vue-Proxies mehr im Hot-Loop; register/deregister normalisieren per toRaw. Timer/Listener werden beim Unmount sauber entfernt (geprüft); Pixi-Ticker und Matter-Runner laufen über requestAnimationFrame und pausieren bei verstecktem Tab automatisch. OFFEN (nur mit Spiel-Tests sinnvoll): FPS vorher/nachher messen (VUE_APP_SHOW_FPS=true) in Cool It/Find It/Move It; backgroundSprite-Texturen + regionBodyList (Template hängt an body.position) ebenfalls raw machen; ~~GameContainer (2700 Z.) in Physik/Kamera/Input-Klassen aufteilen~~ (erledigt, siehe Stand 11.12. GameContainer aufgeteilt); enableSleeping pro Modul prüfen.

Jede Phase = eigener Commit auf `feature/backend-v2` (oder eigener Branch `feature/frontend-v2`), Checkliste hier abhaken.

## Verifikation (pro Phase)
- `npm run build` und `npm run lint` ohne Fehler.
- Dev-Server im Browser-Pane: Moderator-Login → Session → Task starten; Teilnehmer-Join (zweiter Tab) → Modul spielen; Konsole ohne Fehler.
- `node scripts/check-locales.mjs` meldet 0 fehlende Keys (ab Phase 5).


## Stand 11.12. – Browser-Test mit Backend (erledigt)
Getestet eingeloggt (XAMPP, Testsession „alle Module“): Moderator – alle 22 Tasks ohne Konsolenfehler; Teilnehmer – alle 22 Module über die Übersicht; Spiele interaktiv: Cool It (Level-Karte → Spiel, Pixi + Info-Popup), Find It (2 Pixi-Canvas), Move It (Fahrzeugwahl, Fahren, Gas 0→150 km/h), Shop It (Einzelspieler, Karte gespielt, KI zieht). Build ✓, ESLint 0 Fehler (8 alte Warnungen), vue-tsc 328 (alle alt), Locales vollständig.

Dabei gefundene und behobene Fehler:
- **Vue 3.5 „Maximum recursive updates exceeded“** bei jedem Task-Wechsel (Moderator): `chart.data = this.x` übergab reaktive Proxies an chart.js → in 23 Chart-Komponenten `toRaw(...)`.
- **Teilnehmer komplett kaputt** („Cannot access 'ContainerRender' before initialization“) durch zyklischen Import customPixiRenderer → GameObject → GameContainer → `initCustomPixiRenderer()` jetzt in `beforeCreate` von GameContainer, SpriteCanvas, DriveToLocation, LotteryMachine.
- **Slots (voting)**: Endlosschleife – Getter `waiting` und `heightCheck()` im Template haben State verändert → Getter rein, Ladebildschirm per `@Watch('waiting')`, Höhenmessung nach dem Mount.
- **Move It im Dev-Server**: `vue-three-round-slider/src` (rohe .vue) importiert CommonJS (object.assign, jquery, round-slider) → `optimizeDeps.include` in vite.config.mts.
- **API 400** `POST /tutorial_step/` mit `step: null` → addTutorialStep sendet Schritte ohne Namen nicht mehr; Übersetzung `error.api.general.Bad Request` ergänzt.
- **Pixi „BaseTexture managed by Assets was destroyed“**: Spritesheet-Unload (Pixi 7.4) zerstört das Bild, das Assets separat verwaltet → `spritesheetAsset.loader.unload` in utils/pixi.ts überschrieben (Frames zerstören, Bild über Loader entladen); zusätzlich eigener Sprite-Renderer in customPixiRenderer.ts, der Assets-Texturen beim Entfernen nicht zerstört.
- Element-Plus-Deprecations: `rows="3"` → `:rows` (5 Dateien), `el-radio(-button) :label` als Wert → `:value` (8 Dateien).

Noch offen / bekannt:
- ~~vue3-pixi 0.8 Bug pixi_application~~ → behoben per patch-package (`patches/vue3-pixi+0.8.5.patch`, wird über `postinstall` nach jedem `npm install` angewendet): `inheritParent` gibt jeder Pixi-App ein eigenes, von der Haupt-App erbendes provides-Objekt. Find It (2 Canvas) und Cool It ohne Warnung getestet. Patch entfällt mit Pixi 8.
- ParticlePlayer: `structuredClone` scheiterte an reaktiven Configs (Cool It Schnee/Hagel, „DataCloneError“) → `structuredClone(toRaw(config))`.
- **Phase 7 Fortsetzung (11.12.)**: vue3-pixi-Patch erweitert – `texture`- und `filters`-Props kommen als rohe Objekte (toRaw) bei Pixi an, statt als Vue-Proxys, die Pixi jeden Frame liest (gilt für alle Pixi-Elemente in allen Spielen). Bewusst NICHT geändert: `regionBodyList` (Matter rechnet mit den rohen Bodies, Proxy nur beim Rendern/Verschieben; das Template braucht die Reaktivität) und `enableSleeping` (Cool It: Moleküle ständig in Bewegung, Find It kaum Physik; schlafende Bodies könnten Sensor-Kollisionen verpassen → Spielverhalten-Risiko ohne messbaren Gewinn). Offen: FPS im echten Browser messen (VUE_APP_SHOW_FPS=true), GameContainer aufteilen.
- **vue-maplibre-gl 2 → 5.6, maplibre-gl 2 → 5.24** (11.12.; maplibre 6 wird von vue-maplibre-gl 5 noch nicht unterstützt): CSS von maplibre + vue-maplibre-gl jetzt global in utils/mapStyle.ts (v2 hat sie selbst eingebunden; das scoped @import in IdeaMap erreichte das maplibre-DOM nie). v5 importiert das reine Typ-Paket `geojson` zur Laufzeit → Vite-Alias auf src/utils/shims/geojson.ts. CustomMapMarker: mapSymbol liefert `ShallowRef<Map | undefined>`. Getestet: Cool It Level-Karte (Marker, Zoom-Control), Move It (Route-Layer, Minimap, Fahren), Map it. Warnung „ref is a reserved property“ ist damit weg.
- **Pixi 8 als eigene Phase** (nicht in Phase 2 enthalten): pixi.js 8 + vue3-pixi 1.x + pixi-filters 6 + @pixi-essentials/gradients 2; ~29 Dateien, ~90 Graphics-Aufrufe (beginFill/drawRect → rect().fill()), BaseTexture → TextureSource, eigene Renderer in customPixiRenderer.ts. Blocker: @pixi/particle-emitter hat keine Pixi-8-Version (Ersatz/Fork oder Eigenbau für ParticlePlayer nötig).
- vue-maplibre-gl: Warnung „ref is a reserved property“ (Bibliothek).
- FPS-Messung (Phase 7) im versteckten Browser-Pane nicht aussagekräftig (rAF gedrosselt) → im echten Browser mit VUE_APP_SHOW_FPS=true messen.
- Nächster Schritt: Phase 7 fortsetzen (FPS vorher/nachher, regionBodyList/backgroundSprite raw, GameContainer aufteilen) bzw. Pixi 8.

## Stand 11.12. – Abschlussrunde (knip, Typen, Sass, Icons, Vorladen)

- **knip-Bereinigung** (services/*, utils/*): 76 ungenutzte Funktionen/Konstanten gelöscht, 39 nur noch intern genutzte nicht mehr exportiert (≈ −1000 Zeilen in 39 Dateien). **Bewusst behalten (Entscheidung offen)**, obwohl knip sie als ungenutzt meldet: Fach-/Domänenlogik der Module – personalityTest-Calculation-Klassen, CommunicationType/LogisticsJobType, Move It Formeln/Karte/configCalculation, Cool It preRender, utils/turf.ts, utils/game/configParameter.ts sowie Enums/Typen. Liste: `npx knip --include exports`.
- **vue-tsc: 328 → 0 Fehler**, Typprüfung jetzt Teil von `npm run build` (`vue-tsc --noEmit && vite build`, einzeln: `npm run typecheck`). Werkzeuge: `declare x: typeof Y` für Template-Member aus `@Options`, `this.` aus Templates entfernt, Null-Guards; tsconfig ohne `node`-Typen (Browser-Code: `setTimeout` liefert `number`). Dabei gefundene echte Fehler:
  - Move It SelectChallenge: `.vehicle-info` ohne Fahrzeug → Absturz (jetzt `v-if="activeVehicle"`).
  - Cool It PlayLevel: `ray.gameObject.isSleeping` gab es nicht (immer undefined) → Strahlen gepoolter Objekte wurden weiter gezeichnet; jetzt `physcics.isSleeping`. `obstacle.texture.valid` auf URL-Strings abgesichert; Replay-Größe aus `$refs` als Methode (nicht reaktiv).
  - analytics.vue: Template mit nicht existierendem `item`/`colorTheme` (toter Block) entfernt. taskSelectionDropdown: `index` im Update-Modus fehlte (jetzt Prop). LevelBuilder: Klick-Event wurde als Levelname übergeben. missionmap Participant: doppelter `@click` zusammengeführt. TaskMoveSettings: `stateMessage` fehlte. Kategorisierung: `:id` an nicht existierende `category` gebunden (war immer null → entfernt). GameContainer `endPan` für TouchEvents typisiert. Highscore Move It: Werte-Typ ergänzt.
- **Sass `@import` → `@use`** (keine Dart-Sass-3-Warnungen mehr). Theme-Variablen über Alias `@theme` (vite.config.mts), `variables.scss` nutzt ihn selbst. CSS-Ausgabe beider Themes vor/nach verglichen: identisch (bis auf Scope-Hashes). **Befund:** Die Bulma-Overrides in `bulma.scss` ($primary, $link: white, …) wirken seit Bulma 1 nicht mehr (Bulma lädt sich per `@use`, globale Variablen kommen nicht an) – als Kommentar mit `@use … with (…)` dokumentiert, **Aktivieren ändert das Aussehen → Entscheidung offen**. Ebenso wirkungslos: die $--…-Variablen (Element Plus 1) in element-plus.scss. `if()`-Deprecation von Bulma 1.0.4 (neueste) per `silenceDeprecations` stumm.
- **FontAwesome-Subset**: `scripts/gen-icons.mjs` (läuft mit `npm run gen` vor dev/build) sammelt alle Strings aus src (.vue/.ts/.json) + Avatar-Symbole des Backends (AvatarSymbol.php) → `src/assets/icons/fontawesome-used.ts` (293 von 1966 solid, 45 von 257 regular). Haupt-Chunk **1.121 kB → 257 kB**. Geprüft: alle 91 Avatar-Symbole enthalten, alle Module (Teilnehmer + Moderator) ohne „Could not find icon“. Fehlt doch ein Icon (Name nirgends ausgeschrieben): in `EXTRA_ICONS` im Skript eintragen. **FontAwesome 7 bewusst nicht**: Icons werden dort standardmäßig fixed-width und einzelne Icons umbenannt/entfernt → sichtbare Layoutänderung überall, eigene Entscheidung.
- **Vorladen**: Session öffnen lädt bereits parallel (session, topics, public_screen gleichzeitig; tasks danach, weil topic-IDs nötig). **Topic-Ansicht hatte N+1**: nach `topic/:id/tasks/` lud jede Task-Karte ihre Task nochmal einzeln (22 GET + 22 OPTIONS). Jetzt befüllt die Task-Liste die Cache-Einträge `/task/:id/` (`CashEntry.seedRelated` → `seedEntry`, gelten als zum Start der Listen-Anfrage geladen → Change-Feed aktualisiert sie wie gewohnt; ungenutzte werden nach 2 min entfernt). Geprüft: keine Einzel-Anfragen mehr, Umbenennen einer Task kommt in Liste und Einzel-Eintrag live an. Teilnehmer-Übersicht hat kein N+1.
- Kleinigkeiten: `gen-module-config.mjs` schreibt config.json nur bei Änderung (sonst Reload des Dev-Servers bei jedem Build); talk: fehlende Analytics-Beschriftungen (de/en) ergänzt; optionale Einheiten in Analytics über `$te` (keine i18n-Warnungen mehr).
- Geprüft: Build ✓ (inkl. Typprüfung, beide Themes), ESLint 0 Fehler / 8 alte Warnungen, Locales 0 fehlend, Browser: alle 20 Module als Teilnehmer und Moderator ohne Fehler/Vue-Warnungen, Analytics, Cool It im Spiel. Verbleibend nur Fremd-Warnungen aus pixi-filters 5 (Pixi-7-Deprecations, entfallen mit Pixi 8).
- Offen: Pixi 8 (eigene Phase), Phase 7 Rest, Entscheidungen zu Bulma-Overrides, FontAwesome 7 und behaltenem Domänencode.

## Stand 11.12. – Lint + Unit-Tests

- **ESLint: 0 Fehler, 0 Warnungen** (`npm run lint` prüft jetzt src + tests). Die `this.loading;`/`this.waiting;`-Zeilen in mounted (brainhex, quiz, voting default/vote) waren Getter mit Seiteneffekt (Ladebildschirm ausblenden) → jetzt Methode `fadeOutLoadingScreen()`; in voting default zusätzlich per `@Watch('allIdeas.length')` (vorher implizit über das Template). Im Browser geprüft: Ladebildschirm blendet in allen vier Modulen aus wie zuvor.
- **Vitest 5 + happy-dom** (`vitest.config.mts` übernimmt vite.config.mts). `npm test` (einmal), `npm run test:watch`. 27 Tests unter `tests/unit/`:
  - `services/cash-service.spec.ts`: Laden/Teilen eines Eintrags, dataPreparation, Change-Feed (neu laden, ältere Änderungen ignorieren, Task-Datengruppen, Scope aus Daten, keine Callbacks bei gleichen Daten bzw. nach deregister), prefetchGet, Vorbefüllen der Tasks aus der Task-Liste. api und sync-service sind gemockt. Gegenprobe: Abschalten von Seeding bzw. Zeitvergleich lässt 4 Tests fehlschlagen.
  - `types/task.spec.ts`: convertTaskFromApi/ToApi (isActive ↔ state, v1State).
  - `scripts/generators.spec.ts`: config.json passt zur Ordnerstruktur und alle Komponenten existieren; Icon-Subset enthält alle `['fas'|'far', name]`-Icons des Codes, die Modul-Icons (mit iconPrefix, fac = eigene Icons) und alle Avatar-Symbole des Backends. Eigene tsconfig (`tests/unit/scripts/tsconfig.json`) mit Node-Typen, damit der App-Code keine Node-Typen sieht; `npm run typecheck` prüft beide.
- Hinweis: `getData()` wartet per `until()` (prüft alle 400 ms) – deshalb warten die Tests 500 ms statt mit Fake-Timern.

## Stand 11.12. – GameContainer aufgeteilt (Phase 7)

- `GameContainer.vue` 2.732 → 1.668 Zeilen (davon ~280 Template/Style). Logik in `src/components/shared/atoms/game/container/`:
  - `types.ts` (Enums/Interfaces; GameContainer.vue re-exportiert sie, Importe anderswo unverändert), `viewport.ts` (Hintergrundgröße, Offsets, Pan-Schritt inkl. Endlos-Umbruch, Prozentwerte für updateOffset), `physics.ts` (Engine/Runner, Bodies der GameObjects, Ränder, Kette, Wind), `regions.ts` (Kollisionsregionen), `rendering.ts` (Regionen/Collider zeichnen, Endlos-Textur, Minimap, Pre-Render), `input.ts` (Klick-Prozentwerte, mouseout-Prüfung).
  - **Bewusst zustandslose Funktionen statt Klassen**: Getter werden bei vue-class-component zu computed – ein computed über nicht-reaktive Klassenfelder (z. B. engine vor mounted) würde veraltete Werte cachen. Zustand, Props, Events und die von GameObject/ObjectPhysics/Cool It/LevelBuilder genutzte API (registerGameObject, mouseConstraint, activeObject, getBodyForId, sortBodies, totalPanDistance, …) bleiben unverändert am Component.
- Prüfung: 25 Unit-Tests (`tests/unit/game/container.spec.ts`); zusätzlich einmaliger Differenztest gegen den Originalcode (Hintergrundgröße, Offset-Bereich, Pan-Vektor/-Intervall, 5 Pan-Schritte inkl. Rand/Umbruch, Prozentwerte) mit 20.000 Zufallsfällen: identisch. Browser: Cool It (Auto-Pan, Endlos-Umbruch, Regionen bewegen sich mit, Wind, 41 Kollisionen/15 s, Pre-Render, sauberes Unmount), Find It (Minimap-Ziehen bewegt Ansicht und Objekte), Level-Editor Moderator (Pfeil-Pan, Stopp am Rand, Pfeil verschwindet, click-Event mit korrekten Prozentwerten). Nicht im Browser: Ketten-Modus (Move It CleanUpParticles, nur am Spielende erreichbar) – Logik per Unit-Test.
- **NaN-Ränder in Cool It behoben, Verhalten gleich**: Die Hintergrund-Ränder entstanden beim ersten Layout mit Größe 0 und wurden danach mit x/0 skaliert → NaN-Koordinaten, deshalb kollidierte nie etwas mit ihnen (Objekte laufen per Endlos-Panning/keepInside um). Fix: `physics.isValidBoundsSize` – Ränder werden erst mit gültiger Größe erzeugt. Damit das Spielverhalten gleich bleibt, gibt es die neue Prop `bordersCollide` (Default true); Cool It (PlayLevel.vue, tutorial/heat.vue) setzt sie auf false: Ränder werden berechnet und mitbewegt, aber nicht in die Physik-Welt gelegt. Betrifft nur CollisionBorderType.Background (Screen/None haben Fallback-Größe 100) → Find It und Level-Editor unverändert. Geprüft: 2 Unit-Tests, Browser (Hauptspiel + Tutorial: Ränder endlich, nicht in der Welt, 0 NaN-Bodies, alle 127 Objekte bleiben im Spiel).
- Offen in Phase 7: FPS-Messung (nur im echten Browser, VUE_APP_SHOW_FPS=true), backgroundSprite/regionBodyList raw, enableSleeping je Modul.

## Stand 11.12. – 500 beim Level-Ergebnis (Backend, Deadlock)

- **Ursache**: Am Levelende sendet Cool It (ebenso Find It/Move It/Shop It) `level_result`, `trace` und `state` parallel. Seit dem Change-Feed aktualisieren Trigger auf level_result/level_trace/task_state dieselben `sync_state`-Zeilen (Session + Task). Trace-Schreiben sperrt zuerst sync_state und will dann in `refreshLevelResult` die level_result-Zeile; das Ergebnis-Schreiben sperrt zuerst die level_result-Zeile und will dann sync_state → Deadlock (MariaDB 1213), das Opfer kam als 500 zurück. Zeitabhängig, daher nur gelegentlich (Apache-Log 11.12. 16:07:24). Mit zwei DB-Sitzungen (ROLLBACK) und gegen die laufende API nachgestellt.
- **Fix (api)**: `BaseManipulationServiceTrait::service` wiederholt die Transaktion bei Deadlock (1213) / Lock-Wait-Timeout (1205) bis zu 3× mit kurzer Zufallspause – nur, wenn keine äußere Transaktion offen ist (`TransactionInterface::inTransaction` neu). Geprüft: erzwungener Deadlock gegen die API → MariaDB bricht die API-Transaktion ab, Antwort trotzdem 201; API-Tests grün.
- **Fehler-Logging wieder aktiv** (Wunsch 11.12.): Die API loggte Serverfehler nirgends (seit „#backend: remove logging“ 2022 auskommentiert). Jetzt schreibt der Error-Handler 5xx- und Datenbankfehler mit Methode, Pfad, Status, Datei/Zeile und Backtrace nach `api/logs/error-<Datum>.log` (HandlerSetupTrait, ErrorMessageTrait::logError); 4xx (Validierung, Rechte) bleiben ungeloggt. Abgeschaltet über `$settings["error"]["log_errors"]`. Geprüft: 500 landet im Log, 400 nicht; API-Tests grün.

## Stand 16.12. – Select-Felder wie vor dem Element-Plus-Update

- Seit Element Plus 2.5 hat el-select eine eigene Struktur (.el-select__wrapper/.el-select__selection statt eines el-input mit .el-select__tags). Unsere Regeln in element-plus.scss griffen dadurch nicht mehr: Multiselect-Tags brachen in mehrere Zeilen um (Filter wurde höher), Tags hatten grauen Hintergrund, und Selects waren 32px statt 42px hoch wie die el-input-Felder (globale .el-input line-height 40px).
- element-plus.scss (.el-select): Tags einzeilig nebeneinander, Überlauf abgeschnitten (nur bei Tags, sonst würde der Wert eines Single-Selects weggeschnitten); Tag-Margins der globalen .el-tag-Regel im Select neutralisiert; min-height 42px für alle Selects (auch size large, auch mit Tags); Tag-Hintergrund wieder transparent.
- Betroffen: alle el-select (3 Multiselects: Ideenfilter aller Module, Sessionfilter, Input-Filter in TaskSettings). Geprüft: Filterleiste in allen 22 Moderator-Modulen der Testsession (Text, Multiselect, Sortierung jeweils 42px), Sessionübersicht (large), automatische Lesbarkeitsprüfung aller sichtbaren Selects (Wert vollständig sichtbar).

## Stand 16.12. – Find It: Lupe und Klickposition

- Die Lupe (BulgePinchFilter, strength 0.5) verzerrt nur das Bild: Objekte im Suchkreis werden weiter vom Mittelpunkt entfernt angezeigt, als sie sind; der Klick (Matter.Query.point in GameContainer.gameContainerClicked) traf die echte Position → Optik und Klick stimmten nicht überein.
- Fix: neue optionale GameContainer-Prop `inputPositionMapping` (rechnet die Klickposition vor dem Treffertest um, Standard: keine Umrechnung → andere Spiele unverändert). Find It (PlayState.magnifiedToRealPosition) übergibt die Formel des Filter-Shaders (`src/utils/game/bulgePinch.ts`, gleiche Rechnung wie @pixi/filter-bulge-pinch 5).
- Geprüft: Unit-Tests (Klick auf die angezeigte Position trifft das Objekt), Browser: Spiel mit und ohne Lupe gerendert und an 200 Punkten im Suchkreis verglichen – Pixel an der angezeigten Stelle = Pixel an der umgerechneten Stelle (mittlere Farbdifferenz 8,7 statt 61,6 bei der alten Klickposition).

## Stand 16.12. – Move It: Strecke, Kette, Füllstand

- **Strecke nicht markiert:** vue-maplibre-gl 5 deklariert `filter` der Layer als `[Boolean, Array]`; fehlt das Attribut, macht Vue daraus `false` → MapLibre blendet alle Features aus. Fix: `:filter="true"` an der `mgl-line-layer` in DriveToLocation.vue (einziger aktiver Layer im Projekt). Geprüft: Layer-Filter true, Linie gerendert, Screenshot.
- **Kette beim Aufräumen:** Logik war nach der GameContainer-Aufteilung unverändert; nur das gehaltene Molekül hat gleiche Moleküle eingesammelt, nicht die schon angehängten → beim Ziehen einer Kette wirkte das zufällig. Jetzt sammelt jedes Kettenglied (`physics.findNewChainBodies`), das neue Molekül wird an das berührte Glied gehängt (`physics.linkChainBodies`, `extendChain` entfernt). Unit-Tests angepasst; im Browser: Molekül, das nur das Kettenende berührt, wird angehängt.
- **Oranger Hintergrund ohne Moleküle:** `activeParticleCount` zählte Moleküle, die das Spielfeld verlassen hatten, ohne in den Pool zu kommen (durch `sleep-if-not-visible` statisch → `outside_drawing_space` kommt nicht mehr). `calculateActiveParticle` zählt nur noch Moleküle im Spielfeld und legt verirrte (nicht in Kette) als „outside“ in den Pool; neu berechnet auch sofort beim Einsammeln/Verlassen, nicht nur pro Spielschritt.

## Stand 17.12. – Level-Editor: Speichern immer sichtbar

- Speichern funktionierte (Button + Nachfrage beim Verlassen/Levelwechsel), war aber versteckt: Werkzeugleiste startet eingeklappt (erst „…“) und die Diskette erschien erst ab 6 Objekten (seit „unify level builder“).
- Jetzt (LevelBuilder.vue, betrifft alle Spiele mit Level-Editor): Diskette immer direkt unter „…“; unter 6 Objekten ausgegraut, Klick/Tooltip zeigt `shared.organism.game.levelBuilder.minCountForSave`. Nachfrage unverändert. Mindestanzahl: Teilnehmer weiterhin 6 (Münzen pro Level), Moderator ab 1 Objekt (neu angelegte Level blieben sonst bis zum 6. Objekt ausgegraut).
- Geprüft als Moderator: Diskette sichtbar ohne Aufklappen, mit 5 Objekten ausgegraut + Hinweis; vorher Speichern per Button und per Nachfrage (Drehung in DB) geprüft.

## Stand 17.12. – Gedrehte Objekte: Kollider und Randbegrenzung

- **Kollider (Edit- und Play-Mode, alle Spiele):** ObjectPhysics.isAdded skaliert den Body von der Standardgröße auf die echte Größe mit verschiedenen Faktoren für x/y; Matter.Body.scale skaliert entlang der Weltachsen → ein schon gedrehter Body wurde wieder „aufgestellt“ (Flasche 90°: Bild liegend, Kollider stehend). Neu `matterUtil.scaleBodyLocal` (zurückdrehen, skalieren, wieder drehen). Ebenso `updatePivot` (Anker ohne Drehung messen) und `copyBody` (Body.create drehte die schon gedrehten Vertices nochmal). Bestand schon vor der Überarbeitung.
- **Randbegrenzung im Editor:** LevelBuilder.ensurePositionVisibility nutzt die Bounding Box des gedrehten Objekts (`src/utils/game/rotatedBounds.ts`, inkl. gedrehtem Pivot); nach dem Drehen wird die Position neu geprüft.
- **Springen beim Anfassen am Rand:** Folge der alten Randprüfung (ungedrehte Maße, nur beim Verschieben geprüft): beim ersten Verschieben wurde ein liegendes Objekt am oberen/unteren Rand um ~4 % versetzt; jetzt 0. Zusätzlich dreht sich ein ohne Physik gezogenes Objekt (use-physic=false, Editor) nicht mehr durch die Maus-Feder (ObjectPhysics.gameObjectClicked: Trägheit unendlich), sonst blieb ein falscher Winkel und wurde mitgespeichert.
- Geprüft: Unit-Tests (tests/unit/game/rotatedBounds.spec.ts), Browser: Flasche 90° im Play-Tab Kollider 101×27 statt 27×101 (Bild 56×15); im Editor erreicht die liegende Flasche oben/unten den Rand (1,5 % statt 5,6 %).

## Stand 17.12. – Move It: Fahrzeuge freischalten

- Freischaltung: `requirementCount` je Fahrzeug (gameConfig.json) ≤ Anzahl abgeschlossener Spiele (Runs mit WIN/LOOS; abgebrochene Spiele bleiben IN_PROGRESS und zählen nicht).
- Fehler: nach jedem Spiel erzeugt reset() einen neuen TrackingManager, der zuerst den neuen Run anlegt und erst dann die Run-Liste lädt. Die Fahrzeugauswahl öffnete sich davor, und weil der TrackingManager nicht reaktiv ist, wurde vehicleList nie neu berechnet → immer nur Fahrzeuge mit requirementCount 0. Ebenso die Sterne je Fahrzeug (stepList).
- Fix: SelectChallenge hängt sich an callbackUpdateIterationList / callbackUpdateStepList und zählt `trackingUpdateCount` hoch (Abhängigkeit für vehicleList und getStarsForVehicle).
- Geprüft: Testteilnehmer mit 1 abgeschlossenem Spiel, „nochmal spielen“ 3×: direkt nach dem Öffnen 1 Fahrzeug, nach dem Laden 3 (sport, suv, compact); vorher blieb es bei 1.

## Stand 18.12. – Quiz-Diagramme: Balken verschoben

- Folge des Package-Updates (chart.js 4.4 → 4.6): ab 4.5 gruppiert der BarController die Balken nach Achsen-IDs (`Object.keys(scales)` → Strings) und sucht die ID des Datensatzes mit `indexOf`. Quiz, BrainHex und Persönlichkeitstest setzten `yAxisID: 1` (Zahl) → nicht gefunden (-1) → jeder Balken eine Kategorie zu weit oben (erster abgeschnitten, letzte Antwort/Frage scheinbar leer).
- Fix: `yAxisID: '1'` in den drei QuizResult.vue, dazu `scales['1'].stacked = true`, damit richtig/falsch wieder in einem gestapelten Balken je Zeile stehen (sonst nebeneinander als halbe Balken).
- Geprüft im Browser (Moderator, „first quiz“): Frage 1 und Übersicht, Balken auf Höhe ihrer Beschriftung, letzte Frage sichtbar. BrainHex/Persönlichkeitstest nicht im Browser angesehen (gleicher Code).

## Stand 18.12. – Checkboxen: Häkchen nicht zentriert

- Folge des Element-Plus-Updates (2.4 → 2.14): das Häkchen wird jetzt mit top/left 50 % und `translate(-45%, -60%)` im checked-Zustand zentriert; unsere globale Regel in element-plus.scss setzt weiter feste left/top-Werte → doppelt verschoben.
- Fix (global, betrifft alle el-checkbox: Quiz-Antworten, Teilnehmer-Einstellungen, Like-Modul, Baum in der Analyse): `.el-checkbox__input.is-checked .el-checkbox__inner::after { transform: rotate(45deg) scaleY(1); }` = bisherige Geometrie.
- Andere Checkbox-Arten (native/Bulma) gibt es im Projekt nicht. Geprüft im Browser bei den Quiz-Antworten.

## Stand 18.12. – Ideen groß anzeigen, Mission Control Ansichten

- Neu `IdeaDetailDialog.vue` (cards/): Idee groß im Dialog (Bild/Medien, Stichworte, ganze Beschreibung). Bild immer ganz (contain, img auf Boxgröße begrenzt, da die globale img-Regel height:auto hohe Bilder sonst abschnitt). Header kompakt (kein pre-line im Titel – das abschließende \n des Markdowns ergab eine Leerzeile; padding-bottom 0.5rem).
- IdeaCard öffnet ihn beim Klick (Prop `showDetailsOnClick`, Standard true), aber nur wenn die Karte keine andere Klick-Funktion hat: kein @click des Elternteils (z. B. Measures/Mission Map: Auswahl bzw. Unterstützungs-Dialog), nicht auswählbar (isSelectable). Links, Menü (…) und Aufklapp-Pfeil behalten ihre Funktion. Gilt damit überall, wo Ideenkarten ohne eigene Klick-Aktion angezeigt werden (Chat Storm, Idea Launch, Mission Control, …), Moderator und Teilnehmer.
- Mission Control (information/default) Teilnehmer: Umschalter „untereinander“ (volle Breite) / „Karten zum Wischen“ (el-carousel mit „1 / n“ wie die Move-It-Fahrzeuge, Wischen per Touch, Pfeile). Auswahl in localStorage (`missionControlViewMode`). Texte in information/default/locales.
- Geprüft im Browser: Teilnehmer Mission Control beide Ansichten, Wischen links/rechts, Dialog; Moderator Chat Storm Dialog mit Bild, Menü öffnet ohne Dialog.

## Stand 21.12. – Idea Map: Ideen groß anzeigen mit Pin

- Klick auf eine Ideenkarte selektiert bei der Idea Map weiterhin den Pin auf der Karte. Zum Vergrößern hat die Karte dort ein eigenes Symbol (expand) neben dem Menü: IdeaCard-Prop `showDetailsButton`, Tooltip-Key `moderator.organism.settings.ideaSettings.showDetails`.
- IdeaCard reicht einen Slot `details` an den IdeaDetailDialog weiter. Die Map-Module (ModeratorContent, PublicScreen, Participant) zeigen darin eine kleine IdeaMap (15rem hoch, nicht verschiebbar) mit dem Pin der Idee, selektiert eingefärbt.
- Beim Teilnehmer öffnet wie bisher der Klick auf die Karte den Dialog (dort gibt es keine Pin-Auswahl über die Karte).
- Dialog-Body ohne Padding (Bild und Text bündig mit dem Titel).

## Stand 21.12. – Modulkonfiguration: Input-Tabelle

- Problem: Die gewählten Filter-Status wurden als einzelne Tags angezeigt. Dadurch wurde die Filter-Spalte so breit wie die ganze Zeile, und Quelle und Sortierung bekamen nur ca. 60px (dazu ein horizontaler Scrollbalken).
- Die Tabelle nutzt jetzt `table-layout: fixed` mit festen Breiten (Topic 12rem, Filter 13rem, Sortierung 14rem, Max. Anzahl 12rem, Löschen 2.5rem). Die Quelle bekommt den Rest, Mindestbreite der Tabelle 48rem.
- Filter mit `collapse-tags` und `collapse-tags-tooltip` (erster Status plus „+n“, alle im Tooltip).
- Max. Anzahl: Schalter und Zahlenfeld in einem Flex-Wrapper statt `display: inline-flex` am td.
- Dialog breiter: 90% statt 80% der App-Breite, Klasse `task-settings-dialog` hebt das globale max-width von 60rem auf 80rem an.

## Stand 21.12. – Selection / Categorisation: Splitter, Scrollbars, Bilder

- Zwischen unselected | selected (Selection) und ohne Kategorie | Kategorien (Categorisation) liegt ein `el-splitter`. Startgrößen: 35 % bzw. 25 %, min 200px pro Seite.
- Die Splitter-Panels scrollen selbst und nur bei Bedarf. Das el-scrollbar mit fester Höhe ist weg, ebenso die berechneten Mindesthöhen (topDraggableStart, topCategoryColumns), die immer einen Scrollbalken erzwangen. Ein Grund dafür war auch der globale Abstand unter el-collapse (32px); den setzt `.fill-collapse` hier auf 0.
- Collapse, Items und Drop-Bereiche füllen die Panel-Höhe per Flex, damit überall abgelegt werden kann. Die Kategorie-Spalten bekommen die Panel-Höhe und scrollen einzeln.
- Die Panels sind in Element Plus Fragmente (Panel und Balken). Scoped-Klassen auf `el-splitter-panel` brauchen deshalb `:deep` unter der Splitter-Klasse.
- Bilder bei unselected / ohne Kategorie: Das Backend lieferte bei `/task/{id}/input` kein `media_count` (ViewRepository::getDetails). Dadurch lud das Frontend keine Medien. Die Abfrage hat jetzt den Join auf `idea_media_state` wie IdeaRepository (API-Änderung).

## Stand 21.12. – Selection / Categorisation: Splitter-Grenzen nach Inhalt

- unselected bzw. ohne Kategorie: höchstens 50 % und höchstens so breit, dass alle Ideen ohne Scrollen sichtbar sind. Das ist eine Schätzung aus den Kartenhöhen in Spalten zu 10rem. Mindestens eine Spalte (200px).
- Categorisation zusätzlich: Die Kategorien bekommen höchstens so viel Platz, wie alle Kategorie-Spalten mit ihrer min-width brauchen. Die linke Seite ist also mindestens Gesamtbreite minus Kategorienbreite. Widersprechen sich die Grenzen, gewinnt das Maximum der linken Seite, und die Kategorien bekommen den Rest.
- `el-splitter-panel` liest `min`/`max` nur beim Mounten. Deshalb steuern die Module die Größen selbst per `v-model:size`: gewünschte Breite (Start 35 % bzw. 25 %, danach die gezogene) begrenzt auf die aktuellen Grenzen. Neu berechnet wird beim Ziehen (`@resize`), per ResizeObserver (Splitter, linker Inhalt, Kategorie-Kopfzeile) und in `updated()`.
- Helper: `src/utils/splitterLimits.ts` (`neededColumnListWidth`, `neededColumnRowWidth`, `limitFirstPanel`, `sizeForPanel`), Test `tests/unit/splitterLimits.spec.ts`.
- `sizeForPanel`: Nach dem proportionalen Umskalieren bei Fenstergrößenänderung hat die Prop oft noch denselben Wert. Dann wird ein minimal anderer gesetzt, damit das Panel die Größe übernimmt.
- `.fill-collapse` hat min-height `calc(100% - 2px)`, weil sonst die Collapse-Ränder immer einen Scrollbalken um Bruchteile eines Pixels erzeugen.

## Stand 21.12. – Selection / Categorisation: Verschieben klarer, Undo

- Beim Ziehen: Alle möglichen Ziel-Listen bekommen einen gestrichelten Rahmen (`.is-dragging .drag-list`). Die aktuelle Ziel-Liste wird hervorgehoben (`:has(.drag-ghost)`). Der Platzhalter an der Einfügeposition ist gestrichelt und eingefärbt (`ghost-class="drag-ghost"`). Die Styles stehen global in global.scss.
- Die zuletzt verschobene Idee hat einen Rahmen und pulsiert kurz (`.last-moved-idea`) und wird in den sichtbaren Bereich gescrollt. Rahmen und Puls liegen als eigene Ebene über der Karte (`::after`, z-index 1, pointer-events none). Ein outline außen wurde links vom scrollenden Panel bzw. vom Spaltenlayout abgeschnitten, ein outline innen vom (positionierten) Bild verdeckt.
- Neue Komponente `DragUndo.vue` (moderator/molecules): zeigt „Zuletzt verschoben: Idee → Ziel“ (Klick auf die Idee scrollt zu ihr) und den Button Rückgängig, auch per Strg+Z (nicht in Eingabefeldern). Locale-Keys: `moderator.molecule.dragUndo`.
- Undo merkt sich beim Drag-Start die Listen. Selection: Die Selektion von vorher wird wiederhergestellt (neu Hinzugekommene entfernen, dann die alte Liste posten). Categorisation: Die Idee wird aus der Ziel-Kategorie entfernt und die Quell-Kategorie mit der alten Liste neu gepostet. Mehrere Schritte sind möglich. Kein Undo für das Ziehen auf „Neue Kategorie“.
- Die alte, nie aufgerufene History in Categorisation (`addToHistory` / `executeHistoryStep`) ist unverändert geblieben.
- vue-class-component: Eine Pfeilfunktion als Klassenfeld sieht die Props nicht (`this` ist die rohe Instanz). Den Tastatur-Listener deshalb in `mounted` binden.

## Stand 21.12. – Selection / Categorisation: Splitter-Strich sichtbarer

- Beide Splitter haben die zusätzliche Klasse `idea-splitter`. Die Styles stehen global in global.scss, weil die Splitter-Bar ein Fragment von el-splitter ist.
- Der Strich ist 3px breit, in Primärfarbe und halbtransparent. In der Mitte sitzt ein Griff: abgerundet, mit Punkten und Schatten. Dafür wird das `::after` von Element Plus genutzt, das sonst nur bei lazy-Splittern angezeigt wird.
- Bei Hover und beim Ziehen werden Strich und Griff in der Highlight-Farbe hervorgehoben, der Griff wird etwas größer. Der Cursor ist `col-resize`.

## Stand 21.12. – Selection / Categorisation: Splitter ließ sich nicht verschieben

- Ursache 1 (Categorisation): Die Breite, die die Kategorien brauchen, wurde als **Minimum** der linken Seite verwendet. Zusammen mit dem Maximum (so breit, wie die unkategorisierten Ideen brauchen) blieb kein Spielraum, der Splitter sprang zurück. Jetzt ist es ein **Maximum**: links max. 50 %, max. so breit wie die Ideen brauchen, max. so breit, dass alle Kategorien sichtbar bleiben, mindestens aber eine Spalte (200px).
- Ursache 2 (beide): `updateSplitSizes` lief bei jedem `@resize` während des Ziehens und setzte die Größe neu. Dadurch folgte der Strich der Maus nur halb und ruckelte. Jetzt gilt während des Ziehens nur das Element-Plus-min/max (`@resize-start` setzt `splitterDragging`). Die Inhaltsgrenzen greifen erst bei `@resize-end`. Wer über die Grenze hinauszieht, dem springt der Strich beim Loslassen auf die Grenze zurück.
- Geprüft mit simulierten Maus-Events bei 1600px: Der Strich folgt der Maus 1:1 in beide Richtungen.

## Stand 21.12. – Splitter: kein Zurückspringen, Grenze schon beim Ziehen

- Wunsch: Der Strich soll nach dem Loslassen nicht zurückspringen und nicht weiter ziehbar sein, als er am Ende bleibt. Die linke Seite darf größer sein als nötig, wenn rechts Platz ist.
- Element Plus liest die Drag-Grenzen live aus der reaktiven Panel-Kopie (`panels[i].max` im Splitter-Kontext), nicht aus den Props. `setSplitterPanelMax` (utils/splitterLimits.ts) setzt dort das Inhalts-Maximum. Der Kontext wird über `instance.provides` gefunden, per Symbol-Beschreibung `splitterRootContextKey`, weil Element Plus den Key nicht exportiert. Bei einem EP-Update prüfen!
- Das Maximum wird bei `@resize-start` neu berechnet. Der gezogene Wert bleibt danach stehen. Neu begrenzt wird erst, wenn sich das Layout ändert (`splitLayoutKey`: Gesamtbreite und Anzahl sichtbarer Karten bzw. Spalten). So springt der Strich auch nicht durch kleine Umbrüche der Karten nach dem Ziehen.
- `firstPanelMax`: mindestens 200px, höchstens 50 %. Selection: so breit, wie die unselected Ideen brauchen, oder breiter, solange die Selection ihre benötigte Breite behält. Categorisation: höchstens so breit, dass alle Kategorien sichtbar bleiben (die eigene Breite zählt nicht).
- Geprüft bei 1600px mit Maus-Events. Categorisation: Der Drag stoppt bei 477px, bleibt stehen, keine horizontale Scrollbar bei den Kategorien. Selection: Drag bis 50 % (Selection hat Platz), bleibt stehen.

## Stand 21.12. – Move It: Modul-Statistik fehlte

- Symptom: Im Statistik-Dialog von Move It kam nur das allgemeine Diagramm (TaskStatistic), die Move-It-Auswertungen (Highscore je Fahrzeug, Diagramme pro Fahrzeug, Navigation usw.) fehlten. Die Daten waren da: `level_trace` ist vollständig aus v1 migriert.
- Ursache: zirkulärer Import `SelectChallenge.vue → ParticipantHistory.vue → DriveToLocation.vue → SelectChallenge.vue`. DriveToLocation nutzt `NavigationType` schon bei der Klassendefinition (`@Prop({ default: NavigationType.joystick })`). Wird zuerst SelectChallenge geladen (wie aus ModuleStatistic), ist das Enum noch nicht initialisiert: „Cannot access NavigationType before initialization“. `defineAsyncComponent` schluckt den Fehler, deshalb kam nichts in der Konsole. Im Spiel fiel es nicht auf, weil dort DriveToLocation zuerst geladen wird. Unter Webpack war die Ladereihenfolge anders, deshalb ist der Fehler wohl erst mit Vite aufgetreten.
- Fix: `NavigationType` / `MovingType` stehen jetzt in `moveit/utils/navigation.ts`. `timeScaleFactor`, `intervalCalculationTime` und `drivingStepTime` stehen in `moveit/utils/consts.ts`. Die Komponenten importieren nichts mehr voneinander außer den Komponenten selbst.
- Geprüft: Statistik von „move it“ (Task 6d30cb4c…, 310 Steps) zeigt Highscore und 24 Diagramme. Alle Move-It-Dateien laden auch einzeln in frischer Seite.
- Ebenfalls behoben: coolit (`SelectLevel.vue ↔ output/Participant.vue`) und findit (`SelectState.vue`, `LevelStatistic.vue ↔ output/Participant.vue`) hatten denselben Zyklus über das Enum `GameStep`. Es steht jetzt in `coolit/utils/gameStep.ts` bzw. `findit/utils/gameStep.ts`. Ein Import-Scan zeigt in den Modulen keine Zyklen mehr. Die übrigen Treffer betreffen nur Typen, Services und die Game Engine, und keiner davon wirkt beim Laden.

## TODO später (entschieden 11.12.: vorerst nicht umsetzen)

Vorgabe: **optisch darf sich nichts ändern.** Daher bleiben 1–3 wie sie sind; Pixi 8 wird ebenfalls verschoben.

- [ ] **Bulma-Overrides** in `src/assets/styles/bulma.scss`: wirken seit Bulma 1 nicht (auskommentiertes `@use "bulma/sass" with (…)` liegt bereit). Aktivieren ändert das Aussehen (z. B. $link: white, $primary) → nur zusammen mit einer Design-Prüfung. Gleiches gilt für die wirkungslosen $--…-Variablen (Element Plus 1) in element-plus.scss.
- [ ] **FontAwesome 7**: Icons dort standardmäßig fixed-width, einzelne umbenannt/entfernt → Layoutänderungen. Beim Upgrade: Abstände prüfen (ggf. `fa-width-auto`), `npm run gen:icons` neu laufen lassen, Konsole auf „Could not find icon“ prüfen. Bis dahin auf 6.7.x bleiben.
- [ ] **Domänencode, den knip als ungenutzt meldet** (personalityTest-Calculation-Klassen, CommunicationType/LogisticsJobType, Move It Formeln/Karte/configCalculation, Cool It preRender, utils/turf.ts, Enums/Typen): mit den Modul-Verantwortlichen klären, ob noch gebraucht; sonst löschen. Liste: `npx knip --include exports`.
- [ ] **Pixi 8** (eigene Phase): pixi.js 8 + vue3-pixi 1.x + pixi-filters 6 + @pixi-essentials/gradients 2; ~29 Dateien, ~90 Graphics-Aufrufe (beginFill/drawRect → rect().fill()), BaseTexture → TextureSource, eigener Renderer (customPixiRenderer). Danach entfallen `patches/vue3-pixi+0.8.5.patch` und die pixi-filters-Deprecations. Optisch 1:1 halten (Screenshots vorher/nachher je Spiel).

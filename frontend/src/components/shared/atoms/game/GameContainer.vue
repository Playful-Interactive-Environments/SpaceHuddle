<template>
  <div
    ref="gameContainer"
    id="gameContainer"
    class="gameContainer"
    :style="{
      '--game-width': `${gameWidth}px`,
      '--game-height': `${gameHeight}px`,
    }"
    @mouseup="endPan"
    @mouseout="endPan"
    @touchend="endPan"
    v-loading="!isContainerReady"
  >
    <Application
      :width="gameWidth"
      :height="mapHeight"
      :backgroundColor="backgroundColor"
      :backgroundAlpha="backgroundAlpha"
      v-if="ready && backgroundMovement === BackgroundMovement.Map"
    >
      <sprite
        v-if="backgroundSprite && backgroundSprite.valid"
        :texture="backgroundSprite"
        :anchor="0"
        :alpha="0.5"
        :width="gameWidth"
        :height="mapHeight"
        :x="0"
        :y="0"
      ></sprite>
      <Graphics
        v-if="backgroundPositionOffset && backgroundPositionOffset.length === 2"
        :x="gameObjectOffsetRelativeToBackground[0] * mapScale"
        @render="drawDisplayRegion"
        @pointermove="moveDisplayArea"
      />
    </Application>
    <Application
      ref="pixi"
      id="pixiContainer"
      :width="gameWidth"
      :height="gameDisplayHeight"
      v-if="ready"
      :backgroundColor="backgroundColor"
      :backgroundAlpha="backgroundAlpha"
      :transparent="transparent"
      @pointerdown="gameContainerClicked"
      @pointerup="gameContainerReleased"
    >
      <container
        v-if="$slots.preRender && backgroundSprite"
        :gameContainer="this"
        @render="preRenderData"
      >
        <sprite
          v-if="backgroundSprite && backgroundSprite.valid"
          :texture="backgroundSprite"
          :anchor="0.5"
          :width="backgroundTextureSize[0]"
          :height="backgroundTextureSize[1]"
          :x="backgroundPositionOffset[0]"
          :y="backgroundPositionOffset[1]"
        ></sprite>
        <slot name="preRender"></slot>
      </container>
      <container :filters="pixiFilterList ?? undefined" :gameContainer="this">
        <sprite
          v-if="
            backgroundTexturePositionSprite &&
            backgroundTexturePositionSprite.valid &&
            (!$slots.preRender || preRendered)
          "
          :texture="backgroundTexturePositionSprite"
          :anchor="0.5"
          :width="backgroundTexturePositionSize[0]"
          :height="backgroundTexturePositionSize[1]"
          :x="backgroundTexturePosition[0]"
          :y="backgroundTexturePosition[1]"
          :filters="pixiFilterListBackground ?? undefined"
        ></sprite>
        <container
          v-for="region of regionBodyList"
          :key="region.body.id"
          :x="region.body.position.x"
          :y="region.body.position.y"
        >
          <Graphics
            v-if="region.body"
            @render="drawRegion($event, region)"
            :x="0"
            :y="0"
            :width="region.size[0]"
            :height="region.size[1]"
            :filters="region.region.filter"
          ></Graphics>
          <text
            v-if="region.region.text && showRegionText"
            :anchor="[region.anchor, 0]"
            :style="{ fontFamily: 'Arial', fontSize: 34, fill: '#ffffff' }"
            :scale="textScaleFactor"
            :x="calculateRegionTextPosition(region)"
          >
            {{ region.region.text }}
          </text>
        </container>
        <slot :itemProps="{ engine: engine }"></slot>
        <container
          v-if="
            collisionBorders !== CollisionBorderType.None &&
            borders &&
            showBounds
          "
        >
          <container
            v-if="borders.bottom"
            :x="borders.bottom.position.x"
            :y="borders.bottom.position.y"
          >
            <Graphics
              @render="drawBorder($event, borders.bottom)"
              :x="0"
              :y="0"
              :width="getBodyWidth(borders.bottom)"
              :height="getBodyHeight(borders.bottom)"
            ></Graphics>
          </container>
          <container
            v-if="borders.top"
            :x="borders.top.position.x"
            :y="borders.top.position.y"
          >
            <Graphics
              @render="drawBorder($event, borders.top)"
              :x="0"
              :y="0"
              :width="getBodyWidth(borders.top)"
              :height="getBodyHeight(borders.top)"
            ></Graphics>
          </container>
          <container
            v-if="borders.left"
            :x="borders.left.position.x"
            :y="borders.left.position.y"
          >
            <Graphics
              @render="drawBorder($event, borders.left)"
              :x="0"
              :y="0"
              :width="getBodyWidth(borders.left)"
              :height="getBodyHeight(borders.left)"
            ></Graphics>
          </container>
          <container
            v-if="borders.right"
            :x="borders.right.position.x"
            :y="borders.right.position.y"
          >
            <Graphics
              @render="drawBorder($event, borders.right)"
              :x="0"
              :y="0"
              :width="getBodyWidth(borders.right)"
              :height="getBodyHeight(borders.right)"
            ></Graphics>
          </container>
        </container>
      </container>
      <container v-if="showAllEnginColliders">
        <Graphics
          @render="drawAllCollider($event)"
          :x="0"
          :y="0"
          :width="gameWidth"
          :height="gameDisplayHeight"
        ></Graphics>
      </container>
    </Application>
    <div
      class="navigation-overlay overlay-right"
      v-if="
        backgroundMovement === BackgroundMovement.Pan &&
        (backgroundPositionOffsetMin[0] < backgroundPositionOffset[0] ||
          endlessPanning)
      "
    >
      <font-awesome-icon
        icon="circle-chevron-right"
        @mousedown="beginPan([-manualPanSpeed, 0])"
        @touchstart="beginPan([-manualPanSpeed, 0])"
      />
    </div>
    <div
      class="navigation-overlay overlay-left"
      v-if="
        backgroundMovement === BackgroundMovement.Pan &&
        (backgroundPositionOffsetMax[0] > backgroundPositionOffset[0] ||
          endlessPanning)
      "
    >
      <font-awesome-icon
        icon="circle-chevron-left"
        @mousedown="beginPan([manualPanSpeed, 0])"
        @touchstart="beginPan([manualPanSpeed, 0])"
      />
    </div>
    <div
      class="navigation-overlay overlay-up"
      v-if="
        backgroundMovement === BackgroundMovement.Pan &&
        (backgroundPositionOffsetMax[1] > backgroundPositionOffset[1] ||
          endlessPanning)
      "
    >
      <font-awesome-icon
        icon="circle-chevron-up"
        @mousedown="beginPan([0, manualPanSpeed])"
        @touchstart="beginPan([0, manualPanSpeed])"
      />
    </div>
    <div
      class="navigation-overlay overlay-down"
      v-if="
        backgroundMovement === BackgroundMovement.Pan &&
        (backgroundPositionOffsetMin[1] < backgroundPositionOffset[1] ||
          endlessPanning)
      "
    >
      <font-awesome-icon
        icon="circle-chevron-down"
        @mousedown="beginPan([0, -manualPanSpeed])"
        @touchstart="beginPan([0, -manualPanSpeed])"
      />
    </div>
    <div v-if="showFPS" class="frameInfo">
      {{ Math.round(1000 / frameDelta) }}fps
    </div>
  </div>
</template>

<script lang="ts">
import initCustomPixiRenderer from '@/utils/game/customPixiRenderer';
import { Options, Vue } from 'vue-class-component';
import { markRaw, toRaw } from 'vue';
import { Prop, Watch } from 'vue-property-decorator';
import * as Matter from 'matter-js/build/matter';
import { Application } from 'vue3-pixi';
import { EventType } from '@/types/enum/EventType';
import GameObject, {
  FastObjectBehaviour,
} from '@/types/game/gameObject/GameObject';
import { bounceCategory } from '@/types/game/gameObject/ObjectPhysics';
import { SpaceObject } from '@/types/game/sprite/SpaceObject';
import * as PIXI from 'pixi.js';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { ObjectSpaceType } from '@/types/enum/ObjectSpaceType';
import * as pixiUtil from '@/utils/pixi';
import * as matterUtil from '@/utils/matter';
import { delay, until } from '@/utils/wait';
import { registerDomElement, unregisterDomElement } from '@/vunit';
import * as TWEEDLE from 'tweedle.js';
import {
  BackgroundMovement,
  BackgroundPosition,
  CollisionBorderType,
  CollisionBounds,
  CollisionRegion,
  CollisionRegionData,
  Vec2,
} from './container/types';
import * as viewport from './container/viewport';
import * as physics from './container/physics';
import * as regions from './container/regions';
import * as rendering from './container/rendering';
import * as input from './container/input';

/* eslint-disable @typescript-eslint/no-explicit-any*/

// The GameContainer shows a pixi application with a matter.js physics world.
// The logic lives in ./container (viewport, physics, regions, rendering,
// input) as stateless functions; this component keeps the (reactive) state,
// the props / events and the API used by GameObject, SpaceObject and modules.

export { BackgroundMovement, BackgroundPosition, CollisionBorderType };
export type { CollisionRegion };

@Options({
  // registers the custom pixi elements (GameObject, SpriteConverter, ...) once.
  // Not at module level: customPixiRenderer -> GameObject -> GameContainer is a
  // circular import, so the call has to wait until all modules are evaluated.
  beforeCreate() {
    initCustomPixiRenderer();
  },
  computed: {
    BackgroundMovement() {
      return BackgroundMovement;
    },
  },
  components: {
    FontAwesomeIcon,
    Application,
  },
  emits: [
    'initEngine',
    'initRenderer',
    'update:width',
    'update:height',
    'click',
    'gameObjectClick',
    'update:selectedObject',
    'update:offset',
    'updateOffset',
    'backgroundSizeChanged',
    'containerReady',
    'sizeReady',
  ],
})
class GameContainer extends Vue {
  // provided by @Options (computed / methods); declared for type checking only
  declare BackgroundMovement: typeof BackgroundMovement;

  //#region props
  @Prop({ default: true }) readonly hasMouseInput!: boolean;
  @Prop({ default: true }) readonly detectCollision!: boolean;
  @Prop({ default: true }) readonly useGravity!: boolean;
  @Prop({ default: [0, 1, 0] }) readonly gravity!: [number, number, number];
  @Prop({ default: 0 }) readonly windForce!: number;
  @Prop({ default: false }) readonly useObjectPooling!: boolean;
  @Prop({ default: CollisionBorderType.Screen })
  readonly collisionBorders!: CollisionBorderType;
  @Prop({ default: 0 }) readonly borderDelta!: number;
  @Prop({ default: 1 }) readonly borderCategory!: number;
  @Prop({ default: false }) readonly activatedObjectOnRegister!: boolean;
  @Prop({ default: undefined }) readonly width!: number | undefined;
  @Prop({ default: undefined }) readonly height!: number | undefined;
  @Prop({ default: [0, 0] }) readonly offset!: [number, number];
  @Prop({ default: '#f4f4f4' }) readonly backgroundColor!: string;
  @Prop({ default: 1 }) readonly backgroundAlpha!: number;
  @Prop({ default: null }) readonly backgroundTexture!: string | null;
  @Prop({ default: BackgroundPosition.Cover })
  readonly backgroundPosition!: BackgroundPosition;
  @Prop({ default: BackgroundMovement.None })
  readonly backgroundMovement!: BackgroundMovement;
  @Prop({ default: false }) readonly endlessPanning!: boolean;
  @Prop({ default: false }) readonly transparent!: boolean;
  @Prop({ default: null }) readonly selectedObject!: GameObject | null;
  @Prop({
    default: undefined,
  })
  readonly collisionsFilter!:
    ((collision: Matter.Collision) => boolean) | undefined;
  @Prop({ default: false }) readonly combinedActiveCollisionToChain!: boolean;
  @Prop({ default: [] }) readonly collisionRegions!: CollisionRegion[];
  @Prop({ default: false }) readonly showBounds!: boolean;
  @Prop({ default: false }) readonly showAllEnginColliders!: boolean;
  @Prop({ default: null }) readonly pixiFilterList!: any[] | null;
  @Prop({ default: null }) readonly pixiFilterListBackground!: any[] | null;
  @Prop({ default: 0.4 }) readonly autoPanSpeed!: number;
  @Prop({ default: [1, 0] }) readonly autoPanDirection!: [number, number];
  @Prop({ default: 2 }) readonly manualPanSpeed!: number;
  @Prop({ default: false }) readonly resetPositionOnSpeedChanged!: boolean;
  @Prop({ default: false }) readonly enableSleeping!: boolean;
  @Prop({ default: false }) readonly waitForDataLoad!: boolean;
  @Prop({ default: true }) readonly usePreCalculation!: boolean;
  @Prop({ default: true }) readonly showRegionText!: boolean;
  // false: the borders of collisionBorders are calculated and moved with the
  // background, but not added to the physics world (nothing collides with them)
  @Prop({ default: true }) readonly bordersCollide!: boolean;
  // optional: converts a click position before the hit test, e.g. when a filter (magnifier)
  // displays the content at another position than it is
  @Prop({ default: null }) readonly inputPositionMapping!:
    ((position: { x: number; y: number }) => { x: number; y: number }) | null;
  //#endregion props

  //#region variables
  ready = false;
  preRendered = false;
  gameWidth = 0;
  gameHeight = 0;
  backgroundSprite: PIXI.Texture | null = null;
  backgroundSpriteEndlessPanning: PIXI.Texture | null = null;
  textureToken = pixiUtil.createLoadingToken();

  canvasPosition: [number, number] = [0, 0];
  engine!: typeof Matter.Engine;
  runner!: typeof Matter.Runner;
  mouseConstraint!: typeof Matter.MouseConstraint;
  hierarchyObserver!: MutationObserver;
  app: PIXI.Application | null = null;
  regionBodyList: CollisionRegionData[] = [];

  // markRaw: these lists are iterated every physics frame; reactive proxies around
  // pixi / matter objects would make each property access go through Vue
  gameObjects: GameObject[] = markRaw([]);
  spaceObjects: SpaceObject[] = markRaw([]);
  activeObject: GameObject | null = null;
  activeComposition: Matter.Composite | null = null;

  loading = false;

  backgroundPositionOffset: [number, number] = [0, 0];
  backgroundPositionOffsetMin: [number, number] = [0, 0];
  backgroundPositionOffsetMax: [number, number] = [0, 0];
  backgroundTextureSize: [number, number] = [100, 100];
  CollisionBorderType = CollisionBorderType;

  freePoolBody: { [key: string]: Matter.Body[] } = markRaw({});
  //#endregion variables

  //#region get
  get showFPS(): boolean {
    return JSON.parse(import.meta.env.VUE_APP_SHOW_FPS);
  }

  get isBackgroundLoaded(): boolean {
    if (this.backgroundTexture)
      return !!this.backgroundSprite && !!this.backgroundSprite.orig;
    return true;
  }

  get backgroundTextureAspect(): number {
    if (this.backgroundSprite && this.backgroundSprite.orig)
      return (
        this.backgroundSprite.orig.width / this.backgroundSprite.orig.height
      );
    return -1;
  }

  get mapHeight(): number {
    if (
      this.backgroundMovement === BackgroundMovement.Map &&
      this.backgroundTextureAspect > 0
    )
      return this.gameWidth / this.backgroundTextureAspect;
    return 0;
  }

  get isGameDisplayHeightReady(): boolean {
    return !(
      this.backgroundMovement === BackgroundMovement.Map &&
      this.backgroundTextureAspect <= 0
    );
  }

  get gameDisplayHeight(): number {
    return this.gameHeight - this.mapHeight;
  }

  get mapScale(): number {
    return this.mapHeight / this.gameDisplayHeight;
  }

  get screenSize(): Vec2 {
    return [this.gameWidth, this.gameDisplayHeight];
  }

  getBackgroundAspect(): number {
    if (this.backgroundTextureAspect > 0) return this.backgroundTextureAspect;
    return this.gameWidth / this.gameDisplayHeight;
  }

  get backgroundTexturePosition(): [number, number] {
    return viewport.backgroundTexturePosition(
      this.backgroundPositionOffset,
      this.backgroundTextureSize,
      this.endlessPanning,
      this.backgroundMovement,
      this.autoPanDirection
    );
  }

  get backgroundTexturePositionSize(): [number, number] {
    return viewport.backgroundTexturePositionSize(
      this.backgroundTextureSize,
      this.endlessPanning,
      this.backgroundMovement,
      this.autoPanDirection
    );
  }

  get backgroundTexturePositionSprite(): PIXI.Texture | null {
    const valid = (texture: PIXI.Texture | null): texture is PIXI.Texture =>
      !!texture && texture.valid;
    if (this.usePreCalculation) {
      if (this.endlessPanning && valid(this.preRenderTextureEndless))
        return this.preRenderTextureEndless;
      if (valid(this.preRenderTexture)) return this.preRenderTexture;
    }
    if (this.endlessPanning && valid(this.backgroundSpriteEndlessPanning))
      return this.backgroundSpriteEndlessPanning;
    if (!this.endlessPanning && valid(this.backgroundSprite))
      return this.backgroundSprite;
    return null;
  }

  getGameObjectForBody(body: Matter.Body): GameObject | null {
    if (!body) return null;
    return (
      this.gameObjects.find(
        (obj) => obj.physcics.body && obj.physcics.bodyId === body.id
      ) ?? null
    );
  }

  getBodyForId(id: number): Matter.Body | null {
    return physics.findBody(
      this.engine,
      this.combinedActiveCollisionToChain ? this.activeComposition : null,
      id
    );
  }

  getCollisionRegionForBody(body: Matter.Body): CollisionRegion | null {
    if (!body) return null;
    const obj = this.regionBodyList.find(
      (obj) => obj.body && obj.body.id === body.id
    );
    return obj ? obj.region : null;
  }

  getBodyWidth(body: Matter.Body): number {
    return physics.bodyWidth(body);
  }

  getBodyHeight(body: Matter.Body): number {
    return physics.bodyHeight(body);
  }

  get backgroundPositionOffsetCircle(): [number, number] {
    return viewport.circleOffset(
      this.backgroundPositionOffset,
      this.backgroundTextureSize
    );
  }

  get gameObjectOffsetRelativeToBackground(): [number, number] {
    return viewport.offsetRelativeTo(
      this.backgroundTextureSize,
      this.backgroundPositionOffset
    );
  }

  get gameObjectOffsetRelativeToScreen(): [number, number] {
    return viewport.offsetRelativeTo(
      this.screenSize,
      this.backgroundPositionOffset
    );
  }

  get gameObjectOffsetRelativeToScreenMin(): [number, number] {
    const offset = viewport.offsetRelativeTo(
      this.screenSize,
      this.backgroundPositionOffsetMin
    );
    return [-offset[0], -offset[1]];
  }

  get gameObjectOffsetRelativeToScreenMax(): [number, number] {
    const offset = viewport.offsetRelativeTo(
      this.screenSize,
      this.backgroundPositionOffsetMax
    );
    return [-offset[0], -offset[1]];
  }

  get gameObjectOffsetRelativeToBackgroundCircle(): [number, number] {
    return viewport.offsetRelativeTo(
      this.backgroundTextureSize,
      this.backgroundPositionOffsetCircle
    );
  }

  get gameObjectOffsetRelativeToScreenCircle(): [number, number] {
    return viewport.offsetRelativeTo(
      this.screenSize,
      this.backgroundPositionOffsetCircle
    );
  }

  get visibleScreenMin(): [number, number] {
    return [0, 0];
  }

  get visibleScreenMax(): [number, number] {
    return [this.gameWidth, this.gameDisplayHeight];
  }

  get textScaleFactor(): number {
    return this.gameWidth / 700;
  }

  get isContainerReady(): boolean {
    return this.ready && !this.loading && !this.waitForDataLoad;
  }

  get autoPanX(): boolean {
    return Math.abs(this.autoPanDirection[0]) > 0;
  }

  get autoPanY(): boolean {
    return Math.abs(this.autoPanDirection[1]) > 0;
  }

  get useDefaultBoundsX(): boolean {
    return viewport.usesDefaultBounds(
      this.backgroundMovement,
      this.autoPanDirection[0]
    );
  }

  get useDefaultBoundsY(): boolean {
    return viewport.usesDefaultBounds(
      this.backgroundMovement,
      this.autoPanDirection[1]
    );
  }

  get boundsScaleFactor(): [number, number] {
    return [this.useDefaultBoundsX ? 1 : 3, this.useDefaultBoundsY ? 1 : 3];
  }

  getBoundsSize(collisionBorders: CollisionBorderType): Vec2 {
    return viewport.boundsSize(
      collisionBorders,
      this.screenSize,
      this.backgroundTextureSize,
      this.endlessPanning,
      this.backgroundMovement,
      this.boundsScaleFactor
    );
  }

  get boundsWidth(): number {
    return this.getBoundsSize(this.collisionBorders)[0];
  }

  get boundsHeight(): number {
    return this.getBoundsSize(this.collisionBorders)[1];
  }

  calculateRegionTextPosition(region: CollisionRegionData): number {
    const result = viewport.regionTextPosition(region as any, this.gameWidth);
    if (result.anchor !== null) region.anchor = result.anchor;
    return result.x;
  }
  //#endregion get

  //#region watch
  @Watch('collisionRegions', { immediate: true })
  async onCollisionRegionChanged(): Promise<void> {
    this.regionBodyList = regions.createRegionDataList(
      this.collisionRegions,
      this.endlessPanning,
      this.backgroundMovement
    );
  }

  @Watch('activeObject', { immediate: true })
  onActiveObjectChanged(): void {
    if (this.combinedActiveCollisionToChain && this.activeComposition) {
      if (!this.activeObject) {
        this.clearChain();
      } else {
        this.addChainObject(this.activeObject);
        if (this.mouseConstraint && this.mouseConstraint.body === null) {
          this.mouseConstraint.body = this.activeObject.physcics.body;
        }
      }
    }
  }

  @Watch('backgroundTexture', { immediate: true })
  onBackgroundTextureChanged(): void {
    if (!this.backgroundTexture) return;
    pixiUtil
      .loadTexture(this.backgroundTexture, this.textureToken)
      .then(async (sprite) => {
        this.backgroundSprite = sprite;
        this.calculateBackgroundSize();
        this.backgroundSpriteEndlessPanning =
          await this.createBackgroundTexture(sprite);
      });
  }

  @Watch('autoPanSpeed', { immediate: true })
  onAutoPanSpeedChanged(): void {
    if (this.autoPlayIsRunning)
      this.startAutoPan(this.resetPositionOnSpeedChanged);
  }

  @Watch('waitForDataLoad', { immediate: true })
  onWaitForDataLoadChanged(): void {
    if (this.isContainerReady) this.$emit('containerReady');
  }

  @Watch('borderCategory', { immediate: true })
  onBorderCategoryChanged(): void {
    if (this.borders)
      physics.setBorderCategory(this.borders, this.borderCategory);
  }

  @Watch('collisionBorders', { immediate: true })
  onCollisionBordersChanged(): void {
    if (!this.borders || !this.bordersCollide) return;
    if (this.collisionBorders === CollisionBorderType.None) {
      for (const body of physics.borderBodies(this.borders))
        this.removeFromEngin(body);
    } else if (!this.getBodyForId(this.borders.bottom.id)) {
      for (const body of physics.copyBorders(this.borders))
        this.addToEngin(body);
    }
  }

  previousBackgroundMovement = BackgroundMovement.None;
  @Watch('backgroundMovement', { immediate: true })
  onBackgroundMovementChanged(): void {
    const restartFromPause =
      this.previousBackgroundMovement === BackgroundMovement.Break;
    if (this.isContainerReady) {
      switch (this.backgroundMovement) {
        case BackgroundMovement.Break:
          this.panSpeed = 0;
          this.panVector = [0, 0];
          break;
        case BackgroundMovement.Auto:
          this.startAutoPan(!restartFromPause);
          break;
      }
    }
    this.previousBackgroundMovement = this.backgroundMovement;
  }

  @Watch('gravity', { immediate: true })
  setGravity(): void {
    if (this.engine)
      this.engine.gravity = physics.calculateGravity(
        this.gravity,
        this.useGravity
      );
  }
  //#endregion watch

  //#region load / unload
  private async allTexturesLoaded(): Promise<void> {
    this.loading = false;
    if (this.isContainerReady) this.$emit('containerReady');
  }

  private async texturesLoadingStart(): Promise<void> {
    this.loading = true;
  }

  domKey = '';
  async mounted(): Promise<void> {
    document.body.style.touchAction = 'none';
    this.eventBus.on(
      EventType.TEXTURES_LOADING_START,
      this.texturesLoadingStart
    );
    this.eventBus.on(EventType.ALL_TEXTURES_LOADED, this.allTexturesLoaded);

    //initialise observer in mounted as otherwise this references observer
    this.hierarchyObserver = new MutationObserver(this.hierarchyChanged);

    this.setupMatter();
    if (this.hasMouseInput) {
      this.hierarchyObserver.observe(this.$refs.gameContainer as HTMLElement, {
        childList: true,
        subtree: false,
      });
    }

    until(() => this.$refs.pixi).then(async () => {
      await delay(100);
      const pixi = this.$refs.pixi as typeof Application;
      if (pixi) {
        this.app = markRaw(pixi.app);
        pixi.app.ticker.add(() => TWEEDLE.Group.shared.update());
        pixi.app.transparent = this.transparent;
        this.$emit('initRenderer', pixi.app.renderer);
      }
    });

    setTimeout(() => {
      if (this.backgroundMovement === BackgroundMovement.Auto) {
        this.startAutoPan(true);
      }
    }, 1000);

    this.domKey = registerDomElement(
      this.$refs.gameContainer as HTMLElement,
      this.setupPixiSpace,
      0
    );
  }

  // the pixi canvas is added: mouse control of the physics bodies
  hierarchyChanged(mutationList: MutationRecord[]): void {
    const canvasList = mutationList
      .filter((mutation) => mutation.type === 'childList')
      .flatMap((mutation) => Array.from(mutation.addedNodes))
      .filter(
        (node) => node.nodeName.toLowerCase() === 'canvas'
      ) as HTMLCanvasElement[];
    if (canvasList.length) {
      until(() => this.isBackgroundLoaded).then(() => {
        this.setupMouseConstraint(canvasList[canvasList.length - 1]);
      });
    }
  }

  createPhysicsHandlers(): physics.PhysicsHandlers {
    return {
      collisionStart: this.detectCollision ? this.collisionStart : null,
      beforeUpdate: this.beforePhysicUpdate,
      afterUpdate: this.afterPhysicUpdate,
      afterAdd: this.sortBodies,
    };
  }

  private registeredPhysicsHandlers: physics.PhysicsHandlers | null = null;
  unmounted(): void {
    document.body.style.removeProperty('touch-action');
    this.hierarchyObserver.disconnect();
    pixiUtil.cleanupToken(this.textureToken);
    this.eventBus.off(
      EventType.TEXTURES_LOADING_START,
      this.texturesLoadingStart
    );
    this.eventBus.off(EventType.ALL_TEXTURES_LOADED, this.allTexturesLoaded);
    if (this.registeredPhysicsHandlers)
      physics.stopPhysics(
        this.engine,
        this.runner,
        this.registeredPhysicsHandlers
      );
    unregisterDomElement(this.domKey);
  }

  async setupPixiSpace(width: number, height: number): Promise<void> {
    const dom = this.$refs.gameContainer as HTMLElement;
    if (dom && (width !== this.gameWidth || height !== this.gameHeight)) {
      this.gameWidth = width;
      this.gameHeight = height;
      this.$emit('update:width', this.gameWidth);
      this.$emit('update:height', this.gameHeight);
      until(() => this.isBackgroundLoaded).then(() => {
        this.$emit('update:height', this.gameDisplayHeight);
      });
      this.$emit('update:height', this.gameDisplayHeight);
      const bounds = dom.getBoundingClientRect();
      this.canvasPosition = [bounds.left, bounds.top];
      if (this.collisionBorders !== CollisionBorderType.Background)
        await this.setupBound();
      this.calculateBackgroundSize();
      this.ready = true;
      this.$emit('sizeReady');
      if (this.isContainerReady) this.$emit('containerReady');
    }
  }

  calculateBackgroundSize(): void {
    const orig = this.backgroundSprite?.orig;
    this.backgroundTextureSize = viewport.calculateBackgroundTextureSize(
      this.backgroundPosition,
      orig ? [orig.width, orig.height] : null,
      this.screenSize
    );
    const range = viewport.calculateOffsetRange(
      this.backgroundTextureSize,
      this.screenSize
    );
    this.backgroundPositionOffsetMin = range.min;
    this.backgroundPositionOffsetMax = range.max;
    this.backgroundPositionOffset =
      this.backgroundMovement === BackgroundMovement.Auto
        ? [...range.max]
        : range.offset;
    this.notifyCurrentOffset();
    this.$emit('backgroundSizeChanged', this.backgroundTextureSize);
    for (const spaceObject of this.spaceObjects) {
      spaceObject.calculateRelativePosition();
    }
    for (const gameObject of this.gameObjects) {
      if (gameObject.moveWithBackground) {
        gameObject.initPosition();
        const offset = this.objectSpaceOffset(gameObject);
        if (offset) gameObject.physcics.updateOffset(offset);
      }
    }

    this.setupRegions();
    if (this.collisionBorders === CollisionBorderType.Background)
      this.setupBound();
  }

  // offset of a game object that moves with the background
  objectSpaceOffset(gameObject: GameObject): Vec2 | null {
    if (gameObject.objectSpace === ObjectSpaceType.RelativeToBackground)
      return this.gameObjectOffsetRelativeToBackground;
    if (gameObject.objectSpace === ObjectSpaceType.RelativeToScreen)
      return this.gameObjectOffsetRelativeToScreen;
    return null;
  }

  setupRegions(): void {
    if (!this.backgroundTextureSize[0] || !this.backgroundTextureSize[1])
      return;
    for (const region of this.regionBodyList) {
      const newBody = regions.layoutRegion(
        region,
        this.backgroundTextureSize,
        this.backgroundPositionOffsetMax
      );
      if (newBody) this.addToEngin(newBody);
      else if (this.showBounds && region.graphic) this.redrawRegion(region);
    }
  }

  setupMouseConstraint(canvas: HTMLCanvasElement | undefined): void {
    if (this.engine && canvas) {
      const mouseConstraint = Matter.MouseConstraint.create(this.engine, {
        mouse: Matter.Mouse.create(canvas),
        constraint: {
          stiffness: 0.2,
        },
      });
      this.addToEngin(mouseConstraint);
      this.mouseConstraint = mouseConstraint;
    }
  }
  //#endregion load / unload

  //#region register object
  registerGameObject(gameObject: GameObject): void {
    // the lists hold raw objects (markRaw), so compare without reactive proxy
    gameObject = toRaw(gameObject);
    if (this.gameObjects.includes(gameObject)) return;
    if (gameObject.moveWithBackground) {
      const offset = this.objectSpaceOffset(gameObject);
      if (offset) gameObject.transformation.initOffset(offset);
    }
    this.gameObjects.push(gameObject);
    this.setupGameObjectBody(gameObject);
    gameObject.setGameContainer(this);
    if (this.useObjectPooling) {
      if (!this.freePoolBody[gameObject.poolingKey]) {
        this.freePoolBody[gameObject.poolingKey] = [];
      } else if (
        this.freePoolBody[gameObject.poolingKey].length > 0 &&
        gameObject.physcics.bodyId === -1
      ) {
        const poolBody = this.freePoolBody[gameObject.poolingKey].pop();
        gameObject.physcics.assignPoolBody(poolBody);
      }
    }
    if (this.activatedObjectOnRegister) {
      if (!this.selectedObject) {
        this.$emit('update:selectedObject', gameObject);
      }
      if (this.isMouseDown) {
        gameObject.highlighted = true;
        this.activeObject = gameObject;
      } else gameObject.physcics.gameObjectReleased();
    }
    if (
      gameObject.fastObjectBehaviour === FastObjectBehaviour.bounce &&
      !this.bordersScreen
    ) {
      this.setupCollisionBound(CollisionBorderType.Screen, bounceCategory);
    }
  }

  deregisterGameObject(gameObject: GameObject): void {
    // the lists hold raw objects (markRaw), so compare without reactive proxy
    gameObject = toRaw(gameObject);
    if (
      gameObject.physcics.bodyId > -1 &&
      this.engine &&
      gameObject.isPartOfEngin
    ) {
      gameObject.isPartOfEngin = false;
      this.removeFromEngin(gameObject.physcics.body);
    }
    const index = this.gameObjects.indexOf(gameObject);
    if (index > -1) {
      this.gameObjects.splice(index, 1);
    }
    if (this.useObjectPooling) {
      // park the body outside the world for the next object of this type
      matterUtil.resetBody(gameObject.physcics.body, this.mouseConstraint);
      Matter.Body.setPosition(gameObject.physcics.body, {
        x: -10000,
        y: -10000,
      });
      matterUtil.updatePivot(
        gameObject.physcics.body,
        gameObject.objectAnchor,
        100,
        true
      );
      this.freePoolBody[gameObject.poolingKey].push(gameObject.physcics.body);
    }
  }

  registerSpaceObject(spaceObject: SpaceObject): void {
    // the lists hold raw objects (markRaw), so compare without reactive proxy
    spaceObject = toRaw(spaceObject);
    if (this.spaceObjects.includes(spaceObject)) return;
    this.spaceObjects.push(spaceObject);
    spaceObject.setGameContainer(this);
  }

  deregisterSpaceObject(spaceObject: SpaceObject): void {
    // the lists hold raw objects (markRaw), so compare without reactive proxy
    spaceObject = toRaw(spaceObject);
    const index = this.spaceObjects.indexOf(spaceObject);
    if (index > -1) {
      this.spaceObjects.splice(index, 1);
    }
  }

  async setupGameObjectBody(gameObject: GameObject): Promise<void> {
    await delay(100);
    const body = physics.createBodyForGameObject(gameObject);
    if (body) {
      (body as any).zIndex = gameObject.zIndex;
      await this.addToEngin(body);
      gameObject.physcics.body = body;
      gameObject.isPartOfEngin = true;
    }
  }
  //#endregion register object

  //#region force
  addWind(): void {
    for (const gameObject of this.gameObjects) {
      if (
        gameObject.physcics.bodyId > -1 &&
        gameObject.affectedByForce &&
        !gameObject.isStatic &&
        gameObject.physcics.isVisible()
      ) {
        const body = this.getBodyForId(gameObject.physcics.bodyId);
        if (body)
          Matter.Body.setVelocity(
            body,
            physics.windVelocity(body, this.windForce)
          );
      }
    }
  }
  //#endregion force

  //#region events
  readonly minClickTimeDelta = 10;
  isMouseDown = false;
  gameContainerClicked(event: any): void {
    const screenPosition = { x: event.offsetX, y: event.offsetY };
    const mousePosition = this.inputPositionMapping
      ? this.inputPositionMapping(screenPosition)
      : screenPosition;
    const clickedBodies = Matter.Query.point(
      this.gameObjects
        .filter((gameObj) => gameObj.physcics.body)
        .map((gameObj) => gameObj.physcics.body),
      mousePosition
    );
    if (clickedBodies.length > 0) {
      const clickedGameObjects = clickedBodies.map((body) =>
        this.getGameObjectForBody(body)
      );
      for (const obj of clickedGameObjects) {
        obj.physcics.gameObjectClicked();
      }
      this.$emit('gameObjectClick', clickedGameObjects, event);
    } else {
      this.$emit('update:selectedObject', null);
    }
    this.isMouseDown = true;
    // a click on a game object activates it within minClickTimeDelta
    setTimeout(() => {
      if (!this.activeObject) {
        this.$emit(
          'click',
          input.containerClick(
            mousePosition,
            this.gameObjectOffsetRelativeToScreen,
            this.screenSize,
            this.gameObjectOffsetRelativeToBackground,
            this.backgroundTextureSize
          )
        );
      }
    }, this.minClickTimeDelta);
  }

  gameContainerReleased(): void {
    this.isMouseDown = false;
    if (this.activeObject) {
      this.activeObject.physcics.gameObjectReleased();
    }
  }

  preRenderTexture: PIXI.Texture | null = null;
  preRenderTextureEndless: PIXI.Texture | null = null;
  preRenderStarted = false;
  async preRenderData(container: PIXI.Container): Promise<void> {
    const startTime = Date.now();
    if (this.preRenderStarted) return;
    this.preRenderStarted = true;
    await until(
      () =>
        !!this.app && !!this.backgroundSprite && this.backgroundSprite?.valid
    );
    if (this.app) {
      const texture = await rendering.preRenderContainer(
        this.app.renderer,
        container,
        this.backgroundTextureSize,
        startTime
      );
      if (!texture) return;
      this.preRenderTexture = texture;
      this.preRenderTextureEndless =
        await this.createBackgroundTexture(texture);
    }
    await delay(1000);
    if (this.preRenderTexture?.valid) {
      this.preRendered = true;
      container.removeFromParent();
    }
  }
  //#endregion events

  //#region bounds
  bordersScreen: undefined | CollisionBounds = undefined;
  bordersBackground: undefined | CollisionBounds = undefined;
  getBordersForType(type: CollisionBorderType): CollisionBounds | undefined {
    if (type === CollisionBorderType.Background) return this.bordersBackground;
    return this.bordersScreen;
  }

  setBordersForType(type: CollisionBorderType, borders: CollisionBounds): void {
    if (type === CollisionBorderType.Background)
      this.bordersBackground = borders;
    else this.bordersScreen = borders;
  }

  async setupCollisionBound(
    collisionBorderType: CollisionBorderType,
    borderCategory: number,
    addToWorld = true
  ): Promise<CollisionBounds | null> {
    const gameWidth = this.gameWidth ? this.gameWidth : 100;
    await until(() => this.isGameDisplayHeightReady);
    const gameHeight = this.gameDisplayHeight ? this.gameDisplayHeight : 100;
    const boundsSize = this.getBoundsSize(collisionBorderType);
    const screenCenter: Vec2 = [gameWidth / 2, gameHeight / 2];
    const containerBorders = this.getBordersForType(collisionBorderType);
    // no size yet (e.g. background loaded before the container was measured):
    // wait for the next call, a size of 0 cannot be scaled later
    if (!physics.isValidBoundsSize(boundsSize)) return containerBorders ?? null;
    if (this.engine && !containerBorders) {
      const borders = physics.createBorders(
        boundsSize,
        screenCenter,
        this.borderDelta,
        borderCategory
      );
      if (collisionBorderType !== CollisionBorderType.None && addToWorld)
        for (const body of physics.borderBodies(borders)) this.addToEngin(body);
      this.setBordersForType(collisionBorderType, borders);
      return borders;
    } else if (containerBorders) {
      physics.updateBorders(
        containerBorders,
        boundsSize,
        screenCenter,
        this.borderDelta
      );
      return containerBorders;
    }
    return null;
  }

  borders: null | CollisionBounds = null;
  async setupBound(): Promise<void> {
    this.borders = await this.setupCollisionBound(
      this.collisionBorders,
      this.borderCategory,
      this.bordersCollide
    );
  }
  //#endregion bounds

  //#region matterjs
  setupMatter(): void {
    const handlers = markRaw(this.createPhysicsHandlers());
    const { engine, runner } = physics.startPhysics(
      this.enableSleeping,
      handlers
    );
    this.registeredPhysicsHandlers = handlers;
    this.engine = engine;
    this.runner = runner;
    this.$emit('initEngine', this.engine);
    this.setGravity();
    Matter.Runner.run(this.runner, this.engine);
    if (this.combinedActiveCollisionToChain) {
      const activeComposition = Matter.Composite.create();
      this.addToEngin(activeComposition);
      this.activeComposition = markRaw(activeComposition);
    }
  }

  async addToEngin(
    physicObject: physics.PhysicObject,
    parent: Matter.Composite | null = null
  ): Promise<void> {
    await until(() => !!this.engine);
    if (!parent && this.engine) {
      parent = this.engine.world;
    }
    if (parent && !this.getBodyForId(physicObject.id)) {
      Matter.Composite.add(parent, physicObject);
    }
  }

  sortBodies(): void {
    physics.sortByZIndex(this.gameObjects);
    physics.sortByZIndex(this.engine.world.bodies);
  }

  removeFromEngin(
    physicObject: physics.PhysicObject,
    parent: Matter.Composite | null = null
  ): void {
    try {
      if (!parent && this.engine) {
        parent = this.engine.world;
      }
      if (parent) {
        const body = this.getBodyForId(physicObject.id);
        if (body) Matter.Composite.remove(parent, body);
        else Matter.Composite.remove(parent, physicObject);
      }
    } catch (e) {
      //
    }
  }

  collisionStart(event: Matter.Event): void {
    const collisions = [...event.pairs] as Matter.Collision[];
    this.checkChainCollision(collisions);
    this.notifyCollision(collisions);
  }

  notifyCollision(collisions: Matter.Collision[]): void {
    const handleCollision = (
      gameObject: GameObject,
      collisionObject: GameObject | CollisionRegion | null,
      objectBody: Matter.Body,
      collisionBody: Matter.Body
    ): void => {
      const hitPoint = matterUtil.calculateHitPoint(collisionBody, objectBody);
      const hitPointScreen = matterUtil.calculateVisibleHitPoint(
        collisionBody,
        objectBody,
        this.gameWidth,
        this.gameDisplayHeight
      );
      const handle = (item: GameObject): boolean =>
        item.physcics.handleCollision(
          collisionObject,
          hitPoint,
          hitPointScreen,
          objectBody,
          collisionBody
        );
      if (
        this.combinedActiveCollisionToChain &&
        this.chainObjects.includes(gameObject)
      ) {
        // the whole chain collides; objects that do not handle it are re-added
        this.clearChain((item) => !handle(item));
      } else if (gameObject) {
        gameObject.highlighted = false;
        handle(gameObject);
      }
    };

    const validCollisionList = this.collisionsFilter
      ? collisions.filter((collision) => this.collisionsFilter!(collision))
      : collisions;
    for (const collision of validCollisionList) {
      const { bodyA, bodyB } = collision;
      const gameObjectA = this.getGameObjectForBody(bodyA);
      const gameObjectB = this.getGameObjectForBody(bodyB);
      if (gameObjectA)
        handleCollision(
          gameObjectA,
          gameObjectB ?? this.getCollisionRegionForBody(bodyB),
          bodyA,
          bodyB
        );
      if (gameObjectB)
        handleCollision(
          gameObjectB,
          gameObjectA ?? this.getCollisionRegionForBody(bodyA),
          bodyB,
          bodyA
        );
    }
  }
  //#endregion matterjs

  //#region chain
  // combinedActiveCollisionToChain: objects touched by the active object are
  // linked to it and move together until the chain collides
  private chainObjects: GameObject[] = [];
  private addChainObject(gameObject: GameObject): void {
    this.chainObjects.push(gameObject);
    if (this.activeComposition) {
      const isMouseObject =
        this.mouseConstraint &&
        this.mouseConstraint.body &&
        this.mouseConstraint.body.id === gameObject.physcics.bodyId;
      const body = matterUtil.copyBody(gameObject.physcics.body);
      this.removeFromEngin(gameObject.physcics.body);
      Matter.Composite.add(this.activeComposition, body);
      gameObject.physcics.body = body;
      if (isMouseObject) this.mouseConstraint.body = body;
    }
    gameObject.highlighted = true;
    gameObject.emit('is_part_of_chain_changed', gameObject, true);
  }

  private removeChainObject(gameObject: GameObject, reAddObject = true): void {
    gameObject.highlighted = false;
    gameObject.emit('is_part_of_chain_changed', gameObject, false);
    if (reAddObject) {
      const body = matterUtil.copyBody(gameObject.physcics.body);
      this.addToEngin(body).then(() => (gameObject.physcics.body = body));
      gameObject.physcics.updatePivot(100, true);
    }
  }

  private clearChain(
    reAddObject: ((item: GameObject) => boolean) | null = null
  ): void {
    for (const gameObject of this.chainObjects) {
      this.removeChainObject(
        gameObject,
        reAddObject ? reAddObject(gameObject) : true
      );
    }
    this.chainObjects.length = 0;
    if (this.activeComposition) Matter.Composite.clear(this.activeComposition);
  }

  checkChainCollision(collisions: Matter.Collision[]): void {
    if (!this.activeObject || !this.combinedActiveCollisionToChain) return;
    // every object of the chain collects touching objects of the same group,
    // not only the dragged one (otherwise the chain grows only at its head)
    const candidates = physics.findNewChainBodies(
      collisions,
      (this.activeObject.options.collisionFilter as any).group,
      (bodyId) =>
        !!this.chainObjects.find((item) => item.physcics.bodyId === bodyId)
    );
    for (const { body, partner } of candidates) {
      const gameObject = this.getGameObjectForBody(body);
      if (gameObject && !this.chainObjects.includes(gameObject)) {
        this.addChainObject(gameObject);
        // linked to the chain object it touches (addChainObject replaced the body)
        if (this.activeComposition)
          physics.linkChainBodies(
            this.activeComposition,
            partner,
            gameObject.physcics.body
          );
      }
    }
  }
  //#endregion chain

  //#region loop
  loopCount = 0;
  loopTime = 0;
  updateTime = Date.now();
  afterPhysicUpdate(): void {
    if (!this.isBackgroundLoaded) return;
    for (const gameObject of this.gameObjects) {
      gameObject.checkTrigger();
      gameObject.physcics.afterPhysicUpdate();
      if (
        this.showAllEnginColliders &&
        this.nextDrawUpdateTime < this.loopTime
      ) {
        this.nextDrawUpdateTime = this.loopTime + this.oneTickDelta * 50;
        this.drawAllCollider();
      }
    }
  }

  nextWindUpdateTime = 0;
  nextPanUpdateTime = 0;
  nextDrawUpdateTime = 0;
  readonly oneTickDelta = 50;
  frameDelta = 0;
  frameDeltaList: number[] = markRaw([]);
  beforePhysicUpdate(): void {
    const updateTime = Date.now();
    const deltaTime = updateTime - this.updateTime;
    this.updateTime = updateTime;
    this.loopTime += deltaTime;
    this.loopCount++;
    // average of the last 30 frames for the fps display
    this.frameDeltaList.splice(0, 0, deltaTime);
    if (this.frameDeltaList.length > 30) this.frameDeltaList.length = 30;
    this.frameDelta =
      this.frameDeltaList.reduce((sum, a) => sum + a, 0) /
      this.frameDeltaList.length;
    for (const gameObject of this.gameObjects) {
      if (gameObject.moveWithBackground && !this.isBackgroundLoaded) continue;
      gameObject.physcics.beforePhysicUpdate();
    }

    if (this.windForce > 0 && this.nextWindUpdateTime < this.loopTime) {
      this.nextWindUpdateTime = this.loopTime + this.oneTickDelta * 20;
      this.addWind();
    }
    if (this.panSpeed > 0 && this.nextPanUpdateTime < this.loopTime) {
      while (this.nextPanUpdateTime < this.loopTime) {
        this.nextPanUpdateTime =
          this.loopTime +
          this.oneTickDelta * this.getPanInterval(this.panSpeed);
        this.pan();
      }
    }
  }
  //#endregion loop

  //#region pan and scroll
  get panDefaultInterval(): number {
    return viewport.panDefaultInterval(this.gameWidth);
  }

  getPanInterval(panSpeed: number): number {
    return viewport.panInterval(this.panDefaultInterval, panSpeed);
  }

  autoPlayIsRunning = false;
  async startAutoPan(resetPosition = false): Promise<void> {
    await until(() => this.isContainerReady);
    if (resetPosition)
      this.backgroundPositionOffset = [...this.backgroundPositionOffsetMax];
    this.beginPan([
      this.autoPanDirection[0] * -this.autoPanSpeed,
      this.autoPanDirection[1] * -this.autoPanSpeed,
    ]);
    this.autoPlayIsRunning = true;
  }

  panVector: [number, number] = [0, 0];
  panSpeed = 0;
  beginPan(vector: [number, number]): void {
    const { panVector, panSpeed } = viewport.calculatePan(
      vector,
      this.panDefaultInterval
    );
    this.panVector = panVector;
    this.nextPanUpdateTime = this.loopTime;
    this.panSpeed = panSpeed;
  }

  endPan(e: MouseEvent | TouchEvent | null = null): void {
    if (
      input.endsPan(e, (this.$refs.pixi as any)?.canvas) &&
      this.backgroundMovement === BackgroundMovement.Pan
    ) {
      this.panSpeed = 0;
      this.panVector = [0, 0];
    }
  }

  totalPanDistance = 0;
  pan(): void {
    if (this.backgroundMovement === BackgroundMovement.Auto) {
      if (this.autoPanX) this.totalPanDistance += this.panVector[0];
      if (this.autoPanY) this.totalPanDistance += this.panVector[1];
    }
    const previousPosition = [...this.backgroundPositionOffset] as Vec2;
    const step = viewport.panStep(
      this.backgroundPositionOffset,
      this.panVector,
      this.backgroundPositionOffsetMin,
      this.backgroundPositionOffsetMax,
      this.screenSize,
      this.endlessPanning
    );
    this.backgroundPositionOffset = step.offset;
    if (step.outOfRange) {
      // at the border: manual panning stops, auto panning turns around
      if (this.backgroundMovement === BackgroundMovement.Pan) this.endPan();
      else this.panVector = [this.panVector[0] * -1, this.panVector[1] * -1];
    }

    if (
      previousPosition[0] !== this.backgroundPositionOffset[0] ||
      previousPosition[1] !== this.backgroundPositionOffset[1]
    ) {
      this.updateObjectPosition(previousPosition);
    }

    this.notifyCurrentOffset();
    this.$emit('update:offset', this.gameObjectOffsetRelativeToBackground);
  }

  // move everything that belongs to the background with it
  updateObjectPosition(previousPosition: [number, number]): void {
    for (const gameObj of this.gameObjects) {
      if (!gameObj.moveWithBackground) continue;
      if (gameObj.objectSpace === ObjectSpaceType.RelativeToBackground)
        gameObj.physcics.updateOffset(
          this.gameObjectOffsetRelativeToBackground,
          this.endlessPanning
            ? this.gameObjectOffsetRelativeToBackgroundCircle
            : null
        );
      else if (gameObj.objectSpace === ObjectSpaceType.RelativeToScreen)
        gameObj.physcics.updateOffset(
          this.gameObjectOffsetRelativeToScreen,
          this.endlessPanning
            ? this.gameObjectOffsetRelativeToScreenCircle
            : null
        );
    }

    const delta: Vec2 = [
      this.backgroundPositionOffset[0] - previousPosition[0],
      this.backgroundPositionOffset[1] - previousPosition[1],
    ];
    regions.moveRegions(this.regionBodyList, this.backgroundPositionOffset);
    for (const region of this.regionBodyList)
      viewport.shiftFilterCenters(region.region.filter, delta);
    viewport.shiftFilterCenters(this.pixiFilterList, delta);
    if (this.bordersBackground)
      physics.moveBorders(
        this.bordersBackground,
        this.backgroundPositionOffset
      );
  }

  // drag on the minimap (Map movement)
  moveDisplayArea(event: PIXI.FederatedPointerEvent): void {
    if (event.buttons !== 1) return;
    const offsetX = Math.min(
      Math.max(
        this.backgroundPositionOffset[0] - event.movement.x / this.mapScale,
        this.backgroundPositionOffsetMin[0]
      ),
      this.backgroundPositionOffsetMax[0]
    );
    if (offsetX !== this.backgroundPositionOffset[0]) {
      const previousPosition = [...this.backgroundPositionOffset] as Vec2;
      this.backgroundPositionOffset[0] = offsetX;
      this.updateObjectPosition(previousPosition);
      this.notifyCurrentOffset();
      this.$emit('update:offset', this.gameObjectOffsetRelativeToBackground);
    }
  }

  notifyCurrentOffset(): void {
    const relative = (type: 'min' | 'max' | 'current'): Vec2 =>
      this.convertToRelativePosition(this.backgroundPositionOffset, type);
    this.$emit(
      'updateOffset',
      relative('current'),
      relative('min'),
      relative('max')
    );
  }

  convertToRelativePosition(
    position: [number, number],
    type: 'min' | 'max' | 'current'
  ): [number, number] {
    return viewport.convertToRelativePosition(
      position,
      type,
      this.backgroundTextureSize,
      this.screenSize,
      this.backgroundPositionOffsetMin
    );
  }
  //#endregion pan and scroll

  //#region draw
  drawRegion(inputGraphics: PIXI.Graphics, region: CollisionRegionData): void {
    if (inputGraphics) {
      region.graphic = inputGraphics;
      this.redrawRegion(region);
    }
  }

  redrawRegion(region: CollisionRegionData): void {
    rendering.drawRegion(region, this.showBounds);
  }

  drawBorder(inputGraphics: PIXI.Graphics, body: Matter.Body): void {
    if (inputGraphics && body) rendering.drawBodyOutline(inputGraphics, body);
  }

  colliderDrawingArea: PIXI.Graphics | null = null;
  drawAllCollider(inputGraphics: PIXI.Graphics | null = null): void {
    if (inputGraphics) this.colliderDrawingArea = inputGraphics;
    const graphics = inputGraphics ?? this.colliderDrawingArea;
    if (!graphics) return;
    const bodyLists = [this.engine.world.bodies];
    if (this.activeComposition) bodyLists.push(this.activeComposition.bodies);
    rendering.drawColliders(graphics, bodyLists, this.screenSize);
  }

  async createBackgroundTexture(texture: PIXI.Texture): Promise<PIXI.Texture> {
    if (!this.endlessPanning) return texture;
    await until(() => !!this.app);
    if (this.app?.renderer)
      return rendering.createEndlessTexture(
        this.app.renderer,
        texture,
        this.backgroundMovement,
        this.autoPanDirection
      );
    return texture;
  }

  drawDisplayRegion(graphics: PIXI.Graphics): void {
    rendering.drawDisplayRegion(
      graphics,
      this.backgroundSprite,
      this.gameWidth,
      this.mapScale,
      this.mapHeight,
      this.gameObjectOffsetRelativeToBackground[0]
    );
  }
  //#endregion draw
}

export default GameContainer;
</script>

<style scoped lang="scss">
.gameContainer {
  position: relative;
  overflow: hidden;
}

.navigation-overlay {
  font-size: var(--font-size-xxxlarge);
  position: absolute;
  z-index: 100;
}
.overlay-right {
  right: 1rem;
  top: calc(var(--game-height) / 2);
}
.overlay-left {
  left: 1rem;
  top: calc(var(--game-height) / 2);
}
.overlay-up {
  top: 1rem;
  left: calc(var(--game-width) / 2);
}
.overlay-down {
  bottom: 1rem;
  left: calc(var(--game-width) / 2);
}

.frameInfo {
  background-color: #ffffff66;
  pointer-events: none;
  bottom: 1rem;
  left: 1rem;
  font-size: var(--font-size-xxxlarge);
  position: absolute;
  z-index: 100;
}
</style>

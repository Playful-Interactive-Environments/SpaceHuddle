<template>
  <div class="releaseArea">
    <table
      class="container-info"
      :style="{ '--container-font-size': convertFontSizeToScreenSize(24) }"
    >
      <tr>
        <td
          v-for="particle in Object.keys(gameConfig.particles)"
          :key="particle"
          class="animationContainer"
        >
          {{ getParticleDisplayName(particle) }}
          <br />
          <div v-if="particleState[particle]">
            {{ particleState[particle].outsideCount }}
            /
            {{ particleState[particle].totalCount }}
          </div>
          <div
            class="addCountOutside"
            v-if="
              particleState[particle] && particleState[particle].outsideCountAdd
            "
          >
            +{{ particleState[particle].outsideCountAdd }}
          </div>
          <div
            class="addCountInside"
            v-if="
              particleState[particle] && particleState[particle].insideCountAdd
            "
          >
            +{{ particleState[particle].insideCountAdd }}
          </div>
        </td>
      </tr>
    </table>
  </div>
  <div class="chartArea">
    <Line
      ref="chartRef"
      :data="chartData"
      :options="{
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          x: {
            title: {
              text: $t(
                'module.playing.moveit.participant.info.driving.scale.x'
              ),
              display: true,
            },
          },
          y: {
            stacked: true,
            title: {
              text: $t(
                'module.playing.moveit.participant.info.driving.scale.y'
              ),
              display: true,
            },
          },
        },
        plugins: {
          annotation: {
            annotations: {
              line1: {
                type: 'line',
                mode: 'vertical',
                xMin: activeValue,
                xMax: activeValue,
                borderColor: highlightColor,
                borderWidth: 2,
              },
              box1: {
                type: 'box',
                xMin: 0,
                xMax: normalizedTrackingData.length,
                yMin: maxCleanupThreshold,
                yMax: calcChartHeight(maxChartValue),
                backgroundColor: highlightColorTransparent,
                borderColor: highlightColor,
              },
            },
          },
        },
      }"
    />
    <div class="overlay" v-if="activeValue > normalizedTrackingData.length">
      {{ normalizedTrackingData.length + countdownTime - activeValue + 1 }}
    </div>
  </div>
  <div class="gameArea">
    <table
      class="container-info"
      :style="{
        '--container-font-size': convertFontSizeToScreenSize(24),
        '--container-height': `${containerHeight + padding * 2}px`,
      }"
    >
      <tr>
        <td
          v-for="particle in Object.keys(gameConfig.particles)"
          :key="particle"
        >
          {{ getParticleDisplayName(particle) }}
          <br />
          <div v-if="particleState[particle]">
            {{ particleState[particle].collectedCount }}
            /
            {{ particleState[particle].totalCount }}
          </div>
        </td>
      </tr>
    </table>
    <GameContainer
      v-model:width="gameWidth"
      v-model:height="gameHeight"
      background-texture="/assets/games/moveit/road02.png"
      :collisionsFilter="
        (collision: Matter.Collision) => {
          return (
            collision.bodyA.isStatic !== collision.bodyB.isStatic &&
            collision.bodyA.collisionFilter.group ===
              collision.bodyB.collisionFilter.group
          );
        }
      "
      :border-category="isFull ? boarderDisabledCategory : 1"
      :combined-active-collision-to-chain="true"
      :use-object-pooling="false"
      :enable-sleeping="false"
      :show-all-engin-colliders="false"
      @initRenderer="initRenderer"
    >
      <template v-slot:default>
        <container v-if="gameWidth">
          <GameObject
            v-for="(particle, index) in Object.keys(gameConfig.particles)"
            :key="particle"
            :posX="index * containerSpace + containerSpace / 2"
            :posY="containerHeight / 2 + padding"
            shape="rect"
            :isStatic="true"
            :options="{
              name: particle,
              label: getParticleDisplayName(particle),
              collisionFilter: {
                group: index + 2,
                category: 0b0010,
              },
            }"
            @size_changed="containerSizeChanged"
          >
            <sprite
              v-if="dumpsterTexture"
              :anchor="0.5"
              :width="containerWidth"
              :height="containerHeight"
              :texture="dumpsterTexture"
              :tint="gameConfig.particles[particle].color"
            >
            </sprite>
          </GameObject>
          <sprite
            v-if="linearGradientTexture"
            :texture="linearGradientTexture"
            :width="gameWidth"
            :height="gameHeight - particleBorder"
            :x="0"
            :y="particleBorder"
            :tint="statusColor"
          ></sprite>
          <GameObject
            v-for="particle in cleanupParticles"
            :key="particle.uuid"
            shape="circle"
            :posX="particle.position[0]"
            :posY="particle.position[1]"
            :fix-size="particleRadius * 2"
            :options="{
              name: particle.name,
              label: particle.label,
              sleepThreshold: 60,
              collisionFilter: {
                group: particle.group,
                category: particleCategory,
                mask: particleCategory,
              },
            }"
            :keep-inside="false"
            :source="particle"
            :objectAnchor="0.5"
            :collision-handler="particleCollisionHandler"
            :sleep-if-not-visible="true"
            :pooling-key="particle.name"
            @notify_collision="particleCollected"
            @destroy_object="destroyParticle"
            @outside_drawing_space="outsideDrawingSpace"
            @is_part_of_chain_changed="isPartOfChainChanged"
            @highlighted_changed="highlightedChanged"
          >
            <sprite
              v-if="getParticleTexture(particle.name)"
              :texture="getParticleTexture(particle.name)"
              :anchor="0.5"
              :tint="particle.color"
              :width="particleRadius * 2"
              :height="particleRadius * 2"
            />
            <sprite
              v-if="circleOutlineTexture && particle.gameObject"
              :texture="circleOutlineTexture"
              :anchor="0.5"
              :width="particleRadius * 2"
              :height="particleRadius * 2"
              :tint="0xff0000"
              :alpha="particle.highlighted ? 1 : 0"
            />
          </GameObject>
        </container>
      </template>
    </GameContainer>
  </div>
</template>

<script lang="ts">
import { toRaw } from 'vue';
import '@/utils/chartSetup';
import GameContainer from '@/components/shared/atoms/game/GameContainer.vue';
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import { Line } from 'vue-chartjs';
import gameConfig from '@/modules/playing/moveit/data/gameConfig.json';
import * as PIXI from 'pixi.js';
import GameObject, {
  IGameObjectSource,
} from '@/types/game/gameObject/GameObject';
import { Chart } from 'chart.js';
import { ParticleCollisionHandler } from '@/modules/playing/moveit/types/ParticleCollisionHandler';
import annotationPlugin from 'chartjs-plugin-annotation';
import { v4 as uuidv4 } from 'uuid';
import { center } from '@turf/turf';
import { delay } from '@/utils/wait';
import Color from 'colorjs.io';
import {
  TrackingData,
  normalizedTrackingData,
} from '@/modules/playing/moveit/utils/trackingData';
import * as configCalculation from '@/modules/playing/moveit/utils/configCalculation';
import * as pixiUtil from '@/utils/pixi';
import * as constants from '@/modules/playing/moveit/utils/consts';
import { TrackingManager } from '@/types/tracking/TrackingManager';
import * as themeColors from '@/utils/themeColors';
import * as vehicleCalculation from '@/modules/playing/moveit/types/Vehicle';
import { EventType } from '@/types/enum/EventType';

Chart.register(annotationPlugin);

/* eslint-disable @typescript-eslint/no-explicit-any*/
interface DrawingParticle extends IGameObjectSource {
  uuid: string;
  name: string;
  label: string;
  group: number;
  color: string;
  position: [number, number];
  highlighted: boolean;
}

interface DatasetData {
  name: string;
  label: string;
  backgroundColor: string;
  borderColor: string;
  data: number[];
  fill: any;
}

export interface ParticleState {
  totalCount: number;
  collectedCount: number;
  timelineInput: number[];
  timelineOutside: number[];
  timelineCollected: number[];
}

interface ParticleStateExtended extends ParticleState {
  outsideCount: number;
  outsideCountAdd: number;
  insideCountAdd: number;
}

@Options({
  methods: { center },
  components: {
    GameContainer,
    Line,
  },
  emits: ['finished'],
})
class CleanUpParticles extends Vue {
  @Prop() readonly trackingManager!: TrackingManager;
  @Prop({ default: { category: 'car', type: 'sport' } })
  readonly vehicle!: vehicleCalculation.Vehicle;
  @Prop({ default: [] })
  readonly trackingData!: TrackingData[];
  normalizedTrackingData: TrackingData[] = [];
  chartData: {
    labels: string[];
    datasets: DatasetData[];
  } = {
    labels: [],
    datasets: [],
  };
  gameConfig = gameConfig;
  gameWidth = 0;
  gameHeight = 0;
  padding = 10;
  readonly particleDivisionFactor = 1;
  readonly playTime = constants.cleanupTime * 1000;
  interval = -1;
  activeValue = 0;
  cleanupParticles: DrawingParticle[] = [];
  activeParticle: DrawingParticle[] = [];
  particleCollisionHandler = new ParticleCollisionHandler();
  particleState: { [key: string]: ParticleStateExtended } = {};
  renderer!: PIXI.Renderer;
  maxParticleCount = 35;
  spritesheet!: PIXI.Spritesheet;
  particleTextures: { [key: string]: PIXI.Texture } = {};
  countdownTime = 5;
  containerAspectRation = 1.5;
  loading = false;
  circleGradientTexture: PIXI.Texture | null = null;
  linearGradientTexture: PIXI.Texture | null = null;
  circleOutlineTexture: PIXI.Texture | null = null;
  dumpsterTexture: PIXI.Texture | null = null;
  textureToken = pixiUtil.createLoadingToken();

  readonly maxCleanupThreshold = constants.maxCleanupThreshold;
  readonly calcChartHeight = constants.calcChartHeight;
  readonly particleCategory = 0b0001;
  readonly boarderDisabledCategory = 1 << 30;

  particleQueueEmit: { [key: string]: number } = {};
  particleQueueEmission: { [key: string]: number } = {};

  get intervalTime(): number {
    return this.playTime / this.normalizedTrackingData.length;
  }

  get dynamicIntervalTime(): number {
    if (this.activeParticleCount === 0) return 100;
    if (this.activeParticleCount < 2) return 500;
    return this.intervalTime;
  }

  get evaluatingColor(): string {
    return themeColors.getEvaluatingColor();
  }

  get highlightColorTransparent(): string {
    return themeColors.convertToRGBA(themeColors.getHighlightColor(), 0.25);
  }

  get highlightColor(): string {
    return themeColors.convertToRGBA(themeColors.getHighlightColor());
  }

  get containerSpace(): number {
    return this.gameWidth / Object.keys(gameConfig.particles).length;
  }

  get containerWidth(): number {
    return this.containerSpace - this.padding * 2;
  }

  get containerHeight(): number {
    return this.containerWidth / this.containerAspectRation; // this.containerSize[1];
  }

  get particleBorder(): number {
    return this.containerHeight + 50;
  }

  get statusColor(): string {
    const color1 = new Color(themeColors.getBrainstormingColor());
    const color2 = new Color(themeColors.getEvaluatingColor());
    const color = color1.mix(
      color2,
      (1 / (this.maxParticleCount + 1)) * (this.activeParticleCount + 1),
      {
        space: 'lch',
        outputSpace: 'srgb',
      }
    );
    return color.toString();
  }

  /**
   * Particles that are in play: not in the pool and inside the play area (just emitted
   * particles without game object yet count too, they appear immediately).
   * Particles that left the play area without being moved to the pool (e.g. dragged out
   * quickly; sleep-if-not-visible makes them static, so outsideDrawingSpace is no longer
   * called) are moved to the pool here and counted as outside. Otherwise they stayed
   * "active" invisibly and the background showed full (orange) without visible particles.
   */
  calculateActiveParticle(): void {
    this.activeParticle = this.cleanupParticles.filter((item) => {
      if (!item.gameObject) return true;
      const physics = item.gameObject.physcics;
      if (physics.isSleeping || !physics.body) return false;
      if (physics.isVisible(item.gameObject.transformation.displayWidth))
        return true;
      if (physics.body.collisionFilter.mask === this.particleCategory) {
        physics.moveToPool();
        this.particleState[item.name].outsideCount++;
      }
      return false;
    });
  }

  get activeParticleCount(): number {
    return this.activeParticle.length;
  }

  get isFull(): boolean {
    return this.maxParticleCount <= this.activeParticleCount;
  }

  get vehicleParameter(): any {
    return configCalculation.getVehicleParameter(this.vehicle);
  }

  get particleArea(): number {
    return this.gameWidth * (this.gameHeight - this.particleBorder);
  }

  get particleRadius(): number {
    const minSize = 25;
    const maxSize = 50;
    const circleArea = this.particleArea / (this.maxParticleCount * 2);
    const size = Math.sqrt(circleArea / Math.PI);
    if (size > maxSize) return maxSize;
    if (size < minSize) return minSize;
    return size;
  }

  getParticleDisplayName(particleName: string): string {
    return this.$t(`module.playing.moveit.enums.particle.${particleName}`);
  }

  getParticleAspect(particleName: string): number {
    return pixiUtil.getSpriteAspect(this.spritesheet, particleName);
  }

  getParticleTexture(particleName: string): PIXI.Texture | string {
    if (this.particleTextures[particleName])
      return this.particleTextures[particleName];
    if (this.spritesheet) return this.spritesheet.textures[particleName];
    return '';
  }

  convertFontSizeToScreenSize(fontSize: number): string {
    return constants.convertFontSizeToScreenSize(fontSize, this.gameWidth);
  }

  async generateParticleTextures(): Promise<void> {
    if (
      !this.renderer ||
      !this.circleGradientTexture ||
      !this.spritesheet ||
      Object.keys(this.particleTextures).length > 0
    )
      return;
    for (const particleName of Object.keys(gameConfig.particles)) {
      if (this.spritesheet.textures[particleName]) {
        this.particleTextures[particleName] = pixiUtil.generateStackedTexture(
          [this.circleGradientTexture, this.spritesheet.textures[particleName]],
          this.renderer,
          60
        );
      }
    }
  }

  async updateChart(): Promise<void> {
    if (this.$refs.chartRef) {
      const chartRef = this.$refs.chartRef as any;
      if (chartRef.chart) {
        chartRef.chart.data = toRaw(this.chartData);
        chartRef.chart.update();
      }
    }
  }

  initParticleState(): void {
    for (const particleName in gameConfig.particles) {
      if (!this.particleState[particleName]) {
        this.particleState[particleName] = {
          totalCount: 0,
          collectedCount: 0,
          outsideCount: 0,
          outsideCountAdd: 0,
          insideCountAdd: 0,
          timelineInput: [],
          timelineOutside: [],
          timelineCollected: [],
        };
      }
    }
  }

  private async allTexturesLoaded(): Promise<void> {
    this.loading = false;
  }

  private async texturesLoadingStart(): Promise<void> {
    this.loading = true;
  }

  mounted(): void {
    this.eventBus.on(
      EventType.TEXTURES_LOADING_START,
      this.texturesLoadingStart
    );
    this.eventBus.on(EventType.ALL_TEXTURES_LOADED, this.allTexturesLoaded);

    this.initParticleState();
    setTimeout(() => {
      this.loadActiveParticle();
    }, 1500);
    pixiUtil
      .loadTexture('/assets/games/moveit/molecules.json', this.textureToken)
      .then((sheet) => {
        this.spritesheet = sheet;
        this.generateParticleTextures();
      });
    pixiUtil
      .loadTexture('/assets/games/moveit/dumpster.png', this.textureToken)
      .then((texture) => {
        this.dumpsterTexture = texture;
      });
    //this.interval = setInterval(this.updatedLoop, this.intervalTime);
    this.setDynamicInterval();
  }

  unmounted(): void {
    this.cleanupDynamicInterval();
    pixiUtil.cleanupToken(this.textureToken);
    this.eventBus.off(
      EventType.TEXTURES_LOADING_START,
      this.texturesLoadingStart
    );
    this.eventBus.off(EventType.ALL_TEXTURES_LOADED, this.allTexturesLoaded);
  }

  intervalIsRunning = false;
  async setDynamicInterval(): Promise<void> {
    //this.interval = setInterval(this.updatedLoop, this.intervalTime);
    this.intervalIsRunning = true;
    while (this.intervalIsRunning) {
      await delay(this.dynamicIntervalTime);
      this.updatedLoop();
    }
  }

  cleanupDynamicInterval(): void {
    this.intervalIsRunning = false;
    clearInterval(this.interval);
  }

  updatedLoop(): void {
    if (this.loading) return;
    this.calculateActiveParticle();
    this.activeValue++;
    if (this.activeValue <= this.normalizedTrackingData.length) {
      this.loadActiveParticle();
    }
    for (const particleName of Object.keys(this.particleState)) {
      const outsideSum = this.particleState[
        particleName
      ].timelineOutside.reduce((partialSum, a) => partialSum + a, 0);
      this.particleState[particleName].timelineOutside.push(
        this.particleState[particleName].outsideCount - outsideSum
      );
      const collectedSum = this.particleState[
        particleName
      ].timelineCollected.reduce((partialSum, a) => partialSum + a, 0);
      this.particleState[particleName].timelineCollected.push(
        this.particleState[particleName].collectedCount - collectedSum
      );
    }
    if (
      this.activeValue >
        this.normalizedTrackingData.length + this.countdownTime ||
      (this.activeValue > this.normalizedTrackingData.length &&
        this.activeParticleCount === 0)
    ) {
      for (const particleName of Object.keys(this.particleState)) {
        const rest = this.activeParticle.filter(
          (item) => item.name === particleName
        ).length;
        this.particleState[particleName].timelineOutside.push(rest);
      }
      this.$emit('finished', this.particleState);
      this.cleanupDynamicInterval();
    }
  }

  @Watch('cleanupParticles.length', { immediate: true })
  onCleanupParticleCountChanged(): void {
    if (
      this.activeValue > this.normalizedTrackingData.length &&
      this.activeParticleCount === 0
    ) {
      this.$emit('finished', this.particleState);
      this.cleanupDynamicInterval();
    }
  }

  initRenderer(renderer: PIXI.Renderer): void {
    this.renderer = renderer;
    this.circleGradientTexture = pixiUtil.generateCircleGradientTexture(
      this.particleRadius,
      this.renderer
    );
    this.linearGradientTexture = pixiUtil.generateLinearGradientTexture(
      this.gameWidth,
      this.gameHeight - this.particleBorder,
      this.renderer
    );
    this.circleOutlineTexture = pixiUtil.generateCircleOutlineTexture(
      this.particleRadius,
      10,
      this.renderer,
      0.5
    );
    this.generateParticleTextures();
  }

  containerSize: [number, number] = [
    this.containerWidth,
    this.containerWidth / this.containerAspectRation,
  ];

  containerSizeChanged(size: [number, number]): void {
    this.containerSize = size;
  }

  now = Date.now();
  loadActiveParticle(): void {
    const emitParticles = async (
      emitCount: number,
      dataset: DatasetData,
      index: number
    ): Promise<void> => {
      for (let i = 0; i < emitCount; i++) {
        const poolParticle = this.cleanupParticles.find(
          (item) =>
            item.gameObject &&
            item.gameObject.physcics.readyForReuse() &&
            item.name === dataset.name
        );
        if (!poolParticle) {
          const particle: DrawingParticle = {
            uuid: uuidv4(),
            name: dataset.name,
            label: dataset.label,
            group: index + 2,
            color: dataset.backgroundColor,
            position: [
              Math.random() * (this.gameWidth - this.particleRadius * 2) +
                this.particleRadius,
              this.particleBorder + this.particleRadius,
            ],
            gameObject: null,
            highlighted: false,
          };
          this.cleanupParticles.push(particle);
        } else {
          poolParticle.gameObject?.physcics.activateFromPool([
            Math.random() * (this.gameWidth - this.particleRadius * 2) +
              this.particleRadius,
            this.particleBorder + this.particleRadius,
          ]);
        }
        await delay(Math.floor(this.dynamicIntervalTime / emitCount) - 1);
      }
    };

    this.now = Date.now();
    let allParticleSum = 0;
    for (const index in this.chartData.datasets) {
      const dataset = this.chartData.datasets[index];
      const particleName = dataset.name;
      if (this.activeValue < dataset.data.length) {
        this.particleQueueEmission[particleName] +=
          dataset.data[this.activeValue] / this.particleDivisionFactor;
        const newSum = allParticleSum + dataset.data[this.activeValue];
        if (newSum > this.maxCleanupThreshold) {
          if (allParticleSum < this.maxCleanupThreshold) {
            const outsideDelta = newSum - this.maxCleanupThreshold;
            this.particleQueueEmit[particleName] +=
              (dataset.data[this.activeValue] - outsideDelta) /
              this.particleDivisionFactor;
          }
        } else
          this.particleQueueEmit[particleName] +=
            dataset.data[this.activeValue] / this.particleDivisionFactor;
        allParticleSum = newSum;
        const emissionCount = Math.floor(
          this.particleQueueEmission[particleName]
        );
        this.particleState[particleName].totalCount += emissionCount;
        this.particleQueueEmission[particleName] -= emissionCount;
        const emitCount = Math.floor(this.particleQueueEmit[particleName]);
        this.particleQueueEmit[particleName] -= emitCount;
        if (emitCount < emissionCount) {
          const outside = emissionCount - emitCount;
          this.particleState[particleName].outsideCountAdd = outside;
          this.particleState[particleName].outsideCount += outside;

          setTimeout(() => {
            this.particleState[particleName].outsideCountAdd = 0;
          }, 900);
        }
        if (emitCount > 0) {
          this.particleState[particleName].insideCountAdd += emitCount;
          setTimeout(() => {
            this.particleState[particleName].insideCountAdd = 0;
          }, 900);
        }

        emitParticles(emitCount, dataset, parseInt(index));
      }
    }
  }

  destroyParticle(particleObject: GameObject): void {
    const particle = particleObject.source as DrawingParticle;
    const index = this.cleanupParticles.indexOf(particle);
    if (index > -1) this.cleanupParticles.splice(index, 1);
    this.particleState[particleObject.options.name as string].collectedCount++;
    this.calculateActiveParticle();
  }

  particleCollected(particleObject: GameObject): void {
    if (particleObject.physcics.isSleeping) return;
    particleObject.physcics.moveToPool();
    this.particleState[particleObject.options.name as string].collectedCount++;
    // background colour (fill level) follows immediately, not only at the next step
    this.calculateActiveParticle();
  }

  outsideDrawingSpace(particleObject: GameObject): void {
    if (
      particleObject.physcics.body.collisionFilter.mask ===
      this.particleCategory
    ) {
      particleObject.physcics.moveToPool();
      this.particleState[particleObject.options.name as string].outsideCount++;
      this.calculateActiveParticle();
    }
  }

  isPartOfChainChanged(
    particleObject: GameObject,
    isPartOfChain: boolean
  ): void {
    if (particleObject.physcics.body) {
      if (isPartOfChain)
        particleObject.physcics.body.collisionFilter.mask =
          this.particleCategory | this.boarderDisabledCategory;
      else
        particleObject.physcics.body.collisionFilter.mask =
          this.particleCategory;
    }
  }

  maxChartValue = 0;
  @Watch('trackingData', { immediate: true })
  onTrackingDataChanged(): void {
    if (this.trackingData) {
      this.normalizedTrackingData = normalizedTrackingData(this.trackingData);
      this.chartData.labels = this.normalizedTrackingData.map((data) =>
        (Math.round(data.distanceTraveled * 100) / 100).toString()
      );
      let totalValue = 0;
      this.initParticleState();
      for (const particleName in gameConfig.particles) {
        const particle = gameConfig.particles[particleName];
        /*const speedFunction = new Function(
          'speed',
          `return ${particle.speedFunction[this.vehicle.category][this.vehicle.type]}`
        );*/
        let maxParticleValue = 0;
        this.particleState[particleName].timelineInput =
          this.normalizedTrackingData.map((data) => {
            const particleValue = configCalculation.statisticsValue(
              particleName,
              data,
              this.vehicleParameter
            ); // speedFunction(data.speed) / data.persons
            if (maxParticleValue < particleValue)
              maxParticleValue = particleValue;
            return particleValue;
          });
        const data = {
          name: particleName,
          label: this.getParticleDisplayName(particleName),
          data: this.particleState[particleName].timelineInput,
          backgroundColor: particle.color,
          borderColor: particle.color,
          fill: {
            target: 'stack',
            above: `${particle.color}77`,
          },
        };
        this.chartData.datasets.push(data);
        this.particleQueueEmit[particleName] = 0;
        this.particleQueueEmission[particleName] = 0;
        totalValue += maxParticleValue;
      }
      totalValue += 1;
      if (this.maxChartValue < totalValue) this.maxChartValue = totalValue;
      setTimeout(() => {
        this.updateChart();
      }, 1000);
    }
  }

  highlightedChanged(value: boolean, gameObject: GameObject): void {
    const drawingParticle = gameObject.source as DrawingParticle;
    drawingParticle.highlighted = value;
  }
}

export default CleanUpParticles;
</script>

<style scoped lang="scss">
.chartArea {
  position: relative;
  height: 10rem;
  width: 100%;
}

.container-info {
  pointer-events: none;
  width: 100%;
  color: var(--color-primary);
  font-weight: bold;
  font-size: var(--container-font-size);
  text-align: center;

  td {
    width: 25%;
  }
}

.releaseArea {
  height: 4rem;
  background-image: url('../assets/sky.png');
  background-size: cover;

  .container-info {
    position: relative;

    td {
      position: relative;
    }
  }
}

.overlay {
  position: absolute;
  top: 0;
  height: 10rem;
  width: 100%;
  background-color: #ffffff99;
  font-size: var(--font-size-xxxxlarge);
  text-align: center;
  vertical-align: center;
}

.gameArea {
  height: calc(100% - 14rem);
  width: 100%;
  position: relative;

  .container-info {
    position: absolute;
    z-index: 100;
    color: white;

    td {
      padding-top: calc(var(--container-height) / 30 * 11);
    }
  }
}

.custom-renderer-wrapper {
  height: 100%;
}

.animationContainer {
  --persons: 1;
  position: relative;
  font-weight: bold;
  font-size: var(--container-font-size);
  text-align: center;
}

.addCountOutside {
  @keyframes move-outside {
    0% {
      font-size: 0;
      bottom: -100%;
    }
    10% {
      font-size: var(--container-font-size);
      bottom: -100%;
    }
    90% {
      font-size: var(--container-font-size);
      bottom: 50%;
    }
    100% {
      font-size: 0;
      bottom: 50%;
    }
  }

  position: absolute;
  animation-name: move-outside;
  animation-duration: 0.9s;
  width: 100%;
  font-size: 0;
  color: var(--color-highlight);
}

.addCountInside {
  @keyframes move-inside {
    0% {
      font-size: 0;
      bottom: -150%;
    }
    10% {
      font-size: var(--container-font-size);
      bottom: -150%;
    }
    90% {
      font-size: var(--container-font-size);
      bottom: -300%;
    }
    100% {
      font-size: 0;
      bottom: -300%;
    }
  }

  position: absolute;
  animation-name: move-inside;
  animation-duration: 0.9s;
  width: 100%;
  font-size: 0;
  color: var(--color-primary);
}
</style>

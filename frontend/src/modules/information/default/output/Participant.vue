<template>
  <ParticipantModuleDefaultContainer :task-id="taskId" :module="moduleName">
    <div class="view-switch" v-if="ideas.length > 1">
      <el-radio-group v-model="viewMode" size="small">
        <el-radio-button
          :value="ViewMode.LIST"
          :title="$t('module.information.default.participant.viewList')"
        >
          <font-awesome-icon icon="list" />
        </el-radio-button>
        <el-radio-button
          :value="ViewMode.CARDS"
          :title="$t('module.information.default.participant.viewCards')"
        >
          <font-awesome-icon icon="clone" />
        </el-radio-button>
      </el-radio-group>
    </div>
    <section v-if="viewMode === ViewMode.LIST" class="idea-list">
      <IdeaCard
        v-for="(idea, index) in ideas"
        :idea="idea"
        :key="index"
        :is-editable="false"
        :show-state="false"
        class="idea-list__card"
      />
    </section>
    <section
      v-else
      class="idea-swipe"
      @touchstart.passive="swipeStart"
      @touchend="swipeEnd"
    >
      <div class="idea-swipe__index">
        {{ activeIndex + 1 }} / {{ ideas.length }}
      </div>
      <el-carousel
        ref="carousel"
        :autoplay="false"
        :loop="true"
        indicator-position="none"
        arrow="always"
        height="100%"
        class="idea-swipe__carousel"
        @change="activeIndex = $event"
      >
        <el-carousel-item v-for="(idea, index) in ideas" :key="index">
          <IdeaCard
            :idea="idea"
            :is-editable="false"
            :show-state="false"
            :ignore-limited-description-length="true"
            class="idea-swipe__card"
          />
        </el-carousel-item>
      </el-carousel>
    </section>
  </ParticipantModuleDefaultContainer>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import ParticipantModuleDefaultContainer from '@/components/participant/organisms/layout/ParticipantModuleDefaultContainer.vue';
import * as moduleService from '@/services/module-service';
import { Module } from '@/types/api/Module';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { Idea } from '@/types/api/Idea';
import * as ideaService from '@/services/idea-service';
import IdeaSortOrder from '@/types/enum/IdeaSortOrder';
import IdeaCard from '@/components/moderator/organisms/cards/IdeaCard.vue';
import * as cashService from '@/services/cash-service';

enum ViewMode {
  LIST = 'list',
  CARDS = 'cards',
}

const viewModeStorageKey = 'missionControlViewMode';

@Options({
  components: {
    ParticipantModuleDefaultContainer,
    IdeaCard,
  },
})
class Participant extends Vue {
  @Prop() readonly taskId!: string;
  @Prop() readonly moduleId!: string;
  @Prop({ default: false }) readonly useFullSize!: boolean;
  @Prop({ default: '' }) readonly backgroundClass!: string;
  module: Module | null = null;
  ideas: Idea[] = [];
  ViewMode = ViewMode;
  // list: one idea per row in full width; cards: one idea at a time to swipe (like the
  // vehicles in move it). The choice is kept for the next visit.
  viewModeValue: ViewMode =
    (localStorage.getItem(viewModeStorageKey) as ViewMode) || ViewMode.LIST;
  activeIndex = 0;
  swipeStartX: number | null = null;

  get viewMode(): ViewMode {
    return this.viewModeValue;
  }

  set viewMode(value: ViewMode) {
    this.viewModeValue = value;
    this.activeIndex = 0;
    localStorage.setItem(viewModeStorageKey, value);
  }

  swipeStart(event: TouchEvent): void {
    this.swipeStartX = event.changedTouches[0].clientX;
  }

  swipeEnd(event: TouchEvent): void {
    if (this.swipeStartX === null) return;
    const deltaX = event.changedTouches[0].clientX - this.swipeStartX;
    this.swipeStartX = null;
    const carousel = this.$refs.carousel as
      { next: () => void; prev: () => void } | undefined;
    if (!carousel || Math.abs(deltaX) < 50) return;
    if (deltaX < 0) carousel.next();
    else carousel.prev();
  }

  get moduleName(): string {
    if (this.module) return this.module.name;
    return '';
  }

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    this.deregisterAll();
    ideaService.registerGetIdeasForTask(
      this.taskId,
      IdeaSortOrder.ORDER,
      null,
      this.updateIdeas,
      EndpointAuthorisationType.PARTICIPANT,
      10
    );
  }

  @Watch('moduleId', { immediate: true })
  onModuleIdChanged(): void {
    if (this.moduleId) {
      moduleService.registerGetModuleById(
        this.moduleId,
        this.updateModule,
        EndpointAuthorisationType.PARTICIPANT,
        60 * 60
      );
    }
  }

  updateModule(module: Module): void {
    this.module = module;
  }

  updateIdeas(ideas: Idea[]): void {
    this.ideas = ideas;
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateIdeas);
    cashService.deregisterAllGet(this.updateModule);
  }

  unmounted(): void {
    this.deregisterAll();
  }
}

export default Participant;
</script>

<style lang="scss" scoped>
.view-switch {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 1rem;
}

.idea-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;

  .idea-list__card {
    width: 100%;
    max-width: 100%;
  }
}

.idea-swipe {
  height: calc(var(--app-height, 100vh) - 14rem);
  min-height: 20rem;
  display: flex;
  flex-direction: column;

  .idea-swipe__index {
    text-align: center;
    margin-bottom: 0.5rem;
  }

  .idea-swipe__carousel {
    flex: 1;
    min-height: 0;
  }

  .el-carousel__item {
    display: flex;
    justify-content: center;
    padding: 0 3rem;
  }

  .idea-swipe__card {
    width: 100%;
    max-width: 100%;
    max-height: 100%;
    overflow-y: auto;
  }
}
</style>

<template>
  <IdeaFilter :taskId="taskId" v-model="filter" @change="applyFilter" />
  <DragUndo
    :can-undo="undoStack.length > 0"
    :last-moved="lastMovedInfo"
    @undo="undo"
    @showLastMoved="showLastMoved"
  />
  <el-splitter
    ref="data"
    class="selection-splitter idea-splitter"
    :class="{ 'is-dragging': isDraggingIdea }"
    @resize-start="splitterDragStart"
    @resize-end="splitterResized"
    :style="{
      height: `calc(var(--app-height) - ${topContentPosition}px - 1rem)`,
    }"
  >
    <el-splitter-panel
      v-model:size="unselectedSize"
      min="200px"
      max="50%"
      class="unselected"
    >
      <el-collapse v-model="openTabs" class="fill-collapse">
        <el-collapse-item
          v-for="(item, key) in orderGroupContent"
          :key="key"
          :name="key"
        >
          <template #title>
            <CollapseTitle
              :text="key"
              :avatar="item.avatar"
              :color="item.color"
            >
              <span
                role="button"
                class="awesome-icon"
                v-if="item.ideas.length > item.displayCount"
                v-on:click="item.displayCount = 1000"
              >
                <font-awesome-icon icon="ellipsis-h" />
              </span>
            </CollapseTitle>
          </template>
          <draggable
            class="layout__columns drag-area drag-list"
            ghost-class="drag-ghost"
            @start="dragStart"
            :id="key"
            v-model="item.ideas"
            draggable=".item"
            item-key="id"
            group="idea"
            @end="dragDone"
          >
            <template v-slot:item="{ element, index }">
              <IdeaCard
                :key="element.id"
                v-if="index < item.displayCount"
                :id="element.id"
                :idea="element"
                :is-selectable="false"
                :isDraggable="true"
                v-model:collapseIdeas="filter.collapseIdeas"
                class="item"
                :class="{ 'last-moved-idea': element.id === lastMovedIdeaId }"
                @ideaDeleted="refreshInAndOutput"
              />
            </template>
            <template v-slot:footer>
              <AddItem
                v-if="item.ideas.length > item.displayCount"
                :text="
                  $t('module.selection.default.moderatorContent.displayAll')
                "
                :isColumn="false"
                v-on:click="item.displayCount = 1000"
                class="showMore"
              />
            </template>
          </draggable>
        </el-collapse-item>
      </el-collapse>
    </el-splitter-panel>
    <el-splitter-panel v-model:size="selectedSize" min="200px" class="selected">
      <el-collapse v-model="openTabsSelection" class="fill-collapse">
        <el-collapse-item :key="SELECTION_KEY" :name="SELECTION_KEY">
          <template #title>
            <CollapseTitle
              :text="$t('module.selection.default.moderatorContent.selection')"
            >
              <span
                role="button"
                class="awesome-icon"
                v-if="selection.length > displayCount"
                v-on:click="displayCount = 1000"
              >
                <font-awesome-icon icon="ellipsis-h" />
              </span>
            </CollapseTitle>
          </template>
          <draggable
            class="layout__columns drag-area drag-list"
            ghost-class="drag-ghost"
            @start="dragStart"
            :key="SELECTION_KEY"
            :id="SELECTION_KEY"
            v-model="selection"
            draggable=".item"
            item-key="id"
            group="idea"
            @end="dragDone"
          >
            <template v-slot:header>
              <AddItem
                :text="$t('module.selection.default.moderatorContent.add')"
                :isColumn="true"
                :is-clickable="false"
                v-if="selection.length === 0"
              />
            </template>
            <template v-slot:item="{ element, index }">
              <IdeaCard
                :key="element.id"
                v-if="index < displayCount"
                :id="element.id"
                :idea="element"
                :is-selectable="false"
                :isDraggable="true"
                v-model:collapseIdeas="filter.collapseIdeas"
                class="item"
                :class="{ 'last-moved-idea': element.id === lastMovedIdeaId }"
                @ideaDeleted="refreshInAndOutput"
              />
            </template>
            <template v-slot:footer>
              <AddItem
                v-if="selection.length > displayCount"
                :text="
                  $t('module.selection.default.moderatorContent.displayAll')
                "
                :isColumn="false"
                @addNew="displayCount = 1000"
                class="showMore"
              />
            </template>
          </draggable>
        </el-collapse-item>
      </el-collapse>
    </el-splitter-panel>
  </el-splitter>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import { Idea } from '@/types/api/Idea';
import * as ideaService from '@/services/idea-service';
import * as viewService from '@/services/view-service';
import * as cashService from '@/services/cash-service';
import IdeaCard from '@/components/moderator/organisms/cards/IdeaCard.vue';
import * as taskService from '@/services/task-service';
import { Task } from '@/types/api/Task';
import * as selectionService from '@/services/selection-service';
import * as selectService from '@/services/selection-service';
import { EventType } from '@/types/enum/EventType';
import CollapseTitle from '@/components/moderator/atoms/CollapseTitle.vue';
import draggable from 'vuedraggable';
import { OrderGroup, OrderGroupList } from '@/types/api/OrderGroup';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { reloadCollapseTabs } from '@/utils/collapse';
import IdeaSortOrder, { DefaultDisplayCount } from '@/types/enum/IdeaSortOrder';
import AddItem from '@/components/moderator/atoms/AddItem.vue';
import { IModeratorContent } from '@/types/ui/IModeratorContent';
import {
  defaultFilterData,
  FilterData,
} from '@/components/moderator/molecules/IdeaFilterBase.vue';
import IdeaFilter from '@/components/moderator/molecules/IdeaFilter.vue';
import DragUndo, {
  LastMovedInfo,
} from '@/components/moderator/molecules/DragUndo.vue';
import {
  firstPanelMax,
  limitFirstPanel,
  neededColumnListWidth,
  setSplitterPanelMax,
  sizeForPanel,
  splitLayoutKey,
} from '@/utils/splitterLimits';
import { View } from '@/types/api/View';

const SELECTION_KEY = 'selection';
// one column of idea cards (10rem) plus padding
const MIN_PANEL_WIDTH = 200;

@Options({
  components: {
    IdeaCard,
    CollapseTitle,
    AddItem,
    draggable,
    IdeaFilter,
    DragUndo,
  },
})

/* eslint-disable @typescript-eslint/no-explicit-any*/
class ModeratorContent extends Vue implements IModeratorContent {
  @Prop() readonly taskId!: string;
  readonly SELECTION_KEY = SELECTION_KEY;

  task: Task | null = null;
  ideas: Idea[] = [];
  selection: Idea[] = [];
  orderGroupContent: OrderGroupList = {};
  openTabs: string[] = [];
  openTabsSelection: string[] = [SELECTION_KEY];
  displayCount = DefaultDisplayCount;
  isDragging = false;

  // drag and drop: undo steps (the selection before each move) and the idea moved last
  isDraggingIdea = false;
  dragSnapshot: string[] = [];
  undoStack: { ideaId: string; selection: string[] }[] = [];
  lastMovedIdeaId: string | null = null;
  lastMovedInfo: LastMovedInfo | null = null;
  filter: FilterData = { ...defaultFilterData };

  topContentPosition = 80;

  // sizes of the splitter panels unselected | selected, limited by updateSplitSizes
  unselectedSize: number | string = '35%';
  selectedSize: number | string | undefined = undefined;
  // width the moderator wants for unselected (px, or ratio at the start): the panel gets it as
  // far as the limits allow, so it grows again when more ideas need the space
  // while the bar is dragged Element Plus alone moves it (fixed min / max), the content limits
  // are applied on release: correcting it during the drag made the bar lag behind the mouse
  splitterDragging = false;
  // layout the content limits were last calculated for (splitLayoutKey)
  splitLayoutKey = '';
  unselectedDesiredSize = 0.35;
  splitObserver: ResizeObserver | null = null;
  splitFrame = 0;

  inputCash!: cashService.SimplifiedCashEntry<Idea[]>;
  @Watch('taskId', { immediate: true })
  reloadTaskSettings(): void {
    this.deregisterAll();
    taskService.registerGetTaskById(
      this.taskId,
      this.updateTask,
      EndpointAuthorisationType.MODERATOR,
      60 * 60
    );
    this.inputCash = viewService.registerGetInputIdeas(
      this.taskId,
      this.filter.orderType,
      null,
      this.updateInputIdeas,
      EndpointAuthorisationType.MODERATOR,
      20
    );
    // the ideas of a selection task are its selection
    this.selectionCash = selectService.registerGetIdeasForSelection(
      this.taskId,
      this.updateSelectedIdeas,
      EndpointAuthorisationType.MODERATOR,
      20
    );
  }

  loadTopPositions(): void {
    const data = this.$refs.data as { $el?: HTMLElement } | undefined;
    if (data?.$el) {
      this.topContentPosition = data.$el.getBoundingClientRect().top;
    }
  }

  @Watch('task.topicId', { immediate: true })
  onTopicIdChanged(): void {
    if (this.task) {
      viewService.registerGetList(
        this.task.topicId,
        this.updateViews,
        EndpointAuthorisationType.MODERATOR,
        60 * 60
      );
    }
  }

  updateTask(task: Task): void {
    this.task = task;
  }

  views: View[] = [];
  updateViews(views: View[]): void {
    this.views = views;
  }

  inputIdeas: Idea[] = [];
  updateInputIdeas(ideas: Idea[]): void {
    this.inputIdeas = ideas;
    this.updateIdeas();
  }

  selectionCash!: cashService.SimplifiedCashEntry<Idea[]>;

  @Watch('filter.orderType', { deep: true, immediate: true })
  onFilterDataChanged(): void {
    if (this.inputCash) {
      this.inputCash.parameter.urlParameter = ideaService.getIdeaListParameter(
        this.filter.orderType,
        null
      );
      this.inputCash.refreshData();
    }
  }

  reloadTabState = true;
  refreshSelection(reloadTabState = false): void {
    this.reloadTabState = reloadTabState;
    if (this.selectionCash) this.selectionCash.refreshData();
  }

  refreshInput(reloadTabState = false): void {
    this.reloadTabState = reloadTabState;
    if (this.inputCash) this.inputCash.refreshData();
  }

  refreshInAndOutput(reloadTabState = false): void {
    this.reloadTabState = reloadTabState;
    if (this.selectionCash) this.selectionCash.refreshData();
    if (this.inputCash) this.inputCash.refreshData();
  }

  // selection as loaded (unfiltered), the filter is applied in applySelectionFilter
  selectedIdeas: Idea[] = [];
  updateSelectedIdeas(ideas: Idea[]): void {
    this.selectedIdeas = ideas;
    this.applySelectionFilter();
    this.updateIdeas();
  }

  applySelectionFilter(): void {
    this.selection = ideaService.filterIdeas(
      this.selectedIdeas,
      this.filter.stateFilter,
      this.filter.textFilter
    );
  }

  /**
   * The filter (state, text, order) is applied locally. Reloading the ideas is not enough:
   * the cache only informs about changed data, so an unchanged idea list would keep the old filter.
   */
  applyFilter(): void {
    this.reloadTabState = true;
    this.applySelectionFilter();
    this.updateIdeas();
  }

  updateIdeas(): void {
    const selectedIds: string[] = this.selection.map((idea) => idea.id);
    const ideas = ideaService.getOrderGroups(
      viewService.customizeView(
        this.inputIdeas,
        this.views,
        (this as any).$t,
        this.filter.stateFilter,
        this.filter.textFilter,
        this.task ? this.task.input.length : 1
      ),
      this.filter.orderAsc,
      this.orderGroupContent,
      (idea: Idea) => !selectedIds.includes(idea.id)
    );
    const orderGroupName = (this as any).$t(
      'module.selection.default.moderatorContent.unselected'
    );
    let orderGroupContent: OrderGroupList = {};
    switch (this.filter.orderType) {
      case IdeaSortOrder.TIMESTAMP:
      case IdeaSortOrder.ALPHABETICAL:
      case IdeaSortOrder.ORDER:
        orderGroupContent[orderGroupName] = new OrderGroup(
          ideas.ideas.filter((idea) => !selectedIds.includes(idea.id))
        );
        break;
      default:
        orderGroupContent = ideas.oderGroups;
    }
    Object.keys(orderGroupContent).forEach((key) => {
      if (key in this.orderGroupContent)
        orderGroupContent[key].displayCount =
          this.orderGroupContent[key].displayCount;
    });
    const oldTabs = Object.keys(this.orderGroupContent);
    this.orderGroupContent = orderGroupContent;
    this.ideas = ideas.ideas;

    reloadCollapseTabs(
      this.openTabs,
      oldTabs,
      Object.keys(this.orderGroupContent),
      this.reloadTabState
    ).then((tabs) => (this.openTabs = tabs));
    this.reloadTabState = false;
  }

  async mounted(): Promise<void> {
    this.eventBus.off(EventType.CHANGE_SETTINGS);
    this.eventBus.on(EventType.CHANGE_SETTINGS, async (taskId) => {
      if (this.taskId === taskId) {
        this.refreshInput();
      }
    });
    setTimeout(() => {
      this.loadTopPositions();
    }, 500);
    this.observeSplitter();
  }

  updated(): void {
    this.scheduleSplitSizes();
  }

  get splitterPanels(): HTMLElement[] {
    const splitter = this.$refs.data as { $el?: HTMLElement } | undefined;
    if (!splitter?.$el) return [];
    return Array.from(
      splitter.$el.querySelectorAll<HTMLElement>(':scope > .el-splitter-panel')
    );
  }

  /** recalculate the limits when the splitter or the unselected ideas change their size */
  observeSplitter(): void {
    const panels = this.splitterPanels;
    if (panels.length < 2) return;
    this.splitObserver = new ResizeObserver(() => this.scheduleSplitSizes());
    this.splitObserver.observe(panels[0].parentElement as HTMLElement);
    const collapse = panels[0].querySelector('.el-collapse');
    if (collapse) this.splitObserver.observe(collapse);
    this.scheduleSplitSizes();
  }

  splitterDragStart(): void {
    this.splitterDragging = true;
    // the bar can only be dragged as far as the panel may stay
    const panels = this.splitterPanels;
    if (panels.length < 2) return;
    setSplitterPanelMax(this.$refs.data, 0, this.splitMax(panels));
  }

  splitterResized(index: number, sizes: number[]): void {
    this.splitterDragging = false;
    if (sizes.length > 0) this.unselectedDesiredSize = sizes[0];
    // the dragged size stays: the limits are calculated again only when the layout changes
    const panels = this.splitterPanels;
    if (panels.length >= 2) this.splitLayoutKey = splitLayoutKey(panels);
  }

  scheduleSplitSizes(): void {
    if (this.splitFrame) return;
    this.splitFrame = requestAnimationFrame(() => {
      this.splitFrame = 0;
      this.updateSplitSizes();
    });
  }

  /**
   * unselected: at least one column, at most half of the width; as wide as the unselected ideas
   * need or wider, as long as the selection keeps the width it needs
   */
  splitMax(panels: HTMLElement[]): number {
    const total = panels[0].offsetWidth + panels[1].offsetWidth;
    return firstPanelMax(
      total,
      neededColumnListWidth(panels[0]),
      neededColumnListWidth(panels[1]),
      MIN_PANEL_WIDTH
    );
  }

  updateSplitSizes(): void {
    if (this.splitterDragging) return;
    const panels = this.splitterPanels;
    if (panels.length < 2) return;
    const key = splitLayoutKey(panels);
    if (key === this.splitLayoutKey) return;
    this.splitLayoutKey = key;
    const max = this.splitMax(panels);
    setSplitterPanelMax(this.$refs.data, 0, max);
    const sizes = limitFirstPanel(
      panels[0],
      panels[1],
      this.unselectedDesiredSize,
      MIN_PANEL_WIDTH,
      max
    );
    if (sizes) {
      this.unselectedSize = sizeForPanel(this.unselectedSize, sizes.first);
      this.selectedSize = sizeForPanel(this.selectedSize, sizes.second);
    }
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateViews);
    cashService.deregisterAllGet(this.updateTask);
    cashService.deregisterAllGet(this.updateInputIdeas);
    cashService.deregisterAllGet(this.updateSelectedIdeas);
  }

  unmounted(): void {
    this.deregisterAll();
    this.splitObserver?.disconnect();
    if (this.splitFrame) cancelAnimationFrame(this.splitFrame);
  }

  dragStart(): void {
    this.isDraggingIdea = true;
    this.dragSnapshot = this.selection.map((idea) => idea.id);
  }

  async dragDone(event: any): Promise<void> {
    this.isDraggingIdea = false;
    const toSelection = event.to.id == SELECTION_KEY;
    const fromSelection = event.from.id == SELECTION_KEY;
    const moved = event.from !== event.to || event.oldIndex !== event.newIndex;
    if (moved && (toSelection || fromSelection)) {
      this.undoStack.push({
        ideaId: event.item.id,
        selection: this.dragSnapshot,
      });
      this.markLastMoved(event.item.id, toSelection);
    }
    this.isDragging = true;
    if (this.task) {
      if (toSelection) {
        await selectionService.addIdeasToSelection(
          this.task.id,
          this.selection.map((idea) => idea.id) // [event.item.id]
        );
      } else if (fromSelection) {
        await selectionService.removeIdeasFromSelection(this.task.id, [
          event.item.id,
        ]);
      }
    }
    this.isDragging = false;
    this.refreshSelection();
  }

  /** restore the selection as it was before the last move */
  async undo(): Promise<void> {
    const step = this.undoStack.pop();
    if (!step || !this.task) return;
    const current = this.selection.map((idea) => idea.id);
    const added = current.filter((id) => !step.selection.includes(id));
    if (added.length > 0)
      await selectionService.removeIdeasFromSelection(this.task.id, added);
    if (step.selection.length > 0)
      await selectionService.addIdeasToSelection(this.task.id, step.selection);
    this.markLastMoved(step.ideaId, step.selection.includes(step.ideaId));
    this.refreshInAndOutput();
  }

  markLastMoved(ideaId: string, selected: boolean): void {
    this.lastMovedIdeaId = ideaId;
    const idea = [...this.selection, ...this.inputIdeas].find(
      (item) => item.id === ideaId
    );
    const text = idea ? idea.keywords || idea.description || '' : '';
    this.lastMovedInfo = {
      idea: text.length > 60 ? `${text.slice(0, 60)}…` : text,
      target: (this as any).$t(
        selected
          ? 'module.selection.default.moderatorContent.selection'
          : 'module.selection.default.moderatorContent.unselected'
      ),
    };
    // the lists are reloaded after the move: show the idea when it is rendered at its place
    setTimeout(() => this.showLastMoved(), 600);
  }

  showLastMoved(): void {
    if (!this.lastMovedIdeaId) return;
    const card = (this.$el.parentElement ?? document).querySelector(
      `[id="${this.lastMovedIdeaId}"]`
    );
    card?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }
}

export default ModeratorContent;
</script>

<style lang="scss" scoped>
.awesome-icon {
  margin-right: 0.5em;
}

.showMore {
  color: var(--color-highlight-dark);
  border-color: var(--color-highlight-dark);
  cursor: pointer;
}

.el-card:deep(.el-card__body) {
  padding: 14px;
}

.el-collapse-item:deep(.el-collapse-item__content) {
  padding-bottom: 1rem;
}

// unselected | selected: the splitter panels scroll themselves (only when needed); the
// collapse, its items and the drag areas fill the panel height so that ideas can be dropped
// everywhere
// the panels are fragments (panel and bar): scoped classes need :deep
.selection-splitter {
  min-height: 15rem;

  :deep(.unselected) {
    padding-right: 1rem;
  }

  :deep(.selected) {
    padding-left: 1rem;
  }
}

.fill-collapse {
  display: flex;
  flex-direction: column;
  // 2px less: the borders of collapse and items would otherwise always make the panel
  // scroll by a fraction of a pixel
  min-height: calc(100% - 2px);
  // the global collapse margin would always make the panel scroll
  margin-bottom: 0;

  // a long group title must not make the narrow panel scroll horizontally
  :deep(.el-collapse-item__title) {
    min-width: 0;
    overflow: hidden;
  }

  .el-collapse-item {
    flex: 1 0 auto;
    display: flex;
    flex-direction: column;
  }

  .el-collapse-item:deep(.el-collapse-item__wrap) {
    flex: 1 0 auto;
    display: flex;
    flex-direction: column;
  }

  .el-collapse-item:deep(.el-collapse-item__content) {
    flex: 1 0 auto;
    display: flex;
    flex-direction: column;
  }

  .drag-area {
    flex: 1 0 auto;
    align-content: start;
  }
}
</style>

<template>
  <IdeaFilter :taskId="taskId" v-model="filter" @change="applyFilter" />
  <DragUndo
    :can-undo="undoStack.length > 0"
    :last-moved="lastMovedInfo"
    @undo="undo"
    @showLastMoved="showLastMoved"
  />
  <el-splitter
    ref="noCategoryColumn"
    class="categorisation-splitter idea-splitter"
    :class="{ 'is-dragging': isDraggingIdea }"
    @resize-start="splitterDragStart"
    @resize-end="splitterResized"
    :style="{
      height: `calc(var(--app-height) - ${topNoCategoryColumn}px - 1rem)`,
    }"
  >
    <el-splitter-panel
      v-model:size="noCategorySize"
      min="200px"
      max="50%"
      class="no-category"
    >
      <el-collapse v-model="openTabs" class="fill-collapse">
        <el-collapse-item
          v-for="(item, key) in orderGroupContentSelection"
          :key="key"
          :name="key"
        >
          <template #title>
            <CollapseTitle :text="key" :avatar="item.avatar">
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
          <div class="drag-area">
            <draggable
              class="layout__columns drag-area-list drag-list"
              v-model="item.ideas"
              handle=".drag-item"
              item-key="id"
              group="idea"
              ghost-class="drag-ghost"
              @start="dragStart"
              @end="dragDone"
            >
              <template v-slot:item="{ element, index }">
                <IdeaCard
                  :key="element.id"
                  v-if="index < item.displayCount"
                  :id="element.id"
                  :idea="element"
                  :is-selectable="false"
                  :is-editable="true"
                  :isDraggable="true"
                  v-model:collapseIdeas="filter.collapseIdeas"
                  class="drag-item"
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
          </div>
        </el-collapse-item>
      </el-collapse>
    </el-splitter-panel>
    <el-splitter-panel
      v-model:size="categoriesSize"
      min="200px"
      class="categories"
    >
      <div class="scroll-x">
        <draggable
          class="columns is-mobile drag-header"
          v-model="orderGroupContentCardValues"
          handle=".drag-item"
          item-key="id"
          group="category"
          @end="dragCategory"
        >
          <template v-slot:item="{ element }">
            <div class="column">
              <CategoryCard
                v-if="element.category.id !== addCategoryKey"
                :category="element.category"
                v-model:ideas="element.ideas"
                @categoryChanged="refreshCategories"
                @categoryDeleted="refreshOutputAndCategories"
                class="drag-item"
              >
              </CategoryCard>
              <AddItem
                v-else
                :text="$t('module.categorisation.default.moderatorContent.add')"
                :is-column="true"
                @addNew="openCategorySettings"
              />
            </div>
          </template>
        </draggable>
        <div class="columns is-mobile category-columns">
          <draggable
            class="column group-items drag-list"
            v-for="orderGroup in orderGroupContentCardValues"
            :key="orderGroup.id"
            :id="orderGroup.category ? orderGroup.category.id : null"
            v-model="orderGroup.ideas"
            handle=".drag-item"
            item-key="id"
            group="idea"
            ghost-class="drag-ghost"
            @start="dragStart"
            @end="dragDone"
          >
            <template v-slot:header>
              <AddItem
                :text="
                  $t('module.categorisation.default.moderatorContent.dragIdea')
                "
                :is-column="true"
                :is-clickable="false"
                :display-plus="false"
                v-if="orderGroup.ideas.length === 0"
              />
            </template>
            <template v-slot:item="{ element }">
              <IdeaCard
                :key="element.id"
                :id="element.id"
                :idea="element"
                :is-selectable="false"
                :is-editable="true"
                :isDraggable="true"
                v-model:collapseIdeas="filter.collapseIdeas"
                class="drag-item el-main"
                :class="{ 'last-moved-idea': element.id === lastMovedIdeaId }"
                :style="{
                  'border-color': getCategoryColor(orderGroup.category),
                }"
                @ideaDeleted="refreshInAndOutput"
              />
            </template>
          </draggable>
        </div>
      </div>
    </el-splitter-panel>
  </el-splitter>

  <CategorySettings
    v-if="task"
    v-model:show-modal="showCategorySettings"
    :task-id="task.id"
    :addIdeas="orderGroupContentCards[addCategoryKey].ideas"
    :order="categories.length"
    v-model:category-id="editCategoryId"
    @categoryCreated="categoryCreated"
  />
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import draggable from 'vuedraggable';
import IdeaCard from '@/components/moderator/organisms/cards/IdeaCard.vue';
import * as categorisationService from '@/services/categorisation-service';
import { Category, getCategoryColor } from '@/types/api/Category';
import * as taskService from '@/services/task-service';
import * as viewService from '@/services/view-service';
import IdeaSortOrder, {
  IdeaSortOrderHierarchy,
} from '@/types/enum/IdeaSortOrder';
import { Idea } from '@/types/api/Idea';
import { Task } from '@/types/api/Task';
import AddItem from '@/components/moderator/atoms/AddItem.vue';
import CategorySettings from '@/modules/categorisation/default/molecules/CategorySettings.vue';
import CategoryCard from '@/modules/categorisation/default/molecules/CategoryCard.vue';
import CollapseTitle from '@/components/moderator/atoms/CollapseTitle.vue';
import { OrderGroup, OrderGroupList } from '@/types/api/OrderGroup';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { reloadCollapseTabs } from '@/utils/collapse';
import {
  CategoryContent,
  CategoryContentList,
} from '@/types/api/CategoryContent';
import { EventType } from '@/types/enum/EventType';
import { IModeratorContent } from '@/types/ui/IModeratorContent';
import {
  defaultFilterData,
  FilterData,
} from '@/components/moderator/molecules/IdeaFilterBase.vue';
import IdeaFilter from '@/components/moderator/molecules/IdeaFilter.vue';
import DragUndo, {
  LastMovedInfo,
} from '@/components/moderator/molecules/DragUndo.vue';
import * as cashService from '@/services/cash-service';
import { View } from '@/types/api/View';
import * as ideaService from '@/services/idea-service';
import {
  limitFirstPanel,
  sizeForPanel,
  firstPanelMax,
  neededColumnRowWidth,
  setSplitterPanelMax,
  splitLayoutKey,
} from '@/utils/splitterLimits';

// one column of idea cards (10rem) plus padding
const MIN_PANEL_WIDTH = 200;

@Options({
  components: {
    IdeaFilter,
    DragUndo,
    IdeaCard,
    AddItem,
    CategorySettings,
    CategoryCard,
    CollapseTitle,
    draggable,
  },
})

/* eslint-disable @typescript-eslint/no-explicit-any*/
class ModeratorContent extends Vue implements IModeratorContent {
  getCategoryColor = getCategoryColor;
  @Prop() readonly taskId!: string;
  showCategorySettings = false;
  editCategoryId: string | null = null;
  task: Task | null = null;
  categories: Category[] = [];
  ideas: Idea[] = [];

  readonly addCategoryKey = '<new>';
  addCategory = new CategoryContent({
    id: this.addCategoryKey,
    keywords: this.addCategoryKey,
    parameter: { color: 'white' },
  } as Category);
  orderGroupContentCards: CategoryContentList = {};
  orderGroupContentSelection: OrderGroupList = {};
  openTabs: string[] = [];
  isDragging = false;

  // drag and drop: undo steps (the ideas of the changed categories before each move) and the
  // idea moved last
  isDraggingIdea = false;
  dragSnapshot: { [categoryId: string]: string[] } = {};
  undoStack: {
    ideaId: string;
    fromId: string;
    toId: string;
    before: { [categoryId: string]: string[] };
  }[] = [];
  lastMovedIdeaId: string | null = null;
  lastMovedInfo: LastMovedInfo | null = null;

  filter: FilterData = { ...defaultFilterData };

  get orderGroupContentCardValues(): CategoryContent[] {
    return Object.values(this.orderGroupContentCards).sort(
      (a, b) => a.order - b.order
    );
  }

  set orderGroupContentCardValues(list: CategoryContent[]) {
    list.forEach((item, index) => {
      if (item.id !== this.addCategoryKey) item.category.order = index;
    });
  }

  categoryCash!: cashService.SimplifiedCashEntry<Category[]>;
  inputCash!: cashService.SimplifiedCashEntry<Idea[]>;
  outputCash!: cashService.SimplifiedCashEntry<Idea[]>;
  @Watch('taskId', { immediate: true })
  async reloadTaskSettings(): Promise<void> {
    this.deregisterAll();
    taskService.registerGetTaskById(
      this.taskId,
      this.updateTask,
      EndpointAuthorisationType.MODERATOR,
      60 * 60
    );
    this.categoryCash = categorisationService.registerGetCategoriesForTask(
      this.taskId,
      this.updateCategories,
      EndpointAuthorisationType.MODERATOR,
      20
    );
    this.inputCash = viewService.registerGetInputIdeas(
      this.taskId,
      this.filter.orderType,
      null,
      this.updateInputIdeas,
      EndpointAuthorisationType.MODERATOR,
      20
    );
    this.outputCash = viewService.registerGetInputIdeas(
      this.taskId,
      IdeaSortOrderHierarchy,
      this.taskId,
      this.updateCategorisedIdeas,
      EndpointAuthorisationType.MODERATOR,
      20,
      'categorised::'
    );
    this.categories = [];
    this.ideas = [];
    this.openTabs = [];
    this.orderGroupContentSelection = {};
    this.orderGroupContentCards = {};
    this.orderGroupContentCards[this.addCategoryKey] = this.addCategory;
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

  categorisedIdeas: Idea[] = [];
  updateCategorisedIdeas(ideas: Idea[]): void {
    this.categorisedIdeas = ideas;
    this.updateIdeas();
  }

  updateCategories(categories: Category[]): void {
    this.categories = categories;
    this.updateIdeas();
  }

  @Watch('showCategorySettings', { immediate: true })
  onShowCategorySettingsChanged(): void {
    if (
      !this.showCategorySettings &&
      this.addCategoryKey in this.orderGroupContentCards
    ) {
      this.orderGroupContentCards[this.addCategoryKey].ideas.forEach((idea) => {
        const orderGroupName = (this as any).$t(
          'module.categorisation.default.moderatorContent.undefined'
        );
        const inputIdea = this.inputIdeas.find((item) => item.id === idea.id);
        if (inputIdea && inputIdea.orderGroup === idea.orderGroup) {
          switch (this.filter.orderType) {
            case IdeaSortOrder.TIMESTAMP:
            case IdeaSortOrder.ALPHABETICAL:
            case IdeaSortOrder.ORDER:
              this.orderGroupContentSelection[orderGroupName].ideas.push(
                inputIdea
              );
              break;
            default:
              if (inputIdea)
                this.orderGroupContentSelection[
                  inputIdea.orderGroup
                ].ideas.push(inputIdea);
          }
        } else {
          this.orderGroupContentCards[idea.orderText].ideas.push(idea);
        }
      });
      this.orderGroupContentCards[this.addCategoryKey].ideas = [];
    }
  }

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

  async categoryCreated(category: Category): Promise<void> {
    if (this.orderGroupContentCards[this.addCategoryKey].ideas.length > 0) {
      const idea = this.orderGroupContentCards[this.addCategoryKey].ideas[0];
      this.history.push({
        toCategoryId: category.id,
        fromCategoryId: idea.category ? idea.category.id : '',
        ideas: this.orderGroupContentCards[this.addCategoryKey].ideas.map(
          (idea) => idea.id
        ),
      });
      this.refreshOutput();
    }
    await this.refreshCategories();
  }

  reloadTabState = true;
  refreshCategories(reloadTabState = false): void {
    this.reloadTabState = reloadTabState;
    if (this.categoryCash) this.categoryCash.refreshData();
  }

  refreshOutputAndCategories(reloadTabState = false): void {
    this.reloadTabState = reloadTabState;
    if (this.categoryCash) this.categoryCash.refreshData();
    if (this.outputCash) this.outputCash.refreshData();
  }

  /**
   * The filter (state, text, order) is applied locally in updateIdeas. Reloading the ideas is not enough:
   * the cache only informs about changed data, so an unchanged idea list would keep the old filter.
   */
  applyFilter(): void {
    this.reloadTabState = true;
    this.updateIdeas();
  }

  refreshInput(reloadTabState = false): void {
    this.reloadTabState = reloadTabState;
    if (this.inputCash) this.inputCash.refreshData();
  }

  refreshOutput(reloadTabState = false): void {
    this.reloadTabState = reloadTabState;
    if (this.outputCash) this.outputCash.refreshData();
  }

  refreshInAndOutput(reloadTabState = false): void {
    this.reloadTabState = reloadTabState;
    if (this.outputCash) this.outputCash.refreshData();
    if (this.inputCash) this.inputCash.refreshData();
  }

  updateIdeas(): void {
    if (this.isDragging) return;
    const orderGroupContent: CategoryContentList = {};
    this.categories.forEach((category) => {
      orderGroupContent[category.id] = new CategoryContent(category, []);
    });
    const categorizedIdeas = viewService.customizeView(
      this.categorisedIdeas,
      this.views,
      (this as any).$t,
      this.filter.stateFilter,
      this.filter.textFilter,
      this.task ? this.task.input.length : 1,
      false
    );
    categorizedIdeas
      .filter((ideaItem) => ideaItem.category)
      .forEach((ideaItem) => {
        if (ideaItem.orderText) {
          const orderGroup = orderGroupContent[ideaItem.orderText];
          if (orderGroup) {
            orderGroup.ideas.push(ideaItem);
          }
        }
      });
    this.ideas = categorizedIdeas;
    const uncategorizedIdeas = ideaService.getOrderGroups(
      viewService.customizeView(
        this.inputIdeas,
        this.views,
        (this as any).$t,
        this.filter.stateFilter,
        this.filter.textFilter,
        this.task ? this.task.input.length : 1
      ),
      this.filter.orderAsc,
      this.orderGroupContentSelection,
      () => {
        return true;
      }
    );
    const orderGroupName = (this as any).$t(
      'module.categorisation.default.moderatorContent.undefined'
    );
    let orderGroupContentSelection: OrderGroupList = {};
    let orderGroupKeys: string[] = [];
    switch (this.filter.orderType) {
      case IdeaSortOrder.TIMESTAMP:
      case IdeaSortOrder.ALPHABETICAL:
      case IdeaSortOrder.ORDER:
        orderGroupContentSelection[orderGroupName] = new OrderGroup(
          uncategorizedIdeas.ideas.filter((idea) =>
            this.ideas.find(
              (categoryIdea) =>
                categoryIdea.id === idea.id && !categoryIdea.category
            )
          )
        );
        break;
      default:
        orderGroupKeys = Object.keys(uncategorizedIdeas.oderGroups);
        for (const orderGroup of orderGroupKeys) {
          const orderGroupIdeas = uncategorizedIdeas.oderGroups[
            orderGroup
          ].ideas.filter((idea) =>
            this.ideas.find(
              (categoryIdea) =>
                categoryIdea.id === idea.id && !categoryIdea.category
            )
          );
          uncategorizedIdeas.oderGroups[orderGroup].ideas = orderGroupIdeas;
          if (orderGroupIdeas.length === 0)
            delete uncategorizedIdeas.oderGroups[orderGroup];
        }
        orderGroupContentSelection = uncategorizedIdeas.oderGroups;
    }
    Object.keys(orderGroupContentSelection).forEach((key) => {
      if (key in this.orderGroupContentSelection)
        orderGroupContentSelection[key].displayCount =
          this.orderGroupContentSelection[key].displayCount;
    });
    const oldTabs = Object.keys(this.orderGroupContentSelection);
    this.orderGroupContentSelection = orderGroupContentSelection;
    this.orderGroupContentCards = orderGroupContent;
    this.orderGroupContentCards[this.addCategoryKey] = this.addCategory;

    reloadCollapseTabs(
      this.openTabs,
      oldTabs,
      Object.keys(this.orderGroupContentSelection),
      this.reloadTabState
    ).then((tabs) => (this.openTabs = tabs));
    this.reloadTabState = false;
  }

  topNoCategoryColumn = 80;

  // sizes of the splitter panels without category | categories, limited by updateSplitSizes
  noCategorySize: number | string = '25%';
  categoriesSize: number | string | undefined = undefined;
  // width the moderator wants for the ideas without category (px, or ratio at the start): the
  // panel gets it as far as the limits allow
  // while the bar is dragged Element Plus alone moves it (fixed min / max), the content limits
  // are applied on release: correcting it during the drag made the bar lag behind the mouse
  splitterDragging = false;
  // layout the content limits were last calculated for (splitLayoutKey)
  splitLayoutKey = '';
  noCategoryDesiredSize = 0.25;
  splitObserver: ResizeObserver | null = null;
  splitFrame = 0;

  async mounted(): Promise<void> {
    this.orderGroupContentCards[this.addCategoryKey] = this.addCategory;
    this.eventBus.off(EventType.CHANGE_SETTINGS);
    //eslint-disable-next-line @typescript-eslint/no-unused-vars
    this.eventBus.on(EventType.CHANGE_SETTINGS, async (taskId) => {
      this.refreshInput();
    });
    this.observeSplitter();
  }

  updated(): void {
    this.loadTopPositions();
    this.scheduleSplitSizes();
  }

  get splitterPanels(): HTMLElement[] {
    const splitter = this.$refs.noCategoryColumn as
      { $el?: HTMLElement } | undefined;
    if (!splitter?.$el) return [];
    return Array.from(
      splitter.$el.querySelectorAll<HTMLElement>(':scope > .el-splitter-panel')
    );
  }

  /** recalculate the limits when the splitter, the ideas or the categories change their size */
  observeSplitter(): void {
    const panels = this.splitterPanels;
    if (panels.length < 2) return;
    this.splitObserver = new ResizeObserver(() => this.scheduleSplitSizes());
    this.splitObserver.observe(panels[0].parentElement as HTMLElement);
    const collapse = panels[0].querySelector('.el-collapse');
    if (collapse) this.splitObserver.observe(collapse);
    const header = panels[1].querySelector('.drag-header');
    if (header) this.splitObserver.observe(header);
    this.scheduleSplitSizes();
  }

  splitterDragStart(): void {
    this.splitterDragging = true;
    // the bar can only be dragged as far as the panel may stay
    const panels = this.splitterPanels;
    if (panels.length < 2) return;
    setSplitterPanelMax(this.$refs.noCategoryColumn, 0, this.splitMax(panels));
  }

  splitterResized(index: number, sizes: number[]): void {
    this.splitterDragging = false;
    if (sizes.length > 0) this.noCategoryDesiredSize = sizes[0];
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
   * ideas without category: at least one column, at most half of the width and only so wide
   * that all categories stay visible (also wider than these ideas need, if there is room)
   */
  splitMax(panels: HTMLElement[]): number {
    const total = panels[0].offsetWidth + panels[1].offsetWidth;
    const scrollX = panels[1].querySelector<HTMLElement>('.scroll-x');
    const header = panels[1].querySelector<HTMLElement>('.drag-header');
    const categoriesWidth =
      scrollX && header ? neededColumnRowWidth(scrollX, header) : 0;
    return firstPanelMax(total, 0, categoriesWidth, MIN_PANEL_WIDTH);
  }

  updateSplitSizes(): void {
    if (this.splitterDragging) return;
    const panels = this.splitterPanels;
    if (panels.length < 2) return;
    const key = splitLayoutKey(panels);
    if (key === this.splitLayoutKey) return;
    this.splitLayoutKey = key;
    const max = this.splitMax(panels);
    setSplitterPanelMax(this.$refs.noCategoryColumn, 0, max);
    const sizes = limitFirstPanel(
      panels[0],
      panels[1],
      this.noCategoryDesiredSize,
      MIN_PANEL_WIDTH,
      max
    );
    if (sizes) {
      this.noCategorySize = sizeForPanel(this.noCategorySize, sizes.first);
      this.categoriesSize = sizeForPanel(this.categoriesSize, sizes.second);
    }
  }

  loadTopPositions(): void {
    // the splitter is a component: its element is $el
    const splitter = this.$refs.noCategoryColumn as
      { $el?: HTMLElement } | undefined;
    if (splitter?.$el) {
      this.topNoCategoryColumn = splitter.$el.getBoundingClientRect().top;
    }
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateTask);
    cashService.deregisterAllGet(this.updateViews);
    cashService.deregisterAllGet(this.updateInputIdeas);
    cashService.deregisterAllGet(this.updateCategorisedIdeas);
    cashService.deregisterAllGet(this.updateCategories);
  }

  unmounted(): void {
    this.deregisterAll();
    this.splitObserver?.disconnect();
    if (this.splitFrame) cancelAnimationFrame(this.splitFrame);
  }

  openCategorySettings(): void {
    this.editCategoryId = null;
    this.showCategorySettings = true;
  }

  async dragCategory(): Promise<void> {
    this.categories.forEach((category) => {
      categorisationService.putCategory(category);
    });
  }

  dragStart(): void {
    this.isDraggingIdea = true;
    const snapshot: { [categoryId: string]: string[] } = {};
    for (const category of this.categories) {
      const content = this.orderGroupContentCards[category.id];
      if (content) snapshot[category.id] = content.ideas.map((idea) => idea.id);
    }
    this.dragSnapshot = snapshot;
  }

  /** remember the move for undo (not for the column that creates a new category) */
  addUndoStep(event: any): void {
    const fromId: string = event.from.id || '';
    const toId: string = event.to.id || '';
    if (toId === this.addCategoryKey) return;
    if (event.from === event.to && event.oldIndex === event.newIndex) return;
    if (!fromId && !toId) return;
    const before: { [categoryId: string]: string[] } = {};
    for (const id of [fromId, toId]) {
      if (id && this.dragSnapshot[id]) before[id] = this.dragSnapshot[id];
    }
    this.undoStack.push({ ideaId: event.item.id, fromId, toId, before });
    this.markLastMoved(event.item.id, toId);
  }

  /** put the idea moved last back where it was */
  async undo(): Promise<void> {
    const step = this.undoStack.pop();
    if (!step) return;
    if (step.toId && step.toId !== step.fromId) {
      await categorisationService.removeIdeasFromCategory(step.toId, [
        step.ideaId,
      ]);
    }
    if (step.fromId && step.before[step.fromId]) {
      await categorisationService.addIdeasToCategory(
        step.fromId,
        step.before[step.fromId]
      );
    }
    this.markLastMoved(step.ideaId, step.fromId);
    this.refreshInAndOutput();
  }

  markLastMoved(ideaId: string, categoryId: string): void {
    this.lastMovedIdeaId = ideaId;
    const idea = this.inputIdeas.find((item) => item.id === ideaId);
    const text = idea ? idea.keywords || idea.description || '' : '';
    const category = this.categories.find((item) => item.id === categoryId);
    this.lastMovedInfo = {
      idea: text.length > 60 ? `${text.slice(0, 60)}…` : text,
      target: category
        ? category.keywords
        : (this as any).$t(
            'module.categorisation.default.moderatorContent.undefined'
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

  async dragDone(event: any): Promise<void> {
    this.isDraggingIdea = false;
    this.addUndoStep(event);
    this.isDragging = true;
    await this.addToHistory(event);
    if (event.to.id) {
      if (event.to.id === this.addCategoryKey) {
        this.openCategorySettings();
      } else {
        const category = this.categories.find(
          (category) => category.id == event.to.id
        );
        if (category) {
          await categorisationService.addIdeasToCategory(
            event.to.id,
            this.orderGroupContentCards[category.id].ideas.map(
              (idea) => idea.id
            )
          );
        }
        this.refreshOutput();
      }
    } else if (event.from.id) {
      await categorisationService.removeIdeasFromCategory(event.from.id, [
        event.item.id,
      ]);
      this.refreshOutput();
    }
    this.isDragging = false;
  }

  history: { toCategoryId: string; fromCategoryId: string; ideas: string[] }[] =
    [];
  historyIndex = -1;
  async addToHistory(event: any): Promise<void> {
    this.history.length = this.historyIndex + 1;
    if (event.to.id) {
      if (event.to.id !== this.addCategoryKey) {
        const category = this.categories.find(
          (category) => category.id == event.to.id
        );
        if (category) {
          this.history.push({
            toCategoryId: event.to.id,
            fromCategoryId: event.from.id,
            ideas: this.orderGroupContentCards[category.id].ideas.map(
              (idea) => idea.id
            ),
          });
        }
      }
    } else if (event.from.id) {
      this.history.push({
        toCategoryId: event.to.id,
        fromCategoryId: event.from.id,
        ideas: [event.item.id],
      });
    }
    this.historyIndex = this.history.length - 1;
  }

  async executeHistoryStep(index = -1): Promise<void> {
    if (this.history.length > 0) {
      const historyStep =
        index > -1 && this.history.length > index
          ? this.history[index]
          : this.history[this.history.length - 1];
      if (historyStep.toCategoryId) {
        await categorisationService.addIdeasToCategory(
          historyStep.toCategoryId,
          historyStep.ideas
        );
      } else if (historyStep.fromCategoryId) {
        await categorisationService.removeIdeasFromCategory(
          historyStep.fromCategoryId,
          historyStep.ideas
        );
      }
      this.refreshInAndOutput();
      this.refreshCategories();
    }
  }
}

export default ModeratorContent;
</script>

<style lang="scss" scoped>
.add--column.add {
  min-height: unset;
}

.add--column.add:deep(.el-card__body) {
  min-height: unset;
  padding: 5px 14px;
}

// without category | categories: the splitter panels scroll themselves (only when needed);
// the collapse, its items and the drag areas fill the panel height so that ideas can be
// dropped everywhere
// the panels are fragments (panel and bar): scoped classes need :deep
.categorisation-splitter {
  min-height: 15rem;

  :deep(.no-category) {
    padding-right: 1rem;
  }

  // the category columns get the height of the panel and scroll vertically on their own
  :deep(.categories) {
    display: flex;
    flex-direction: column;
    overflow: hidden;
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

  .el-collapse-item:deep(.el-collapse-item__wrap),
  .el-collapse-item:deep(.el-collapse-item__content) {
    flex: 1 0 auto;
    display: flex;
    flex-direction: column;
  }

  .el-collapse-item:deep(.el-collapse-item__content) {
    padding-bottom: 1rem;
  }

  .drag-area {
    flex: 1 0 auto;
    display: flex;
    flex-direction: column;
  }

  .drag-area-list {
    flex: 1 0 auto;
  }
}

.scroll-x {
  flex: 1;
  min-height: 0;
  display: flex;
  flex-direction: column;
  overflow-x: auto;
  overflow-y: hidden;
  scrollbar-color: var(--color-primary) var(--color-gray);
  scrollbar-width: thin;
  padding: 1rem 1rem 0 1rem;

  .columns:last-child {
    margin-bottom: 0;
  }
}

.category-columns {
  flex: 1;
  min-height: 0;
}

.group-items {
  //max-height: calc(var(--app-height) / 2);
  overflow-y: auto;
  scrollbar-color: var(--color-primary) var(--color-gray);
  scrollbar-width: thin;
  padding: 0 0.75rem;
}

.drag-header:deep(.column) {
  .el-card,
  .item {
    height: 100%;
  }
}

.column {
  max-width: 25%;
  min-width: 10rem;
}

.column:deep(.el-card) {
  height: unset;
}

.column:deep(.item) {
  height: unset;
}

.item {
  cursor: grab;
}

.awesome-icon {
  margin-right: 0.5em;
}

.drag-item {
  cursor: grab;
}

.showMore {
  color: var(--color-highlight-dark);
  border-color: var(--color-highlight-dark);
  cursor: pointer;
}

.el-card:deep(.el-card__body) {
  padding: 14px;
}
</style>

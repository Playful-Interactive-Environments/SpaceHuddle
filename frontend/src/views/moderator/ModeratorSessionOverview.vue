<template>
  <ModeratorNavigationLayout>
    <template v-slot:content>
      <h1>{{ $t('moderator.organism.session.overview.header') }}</h1>
      <div v-loading="isLoading">
        <TutorialStep step="filter" type="sessionOverview" :order="1">
          <SessionFilter v-model="filter" :sessions="sessions" />
        </TutorialStep>
        <TutorialStep step="add" type="sessionOverview" :order="0">
          <AddItem
            :text="$t('moderator.organism.session.overview.add')"
            @addNew="showSettings = true"
          />
        </TutorialStep>
        <SessionGroupSection
          v-for="group in groups"
          :key="group.key"
          :group="group"
          :view="filter.view"
          :has-header="filter.groupBy !== SessionGroupBy.NONE"
          @updated="refreshSessions"
        />
        <AddItem
          v-if="hiddenCount > 0"
          :text="hiddenCount + $t('moderator.organism.session.overview.hidden')"
          :display-plus="false"
          @addNew="resetFilters"
        />
      </div>
      <SessionSettings
        v-model:show-modal="showSettings"
        @sessionUpdated="refreshSessions"
      />
    </template>
  </ModeratorNavigationLayout>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Session } from '@/types/api/Session';
import AddItem from '@/components/moderator/atoms/AddItem.vue';
import SessionGroupSection from '@/components/moderator/organisms/SessionGroupSection.vue';
import SessionSettings from '@/components/moderator/organisms/settings/SessionSettings.vue';
import * as sessionService from '@/services/session-service';
import * as sessionFilterService from '@/services/session-filter-service';
import { groupSessions, SessionGroup } from '@/services/session-group-service';
import ModeratorNavigationLayout from '@/components/moderator/organisms/layout/ModeratorNavigationLayout.vue';
import TutorialStep from '@/components/shared/atoms/TutorialStep.vue';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as cashService from '@/services/cash-service';
import SessionFilter from '@/components/moderator/molecules/SessionFilter.vue';
import {
  getDefaultSessionFilter,
  SessionFilterData,
} from '@/types/api/SessionFilterData';
import { SessionGroupBy } from '@/types/enum/SessionOverviewDisplay';
import SessionSortOrder from '@/types/enum/SessionSortOrder';
import { Watch } from 'vue-property-decorator';
import { debounce } from 'lodash-es';

const SAVE_FILTER_DELAY = 500;

@Options({
  components: {
    SessionFilter,
    TutorialStep,
    AddItem,
    SessionGroupSection,
    SessionSettings,
    ModeratorNavigationLayout,
  },
})
class ModeratorSessionOverview extends Vue {
  sessions: Session[] = [];
  filteredSessions: Session[] = [];
  showSettings = false;
  filter: SessionFilterData = getDefaultSessionFilter();
  filterLoaded = false;
  sessionsLoaded = false;
  errors: string[] = [];
  sessionCash!: cashService.SimplifiedCashEntry<Session[]>;

  SessionGroupBy = SessionGroupBy;

  get groups(): SessionGroup[] {
    return groupSessions(this.filteredSessions, this.filter.groupBy);
  }

  get hiddenCount(): number {
    return this.sessions.length - this.filteredSessions.length;
  }

  get isLoading(): boolean {
    return !this.filterLoaded || !this.sessionsLoaded;
  }

  mounted(): void {
    this.loadFilter();
    this.sessionCash = sessionService.registerGetList(
      this.updateSessions,
      EndpointAuthorisationType.MODERATOR,
      2 * 60
    );
  }

  async loadFilter(): Promise<void> {
    this.filter = await sessionFilterService.getSessionFilter();
    // the watcher runs before the next tick; the loaded filter is not saved again
    await this.$nextTick();
    this.filterLoaded = true;
  }

  @Watch('filter', { deep: true })
  onFilterChanged(): void {
    this.updateFilteredSessions(this.sessions);
    if (this.filterLoaded) this.saveFilter();
  }

  // the text filter changes with every key
  saveFilter = debounce((): void => {
    // the filter is already applied and errors are shown by the interceptor
    sessionFilterService.putSessionFilter(this.filter).catch(() => undefined);
  }, SAVE_FILTER_DELAY);

  updateSessions(): void {
    this.sessions = this.sessionCash.data ?? [];
    this.sessionsLoaded = true;
    this.updateFilteredSessions(this.sessions);
  }

  updateFilteredSessions(sessions: Session[]): void {
    const orderType = this.filter.orderType;
    const dataList = sessionFilterService.getOrderGroups(
      sessions,
      this.filter.orderAsc
    );
    switch (orderType) {
      case SessionSortOrder.CHRONOLOGICAL:
      case SessionSortOrder.ALPHABETICAL:
      case SessionSortOrder.TOPICS:
      case SessionSortOrder.TASKS:
      case SessionSortOrder.MODERATORS:
      case SessionSortOrder.PARTICIPANTS:
        this.filteredSessions = sessionFilterService.filterSessions(
          dataList[orderType.toUpperCase()].sessions,
          this.filter
        );
        break;
      default:
        this.filteredSessions = this.sessions;
    }
  }

  resetFilters(): void {
    this.filter.textFilter = '';
    this.filter.tags = [];
    this.filter.modules = [];
    this.filter.role = '';
    this.filter.states = [];
  }

  refreshSessions(): void {
    this.sessionCash.refreshData();
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateSessions);
  }

  unmounted(): void {
    this.deregisterAll();
    this.saveFilter.flush();
  }
}

export default ModeratorSessionOverview;
</script>

<style lang="scss" scoped>
.add {
  margin: 1rem 0;
}
</style>

<template>
  <div class="session-filter">
    <div class="session-filter__part">
      <el-input
        v-model="modelValue.textFilter"
        class="session-filter__search"
        :placeholder="$t('moderator.molecule.sessionFilter.filterPlaceholder')"
        :aria-label="$t('moderator.molecule.sessionFilter.filterPlaceholder')"
        :maxlength="maxTextLength"
        size="large"
        clearable
      >
        <template #prefix>
          <font-awesome-icon icon="search" />
        </template>
      </el-input>
      <el-select
        class="session-filter__select"
        v-model="modelValue.states"
        :placeholder="$t('moderator.molecule.sessionFilter.statePlaceholder')"
        :aria-label="$t('moderator.molecule.sessionFilter.statePlaceholder')"
        clearable
        multiple
        collapse-tags
        collapse-tags-tooltip
        size="large"
      >
        <el-option
          v-for="state in Object.values(SessionState)"
          :key="state"
          :value="state"
          :label="$t(`enum.sessionState.${state}`)"
        />
      </el-select>
      <el-select
        class="session-filter__select"
        v-model="modelValue.role"
        :placeholder="$t('moderator.molecule.sessionFilter.rolePlaceholder')"
        :aria-label="$t('moderator.molecule.sessionFilter.rolePlaceholder')"
        size="large"
      >
        <el-option
          v-for="usertype in UserTypeList"
          :key="usertype"
          :value="usertype"
          :label="$t(`enum.userType.${usertype ? usertype : 'ALL'}`)"
        >
        </el-option>
      </el-select>
      <el-select
        class="session-filter__select"
        v-model="modelValue.modules"
        :placeholder="$t('moderator.molecule.sessionFilter.modulePlaceholder')"
        :aria-label="$t('moderator.molecule.sessionFilter.modulePlaceholder')"
        clearable
        multiple
        filterable
        collapse-tags
        collapse-tags-tooltip
        size="large"
      >
        <el-option-group
          v-for="group in moduleGroups"
          :key="group.taskType"
          :label="$t(`enum.taskType.${group.taskType}`)"
        >
          <el-option
            v-for="module in group.modules"
            :key="module"
            :value="module"
            :label="getModuleTitle(module)"
          />
        </el-option-group>
      </el-select>
      <el-select
        class="session-filter__select"
        v-model="modelValue.tags"
        :placeholder="$t('moderator.molecule.sessionFilter.tagPlaceholder')"
        :aria-label="$t('moderator.molecule.sessionFilter.tagPlaceholder')"
        clearable
        multiple
        filterable
        collapse-tags
        collapse-tags-tooltip
        size="large"
      >
        <el-option
          v-for="tag in tagList"
          :key="tag"
          :value="tag"
          :label="tag"
        />
      </el-select>
    </div>
    <div class="session-filter__part session-filter__part--display">
      <el-select
        class="session-filter__select"
        v-model="modelValue.groupBy"
        :aria-label="$t('moderator.molecule.sessionFilter.groupBy')"
        size="large"
      >
        <template #prefix>
          <font-awesome-icon icon="layer-group" />
        </template>
        <el-option
          v-for="groupBy in Object.values(SessionGroupBy)"
          :key="groupBy"
          :value="groupBy"
          :label="$t(`enum.sessionGroupBy.${groupBy}`)"
        />
      </el-select>
      <div class="session-filter__order">
        <el-select
          v-model="modelValue.orderType"
          class="session-filter__select"
          :aria-label="$t('moderator.molecule.sessionFilter.orderBy')"
          size="large"
        >
          <template #prefix>
            <font-awesome-icon icon="sort" />
          </template>
          <el-option
            v-for="type in sessionSortOrderOptions"
            :key="type.orderType"
            :value="type.orderType"
            :label="$t(`enum.sessionSortOrder.${type.orderType}`)"
          />
        </el-select>
        <ToolTip :text="orderDirection">
          <button
            type="button"
            class="session-filter__button"
            :aria-label="orderDirection"
            @click="changeOrderAsc"
          >
            <font-awesome-icon
              :icon="
                modelValue.orderAsc
                  ? 'arrow-down-short-wide'
                  : 'arrow-up-short-wide'
              "
            />
          </button>
        </ToolTip>
      </div>
      <TutorialStep step="display" type="sessionOverview" :order="2">
        <div class="session-filter__views" role="group">
          <ToolTip
            v-for="view in views"
            :key="view.key"
            :text="$t(`enum.sessionView.${view.key}`)"
          >
            <button
              type="button"
              class="session-filter__button"
              :aria-label="$t(`enum.sessionView.${view.key}`)"
              :aria-pressed="modelValue.view === view.key"
              @click="modelValue.view = view.key"
            >
              <font-awesome-icon :icon="view.icon" />
            </button>
          </ToolTip>
        </div>
      </TutorialStep>
    </div>
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import { SessionSortOrderOption } from '@/types/api/SessionOrderGroup';
import { Session } from '@/types/api/Session';
import { SessionFilterData } from '@/types/api/SessionFilterData';
import { getSessionSortOrderOptions } from '@/services/session-filter-service';
import ToolTip from '@/components/shared/atoms/ToolTip.vue';
import TutorialStep from '@/components/shared/atoms/TutorialStep.vue';
import {
  SessionGroupBy,
  SessionView,
} from '@/types/enum/SessionOverviewDisplay';
import SessionState from '@/types/enum/SessionState';
import UserType from '@/types/enum/UserType';
import TaskType from '@/types/enum/TaskType';

/** limit of the API */
const MAX_TEXT_LENGTH = 255;

interface ModuleGroup {
  taskType: TaskType;
  modules: string[];
}

@Options({
  components: { ToolTip, TutorialStep },
})
class SessionFilter extends Vue {
  @Prop({ required: true }) modelValue!: SessionFilterData;
  /** all sessions; only their modules and tags are offered */
  @Prop({ default: () => [] }) readonly sessions!: Session[];
  sessionSortOrderOptions: SessionSortOrderOption[] = [];
  maxTextLength = MAX_TEXT_LENGTH;
  views = [
    { key: SessionView.CARDS, icon: 'grip' },
    { key: SessionView.LIST, icon: 'list' },
  ];

  SessionGroupBy = SessionGroupBy;
  SessionState = SessionState;

  get UserTypeList(): string[] {
    const list: string[] = [''];
    list.push(
      ...Object.keys(UserType).filter(
        (item) => item !== UserType.PARTICIPANT.toUpperCase()
      )
    );
    return list;
  }

  // the selected values are always offered, so that a stored filter which no
  // longer matches a session stays visible and can be removed
  get tagList(): string[] {
    const tags = this.sessions.flatMap((session) => session.tags);
    return [...new Set([...tags, ...this.modelValue.tags])].sort((a, b) =>
      a.localeCompare(b)
    );
  }

  get moduleGroups(): ModuleGroup[] {
    const used = this.sessions.flatMap((session) => session.modules);
    // old sessions can contain modules which no longer exist in the frontend
    const modules = [...new Set([...used, ...this.modelValue.modules])].filter(
      (module) => this.$te(this.getModuleTitleKey(module), 'en')
    );
    return Object.values(TaskType)
      .map((taskType) => ({
        taskType,
        modules: modules
          .filter((module) => module.startsWith(`${taskType}.`))
          .sort((a, b) =>
            this.getModuleTitle(a).localeCompare(this.getModuleTitle(b))
          ),
      }))
      .filter((group) => group.modules.length > 0);
  }

  getModuleTitleKey(module: string): string {
    return `module.${module}.description.title`;
  }

  getModuleTitle(module: string): string {
    return this.$t(this.getModuleTitleKey(module));
  }

  mounted(): void {
    this.sessionSortOrderOptions = getSessionSortOrderOptions();
  }

  get orderDirection(): string {
    return this.modelValue.orderAsc
      ? this.$t('moderator.molecule.sessionFilter.sortAscending')
      : this.$t('moderator.molecule.sessionFilter.sortDescending');
  }

  changeOrderAsc(): void {
    this.modelValue.orderAsc = !this.modelValue.orderAsc;
  }
}

export default SessionFilter;
</script>

<style lang="scss" scoped>
.session-filter {
  --control-height: 2.5rem;

  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem 2rem;
  margin: 0.5rem 0;

  &__part {
    display: flex;
    flex: 1 1 24rem;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;

    &--display {
      flex: 0 0 auto;
      max-width: 100%;
      margin-left: auto;
    }
  }

  &__search {
    width: 14rem;
  }

  &__select {
    width: 10.5rem;
  }

  // sort criterion and direction belong together
  &__order {
    display: flex;
    align-items: center;
  }

  &__button {
    display: flex;
    align-items: center;
    justify-content: center;
    width: var(--control-height);
    height: var(--control-height);
    border: none;
    border-radius: var(--border-radius-small);
    color: var(--color-dark-contrast);
    background: none;
    cursor: pointer;

    @media (hover: hover) {
      &:hover {
        background-color: var(--color-background-dark);
      }
    }

    &:focus-visible {
      outline: 2px solid var(--color-dark-contrast);
      outline-offset: -2px;
    }

    &[aria-pressed='true'] {
      color: white;
      background-color: var(--color-dark-contrast);
    }
  }

  &__views {
    display: flex;
    border-radius: var(--border-radius-small);
    background-color: white;
  }
}
</style>

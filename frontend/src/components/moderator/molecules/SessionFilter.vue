<template>
  <div class="level filter_options">
    <div class="level-right">
      <div class="level-item">
        <el-select v-model="modelValue.role" size="large">
          <template #prefix>
            <font-awesome-icon icon="filter" />
          </template>
          <el-option
            v-for="usertype in UserTypeList"
            :key="usertype"
            :value="usertype"
            :label="$t(`enum.userType.${usertype ? usertype : 'ALL'}`)"
          >
          </el-option>
        </el-select>
      </div>
      <div class="level-item">
        <el-input
          v-model="modelValue.textFilter"
          :placeholder="
            $t('moderator.molecule.sessionFilter.filterPlaceholder')
          "
          :maxlength="maxTextLength"
          clearable
        >
          <template #prefix>
            <font-awesome-icon icon="filter" />
          </template>
        </el-input>
      </div>
      <div class="level-item">
        <el-select
          v-model="modelValue.modules"
          :placeholder="
            $t('moderator.molecule.sessionFilter.modulePlaceholder')
          "
          :aria-label="$t('moderator.molecule.sessionFilter.modulePlaceholder')"
          clearable
          multiple
          filterable
          collapse-tags
          collapse-tags-tooltip
          size="large"
        >
          <template #prefix>
            <font-awesome-icon icon="filter" />
          </template>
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
      </div>
      <div class="level-item">
        <el-select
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
          <template #prefix>
            <font-awesome-icon icon="filter" />
          </template>
          <el-option
            v-for="tag in tagList"
            :key="tag"
            :value="tag"
            :label="tag"
          />
        </el-select>
      </div>
      <div class="level-item">
        <el-select v-model="modelValue.orderType">
          <template v-slot:prefix>
            <font-awesome-icon icon="sort" class="el-icon" />
          </template>
          <el-option
            v-for="type in sessionSortOrderOptions"
            :key="type.orderType"
            :value="type.orderType"
            :label="$t(`enum.sessionSortOrder.${type.orderType}`)"
          >
            <span>
              {{ $t(`enum.sessionSortOrder.${type.orderType}`) }}
            </span>
          </el-option>
        </el-select>
      </div>
      <div class="level-item">
        <div class="link" @click="changeOrderAsc">
          <ToolTip
            :text="
              modelValue.orderAsc
                ? $t('moderator.molecule.sessionFilter.sortAscending')
                : $t('moderator.molecule.sessionFilter.sortDescending')
            "
          >
            <font-awesome-icon
              :icon="
                modelValue.orderAsc
                  ? 'arrow-down-short-wide'
                  : 'arrow-up-short-wide'
              "
            />
          </ToolTip>
        </div>
      </div>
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
import UserType from '@/types/enum/UserType';
import TaskType from '@/types/enum/TaskType';

/** limit of the API */
const MAX_TEXT_LENGTH = 255;

interface ModuleGroup {
  taskType: TaskType;
  modules: string[];
}

@Options({
  components: { ToolTip },
})
class SessionFilter extends Vue {
  @Prop({ required: true }) modelValue!: SessionFilterData;
  /** all sessions; only their modules and tags are offered */
  @Prop({ default: () => [] }) readonly sessions!: Session[];
  sessionSortOrderOptions: SessionSortOrderOption[] = [];
  maxTextLength = MAX_TEXT_LENGTH;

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

  changeOrderAsc(): void {
    this.modelValue.orderAsc = !this.modelValue.orderAsc;
  }
}

export default SessionFilter;
</script>

<style lang="scss" scoped>
.el-input:deep(.el-input__prefix-inner) {
  padding: 0 0.5rem;
  margin: auto;
}

.link {
  background-color: var(--color-background);
  z-index: 10;
  padding: 0 0.5rem;
}

.filter_options {
  margin: 5px;
  flex-direction: row-reverse;

  .level-right {
    flex-shrink: 1;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 0.75rem;
  }

  .level-item {
    margin: 0;
  }
}

.disabled {
  color: var(--color-highlight);
}

.el-select,
.el-input {
  width: 12rem;
}
</style>

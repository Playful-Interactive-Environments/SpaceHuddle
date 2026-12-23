<template>
  <el-form-item
    v-if="templates.length > 0"
    :label="$t('moderator.organism.settings.sessionSettings.template')"
  >
    <el-scrollbar always>
      <div class="flex-content">
        <AddItem
          :text="$t('moderator.organism.settings.sessionSettings.empty')"
          :isColumn="true"
          @addNew="$emit('update:modelValue', null)"
          :class="{ selected: !modelValue }"
          class="template"
        />
        <el-card
          v-for="item of templates"
          :key="item.id"
          shadow="hover"
          class="template"
          :class="{ selected: modelValue?.id === item.id }"
          @click="$emit('update:modelValue', item)"
        >
          <div class="title">{{ item.title }}</div>
          <div class="descending">{{ item.description }}</div>
        </el-card>
      </div>
    </el-scrollbar>
  </el-form-item>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import { Session } from '@/types/api/Session';
import * as sessionService from '@/services/session-service';
import * as cashService from '@/services/cash-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import AddItem from '@/components/moderator/atoms/AddItem.vue';

/** Selects the template of a new session (null: empty session). */
@Options({
  components: { AddItem },
  emits: ['update:modelValue'],
})
class SessionTemplateSelect extends Vue {
  @Prop({ default: null }) readonly modelValue!: Session | null;
  templates: Session[] = [];

  mounted(): void {
    sessionService.registerGetTemplateList(
      this.updateTemplates,
      EndpointAuthorisationType.MODERATOR,
      60 * 60
    );
  }

  unmounted(): void {
    cashService.deregisterAllGet(this.updateTemplates);
  }

  updateTemplates(list: Session[]): void {
    this.templates = list;
  }
}

export default SessionTemplateSelect;
</script>

<style lang="scss" scoped>
.template {
  color: var(--color-highlight-dark);
  border-color: var(--color-highlight-dark);
  cursor: pointer;
  min-height: calc(110rem / 16);
  height: 100%;
  background-color: unset;
}

.flex-content {
  display: flex;
  margin-bottom: 1rem;

  .el-card {
    flex-shrink: 0;
    width: 15rem;
    margin: 0 0.5rem;

    .title {
      font-weight: var(--font-weight-semibold);
      font-size: var(--font-size-large);
    }
  }
}

.selected {
  background-color: white;
}
</style>

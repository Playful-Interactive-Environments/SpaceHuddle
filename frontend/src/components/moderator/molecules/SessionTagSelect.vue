<template>
  <el-select
    :model-value="modelValue"
    multiple
    filterable
    allow-create
    default-first-option
    clearable
    :placeholder="
      $t('moderator.organism.settings.sessionSettings.tagsPlaceholder')
    "
    :aria-label="$t('moderator.organism.settings.sessionSettings.tags')"
    @update:model-value="updateTags"
  >
    <template #prefix>
      <font-awesome-icon icon="tag" class="el-icon" />
    </template>
    <el-option v-for="tag in tagList" :key="tag" :value="tag" :label="tag" />
  </el-select>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import * as sessionService from '@/services/session-service';
import * as cashService from '@/services/cash-service';

/** Selects the tags of a session: used tags are suggested, new ones can be typed. */
@Options({
  components: {},
  emits: ['update:modelValue'],
})
class SessionTagSelect extends Vue {
  @Prop({ default: () => [] }) readonly modelValue!: string[];
  tagList: string[] = [];

  mounted(): void {
    sessionService.registerGetTags(this.updateTagList);
  }

  unmounted(): void {
    cashService.deregisterAllGet(this.updateTagList);
  }

  updateTagList(tags: string[]): void {
    this.tagList = tags;
  }

  updateTags(tags: string[]): void {
    const cleaned = tags.map((tag) => tag.trim()).filter((tag) => tag);
    this.$emit('update:modelValue', [...new Set(cleaned)]);
  }
}

export default SessionTagSelect;
</script>

<style lang="scss" scoped>
// all tags are visible while editing (selects show them in one line by default)
.el-select :deep(.el-select__selection) {
  flex-wrap: wrap;
}
</style>

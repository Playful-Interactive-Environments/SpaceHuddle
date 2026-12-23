<template>
  <ToolTip v-if="tasks.length > 0" :text="description" :show-after="300">
    <div class="task-bar" role="img" :aria-label="description">
      <span
        v-for="(task, index) in tasks"
        :key="index"
        class="task-bar__task"
        :class="{ 'task-bar__task--open': !task.done }"
        :style="{ backgroundColor: task.color }"
      ></span>
    </div>
  </ToolTip>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import ToolTip from '@/components/shared/atoms/ToolTip.vue';
import { Session } from '@/types/api/Session';
import { getColorOfType } from '@/types/enum/TaskCategory';
import {
  getCategoryProgress,
  isTaskDone,
} from '@/services/session-state-service';

interface BarTask {
  color?: string;
  done: boolean;
}

/** One section per task in the colour of its category; open tasks are pale. */
@Options({
  components: { ToolTip },
})
class SessionTaskBar extends Vue {
  @Prop({ required: true }) readonly session!: Session;

  get tasks(): BarTask[] {
    return (this.session.tasks ?? []).map((task) => ({
      color: getColorOfType(task.taskType),
      done: isTaskDone(task),
    }));
  }

  get description(): string {
    return getCategoryProgress(this.session)
      .map((item) =>
        this.$t('moderator.molecule.sessionTaskBar.category', {
          category: this.$t(`enum.taskCategory.${item.category}`),
          done: item.doneCount,
          count: item.taskCount,
        })
      )
      .join(', ');
  }
}

export default SessionTaskBar;
</script>

<style lang="scss" scoped>
.task-bar {
  display: flex;
  gap: 2px;
  // the padding makes the narrow bar easier to hit for the tooltip
  height: 1rem;
  padding: 0.25rem 0;

  &__task {
    flex: 1;
    border-radius: 2px;

    &--open {
      opacity: 0.3;
    }
  }
}
</style>

<template>
  <div>
    <Highscore :task-id="taskId" />
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import { IModeratorContent } from '@/types/ui/IModeratorContent';
import Highscore from '@/modules/playing/moveit/organisms/Highscore.vue';

@Options({
  components: { Highscore },
})
class ModeratorContent extends Vue implements IModeratorContent {
  @Prop() readonly taskId!: string;

  reloadTaskSettings(): void {
    //
  }
}

export default ModeratorContent;
</script>

<style scoped></style>

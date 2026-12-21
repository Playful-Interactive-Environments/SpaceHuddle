<template>
  <Highscore :task-id="taskId" />
  <LevelStatistic :task-id="taskId" />
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import LevelStatistic from '@/modules/playing/coolit/organisms/LevelStatistic.vue';
import Highscore from '@/modules/playing/coolit/organisms/Highscore.vue';

@Options({
  components: { LevelStatistic, Highscore },
})
class ModuleStatistic extends Vue {
  @Prop() readonly taskId!: string;
}

export default ModuleStatistic;
</script>

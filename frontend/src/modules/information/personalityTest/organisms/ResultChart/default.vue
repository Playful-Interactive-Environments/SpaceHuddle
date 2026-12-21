<template>
  <div></div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import { ResultChartType } from '@/modules/information/personalityTest/types/ResultChartType';

@Options({
  components: {},
  emits: [],
})
class ResultChart extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ default: ResultChartType.MODERATOR })
  readonly chartType!: ResultChartType;
}

export default ResultChart;
</script>

<style lang="scss" scoped></style>

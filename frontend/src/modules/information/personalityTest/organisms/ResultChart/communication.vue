<template>
  <ResultTypeValuesChart :task-id="taskId" :test="test" />
  <ResultTypeValuesChart
    v-if="chartType === ResultChartType.STATISTIC"
    :task-id="taskId"
    :show-all="true"
    :test="test"
  />
  <ResultTypeValuesChart
    v-if="chartType === ResultChartType.STATISTIC"
    :task-id="taskId"
    :show-details="true"
    :test="test"
  />
  <ScoreRadar
    v-if="chartType === ResultChartType.STATISTIC"
    :task-id="taskId"
    :test="test"
  />
  <CategoryDistributionCharts
    v-if="chartType === ResultChartType.STATISTIC"
    :task-id="taskId"
    :test="test"
  />
  <ScoreHeatmap
    v-if="chartType === ResultChartType.STATISTIC"
    :task-id="taskId"
    :test="test"
  />
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import { ResultChartType } from '@/modules/information/personalityTest/types/ResultChartType';
import ResultTypeValuesChart from '@/modules/information/personalityTest/organisms/ResultChart/ResultTypeValuesChart.vue';
import ScoreHeatmap from '@/modules/information/personalityTest/organisms/ResultChart/ScoreHeatmap.vue';
import ScoreRadar from '@/modules/information/personalityTest/organisms/ResultChart/ScoreRadar.vue';
import CategoryDistributionCharts from '@/modules/information/personalityTest/organisms/ResultChart/CategoryDistributionCharts.vue';

@Options({
  components: {
    ResultTypeValuesChart,
    ScoreHeatmap,
    ScoreRadar,
    CategoryDistributionCharts,
  },
  emits: [],
})
class ResultChart extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ default: ResultChartType.MODERATOR })
  readonly chartType!: ResultChartType;

  ResultChartType = ResultChartType;
  test = 'communication';
}

export default ResultChart;
</script>

<style lang="scss" scoped></style>

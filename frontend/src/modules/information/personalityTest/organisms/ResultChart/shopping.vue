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
  <ShoppingPointsChart
    v-if="chartType === ResultChartType.STATISTIC"
    :task-id="taskId"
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
import ShoppingPointsChart from '@/modules/information/personalityTest/organisms/ResultChart/ShoppingPointsChart.vue';
import ScoreRadar from '@/modules/information/personalityTest/organisms/ResultChart/ScoreRadar.vue';
import CategoryDistributionCharts from '@/modules/information/personalityTest/organisms/ResultChart/CategoryDistributionCharts.vue';

/**
 * Shopping only stores the total points (10..50); the type follows from the point range.
 * - primary / secondary type, rank distribution, grid: order of the types by the distance
 *   of the points to their point ranges (see getShoppingTypeValues)
 * - ShoppingPointsChart: the reached total points with the point ranges of the types
 * - radar chart: affinity to each type (10 = own type, see getShoppingTypeValues)
 * - charts per type and heatmap: distance in points to the point range of each type
 */
@Options({
  components: {
    ResultTypeValuesChart,
    ScoreHeatmap,
    ScoreRadar,
    CategoryDistributionCharts,
    ShoppingPointsChart,
  },
  emits: [],
})
class ResultChart extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ default: ResultChartType.MODERATOR })
  readonly chartType!: ResultChartType;

  ResultChartType = ResultChartType;
  test = 'shopping';
}

export default ResultChart;
</script>

<style lang="scss" scoped></style>

<template>
  <DetailResult
    :task-id="taskId"
    :show-exception="chartType !== ResultChartType.PUBLIC"
  />
  <DetailResult
    v-if="chartType === ResultChartType.STATISTIC"
    :task-id="taskId"
    :show-all="true"
  />
  <DetailResult
    v-if="chartType === ResultChartType.STATISTIC"
    :task-id="taskId"
    :show-details="true"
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
import DetailResult from '@/modules/information/personalityTest/organisms/ResultChart/brainhex/DetailResult.vue';
import { ResultChartType } from '@/modules/information/personalityTest/types/ResultChartType';
import ScoreHeatmap from '@/modules/information/personalityTest/organisms/ResultChart/ScoreHeatmap.vue';
import ScoreRadar from '@/modules/information/personalityTest/organisms/ResultChart/ScoreRadar.vue';
import CategoryDistributionCharts from '@/modules/information/personalityTest/organisms/ResultChart/CategoryDistributionCharts.vue';

@Options({
  components: {
    DetailResult,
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
  test = 'brainhex';
}

export default ResultChart;
</script>

<style lang="scss" scoped></style>

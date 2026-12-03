<template>
  <div>
    <lottery-machine
      v-model="startLottery"
      :options="options.map((item) => item.avatar)"
      @lotteryDone="lotteryDone"
    />
    <div
      v-if="options.length === 0 && winnerList.length === 0"
      class="raffle-info"
    >
      {{ $t('module.playing.raffle.moderatorContent.noData') }}
    </div>
    <div v-else-if="options.length === 0" class="raffle-info">
      {{ $t('module.playing.raffle.moderatorContent.allSelected') }}
    </div>
    <el-button
      v-if="hasAdditionAvatar"
      type="primary"
      @click="draw"
      :disabled="startLottery"
    >
      {{ $t('module.playing.raffle.moderatorContent.draw') }}
    </el-button>
    <br />
    <el-space
      wrap
      v-for="(raffle, index) in [...raffleList].reverse()"
      :key="index"
    >
      <div v-if="raffle.length > 0">
        {{ raffleList.length - index }}.
        {{ $t('module.playing.raffle.moderatorContent.raffle') }}:
      </div>
      <div class="ball" v-for="winner of raffle" :key="winner.id">
        <font-awesome-icon
          :icon="winner.symbol"
          :style="{ color: winner.color }"
        ></font-awesome-icon>
      </div>
    </el-space>
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import { IModeratorContent } from '@/types/ui/IModeratorContent';
import * as taskParticipantService from '@/services/task-participant-service';
import * as cashService from '@/services/cash-service';
import * as taskService from '@/services/task-service';
import { Task } from '@/types/api/Task';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { TaskParticipantState } from '@/types/api/TaskParticipantState';
import { Avatar } from '@/types/api/Participant';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import LotteryMachine from '@/modules/playing/raffle/atoms/LotteryMachine.vue';
import TaskParticipantStatesType from '@/types/enum/TaskParticipantStatesType';
import { RaffleCondition } from '../types/RaffleCondition';
import { TaskWinner } from '@/services/task-participant-service';
import { filterCounted } from '@/utils/moderatorData';

@Options({
  components: {
    LotteryMachine,
    FontAwesomeIcon,
  },
})
/* eslint-disable @typescript-eslint/no-explicit-any*/
export default class PublicScreen extends Vue implements IModeratorContent {
  @Prop() readonly taskId!: string;
  @Prop({ default: EndpointAuthorisationType.MODERATOR })
  authHeaderTyp!: EndpointAuthorisationType;
  task: Task | null = null;
  trackingResult: TaskParticipantState[] = [];
  trackingResultBackup: TaskParticipantState[] = [];
  raffleList: Avatar[][] = [];
  winnerList: Avatar[] = [];
  startLottery = false;

  get currentWinner(): Avatar | null {
    if (this.winnerList.length > 0) return this.winnerList[0];
    return null;
  }

  get hasAdditionAvatar(): boolean {
    if (this.trackingResult.length === 0) return false;
    return this.options.length !== 0;
  }

  get options(): TaskParticipantState[] {
    return this.trackingResult.filter(
      (item) => !this.winnerList.find((winner) => winner.id === item.avatar.id)
    );
  }

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    cashService.deregisterAllGet(this.updateTask);
    cashService.deregisterAllGet(this.updateIdeas);

    taskService.registerGetTaskById(
      this.taskId,
      this.updateTask,
      this.authHeaderTyp,
      60 * 60
    );

    taskParticipantService.registerGetWinners(
      this.taskId,
      this.updateIdeas,
      this.authHeaderTyp,
      60 * 60
    );
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateTask);
    cashService.deregisterAllGet(this.updateIdeas);
    cashService.deregisterAllGet(this.updateFinalResult);
  }

  unmounted(): void {
    this.deregisterAll();
  }

  updateTask(task: Task): void {
    const inputTaskId = task.input.length > 0 ? task.input[0].taskId : null;
    if (!this.task || this.task.input[0]?.taskId !== inputTaskId) {
      this.task = task;
      cashService.deregisterAllGet(this.updateFinalResult);

      if (inputTaskId)
        taskParticipantService.registerGetList(
          inputTaskId,
          this.updateFinalResult,
          this.authHeaderTyp
        );
    } else {
      this.task = task;
      this.updateFinalResult(this.trackingResultBackup);
    }
  }

  updateFinalResult(result: TaskParticipantState[]): void {
    this.trackingResultBackup = result;
    // moderators (test data) only take part in the raffle if the raffle task includes them
    result = filterCounted(result, this.task);
    if (this.task) {
      const condition = this.task.modules[0].parameter.condition;
      if (condition === RaffleCondition.FINISHED) {
        this.trackingResult = result.filter(
          (item) =>
            item.state === TaskParticipantStatesType.FINISHED &&
            item.parameter.gameplayResult
        );
      } else if (condition === RaffleCondition.WON) {
        this.trackingResult = result.filter(
          (item) =>
            item.state === TaskParticipantStatesType.FINISHED &&
            item.parameter.gameplayResult?.stars === 3
        );
      } else {
        this.trackingResult = result.filter(
          (item) => item.parameter.gameplayResult
        );
      }
    } else {
      this.trackingResult = [...result];
    }
  }

  raffleCount = 0;
  updateIdeas(ideas: TaskWinner[]): void {
    this.winnerList = [];
    this.raffleList = [];
    this.raffleCount = 0;
    if (ideas.length > 0) {
      this.raffleCount =
        ideas.sort((a, b) => b.raffle - a.raffle)[0].raffle + 1;
      this.winnerList.push(
        ...ideas.sort((a, b) => a.count - b.count).map((item) => item.avatar)
      );
      for (let i = 0; i <= this.raffleCount; i++) {
        this.raffleList[i] = ideas
          .filter((item) => item.raffle === i)
          .sort((a, b) => a.count - b.count)
          .map((item) => item.avatar);
      }
    }
    this.raffleList[this.raffleCount] = [];
  }

  reloadTaskSettings(): void {
    //
  }

  draw(): void {
    this.startLottery = true;
  }

  lotteryDone(avatar: Avatar): void {
    this.winnerList.push(avatar);
    this.raffleList[this.raffleCount].push(avatar);
    taskParticipantService.putWinner(
      this.taskId,
      avatar.id,
      {
        color: avatar.color,
        symbol: avatar.symbol,
        count: this.winnerList.length,
        raffle: this.raffleCount,
      },
      true,
      this.authHeaderTyp
    );
  }
}
</script>

<style scoped>
.el-space {
  padding-top: 1rem;
  padding-right: 1rem;
  //display: flex;
}

.ball {
  border-radius: 50%;
  background-color: white;
  width: calc(var(--font-size-default) * 2);
  height: calc(var(--font-size-default) * 2);
  padding-top: calc(var(--font-size-default) * 0.4);
  text-align: center;
}

.raffle-info {
  color: var(--color-playing);
  font-weight: var(--font-weight-semibold);
  font-size: var(--font-size-xlarge);
}
</style>

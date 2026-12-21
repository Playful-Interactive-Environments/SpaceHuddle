<template>
  <div>
    <div id="submitScreen" class="markdown" v-if="playerTypes.length > 0">
      <div>
        {{ $t('module.information.brainhex.participant.primary') }}:
        {{
          $t(`module.information.brainhex.enum.playerType.${playerTypes[0]}`)
        }}
      </div>
      <div>
        {{ $t('module.information.brainhex.participant.secondary') }}:
        {{
          $t(`module.information.brainhex.enum.playerType.${playerTypes[1]}`)
        }}
      </div>
      <el-image
        :src="`/assets/games/brainhex/${playerTypes[0]}${playerTypes[1]}.png`"
      />
      <div>
        {{ $t('module.information.brainhex.participant.youLike') }}
        {{
          $t(`module.information.brainhex.result.${playerTypes[0]}.description`)
        }}
        {{ $t('module.information.brainhex.participant.asWell') }}
        {{
          $t(
            `module.information.brainhex.result.${playerTypes[1]}.description`
          )
        }}.
      </div>
      <div v-if="playerTypeExceptions.length > 0">
        {{ $t('module.information.brainhex.participant.dislike') }}
        <ul>
          <li v-for="item in playerTypeExceptions" :key="item">
            {{ $t(`module.information.brainhex.result.${item}.exception`) }}:
            {{
              $t(
                `module.information.brainhex.result.${item}.exceptionDescription`
              )
            }}
          </li>
        </ul>
      </div>
      <div v-else>
        {{ $t('module.information.brainhex.participant.noDislike') }}
      </div>
      <div>
        {{ $t('module.information.brainhex.participant.score') }}
      </div>
      <div>
        <div v-for="item of Object.keys(playerTypeValues)" :key="item">
          <el-link
            @click="
              () => {
                dialogPlayerType = item as PlayerType;
                showPlayType = true;
              }
            "
          >
            {{ $t(`module.information.brainhex.enum.playerType.${item}`) }}:
          </el-link>
          {{ playerTypeValues[item] }}
        </div>
      </div>
    </div>
    <el-dialog v-model="showPlayType">
      <template #header>
        <h1>
          {{
            $t(
              `module.information.brainhex.enum.playerType.${dialogPlayerType}`
            )
          }}
        </h1>
      </template>
      <el-image :src="`/assets/games/brainhex/${dialogPlayerType}.png`" />
      <div>
        {{
          $t(
            `module.information.brainhex.result.${dialogPlayerType}.detailDescription`
          )
        }}
      </div>
    </el-dialog>
  </div>
</template>

<script lang="ts">
import { Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import { PlayerType } from '@/modules/information/brainhex/types/PlayerType';

/**
 * Evaluation of the brainhex test for the participant (player types of the participant).
 */
class ParticipantResult extends Vue {
  @Prop({ default: () => [] }) readonly playerTypes!: PlayerType[];
  @Prop({ default: () => [] }) readonly playerTypeExceptions!: PlayerType[];
  @Prop({ default: () => ({}) }) readonly playerTypeValues!: {
    [key: string]: number;
  };
  showPlayType = false;
  dialogPlayerType: PlayerType = PlayerType.ACHIEVER;
}

export default ParticipantResult;
</script>

<style lang="scss" scoped>
#submitScreen {
  text-align: center;
}

#submitScreen > div {
  padding-bottom: 1rem;
  text-align: left;
}

.markdown .el-image:deep(img) {
  max-height: unset;
  padding: unset;
}

h1 {
  font-size: var(--font-size-large);
  font-weight: var(--font-weight-bold);
}
</style>

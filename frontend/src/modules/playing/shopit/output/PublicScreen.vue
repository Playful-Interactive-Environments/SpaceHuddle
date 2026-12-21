<template>
  <div class="publicTutorial">
    <el-tabs v-model="activeTab">
      <el-tab-pane
        name="tutorial"
        :label="$t('module.playing.shopit.publicScreen.tutorial')"
      >
        <el-carousel :interval="10000" height="calc(var(--app-height) * 0.6)">
          <el-carousel-item>
            <div class="info-image">
              <el-image
                src="/assets/games/shopit/tutorial/tut1.gif"
                alt=""
                :preview-src-list="['/assets/games/shopit/tutorial/tut1.gif']"
                :hide-on-click-modal="true"
              />
            </div>
            <div class="info-text">
              <p
                v-html="
                  replaceLinebreaks(
                    $t('module.playing.shopit.participant.tutorial.rules1')
                  )
                "
              ></p>
            </div>
          </el-carousel-item>
          <el-carousel-item>
            <div class="info-image">
              <el-image
                src="/assets/games/shopit/tutorial/tut2.png"
                alt=""
                :preview-src-list="['/assets/games/shopit/tutorial/tut2.png']"
                :hide-on-click-modal="true"
              />
            </div>
            <div class="info-text">
              <p
                v-html="
                  replaceLinebreaks(
                    $t('module.playing.shopit.participant.tutorial.rules2')
                  )
                "
              ></p>
            </div>
          </el-carousel-item>
          <el-carousel-item>
            <div class="info-image">
              <el-image
                src="/assets/games/shopit/tutorial/PointCalc.png"
                alt=""
                :preview-src-list="[
                  '/assets/games/shopit/tutorial/PointCalc.png',
                ]"
                :hide-on-click-modal="true"
              />
            </div>
            <div class="info-text">
              <p
                v-html="
                  replaceLinebreaks(
                    $t('module.playing.shopit.participant.tutorial.pointCalc')
                  )
                "
              ></p>
            </div>
          </el-carousel-item>
          <el-carousel-item>
            <div class="info-image">
              <el-image
                src="/assets/games/shopit/tutorial/tutGame.gif"
                alt=""
                :preview-src-list="[
                  '/assets/games/shopit/tutorial/tutGame.gif',
                ]"
                :hide-on-click-modal="true"
              />
            </div>
            <div class="info-text">
              <p
                v-html="
                  replaceLinebreaks(
                    $t('module.playing.shopit.participant.tutorial.tutGame')
                  )
                "
              ></p>
            </div>
          </el-carousel-item>
        </el-carousel>
      </el-tab-pane>
      <el-tab-pane
        name="highscore"
        :label="$t('module.playing.shopit.publicScreen.highscore')"
      >
        <Highscore
          class="highscore"
          :task-id="taskId"
          :auth-header-typ="authHeaderTyp"
        />
      </el-tab-pane>
    </el-tabs>
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import Highscore from '../organisms/Highscore.vue';

@Options({
  components: { Highscore },
})
class PublicScreen extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ default: EndpointAuthorisationType.MODERATOR })
  authHeaderTyp!: EndpointAuthorisationType;
  activeTab = 'tutorial';

  replaceLinebreaks(text): string {
    return text.replace(/\n/g, '<br><br>');
  }
}

export default PublicScreen;
</script>

<style lang="scss" scoped>
.publicTutorial {
  width: 100%;
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 0 25%;
}

.info-image {
  height: 70%;
  text-align: center;

  .el-image {
    max-height: 50vh;
    height: 100%;
  }
}

.info-text {
  padding: 2rem 0;
  overflow: auto;
  font-size: var(--font-size-large);
}

.highscore:deep(table) {
  font-size: var(--font-size-large);
}
</style>

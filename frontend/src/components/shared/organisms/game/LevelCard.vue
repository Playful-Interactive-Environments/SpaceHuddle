<template>
  <el-card
    :id="level.id"
    shadow="never"
    class="level-card"
    :class="{ selected: isSelected, draggable: isDraggable }"
    :body-style="{ padding: '0px' }"
    :style="{ '--background-color': backgroundColor }"
    @click="$emit('click', $event)"
  >
    <div class="level-card__icon">
      <slot name="icon"></slot>
    </div>
    <div class="level-card__text">
      <div class="level-card__title">
        <span class="line-break" :lang="$i18n.locale">{{ level.name }}</span>
        <el-dropdown
          class="level-card__menu"
          v-on:command="menuItemSelected($event)"
          trigger="click"
        >
          <span class="el-dropdown-link" @click.stop>
            <ToolTip
              :text="$t('moderator.organism.settings.ideaSettings.header')"
            >
              <font-awesome-icon icon="ellipsis-h" />
            </ToolTip>
          </span>
          <template #dropdown>
            <el-dropdown-menu>
              <el-dropdown-item v-if="isSharable">
                <ToolTip
                  :placement="'right'"
                  :text="
                    shareStateValue
                      ? $t(
                          'moderator.organism.processTimeline.deactivateParticipant'
                        )
                      : $t(
                          'moderator.organism.processTimeline.activateParticipant'
                        )
                  "
                >
                  <el-switch
                    v-model="shareStateValue"
                    @click="$emit('sharedStatusChanged', shareStateValue)"
                  />
                </ToolTip>
              </el-dropdown-item>
              <el-dropdown-item command="edit">
                <ToolTip
                  :placement="'right'"
                  :text="$t('moderator.organism.settings.ideaSettings.edit')"
                >
                  <font-awesome-icon icon="pen" />
                </ToolTip>
              </el-dropdown-item>
              <el-dropdown-item command="delete">
                <ToolTip
                  :placement="'right'"
                  :text="$t('moderator.organism.settings.ideaSettings.delete')"
                >
                  <font-awesome-icon icon="trash" />
                </ToolTip>
              </el-dropdown-item>
              <slot name="dropdown"></slot>
            </el-dropdown-menu>
          </template>
        </el-dropdown>
      </div>
      <div
        ref="description"
        v-if="level.description"
        class="level-card__content line-break"
        :class="{ threeLineText: limitedTextLength }"
        :lang="$i18n.locale"
      >
        <markdown-render class="markdown" :source="level.description" />
      </div>
      <div v-if="isLongText" class="collapse">
        <font-awesome-icon
          :icon="limitedTextLength ? 'angle-down' : 'angle-up'"
          @click="collapseChanged"
        />
      </div>
    </div>
  </el-card>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import { Level } from '@/types/api/Level';
import * as levelService from '@/services/level-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import ToolTip from '@/components/shared/atoms/ToolTip.vue';
import MarkdownRender from '@/components/shared/molecules/MarkdownRender.vue';
import { CollapseIdeas } from '@/components/moderator/organisms/cards/IdeaCard.vue';

/**
 * Card of a game level in the moderator content (edit, delete, share, custom dropdown commands).
 */
@Options({
  components: {
    MarkdownRender,
    ToolTip,
  },
  emits: [
    'levelDeleted',
    'levelStartEdit',
    'sharedStatusChanged',
    'customCommand',
    'click',
    'update:collapseLevels',
  ],
})
class LevelCard extends Vue {
  @Prop() level!: Level;
  @Prop({ default: false }) isSharable!: boolean;
  @Prop({ default: false }) shareState!: boolean;
  @Prop({ default: false }) isSelected!: boolean;
  @Prop({ default: false }) isDraggable!: boolean;
  @Prop({ default: '#ffffff' }) backgroundColor!: string;
  @Prop({ default: EndpointAuthorisationType.MODERATOR })
  authHeaderTyp!: EndpointAuthorisationType;
  // minimize / maximize all (as for ideas): long descriptions are cut to three lines
  @Prop({ default: CollapseIdeas.custom }) collapseLevels!: CollapseIdeas;

  shareStateValue = false;
  isLongText = false;
  limitedTextLength = false;

  @Watch('collapseLevels', { immediate: true })
  onCollapseLevelsChanged(): void {
    if (this.collapseLevels !== CollapseIdeas.custom) {
      this.limitedTextLength =
        this.isLongText && this.collapseLevels === CollapseIdeas.collapseAll;
    }
  }

  @Watch('level.description', { immediate: true })
  onDescriptionChanged(): void {
    setTimeout(() => {
      const description = this.$refs.description as HTMLElement | undefined;
      this.isLongText = !!description && description.scrollHeight > 70;
      this.limitedTextLength =
        this.isLongText && this.collapseLevels !== CollapseIdeas.expandAll;
    }, 100);
  }

  collapseChanged(event: Event): void {
    event.stopPropagation();
    this.limitedTextLength = !this.limitedTextLength;
    this.$emit('update:collapseLevels', CollapseIdeas.custom);
  }

  @Watch('shareState', { immediate: true })
  onShareStateChanged(): void {
    this.shareStateValue = this.shareState;
  }

  menuItemSelected(command: string): void {
    switch (command) {
      case 'edit':
        this.$emit('levelStartEdit', this.level.id);
        break;
      case 'delete':
        levelService
          .deleteLevel(this.level.id, this.authHeaderTyp)
          .then((deleted) => {
            if (deleted) this.$emit('levelDeleted', this.level.id);
          });
        break;
      default:
        this.$emit('customCommand', command);
    }
  }
}

export default LevelCard;
</script>

<style lang="scss" scoped>
.level-card {
  max-width: 100%;
  margin-bottom: 0.5rem;
  background-color: var(--background-color);

  &.selected:deep(.el-card__body) {
    border: solid 5px var(--color-primary);
  }

  &.draggable {
    cursor: grab;
  }

  &:deep(.el-card__body) {
    display: flex;
    flex-direction: row;
  }

  &__icon {
    width: 30%;
    display: flex;
    justify-content: center;
    align-items: center;
  }

  &__text {
    width: 70%;
    padding: 14px;
  }

  &__title {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: var(--font-weight-semibold);
  }

  &__content {
    color: var(--color-dark-contrast-light);
  }
}

.collapse {
  display: flex;
  justify-content: flex-end;
}
</style>

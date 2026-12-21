<template>
  <el-dialog
    v-model="visible"
    class="idea-detail-dialog"
    width="min(90vw, 50rem)"
    append-to-body
    align-center
  >
    <template #header>
      <h2 class="idea-detail-dialog__title" :lang="$i18n.locale">
        <span v-if="idea.count > 1" class="idea-count">{{ idea.count }}x</span>
        <markdown-render :source="title" />
      </h2>
    </template>
    <div
      v-if="idea.image || idea.link"
      class="idea-detail-dialog__media"
      @click.stop
    >
      <IdeaMediaViewer
        :idea="idea"
        :allow-image-preview="true"
        :image-preview-teleported="true"
        fit="contain"
      />
    </div>
    <markdown-render
      v-if="description"
      class="idea-detail-dialog__description line-break"
      :lang="$i18n.locale"
      :source="description"
    />
    <slot></slot>
  </el-dialog>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import { Idea } from '@/types/api/Idea';
import IdeaMediaViewer from '@/components/moderator/molecules/IdeaMediaViewer.vue';
import MarkdownRender from '@/components/shared/molecules/MarkdownRender.vue';

/**
 * Shows one idea large in a dialog (image / media, keywords and the whole description).
 */
@Options({
  components: {
    IdeaMediaViewer,
    MarkdownRender,
  },
  emits: ['update:show'],
})
class IdeaDetailDialog extends Vue {
  @Prop() idea!: Idea;
  @Prop({ default: false }) show!: boolean;

  get visible(): boolean {
    return this.show;
  }

  set visible(value: boolean) {
    this.$emit('update:show', value);
  }

  get hasKeywords(): boolean {
    return !!(this.idea.keywords && this.idea.keywords.length > 0);
  }

  get title(): string {
    return this.hasKeywords ? this.idea.keywords : this.idea.description;
  }

  get description(): string {
    return this.hasKeywords ? this.idea.description : '';
  }
}

export default IdeaDetailDialog;
</script>

<style lang="scss">
// el-dialog is teleported (append-to-body): not scoped. Less space below the title.
.el-dialog.idea-detail-dialog .el-dialog__header {
  padding-bottom: 0.5rem;
}

.el-dialog.idea-detail-dialog .el-dialog__body {
  padding: 0;
}
</style>

<style lang="scss" scoped>
.idea-detail-dialog__title {
  display: flex;
  align-items: baseline;
  font-size: var(--font-size-xlarge);
  font-weight: var(--font-weight-bold);
  margin: 0;
  overflow-wrap: anywhere;
}

.idea-count {
  margin-right: 0.5rem;
}

.idea-detail-dialog__media {
  width: 100%;
  height: min(50vh, 30rem);
  margin-bottom: 1rem;
  border-radius: var(--border-radius-small);
  overflow: hidden;
  background-color: var(--color-gray-inactive-light, rgba(0, 0, 0, 0.05));

  :deep(.image),
  :deep(.el-image),
  :deep(.video) {
    width: 100%;
    height: 100%;
  }

  // show the whole image: the global img rule (height: auto) would make the image as
  // high as its width and the box would cut it off
  :deep(img) {
    width: 100%;
    height: 100%;
    object-fit: contain;
  }
}

.idea-detail-dialog__description {
  font-size: var(--font-size-large);
  overflow-wrap: anywhere;
}
</style>

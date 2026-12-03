<template>
  <vue-markdown
    class="markdown"
    :source="source ?? ''"
    :options="{ html: true }"
  />
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import VueMarkdown from 'vue-markdown-render';

@Options({
  components: {
    VueMarkdown,
  },
  emits: ['update:modelValue'],
})

/* eslint-disable @typescript-eslint/no-explicit-any*/
export default class MarkdownRender extends Vue {
  // null / undefined (e.g. empty text columns of API v2) render as empty text; markdown-it throws on them
  @Prop({ default: '' }) source!: string | null;
}
</script>

<style lang="scss" scoped></style>

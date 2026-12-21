<template>
  <div></div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';

@Options({
  components: {},
  emits: [],
})
class absorb extends Vue {
  @Prop() readonly id!: string;

  mounted(): void {
    //todo
  }

  @Watch('id', { immediate: true })
  onIdChanged(): void {
    //todo
  }
}

export default absorb;
</script>

<style lang="scss" scoped></style>

<template>
  <div></div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';

@Options({
  components: {},
})
class ModuleStatistic extends Vue {
  @Prop() readonly taskId!: string;
}

export default ModuleStatistic;
</script>

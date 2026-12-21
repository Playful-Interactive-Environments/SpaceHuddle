<template>
  <g>
    <slot />
  </g>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';

@Options({})
class VariableWrapper extends Vue {}

export default VariableWrapper;
</script>

<style lang="scss" scoped></style>

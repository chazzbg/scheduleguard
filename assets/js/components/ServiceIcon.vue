<template>
  <span v-if="service && decodedIcon" class="sg-service-icon" :class="'sg-service-icon-' + size"
        v-html="decodedIcon" :title="service.name" role="img" :aria-label="service.name"></span>
</template>
<script setup>
import {computed} from "vue";
import {useServiceStore} from "../store/service";

const props = defineProps({
  id: String,
  size: {
    type: String,
    default: 'md',
  },
})

const store = useServiceStore()
const service = computed(() => store.getService(props.id))

const decodedIcon = computed(() => {
  if (!service.value || !service.value.icon_svg) return ''
  try {
    return window.atob(service.value.icon_svg)
  } catch (e) {
    return ''
  }
})
</script>

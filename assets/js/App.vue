<script setup>

import Navbar from './components/Navbar'
import {onMounted} from "vue";
import {useServiceStore} from "./store/service";
import {useToastStore} from "./store/toast";

const toast = useToastStore()

onMounted(() => {
  useServiceStore().loadServices()
})
</script>

<template>
  <Navbar/>
  <div class="container ">
    <router-view></router-view>
  </div>
  <div class="sg-toast-stack" aria-live="polite">
    <div v-for="item in toast.toasts" :key="item.id"
         class="sg-toast alert d-flex align-items-center gap-2 mb-0"
         :class="item.type === 'danger' ? 'alert-danger' : 'alert-success'"
         role="status">
      <i class="bi" :class="item.type === 'danger' ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill'"></i>
      <span>{{ item.message }}</span>
      <button type="button" class="btn-close ms-auto" aria-label="Dismiss"
              @click="toast.dismiss(item.id)"></button>
    </div>
  </div>
</template>

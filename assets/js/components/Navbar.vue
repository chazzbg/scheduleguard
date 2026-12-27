<template>
  <nav class="navbar navbar-expand-lg navbar-sg sticky-top">
    <div class="container">
      <router-link class="navbar-brand d-flex align-items-center gap-2 fw-bold" :to="{name: 'home'}">
        <img src="/images/logo-64.png"
             srcset="/images/logo-64.png 1x, /images/logo-128.png 2x, /images/logo-256.png 3x"
             alt="" width="32" height="32" class="d-block">
        ScheduleGuard
      </router-link>
      <div class="d-flex align-items-center gap-2 ms-auto">
        <div class="dropdown">
          <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="dropdown"
                  aria-expanded="false" :title="'Theme: ' + modeLabel"
                  :aria-label="'Theme: ' + modeLabel + '. Change theme'">
            <i class="bi" :class="modeIcon"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li v-for="option in options" :key="option.value">
              <button type="button" class="dropdown-item d-flex align-items-center gap-2"
                      role="menuitemradio" :aria-checked="mode === option.value"
                      @click="setMode(option.value)">
                <i class="bi" :class="option.icon"></i>
                <span :class="{'fw-semibold': mode === option.value}">{{ option.label }}</span>
                <i v-if="mode === option.value" class="bi bi-check-lg ms-auto"></i>
              </button>
            </li>
          </ul>
        </div>
        <router-link :to="{name: 'history'}" class="btn btn-sm btn-light border">
          <i class="bi bi-journal-text me-1"></i>
          <span class="d-none d-sm-inline">History</span>
        </router-link>
      </div>
    </div>
  </nav>
</template>

<script setup>
import {computed} from "vue";
import {useTheme} from "../theme";

const {mode, setMode} = useTheme()

const options = [
  {value: 'auto', label: 'System', icon: 'bi-circle-half'},
  {value: 'light', label: 'Light', icon: 'bi-sun'},
  {value: 'dark', label: 'Dark', icon: 'bi-moon-stars'},
]

const current = computed(() => options.find(option => option.value === mode.value) || options[0])
const modeLabel = computed(() => current.value.label)
const modeIcon = computed(() => current.value.icon)
</script>

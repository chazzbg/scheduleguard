<template>
  <div class="d-flex align-items-center justify-content-between mb-3">
    <div class="d-flex align-items-baseline gap-2">
      <h5 class="fw-bold mb-0">Rules</h5>
      <span class="badge bg-secondary-subtle text-secondary-emphasis">{{ store.rules.length }}</span>
    </div>
    <router-link to="/rule/add" class="btn btn-primary btn-sm">
      <i class="bi bi-plus-lg me-1"></i> Add rule
    </router-link>
  </div>

  <div v-if="state.running && !store.rules.length" class="small text-muted">Loading rules...</div>
  <div v-if="state.error" class="alert alert-danger">{{ state.error }}</div>

  <div class="card mb-3" v-for="rule in store.formattedRules" :key="rule.id"
       :class="{'sg-disabled': rule.enabled === false}">
    <div class="card-body">
      <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
        <div class="d-flex flex-wrap align-items-center gap-4">
          <div class="d-flex align-items-center gap-2">
            <i class="bi bi-clock text-primary-emphasis fs-5"></i>
            <div>
              <div class="fw-semibold fs-5">
                {{ rule.blockAt }} <span class="text-muted fw-normal">→</span> {{ rule.unblockAt }}
              </div>
              <small class="text-muted">Block → unblock</small>
            </div>
          </div>
          <div class="d-flex gap-1">
            <span v-for="(day, k) in rule.days" :key="k" class="sg-day"
                  :class="{'sg-day-on': day.checked}" :title="day.short">
              {{ day.short.slice(0, 1) }}
            </span>
          </div>
          <span v-if="rule.enabled === false" class="badge bg-warning-subtle text-warning-emphasis">Paused</span>
        </div>

        <div class="btn-group btn-group-sm flex-shrink-0">
          <button type="button" class="btn btn-light border"
                  :disabled="pendingId === rule.id"
                  :title="rule.enabled === false ? 'Enable rule' : 'Pause rule'"
                  :aria-label="rule.enabled === false ? 'Enable rule' : 'Pause rule'"
                  @click="toggleStatus(rule)">
            <span v-if="pendingId === rule.id" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
            <i v-else class="bi" :class="rule.enabled === false ? 'bi-play-fill' : 'bi-pause-fill'"></i>
          </button>
          <router-link :to="{name: 'rule_edit', params: {id: rule.id}}"
                       class="btn btn-light border">
            <i class="bi bi-pencil-square me-1"></i> Edit
          </router-link>
          <button type="button" class="btn btn-light border dropdown-toggle dropdown-toggle-split"
                  data-bs-toggle="dropdown" aria-expanded="false">
            <span class="visually-hidden">Toggle dropdown</span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li>
              <button class="dropdown-item" :disabled="pendingId === rule.id"
                      @click="runAction(rule.id, 'block')">
                <i class="bi bi-play-fill me-1"></i> Block now
              </button>
            </li>
            <li>
              <button class="dropdown-item" :disabled="pendingId === rule.id"
                      @click="runAction(rule.id, 'unblock')">
                <i class="bi bi-stop-fill me-1"></i> Unblock now
              </button>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li>
              <button class="dropdown-item text-danger" :disabled="pendingId === rule.id"
                      @click="confirmDelete(rule.id)">
                <i class="bi bi-trash-fill me-1"></i> Delete
              </button>
            </li>
          </ul>
        </div>
      </div>

      <hr class="my-3">

      <div class="d-flex flex-wrap gap-4">
        <div class="flex-grow-1" style="min-width: 12rem">
          <div class="sg-section-label mb-2">Blocked</div>
          <span v-if="!rule.services || !rule.services.length">All services</span>
          <div v-else class="d-flex flex-wrap gap-2">
            <span v-for="service in rule.services" :key="service" class="sg-chip">
              <service-icon :id="service" size="sm"/>
              {{ serviceStore.getService(service)?.name || service }}
            </span>
          </div>
        </div>

        <div style="min-width: 8rem">
          <div class="sg-section-label mb-2">Clients</div>
          <span v-if="!rule.clients || !rule.clients.length" class="sg-badge-chip">Global</span>
          <div v-else class="d-flex flex-wrap gap-1">
            <span v-for="client in rule.clients" :key="client" class="sg-badge-chip">{{ client }}</span>
          </div>
        </div>

        <div style="min-width: 8rem">
          <div class="sg-section-label mb-2">Servers</div>
          <span v-if="!rule.servers || !rule.servers.length">None</span>
          <div v-else class="d-flex flex-wrap gap-1">
            <span v-for="server in rule.servers" :key="server.id" class="sg-badge-chip">
              <i class="bi bi-hdd-network me-1"></i>{{ server.name }}
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import {onMounted, reactive, ref} from "vue";
import {useRuleStore} from "../store/rule";
import {useServiceStore} from "../store/service";
import {useToastStore} from "../store/toast";
import ServiceIcon from "./ServiceIcon";
import {api} from "../api/api";

const store = useRuleStore()
const serviceStore = useServiceStore();
const toast = useToastStore();
const pendingId = ref(null)

let state = reactive({
  running: true,
  error: ""
})

let run = async (id, action, message) => {
  pendingId.value = id
  try {
    await action()
    await store.loadRules()
    toast.notify(message)
  } catch (e) {
    toast.notify("Action failed. Please try again.", "danger")
  } finally {
    pendingId.value = null
  }
}

let confirmDelete = (id) => {
  if (window.confirm("Are you sure?")) {
    deleteRule(id)
  }
}

let deleteRule = (id) => {
  run(id, () => api.rules.delete(id), "Rule deleted")
}

let runAction = (id, action) => {
  run(id, () => api.rules[action](id), action === 'block' ? "Blocked now" : "Unblocked now")
}

let toggleStatus = (rule) => {
  const enabling = rule.enabled === false
  run(rule.id, () => api.rules.status(rule.id, enabling), enabling ? "Rule enabled" : "Rule paused")
}
onMounted(async () => {
  try {
    await store.loadRules()
  } catch (e) {
    state.error = 'Problem with fetching rules'
  } finally {
    state.running = false
  }
})

</script>

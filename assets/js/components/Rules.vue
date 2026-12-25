<template>
  <div class="d-flex flex-row align-items-center">
    <h1 class="">Rules</h1>
    <router-link to="/rule/add" class="btn btn-outline-primary btn-sm ms-4">Add rule</router-link>
  </div>

  <div class="row" v-if="store.rules">
    <div class="col-12" v-for="rule in store.formattedRules" :key="rule.id">
      <div class="card mb-3">
        <div class="card-body">
          <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
            <div class="d-flex flex-wrap align-items-start gap-4">
              <div class="d-flex flex-column">
                <small class="fw-semibold text-muted">Block at</small>
                <span>{{ rule.blockAt }}</span>
              </div>
              <div class="d-flex flex-column">
                <small class="fw-semibold text-muted">Unblock at</small>
                <span>{{ rule.unblockAt }}</span>
              </div>
              <div class="d-flex flex-row">
                <div class="d-flex flex-column align-items-center px-1" v-for="(day, k) in rule.days" :key="k">
                  <small class="fw-semibold text-muted">{{ day.short }}</small>
                  <span v-if="day.checked" class="text-success">
                    <i class="bi bi-check"></i>
                  </span>
                  <span v-else class="text-danger">
                    <i class="bi bi-x"></i>
                  </span>
                </div>
              </div>
            </div>

            <div class="btn-group btn-group-sm flex-shrink-0">
              <router-link :to="{name: 'rule_edit', params: {id: rule.id}}"
                           class="btn btn-primary">
                <i class="bi-pencil-square"></i> Edit
              </router-link>
              <button type="button" class="btn btn-primary dropdown-toggle dropdown-toggle-split"
                      data-bs-toggle="dropdown" aria-expanded="false">
                <span class="visually-hidden">Toggle dropdown</span>
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li>
                  <button class="dropdown-item" @click="runAction(rule.id, 'block')">
                    <i class="bi-play-fill"></i> Block now
                  </button>
                </li>
                <li>
                  <button class="dropdown-item" @click="runAction(rule.id, 'unblock')">
                    <i class="bi-stop-fill"></i> Unblock now
                  </button>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                  <button class="dropdown-item text-danger" @click="confirmDelete(rule.id)">
                    <i class="bi-trash-fill"></i> Delete
                  </button>
                </li>
              </ul>
            </div>
          </div>

          <hr class="my-3">

          <div class="d-flex flex-wrap gap-4">
            <div class="flex-grow-1" style="min-width: 12rem">
              <small class="d-block fw-semibold text-muted mb-1">Blocked</small>
              <span v-if="!rule.services || !rule.services.length">
                Unblock all
              </span>
              <div v-else class="d-flex flex-wrap gap-2">
                <span v-for="service in rule.services" :key="service"
                      class="d-inline-flex align-items-center gap-1 border rounded px-2 py-1">
                  <service-icon v-if="decorateService(service)" class="text-muted" v-bind="decorateService(service)"/>
                  <span v-if="decorateService(service)">{{ decorateService(service).name }}</span>
                  <span v-else>{{ service }}</span>
                </span>
              </div>
            </div>

            <div style="min-width: 8rem">
              <small class="d-block fw-semibold text-muted mb-1">Clients</small>
              <div v-if="!rule.clients || !rule.clients.length">Global</div>
              <div v-else class="d-flex flex-wrap gap-1">
                <span v-for="client in rule.clients" :key="client" class="badge bg-light text-dark border fw-normal">
                  {{ client }}
                </span>
              </div>
            </div>

            <div style="min-width: 8rem">
              <small class="d-block fw-semibold text-muted mb-1">Servers</small>
              <div v-if="!rule.servers || !rule.servers.length">None</div>
              <div v-else class="d-flex flex-wrap gap-1">
                <span v-for="server in rule.servers" :key="server.id" class="badge bg-light text-dark border fw-normal">
                  {{ server.name }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import {onMounted, reactive} from "vue";
import {useRuleStore} from "../store/rule";
import {useServiceStore} from "../store/service";
import ServiceIcon from "./ServiceIcon";
import {api} from "../api/api";

const store = useRuleStore()
const serviceStore = useServiceStore();

let state = reactive({
  running: true,
  error: ""
})

let decorateService = (service) => {
  let stored = serviceStore.getService(service)

  if (!stored) {
    return null;
  }

  return {
    id: stored.id,
    name: stored.name,
    icon: stored.icon_svg
  };
}

let confirmDelete = (id) => {
  if (window.confirm("Are you sure?")) {
    deleteRule(id)
  }
}

let deleteRule = async (id) => {
  await api.rules.delete(id)
  store.loadRules()
}

let runAction = async (id, action) => {
  await api.rules[action](id)
  store.loadRules()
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

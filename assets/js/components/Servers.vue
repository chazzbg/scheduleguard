<template>
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h5 class="fw-bold mb-0">Servers</h5>
    <span class="badge bg-secondary-subtle text-secondary-emphasis">{{ store.servers.length }}</span>
  </div>
  <div v-if="state.running" class="small text-muted mb-2">
    Loading servers...
  </div>
  <div v-if="state.error" class="alert alert-danger">
    {{state.error}}
  </div>
  <div class="card mb-2" v-for="server in store.servers" :key="server.id">
    <div class="card-body d-flex align-items-center gap-2 py-3">
      <span class="sg-service-icon sg-service-icon-md"><i class="bi bi-hdd-network"></i></span>
      <div class="flex-fill" style="min-width: 0">
        <div class="fw-semibold text-truncate">{{server.name}}</div>
        <div class="small text-muted text-break">{{server.host}}</div>
      </div>
      <router-link :to="{name: 'server_edit', params: {id: server.id}}" class="btn btn-sm btn-light border"
                   title="Edit server" aria-label="Edit server">
        <i class="bi bi-pencil-square"></i>
      </router-link>
      <button type="button" class="btn btn-sm btn-light border text-danger" title="Delete server"
              aria-label="Delete server" @click="confirmDelete(server.id)">
        <i class="bi bi-trash"></i>
      </button>
    </div>
  </div>
  <router-link to="/server/add" class="btn sg-add-tile w-100">
    <i class="bi bi-plus-lg me-1"></i> Add server
  </router-link>
</template>

<script setup>
import {onMounted, reactive} from "vue";

import {useServerStore} from "../store/server";
import {api} from "../api/api";
import {useRuleStore} from "../store/rule";

const store = useServerStore()

let state = reactive({
  running: true,
  servers: [],
  error: ""
})

let confirmDelete = (id) =>  {
  if(window.confirm("Are you sure?")){
    deleteServer(id)
  }
}
let deleteServer = async (id) => {
  await api.servers.delete(id)
  store.loadServers()
  useRuleStore().loadRules()
}
onMounted(async () => {
  try {
    await store.loadServers()
  } catch (e) {
    state.error = 'Problem with fetching servers'
  } finally {
    state.running = false
  }
})

</script>

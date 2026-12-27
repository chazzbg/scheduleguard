<template>
  <div class="row">
    <div class="col-12 col-md-8 col-lg-6 mx-auto py-4">
      <router-link :to="{name: 'home'}" class="small text-decoration-none text-muted">
        <i class="bi bi-arrow-left me-1"></i>Servers
      </router-link>
      <h1 class="h3 fw-bold mt-2 mb-3">{{ serverId ? 'Edit server' : 'Add server' }}</h1>

      <div class="card">
        <div class="card-body p-4">
          <div class="sg-section-label">Connection</div>

          <div class="mb-3">
            <label for="name" class="form-label fw-semibold">Server name</label>
            <input type="text" class="form-control" id="name" placeholder="e.g. Home AdGuard"
                   :disabled="running" v-model="server.name" :class="{'is-invalid': errors.name}">
            <div class="form-text">Short name to recognise your server</div>
            <div class="invalid-feedback">{{ errors.name }}</div>
          </div>

          <div class="mb-4">
            <label for="host" class="form-label fw-semibold">Server host</label>
            <input type="text" class="form-control" id="host" placeholder="adguard.local or localhost:8080"
                   :disabled="running" v-model="server.host" :class="{'is-invalid': errors.host}">
            <div class="form-text">
              Hostname like <code>adguard.local</code> or IP and port like <code>localhost:8080</code>
            </div>
            <div class="invalid-feedback">{{ errors.host }}</div>
          </div>

          <div class="sg-section-label">Security &amp; credentials</div>

          <div class="border rounded-3 p-3 mb-4">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" id="schema" :disabled="running"
                     v-model="server.schema" :class="{'is-invalid': errors.schema}">
              <label class="form-check-label fw-semibold" for="schema">Use secure connection (HTTPS)</label>
              <div class="invalid-feedback">{{ errors.schema }}</div>
            </div>
            <div class="form-check form-switch mt-2" v-if="server.schema">
              <input class="form-check-input" type="checkbox" role="switch" id="skipSSlVerify" :disabled="running"
                     v-model="server.skip_ssl_verify" :class="{'is-invalid': errors.skip_ssl_verify}">
              <label class="form-check-label fw-semibold" for="skipSSlVerify">Skip certificate verification</label>
              <div class="form-text">Enable if your server uses a self-signed certificate</div>
              <div class="invalid-feedback">{{ errors.skip_ssl_verify }}</div>
            </div>
          </div>

          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label for="username" class="form-label fw-semibold">Username</label>
              <input type="text" class="form-control" id="username" autocomplete="off"
                     :disabled="running" v-model="server.username" :class="{'is-invalid': errors.username}">
              <div class="invalid-feedback">{{ errors.username }}</div>
            </div>
            <div class="col-md-6">
              <label for="password" class="form-label fw-semibold">Password</label>
              <input type="password" class="form-control" id="password" autocomplete="new-password"
                     :disabled="running" v-model="server.password" :class="{'is-invalid': errors.password}">
              <div class="invalid-feedback">{{ errors.password }}</div>
            </div>
          </div>

          <div v-if="errors.general" class="alert alert-danger py-2">{{ errors.general }}</div>

          <div class="d-flex align-items-center justify-content-between">
            <router-link :to="{name: 'home'}" class="btn btn-link text-body-secondary text-decoration-none">Cancel</router-link>
            <button :disabled="running" class="btn btn-primary px-4" @click="submit">
              {{ serverId ? 'Save changes' : 'Add server' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import {onMounted, reactive, ref} from "vue";
import {api} from "../api/api";
import router from "../router";
import {each} from "lodash";
import {map} from "lodash/collection";
import {useRoute} from "vue-router";

const route = useRoute()
const running = ref(false)
const serverId = ref(null)
const server = reactive({
  name: null,
  schema: null,
  host: null,
  skip_ssl_verify: false,
  username: null,
  password: null
})

let errors = ref({
  name: null,
  schema: null,
  host: null,
  skip_ssl_verify: null,
  username: null,
  password: null,
  general: null
})

let submit = async () => {
  running.value = true
  errors.value = map(errors.value, () => null)
  try {
    server.schema = server.schema ? 'https' : 'http'
    if(serverId.value){
      await api.servers.update(serverId.value, server)
    } else {
      await api.servers.save(server)
    }
    router.push({name: 'home'})
  } catch (e) {
    let _errors = {}
    each(e.response?.data?.violations, (v) => {
      _errors[v.propertyPath] = v.title
    })
    errors.value = {
      ...errors.value,
      ..._errors
    }

  } finally {
    running.value = false
  }
}

let loadServer = async (id) => {
    running.value = true
    try {
      let remoteServer = await api.servers.show(id, {full: 1})
      serverId.value = remoteServer.id
      server.name = remoteServer.name
      server.host = remoteServer.host
      server.schema = remoteServer.schema === 'https'
      server.skip_ssl_verify = remoteServer.skipSslVerify
      server.username = remoteServer.username
      server.password = remoteServer.password
    } catch (e){
      console.log(e)
    } finally {
      running.value  = false
    }
}


onMounted(() => {
    if(route.params && route.params.id){
      loadServer(route.params.id)
    }
})
</script>

<template>
  <div class="row">
    <div class="col-12 col-md-9 mx-auto">
      <h1 class="mt-4 mb-3">History</h1>

      <div v-for="(traces, day) in grouped" :key="day" class="mt-3">
        <h6 class="ps-1 text-muted fw-semibold">{{ day }}</h6>
        <div class="card">
          <ul class="list-group list-group-flush">
            <li class="list-group-item py-3" v-for="trace in traces" :key="trace.id">
              <div class="d-flex flex-column flex-sm-row gap-2">
                <div class="flex-shrink-0 text-muted small fw-semibold" style="width: 3.5rem">
                  {{ formatTime(trace) }}
                </div>

                <div class="flex-grow-1">
                  <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge" :class="trace.act === 'block' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-success-subtle text-success-emphasis'">
                      <i class="bi" :class="trace.act === 'block' ? 'bi-shield-fill-check' : 'bi-shield-check'"></i>
                      {{ trace.act === 'block' ? 'Block' : 'Unblock' }}
                    </span>

                    <div class="d-flex flex-wrap align-items-center gap-1">
                      <span v-for="service in trace.services" :key="service" class="d-inline-flex align-items-center gap-1">
                        <service-icon v-if="traceService(service)" class="text-muted" v-bind="traceService(service)"/>
                        <span class="small">{{ traceService(service)?.name || service }}</span>
                      </span>
                      <span v-if="!trace.services || !trace.services.length" class="small text-muted">all services</span>
                    </div>

                    <span class="small text-muted">for</span>
                    <span v-if="!trace.clients || !trace.clients.length" class="badge bg-light text-dark border">Global</span>
                    <span v-for="client in trace.clients" :key="client" class="badge bg-light text-dark border">{{ client }}</span>

                    <span class="small text-muted">on</span>
                    <span v-for="server in trace.servers" :key="server" class="badge bg-light text-dark border">
                      <i class="bi bi-hdd-network"></i> {{ server }}
                    </span>
                  </div>

                  <div v-if="trace.error" class="alert alert-danger py-1 px-2 mt-2 mb-0 small">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span v-if="trace.result?.error">{{ trace.result.error }}</span>
                    <span v-else>Run failed</span>
                  </div>

                  <details v-if="hasDetails(trace)" class="mt-2 small text-muted">
                    <summary>Result details</summary>
                    <pre class="bg-light p-2 rounded mt-1 mb-0">{{ prettyResult(trace.result) }}</pre>
                  </details>
                </div>

                <div class="flex-shrink-0">
                  <span v-if="trace.error" class="badge bg-danger">Failed</span>
                  <span v-else class="badge bg-success">Success</span>
                </div>
              </div>
            </li>
          </ul>
        </div>
      </div>

      <div v-if="!store.traces.length" class="text-center text-muted mt-4">
        No runs recorded yet.
      </div>

      <div class="row mt-3 mb-4">
        <div class="col-3 mx-auto">
          <button v-if="store.traces.length < store.total" class="btn btn-primary w-100" :disabled="running" @click="loadMore">Load more</button>
          <button v-else-if="!running && store.traces.length" class="btn btn-light w-100" disabled>No more entries</button>
          <button v-else-if="running" class="btn btn-light w-100" disabled>Loading...</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>

import {computed, onMounted, ref} from "vue";
import {userTraceStore} from "../store/trace";
import {useServiceStore} from "../store/service";
import ServiceIcon from "../components/ServiceIcon.vue";
import {each} from "lodash";
import dayjs from "dayjs";
import localizedFormat from 'dayjs/plugin/localizedFormat'

dayjs.extend(localizedFormat)

const running = ref(false)
const page = ref(1)
const store = userTraceStore();
const serviceStore = useServiceStore();

const grouped = computed(() => {
  let traces = {}

  each(store.traces, function (trace) {
    let date = dayjs(trace.createdAt)
    let day = date.format('LL');

    if (!traces[day]) {
      traces[day] = [trace]
    } else {
      traces[day].push(trace)
    }
  });

  return traces;
})

const traceService = (service) => {
  const stored = serviceStore.getService(service)
  if (!stored) return null
  return {id: stored.id, name: stored.name, icon: stored.icon_svg}
}

const hasDetails = (trace) => {
  const result = trace.result
  if (result === true || result === false) return false
  return !!result && Object.keys(result).length > 0
}

const prettyResult = (result) => JSON.stringify(result, null, 2)

let loadMore = () => {
  running.value = true;
  store.load(page.value).finally(() => {
    page.value++
    running.value = false
  })
}
let formatTime = (trace) => {
  return dayjs(trace.createdAt).format('HH:mm')
}
onMounted(() => {
  running.value = true
  store.load(page.value).finally(() => {
    page.value++;
    running.value = false
  })
})
</script>

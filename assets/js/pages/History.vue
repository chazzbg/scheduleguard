<template>
  <div class="row">
    <div class="col-12 col-md-10 col-lg-9 mx-auto py-4">
      <h1 class="h3 fw-bold mb-4">History</h1>

      <div v-if="!store.traces.length && !running" class="text-center text-muted py-5">
        <i class="bi bi-clock-history fs-1 d-block mb-2"></i>
        No runs recorded yet.
      </div>

      <div v-for="(traces, day) in grouped" :key="day" class="mb-4">
        <div class="d-flex justify-content-between align-items-baseline px-1 mb-2">
          <span class="sg-section-label mb-0">{{ day }}</span>
          <span class="small text-muted">{{ traces.length }} {{ traces.length === 1 ? 'run' : 'runs' }}</span>
        </div>
        <div class="card">
          <ul class="list-group list-group-flush">
            <li class="list-group-item py-3" v-for="trace in traces" :key="trace.id">
              <div class="d-flex flex-column flex-sm-row gap-2">
                <div class="flex-shrink-0 small fw-semibold text-body-secondary sg-tabular" style="width: 3.5rem">
                  {{ formatTime(trace) }}
                </div>

                <div class="flex-grow-1">
                  <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="sg-status-dot" :class="trace.error ? 'sg-status-bad' : 'sg-status-ok'"
                          role="img" :title="trace.error ? 'Failed' : 'Success'"
                          :aria-label="trace.error ? 'Failed' : 'Success'"></span>
                    <span class="badge" :class="trace.act === 'block' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-success-subtle text-success-emphasis'">
                      <i class="bi" :class="trace.act === 'block' ? 'bi-shield-fill-check' : 'bi-shield-check'"></i>
                      {{ trace.act === 'block' ? 'Block' : 'Unblock' }}
                    </span>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                      <span v-for="service in trace.services" :key="service" class="d-inline-flex align-items-center gap-1">
                        <service-icon :id="service" size="sm"/>
                        <span class="small">{{ serviceStore.getService(service)?.name || service }}</span>
                      </span>
                      <span v-if="!trace.services || !trace.services.length" class="small text-muted">all services</span>
                    </div>

                    <span class="small text-muted">for</span>
                    <span v-if="!trace.clients || !trace.clients.length" class="sg-badge-chip">Global</span>
                    <span v-for="client in trace.clients" :key="client" class="sg-badge-chip">{{ client }}</span>

                    <span class="small text-muted">on</span>
                    <span v-for="server in trace.servers" :key="server" class="sg-badge-chip">
                      <i class="bi bi-hdd-network me-1"></i> {{ server }}
                    </span>
                  </div>

                  <div v-if="trace.error" class="alert alert-danger py-1 px-2 mt-2 mb-0 small">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <span v-if="trace.result?.error">{{ trace.result.error }}</span>
                    <span v-else>Run failed</span>
                  </div>

                  <details v-if="hasDetails(trace)" class="mt-2 small text-muted">
                    <summary>Result details</summary>
                    <pre class="bg-body-tertiary p-2 rounded mt-1 mb-0">{{ prettyResult(trace.result) }}</pre>
                  </details>
                </div>
              </div>
            </li>
          </ul>
        </div>
      </div>

      <div class="d-flex justify-content-center mb-4">
        <button v-if="store.traces.length < store.total" class="btn btn-light border" :disabled="running" @click="loadMore">
          Load more <span class="text-muted">({{ store.total - store.traces.length }} remaining)</span>
        </button>
        <span v-else-if="!running && store.traces.length" class="small text-muted">No more runs</span>
        <span v-else-if="running" class="small text-muted">Loading...</span>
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

const running = ref(false);
const page = ref(1);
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
  running.value = true;
  store.load(page.value).finally(() => {
    page.value++;
    running.value = false
  })
})
</script>

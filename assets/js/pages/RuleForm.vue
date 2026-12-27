<template>
  <div class="row">
    <div class="col-12 col-md-10 col-lg-9 mx-auto py-4">
      <router-link :to="{name: 'home'}" class="small text-decoration-none text-muted">
        <i class="bi bi-arrow-left me-1"></i>Rules
      </router-link>
      <div class="d-flex align-items-center justify-content-between mt-2 mb-3">
        <h1 class="h3 fw-bold mb-0">{{ ruleId ? 'Edit rule' : 'Add rule' }}</h1>
        <div class="form-check form-switch mb-0">
          <input class="form-check-input" type="checkbox" role="switch" id="rule_enabled"
                 v-model="rule.enabled">
          <label class="form-check-label small text-muted" for="rule_enabled">Enabled</label>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-body p-4">
          <div class="sg-section-label">Schedule</div>
          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Block at</label>
              <datepicker v-model="blockAt" timePicker :class="{'is-invalid': errors.blockAt}">
                <template #action-preview="{ value }">
                  {{ config.getTimezone() }}
                </template>
              </datepicker>
              <div class="form-text">Time of day when the rule blocks the services</div>
              <div class="invalid-feedback d-block">{{ errors.blockAt }}</div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Unblock at</label>
              <datepicker v-model="unblockAt" timePicker :class="{'is-invalid': errors.unblockAt}">
                <template #action-preview="{ value }">
                  {{ config.getTimezone() }}
                </template>
              </datepicker>
              <div class="form-text">Time of day when the rule unblocks the services</div>
              <div class="invalid-feedback d-block">{{ errors.unblockAt }}</div>
            </div>
          </div>

          <div>
            <div class="sg-section-label">Days</div>
            <div class="d-flex flex-wrap gap-2">
              <template v-for="d in days" :key="d.long">
                <input type="checkbox" class="btn-check" :id="'day-check-'+d.long" autocomplete="off"
                       v-model="rule[d.long]">
                <label class="btn sg-toggle" :for="'day-check-'+d.long"
                       :class="{'border-danger': errors[d.long]}" :title="d.long">
                  <span class="d-none d-sm-inline">{{ d.short }}</span>
                  <span class="d-sm-none">{{ d.short.slice(0, 1) }}</span>
                </label>
              </template>
            </div>
            <div class="form-text">Days on which the rule is applied</div>
            <div class="text-danger small" v-if="errors.monday">{{ errors.monday }}</div>
          </div>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-body p-4">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="sg-section-label mb-0">Clients</div>
            <div class="sg-filter">
              <input v-model="clientFilter" type="search" class="form-control form-control-sm"
                     placeholder="Filter clients" aria-label="Filter clients">
              <button v-if="clientFilter" type="button" class="sg-filter-clear" aria-label="Clear client filter"
                      @click="clientFilter = ''"><i class="bi bi-x-lg"></i></button>
            </div>
          </div>
          <div class="d-flex flex-wrap gap-2 mb-2" v-if="filteredClients.length">
            <template v-for="(client, k) in filteredClients" :key="client.name">
              <input type="checkbox" class="btn-check" :id="'client-'+k" autocomplete="off"
                     v-model="rule.clients" :value="clients.getClient(client.name).name">
              <label class="sg-pick" :for="'client-'+k">
                <i class="bi bi-check-lg sg-pick-check"></i>
                <span class="fw-semibold">{{ client.name }}</span>
                <small class="text-muted" v-if="client.ids.length">{{ client.ids.join(', ') }}</small>
              </label>
            </template>
          </div>
          <div class="small text-muted mb-2" v-if="!filteredClients.length">No clients match.</div>
          <div class="form-text mb-3">
            Clients the rule applies to. Leave empty to apply the rule globally.
          </div>

          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="sg-section-label mb-0">Services</div>
            <div class="d-flex flex-wrap align-items-center gap-1">
              <div class="sg-filter me-1">
                <input v-model="serviceFilter" type="search" class="form-control form-control-sm"
                       placeholder="Filter services" aria-label="Filter services">
                <button v-if="serviceFilter" type="button" class="sg-filter-clear" aria-label="Clear service filter"
                        @click="serviceFilter = ''"><i class="bi bi-x-lg"></i></button>
              </div>
              <button type="button" class="btn btn-sm btn-link text-body-secondary text-decoration-none py-0 text-nowrap"
                      @click="selectAll">Select all</button>
              <button type="button" class="btn btn-sm btn-link text-body-secondary text-decoration-none py-0 text-nowrap"
                      @click="unselectAll">Unselect all</button>
            </div>
          </div>
          <div class="d-flex flex-wrap gap-2 mb-2" v-if="filteredServices.length">
            <template v-for="service in filteredServices" :key="service.id">
              <input type="checkbox" class="btn-check" :id="'service-check-'+service.id" autocomplete="off"
                     v-model="rule.services" :value="service.id">
              <label class="sg-pick" :for="'service-check-'+service.id">
                <i class="bi bi-check-lg sg-pick-check"></i>
                <service-icon :id="service.id" size="sm"/>
                <span>{{ service.name }}</span>
              </label>
            </template>
          </div>
          <div class="small text-muted mb-2" v-if="!filteredServices.length">No services match.</div>
          <div class="form-text mb-3">
            Services blocked by the rule. Select none to block all services.
          </div>
          <div class="text-danger small mb-3" v-if="errors.services">{{ errors.services }}</div>

          <div class="sg-section-label">Servers</div>
          <div class="d-flex flex-wrap gap-2 mb-2">
            <template v-for="server in servers.servers" :key="server.id">
              <input type="checkbox" class="btn-check" :id="'server-check-'+server.id" autocomplete="off"
                     v-model="rule.servers" :value="{id: server.id}">
              <label class="sg-pick" :for="'server-check-'+server.id">
                <i class="bi bi-check-lg sg-pick-check"></i>
                <span class="fw-semibold">{{ server.name }}</span>
                <small class="text-muted d-none d-sm-inline">{{ server.host }}</small>
              </label>
            </template>
          </div>
          <div class="form-text">Servers the rule is applied on</div>
          <div class="text-danger small" v-if="errors.servers">{{ errors.servers }}</div>
        </div>
      </div>

      <div class="sg-summary border rounded-3 p-3 small mb-3">
        <i class="bi bi-info-circle me-1 text-primary-emphasis"></i>{{ summary }}
      </div>

      <div class="d-flex align-items-center justify-content-between">
        <router-link :to="{name: 'home'}" class="btn btn-link text-body-secondary text-decoration-none">Cancel</router-link>
        <button :disabled="running" class="btn btn-primary px-4" @click="submit">
          {{ ruleId ? 'Save changes' : 'Add rule' }}
        </button>
      </div>
    </div>
  </div>

</template>

<script setup>
import {computed, onMounted, reactive, ref} from "vue";
import {VueDatePicker as Datepicker} from '@vuepic/vue-datepicker';
import '@vuepic/vue-datepicker/dist/main.css'
import dayjs from "dayjs";
import weekday from "dayjs/plugin/weekday";

import ServiceIcon from "../components/ServiceIcon";

import {useConfigStore} from "../store/config";
import {useClientStore} from "../store/client";
import {useServiceStore} from "../store/service";
import {useServerStore} from "../store/server";
import {map} from "lodash/collection";
import {each} from "lodash";
import {api} from "../api/api";
import router from "../router";
import {useRoute} from "vue-router";

const route = useRoute()

const config = useConfigStore()
const clients = useClientStore()
const services = useServiceStore()
const servers = useServerStore()

const running = ref(false)
const ruleId = ref(null)
dayjs.extend(weekday)

const blockAt = ref({
  hours: new Date().getHours(),
  minutes: 0
});
const unblockAt = ref({
  hours: new Date().getHours(),
  minutes: 0
});

const rule = reactive({
  monday: false,
  tuesday: false,
  wednesday: false,
  thursday: false,
  friday: false,
  saturday: false,
  sunday: false,
  clients: [],
  services: [],
  servers: [],
  enabled: true
})

let errors = ref({
  blockAt: null,
  unblockAt: null,
  monday: null,
  tuesday: null,
  wednesday: null,
  thursday: null,
  friday: null,
  saturday: null,
  sunday: null,
  clients: null,
  services: null,
  servers: null,
  enabled: null
})


let days = computed(() => {
  let days = [];

  for (let i = 0; i < 7; i++) {
    let weekday = dayjs().weekday(i).format('dddd').toLowerCase()
    let weekdayShort = dayjs().weekday(i).format('ddd')
    days[i] = {
      'long': weekday,
      'short': weekdayShort
    }
  }
  return days
})

const clientFilter = ref('')
const serviceFilter = ref('')

const filteredClients = computed(() => {
  const q = clientFilter.value.trim().toLowerCase()
  if (!q) return clients.clients
  return clients.clients.filter(c => `${c.name} ${c.ids.join(' ')}`.toLowerCase().includes(q))
})

const filteredServices = computed(() => {
  const q = serviceFilter.value.trim().toLowerCase()
  if (!q) return services.services
  return services.services.filter(s => s.name.toLowerCase().includes(q))
})

const pad = (n) => String(n).padStart(2, '0')
const timeLabel = (t) => `${pad(t.hours)}:${pad(t.minutes)}`

const summary = computed(() => {
  const serviceLabel = rule.services.length
    ? rule.services.map(id => services.getService(id)?.name ?? id).join(', ')
    : 'all services'
  const dayLabel = days.value.filter(d => rule[d.long]).map(d => d.short).join(', ') || 'no days'
  const clientsLabel = rule.clients.length ? rule.clients.join(', ') : 'everyone'
  const serversLabel = rule.servers.length
    ? `${rule.servers.length} server${rule.servers.length > 1 ? 's' : ''}`
    : 'no servers'

  return `${rule.enabled ? '' : 'Paused · '}Blocks ${serviceLabel} on ${dayLabel}, ` +
    `${timeLabel(blockAt.value)} → ${timeLabel(unblockAt.value)}, for ${clientsLabel} on ${serversLabel}.`
})

let selectAll = () => {
  const ids = filteredServices.value.map(s => s.id)
  rule.services = [...new Set([...rule.services, ...ids])]
}
let unselectAll = () => {
  rule.services = []
}

let submit = async () => {
  running.value = true
  errors.value = map(errors.value, () => null)

  try {
    let data = {
      blockAt: `${blockAt.value.hours}:${String(blockAt.value.minutes).padStart(2, '0')}`,
      unblockAt: `${unblockAt.value.hours}:${String(unblockAt.value.minutes).padStart(2, '0')}`,
      ...rule
    }

    if(ruleId.value){
      await api.rules.update(ruleId.value, data)
    } else {
      await api.rules.save(data)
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



let loadRoute = async (id) => {
  running.value = true
  try {
    let remoteRule = await api.rules.show(id)

    ruleId.value = remoteRule.id;

    each(remoteRule, (value, key) => {
      if(rule.hasOwnProperty(key)){
        rule[key] = value
      }
    })

    rule.servers = remoteRule.servers.map( s => { return { id: s.id } })

    let decorateTimes = function (time) {
      return {
        hours: time.hour(),
        minutes: time.minute()
      }
    }
    blockAt.value = decorateTimes(dayjs(remoteRule.blockAt))
    unblockAt.value = decorateTimes(dayjs(remoteRule.unblockAt))
  } catch (e){
    console.log(e)
  } finally {
    running.value  = false
  }
}



onMounted(() => {
  if(route.params && route.params.id){
    loadRoute(route.params.id)
  }  running.value = true
  Promise.all([clients.loadClients(), services.loadServices(), servers.loadServers()]).then(() => {
    running.value = false
    if (!(route.params && route.params.id) && servers.servers.length === 1) {
      rule.servers = [{id: servers.servers[0].id}]
    }
  });
})
</script>

<style scoped>

</style>

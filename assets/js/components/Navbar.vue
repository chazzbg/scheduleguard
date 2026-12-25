<template>
  <nav class="navbar navbar-expand-lg navbar-sg sticky-top">
    <div class="container">
      <router-link class="navbar-brand d-flex align-items-center gap-2 fw-bold" :to="{name: 'home'}">
        <i class="bi bi-shield-check text-primary fs-4"></i>
        ScheduleGuard
      </router-link>
      <router-link :to="{name: 'history'}" class="btn btn-sm btn-light border ms-auto">
        <i class="bi bi-journal-text me-1"></i>
        <span class="d-none d-sm-inline">History</span>
      </router-link>
    </div>
  </nav>
</template>

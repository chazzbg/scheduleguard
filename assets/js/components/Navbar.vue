<template>
  <nav class="navbar navbar-expand-lg navbar-sg sticky-top">
    <div class="container">
      <router-link class="navbar-brand d-flex align-items-center gap-2 fw-bold" :to="{name: 'home'}">
        <img src="/images/logo-64.png"
             srcset="/images/logo-64.png 1x, /images/logo-128.png 2x, /images/logo-256.png 3x"
             alt="" width="32" height="32" class="d-block">
        ScheduleGuard
      </router-link>
      <router-link :to="{name: 'history'}" class="btn btn-sm btn-light border ms-auto">
        <i class="bi bi-journal-text me-1"></i>
        <span class="d-none d-sm-inline">History</span>
      </router-link>
    </div>
  </nav>
</template>

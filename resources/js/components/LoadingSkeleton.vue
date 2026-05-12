<template>
  <div class="loading-skeleton">
    <div class="skeleton-header"></div>
    <div class="skeleton-content"></div>
    <div class="skeleton-footer"></div>
  </div>
</template>

<script setup>
// No script needed for this simple component
</script>

<style scoped>
.loading-skeleton {
  background: #1a1a1a;
  border-radius: 12px;
  padding: 20px;
  animation: pulse 2s infinite ease-in-out;
}

.skeleton-header {
  height: 24px;
  background: #2a2a2a;
  border-radius: 8px;
  margin-bottom: 16px;
}

.skeleton-content {
  height: 120px;
  background: #2a2a2a;
  border-radius: 8px;
  margin-bottom: 16px;
}

.skeleton-footer {
  height: 40px;
  background: #2a2a2a;
  border-radius: 8px;
}

@keyframes pulse {
  0%, 100% {
    opacity: 1;
  }
  50% {
    opacity: 0.5;
  }
}
</style>
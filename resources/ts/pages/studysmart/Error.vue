<script setup lang="ts">
defineProps<{ status: number; message: string }>()
</script>

<template>
  <div class="text-center py-10">
    <div class="text-h2 font-weight-bold text-medium-emphasis">{{ status }}</div>
    <div class="text-h6 mb-6">{{ message }}</div>
    <v-btn :href="route('studysmart.dashboard')" color="primary" variant="tonal">Back to today</v-btn>
  </div>
</template>

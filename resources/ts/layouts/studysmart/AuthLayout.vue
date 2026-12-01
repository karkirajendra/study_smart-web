<script setup lang="ts">
import { computed, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { showSuccess } from '@/composable/useSnotify'

const page = usePage()
const status = computed(() => (page.props.flash as { status?: string } | undefined)?.status)
watch(status, (value) => { if (value) showSuccess(value) }, { immediate: true })
</script>

<template>
  <v-app>
    <v-main class="study-auth">
      <v-container class="fill-height" fluid>
        <v-row justify="center" align="center">
          <v-col cols="12" sm="10" md="5" lg="4">
            <div class="text-center mb-6">
              <img src="/images/studysmart-logo.svg" alt="StudySmart" height="44" />
              <div class="text-body-2 text-medium-emphasis">Plan, practise and revise with an adaptive study plan.</div>
            </div>
            <v-card rounded="xl" elevation="3" class="pa-6">
              <slot />
            </v-card>
          </v-col>
        </v-row>
      </v-container>
    </v-main>
  </v-app>
</template>

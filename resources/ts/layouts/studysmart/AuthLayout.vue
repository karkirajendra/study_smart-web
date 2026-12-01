<script setup lang="ts">
import { computed, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { showSuccess } from '@/composable/useSnotify'

const page = usePage()
const status = computed(() => (page.props.flash as { status?: string } | undefined)?.status)
watch(status, (value) => { if (value) showSuccess(value) }, { immediate: true })
const year = new Date().getFullYear()
</script>

<template>
  <v-app>
    <v-main class="auth-main">
      <div class="auth-page">
        <div class="auth-brand">
          <img src="/images/studysmart-logo.svg" alt="StudySmart" height="44" />
        </div>
        <v-card class="auth-card" elevation="0">
          <slot />
        </v-card>
        <div class="auth-footer">Secure student access · &copy; {{ year }} StudySmart</div>
      </div>
    </v-main>
  <!-- Global toast and confirm dialog (same setup as the consultancy portal) -->
    <Vue3ConfirmDialogBox />
    <Vue3Notify />
  </v-app>
</template>

<style>
/* Auth design shared by every StudySmart sign-in page. Colours and shapes follow the consultancy student portal. */
.auth-main {
  min-height: 100vh;
  background-color: #f7f9fa;
  background-image:
    radial-gradient(60rem 30rem at 12% -10%, rgb(49 124 191 / 14%), transparent 60%),
    radial-gradient(45rem 28rem at 100% 0%, rgb(13 73 97 / 12%), transparent 55%);
  background-attachment: fixed;
}

.auth-page {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: 100vh;
  padding: 48px 16px;
}

.auth-brand {
  margin-bottom: 1.5rem;
}

.auth-card {
  position: relative;
  overflow: hidden;
  width: 100%;
  max-width: 27.5rem;
  padding: 2.25rem 1.875rem 2rem;
  border: 1px solid rgb(15 23 42 / 7%);
  border-radius: 1.25rem !important;
  background-color: #fff;
  box-shadow: 0 1px 2px rgb(15 23 42 / 4%), 0 18px 44px -20px rgb(13 73 97 / 28%) !important;
}

/* Brand hairline along the top edge of the card */
.auth-card::before {
  content: "";
  position: absolute;
  inset-block-start: 0;
  inset-inline: 0;
  block-size: 3px;
  background: linear-gradient(90deg, #0d4961, #317cbf 55%, #a2cae9);
}

.auth-title {
  margin-bottom: 0.375rem;
  color: #0d4961;
  font-size: 1.5rem;
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.2;
}

.auth-subtitle {
  margin-bottom: 1.5rem;
  color: rgb(15 23 42 / 74%);
  font-size: 0.875rem;
  line-height: 1.5;
}

.auth-link {
  color: #2a63a0;
  font-size: 0.875rem;
  font-weight: 600;
  text-decoration: none;
}
.auth-link:hover {
  color: #0d4961;
  text-decoration: underline;
}

.auth-row-end {
  display: flex;
  justify-content: flex-end;
  margin: 0.25rem 0 1rem;
}

.auth-submit {
  border-radius: 0.75rem;
  background-image: linear-gradient(135deg, #0d4961, #317cbf);
  font-size: 0.9375rem;
  font-weight: 600;
  letter-spacing: 0;
  text-transform: none;
}
.auth-submit:hover:not(.v-btn--disabled) {
  box-shadow: 0 10px 24px -10px rgb(13 73 97 / 60%) !important;
}

.auth-footer {
  margin-top: 1.5rem;
  color: #788491;
  font-size: 0.75rem;
}

.auth-card .v-field {
  border-radius: 0.75rem;
}
.auth-card .v-field.v-field--focused {
  box-shadow: 0 0 0 3px rgb(49 124 191 / 15%);
}

.auth-alert {
  margin-bottom: 1rem;
}

.auth-foot {
  margin-top: 1.25rem;
  text-align: center;
  font-size: 0.875rem;
  color: rgb(15 23 42 / 62%);
}
</style>

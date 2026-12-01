<script setup lang="ts">
import { computed } from 'vue'

/** The same rules the server enforces (PasswordRules): at least 10 characters, with letters and numbers. */
const props = defineProps<{ password: string; confirm?: string }>()

const rules = computed(() => [
  { label: 'At least 10 characters', ok: props.password.length >= 10 },
  { label: 'Contains a letter', ok: /[A-Za-z]/.test(props.password) },
  { label: 'Contains a number', ok: /\d/.test(props.password) },
  ...(props.confirm !== undefined
    ? [{ label: 'Passwords match', ok: props.confirm.length > 0 && props.confirm === props.password }]
    : []),
])
</script>

<template>
  <ul class="pw-checklist" aria-label="Password requirements">
    <li v-for="r in rules" :key="r.label" :class="{ 'is-ok': r.ok }">
      <i :class="r.ok ? 'ri-checkbox-circle-fill' : 'ri-checkbox-blank-circle-line'" aria-hidden="true" />
      {{ r.label }}
    </li>
  </ul>
</template>

<style>
.pw-checklist {
  display: grid;
  gap: 0.25rem;
  margin: 0.25rem 0 0.75rem;
  padding: 0;
  list-style: none;
  font-size: 0.8125rem;
  color: rgb(15 23 42 / 58%);
}
.pw-checklist li {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}
.pw-checklist li.is-ok {
  color: #16794b;
}
</style>

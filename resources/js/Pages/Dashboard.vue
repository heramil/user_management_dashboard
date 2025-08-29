<script setup>
const props = defineProps({
  user: Object,
  stats: Object,
});
</script>

<template>
  <div>
    <h1 class="title">Welcome back, {{ user.name }}</h1>

    <section class="mt-6 grid gap-4 sm:grid-cols-2">
      <div class="p-4 rounded border">
        <div class="text-sm text-slate-500">Email</div>
        <div class="font-medium">{{ user.email }}</div>
      </div>
      <div class="p-4 rounded border">
        <div class="text-sm text-slate-500">Joined</div>
        <div class="font-medium">{{ new Date(user.created_at).toLocaleDateString() }}</div>
      </div>
    </section>
  </div>
</template>

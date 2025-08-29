<template>
  <div class="max-w-3xl mx-auto p-6">
    <h1 class="text-2xl font-semibold">Users</h1>

    <table class="w-full mt-6 border-collapse border">
      <thead>
        <tr>
          <th class="p-2 border">Name</th>
          <th class="p-2 border">Email</th>
          <th class="p-2 border" v-if="$page.props.can.delete_user">Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="u in users" :key="u.id" class="border-t">
          <td class="p-2">{{ u.name }}</td>
          <td class="p-2">{{ u.email }}</td>
          <td class="p-2" v-if="$page.props.can.delete_user">
            <button
              v-if="u.canDelete"
              @click="destroyUser(u.id)"
              class="text-red-600 hover:underline"
            >
              Delete
            </button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { router } from '@inertiajs/vue3'

defineProps({ users: Array })

const destroyUser = (id) => {
  if (confirm('Delete this user?')) {
    router.delete(`/users/${id}`)
  }
}
</script>

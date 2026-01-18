<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Sidebar -->
    <aside
      class="fixed inset-y-0 left-0 z-50 w-64 bg-white shadow-lg transform transition-transform duration-300 ease-in-out"
      :class="{ '-translate-x-full': !sidebarOpen, 'translate-x-0': sidebarOpen }"
    >
      <div class="flex items-center justify-between h-16 px-6 border-b">
        <h1 class="text-xl font-bold text-primary-600">Fleet Management</h1>
        <button
          @click="sidebarOpen = false"
          class="lg:hidden text-gray-500 hover:text-gray-700"
        >
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>
      <nav class="mt-8">
        <router-link
          v-for="item in menuItems"
          :key="item.name"
          :to="item.to"
          class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 hover:text-primary-600 transition-colors"
          :class="{ 'bg-primary-50 text-primary-600 border-r-2 border-primary-600': $route.name === item.name }"
        >
          <span class="w-2 h-2 rounded-full bg-primary-600 mr-3" v-if="$route.name === item.name"></span>
          <span class="w-2 h-2 rounded-full bg-gray-300 mr-3" v-else></span>
          {{ item.label }}
        </router-link>
      </nav>
    </aside>

    <!-- Main Content -->
    <div class="lg:ml-64">
      <!-- Top Bar -->
      <header class="bg-white shadow-sm sticky top-0 z-40">
        <div class="flex items-center justify-between h-16 px-6">
          <button
            @click="sidebarOpen = !sidebarOpen"
            class="lg:hidden text-gray-500 hover:text-gray-700"
          >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>
          <div class="flex items-center space-x-4">
            <span class="text-gray-700">{{ authStore.user?.name }}</span>
            <span class="px-3 py-1 text-xs font-medium text-primary-700 bg-primary-100 rounded-full">
              {{ authStore.user?.role }}
            </span>
            <button
              @click="handleLogout"
              class="px-4 py-2 text-sm text-red-600 hover:bg-red-50 rounded-md"
            >
              Logout
            </button>
          </div>
        </div>
      </header>

      <!-- Page Content -->
      <main class="p-6">
        <router-view />
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const authStore = useAuthStore()
const sidebarOpen = ref(false)

const menuItems = computed(() => {
  const items = [
    { name: 'Dashboard', to: '/', label: 'Dashboard' },
    { name: 'Vehicles', to: '/vehicles', label: 'Vehicles' },
    { name: 'Trips', to: '/trips', label: 'Trips' },
  ]

  if (authStore.isAdmin || authStore.isFleetManager) {
    items.push(
      { name: 'Maintenance', to: '/maintenance', label: 'Maintenance' },
      { name: 'Expenses', to: '/expenses', label: 'Expenses' },
      { name: 'FuelLogs', to: '/fuel-logs', label: 'Fuel Logs' },
      { name: 'Documents', to: '/documents', label: 'Documents' },
      { name: 'Reports', to: '/reports', label: 'Reports' },
      { name: 'ExpiryReports', to: '/expiry-reports', label: 'Expiry Reports' }
    )
  } else if (authStore.isDriver) {
    items.push(
      { name: 'FuelLogs', to: '/fuel-logs', label: 'Fuel Logs' },
      { name: 'Documents', to: '/documents', label: 'Documents' }
    )
  } else if (authStore.isAccountant) {
    items.push(
      { name: 'Expenses', to: '/expenses', label: 'Expenses' },
      { name: 'Reports', to: '/reports', label: 'Reports' },
      { name: 'ExpiryReports', to: '/expiry-reports', label: 'Expiry Reports' }
    )
  }

  if (authStore.isAdmin) {
    items.push({ name: 'ActivityLogs', to: '/activity-logs', label: 'Activity Logs' })
  }

  return items
})

async function handleLogout() {
  await authStore.logout()
  router.push('/login')
}
</script>


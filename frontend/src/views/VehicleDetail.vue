<template>
  <div>
    <h1 class="text-3xl font-bold text-gray-800 mb-6">Vehicle Details</h1>
    <div v-if="vehicle" class="bg-white rounded-lg shadow p-6">
      <h2 class="text-2xl font-bold mb-4">{{ vehicle.registration_number }}</h2>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <p class="text-sm text-gray-600">Make & Model</p>
          <p class="text-lg font-medium">{{ vehicle.make }} {{ vehicle.model }}</p>
        </div>
        <div>
          <p class="text-sm text-gray-600">Year</p>
          <p class="text-lg font-medium">{{ vehicle.year }}</p>
        </div>
        <div>
          <p class="text-sm text-gray-600">Status</p>
          <p class="text-lg font-medium">{{ vehicle.status }}</p>
        </div>
        <div>
          <p class="text-sm text-gray-600">Current Mileage</p>
          <p class="text-lg font-medium">{{ vehicle.current_mileage }} km</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '../services/api'

const route = useRoute()
const vehicle = ref(null)

onMounted(() => {
  fetchVehicle()
})

async function fetchVehicle() {
  try {
    const response = await api.get(`/vehicles/${route.params.id}`)
    vehicle.value = response.data
  } catch (error) {
    console.error('Error fetching vehicle:', error)
  }
}
</script>


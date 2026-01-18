<template>
  <div>
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-3xl font-bold text-gray-800">Vehicles</h1>
      <button
        @click="showModal = true"
        class="px-4 py-2 bg-primary-600 text-white rounded-md hover:bg-primary-700"
        v-if="authStore.isAdmin || authStore.isFleetManager"
      >
        Add Vehicle
      </button>
    </div>

    <!-- Vehicle List -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Registration
            </th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Make & Model
            </th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Year
            </th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Status
            </th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Mileage
            </th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Actions
            </th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="vehicle in vehicles" :key="vehicle.id">
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm font-medium text-gray-900">{{ vehicle.registration_number }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm text-gray-900">{{ vehicle.make }} {{ vehicle.model }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ vehicle.year }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <span
                class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                :class="getStatusClass(vehicle.status)"
              >
                {{ vehicle.status }}
              </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ vehicle.current_mileage.toLocaleString() }} km
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
              <router-link
                :to="`/vehicles/${vehicle.id}`"
                class="text-primary-600 hover:text-primary-900 mr-4"
              >
                View
              </router-link>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Add Vehicle Modal -->
    <div
      v-if="showModal"
      class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50"
      @click.self="showModal = false"
    >
      <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Add New Vehicle</h3>
        <form @submit.prevent="handleSubmit">
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700">Registration Number</label>
              <input
                v-model="form.registration_number"
                type="text"
                required
                class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Make</label>
              <input
                v-model="form.make"
                type="text"
                required
                class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Model</label>
              <input
                v-model="form.model"
                type="text"
                required
                class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Year</label>
              <input
                v-model="form.year"
                type="number"
                required
                class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Fuel Type</label>
              <select
                v-model="form.fuel_type"
                required
                class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2"
              >
                <option value="petrol">Petrol</option>
                <option value="diesel">Diesel</option>
                <option value="electric">Electric</option>
                <option value="hybrid">Hybrid</option>
                <option value="cng">CNG</option>
                <option value="lpg">LPG</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Vehicle Type</label>
              <select
                v-model="form.vehicle_type"
                required
                class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2"
              >
                <option value="car">Car</option>
                <option value="truck">Truck</option>
                <option value="van">Van</option>
                <option value="bus">Bus</option>
                <option value="motorcycle">Motorcycle</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div class="flex justify-end space-x-3">
              <button
                type="button"
                @click="showModal = false"
                class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50"
              >
                Cancel
              </button>
              <button
                type="submit"
                class="px-4 py-2 bg-primary-600 text-white rounded-md hover:bg-primary-700"
              >
                Add Vehicle
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import api from '../services/api'

const authStore = useAuthStore()
const vehicles = ref([])
const showModal = ref(false)
const form = ref({
  registration_number: '',
  make: '',
  model: '',
  year: new Date().getFullYear(),
  fuel_type: 'petrol',
  vehicle_type: 'car',
  seating_capacity: 4,
  status: 'active',
})

onMounted(() => {
  fetchVehicles()
})

async function fetchVehicles() {
  try {
    const response = await api.get('/vehicles')
    vehicles.value = response.data.data || response.data
  } catch (error) {
    console.error('Error fetching vehicles:', error)
  }
}

async function handleSubmit() {
  try {
    await api.post('/vehicles', form.value)
    showModal.value = false
    form.value = {
      registration_number: '',
      make: '',
      model: '',
      year: new Date().getFullYear(),
      fuel_type: 'petrol',
      vehicle_type: 'car',
      seating_capacity: 4,
      status: 'active',
    }
    await fetchVehicles()
  } catch (error) {
    console.error('Error creating vehicle:', error)
    alert('Error creating vehicle. Please try again.')
  }
}

function getStatusClass(status) {
  const classes = {
    active: 'bg-green-100 text-green-800',
    maintenance: 'bg-yellow-100 text-yellow-800',
    retired: 'bg-gray-100 text-gray-800',
    sold: 'bg-red-100 text-red-800',
  }
  return classes[status] || 'bg-gray-100 text-gray-800'
}
</script>


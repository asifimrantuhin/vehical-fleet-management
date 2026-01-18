import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../services/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem('token') || null)

  const isAuthenticated = computed(() => !!token.value)
  const userRole = computed(() => user.value?.role)
  const isAdmin = computed(() => user.value?.role === 'admin')
  const isFleetManager = computed(() => user.value?.role === 'fleet_manager')
  const isDriver = computed(() => user.value?.role === 'driver')
  const isAccountant = computed(() => user.value?.role === 'accountant')

  function setToken(newToken) {
    token.value = newToken
    if (newToken) {
      localStorage.setItem('token', newToken)
      api.defaults.headers.common['Authorization'] = `Bearer ${newToken}`
    } else {
      localStorage.removeItem('token')
      delete api.defaults.headers.common['Authorization']
    }
  }

  async function login(credentials) {
    try {
      const response = await api.post('/login', credentials)
      setToken(response.data.token)
      user.value = response.data.user
      return response.data
    } catch (error) {
      throw error.response?.data || error.message
    }
  }

  async function logout() {
    try {
      await api.post('/logout')
    } catch (error) {
      console.error('Logout error:', error)
    } finally {
      setToken(null)
      user.value = null
    }
  }

  async function fetchUser() {
    try {
      const response = await api.get('/user')
      user.value = response.data
      return response.data
    } catch (error) {
      setToken(null)
      user.value = null
      throw error
    }
  }

  return {
    user,
    token,
    isAuthenticated,
    userRole,
    isAdmin,
    isFleetManager,
    isDriver,
    isAccountant,
    setToken,
    login,
    logout,
    fetchUser,
  }
})


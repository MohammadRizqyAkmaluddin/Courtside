const getBaseURL = () => {
  if (process.client) {
    // Jika diakses dari domain courtside.my.id di browser (Production)
    if (window.location.hostname.includes('courtside.my.id')) {
      return 'https://api.courtside.my.id/api'
    }
  }
  // Default untuk development lokal Docker
  return 'http://localhost/api'
}

export const api = $fetch.create({
  baseURL: getBaseURL(),
  onRequest({ options }) {
    const token =
      localStorage.getItem('venue_token') ||
      localStorage.getItem('user_token')
    if (token) {
      options.headers = {
        ...options.headers,
        Authorization: `Bearer ${token}`
      }
    }
  }
})
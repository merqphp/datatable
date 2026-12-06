export interface User {
  id: number
  name: string
  team: string
  projects: number
  active: boolean
  created_at: string
  email_verified_at: string | null
  email: string
}

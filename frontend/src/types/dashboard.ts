import type { Project } from './project'

export interface DashboardStatistics {
  total_projects: number
  items_produced: number
  printing_minutes: number
  printing_hours: number
  retail_revenue: number
}

export interface DashboardResponse {
  statistics: DashboardStatistics
  projects: Project[]
}

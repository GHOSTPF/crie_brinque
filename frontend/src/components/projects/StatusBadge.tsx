import { Badge, type BadgeTone } from '@/components/ui/Badge'
import { PROJECT_STATUS_LABELS, type ProjectStatus } from '@/types/project'

const tones: Record<ProjectStatus, BadgeTone> = {
  pending: 'amber',
  printing: 'blue',
  completed: 'green',
}

export function StatusBadge({ status }: { status: ProjectStatus }) {
  return (
    <Badge tone={tones[status]} pulse={status === 'printing'}>
      {PROJECT_STATUS_LABELS[status]}
    </Badge>
  )
}

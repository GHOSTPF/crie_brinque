import { cn } from '@/lib/cn'

export interface PlateDiagramProps {
  bedWidth: number
  bedDepth: number
  margin: number
  /** Peças a desenhar (já na orientação usada). */
  layout?: {
    columns: number
    rows: number
    pieceWidth: number
    pieceDepth: number
    spacing: number
  } | null
  className?: string
}

/**
 * Vista de cima da bandeja, em escala: borda (margem) tracejada e as peças
 * centralizadas na área útil.
 */
export function PlateDiagram({ bedWidth, bedDepth, margin, layout, className }: PlateDiagramProps) {
  const usableWidth = Math.max(0, bedWidth - 2 * margin)
  const usableDepth = Math.max(0, bedDepth - 2 * margin)

  const pieces: { x: number; y: number }[] = []
  if (layout && layout.columns > 0 && layout.rows > 0) {
    const gridWidth = layout.columns * layout.pieceWidth + (layout.columns - 1) * layout.spacing
    const gridDepth = layout.rows * layout.pieceDepth + (layout.rows - 1) * layout.spacing
    const offsetX = margin + Math.max(0, (usableWidth - gridWidth) / 2)
    const offsetY = margin + Math.max(0, (usableDepth - gridDepth) / 2)
    for (let row = 0; row < layout.rows; row++) {
      for (let col = 0; col < layout.columns; col++) {
        pieces.push({
          x: offsetX + col * (layout.pieceWidth + layout.spacing),
          y: offsetY + row * (layout.pieceDepth + layout.spacing),
        })
      }
    }
  }

  const stroke = Math.max(bedWidth, bedDepth) / 200

  return (
    <svg
      viewBox={'0 0 ' + bedWidth + ' ' + bedDepth}
      className={cn('h-auto w-full', className)}
      role="img"
      aria-label={'Bandeja de ' + bedWidth + ' por ' + bedDepth + ' mm' + (pieces.length ? ' com ' + pieces.length + ' peças' : '')}
    >
      <rect x={0} y={0} width={bedWidth} height={bedDepth} rx={stroke * 4} className="fill-zinc-100 stroke-zinc-300 dark:fill-zinc-800 dark:stroke-zinc-700" strokeWidth={stroke} />
      {usableWidth > 0 && usableDepth > 0 && (
        <rect
          x={margin}
          y={margin}
          width={usableWidth}
          height={usableDepth}
          className="fill-none stroke-zinc-400 dark:stroke-zinc-500"
          strokeWidth={stroke * 0.6}
          strokeDasharray={stroke * 3 + ' ' + stroke * 2}
        />
      )}
      {layout &&
        pieces.map((piece, index) => (
          <rect
            key={index}
            x={piece.x}
            y={piece.y}
            width={layout.pieceWidth}
            height={layout.pieceDepth}
            rx={Math.min(layout.pieceWidth, layout.pieceDepth) / 10}
            className="fill-brand-500/70 stroke-brand-700 dark:fill-brand-400/60 dark:stroke-brand-300"
            strokeWidth={stroke * 0.6}
          />
        ))}
    </svg>
  )
}

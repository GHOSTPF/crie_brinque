import { useState } from 'react'
import { ToyBrick } from 'lucide-react'
import { cn } from '@/lib/cn'

export interface ProductPhotoProps {
  src: string | null
  alt: string
  /** Cor do produto, usada no fundo quando não há foto. */
  color?: string | null
  className?: string
  iconClassName?: string
}

/** Foto do produto com placeholder colorido quando ausente ou quebrada. */
export function ProductPhoto({ src, alt, color, className, iconClassName }: ProductPhotoProps) {
  const [failed, setFailed] = useState<string | null>(null)
  const showImage = src && failed !== src

  return (
    <div
      className={cn('relative flex items-center justify-center overflow-hidden bg-zinc-100 dark:bg-zinc-800', className)}
      style={!showImage && color ? { backgroundColor: color + '22' } : undefined}
    >
      {showImage ? (
        <img src={src} alt={alt} loading="lazy" onError={() => setFailed(src)} className="h-full w-full object-cover" />
      ) : (
        <ToyBrick
          className={cn('h-1/3 w-1/3 text-zinc-400', iconClassName)}
          style={color ? { color } : undefined}
          aria-hidden="true"
        />
      )}
    </div>
  )
}

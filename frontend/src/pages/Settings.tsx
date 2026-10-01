import { useEffect, useState, type FormEvent } from 'react'
import { Info, RotateCcw, Save } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { PageHeader } from '@/components/ui/Card'
import { Field } from '@/components/ui/Field'
import { Input } from '@/components/ui/Input'
import { ErrorState, LoadingState } from '@/components/ui/States'
import { useSettings } from '@/hooks/useSettings'
import { useToast } from '@/hooks/useToast'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { parseNumberInput } from '@/lib/format'
import type { FieldErrors } from '@/types/api'
import type { Setting, SettingKey } from '@/types/setting'

interface FieldConfig {
  key: SettingKey
  label: string
  hint: string
  leading?: string
  trailing?: string
  min: number
  max: number
}

interface FieldGroup {
  title: string
  description: string
  fields: FieldConfig[]
}

const GROUPS: FieldGroup[] = [
  {
    title: 'Operação da impressora',
    description: 'Custos de uso da máquina por hora de impressão.',
    fields: [
      { key: 'hourly_rate', label: 'Valor hora', hint: 'Depreciação, mão de obra e uso da máquina.', leading: 'R$', trailing: '/h', min: 0, max: 100000 },
      { key: 'printer_power_watts', label: 'Potência da impressora', hint: 'Consumo médio durante a impressão.', trailing: 'W', min: 1, max: 100000 },
      { key: 'electricity_price_kwh', label: 'Preço da energia', hint: 'Tarifa da sua conta de luz.', leading: 'R$', trailing: '/kWh', min: 0, max: 1000 },
      { key: 'maintenance_rate', label: 'Taxa de manutenção', hint: 'Sobre filamento + impressão + energia.', trailing: '%', min: 0, max: 100 },
    ],
  },
  {
    title: 'Material',
    description: 'Usado quando o material do projeto não tem preço próprio.',
    fields: [
      { key: 'filament_price_kg', label: 'Preço do filamento por KG', hint: 'Valor padrão por quilo.', leading: 'R$', trailing: '/kg', min: 0, max: 100000 },
    ],
  },
  {
    title: 'Margens de lucro padrão',
    description: 'Aplicadas aos projetos sem margem específica.',
    fields: [
      { key: 'wholesale_profit_margin', label: 'Margem atacado', hint: 'Preço = custo × (1 + margem).', trailing: '%', min: 0, max: 1000 },
      { key: 'retail_profit_margin', label: 'Margem varejo', hint: 'Preço = custo × (1 + margem).', trailing: '%', min: 0, max: 1000 },
    ],
  },
]

const ALL_FIELDS = GROUPS.flatMap((group) => group.fields)

type FormValues = Record<SettingKey, string>

function toFormValues(settings: Setting): FormValues {
  const values = {} as FormValues
  for (const field of ALL_FIELDS) {
    values[field.key] = String(settings[field.key]).replace('.', ',')
  }
  return values
}

export default function Settings() {
  const { settings, loading, error, reload, save } = useSettings()
  const toast = useToast()
  const [values, setValues] = useState<FormValues | null>(null)
  const [errors, setErrors] = useState<FieldErrors<SettingKey>>({})
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    if (settings) setValues(toFormValues(settings))
  }, [settings])

  if (loading && !values) return <LoadingState />
  if (error && !values) return <ErrorState message={error} onRetry={() => void reload()} />
  if (!values || !settings) return null

  const dirty = ALL_FIELDS.some((field) => parseNumberInput(values[field.key]) !== settings[field.key])

  const handleChange = (key: SettingKey, value: string) => {
    setValues((current) => (current ? { ...current, [key]: value } : current))
    setErrors((current) => {
      if (!current[key]) return current
      const next = { ...current }
      delete next[key]
      return next
    })
  }

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault()

    const nextErrors: FieldErrors<SettingKey> = {}
    const payload = {} as Setting

    for (const field of ALL_FIELDS) {
      const parsed = parseNumberInput(values[field.key])
      if (parsed === null) nextErrors[field.key] = 'Informe um número.'
      else if (parsed < field.min || parsed > field.max) nextErrors[field.key] = 'Use um valor entre ' + field.min + ' e ' + field.max + '.'
      else payload[field.key] = parsed
    }

    setErrors(nextErrors)
    if (Object.keys(nextErrors).length > 0) return

    setSaving(true)
    try {
      await save(payload)
      toast.success('Configurações salvas', 'Os custos foram recalculados com os novos parâmetros.')
    } catch (err) {
      setErrors(getFieldErrors<SettingKey>(err))
      toast.error('Não foi possível salvar', getErrorMessage(err))
    } finally {
      setSaving(false)
    }
  }

  return (
    <form onSubmit={handleSubmit} noValidate className="space-y-6">
      <PageHeader
        title="Configurações"
        description="Parâmetros globais usados no cálculo de custos e preços."
        actions={
          <>
            <Button
              variant="secondary"
              icon={<RotateCcw className="h-4 w-4" />}
              disabled={!dirty || saving}
              onClick={() => {
                setValues(toFormValues(settings))
                setErrors({})
              }}
            >
              Descartar
            </Button>
            <Button type="submit" icon={<Save className="h-4 w-4" />} loading={saving} disabled={!dirty}>
              Salvar
            </Button>
          </>
        }
      />

      <div className="flex items-start gap-3 rounded-xl border border-brand-200/70 bg-brand-50/60 p-4 text-sm text-brand-900 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-200">
        <Info className="mt-0.5 h-4 w-4 shrink-0" />
        <p>
          Ao salvar, todos os projetos, cards do dashboard e a prévia do formulário passam a usar os novos valores
          automaticamente — os cálculos são refeitos pelo servidor.
        </p>
      </div>

      {GROUPS.map((group) => (
        <section key={group.title} className="card grid gap-6 p-5 sm:p-6 lg:grid-cols-3">
          <div>
            <h2 className="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{group.title}</h2>
            <p className="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{group.description}</p>
          </div>
          <div className="grid gap-4 sm:grid-cols-2 lg:col-span-2">
            {group.fields.map((field) => (
              <Field key={field.key} label={field.label} htmlFor={'setting-' + field.key} error={errors[field.key]} hint={field.hint}>
                <Input
                  id={'setting-' + field.key}
                  inputMode="decimal"
                  value={values[field.key]}
                  onChange={(event) => handleChange(field.key, event.target.value)}
                  invalid={!!errors[field.key]}
                  leading={field.leading}
                  trailing={field.trailing}
                />
              </Field>
            ))}
          </div>
        </section>
      ))}
    </form>
  )
}

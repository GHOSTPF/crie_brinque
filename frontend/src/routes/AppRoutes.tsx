import { Navigate, Outlet, Route, Routes, useLocation } from 'react-router-dom'
import { LoadingState } from '@/components/ui/States'
import { useAuth } from '@/hooks/useAuth'
import { AppLayout } from '@/layouts/AppLayout'
import Dashboard from '@/pages/Dashboard'
import Login from '@/pages/Login'
import Materials from '@/pages/Materials'
import NotFound from '@/pages/NotFound'
import Projects from '@/pages/Projects'
import Settings from '@/pages/Settings'

/** Bloqueia rotas privadas e redireciona convidados para /login. */
function ProtectedRoute() {
  const { status } = useAuth()
  const location = useLocation()

  if (status === 'checking') {
    return (
      <div className="flex min-h-screen items-center justify-center">
        <LoadingState label="Verificando sessão..." />
      </div>
    )
  }

  if (status === 'guest') {
    return <Navigate to="/login" replace state={{ from: location }} />
  }

  return <Outlet />
}

export function AppRoutes() {
  return (
    <Routes>
      <Route path="/login" element={<Login />} />

      <Route element={<ProtectedRoute />}>
        <Route element={<AppLayout />}>
          <Route index element={<Navigate to="/dashboard" replace />} />
          <Route path="/dashboard" element={<Dashboard />} />
          <Route path="/projetos" element={<Projects />} />
          <Route path="/materiais" element={<Materials />} />
          <Route path="/configuracoes" element={<Settings />} />
          <Route path="*" element={<NotFound />} />
        </Route>
      </Route>
    </Routes>
  )
}

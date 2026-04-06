import { useMemo, useState } from 'react'
import axios from 'axios'
import { Link, Navigate, Route, Routes } from 'react-router-dom'

const api = axios.create({
  baseURL: '/api',
})

function App() {
  const [auth, setAuth] = useState({ token: '', user: null })
  const authHeaders = useMemo(
    () => (auth.token ? { Authorization: `Bearer ${auth.token}` } : {}),
    [auth.token],
  )

  const login = async (email, password) => {
    const { data } = await api.post('/login', { email, password })
    setAuth({ token: data.token, user: data.user })
  }

  return (
    <div className="min-h-screen bg-slate-50 text-slate-900">
      <nav className="border-b bg-white p-4">
        <div className="mx-auto flex max-w-6xl items-center justify-between">
          <Link to="/" className="text-xl font-bold">CAAM</Link>
          <div className="flex gap-4 text-sm">
            <Link to="/about">About</Link>
            <Link to="/pricing">Pricing</Link>
            <Link to="/jobs">Jobs</Link>
            {!auth.user ? <Link to="/login">Login</Link> : <Link to="/dashboard">Dashboard</Link>}
          </div>
        </div>
      </nav>

      <main className="mx-auto max-w-6xl p-6">
        <Routes>
          <Route path="/" element={<Landing />} />
          <Route path="/about" element={<SimplePage title="About CAAM" />} />
          <Route path="/pricing" element={<SimplePage title="One-time Fee: Rs 500" />} />
          <Route path="/jobs" element={<JobsPreview />} />
          <Route path="/login" element={<LoginPage login={login} />} />
          <Route
            path="/dashboard"
            element={
              auth.user ? (
                <Dashboard auth={auth} authHeaders={authHeaders} />
              ) : (
                <Navigate to="/login" replace />
              )
            }
          />
        </Routes>
      </main>
    </div>
  )
}

function Landing() {
  return (
    <section className="space-y-4 rounded-xl bg-white p-8 shadow-sm">
      <h1 className="text-3xl font-bold">CAAM - Premium Job Portal for Nepal</h1>
      <p>Pay once (Rs 500 via eSewa test gateway) and unlock real jobs and applications.</p>
      <Link to="/pricing" className="inline-block rounded bg-blue-600 px-4 py-2 text-white">Pay Rs 500 to Access Jobs</Link>
    </section>
  )
}

function SimplePage({ title }) {
  return <section className="rounded-xl bg-white p-8 shadow-sm"><h2 className="text-2xl font-semibold">{title}</h2></section>
}

function JobsPreview() {
  return <section className="rounded-xl bg-white p-8 shadow-sm">Limited previews only for unpaid/public users.</section>
}

function LoginPage({ login }) {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')

  const submit = async (e) => {
    e.preventDefault()
    setError('')
    try {
      await login(email, password)
    } catch (err) {
      setError(err?.response?.data?.message || 'Login failed')
    }
  }

  return (
    <form onSubmit={submit} className="mx-auto max-w-md space-y-3 rounded-xl bg-white p-6 shadow-sm">
      <h2 className="text-xl font-semibold">Login</h2>
      {error && <p className="text-sm text-red-600">{error}</p>}
      <input value={email} onChange={(e) => setEmail(e.target.value)} className="w-full rounded border p-2" placeholder="Email" />
      <input value={password} onChange={(e) => setPassword(e.target.value)} type="password" className="w-full rounded border p-2" placeholder="Password" />
      <button className="rounded bg-slate-900 px-4 py-2 text-white">Sign in</button>
    </form>
  )
}

function Dashboard({ auth, authHeaders }) {
  if (auth.user.role === 'admin') return <AdminDashboard authHeaders={authHeaders} />
  if (auth.user.role === 'company') return <CompanyDashboard />
  if (!auth.user.is_paid) return <Paywall authHeaders={authHeaders} />
  return <JobSeekerDashboard />
}

function Paywall({ authHeaders }) {
  const [tx, setTx] = useState('')

  const initiatePayment = async () => {
    const { data } = await api.post('/payment/initiate-esewa', { amount: 500 }, { headers: authHeaders })
    setTx(data.transaction_id)
  }

  return (
    <section className="space-y-3 rounded-xl bg-white p-8 shadow-sm">
      <h2 className="text-2xl font-semibold">Payment Required</h2>
      <p>Your account is limited. Pay Rs 500 with eSewa test API.</p>
      <button onClick={initiatePayment} className="rounded bg-green-600 px-4 py-2 text-white">Initiate eSewa Test Payment</button>
      {tx && <p className="text-sm">Transaction: {tx} (verify from API with test status)</p>}
    </section>
  )
}

function JobSeekerDashboard() {
  return <section className="rounded-xl bg-white p-8 shadow-sm">Job seeker dashboard: listings, apply, saved jobs, applications.</section>
}

function CompanyDashboard() {
  return <section className="rounded-xl bg-white p-8 shadow-sm">Company dashboard: company profile, post jobs, manage applicants.</section>
}

function AdminDashboard({ authHeaders }) {
  const [stats, setStats] = useState(null)

  const load = async () => {
    const { data } = await api.get('/admin/analytics', { headers: authHeaders })
    setStats(data)
  }

  return (
    <section className="space-y-3 rounded-xl bg-white p-8 shadow-sm">
      <h2 className="text-2xl font-semibold">Admin Dashboard</h2>
      <button onClick={load} className="rounded bg-indigo-600 px-4 py-2 text-white">Load Analytics</button>
      {stats && <pre className="overflow-auto rounded bg-slate-100 p-3 text-sm">{JSON.stringify(stats, null, 2)}</pre>}
    </section>
  )
}

export default App

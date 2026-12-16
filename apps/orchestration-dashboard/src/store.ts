import { configureStore, createAsyncThunk, createSlice } from '@reduxjs/toolkit'

const PIM_API = import.meta.env.VITE_PIM_API_URL || 'http://127.0.0.1:8080'
const DAM_API = import.meta.env.VITE_DAM_API_URL || 'http://127.0.0.1:8090'

export const loadOverview = createAsyncThunk('dash/load', async () => {
  const [products, jobs, events, damHealth, damCatalog] = await Promise.all([
    fetch(`${PIM_API}/api/products`).then((r) => r.json()),
    fetch(`${PIM_API}/api/enrichment/jobs`).then((r) => r.json()),
    fetch(`${PIM_API}/api/events`).then((r) => r.json()),
    fetch(`${DAM_API}/health`).then((r) => r.json()),
    fetch(`${DAM_API}/catalog/search`).then((r) => r.json()),
  ])
  return { products, jobs, events, damHealth, damCatalog }
})

export const triggerEnrichment = createAsyncThunk('dash/enrich', async (productIds: number[]) => {
  const res = await fetch(`${PIM_API}/api/enrichment/bulk`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      productIds,
      values: [{ attribute: 'description', data: 'Synced from orchestration dashboard', locale: 'en_US', scope: 'ecommerce' }],
    }),
  })
  if (!res.ok) throw new Error('enrichment failed')
  return res.json()
})

export const dispatchEvents = createAsyncThunk('dash/dispatch', async () => {
  const res = await fetch(`${PIM_API}/api/events/dispatch?force=1`, { method: 'POST' })
  if (!res.ok) throw new Error('dispatch failed')
  return res.json()
})

const slice = createSlice({
  name: 'dash',
  initialState: {
    loading: false,
    products: [] as Array<{ id: number; sku: string; name: string; status: string }>,
    jobs: [] as Array<{ id: number; status: string; productIds: number[] }>,
    events: [] as Array<{ id: number; type: string; status: string }>,
    damHealth: null as null | Record<string, unknown>,
    damCatalog: { total: 0, items: [] as Array<{ id: string; filename: string; tags: string[]; status: string }> },
    message: '',
  },
  reducers: {},
  extraReducers: (builder) => {
    builder
      .addCase(loadOverview.pending, (state) => {
        state.loading = true
      })
      .addCase(loadOverview.fulfilled, (state, action) => {
        state.loading = false
        state.products = action.payload.products
        state.jobs = action.payload.jobs
        state.events = action.payload.events
        state.damHealth = action.payload.damHealth
        state.damCatalog = action.payload.damCatalog
      })
      .addCase(loadOverview.rejected, (state) => {
        state.loading = false
        state.message = 'Failed to load APIs — start mini-pim-api and dam-service'
      })
      .addCase(triggerEnrichment.fulfilled, (state) => {
        state.message = 'Enrichment job triggered'
      })
      .addCase(dispatchEvents.fulfilled, (state) => {
        state.message = 'Outbox events dispatched to DAM webhook'
      })
  },
})

export const store = configureStore({
  reducer: { dash: slice.reducer },
})

export type RootState = ReturnType<typeof store.getState>
export type AppDispatch = typeof store.dispatch

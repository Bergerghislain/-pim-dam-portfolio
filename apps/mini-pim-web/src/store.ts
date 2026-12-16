import { configureStore, createAsyncThunk, createSlice } from '@reduxjs/toolkit'

const API = import.meta.env.VITE_PIM_API_URL || 'http://127.0.0.1:8080'

export type Product = {
  id: number
  sku: string
  name: string
  family: string
  status: string
  values?: Array<{
    id: number
    data: string
    locale?: string | null
    scope?: string | null
    attribute?: { code: string; label: string }
  }>
  variants?: Array<{ id: number; sku: string; axes: Record<string, string> }>
}

export const fetchProducts = createAsyncThunk('pim/fetchProducts', async () => {
  const res = await fetch(`${API}/api/products`)
  if (!res.ok) throw new Error('Failed to load products')
  return (await res.json()) as Product[]
})

export const enrichProducts = createAsyncThunk(
  'pim/enrich',
  async (payload: { productIds: number[]; values: Array<{ attribute: string; data: string; locale?: string; scope?: string }> }) => {
    const res = await fetch(`${API}/api/enrichment/bulk`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    })
    if (!res.ok) throw new Error('Enrichment failed')
    return res.json()
  },
)

const slice = createSlice({
  name: 'pim',
  initialState: {
    products: [] as Product[],
    selectedIds: [] as number[],
    status: 'idle' as 'idle' | 'loading' | 'ready' | 'error',
    message: '',
  },
  reducers: {
    toggleSelected(state, action: { payload: number }) {
      const id = action.payload
      if (state.selectedIds.includes(id)) {
        state.selectedIds = state.selectedIds.filter((x) => x !== id)
      } else {
        state.selectedIds.push(id)
      }
    },
  },
  extraReducers: (builder) => {
    builder
      .addCase(fetchProducts.pending, (state) => {
        state.status = 'loading'
      })
      .addCase(fetchProducts.fulfilled, (state, action) => {
        state.status = 'ready'
        state.products = action.payload
      })
      .addCase(fetchProducts.rejected, (state) => {
        state.status = 'error'
        state.message = 'Unable to reach Mini-PIM API'
      })
      .addCase(enrichProducts.fulfilled, (state) => {
        state.message = 'Bulk enrichment completed'
      })
  },
})

export const { toggleSelected } = slice.actions

export const store = configureStore({
  reducer: { pim: slice.reducer },
})

export type RootState = ReturnType<typeof store.getState>
export type AppDispatch = typeof store.dispatch

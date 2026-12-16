import { useEffect, useState } from 'react'
import { useDispatch, useSelector } from 'react-redux'
import type { AppDispatch, RootState } from './store'
import { enrichProducts, fetchProducts, toggleSelected } from './store'
import './App.css'

function App() {
  const dispatch = useDispatch<AppDispatch>()
  const { products, selectedIds, status, message } = useSelector((s: RootState) => s.pim)
  const [enrichText, setEnrichText] = useState('Premium outdoor quality. Ready for e-commerce channels.')

  useEffect(() => {
    dispatch(fetchProducts())
  }, [dispatch])

  const onEnrich = async () => {
    if (!selectedIds.length) return
    await dispatch(
      enrichProducts({
        productIds: selectedIds,
        values: [
          { attribute: 'description', data: enrichText, locale: 'en_US', scope: 'ecommerce' },
          { attribute: 'care_instructions', data: 'Follow label instructions', locale: 'en_US', scope: 'ecommerce' },
        ],
      }),
    )
    dispatch(fetchProducts())
  }

  return (
    <div className="page">
      <header>
        <p className="eyebrow">Mini-PIM Prototype</p>
        <h1>Product modeling & bulk enrichment</h1>
        <p className="sub">
          Symfony API · React/TypeScript/Redux · attributes, variants, enrichment workflows, outbox events
        </p>
      </header>

      <section className="toolbar">
        <button onClick={() => dispatch(fetchProducts())}>Refresh</button>
        <button disabled={!selectedIds.length} onClick={onEnrich}>
          Bulk enrich ({selectedIds.length})
        </button>
        <input
          value={enrichText}
          onChange={(e) => setEnrichText(e.target.value)}
          placeholder="Enrichment text"
        />
        <span className="status">{status}{message ? ` — ${message}` : ''}</span>
      </section>

      {status === 'error' && (
        <p className="error">API unreachable. Start Mini-PIM on :8080 then refresh.</p>
      )}

      {status === 'ready' && products.length === 0 && (
        <p className="empty">No products yet. Load fixtures with <code>make demo-seed</code>.</p>
      )}

      <section className="grid">
        {products.map((p) => (
          <article key={p.id} className={selectedIds.includes(p.id) ? 'card selected' : 'card'}>
            <label className="row">
              <input
                type="checkbox"
                checked={selectedIds.includes(p.id)}
                onChange={() => dispatch(toggleSelected(p.id))}
              />
              <strong>{p.name}</strong>
            </label>
            <p>
              <code>{p.sku}</code> · {p.family} · <em>{p.status}</em>
            </p>
            <div className="meta">
              <h4>Values</h4>
              <ul>
                {(p.values || []).length === 0 && <li>No values</li>}
                {(p.values || []).map((v) => (
                  <li key={v.id}>
                    <strong>{v.attribute?.code}</strong>
                    {v.locale ? ` [${v.locale}]` : ''}
                    {v.scope ? ` @{v.scope}` : ''}: {v.data}
                  </li>
                ))}
              </ul>
              <h4>Variants</h4>
              <ul>
                {(p.variants || []).length === 0 && <li>No variants</li>}
                {(p.variants || []).map((v) => (
                  <li key={v.id}>
                    {v.sku} — {JSON.stringify(v.axes)}
                  </li>
                ))}
              </ul>
            </div>
          </article>
        ))}
      </section>
    </div>
  )
}

export default App

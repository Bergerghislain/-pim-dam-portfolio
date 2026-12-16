import { useEffect } from 'react'
import { useDispatch, useSelector } from 'react-redux'
import type { AppDispatch, RootState } from './store'
import { dispatchEvents, loadOverview, triggerEnrichment } from './store'
import './App.css'

function App() {
  const dispatch = useDispatch<AppDispatch>()
  const state = useSelector((s: RootState) => s.dash)

  useEffect(() => {
    dispatch(loadOverview())
  }, [dispatch])

  return (
    <div className="page">
      <header>
        <p className="eyebrow">Data Orchestration Dashboard</p>
        <h1>Imports, enrichment jobs & event sync</h1>
        <p className="sub">Consumes Mini-PIM + DAM APIs · React / Redux / TypeScript</p>
      </header>

      <section className="actions">
        <button onClick={() => dispatch(loadOverview())}>Refresh</button>
        <button
          onClick={() =>
            dispatch(triggerEnrichment(state.products.slice(0, 2).map((p) => p.id))).then(() =>
              dispatch(loadOverview()),
            )
          }
        >
          Trigger enrichment job
        </button>
        <button
          onClick={() => dispatch(dispatchEvents()).then(() => dispatch(loadOverview()))}
        >
          Dispatch outbox → DAM webhook
        </button>
        <span>{state.loading ? 'Loading…' : state.message}</span>
      </section>

      <section className="panels">
        <article>
          <h3>Products ({state.products.length})</h3>
          <ul>
            {state.products.map((p) => (
              <li key={p.id}>
                <code>{p.sku}</code> {p.name} <em>{p.status}</em>
              </li>
            ))}
          </ul>
        </article>

        <article>
          <h3>Enrichment jobs ({state.jobs.length})</h3>
          <ul>
            {state.jobs.map((j) => (
              <li key={j.id}>
                #{j.id} — {j.status} — products [{j.productIds.join(', ')}]
              </li>
            ))}
          </ul>
        </article>

        <article>
          <h3>Outbox events ({state.events.length})</h3>
          <ul>
            {state.events.map((e) => (
              <li key={e.id}>
                #{e.id} {e.type} <em>{e.status}</em>
              </li>
            ))}
          </ul>
        </article>

        <article>
          <h3>DAM catalog ({state.damCatalog.total})</h3>
          <p className="muted">Health: {JSON.stringify(state.damHealth)}</p>
          <ul>
            {state.damCatalog.items.map((a) => (
              <li key={a.id}>
                {a.filename} — {a.status} — tags: {a.tags?.join(', ')}
              </li>
            ))}
          </ul>
        </article>
      </section>
    </div>
  )
}

export default App

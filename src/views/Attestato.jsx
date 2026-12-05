import { useState } from 'react'
import { useStore, update, bestStreak, studyDays, totalMinutes } from '../lib/store.js'
import { learnedCount } from '../lib/srs.js'
import { api } from '../lib/api.js'

export default function Attestato() {
  const st = useStore()
  const done = Object.values(st.lessons).filter(l => l.completedAt).length
  const [name, setName] = useState(st.settings.certName || '')
  const [msg, setMsg] = useState('')
  const [busy, setBusy] = useState(false)
  const cert = st.settings.cert

  const make = async e => {
    e.preventDefault(); setBusy(true); setMsg('')
    try {
      const r = await api('cert', { method: 'POST', body: { name, lessons: done, words: learnedCount(st), minutes: totalMinutes(st), days: studyDays(st), best: bestStreak(st), since: st.startedAt } })
      update(s => { s.settings.cert = r; s.settings.certName = name })
    } catch (er) { setMsg(er.message) }
    setBusy(false)
  }
  const share = async () => {
    const data = { title: 'Ho finito English Sprint', text: 'Ho completato English Sprint, il corso di inglese per il lavoro: 60 lezioni.', url: cert.verifica }
    try { if (navigator.share) await navigator.share(data); else { await navigator.clipboard.writeText(data.text + ' ' + data.url); setMsg('Testo copiato ✓') } } catch (e) { /* annullato */ }
  }

  return (
    <div>
      <div className="eyebrow">Traguardo</div>
      <h1>Attestato finale 🎓</h1>
      {cert ? (
        <section className="card">
          <h2>Il tuo attestato è pronto</h2>
          <p>Intestato a <b>{cert.name}</b>. Chiunque può verificarlo dal link, che porta una pagina con i dati del corso.</p>
          <div className="row">
            <a className="btn primary" href={cert.pdf} target="_blank" rel="noopener">Apri il PDF<span className="sr-only"> (si apre in una nuova scheda)</span></a>
            <a className="btn" href={cert.linkedin} target="_blank" rel="noopener">Aggiungi a LinkedIn<span className="sr-only"> (si apre in una nuova scheda)</span></a>
            <button className="btn" type="button" onClick={share}>Condividi</button>
          </div>
          <p className="small muted mt">Link di verifica: <a href={cert.verifica}>{cert.verifica}</a></p>
          {msg && <p role="status">{msg}</p>}
        </section>
      ) : done >= 60 ? (
        <section className="card">
          <h2>Hai finito tutte le 60 lezioni!</h2>
          <form onSubmit={make}>
            <label htmlFor="cert-name">Nome e cognome da scrivere sull'attestato</label>
            <input id="cert-name" required minLength={2} maxLength={60} autoComplete="name" value={name} onChange={e => setName(e.target.value)} />
            <p className="small muted">Il nome compare sul PDF e sulla pagina pubblica di verifica. Il resto (lezioni, parole, ore) viene dai tuoi progressi.</p>
            <div className="row"><button className="btn primary" disabled={busy}>{busy ? 'Preparo…' : 'Crea il mio attestato'}</button></div>
          </form>
          {msg && <p className="error mt" role="alert">{msg}</p>}
        </section>
      ) : (
        <section className="card">
          <h2>Come si ottiene</h2>
          <p>Finisci tutte le 60 lezioni: oggi ne hai completate <b>{done}</b>. Poi qui scrivi il tuo nome e ricevi un attestato in PDF.</p>
          <ul>
            <li>Ha un <b>link di verifica</b>, così chi lo riceve può controllare che sia vero.</li>
            <li>Con un clic lo aggiungi alla sezione «Licenze e certificazioni» di <b>LinkedIn</b>.</li>
            <li>È un attestato di frequenza e impegno, non una certificazione ufficiale di livello.</li>
          </ul>
          <a className="btn primary" href="#/">Torna alla lezione di oggi</a>
        </section>
      )}
    </div>
  )
}

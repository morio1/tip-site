import { useEffect, useState, type FormEvent } from 'react'
import { reviewApi } from './ReviewApi'

export type RequestKind = 'join' | 'partner' | 'sponsor' | 'invite' | 'volunteer' | 'contact'
export const review = import.meta.env.DEV && import.meta.env.MODE === 'review'
export const production = import.meta.env.MODE === 'ngo' || review
const labels: Record<RequestKind, [string, string]> = {
  join: ['Membership application', 'Why would you like to join TIP?'],
  partner: ['Partnership request', 'Describe your organisation and proposed collaboration'],
  sponsor: ['Sponsorship enquiry', 'Describe the project and proposed contribution'],
  invite: ['Project invitation', 'Include the event date, venue and requested participation'],
  volunteer: ['Volunteer application', 'Describe your skills, availability and interests'],
  contact: ['General enquiry', 'How can TIP help?'],
}
export async function api(path: string, body?: unknown, csrf?: string) {
  if (review) return reviewApi(path,body,csrf)
  const response = await fetch(`/api/${path}`, { credentials: 'same-origin', ...(body === undefined ? {} : { method: 'POST', body: JSON.stringify(body), headers: { 'Content-Type': 'application/json', ...(csrf ? { 'X-CSRF-Token': csrf } : {}) } }) })
  const result = await response.json().catch(() => ({ error: 'Service unavailable. Please try later.' }))
  if (!response.ok) throw new Error(result.error || 'Request failed.')
  return result
}
export function ProductionForm({ kind, close, projects }: {kind: RequestKind | 'donate', close: () => void, projects: string[]}) {
  const [busy,setBusy] = useState(false), [error,setError] = useState(''), [result,setResult] = useState<any>(null), [bank,setBank] = useState(false)
  useEffect(() => { if(kind==='donate') api('donations.php').then(x=>setBank(x.bank_available)).catch(()=>setError('Payment availability could not be checked.')); }, [kind])
  useEffect(() => { const escape=(e:KeyboardEvent)=>{if(e.key==='Escape')close()}; document.addEventListener('keydown',escape);return()=>document.removeEventListener('keydown',escape) },[close])
  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();setBusy(true);setError('');
    const values=Object.fromEntries(new FormData(e.currentTarget));
    try { setResult(await api(kind==='donate'?'donations.php':'requests.php',{...values,kind,consent:values.consent==='on'})) } catch(e) {setError(e instanceof Error?e.message:'Submit failed.')} finally {setBusy(false)}
  }
  return <div className="tip-form-overlay" onClick={close}><section className="tip-form-panel" role="dialog" aria-modal="true" aria-labelledby="tip-form-title" onClick={e=>e.stopPropagation()}>
    <button className="tip-close" onClick={close} aria-label="Close">×</button>
    <h2 id="tip-form-title">{kind==='donate'?'Support TIP':labels[kind][0]}</h2>
    {review&&<p role="note" style={{background:'#fff2ce',padding:'0.75rem'}}>LOCAL SIMULATION — enter fictional details only. Do not transfer money.</p>}
    {result?<div role="status"><p>Reference: <strong>{result.reference}</strong></p>{result.bank?<><p>Bank: {result.bank.name}</p><p>Account: {result.bank.account_name} — {result.bank.account_number}</p><p>Use your reference when transferring funds. The donation is pending until finance verifies the transfer.</p></>:<p>Thank you. Your request has been received and is awaiting review.</p>}<button onClick={close}>Close</button></div>:<form onSubmit={submit}>
      {kind==='donate'?<><p>Donations are accepted only through verified NGO payment accounts. M-Pesa will be enabled after onboarding.</p>{!bank&&<p role="status">Online donations are not available yet.</p>}<label>Project<select name="project"><option>General donation</option>{projects.map(p=><option key={p}>{p}</option>)}</select></label><label>Amount (KES)<input required name="amount" type="number" min="1" max="99999999" step="0.01" /></label><label>Donor name (optional)<input name="donor_name" maxLength={120}/></label><label>Email for follow-up (optional)<input name="donor_email" type="email" maxLength={254}/></label><label>Payment method<select name="method"><option value="bank">Bank transfer {bank?'':'(unavailable)'}</option></select></label></>:<><label>Full name<input name="full_name" required maxLength={120} autoComplete="name"/></label><label>Email<input name="email" type="email" required maxLength={254} autoComplete="email"/></label><label>Phone (optional)<input name="phone" type="tel" maxLength={30} autoComplete="tel"/></label><label>Organisation (optional)<input name="organisation" maxLength={180}/></label><label>Subject<input required name="subject" maxLength={180}/></label><label>{labels[kind][1]}<textarea name="message" required maxLength={4000} rows={4}/></label><label className="tip-honeypot" aria-hidden="true">Website<input name="website" tabIndex={-1} autoComplete="off"/></label></>}
      <label className="tip-consent"><input type="checkbox" name="consent" required/> I agree that TIP may use the information I submit to process this request or donation and follow up. Do not submit sensitive personal information.</label>
      {error&&<p role="alert">{error}</p>}<button disabled={busy||(kind==='donate'&&!bank)}>{busy?'Please wait…':kind==='donate'?'Create donation reference':'Submit request'}</button>
    </form>}
  </section></div>
}

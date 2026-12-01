// Local review only. Never used by the NGO production build.
const KEY='tip-local-review-v1'
const personnel=[{id:1,name:'Demo Administrator',role:'admin'},{id:2,name:'Demo Programme Officer',role:'programme'},{id:3,name:'Demo Finance Officer',role:'finance'}]
const now=()=>new Date().toISOString()
const ref=(prefix:string)=>prefix+'-DEMO-'+crypto.randomUUID().slice(0,8).toUpperCase()
type ReviewState={requests:any[];donations:any[];audit:any[];notes:Record<string,any[]>}
function state():ReviewState {
  const saved=localStorage.getItem(KEY);if(saved) return JSON.parse(saved)
  const initial={requests:[{id:1,reference:'REQ-DEMO-001',kind:'join',full_name:'Sample Applicant',email:'applicant@example.invalid',phone:'',organisation:'Sample community group',subject:'Membership application',message:'Interested in volunteering for green community projects.',status:'new',assigned_to:null,follow_up_at:'',created_at:now()},{id:2,reference:'REQ-DEMO-002',kind:'partner',full_name:'Sample Partner',email:'partner@example.invalid',phone:'',organisation:'Example Organisation',subject:'Community partnership',message:'Explore a joint environmental education programme.',status:'review',assigned_to:2,assigned_name:'Demo Programme Officer',follow_up_at:'',created_at:now()}],donations:[{id:1,reference:'DON-DEMO-001',project:'General donation',amount_kes:'1500.00',method:'bank',status:'pending',donor_name:'Sample Donor',donor_email:'donor@example.invalid',created_at:now()}],audit:[],notes:{}}
  localStorage.setItem(KEY,JSON.stringify(initial));return initial
}
function save(s:ReviewState){localStorage.setItem(KEY,JSON.stringify(s))}
export function resetReview(){localStorage.removeItem(KEY);sessionStorage.removeItem('tip-review-session')}
export async function reviewApi(path:string,body?:unknown,csrf?:string):Promise<any>{
  const url=new URL(path,'http://review.invalid/'),action=url.searchParams.get('action'),data=(body||{}) as Record<string,any>,s=state()
  if(url.pathname==='/requests.php' && body){if(data.consent!==true||!data.full_name||!data.email||!data.subject||!data.message||data.website)throw Error('Please complete all required fields.');const reference=ref('REQ');s.requests.unshift({...data,id:Date.now(),reference,status:'new',assigned_to:null,follow_up_at:'',created_at:now()});save(s);return {reference,status:'new'}}
  if(url.pathname==='/donations.php'){
    if(!body)return {bank_available:true,mpesa_available:false}
    if(data.consent!==true||data.method!=='bank'||!Number.isFinite(Number(data.amount))||Number(data.amount)<1)throw Error('Enter an amount and accept the notice.')
    const reference=ref('DON');s.donations.unshift({...data,id:Date.now(),reference,amount_kes:Number(data.amount).toFixed(2),status:'pending',created_at:now()});save(s);return {reference,status:'pending',bank:{name:'DEMO BANK — not a real bank',account_name:'TIP REVIEW ONLY',account_number:'DO NOT TRANSFER MONEY'}}
  }
  if(url.pathname!=='/admin.php')throw Error('Unknown review action.')
  if(action==='login'){sessionStorage.setItem('tip-review-session','yes');return {staff:personnel[0],csrf:'review-only'}}
  if(sessionStorage.getItem('tip-review-session')!=='yes')throw Error('Sign in required.')
  if(action==='session')return {staff:personnel[0],csrf:'review-only'}
  if(action==='logout'){sessionStorage.removeItem('tip-review-session');return {ok:true}}
  if(action==='requests')return {requests:s.requests,staff:personnel}
  if(action==='donations')return {donations:s.donations}
  if(action==='audit')return {audit:s.audit}
  if(action==='notes')return {notes:s.notes[url.searchParams.get('reference')||'']||[]}
  if(!body||csrf!=='review-only')throw Error('Review session required.')
  if(action==='update_request'){const row=s.requests.find(r=>r.reference===data.reference);if(!row)throw Error('Request not found.');const before=row.status;Object.assign(row,{status:data.status,assigned_to:data.assigned_to,assigned_name:personnel.find(p=>p.id===data.assigned_to)?.name,follow_up_at:data.follow_up_at});if(data.note)(s.notes[row.reference]??=[]).unshift({note:data.note,name:personnel[0].name,created_at:now()});s.audit.unshift({id:Date.now(),action:'request.updated',object_ref:row.reference,name:personnel[0].name,detail:`${before} → ${row.status}`,created_at:now()});save(s);return {ok:true}}
  if(action==='verify_bank'){const row=s.donations.find(r=>r.reference===data.reference);if(!row||row.status!=='pending'||Number(row.amount_kes)!==Number(data.amount))throw Error('Enter the matching test amount.');if(!data.bank_reference||s.donations.some(r=>r.bank_reference===data.bank_reference))throw Error('Enter a unique test reference.');Object.assign(row,{status:'confirmed',bank_reference:data.bank_reference,verified_at:now()});s.audit.unshift({id:Date.now(),action:'donation.demo_verified',object_ref:row.reference,name:personnel[0].name,detail:'Simulated verification — no money moved.',created_at:now()});save(s);return {ok:true}}
  throw Error('Unknown review action.')
}

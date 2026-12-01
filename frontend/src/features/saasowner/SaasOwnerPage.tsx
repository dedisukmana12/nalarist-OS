import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Building2, FileText, HeartHandshake, Landmark, LifeBuoy, LockKeyhole, ShieldCheck, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input, Select, Textarea } from '../../components/ui/ui'

type Role='owner'|'accounting'|'staff_ops'
interface Actor {id:number;role:Role;nama:string}
interface Bootstrap {actor:Actor;overview:{tenant_counts:{total:number;active:number;grace_warning:number;soft_readonly:number};churn_risk:Array<{kode_tenant:string;nama_sekolah:string;last_activity:string|null}>;sop:Array<{sop_code:string;title:string;checklist_json:string}>}}
interface TenantOptions {packages:Array<{id:number;nama:string;harga_bulanan:number}>;base_domain:string;wildcard_tls_ready:boolean}

export default function SaasOwnerPage(){
  const qc=useQueryClient()
  const [logged,setLogged]=useState(false)
  const [username,setUsername]=useState('')
  const [password,setPassword]=useState('')
  const [loginError,setLoginError]=useState('')
  const [tab,setTab]=useState('ringkasan')
  const boot=useQuery({queryKey:['saasowner-bootstrap'],queryFn:async()=> (await apiFetch<Bootstrap>('/saasowner/bootstrap',{redirectOnUnauthorized:false})).data,enabled:logged,retry:false})
  const login=useMutation({mutationFn:()=>apiFetch<{actor:Actor}>('/saasowner/login',{method:'POST',body:{username,password},redirectOnUnauthorized:false}),onSuccess:(r)=>{setLoginError('');setLogged(true);qc.invalidateQueries({queryKey:['saasowner-bootstrap']})},onError:(err)=>{setLoginError((err as Error).message)}})
  useEffect(()=>{if(!logged){void apiFetch<Bootstrap>('/saasowner/bootstrap',{redirectOnUnauthorized:false}).then(()=>setLogged(true)).catch(()=>{})}},[logged])
  if(!logged){
    return <main className="min-h-screen bg-slate-950 p-4 text-slate-100"><div className="mx-auto mt-[12vh] max-w-md"><div className="mb-8 text-center"><div className="text-2xl font-black text-teal-nos">Nalarist OS</div><div className="text-xs text-slate-400 mt-1">Platform SaaS Manajemen Sekolah</div></div><Card className="bg-slate-900 p-6"><div className="mb-5 flex items-center gap-3"><ShieldCheck className="text-teal-400"/><div><div className="text-lg font-extrabold">SaaS Cockpit</div><div className="text-xs text-slate-400">Kantor Pusat • 3 Role Internal</div></div></div><div className="space-y-3"><Input value={username} onChange={(e)=>setUsername(e.target.value)} placeholder="Username internal" className="bg-slate-950"/><Input type="password" value={password} onChange={(e)=>setPassword(e.target.value)} placeholder="Password" className="bg-slate-950"/>{loginError&&<div className="rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-sm text-red-300">{loginError}</div>}{login.error&&<div className="rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-sm text-red-300">{(login.error as Error).message}</div>}<Button className="w-full" disabled={login.isPending||!username||!password} onClick={()=>login.mutate()}><LockKeyhole size={14}/> Masuk Cockpit</Button></div></Card><div className="mt-6 text-center text-xs text-slate-400"><p>Demo sekolah: <a href="https://demo.nos.mabojongjati.duckdns.org/auth" className="text-teal-nos font-semibold hover:underline">demo.nos.mabojongjati.duckdns.org</a></p><p className="mt-2"><a href="https://nalarist-os.duckdns.org/app/public/landing" className="text-teal-nos hover:underline">Kembali ke Landing Page</a></p></div></div></main>
  }
  if(boot.isLoading)return <div className="p-8 text-sm text-slate-400">Memuat cockpit SaaS…</div>
  if(boot.error||!boot.data)return <div className="p-8 text-sm text-red-500">{(boot.error as Error|null)?.message||'Sesi tidak tersedia.'}</div>
  const actor=boot.data.actor
  const canAccounting=actor.role==='owner'||actor.role==='accounting'
  const canOps=actor.role==='owner'||actor.role==='staff_ops'
  const tabs=[
    {id:'ringkasan',label:'Ringkasan',icon:<Building2 size={14}/>,allowed:true},
    {id:'tenant',label:'Onboarding Tenant',icon:<Building2 size={14}/>,allowed:actor.role==='owner'},
    {id:'crm',label:'CRM & Funneling',icon:<Users size={14}/>,allowed:canOps||actor.role==='accounting'},
    {id:'helpdesk',label:'Helpdesk SLA',icon:<LifeBuoy size={14}/>,allowed:canOps},
    {id:'mitra',label:'Mitra & Komisi',icon:<HeartHandshake size={14}/>,allowed:canAccounting||canOps},
    {id:'keuangan',label:'Keuangan & Kasbon',icon:<Landmark size={14}/>,allowed:canAccounting||actor.role==='staff_ops'},
    {id:'legal',label:'Dokumen Legal',icon:<FileText size={14}/>,allowed:canAccounting||actor.role==='owner'},
    {id:'teknis',label:'Cockpit Teknis',icon:<ShieldCheck size={14}/>,allowed:actor.role==='owner'},
  ]
  return (
    <main className="min-h-screen bg-slate-950 p-4 text-slate-100">
      <div className="mx-auto max-w-7xl space-y-5">
        <header className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-800 bg-slate-900 p-4">
          <div><div className="text-xl font-extrabold"><span className="text-teal-nos">Nalarist</span> OS Cockpit</div><div className="text-xs text-slate-400">SaaS Backoffice • {actor.nama} • {actor.role}</div></div>
          <Badge tone={actor.role==='owner'?'danger':actor.role==='accounting'?'info':'neutral'}>{actor.role}</Badge>
        </header>
    <div className="flex flex-wrap gap-2">{tabs.filter(t=>t.allowed).map(t=><Button key={t.id} size="sm" variant={tab===t.id?'primary':'outline'} onClick={()=>setTab(t.id)}>{t.icon}{t.label}</Button>)}</div>
    {tab==='ringkasan'&&<Ringkasan data={boot.data.overview}/>}
    {tab==='tenant'&&actor.role==='owner'&&<TenantPanel/>}
    {tab==='crm'&&<CrmPanel/>}
    {tab==='helpdesk'&&<HelpdeskPanel/>}
    {tab==='mitra'&&<MitraPanel canAccounting={canAccounting}/>}
    {tab==='keuangan'&&<KeuanganPanel role={actor.role}/>}
    {tab==='legal'&&<LegalPanel/>}
    {tab==='teknis'&&actor.role==='owner'&&<TeknisPanel/>}
      </div>
    </main>
  )
}

function TenantPanel(){
  const qc=useQueryClient()
  const [school,setSchool]=useState('')
  const [code,setCode]=useState('')
  const [subdomain,setSubdomain]=useState('')
  const [adminUsername,setAdminUsername]=useState('')
  const [adminPassword,setAdminPassword]=useState('')
  const [packageId,setPackageId]=useState('')
  const options=useQuery({queryKey:['saasowner-tenant-options'],queryFn:async()=> (await apiFetch<TenantOptions>('/saasowner/tenant/options')).data})
  const provision=useMutation({
    mutationFn:()=>apiFetch<{tenant_id:number;domain:string;db_name:string;ssl_status:string}>('/saasowner/tenant/provision',{method:'POST',body:{nama_sekolah:school,kode_tenant:code,subdomain,admin_username:adminUsername,admin_password:adminPassword,package_id:Number(packageId)}}),
    onSuccess:()=>{setAdminPassword('');void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})},
  })
  const baseDomain=options.data?.base_domain??''
  return <div className="grid gap-4 lg:grid-cols-[420px_1fr]">
    <Card className="border-slate-800 bg-slate-900 p-4">
      <CardHeader>Provision Sekolah Baru</CardHeader>
      <p className="mt-2 text-xs leading-5 text-slate-400">Membuat database tenant terisolasi, menyalin skema dari template, menyiapkan akun admin, lalu mendaftarkan subdomain. Saat ini hanya mendukung subdomain platform; custom domain memerlukan verifikasi DNS terpisah.</p>
      {!options.data?.wildcard_tls_ready&&<div className="mt-3 rounded-lg border border-amber-700 bg-amber-950 p-3 text-sm text-amber-200">Provisioning dikunci sampai wildcard DNS dan TLS diverifikasi. Konfigurasi domain saat ini: {baseDomain||'belum diatur'}.</div>}
      <div className="mt-4 space-y-3">
        <Input value={school} onChange={e=>setSchool(e.target.value)} maxLength={160} placeholder="Nama sekolah"/>
        <Input value={code} onChange={e=>setCode(e.target.value.toLowerCase().replace(/[^a-z0-9_]/g,''))} maxLength={40} placeholder="Kode tenant, contoh: sman1cijati"/>
        <div><Input value={subdomain} onChange={e=>setSubdomain(e.target.value.toLowerCase())} placeholder="Subdomain, contoh: sman1cijati"/><div className="mt-1 text-xs text-slate-500">{subdomain||'subdomain'}.{baseDomain}</div></div>
        <Select value={packageId} onChange={e=>setPackageId(e.target.value)} disabled={options.isLoading||!options.data?.packages.length}>
          <option value="">Pilih paket</option>
          {(options.data?.packages??[]).map(p=><option key={p.id} value={p.id}>{p.nama} • Rp {p.harga_bulanan.toLocaleString('id-ID')}/bulan</option>)}
        </Select>
        <Input value={adminUsername} onChange={e=>setAdminUsername(e.target.value)} autoComplete="off" placeholder="Username admin sekolah"/>
        <Input type="password" value={adminPassword} onChange={e=>setAdminPassword(e.target.value)} autoComplete="new-password" minLength={12} placeholder="Password awal (minimal 12 karakter)"/>
        <p className="text-xs leading-5 text-amber-300">Tenant dibuat sebagai trial. Bagikan password melalui kanal terpisah dan minta admin menggantinya saat pertama masuk.</p>
        {options.error&&<div className="text-sm text-red-300">{(options.error as Error).message}</div>}
        {provision.error&&<div className="text-sm text-red-300">{(provision.error as Error).message}</div>}
        {provision.data&&<div className="rounded-lg border border-amber-700 bg-amber-950 p-3 text-sm text-amber-200">{provision.data.message}<div className="mt-1 font-mono text-xs">{provision.data.data.domain} • {provision.data.data.db_name} • TLS: {provision.data.data.ssl_status}</div></div>}
        <Button className="w-full" disabled={!options.data?.wildcard_tls_ready||provision.isPending||!school.trim()||!code||!subdomain||!packageId||!adminUsername||adminPassword.length<12||!baseDomain} onClick={()=>provision.mutate()}>{provision.isPending?'Menyiapkan tenant…':'Provision Tenant Trial'}</Button>
      </div>
    </Card>
    <Card className="border-slate-800 bg-slate-900 p-4">
      <CardHeader>Prasyarat & Batasan</CardHeader>
      <ul className="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-300">
        <li>DNS wildcard dan TLS wildcard untuk domain platform harus sudah aktif.</li>
        <li>Database service account harus punya hak membuat database dan tabel tenant.</li>
        <li>Tenant baru memakai skema database template yang dikonfigurasi untuk instalasi.</li>
        <li>Setelah provisioning, lakukan login uji, onboarding sekolah, dan verifikasi backup sebelum data nyata dimasukkan.</li>
        <li>Custom domain tidak diaktifkan otomatis karena kepemilikan DNS dan sertifikat belum diverifikasi oleh alur ini.</li>
      </ul>
    </Card>
  </div>
}

function Ringkasan({data}:{data:Bootstrap['overview']}){
  return (
    <div className="grid gap-4 lg:grid-cols-4">
      {Object.entries(data.tenant_counts).map(([k,v])=>(
        <Card key={k} className="border-slate-800 bg-slate-900 p-4"><div className="text-xs text-slate-400">{k.replace(/_/g,' ')}</div><div className="mt-1 text-2xl font-extrabold">{v}</div></Card>
      ))}
      <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-4">
        <CardHeader>Early-Warning Churn &gt;14 Hari</CardHeader>
        <div className="divide-y divide-slate-800">
          {data.churn_risk.map((r)=><div key={r.kode_tenant} className="py-2 text-sm">{r.nama_sekolah} • {r.kode_tenant} • {r.last_activity||'tidak ada aktivitas'}</div>)}
          {data.churn_risk.length===0&&<div className="py-3 text-xs text-slate-400">Tidak ada tenant berisiko terdeteksi.</div>}
        </div>
      </Card>
    </div>
  )
}

function CrmPanel(){
  const qc=useQueryClient()
  const leads=useQuery({
    queryKey:['saasowner-leads'],
    queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>('/saasowner/leads')).data.items,
  })
  const [nama,setNama]=useState('');const[jenjang,setJenjang]=useState('');const[pic,setPic]=useState('');const[wa,setWa]=useState('');
  const save=useMutation({mutationFn:()=>apiFetch('/saasowner/leads/save',{method:'POST',body:{nama_sekolah:nama,jenjang,nama_pic:pic,no_wa:wa,status:'lead_baru'}}),onSuccess:()=>{setNama('');setPic('');setWa('');void qc.invalidateQueries({queryKey:['saasowner-leads']})}})
  return (
    <div className="grid gap-4 lg:grid-cols-[380px_1fr]">
      <Card className="border-slate-800 bg-slate-900 p-4">
        <CardHeader>Prospek Sekolah Baru</CardHeader>
        <div className="mt-3 space-y-2">
          <Input value={nama} onChange={e=>setNama(e.target.value)} placeholder="Nama sekolah"/>
          <Select value={jenjang} onChange={e=>setJenjang(e.target.value)}>
            <option value="">Jenjang</option><option value="MI">MI</option><option value="SMP">SMP</option><option value="SMA">SMA/MA</option><option value="SMK">SMK</option>
          </Select>
          <Input value={pic} onChange={e=>setPic(e.target.value)} placeholder="Nama PIC"/>
          <Input value={wa} onChange={e=>setWa(e.target.value)} placeholder="WhatsApp"/>
          <Button disabled={!nama||save.isPending} onClick={()=>save.mutate()}>Tambah Lead</Button>
        </div>
      </Card>
      <Card className="border-slate-800 bg-slate-900 p-4">
        <CardHeader>Pipeline</CardHeader>
        <div className="mt-3 space-y-2">
          {(leads.data??[]).map((l)=>(
            <div key={String(l.id)} className="flex items-center justify-between rounded-lg border border-slate-800 p-3 text-sm">
              <span>{String(l.nama_sekolah||'-')} • {String(l.nama_pic||'-')}</span>
              <Badge tone="info">{String(l.status||'lead_baru')}</Badge>
            </div>
          ))}
        </div>
      </Card>
    </div>
  )
}

function HelpdeskPanel(){
  const qc=useQueryClient();const tickets=useQuery({queryKey:['saasowner-helpdesk'],queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>('/saasowner/helpdesk')).data.items})
  const [subject,setSubject]=useState('');const[level,setLevel]=useState('1')
  const create=useMutation({mutationFn:()=>apiFetch('/saasowner/helpdesk/save',{method:'POST',body:{subject,level:Number(level),priority:level==='3'?'critical':'normal'}}),onSuccess:()=>{setSubject('');void qc.invalidateQueries({queryKey:['saasowner-helpdesk']})}})
  return <div className="grid gap-4 lg:grid-cols-[360px_1fr]"><Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Tiket SLA Baru</CardHeader><div className="mt-3 space-y-2"><Input value={subject} onChange={e=>setSubject(e.target.value)} placeholder="Subjek masalah"/><Select value={level} onChange={e=>setLevel(e.target.value)}><option value="1">Level 1 &lt;1 jam</option><option value="2">Level 2 &lt;4 jam</option><option value="3">Level 3 &lt;15 menit</option></Select><Button disabled={!subject||create.isPending} onClick={()=>create.mutate()}>Buat Tiket</Button></div></Card><Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Antrian Tiket</CardHeader><div className="mt-3 space-y-2">{(tickets.data??[]).map(t=><div key={String(t.id)} className="flex justify-between rounded-lg border border-slate-800 p-3 text-sm"><span>{String(t.subject)}</span><Badge tone={Number(t.level)===3?'danger':'info'}>L{String(t.level)} • {String(t.status)}</Badge></div>)}</div></Card></div>
}

function MitraPanel({canAccounting}:{canAccounting:boolean}){
  const qc=useQueryClient();const partners=useQuery({queryKey:['saasowner-partners'],queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>('/saasowner/partners')).data.items})
  const commissions=useQuery({queryKey:['saasowner-commissions'],queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>('/saasowner/commissions')).data.items,enabled:canAccounting})
  const [nama,setNama]=useState('');const[code,setCode]=useState('');const[type,setType]=useState('implementator')
  const save=useMutation({mutationFn:()=>apiFetch('/saasowner/partners/save',{method:'POST',body:{nama,code,partner_type:type,setup_split_percent:65,recurring_percent:15}}),onSuccess:()=>{setNama('');setCode('');void qc.invalidateQueries({queryKey:['saasowner-partners']})}})
  return <div className="grid gap-4 lg:grid-cols-2"><Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Mitra Baru</CardHeader><div className="mt-3 space-y-2"><Input value={nama} onChange={e=>setNama(e.target.value)} placeholder="Nama mitra/asosiasi"/><Input value={code} onChange={e=>setCode(e.target.value)} placeholder="Kode referral"/><Select value={type} onChange={e=>setType(e.target.value)}><option value="referral">Referral</option><option value="implementator">Implementator</option><option value="association">Asosiasi</option></Select><Button disabled={!nama||!code||save.isPending} onClick={()=>save.mutate()}>Simpan Mitra</Button></div></Card><Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Komisi & Mitra</CardHeader><div className="mt-3 space-y-2">{(partners.data??[]).map(p=><div key={String(p.id)} className="rounded-lg border border-slate-800 p-3 text-sm">{String(p.nama)} • {String(p.code)} • {String(p.partner_type)}</div>)}</div>{canAccounting&&<div className="mt-4 space-y-2">{(commissions.data??[]).map(c=><div key={String(c.id)} className="rounded-lg bg-slate-950 p-2 text-xs">Rp {String(c.commission_amount)} • {String(c.status)}</div>)}</div>}</Card></div>
}

function KeuanganPanel({role}:{role:Role}){
  const [employee,setEmployee]=useState('');const[amount,setAmount]=useState('1500000');const[invoice,setInvoice]=useState('');const[journalResult,setJournalResult]=useState('')
  const travel=useMutation({mutationFn:()=>apiFetch('/saasowner/travel/request',{method:'POST',body:{employee_name:employee||'Internal',purpose:'Perjalanan dinas 3 hari',advance_amount:Number(amount)}}),onSuccess:r=>setJournalResult(r.message)})
  const receipt=useMutation({mutationFn:()=>apiFetch('/saasowner/receipt',{method:'POST',body:{invoice_id:Number(invoice),amount:Number(amount),payment_method:'bank'}}),onSuccess:r=>setJournalResult(r.message)})
  const reportPnl=useQuery({queryKey:['saasowner-pnl'],queryFn:async()=> (await apiFetch<Record<string,unknown>>('/saasowner/reports/profit-loss')).data,enabled:role==='owner'||role==='accounting'})
  const reportTax=useQuery({queryKey:['saasowner-tax'],queryFn:async()=> (await apiFetch<Record<string,unknown>>('/saasowner/reports/tax')).data,enabled:role==='owner'||role==='accounting'})
  return <div className="grid gap-4 lg:grid-cols-2"><Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Kasbon / LPJ Dinas</CardHeader><div className="mt-3 space-y-2"><Input value={employee} onChange={e=>setEmployee(e.target.value)} placeholder="Nama karyawan"/><Input type="number" value={amount} onChange={e=>setAmount(e.target.value)} placeholder="Uang muka"/><Button onClick={()=>travel.mutate()}>Ajukan Kasbon</Button>{role!=='staff_ops'&&<><Input value={invoice} onChange={e=>setInvoice(e.target.value)} placeholder="ID Invoice"/><Button variant="outline" onClick={()=>receipt.mutate()}>Pelunasan Invoice</Button></>}{journalResult&&<div className="text-xs text-emerald-400">{journalResult}</div>}</div></Card>{role!=='staff_ops'&&<Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Laba Rugi & Estimasi Pajak</CardHeader><div className="mt-3 space-y-2 text-sm"><div>Laba bersih: Rp {String(reportPnl.data?.net_profit??0)}</div><div>Estimasi pajak 0,5%: Rp {String(reportTax.data?.tax_amount??0)}</div><p className="text-xs text-amber-300">Angka pajak ini estimasi internal, bukan perhitungan untuk pelaporan resmi.</p></div></Card>}</div>
}

function LegalPanel(){
  const qc=useQueryClient();const docs=useQuery({queryKey:['saasowner-legal'],queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>('/saasowner/legal')).data.items})
  const [type,setType]=useState('pks_spk')
  const generate=useMutation({mutationFn:()=>apiFetch('/saasowner/legal/generate',{method:'POST',body:{doc_type:type,school_name:'Sekolah Mitra',partner_name:'Mitra NOS'}}),onSuccess:()=>void qc.invalidateQueries({queryKey:['saasowner-legal']})})
  return <Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Generator 5 Dokumen Legal</CardHeader><div className="mt-3 flex flex-wrap gap-2"><Select value={type} onChange={e=>setType(e.target.value)}><option value="pks_spk">PKS/SPK</option><option value="mou_moa">MoU/MoA Aliansi</option><option value="partner_agreement">Kontrak Mitra</option><option value="domain_sch_id">Kuasa .sch.id</option><option value="bast">BAST Pelatihan</option></Select><Button onClick={()=>generate.mutate()} disabled={generate.isPending}>Generate DOCX</Button></div><div className="mt-4 space-y-2">{(docs.data??[]).map(d=><div key={String(d.id)} className="flex items-center justify-between rounded-lg border border-slate-800 p-3 text-sm"><span>{String(d.title)}</span><Badge tone="info">{String(d.status)}</Badge></div>)}</div></Card>
}

function TeknisPanel(){
  const qc=useQueryClient();
  const [tenant,setTenant]=useState('');const[reason,setReason]=useState('')
  const impersonate=useMutation({mutationFn:()=>apiFetch('/saasowner/impersonate',{method:'POST',body:{tenant_id:Number(tenant),reason}})})
  const migrate=useMutation({mutationFn:()=>apiFetch('/saasowner/migration/run',{method:'POST',body:{tenant_id:Number(tenant)||0,reason}})})
  const demo=useMutation({mutationFn:()=>apiFetch('/saasowner/demo/reset',{method:'POST',body:{tenant_id:Number(tenant)}}),onSuccess:()=>void qc.invalidateQueries()})
  const backup=useMutation({mutationFn:()=>apiFetch('/saasowner/maintenance/backup',{method:'POST',body:{tenant_id:Number(tenant)||0}})})
  const cleanup=useMutation({mutationFn:()=>apiFetch('/saasowner/maintenance/cleanup',{method:'POST',body:{}})})
  return <div className="grid gap-4 lg:grid-cols-2"><Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Cockpit Teknis</CardHeader><div className="mt-3 space-y-2"><Input value={tenant} onChange={e=>setTenant(e.target.value)} placeholder="Tenant ID"/><Textarea value={reason} onChange={e=>setReason(e.target.value)} placeholder="Alasan support / migrasi"/><Button disabled={!tenant||!reason||impersonate.isPending} onClick={()=>impersonate.mutate()} variant="danger">Impersonate Tenant</Button><Button disabled={!reason||migrate.isPending} onClick={()=>migrate.mutate()} variant="outline">Schema Migration Runner</Button><Button disabled={!tenant||demo.isPending} onClick={()=>demo.mutate()} variant="outline">Reset & Isi Data Demo Sekolah Impian</Button><Button disabled={backup.isPending} onClick={()=>backup.mutate()} variant="outline">Backup Terisolasi</Button><Button disabled={cleanup.isPending} onClick={()=>cleanup.mutate()} variant="outline">Cleanup Log & Sampah &gt;14 Hari</Button></div></Card><Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Graceful Suspend</CardHeader><SuspendControls/></Card></div>
}

function SuspendControls(){
  const [tenant,setTenant]=useState('');const[action,setAction]=useState('grace_warning')
  const mutate=useMutation({mutationFn:()=>apiFetch('/saasowner/suspend',{method:'POST',body:{tenant_id:Number(tenant),action}})})
  return <div className="mt-3 space-y-2"><Input value={tenant} onChange={e=>setTenant(e.target.value)} placeholder="Tenant ID"/><Select value={action} onChange={e=>setAction(e.target.value)}><option value="grace_warning">Stage 1: Grace Warning</option><option value="soft_readonly">Stage 2: Soft Readonly</option><option value="active">Pulihkan Active</option></Select><Button disabled={!tenant||mutate.isPending} onClick={()=>mutate.mutate()}>Terapkan</Button></div>
}

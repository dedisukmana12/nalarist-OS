import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Building2, Download, FileText, HeartHandshake, Landmark, LifeBuoy, LockKeyhole, LogOut, MessageCircle, Search, ShieldCheck, Users } from 'lucide-react'
import { apiDownload, apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input, Select, Textarea } from '../../components/ui/ui'

type Role='owner'|'accounting'|'staff_ops'
const ownerSelectClass='border-slate-700 bg-slate-900 text-slate-100 [color-scheme:dark] [&>option]:bg-slate-900 [&>option]:text-slate-100'
interface Actor {id:number;role:Role;nama:string}
interface TenantSummary {id:number;kode_tenant:string;nama_sekolah:string;status:string;primary_domain:string|null}
interface Bootstrap {actor:Actor;overview:{tenant_counts:{total:number;active:number;grace_warning:number;soft_readonly:number};tenants:TenantSummary[];churn_risk:Array<{tenant_id:number;kode_tenant:string;nama_sekolah:string;primary_domain:string|null;last_activity:string|null}>;sop:Array<{sop_code:string;title:string;checklist_json:string}>}}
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
    {id:'helpdesk',label:'Helpdesk & Live Chat',icon:<LifeBuoy size={14}/>,allowed:canOps},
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
          <div className="flex items-center gap-2"><Badge tone={actor.role==='owner'?'danger':actor.role==='accounting'?'info':'neutral'}>{actor.role}</Badge><Button size="sm" variant="outline" onClick={()=>window.location.assign('/logout')}><LogOut size={14}/> Keluar</Button></div>
        </header>
    <div className="flex flex-wrap gap-2">{tabs.filter(t=>t.allowed).map(t=><Button key={t.id} size="sm" variant={tab===t.id?'primary':'outline'} onClick={()=>setTab(t.id)}>{t.icon}{t.label}</Button>)}</div>
    {tab==='ringkasan'&&<Ringkasan data={boot.data.overview} owner={actor.role==='owner'}/>}
    {tab==='tenant'&&actor.role==='owner'&&<TenantPanel/>}
    {tab==='crm'&&<CrmPanel/>}
    {tab==='helpdesk'&&<HelpdeskPanel/>}
    {tab==='mitra'&&<MitraPanel canAccounting={canAccounting}/>}
    {tab==='keuangan'&&<KeuanganPanel role={actor.role}/>}
    {tab==='legal'&&<LegalPanel/>}
    {tab==='teknis'&&actor.role==='owner'&&<TeknisPanel tenants={boot.data.overview.tenants}/>}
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
      {!options.data?.wildcard_tls_ready&&<div className="mt-3 rounded-lg border border-amber-700 bg-amber-950 p-3 text-sm text-amber-200">Provisioning dikunci sampai DNS wildcard terselesaikan dan sertifikat TLS wildcard lolos pemeriksaan langsung. Domain: {baseDomain||'belum diatur'}.</div>}
      <div className="mt-4 space-y-3">
        <Input value={school} onChange={e=>setSchool(e.target.value)} maxLength={160} placeholder="Nama sekolah"/>
        <Input value={code} onChange={e=>setCode(e.target.value.toLowerCase().replace(/[^a-z0-9_]/g,''))} maxLength={40} placeholder="Kode tenant, contoh: sman1cijati"/>
        <div><Input value={subdomain} onChange={e=>setSubdomain(e.target.value.toLowerCase())} placeholder="Subdomain, contoh: sman1cijati"/><div className="mt-1 text-xs text-slate-500">{subdomain||'subdomain'}.{baseDomain}</div></div>
        <Select className={ownerSelectClass} value={packageId} onChange={e=>setPackageId(e.target.value)} disabled={options.isLoading||!options.data?.packages.length}>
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

function Ringkasan({data,owner}:{data:Bootstrap['overview'];owner:boolean}){
  const activeTenants=data.tenants.filter(tenant=>tenant.status==='active')
  return (
    <div className="grid gap-4 lg:grid-cols-4">
      {Object.entries(data.tenant_counts).map(([k,v])=>(
        <Card key={k} className="border-slate-800 bg-slate-900 p-4"><div className="text-xs text-slate-400">{k.replace(/_/g,' ')}</div><div className="mt-1 text-2xl font-extrabold">{v}</div></Card>
      ))}
      <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-4">
        <CardHeader>Sekolah Tenant Aktif ({activeTenants.length})</CardHeader>
        <div className="mt-3 divide-y divide-slate-800">
          {activeTenants.map(tenant=><div key={tenant.id} className="flex flex-wrap items-center justify-between gap-3 py-3"><div><div className="font-semibold">{tenant.nama_sekolah}</div><div className="mt-0.5 text-xs text-slate-400">{tenant.kode_tenant} • {tenant.primary_domain||'Belum ada domain utama aktif'}</div></div><TenantActions tenantId={tenant.id} primaryDomain={tenant.primary_domain} owner={owner} reason="Akses bantuan tenant dari Ringkasan SaaS Owner"/></div>)}
          {activeTenants.length===0&&<div className="py-4 text-sm text-slate-400">Belum ada tenant aktif.</div>}
        </div>
      </Card>
      <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-4">
        <CardHeader>Early-Warning Churn &gt;14 Hari</CardHeader>
        <div className="divide-y divide-slate-800">
          {data.churn_risk.map((r)=><div key={r.kode_tenant} className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"><div>{r.nama_sekolah} • {r.kode_tenant} • {r.last_activity||'tidak ada aktivitas'}</div><TenantActions tenantId={r.tenant_id} primaryDomain={r.primary_domain} owner={owner} reason="Tindak lanjut EWS dari Ringkasan SaaS Owner"/></div>)}
          {data.churn_risk.length===0&&<div className="py-3 text-xs text-slate-400">Tidak ada tenant berisiko terdeteksi.</div>}
        </div>
      </Card>
    </div>
  )
}

function TenantActions({tenantId,primaryDomain,owner,reason}:{tenantId:number;primaryDomain:string|null;owner:boolean;reason:string}){
  const appUrl=schoolAppUrl(primaryDomain)
  const impersonate=useMutation({
    mutationFn:()=>apiFetch('/saasowner/impersonate',{method:'POST',body:{tenant_id:tenantId,reason}}),
    onSuccess:()=>{if(appUrl)window.location.assign(appUrl)},
  })
  return <div className="flex flex-wrap items-center gap-2">
    <Button size="sm" variant="outline" disabled={!appUrl} onClick={()=>{if(appUrl)window.open(appUrl,'_blank','noopener,noreferrer')}}>Buka Sekolah ↗</Button>
    {owner&&<Button size="sm" variant="danger" disabled={!appUrl||impersonate.isPending} onClick={()=>impersonate.mutate()}>{impersonate.isPending?'Menyiapkan akses…':'Masuk Admin (Impersonate)'}</Button>}
    {impersonate.error&&<span role="alert" className="text-xs text-red-300">{(impersonate.error as Error).message}</span>}
  </div>
}

function schoolAppUrl(primaryDomain:string|null):string|null{
  const host=(primaryDomain??'').trim().replace(/^https?:\/\//i,'').split('/')[0]
  if(!host||!/^[a-z0-9.-]+(?::\d+)?$/i.test(host))return null
  return`https://${host}/app`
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
          <Select className={ownerSelectClass} value={jenjang} onChange={e=>setJenjang(e.target.value)}>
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
  const qc=useQueryClient()
  const [school,setSchool]=useState('')
  const [selectedTicketId,setSelectedTicketId]=useState<number|null>(null)
  const [subject,setSubject]=useState('')
  const [description,setDescription]=useState('')
  const [level,setLevel]=useState('1')
  const schoolQuery=school.trim()
  const tickets=useQuery({
    queryKey:['saasowner-helpdesk',schoolQuery],
    queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>(`/saasowner/helpdesk${schoolQuery?`?school=${encodeURIComponent(schoolQuery)}`:''}`)).data.items,
    refetchInterval:8000,
  })
  useEffect(()=>{
    if(tickets.isFetching)return
    const list=tickets.data??[]
    if(selectedTicketId===null&&list.length)setSelectedTicketId(Number(list[0].id))
    else if(selectedTicketId!==null&&!list.some(ticket=>Number(ticket.id)===selectedTicketId))setSelectedTicketId(list.length?Number(list[0].id):null)
  },[selectedTicketId,tickets.data,tickets.isFetching])
  const messages=useQuery({
    queryKey:['saasowner-helpdesk-messages',selectedTicketId],
    queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>(`/saasowner/helpdesk/messages?ticket_id=${selectedTicketId}`)).data.items,
    enabled:selectedTicketId!==null,
    refetchInterval:selectedTicketId!==null?4000:false,
  })
  const create=useMutation({
    mutationFn:()=>apiFetch<{id:number}>('/saasowner/helpdesk/save',{method:'POST',body:{subject,description,level:Number(level),priority:level==='3'?'critical':level==='2'?'high':'normal'}}),
    onSuccess:async(response)=>{setSubject('');setDescription('');await qc.invalidateQueries({queryKey:['saasowner-helpdesk']});setSelectedTicketId(response.data.id)},
  })
  const update=useMutation({
    mutationFn:(input:{id:number;status:string})=>apiFetch('/saasowner/helpdesk/save',{method:'POST',body:input}),
    onSuccess:()=>void qc.invalidateQueries({queryKey:['saasowner-helpdesk']}),
  })
  const sendReply=useMutation({
    mutationFn:(message:string)=>apiFetch('/saasowner/helpdesk/message',{method:'POST',body:{ticket_id:selectedTicketId,message}}),
    onSuccess:()=>void messages.refetch(),
  })
  const [reply,setReply]=useState('')
  const activeTicket=(tickets.data??[]).find(t=>Number(t.id)===selectedTicketId)
  const status=String(activeTicket?.status??'')
  const nextStatus=status==='open'?'in_progress':status==='in_progress'?'resolved':''
  const schoolName=String(activeTicket?.display_school||activeTicket?.nama_sekolah||'')
  const tenantCode=String(activeTicket?.kode_tenant??'')
  const jenjang=String(activeTicket?.jenjang??'')
  return <div className="space-y-4">
    <Card className="border-slate-800 bg-slate-900 p-4">
      <CardHeader>Tiket SLA Baru</CardHeader>
      <div className="mt-3 grid gap-2 md:grid-cols-[1fr_1.5fr_190px_auto]">
        <Input value={subject} onChange={e=>setSubject(e.target.value)} placeholder="Subjek masalah"/>
        <Textarea value={description} onChange={e=>setDescription(e.target.value)} rows={1} placeholder="Deskripsi kendala"/>
        <Select className={ownerSelectClass} value={level} onChange={e=>setLevel(e.target.value)}><option value="1">Level 1 • 1 jam</option><option value="2">Level 2 • 4 jam</option><option value="3">Level 3 • 15 menit</option></Select>
        <Button disabled={!subject.trim()||create.isPending} onClick={()=>create.mutate()}>Buat Tiket</Button>
      </div>
      {(create.error||update.error||sendReply.error)&&<p role="alert" className="mt-2 text-xs text-red-300">{((create.error||update.error||sendReply.error) as Error).message}</p>}
    </Card>
    <div className="grid min-h-[38rem] gap-4 lg:grid-cols-[minmax(300px,380px)_minmax(0,1fr)]">
      <Card className="border-slate-800 bg-slate-900 p-4">
        <CardHeader>Helpdesk SLA & Filter Sekolah</CardHeader>
        <div className="relative mt-3"><Search size={14} className="absolute left-3 top-3 text-slate-500"/><Input className="pl-9" value={school} onChange={e=>setSchool(e.target.value)} placeholder="Cari sekolah atau kode tenant"/></div>
        {tickets.error&&<p role="alert" className="mt-3 text-sm text-red-300">{(tickets.error as Error).message}</p>}
        <div className="mt-3 max-h-[38rem] space-y-2 overflow-y-auto pr-1">
          {(tickets.data??[]).map(t=>{
            const ticketStatus=String(t.status??'open')
            const ticketSchool=String(t.display_school||t.nama_sekolah||'Sekolah belum ditautkan')
            return <button type="button" key={String(t.id)} onClick={()=>setSelectedTicketId(Number(t.id))} className={`w-full rounded-xl border p-3 text-left ${selectedTicketId===Number(t.id)?'border-teal-500 bg-teal-500/10':'border-slate-800 hover:bg-white/[0.03]'}`}>
              <div className="flex items-start justify-between gap-2"><span className="text-sm font-bold">{ticketSchool}</span><Badge tone={Number(t.level)===3?'danger':'info'}>L{String(t.level)}</Badge></div>
              <div className="mt-1 text-xs text-slate-300">{String(t.subject)}</div>
              <div className="mt-1 text-[10px] text-slate-400">{String(t.jenjang||'Jenjang —')} • {String(t.requester_name||'Pengirim —')} • SLA {String(t.sla_minutes)} menit</div>
              <div className="mt-2"><Badge tone={ticketStatus==='resolved'?'success':ticketStatus==='in_progress'?'warning':'neutral'}>{ticketStatus.replace('_',' ')}</Badge></div>
            </button>
          })}
          {!tickets.isLoading&&!tickets.error&&(tickets.data??[]).length===0&&<p className="py-6 text-center text-sm text-slate-400">Tidak ada tiket sesuai filter.</p>}
        </div>
      </Card>
      <Card className="flex min-h-[38rem] flex-col border-slate-800 bg-slate-900 p-4">
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div><CardHeader className="flex items-center gap-2"><MessageCircle size={16}/> {activeTicket?String(activeTicket.subject):'Pilih tiket untuk membuka chat'}</CardHeader>{activeTicket&&<p className="mt-1 text-xs text-slate-400">{schoolName}{tenantCode?` • ${tenantCode}`:''} • {jenjang||'Jenjang —'} • {String(activeTicket.requester_name||'Pengirim —')} • SLA Level {String(activeTicket.level)} ({String(activeTicket.sla_minutes)} menit)</p>}</div>
          {nextStatus&&<Button size="sm" variant="outline" disabled={update.isPending} onClick={()=>update.mutate({id:Number(activeTicket?.id),status:nextStatus})}>{nextStatus==='resolved'?'Tandai Selesai':'Mulai Proses'}</Button>}
        </div>
        {messages.error&&<p role="alert" className="mt-2 text-xs text-red-300">{(messages.error as Error).message}</p>}
        <div className="mt-3 flex-1 space-y-2 overflow-y-auto rounded-xl bg-slate-950 p-3">
          {(messages.data??[]).map(m=>{
            const fromSchool=m.sender_type==='school'
            return <div key={String(m.id)} className={`flex ${fromSchool?'justify-start':'justify-end'}`}><div className={`max-w-[85%] rounded-2xl px-3 py-2 text-xs ${fromSchool?'bg-slate-800 text-slate-100':'bg-teal-700 text-white'}`}><div className="mb-1 text-[10px] font-bold opacity-70">{String(m.sender_name)} • {formatDate(m.created_at)}</div><p className="whitespace-pre-wrap">{String(m.message)}</p></div></div>
          })}
          {selectedTicketId===null&&<p className="text-center text-xs text-slate-500">Pilih tiket di daftar untuk melihat balasan.</p>}
        </div>
        <div className="mt-3 flex gap-2"><Input value={reply} onChange={e=>setReply(e.target.value)} disabled={selectedTicketId===null} placeholder="Balas langsung ke sekolah…" onKeyDown={e=>{if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();if(reply.trim()&&!sendReply.isPending){sendReply.mutate(reply);setReply('')}}}}/><Button disabled={selectedTicketId===null||!reply.trim()||sendReply.isPending} onClick={()=>{sendReply.mutate(reply);setReply('')}}>Kirim</Button></div>
      </Card>
    </div>
  </div>
}

function MitraPanel({canAccounting}:{canAccounting:boolean}){
  const qc=useQueryClient();const partners=useQuery({queryKey:['saasowner-partners'],queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>('/saasowner/partners')).data.items})
  const commissions=useQuery({queryKey:['saasowner-commissions'],queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>('/saasowner/commissions')).data.items,enabled:canAccounting})
  const [nama,setNama]=useState('');const[code,setCode]=useState('');const[type,setType]=useState('implementator')
  const save=useMutation({mutationFn:()=>apiFetch('/saasowner/partners/save',{method:'POST',body:{nama,code,partner_type:type,setup_split_percent:65,recurring_percent:15}}),onSuccess:()=>{setNama('');setCode('');void qc.invalidateQueries({queryKey:['saasowner-partners']})}})
  const payout=useMutation({
    mutationFn:(id:number)=>apiFetch('/saasowner/commissions/payout',{method:'POST',body:{id}}),
    onSuccess:()=>void qc.invalidateQueries({queryKey:['saasowner-commissions']}),
  })
  return <div className="grid gap-4 lg:grid-cols-2">
    <Card className="border-slate-800 bg-slate-900 p-4">
      <CardHeader>Mitra Baru</CardHeader>
      <div className="mt-3 space-y-2">
        <Input value={nama} onChange={e=>setNama(e.target.value)} placeholder="Nama mitra/asosiasi"/>
        <Input value={code} onChange={e=>setCode(e.target.value)} placeholder="Kode referral"/>
        <Select className={ownerSelectClass} value={type} onChange={e=>setType(e.target.value)}><option value="referral">Marketing Freelance / Referral</option><option value="implementator">Mitra Implementator</option><option value="association">Jaringan / Asosiasi</option></Select>
        <Button disabled={!nama||!code||save.isPending} onClick={()=>save.mutate()}>Simpan Mitra</Button>
      </div>
      <div className="mt-4 space-y-2">{(partners.data??[]).map(p=><div key={String(p.id)} className="rounded-lg border border-slate-800 p-3 text-sm"><div className="font-semibold">{String(p.nama)}</div><div className="mt-1 text-xs text-slate-400">Kode referral: {String(p.code)} • {partnerTypeLabel(p.partner_type)}</div></div>)}</div>
    </Card>
    <Card className="border-slate-800 bg-slate-900 p-4">
      <CardHeader>Komisi & Mitra</CardHeader>
      {payout.error&&<p role="alert" className="mt-2 text-xs text-red-300">{(payout.error as Error).message}</p>}
      {commissions.error&&<p role="alert" className="mt-2 text-xs text-red-300">{(commissions.error as Error).message}</p>}
      <div className="mt-3 max-h-[42rem] space-y-2 overflow-y-auto pr-1">
        {(commissions.data??[]).map(c=>{const tenantCode=String(c.kode_tenant??'');return <div key={String(c.id)} className="rounded-lg border border-slate-800 bg-slate-950 p-3 text-sm">
          <div className="flex flex-wrap items-start justify-between gap-2"><div className="font-semibold">{String(c.nama_sekolah||'Tenant belum ditautkan')} {tenantCode&&<span className="text-xs text-slate-400">({tenantCode})</span>}</div><Badge tone={c.status==='paid'?'success':c.status==='ready_to_payout'?'warning':'neutral'}>{String(c.status)}</Badge></div>
          <div className="mt-2 grid gap-1 text-xs text-slate-300 sm:grid-cols-2">
            <span>Mitra: {String(c.partner_name||'—')}</span><span>Kategori: {partnerTypeLabel(c.partner_type)}</span>
            <span>Kode referral: {String(c.referral_code||'—')}</span><span>Jenis: {String(c.commission_type||'—')}</span>
          </div>
          <div className="mt-2 flex flex-wrap items-center justify-between gap-2"><strong className="text-base text-emerald-300">{formatRupiah(c.commission_amount)}</strong>
            {canAccounting&&c.status==='ready_to_payout'&&<Button size="sm" disabled={payout.isPending} onClick={()=>payout.mutate(Number(c.id))}>Cairkan</Button>}
          </div>
        </div>})}
        {canAccounting&&(commissions.data??[]).length===0&&<p className="py-6 text-center text-sm text-slate-400">Belum ada komisi.</p>}
      </div>
    </Card>
  </div>
}

function KeuanganPanel({role}:{role:Role}){
  const [tenantId,setTenantId]=useState('');const[leadId,setLeadId]=useState('');const[quoteId,setQuoteId]=useState('')
  const [setup,setSetup]=useState('');const[subscription,setSubscription]=useState('');const[aiTopup,setAiTopup]=useState('')
  const [invoice,setInvoice]=useState('');const[receiptAmount,setReceiptAmount]=useState('');const[advanceAmount,setAdvanceAmount]=useState('1500000');const[grossSalary,setGrossSalary]=useState('');const[employeeId,setEmployeeId]=useState('');const[employeeName,setEmployeeName]=useState('');const[ym,setYm]=useState(new Date().toISOString().slice(0,7));const[deduction,setDeduction]=useState('0')
  const [purpose,setPurpose]=useState('');const[advanceId,setAdvanceId]=useState('');const[lpjAmount,setLpjAmount]=useState('')
  const [journalResult,setJournalResult]=useState('')
  const accounting=role!=='staff_ops'
  const quotation=useMutation({mutationFn:()=>apiFetch<{id:number}>('/saasowner/quotation',{method:'POST',body:{tenant_id:Number(tenantId)||0,lead_id:Number(leadId)||0,setup_amount:Number(setup)||0,subscription_amount:Number(subscription)||0,ai_topup_amount:Number(aiTopup)||0}}),onSuccess:r=>{setQuoteId(String(r.data.id));setJournalResult(r.message)}})
  const invoiceCreate=useMutation({mutationFn:()=>apiFetch<{id:number}>('/saasowner/invoice',{method:'POST',body:{quotation_id:Number(quoteId)||0,tenant_id:Number(tenantId)||0,lead_id:Number(leadId)||0,setup_amount:Number(setup)||0,subscription_amount:Number(subscription)||0,ai_topup_amount:Number(aiTopup)||0}}),onSuccess:r=>{setInvoice(String(r.data.id));setJournalResult(r.message)}})
  const receipt=useMutation({mutationFn:()=>apiFetch('/saasowner/receipt',{method:'POST',body:{invoice_id:Number(invoice),amount:Number(receiptAmount),payment_method:'bank'}}),onSuccess:r=>setJournalResult(r.message)})
  const travel=useMutation({mutationFn:()=>apiFetch('/saasowner/travel/request',{method:'POST',body:{purpose,advance_amount:Number(advanceAmount)}}),onSuccess:r=>setJournalResult(r.message)})
  const lpj=useMutation({mutationFn:()=>apiFetch('/saasowner/travel/lpj',{method:'POST',body:{id:Number(advanceId),lpj_amount:Number(lpjAmount),lpj_items:[]}}),onSuccess:r=>setJournalResult(r.message)})
  const travelPay=useMutation({mutationFn:()=>apiFetch('/saasowner/travel/pay',{method:'POST',body:{id:Number(advanceId)}}),onSuccess:r=>setJournalResult(r.message)})
  const travelSettlement=useMutation({mutationFn:()=>apiFetch('/saasowner/travel/settle',{method:'POST',body:{id:Number(advanceId)}}),onSuccess:r=>setJournalResult(r.message)})
  const payroll=useMutation({mutationFn:()=>apiFetch('/saasowner/payroll',{method:'POST',body:{employee_id:Number(employeeId),employee_name:employeeName,ym,gross_salary:Number(grossSalary),deduction:Number(deduction)}}),onSuccess:r=>setJournalResult(r.message)})
  const reportPnl=useQuery({queryKey:['saasowner-pnl'],queryFn:async()=> (await apiFetch<Record<string,unknown>>('/saasowner/reports/profit-loss')).data,enabled:role==='owner'||role==='accounting'})
  const reportTax=useQuery({queryKey:['saasowner-tax'],queryFn:async()=> (await apiFetch<Record<string,unknown>>('/saasowner/reports/tax')).data,enabled:role==='owner'||role==='accounting'})
  return <div className="grid gap-4 lg:grid-cols-2">
    {accounting&&<Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Quotation & Invoice SaaS</CardHeader><div className="mt-3 space-y-2">
      <Input value={tenantId} onChange={e=>setTenantId(e.target.value)} placeholder="Tenant ID (opsional)"/>
      <Input value={leadId} onChange={e=>setLeadId(e.target.value)} placeholder="Lead ID (opsional)"/>
      <Input type="number" min="0" value={setup} onChange={e=>setSetup(e.target.value)} placeholder="Biaya setup"/>
      <Input type="number" min="0" value={subscription} onChange={e=>setSubscription(e.target.value)} placeholder="Biaya langganan"/>
      <Input type="number" min="0" value={aiTopup} onChange={e=>setAiTopup(e.target.value)} placeholder="Top-up kredit AI"/>
      <div className="flex flex-wrap gap-2"><Button disabled={quotation.isPending} onClick={()=>quotation.mutate()}>Buat Quotation</Button><Input className="max-w-36" value={quoteId} onChange={e=>setQuoteId(e.target.value)} placeholder="Quotation ID"/><Button variant="outline" disabled={invoiceCreate.isPending} onClick={()=>invoiceCreate.mutate()}>Buat Invoice</Button></div>
      {(quotation.error||invoiceCreate.error)&&<p className="text-xs text-red-300">{(quotation.error as Error|null)?.message||(invoiceCreate.error as Error|null)?.message}</p>}
      <div className="flex gap-2"><Input value={invoice} onChange={e=>setInvoice(e.target.value)} placeholder="Invoice ID untuk receipt"/><Input type="number" min="0" value={receiptAmount} onChange={e=>setReceiptAmount(e.target.value)} placeholder="Nominal pelunasan"/></div>
      <Button variant="outline" disabled={!invoice||Number(receiptAmount)<=0||receipt.isPending} onClick={()=>receipt.mutate()}>Catat Pelunasan Invoice</Button>
      {receipt.error&&<p className="text-xs text-red-300">{(receipt.error as Error).message}</p>}
    </div></Card>}
    <Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Kasbon / LPJ Dinas</CardHeader><div className="mt-3 space-y-2">
      <Input value={purpose} onChange={e=>setPurpose(e.target.value)} placeholder="Tujuan perjalanan dinas"/>
      <Input type="number" min="1" value={advanceAmount} onChange={e=>setAdvanceAmount(e.target.value)} placeholder="Uang muka"/>
      <Button disabled={!purpose.trim()||Number(advanceAmount)<=0||travel.isPending} onClick={()=>travel.mutate()}>Ajukan Kasbon</Button>
      <Input value={advanceId} onChange={e=>setAdvanceId(e.target.value)} placeholder="ID Kasbon untuk LPJ / settlement"/>
      <Input type="number" min="0" value={lpjAmount} onChange={e=>setLpjAmount(e.target.value)} placeholder="Total realisasi LPJ"/>
      <div className="flex flex-wrap gap-2"><Button variant="outline" disabled={!advanceId||lpjAmount===''||lpj.isPending} onClick={()=>lpj.mutate()}>Kirim LPJ</Button>{accounting&&<><Button variant="outline" disabled={!advanceId||travelPay.isPending} onClick={()=>travelPay.mutate()}>Cairkan Kasbon</Button><Button variant="outline" disabled={!advanceId||travelSettlement.isPending} onClick={()=>travelSettlement.mutate()}>Settlement LPJ</Button></>}</div>
      {(travel.error||lpj.error||travelPay.error||travelSettlement.error)&&<p className="text-xs text-red-300">{((travel.error||lpj.error||travelPay.error||travelSettlement.error) as Error).message}</p>}
      {journalResult&&<div className="text-xs text-emerald-400">{journalResult}</div>}
    </div></Card>
    {accounting&&<Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Payroll Internal</CardHeader><div className="mt-3 space-y-2">
      <Input value={employeeId} onChange={e=>setEmployeeId(e.target.value)} placeholder="ID karyawan"/>
      <Input value={employeeName} onChange={e=>setEmployeeName(e.target.value)} placeholder="Nama karyawan"/>
      <Input type="month" value={ym} onChange={e=>setYm(e.target.value)}/>
      <Input type="number" min="0" value={grossSalary} onChange={e=>setGrossSalary(e.target.value)} placeholder="Gaji bruto"/>
      <Input type="number" min="0" value={deduction} onChange={e=>setDeduction(e.target.value)} placeholder="Potongan"/>
      <Button disabled={!employeeId||!employeeName.trim()||Number(grossSalary)<=0||payroll.isPending} onClick={()=>payroll.mutate()}>Posting Payroll</Button>
      {payroll.error&&<p className="text-xs text-red-300">{(payroll.error as Error).message}</p>}
    </div></Card>}
    {accounting&&<Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Laba Rugi & Estimasi Pajak</CardHeader><div className="mt-3 space-y-2 text-sm"><div>Laba bersih: Rp {String(reportPnl.data?.net_profit??0)}</div><div>Estimasi pajak 0,5%: Rp {String(reportTax.data?.tax_amount??0)}</div><p className="text-xs text-amber-300">Angka pajak ini estimasi internal, bukan perhitungan untuk pelaporan resmi.</p></div></Card>}
  </div>
}

function LegalPanel(){
  const qc=useQueryClient()
  const [type,setType]=useState('pks_spk')
  const [tenantId,setTenantId]=useState('')
  const [partnerId,setPartnerId]=useState('')
  const [schoolName,setSchoolName]=useState('')
  const [partnerName,setPartnerName]=useState('')
  const [search,setSearch]=useState('')
  const [status,setStatus]=useState('')
  const params=new URLSearchParams()
  if(search.trim())params.set('q',search.trim())
  if(status)params.set('status',status)
  const queryString=params.toString()
  const docs=useQuery({
    queryKey:['saasowner-legal',search.trim(),status],
    queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>(`/saasowner/legal${queryString?`?${queryString}`:''}`)).data.items,
  })
  const generate=useMutation({
    mutationFn:()=>apiFetch('/saasowner/legal/generate',{method:'POST',body:{doc_type:type,tenant_id:Number(tenantId)||0,partner_id:Number(partnerId)||0,school_name:schoolName||'Sekolah Mitra',partner_name:partnerName||'Mitra NOS'}}),
    onSuccess:()=>void qc.invalidateQueries({queryKey:['saasowner-legal']}),
  })
  const download=useMutation({mutationFn:(id:string)=>apiDownload(`/saasowner/legal/docx?id=${encodeURIComponent(id)}`)})
  const updateDocStatus=useMutation({
    mutationFn:(input:{id:number;status:string})=>apiFetch('/saasowner/legal/status',{method:'POST',body:input}),
    onSuccess:()=>void qc.invalidateQueries({queryKey:['saasowner-legal']}),
  })
  return <div className="space-y-4">
    <Card className="border-slate-800 bg-slate-900 p-4">
      <CardHeader>Generator 5 Dokumen Legal</CardHeader>
      <div className="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
        <Select className={ownerSelectClass} value={type} onChange={e=>setType(e.target.value)}><option value="pks_spk">PKS/SPK</option><option value="mou_moa">MoU/MoA Aliansi</option><option value="partner_agreement">Kontrak Mitra</option><option value="domain_sch_id">Kuasa .sch.id</option><option value="bast">BAST Pelatihan</option></Select>
        <Input value={tenantId} onChange={e=>setTenantId(e.target.value)} inputMode="numeric" placeholder="ID tenant sekolah (opsional)"/>
        <Input value={partnerId} onChange={e=>setPartnerId(e.target.value)} inputMode="numeric" placeholder="ID mitra (opsional)"/>
        <Input value={schoolName} onChange={e=>setSchoolName(e.target.value)} placeholder="Nama sekolah bila tanpa ID tenant"/>
        <Input value={partnerName} onChange={e=>setPartnerName(e.target.value)} placeholder="Nama mitra bila tanpa ID mitra"/>
        <Button onClick={()=>generate.mutate()} disabled={generate.isPending}>Generate DOCX</Button>
      </div>
      {(generate.error||download.error)&&<p role="alert" className="mt-2 text-xs text-red-300">{((generate.error||download.error) as Error).message}</p>}
    </Card>
    <Card className="border-slate-800 bg-slate-900 p-4">
      <CardHeader>Dokumen Legal</CardHeader>
      <div className="mt-3 grid gap-2 sm:grid-cols-[1fr_180px]">
        <div className="relative"><Search size={14} className="absolute left-3 top-3 text-slate-500"/><Input className="pl-9" value={search} onChange={e=>setSearch(e.target.value)} placeholder="Cari judul, sekolah, kode tenant, atau mitra"/></div>
        <Select className={ownerSelectClass} value={status} onChange={e=>setStatus(e.target.value)}><option value="">Semua status</option><option value="draft">Draft</option><option value="sent">Terkirim</option><option value="signed">Ditandatangani</option></Select>
      </div>
      {docs.error&&<p role="alert" className="mt-3 text-sm text-red-300">{(docs.error as Error).message}</p>}
      <div className="mt-3 max-h-[34rem] space-y-2 overflow-y-auto pr-1">
        {(docs.data??[]).map(d=><div key={String(d.id)} className="rounded-lg border border-slate-800 p-3 text-sm">
          <div className="flex flex-wrap items-start justify-between gap-2"><div className="font-semibold">{String(d.title)}</div><Badge tone={d.status==='signed'?'success':d.status==='sent'?'info':'neutral'}>{String(d.status)}</Badge></div>
          <div className="mt-2 grid gap-1 text-xs text-slate-400 sm:grid-cols-2"><span>Target sekolah: {String(d.target_school||'—')}{d.kode_tenant?` (${String(d.kode_tenant)})`:''}</span><span>Target mitra: {String(d.target_partner||'—')}</span><span>Dibuat: {formatDate(d.created_at)}</span></div>
          {(updateDocStatus.error||download.error)&&<p role="alert" className="mt-2 text-xs text-red-300">{((updateDocStatus.error||download.error) as Error).message}</p>}
          <div className="mt-3 flex flex-wrap justify-end gap-2">{d.status==='draft'&&<Button size="sm" variant="outline" disabled={updateDocStatus.isPending} onClick={()=>updateDocStatus.mutate({id:Number(d.id),status:'sent'})}>Tandai Terkirim</Button>}{d.status==='sent'&&<Button size="sm" variant="outline" disabled={updateDocStatus.isPending} onClick={()=>updateDocStatus.mutate({id:Number(d.id),status:'signed'})}>Tandai Ditandatangani</Button>}<Button size="sm" variant="outline" disabled={download.isPending} onClick={()=>download.mutate(String(d.id))}><Download size={12}/> DOCX</Button></div>
        </div>)}
        {!docs.isLoading&&!docs.error&&(docs.data??[]).length===0&&<p className="py-6 text-center text-sm text-slate-400">Dokumen tidak ditemukan.</p>}
      </div>
    </Card>
  </div>
}

function TeknisPanel({tenants}:{tenants:TenantSummary[]}){
  const qc=useQueryClient();
  const [tenant,setTenant]=useState('');const[reason,setReason]=useState('')
  const migrate=useMutation({mutationFn:()=>apiFetch('/saasowner/migration/run',{method:'POST',body:{tenant_id:Number(tenant)||0,reason}})})
  const demo=useMutation({mutationFn:()=>apiFetch('/saasowner/demo/reset',{method:'POST',body:{tenant_id:Number(tenant)}}),onSuccess:()=>void qc.invalidateQueries()})
  const backup=useMutation({mutationFn:()=>apiFetch('/saasowner/maintenance/backup',{method:'POST',body:{tenant_id:Number(tenant)||0}})})
  const cleanup=useMutation({mutationFn:()=>apiFetch('/saasowner/maintenance/cleanup',{method:'POST',body:{}})})
  return <div className="grid gap-4 lg:grid-cols-2">
    <Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Cockpit Teknis</CardHeader><div className="mt-3 space-y-2"><Input value={tenant} onChange={e=>setTenant(e.target.value)} placeholder="Tenant ID"/><Textarea value={reason} onChange={e=>setReason(e.target.value)} placeholder="Alasan support / migrasi"/><Button disabled={!reason||migrate.isPending} onClick={()=>migrate.mutate()} variant="outline">Schema Migration Runner</Button><Button disabled={!tenant||demo.isPending} onClick={()=>demo.mutate()} variant="outline">Reset & Isi Data Demo Sekolah Impian</Button><Button disabled={backup.isPending} onClick={()=>backup.mutate()} variant="outline">Backup Terisolasi</Button><Button disabled={cleanup.isPending} onClick={()=>cleanup.mutate()} variant="outline">Cleanup Log & Sampah &gt;14 Hari</Button></div></Card>
    <Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Graceful Suspend</CardHeader><SuspendControls/></Card>
    <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-2">
      <CardHeader>Tenant & Domain Utama Aktif</CardHeader>
      <div className="mt-2 divide-y divide-slate-800">
        {tenants.map(item=><div key={item.id} className="flex flex-wrap items-center justify-between gap-3 py-3"><div><div className="font-semibold">{item.nama_sekolah}</div><div className="mt-0.5 text-xs text-slate-400">{item.kode_tenant} • {item.status} • {item.primary_domain||'Belum ada domain utama aktif'}</div></div><TenantActions tenantId={item.id} primaryDomain={item.primary_domain} owner={true} reason="Akses teknis tenant dari Cockpit SaaS Owner"/></div>)}
        {tenants.length===0&&<div className="py-4 text-sm text-slate-400">Belum ada data tenant.</div>}
      </div>
    </Card>
  </div>
}

function SuspendControls(){
  const [tenant,setTenant]=useState('');const[action,setAction]=useState('grace_warning')
  const mutate=useMutation({mutationFn:()=>apiFetch('/saasowner/suspend',{method:'POST',body:{tenant_id:Number(tenant),action}})})
  return <div className="mt-3 space-y-2"><Input value={tenant} onChange={e=>setTenant(e.target.value)} placeholder="Tenant ID"/><Select className={ownerSelectClass} value={action} onChange={e=>setAction(e.target.value)}><option value="grace_warning">Stage 1: Grace Warning</option><option value="soft_readonly">Stage 2: Soft Readonly</option><option value="active">Pulihkan Active</option></Select><Button disabled={!tenant||mutate.isPending} onClick={()=>mutate.mutate()}>Terapkan</Button></div>
}

function partnerTypeLabel(type:unknown):string{
  return type==='referral'?'Marketing Freelance / Referral':type==='implementator'?'Mitra Implementator':type==='association'?'Jaringan / Asosiasi':String(type||'—')
}

function formatRupiah(value:unknown):string{
  const amount=Number(value)
  return new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(Number.isFinite(amount)?amount:0)
}

function formatDate(value:unknown):string{
  const date=new Date(String(value??''))
  return Number.isNaN(date.getTime())?'—':date.toLocaleDateString('id-ID',{day:'numeric',month:'short',year:'numeric'})
}

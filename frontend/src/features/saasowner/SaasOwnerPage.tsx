import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Activity, BarChart3, Building2, CreditCard, Download, Eye, EyeOff, FileText, Handshake, HeartHandshake, Landmark, LifeBuoy, LockKeyhole, LogOut, MessageCircle, Package, Search, ShieldCheck, ScrollText, UserPlus, Users, type LucideIcon } from 'lucide-react'
import { apiDownload, apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input, Select, Textarea } from '../../components/ui/ui'

type Role='owner'|'accounting'|'staff_ops'
const ownerSelectClass='border-slate-700 bg-slate-900 text-slate-100 [color-scheme:dark] [&>option]:bg-slate-900 [&>option]:text-slate-100'
interface Actor {id:number;role:Role;nama:string}
interface OwnerWhatsappUser {id:number;username:string;nama:string;role:Role;whatsapp:string}
interface TenantSummary {id:number;kode_tenant:string;nama_sekolah:string;status:string;primary_domain:string|null}
interface AiCreditLedgerEntry {id:number;source_bucket:'package_quota'|'topup_balance';entry_type:string;credits_delta:number;period_ym:string|null;description:string|null;created_at:string}
interface AiCreditSummary {tenant_id:number;kode_tenant:string;nama_sekolah:string;package_quota_monthly:number;package_quota_used:number;package_quota_remaining:number;topup_balance:number;total_available_credits:number;ai_credit_ledger:AiCreditLedgerEntry[]}
interface AuditLog {id:number;actor_id:number|null;actor_name:string;actor_role:string|null;action:string;target_type:string;target_id:string;summary:string;metadata_json:string;ip_address:string|null;created_at:string}
interface AccountingSummary {mrr:number;arr:number;cash_collected_total:number;cash_collected_month:number;cash_breakdown:Record<string,number>;cash_breakdown_month:Record<string,number>;ym:string}
interface ServerHealth {database:{status:string;latency_ms:number|null;active_tenant_count:number};disk:{total_gb:number;used_gb:number;free_gb:number;usage_percent:number};wa_bridge:{status:string;latency_ms:number;pending_count:number;failed_count:number;sent_today_count:number;outbox_available:boolean};error_logs:string[]}
interface SaasPackage {
  id:number|string;package_code:string;package_name:string;tagline:string|null;target_segment:string|null
  price_monthly:number;price_annual:number;setup_fee:number;max_siswa:number;min_siswa?:number
  ai_quota_monthly:number;include_custom_domain:boolean|number;include_exambrowser:boolean|number;features:string[]
  badge_text:string|null;is_highlighted:boolean|number;is_active:boolean|number;sort_order:number
}
interface PackageResponse {items?:SaasPackage[];packages?:SaasPackage[]}
interface PackageForm {
  id?:number;package_code:string;package_name:string;tagline:string;target_segment:string
  price_monthly:string;price_annual:string;setup_fee:string;max_siswa:string;ai_quota_monthly:string
  include_custom_domain:boolean;include_exambrowser:boolean;features:string;badge_text:string
  is_highlighted:boolean;sort_order:string;is_active:boolean
}
interface Bootstrap {actor:Actor;overview:{tenant_counts:{total:number;active:number;grace_warning:number;soft_readonly:number};tenants:TenantSummary[];churn_risk:Array<{tenant_id:number;kode_tenant:string;nama_sekolah:string;primary_domain:string|null;last_activity:string|null}>;sop:Array<{sop_code:string;title:string;checklist_json:string}>;packages?:SaasPackage[];accounting_summary?:AccountingSummary;ai_credits?:AiCreditSummary[];audit_logs?:AuditLog[]}}
interface TenantOptions {base_domain:string;wildcard_tls_ready:boolean}
interface Partner {id:number;code:string;nama:string;partner_type:string;contact_name?:string|null;no_wa?:string|null;setup_rate:number;recurring_rate:number;tier_rates_json:string|null;payout_delay_days:number;payout_mode:'direct'|'saved';saving_goal_label:string|null;active:number}
interface PartnerCommission {id:number;partner_id:number;nama_sekolah:string|null;kode_tenant:string|null;partner_name:string;partner_type:string;referral_code:string;commission_type:string;base_amount:number;percent:number;commission_amount:number;status:string;school_tier:string;package_name:string|null;invoice_paid_at:string|null;eligible_payout_at:string|null;paid_out_amount:number}
interface PartnerWallet {partner_id:number;nama:string;code:string;partner_type:string;payout_mode:'direct'|'saved';saving_goal_label:string|null;payout_delay_days:number;school_count:number;saved_balance:number;ready_balance:number;waiting_balance:number;paid_total:number}
interface PartnerSettingsInput {id:number;setup_rate:number;recurring_rate:number;tier_rates_json:string;payout_delay_days:number;payout_mode:'direct'|'saved';saving_goal_label:string}

export default function SaasOwnerPage(){
  const qc=useQueryClient()
  const [logged,setLogged]=useState(false)
  const [username,setUsername]=useState('')
  const [password,setPassword]=useState('')
  const [showPassword,setShowPassword]=useState(false)
  const [loginError,setLoginError]=useState('')
  const [forgotOpen,setForgotOpen]=useState(false)
  const [forgotStep,setForgotStep]=useState<1|2>(1)
  const [forgotUsername,setForgotUsername]=useState('')
  const [forgotWhatsapp,setForgotWhatsapp]=useState('')
  const [forgotOtp,setForgotOtp]=useState('')
  const [forgotNewPassword,setForgotNewPassword]=useState('')
  const [forgotShowPassword,setForgotShowPassword]=useState(false)
  const [forgotNotice,setForgotNotice]=useState('')
  const [tab,setTab]=useState<string|null>(null)
  const boot=useQuery({queryKey:['saasowner-bootstrap'],queryFn:async()=> (await apiFetch<Bootstrap>('/saasowner/bootstrap',{redirectOnUnauthorized:false})).data,enabled:logged,retry:false})
  const packageQuery=useQuery({queryKey:['saasowner-packages'],queryFn:async()=>{const result=await apiFetch<PackageResponse|SaasPackage[]>('/saasowner/packages');return Array.isArray(result.data)?result.data:result.data.items??result.data.packages??[]},enabled:logged&&boot.data?.actor.role==='owner'})
  const role=boot.data?.actor.role
  const canSeeCrm=role==='owner'||role==='accounting'||role==='staff_ops'
  const canSeeHelpdesk=role==='owner'||role==='staff_ops'
  const canSeePartners=canSeeCrm
  const leadSummary=useQuery({queryKey:['saasowner-leads'],queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>('/saasowner/leads')).data.items,enabled:logged&&canSeeCrm})
  const helpdeskSummary=useQuery({queryKey:['saasowner-helpdesk',''],queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>('/saasowner/helpdesk')).data.items,enabled:logged&&canSeeHelpdesk})
  const partnerSummary=useQuery({queryKey:['saasowner-partners'],queryFn:async()=> (await apiFetch<{items:Partner[]}>('/saasowner/partners')).data.items,enabled:logged&&canSeePartners})
  const login=useMutation({mutationFn:()=>apiFetch<{actor:Actor}>('/saasowner/login',{method:'POST',body:{username,password},redirectOnUnauthorized:false}),onSuccess:(r)=>{setLoginError('');setLogged(true);qc.invalidateQueries({queryKey:['saasowner-bootstrap']})},onError:(err)=>{setLoginError((err as Error).message)}})
  const requestPasswordReset=useMutation({mutationFn:()=>apiFetch<{sent:boolean}>('/saasowner/forgot-password/request',{method:'POST',body:{username:forgotUsername,whatsapp:forgotWhatsapp},redirectOnUnauthorized:false}),onSuccess:r=>{setForgotStep(2);setForgotNotice(r.message)},onError:()=>setForgotNotice('')})
  const resetPassword=useMutation({mutationFn:()=>apiFetch<{actor:Actor}>('/saasowner/forgot-password/reset',{method:'POST',body:{username:forgotUsername,whatsapp:forgotWhatsapp,otp:forgotOtp,new_password:forgotNewPassword},redirectOnUnauthorized:false}),onSuccess:()=>{setForgotOpen(false);setForgotStep(1);setForgotNotice('');setForgotOtp('');setForgotNewPassword('');setLogged(true);qc.invalidateQueries({queryKey:['saasowner-bootstrap']})}})
  useEffect(()=>{if(!logged){void apiFetch<Bootstrap>('/saasowner/bootstrap',{redirectOnUnauthorized:false}).then(()=>setLogged(true)).catch(()=>{})}},[logged])
  if(!logged){
    return <main className="min-h-screen bg-slate-950 p-4 text-slate-100">
      <div className="mx-auto mt-[12vh] max-w-md">
        <div className="mb-8 text-center"><div className="text-2xl font-black text-teal-nos">Nalarist OS</div><div className="mt-1 text-xs text-slate-400">Platform SaaS Manajemen Sekolah</div></div>
        <Card className="bg-slate-900 p-6">
          <div className="mb-5 flex items-center gap-3"><ShieldCheck className="text-teal-400"/><div><div className="text-lg font-extrabold">SaaS Cockpit</div><div className="text-xs text-slate-400">Kantor Pusat • 3 Role Internal</div></div></div>
          <div className="space-y-3">
            <Input value={username} onChange={e=>setUsername(e.target.value)} placeholder="Username internal" className="bg-slate-950"/>
            <div className="relative">
              <Input type={showPassword?'text':'password'} value={password} onChange={e=>setPassword(e.target.value)} placeholder="Password" className="bg-slate-950 pr-10"/>
              <button type="button" onClick={()=>setShowPassword(!showPassword)} aria-label={showPassword?'Sembunyikan password':'Tampilkan password'} className="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-200"><span className="sr-only">{showPassword?'Sembunyikan password':'Tampilkan password'}</span>{showPassword?<EyeOff size={16}/>:<Eye size={16}/>}</button>
            </div>
            {(loginError||login.error)&&<div className="rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-sm text-red-300">{loginError||(login.error as Error).message}</div>}
            <Button className="w-full" disabled={login.isPending||!username||!password} onClick={()=>login.mutate()}><LockKeyhole size={14}/> Masuk Cockpit</Button>
            <button type="button" className="w-full text-center text-sm font-medium text-teal-300 hover:text-teal-200" onClick={()=>{setForgotUsername(username);setForgotOpen(!forgotOpen);setForgotStep(1);setForgotNotice('')}}>Lupa Password?</button>
            {forgotOpen&&<div className="space-y-3 rounded-xl border border-slate-700 bg-slate-950 p-4">
              <div className="font-semibold">{forgotStep===1?'Reset password via WhatsApp':'Masukkan kode OTP'}</div>
              {forgotStep===1?<>
                <Input value={forgotUsername} onChange={e=>setForgotUsername(e.target.value)} autoComplete="username" placeholder="Username internal"/>
                <Input value={forgotWhatsapp} onChange={e=>setForgotWhatsapp(e.target.value)} autoComplete="tel" placeholder="Nomor WhatsApp terdaftar (62851... / 0851...)"/>
                <Button className="w-full" disabled={requestPasswordReset.isPending||!forgotUsername.trim()||!forgotWhatsapp.trim()} onClick={()=>{setForgotNotice('');requestPasswordReset.mutate()}}>{requestPasswordReset.isPending?'Mengirim kode…':'Kirim Kode OTP WhatsApp'}</Button>
              </>:<>
                <p className="text-xs text-slate-400">{forgotNotice||'Masukkan kode 6 digit yang dikirim ke WhatsApp terdaftar.'}</p>
                <Input value={forgotOtp} onChange={e=>setForgotOtp(e.target.value.replace(/\D/g,'').slice(0,6))} inputMode="numeric" autoComplete="one-time-code" placeholder="Kode OTP 6 digit"/>
                <div className="relative">
                  <Input type={forgotShowPassword?'text':'password'} value={forgotNewPassword} onChange={e=>setForgotNewPassword(e.target.value)} autoComplete="new-password" placeholder="Password baru (minimal 8 karakter)" className="pr-10"/>
                  <button type="button" onClick={()=>setForgotShowPassword(!forgotShowPassword)} aria-label={forgotShowPassword?'Sembunyikan password baru':'Tampilkan password baru'} className="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-200"><span className="sr-only">{forgotShowPassword?'Sembunyikan password baru':'Tampilkan password baru'}</span>{forgotShowPassword?<EyeOff size={16}/>:<Eye size={16}/>}</button>
                </div>
                <Button className="w-full" disabled={resetPassword.isPending||forgotOtp.length!==6||forgotNewPassword.length<8} onClick={()=>resetPassword.mutate()}>{resetPassword.isPending?'Mereset password…':'Reset Password & Masuk'}</Button>
                <button type="button" className="w-full text-center text-xs text-slate-400 hover:text-slate-200" onClick={()=>{setForgotStep(1);setForgotNotice('');setForgotOtp('')}}>Kirim ulang / ubah nomor</button>
              </>}
              {(requestPasswordReset.error||resetPassword.error)&&<div className="rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-sm text-red-300">{((resetPassword.error||requestPasswordReset.error) as Error).message}</div>}
            </div>}
          </div>
        </Card>
        <div className="mt-6 text-center text-xs text-slate-400"><p>Demo sekolah: <a href="https://demo.nalarist-os.duckdns.org/auth" className="font-semibold text-teal-nos hover:underline">demo.nalarist-os.duckdns.org</a></p><p className="mt-2"><a href="https://nalarist-os.duckdns.org/app/public/landing" className="text-teal-nos hover:underline">Kembali ke Landing Page</a></p></div>
      </div>
    </main>
  }
  if(boot.isLoading)return <div className="p-8 text-sm text-slate-400">Memuat cockpit SaaS…</div>
  if(boot.error||!boot.data)return <div className="p-8 text-sm text-red-500">{(boot.error as Error|null)?.message||'Sesi tidak tersedia.'}</div>
  const actor=boot.data.actor
  const packages=packageQuery.data??boot.data.overview.packages??[]
  const canAccounting=actor.role==='owner'||actor.role==='accounting'
  const canOps=actor.role==='owner'||actor.role==='staff_ops'
  const activeTickets=(helpdeskSummary.data??[]).filter(ticket=>ticket.status==='open'||ticket.status==='in_progress').length
  const activePartnerCount=(partnerSummary.data??[]).filter(partner=>partner.active).length
  const cashBadge=boot.data.overview.accounting_summary
    ? new Intl.NumberFormat('id-ID',{notation:'compact',maximumFractionDigits:1}).format(boot.data.overview.accounting_summary.cash_collected_month)
    : 'Kas'
  const tabs:Array<{id:string;title:string;description:string;icon:LucideIcon;badge:string;allowed:boolean}>= [
    {id:'ringkasan',title:'Ringkasan & KPI Bisnis',description:'Pantau tenant, pendapatan berulang, kas masuk, kredit AI, dan risiko churn.',icon:BarChart3,badge:String(boot.data.overview.tenant_counts.active),allowed:true},
    {id:'packages',title:'Katalog Paket & Harga',description:'Kelola paket berlangganan, harga, kapasitas, kuota AI, dan fitur.',icon:Package,badge:String(packages.filter(item=>packageFlag(item.is_active)).length),allowed:actor.role==='owner'},
    {id:'tenant',title:'Onboarding & Daftar Tenant',description:'Provision sekolah baru dan kelola akses serta status tenant.',icon:Building2,badge:String(boot.data.overview.tenant_counts.total),allowed:actor.role==='owner'},
    {id:'crm',title:'CRM & Funneling Prospek',description:'Catat prospek, minat paket, dan tindak lanjut penjualan.',icon:UserPlus,badge:leadSummary.isError?'!':String(leadSummary.data?.length??0),allowed:canOps||actor.role==='accounting'},
    {id:'helpdesk',title:'Helpdesk SLA & Live Chat',description:'Tangani tiket tenant, percakapan, dan target layanan.',icon:LifeBuoy,badge:helpdeskSummary.isError?'!':String(activeTickets),allowed:canOps},
    {id:'mitra',title:'Mitra, Affiliator & Komisi',description:'Kelola mitra referral, komisi, dompet direct atau tabungan, dan pencairan.',icon:Handshake,badge:partnerSummary.isError?'!':String(activePartnerCount),allowed:canAccounting||canOps},
    {id:'keuangan',title:'Keuangan, Billing & Kasbon',description:'Buat quotation, invoice, receipt, payroll, kasbon, dan laporan.',icon:CreditCard,badge:cashBadge,allowed:canAccounting||actor.role==='staff_ops'},
    {id:'legal',title:'Dokumen Legal & Kontrak',description:'Kelola dokumen kontrak dan status legal tenant.',icon:ScrollText,badge:String(boot.data.overview.tenants.length),allowed:canAccounting||actor.role==='owner'},
    {id:'audit',title:'Audit Log Keamanan',description:'Telusuri jejak aksi, perubahan, aktor, dan aktivitas keuangan.',icon:FileText,badge:String(boot.data.overview.audit_logs?.length??0),allowed:canAccounting},
    {id:'teknis',title:'Cockpit Teknis & Kesehatan Server',description:'Pantau telemetri server, koneksi database, disk, WA Bridge, dan log error.',icon:Activity,badge:'LIVE',allowed:actor.role==='owner'},
  ]
  const activeMenu=tabs.find(item=>item.id===tab&&item.allowed)
  const summaryErrors=[
    leadSummary.isError?`CRM: ${(leadSummary.error as Error).message}`:null,
    helpdeskSummary.isError?`Helpdesk: ${(helpdeskSummary.error as Error).message}`:null,
    partnerSummary.isError?`Mitra: ${(partnerSummary.error as Error).message}`:null,
  ].filter((message):message is string=>message!==null)
  return (
    <main className="min-h-screen bg-slate-950 p-4 text-slate-100">
      <div className="mx-auto max-w-7xl space-y-5">
        <header className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-800 bg-slate-900 p-4">
          <div><div className="text-xl font-extrabold"><span className="text-teal-nos">Nalarist</span> OS Cockpit</div><div className="text-xs text-slate-400">SaaS Backoffice • {actor.nama} • {actor.role}</div></div>
          <div className="flex items-center gap-2"><Badge tone={actor.role==='owner'?'danger':actor.role==='accounting'?'info':'neutral'}>{actor.role}</Badge><Button size="sm" variant="outline" onClick={()=>window.location.assign('/logout')}><LogOut size={14}/> Keluar</Button></div>
        </header>
        {!activeMenu?<section>
          <div className="mb-5"><h1 className="text-2xl font-black tracking-tight">Menu Utama Cockpit</h1><p className="mt-1 text-sm text-slate-400">Pilih modul untuk membuka ruang kerja. Menu disesuaikan dengan akses role {actor.role}.</p></div>
          {summaryErrors.length>0&&<div role="alert" className="mb-4 rounded-xl border border-amber-700/60 bg-amber-950/40 p-3 text-sm text-amber-200">Sebagian badge ringkasan tidak dapat dimuat: {summaryErrors.join(' • ')}</div>}
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            {tabs.filter(item=>item.allowed).map(item=>{
              const Icon=item.icon
              return <button key={item.id} type="button" onClick={()=>setTab(item.id)} className="group relative flex min-h-48 cursor-pointer flex-col items-center rounded-2xl border border-slate-800 bg-slate-900 px-4 py-5 text-center shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-teal-500/40 hover:bg-slate-900/90 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500" aria-label={`Buka ${item.title}`}>
                <span className="absolute right-3 top-3 min-w-8 rounded-full border border-slate-700 bg-slate-950 px-2 py-1 text-[11px] font-bold text-slate-200">{item.badge}</span>
                <span className="mb-4 grid h-16 w-16 place-items-center rounded-2xl bg-gradient-to-br from-teal-400/20 to-cyan-500/10 text-teal-300 ring-1 ring-teal-300/20 transition group-hover:scale-105"><Icon size={28} strokeWidth={1.8}/></span>
                <span className="text-sm font-bold leading-snug">{item.title}</span>
                <span className="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-400">{item.description}</span>
              </button>
            })}
          </div>
        </section>:<section className="space-y-5">
          <header className="flex flex-col gap-3 border-b border-slate-800 pb-4 sm:flex-row sm:items-center">
            <Button size="sm" variant="outline" onClick={()=>setTab(null)} className="w-fit">← Kembali ke Menu Cockpit</Button>
            <div className="min-w-0 flex-1 sm:border-l sm:border-slate-800 sm:pl-4"><h1 className="text-xl font-extrabold">{activeMenu.title}</h1><p className="mt-0.5 text-sm text-slate-400">{activeMenu.description}</p></div>
          </header>
          {tab==='ringkasan'&&<Ringkasan data={boot.data.overview} role={actor.role}/>}
          {tab==='audit'&&canAccounting&&<AuditLogPanel role={actor.role}/>}
          {tab==='tenant'&&actor.role==='owner'&&<TenantPanel packages={packages}/>}
          {tab==='packages'&&actor.role==='owner'&&<PackageCatalogPanel packages={packages} loading={packageQuery.isLoading} error={packageQuery.error as Error|null}/>}
          {tab==='crm'&&<CrmPanel packages={packages}/>}
          {tab==='helpdesk'&&<HelpdeskPanel/>}
          {tab==='mitra'&&<MitraPanel canAccounting={canAccounting} packages={packages}/>}
          {tab==='keuangan'&&<KeuanganPanel role={actor.role} packages={packages}/>}
          {tab==='legal'&&<LegalPanel tenants={boot.data.overview.tenants}/>}
          {tab==='teknis'&&actor.role==='owner'&&<TeknisPanel tenants={boot.data.overview.tenants}/>}
        </section>}
      </div>
    </main>
  )
}

function TenantPanel({packages}:{packages:SaasPackage[]}){
  const qc=useQueryClient()
  const [school,setSchool]=useState('')
  const [code,setCode]=useState('')
  const [subdomain,setSubdomain]=useState('')
  const [adminUsername,setAdminUsername]=useState('')
  const [adminPassword,setAdminPassword]=useState('')
  const [packageCode,setPackageCode]=useState('')
  const [studentCapacity,setStudentCapacity]=useState('')
  const [monthlyPrice,setMonthlyPrice]=useState('')
  const [setupFee,setSetupFee]=useState('')
  const options=useQuery({queryKey:['saasowner-tenant-options'],queryFn:async()=> (await apiFetch<TenantOptions>('/saasowner/tenant/options')).data})
  const selectedPackage=packages.find(packageItem=>packageItem.package_code===packageCode)
  const validPackageOverrides=[studentCapacity,monthlyPrice,setupFee].every(value=>Number.isFinite(Number(value))&&Number(value)>=0)
  const provision=useMutation({
    mutationFn:()=>apiFetch<{tenant_id:number;domain:string;db_name:string;ssl_status:string}>('/saasowner/tenant/provision',{method:'POST',body:{nama_sekolah:school,kode_tenant:code,subdomain,admin_username:adminUsername,admin_password:adminPassword,package_id:Number(selectedPackage?.id)||0,package_code:selectedPackage?.package_code,student_capacity:Number(studentCapacity)||0,ai_quota_monthly:selectedPackage?.ai_quota_monthly,price_monthly:Number(monthlyPrice)||0,setup_fee:Number(setupFee)||0,full_features:true}}),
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
        <Select className={ownerSelectClass} value={packageCode} onChange={e=>{const code=e.target.value;setPackageCode(code);const item=packages.find(pkg=>pkg.package_code===code);setStudentCapacity(item?String(item.max_siswa):'');setMonthlyPrice(item?String(item.price_monthly):'');setSetupFee(item?String(item.setup_fee):'')}} disabled={!packages.length}>
          <option value="">Pilih paket</option>
          {packages.filter(item=>packageFlag(item.is_active)).map(p=><option key={p.id} value={p.package_code}>{p.package_name} ({Number(p.max_siswa)===0?'Unlimited':Number(p.max_siswa).toLocaleString('id-ID')} siswa) • {formatRupiah(p.price_monthly)}/bulan</option>)}
        </Select>
        {selectedPackage&&<div className="grid gap-2 sm:grid-cols-3">
          <label className="text-xs text-slate-400">Kapasitas siswa (0 = unlimited)<Input className="mt-1" type="number" min="0" value={studentCapacity} onChange={e=>setStudentCapacity(e.target.value)}/></label>
          <label className="text-xs text-slate-400">Harga bulanan (dapat disesuaikan)<Input className="mt-1" type="number" min="0" value={monthlyPrice} onChange={e=>setMonthlyPrice(e.target.value)}/></label>
          <label className="text-xs text-slate-400">Biaya setup (dapat disesuaikan)<Input className="mt-1" type="number" min="0" value={setupFee} onChange={e=>setSetupFee(e.target.value)}/></label>
          <p className="text-xs leading-5 text-slate-400 sm:col-span-3">Kuota AI {selectedPackage.ai_quota_monthly}/bulan • Harga tahunan {formatRupiah(selectedPackage.price_annual)} • {packageFlag(selectedPackage.include_custom_domain)?'Bonus custom domain':''}{packageFlag(selectedPackage.include_exambrowser)?' • ExamBrowser':''}</p>
        </div>}
        <Input value={adminUsername} onChange={e=>setAdminUsername(e.target.value)} autoComplete="off" placeholder="Username admin sekolah"/>
        <Input type="password" value={adminPassword} onChange={e=>setAdminPassword(e.target.value)} autoComplete="new-password" minLength={12} placeholder="Password awal (minimal 12 karakter)"/>
        <p className="text-xs leading-5 text-amber-300">Tenant dibuat sebagai trial. Bagikan password melalui kanal terpisah dan minta admin menggantinya saat pertama masuk.</p>
        {options.error&&<div className="text-sm text-red-300">{(options.error as Error).message}</div>}
        {provision.error&&<div className="text-sm text-red-300">{(provision.error as Error).message}</div>}
        {provision.data&&<div className="rounded-lg border border-amber-700 bg-amber-950 p-3 text-sm text-amber-200">{provision.data.message}<div className="mt-1 font-mono text-xs">{provision.data.data.domain} • {provision.data.data.db_name} • TLS: {provision.data.data.ssl_status}</div></div>}
        <Button className="w-full" disabled={!options.data?.wildcard_tls_ready||provision.isPending||!school.trim()||!code||!subdomain||!selectedPackage||!validPackageOverrides||!adminUsername||adminPassword.length<12||!baseDomain} onClick={()=>provision.mutate()}>{provision.isPending?'Menyiapkan tenant…':'Provision Tenant Trial'}</Button>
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

function Ringkasan({data,role}:{data:Bootstrap['overview'];role:Role}){
  const activeTenants=data.tenants.filter(tenant=>tenant.status==='active')
  const accounting=data.accounting_summary
  const creditRows=data.ai_credits??[]
  return (
    <div className="grid gap-4 lg:grid-cols-4">
      {Object.entries(data.tenant_counts).map(([k,v])=>(
        <Card key={k} className="border-slate-800 bg-slate-900 p-4"><div className="text-xs text-slate-400">{k.replace(/_/g,' ')}</div><div className="mt-1 text-2xl font-extrabold">{v}</div></Card>
      ))}
      {(role==='owner'||role==='accounting')&&accounting&&<>
        <KpiCard label="MRR — Pendapatan Berulang Bulanan" value={formatRupiah(accounting.mrr)}/>
        <KpiCard label="ARR — Pendapatan Berulang Tahunan" value={formatRupiah(accounting.arr)}/>
        <KpiCard label="Cash Collected — Kas Masuk Riil" value={formatRupiah(accounting.cash_collected_total)} detail={`${accounting.ym}: ${formatRupiah(accounting.cash_collected_month)}`}/>
        <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-4">
          <CardHeader>Rincian Kas Masuk</CardHeader>
          <div className="mt-3 grid gap-2 sm:grid-cols-4">{Object.entries(accounting.cash_breakdown).map(([key,value])=><WalletMetric key={key} label={cashBreakdownLabel(key)} value={formatRupiah(value)}/>)}</div>
        </Card>
      </>}
      {(role==='owner'||role==='accounting')&&<AiCreditPanel rows={creditRows}/>}
      <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-4">
        <CardHeader>Sekolah Tenant Aktif ({activeTenants.length})</CardHeader>
        <div className="mt-3 divide-y divide-slate-800">
          {activeTenants.map(tenant=><div key={tenant.id} className="flex flex-wrap items-center justify-between gap-3 py-3"><div><div className="font-semibold">{tenant.nama_sekolah}</div><div className="mt-0.5 text-xs text-slate-400">{tenant.kode_tenant} • {tenant.primary_domain||'Belum ada domain utama aktif'}</div></div><TenantActions tenantId={tenant.id} primaryDomain={tenant.primary_domain} owner={role==='owner'} reason="Akses bantuan tenant dari Ringkasan SaaS Owner"/></div>)}
          {activeTenants.length===0&&<div className="py-4 text-sm text-slate-400">Belum ada tenant aktif.</div>}
        </div>
      </Card>
      <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-4">
        <CardHeader>Early-Warning Churn &gt;14 Hari</CardHeader>
        <div className="divide-y divide-slate-800">
          {data.churn_risk.map((r)=><div key={r.kode_tenant} className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"><div>{r.nama_sekolah} • {r.kode_tenant} • {r.last_activity||'tidak ada aktivitas'}</div><TenantActions tenantId={r.tenant_id} primaryDomain={r.primary_domain} owner={role==='owner'} reason="Tindak lanjut EWS dari Ringkasan SaaS Owner"/></div>)}
          {data.churn_risk.length===0&&<div className="py-3 text-xs text-slate-400">Tidak ada tenant berisiko terdeteksi.</div>}
        </div>
      </Card>
    </div>
  )
}

function KpiCard({label,value,detail}:{label:string;value:string;detail?:string}){
  return <Card className="border-slate-800 bg-slate-900 p-4"><div className="text-xs text-slate-400">{label}</div><div className="mt-2 text-xl font-extrabold">{value}</div>{detail&&<div className="mt-1 text-xs text-slate-500">{detail}</div>}</Card>
}

function AiCreditPanel({rows}:{rows:AiCreditSummary[]}){
  const qc=useQueryClient()
  const [tenantId,setTenantId]=useState('')
  const [credits,setCredits]=useState('')
  const topup=useMutation({mutationFn:()=>apiFetch('/saasowner/ai-credits/topup',{method:'POST',body:{tenant_id:Number(tenantId),credits:Number(credits)}}),onSuccess:()=>{setCredits('');void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})}})
  return <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-4">
    <CardHeader>Kuota Paket & Saldo Top-Up AI</CardHeader>
    <p className="mt-1 text-xs text-slate-400">Pemakaian menggunakan kuota paket bulanan terlebih dahulu, lalu saldo Top-Up yang tidak kedaluwarsa.</p>
    {topup.error&&<p role="alert" className="mt-2 text-sm text-red-300">{(topup.error as Error).message}</p>}
    <div className="mt-3 grid gap-3 md:grid-cols-[1fr_180px_auto]">
      <Select className={ownerSelectClass} value={tenantId} onChange={event=>setTenantId(event.target.value)}><option value="">Pilih tenant aktif untuk Top-Up</option>{rows.map(row=><option key={row.tenant_id} value={row.tenant_id}>{row.nama_sekolah} • {row.kode_tenant}</option>)}</Select>
      <Input type="number" min="1" step="1" value={credits} onChange={event=>setCredits(event.target.value)} placeholder="Jumlah kredit"/>
      <Button size="sm" disabled={topup.isPending||!tenantId||!Number.isInteger(Number(credits))||Number(credits)<=0} onClick={()=>topup.mutate()}>{topup.isPending?'Menambahkan…':'Tambah Top-Up AI'}</Button>
    </div>
    <div className="mt-4 space-y-3">
      {rows.map(row=><div key={row.tenant_id} className="rounded-lg border border-slate-800 bg-slate-950 p-3">
        <div className="flex flex-wrap items-center justify-between gap-2"><div className="font-semibold">{row.nama_sekolah} <span className="text-xs font-normal text-slate-400">• {row.kode_tenant}</span></div><div className="text-xs text-slate-300">Total tersedia: <b>{Number(row.total_available_credits).toLocaleString('id-ID')}</b></div></div>
        <div className="mt-2 grid gap-2 sm:grid-cols-4"><WalletMetric label="Kuota Paket Bulanan" value={Number(row.package_quota_monthly).toLocaleString('id-ID')}/><WalletMetric label="Kuota Terpakai" value={Number(row.package_quota_used).toLocaleString('id-ID')}/><WalletMetric label="Kuota Paket Tersisa" value={Number(row.package_quota_remaining).toLocaleString('id-ID')}/><WalletMetric label="Saldo Top-Up (non-ekspirasi)" value={Number(row.topup_balance).toLocaleString('id-ID')}/></div>
        {!!row.ai_credit_ledger.length&&<div className="mt-3 space-y-1">{row.ai_credit_ledger.slice(0,5).map(entry=><div key={entry.id} className="flex flex-wrap justify-between gap-2 text-[11px] text-slate-400"><span>{entry.description||entry.entry_type} • {entry.source_bucket==='package_quota'?'Kuota paket':'Top-Up'}</span><span>{entry.credits_delta>0?'+':''}{entry.credits_delta} • {formatDate(entry.created_at)}</span></div>)}</div>}
      </div>)}
      {!rows.length&&<p className="text-sm text-slate-400">Belum ada tenant aktif untuk ditampilkan.</p>}
    </div>
  </Card>
}

function AuditLogPanel({role}:{role:Role}){
  const [keyword,setKeyword]=useState('')
  const [category,setCategory]=useState('all')
  const logs=useQuery({queryKey:['saasowner-audit-logs',role,keyword,category],queryFn:async()=>{const params=new URLSearchParams({q:keyword,category,limit:'200'});return(await apiFetch<{items:AuditLog[]}>(`/saasowner/audit-logs?${params.toString()}`)).data.items}})
  return <Card className="border-slate-800 bg-slate-900 p-4">
    <CardHeader>Audit Log (`saas_owner_audit_logs`)</CardHeader>
    <p className="mt-1 text-xs text-slate-400">{role==='accounting'?'Role Accounting hanya melihat aktivitas keuangan dan pencairan.':'Log mutasi Cockpit terbaru.'}</p>
    <div className="mt-3 grid gap-2 sm:grid-cols-[1fr_220px]">
      <Input value={keyword} onChange={event=>setKeyword(event.target.value)} placeholder="Cari aktor, aksi, target, atau ringkasan"/>
      <Select className={ownerSelectClass} value={category} onChange={event=>setCategory(event.target.value)}><option value="all">Semua kategori</option><option value="financial">Keuangan</option><option value="tenant">Tenant</option><option value="package">Paket</option><option value="access">Akses / Impersonasi</option></Select>
    </div>
    {logs.error&&<p role="alert" className="mt-3 text-sm text-red-300">{(logs.error as Error).message}</p>}
    <div className="mt-3 overflow-x-auto">
      <table className="w-full min-w-[780px] text-left text-xs"><thead className="text-slate-400"><tr><th className="p-2">Waktu</th><th className="p-2">Aktor</th><th className="p-2">Role</th><th className="p-2">Aksi</th><th className="p-2">Target</th><th className="p-2">Ringkasan</th></tr></thead>
        <tbody className="divide-y divide-slate-800">{(logs.data??[]).map(item=><tr key={item.id}><td className="whitespace-nowrap p-2">{formatDateTime(item.created_at)}</td><td className="p-2">{item.actor_name||'System'}</td><td className="p-2">{item.actor_role||'system'}</td><td className="p-2">{item.action}</td><td className="p-2">{item.target_type} • {item.target_id}</td><td className="max-w-sm p-2">{item.summary}</td></tr>)}</tbody>
      </table>
      {!logs.isLoading&&!logs.error&&(logs.data??[]).length===0&&<p className="py-6 text-center text-sm text-slate-400">Tidak ada log yang cocok.</p>}
    </div>
  </Card>
}

function emptyPackageForm():PackageForm{
  return {package_code:'',package_name:'',tagline:'',target_segment:'',price_monthly:'0',price_annual:'0',setup_fee:'0',max_siswa:'0',ai_quota_monthly:'0',include_custom_domain:false,include_exambrowser:false,features:'',badge_text:'',is_highlighted:false,sort_order:'0',is_active:true}
}

function packageToForm(item:SaasPackage):PackageForm{
  return {id:Number(item.id),package_code:item.package_code,package_name:item.package_name,tagline:item.tagline??'',target_segment:item.target_segment??'',price_monthly:String(item.price_monthly),price_annual:String(item.price_annual),setup_fee:String(item.setup_fee),max_siswa:String(item.max_siswa),ai_quota_monthly:String(item.ai_quota_monthly),include_custom_domain:packageFlag(item.include_custom_domain),include_exambrowser:packageFlag(item.include_exambrowser),features:Array.isArray(item.features)?item.features.join('\n'):'',badge_text:item.badge_text??'',is_highlighted:packageFlag(item.is_highlighted),sort_order:String(item.sort_order),is_active:packageFlag(item.is_active)}
}

function PackageCatalogPanel({packages,loading,error}:{packages:SaasPackage[];loading:boolean;error:Error|null}){
  const qc=useQueryClient()
  const [dialogOpen,setDialogOpen]=useState(false)
  const [draft,setDraft]=useState<PackageForm>(emptyPackageForm)
  const save=useMutation({mutationFn:()=>apiFetch('/saasowner/packages/save',{method:'POST',body:{
    ...draft,
    package_code:draft.package_code.trim(),
    package_name:draft.package_name.trim(),
    tagline:draft.tagline.trim()||null,
    target_segment:draft.target_segment.trim()||null,
    price_monthly:Number(draft.price_monthly),
    price_annual:Number(draft.price_annual),
    setup_fee:Number(draft.setup_fee),
    max_siswa:Number(draft.max_siswa),
    ai_quota_monthly:Number(draft.ai_quota_monthly),
    features:draft.features.split('\n').map(feature=>feature.trim()).filter(Boolean),
    badge_text:draft.badge_text.trim()||null,
    sort_order:Number(draft.sort_order),
    include_custom_domain:draft.include_custom_domain?1:0,
    include_exambrowser:draft.include_exambrowser?1:0,
    is_highlighted:draft.is_highlighted?1:0,
    is_active:draft.is_active?1:0,
  }}),onSuccess:()=>{setDialogOpen(false);setDraft(emptyPackageForm());void qc.invalidateQueries({queryKey:['saasowner-packages']});void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})}})
  const toggle=useMutation({mutationFn:(item:SaasPackage)=>apiFetch('/saasowner/packages/toggle',{method:'POST',body:{id:Number(item.id),is_active:!packageFlag(item.is_active)}}),onSuccess:()=>{void qc.invalidateQueries({queryKey:['saasowner-packages']});void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})}})
  const remove=useMutation({mutationFn:(item:SaasPackage)=>apiFetch('/saasowner/packages/delete',{method:'POST',body:{id:Number(item.id)}}),onSuccess:()=>{void qc.invalidateQueries({queryKey:['saasowner-packages']});void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})}})
  const updateDraft=<K extends keyof PackageForm>(key:K,value:PackageForm[K])=>setDraft(current=>({...current,[key]:value}))
  const openNew=()=>{setDraft(emptyPackageForm());setDialogOpen(true)}
  const openEdit=(item:SaasPackage)=>{setDraft(packageToForm(item));setDialogOpen(true)}
  return <div className="space-y-4">
    <Card className="border-slate-800 bg-slate-900 p-4">
      <div className="flex flex-wrap items-center justify-between gap-3"><div><CardHeader>Katalog Paket & Harga (saas_packages)</CardHeader><p className="mt-1 text-xs text-slate-400">Paket, kapasitas, kuota, fitur, dan harga dikelola dari katalog database.</p></div><Button onClick={openNew}>+ Tambah Paket Baru</Button></div>
      {(error||save.error||toggle.error||remove.error)&&<p role="alert" className="mt-3 text-sm text-red-300">{((error||save.error||toggle.error||remove.error) as Error).message}</p>}
      {loading&&<p className="mt-4 text-sm text-slate-400">Memuat katalog paket…</p>}
      <div className="mt-4 overflow-x-auto">
        <table className="min-w-[1180px] w-full border-collapse text-left text-xs">
          <thead><tr className="border-b border-slate-700 text-slate-400">{['Kode Paket','Nama Paket','Tagline / Segmen','Harga Bulanan','Harga Tahunan','Biaya Setup','Max Siswa','Kuota AI/bln','Domain / ExamBrowser','Urutan','Status','Aksi'].map(label=><th key={label} className="px-2 py-3 font-semibold">{label}</th>)}</tr></thead>
          <tbody>{packages.map(item=><tr key={item.id} className="border-b border-slate-800 align-top">
            <td className="px-2 py-3 font-mono">{item.package_code}</td><td className="px-2 py-3 font-semibold">{item.package_name}</td><td className="px-2 py-3">{item.tagline||item.target_segment||'—'}</td>
            <td className="px-2 py-3">{formatRupiah(item.price_monthly)}</td><td className="px-2 py-3">{formatRupiah(item.price_annual)}</td><td className="px-2 py-3">{formatRupiah(item.setup_fee)}</td>
            <td className="px-2 py-3">{Number(item.max_siswa)===0?'Unlimited':Number(item.max_siswa).toLocaleString('id-ID')}</td><td className="px-2 py-3">{item.ai_quota_monthly}</td>
            <td className="px-2 py-3">{packageFlag(item.include_custom_domain)?'Domain':''}{packageFlag(item.include_custom_domain)&&packageFlag(item.include_exambrowser)?' / ':''}{packageFlag(item.include_exambrowser)?'ExamBrowser':''}{!packageFlag(item.include_custom_domain)&&!packageFlag(item.include_exambrowser)?'—':''}</td>
            <td className="px-2 py-3">{item.sort_order}</td><td className="px-2 py-3"><Badge tone={packageFlag(item.is_active)?'success':'neutral'}>{packageFlag(item.is_active)?'Aktif':'Nonaktif'}</Badge></td>
            <td className="px-2 py-3"><div className="flex gap-1"><Button size="sm" variant="outline" onClick={()=>openEdit(item)}>Edit</Button><Button size="sm" variant="outline" disabled={toggle.isPending} onClick={()=>toggle.mutate(item)}>{packageFlag(item.is_active)?'Nonaktifkan':'Aktifkan'}</Button><Button size="sm" variant="danger" disabled={remove.isPending} onClick={()=>{if(window.confirm(`Hapus paket ${item.package_name}?`))remove.mutate(item)}}>Hapus</Button></div></td>
          </tr>)}</tbody>
        </table>
        {!loading&&packages.length===0&&<p className="py-8 text-center text-sm text-slate-400">Belum ada paket di katalog.</p>}
      </div>
    </Card>
    {dialogOpen&&<div role="dialog" aria-modal="true" aria-label={draft.id?'Edit Paket':'Tambah Paket Baru'} className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" onClick={()=>setDialogOpen(false)}>
      <div className="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-slate-700 bg-slate-900 p-5 shadow-2xl" onClick={event=>event.stopPropagation()}>
        <div className="flex items-center justify-between gap-3"><h3 className="text-lg font-bold">{draft.id?'Edit Paket':'Tambah Paket Baru'}</h3><Button size="sm" variant="outline" onClick={()=>setDialogOpen(false)}>Tutup</Button></div>
        <div className="mt-4 grid gap-3 sm:grid-cols-2">
          <label className="text-xs text-slate-400">Kode Paket<Input className="mt-1" value={draft.package_code} onChange={event=>updateDraft('package_code',event.target.value)} placeholder="kode-paket"/></label>
          <label className="text-xs text-slate-400">Nama Paket<Input className="mt-1" value={draft.package_name} onChange={event=>updateDraft('package_name',event.target.value)} placeholder="Nama paket"/></label>
          <label className="text-xs text-slate-400">Tagline<Input className="mt-1" value={draft.tagline} onChange={event=>updateDraft('tagline',event.target.value)} /></label>
          <label className="text-xs text-slate-400">Segmen Sasaran<Input className="mt-1" value={draft.target_segment} onChange={event=>updateDraft('target_segment',event.target.value)} /></label>
          <label className="text-xs text-slate-400">Harga Bulanan<Input className="mt-1" type="number" min="0" value={draft.price_monthly} onChange={event=>updateDraft('price_monthly',event.target.value)} /></label>
          <label className="text-xs text-slate-400">Harga Tahunan<Input className="mt-1" type="number" min="0" value={draft.price_annual} onChange={event=>updateDraft('price_annual',event.target.value)} /></label>
          <label className="text-xs text-slate-400">Biaya Setup<Input className="mt-1" type="number" min="0" value={draft.setup_fee} onChange={event=>updateDraft('setup_fee',event.target.value)} /></label>
          <label className="text-xs text-slate-400">Max Siswa (0 = unlimited)<Input className="mt-1" type="number" min="0" value={draft.max_siswa} onChange={event=>updateDraft('max_siswa',event.target.value)} /></label>
          <label className="text-xs text-slate-400">Kuota AI Bulanan<Input className="mt-1" type="number" min="0" value={draft.ai_quota_monthly} onChange={event=>updateDraft('ai_quota_monthly',event.target.value)} /></label>
          <label className="text-xs text-slate-400">Badge<Input className="mt-1" value={draft.badge_text} onChange={event=>updateDraft('badge_text',event.target.value)} placeholder="Populer"/></label>
          <label className="text-xs text-slate-400">Urutan Tampil<Input className="mt-1" type="number" min="0" value={draft.sort_order} onChange={event=>updateDraft('sort_order',event.target.value)} /></label>
          <label className="text-xs text-slate-400 sm:col-span-2">Fitur (satu per baris)<Textarea className="mt-1" rows={5} value={draft.features} onChange={event=>updateDraft('features',event.target.value)} /></label>
          <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={draft.include_custom_domain} onChange={event=>updateDraft('include_custom_domain',event.target.checked)}/> Custom Domain</label>
          <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={draft.include_exambrowser} onChange={event=>updateDraft('include_exambrowser',event.target.checked)}/> ExamBrowser</label>
          <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={draft.is_highlighted} onChange={event=>updateDraft('is_highlighted',event.target.checked)}/> Highlight</label>
          <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={draft.is_active} onChange={event=>updateDraft('is_active',event.target.checked)}/> Paket Aktif</label>
        </div>
        {save.error&&<p role="alert" className="mt-3 text-sm text-red-300">{(save.error as Error).message}</p>}
        <div className="mt-4 flex justify-end gap-2"><Button variant="outline" onClick={()=>setDialogOpen(false)}>Batal</Button><Button disabled={save.isPending||!draft.package_code.trim()||!draft.package_name.trim()||[draft.price_monthly,draft.price_annual,draft.setup_fee,draft.max_siswa,draft.ai_quota_monthly,draft.sort_order].some(value=>!value.trim()||!Number.isFinite(Number(value))||Number(value)<0)} onClick={()=>save.mutate()}>{save.isPending?'Menyimpan…':'Simpan Paket'}</Button></div>
      </div>
    </div>}
  </div>
}

function TenantActions({tenantId,primaryDomain,owner,reason}:{tenantId:number;primaryDomain:string|null;owner:boolean;reason:string}){
  const appUrl=schoolAppUrl(primaryDomain)
  const impersonate=useMutation({
    mutationFn:(handoffTab:Window|null)=>apiFetch<{handoff_url:string}>('/saasowner/impersonate',{method:'POST',body:{tenant_id:tenantId,reason}}).then(result=>({result,handoffTab})),
    onSuccess:({result,handoffTab})=>{if(handoffTab)handoffTab.location.replace(result.data.handoff_url)},
    onError:(_error,handoffTab)=>handoffTab?.close(),
  })
  return <div className="flex flex-wrap items-center gap-2">
    <Button size="sm" variant="outline" disabled={!appUrl} onClick={()=>{if(appUrl)window.open(appUrl,'_blank','noopener,noreferrer')}}>Buka Sekolah ↗</Button>
    {owner&&<Button size="sm" variant="danger" disabled={!appUrl||impersonate.isPending} onClick={()=>{const tab=window.open('about:blank','_blank');if(tab)tab.opener=null;impersonate.mutate(tab)}}>{impersonate.isPending?'Menyiapkan akses…':'Masuk Admin (Impersonate)'}</Button>}
    {impersonate.error&&<span role="alert" className="text-xs text-red-300">{(impersonate.error as Error).message}</span>}
  </div>
}

function schoolAppUrl(primaryDomain:string|null):string|null{
  const host=(primaryDomain??'').trim().replace(/^https?:\/\//i,'').split('/')[0]
  if(!host||!/^[a-z0-9.-]+(?::\d+)?$/i.test(host))return null
  return`https://${host}/app`
}

function CrmPanel({packages}:{packages:SaasPackage[]}){
  const qc=useQueryClient()
  const leads=useQuery({
    queryKey:['saasowner-leads'],
    queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>('/saasowner/leads')).data.items,
  })
  const [nama,setNama]=useState('');const[jenjang,setJenjang]=useState('');const[pic,setPic]=useState('');const[wa,setWa]=useState('');const[students,setStudents]=useState('')
  const [packageCode,setPackageCode]=useState('')
  const selectedPackage=packages.find(packageItem=>packageItem.package_code===packageCode)
  const save=useMutation({mutationFn:()=>apiFetch('/saasowner/leads/save',{method:'POST',body:{nama_sekolah:nama,jenjang,jumlah_siswa:Number(students)||selectedPackage?.max_siswa||0,nama_pic:pic,no_wa:wa,paket_minat:packageCode,package_id:Number(selectedPackage?.id)||0,status:'lead_baru'}}),onSuccess:()=>{setNama('');setPic('');setWa('');setStudents('');setPackageCode('');void qc.invalidateQueries({queryKey:['saasowner-leads']})}})
  return (
    <div className="grid gap-4 lg:grid-cols-[380px_1fr]">
      <Card className="border-slate-800 bg-slate-900 p-4">
        <CardHeader>Prospek Sekolah Baru</CardHeader>
        <div className="mt-3 space-y-2">
          <Input value={nama} onChange={e=>setNama(e.target.value)} placeholder="Nama sekolah"/>
          <Select className={ownerSelectClass} value={jenjang} onChange={e=>setJenjang(e.target.value)}>
            <option value="">Jenjang</option><option value="MI">MI</option><option value="SMP">SMP</option><option value="SMA">SMA/MA</option><option value="SMK">SMK</option>
          </Select>
          <Select className={ownerSelectClass} value={packageCode} onChange={e=>{const code=e.target.value;setPackageCode(code);const item=packages.find(pkg=>pkg.package_code===code);setStudents(item&&Number(item.max_siswa)>0?String(item.max_siswa):'')}}>
            <option value="">Paket kapasitas yang diminati</option>{packages.filter(item=>packageFlag(item.is_active)).map(packageItem=><option key={packageItem.id} value={packageItem.package_code}>{packageItem.package_name} • {Number(packageItem.max_siswa)===0?'Tanpa batas':`hingga ${Number(packageItem.max_siswa).toLocaleString('id-ID')}`} siswa</option>)}
          </Select>
          {selectedPackage&&<><Input type="number" min={Number(selectedPackage.min_siswa)||0} max={Number(selectedPackage.max_siswa)||undefined} value={students} onChange={e=>setStudents(e.target.value)} placeholder="Perkiraan jumlah siswa"/><p className="text-xs leading-5 text-slate-400">Kapasitas {Number(selectedPackage.max_siswa)===0?'tanpa batas':`hingga ${Number(selectedPackage.max_siswa).toLocaleString('id-ID')} siswa`} • {selectedPackage.ai_quota_monthly} kredit AI/bulan • {formatRupiah(selectedPackage.price_monthly)}/bln atau {formatRupiah(selectedPackage.price_annual)}/thn</p></>}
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

function MitraPanel({canAccounting,packages}:{canAccounting:boolean;packages:SaasPackage[]}){
  const qc=useQueryClient()
  const partners=useQuery({queryKey:['saasowner-partners'],queryFn:async()=> (await apiFetch<{items:Partner[]}>('/saasowner/partners')).data.items})
  const commissions=useQuery({queryKey:['saasowner-commissions'],queryFn:async()=> (await apiFetch<{items:PartnerCommission[];wallets:PartnerWallet[]}>('/saasowner/commissions')).data,enabled:canAccounting})
  const [nama,setNama]=useState('')
  const [code,setCode]=useState('')
  const [type,setType]=useState('implementator')
  const [setupRate,setSetupRate]=useState('0')
  const [recurringRate,setRecurringRate]=useState('0')
  const [tierRatesJson,setTierRatesJson]=useState('{}')
  const [payoutDelayDays,setPayoutDelayDays]=useState('0')
  const [payoutMode,setPayoutMode]=useState<'direct'|'saved'>('direct')
  const [savingGoalLabel,setSavingGoalLabel]=useState('')
  const [payoutAmounts,setPayoutAmounts]=useState<Record<number,string>>({})
  const [includeSaved,setIncludeSaved]=useState<Record<number,boolean>>({})
  const [previewPartnerId,setPreviewPartnerId]=useState<number|null>(null)
  const save=useMutation({
    mutationFn:()=>apiFetch('/saasowner/partners/save',{method:'POST',body:{nama,code,partner_type:type,setup_rate:Number(setupRate),recurring_rate:Number(recurringRate),tier_rates_json:tierRatesJson,payout_delay_days:Number(payoutDelayDays),payout_mode:payoutMode,saving_goal_label:savingGoalLabel}}),
    onSuccess:()=>{setNama('');setCode('');void qc.invalidateQueries({queryKey:['saasowner-partners']})},
  })
  const saveWallet=useMutation({
    mutationFn:(input:PartnerSettingsInput)=>apiFetch('/saasowner/partners/save',{method:'POST',body:input}),
    onSuccess:()=>{void qc.invalidateQueries({queryKey:['saasowner-partners']});void qc.invalidateQueries({queryKey:['saasowner-commissions']})},
  })
  const payout=useMutation({
    mutationFn:(input:{partner_id:number;amount:number|null;include_saved:boolean})=>apiFetch('/saasowner/commissions/payout-partner',{method:'POST',body:input}),
    onSuccess:()=>{void qc.invalidateQueries({queryKey:['saasowner-commissions']});void qc.invalidateQueries({queryKey:['saasowner-partners']})},
  })
  const walletById=new Map((commissions.data?.wallets??[]).map(wallet=>[wallet.partner_id,wallet]))
  const commissionItems=commissions.data?.items??[]
  const formError=save.error||partners.error
  const anyActionError=saveWallet.error||payout.error
  return <div className="space-y-4">
    <Card className="border-slate-800 bg-slate-900 p-4">
      <CardHeader>Mitra & Pengaturan Komisi Dinamis</CardHeader>
      <div className="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
        <Input value={nama} onChange={e=>setNama(e.target.value)} placeholder="Nama mitra/asosiasi"/>
        <Input value={code} onChange={e=>setCode(e.target.value.toUpperCase().replace(/[^A-Z0-9-]/g,''))} placeholder="Kode referral"/>
        <Select className={ownerSelectClass} value={type} onChange={e=>setType(e.target.value)}><option value="referral">Marketing Freelance / Referral</option><option value="implementator">Mitra Implementator</option><option value="association">Jaringan / Asosiasi</option></Select>
        <Input type="number" min="0" max="100" step="0.01" value={setupRate} onChange={e=>setSetupRate(e.target.value)} placeholder="Komisi setup (%)"/>
        <Input type="number" min="0" max="100" step="0.01" value={recurringRate} onChange={e=>setRecurringRate(e.target.value)} placeholder="Komisi recurring (%)"/>
        <Input type="number" min="0" max="3650" value={payoutDelayDays} onChange={e=>setPayoutDelayDays(e.target.value)} placeholder="Jeda pencairan (hari)"/>
        <Select className={ownerSelectClass} value={payoutMode} onChange={e=>setPayoutMode(e.target.value as 'direct'|'saved')}><option value="direct">Ambil Langsung / Sesuai Jadwal</option><option value="saved">Ditabung</option></Select>
        <Input value={savingGoalLabel} onChange={e=>setSavingGoalLabel(e.target.value)} placeholder="Label tabungan (mis. Paket Lebaran)"/>
        <PackageTierRateEditor packages={packages} value={tierRatesJson} onChange={setTierRatesJson}/>
        <div className="sm:col-span-2 lg:col-span-4"><Button disabled={!nama.trim()||!code.trim()||save.isPending||Number(setupRate)<0||Number(setupRate)>100||Number(recurringRate)<0||Number(recurringRate)>100||Number(payoutDelayDays)<0||Number(payoutDelayDays)>3650||(payoutMode==='saved'&&!savingGoalLabel.trim())} onClick={()=>save.mutate()}>{save.isPending?'Menyimpan…':'Simpan Mitra & Tarif'}</Button></div>
      </div>
      {formError&&<p role="alert" className="mt-2 text-xs text-red-300">{(formError as Error).message}</p>}
      {partners.isLoading&&<p className="mt-3 text-xs text-slate-400">Memuat mitra…</p>}
    </Card>
    {commissions.error&&<p role="alert" className="text-sm text-red-300">{(commissions.error as Error).message}</p>}
    {anyActionError&&<p role="alert" className="text-sm text-red-300">{(anyActionError as Error).message}</p>}
    {(partners.data??[]).map(partner=>{
      const wallet=walletById.get(partner.id)
      const rows=commissionItems.filter(item=>item.partner_id===partner.id)
      const canWithdraw=canAccounting&&!!wallet&&(Number(wallet.ready_balance)>0||(includeSaved[partner.id]&&Number(wallet.saved_balance)>0))
      const referralUrl=`${window.location.origin}/app/public/landing?ref=${encodeURIComponent(partner.code)}`
      return <Card key={partner.id} className="border-slate-800 bg-slate-900 p-4">
        <div className="grid gap-4 lg:grid-cols-[minmax(240px,.8fr)_minmax(0,1.5fr)]">
          <div className="space-y-3">
            <div className="flex flex-wrap items-start justify-between gap-2"><div><h3 className="font-bold">{partner.nama}</h3><div className="mt-1 text-xs text-slate-400">{partner.code} • {partnerTypeLabel(partner.partner_type)}</div></div><Badge tone={partner.active?'success':'neutral'}>{partner.active?'Aktif':'Nonaktif'}</Badge></div>
            <PartnerSettingsEditor partner={partner} packages={packages} saving={saveWallet.isPending} onSave={input=>saveWallet.mutate(input)}/>
            <Button size="sm" variant="outline" onClick={()=>setPreviewPartnerId(partner.id)}>Preview Portal Affiliator</Button>
            {previewPartnerId===partner.id&&<div role="dialog" aria-modal="true" aria-label={`Preview Portal Affiliator ${partner.nama}`} className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" onClick={()=>setPreviewPartnerId(null)}>
              <div className="max-h-[85vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-700 bg-slate-900 p-5 shadow-2xl" onClick={event=>event.stopPropagation()}>
                <div className="flex items-start justify-between gap-3"><div><h3 className="text-lg font-bold">Preview Portal Affiliator</h3><p className="mt-1 text-xs text-slate-400">{partner.nama} • {partner.code}</p></div><Button size="sm" variant="outline" onClick={()=>setPreviewPartnerId(null)}>Tutup</Button></div>
                <div className="mt-4 space-y-3 text-sm text-slate-300">
                  <a className="break-all text-teal-300 underline" href={referralUrl} target="_blank" rel="noreferrer">{referralUrl}</a>
                  <div className="grid gap-2 sm:grid-cols-3"><WalletMetric label="Sekolah tercatat" value={String(wallet?.school_count??0)}/><WalletMetric label={partner.saving_goal_label||'Saldo tabungan'} value={formatRupiah(wallet?.saved_balance)}/><WalletMetric label="Siap tarik" value={formatRupiah(wallet?.ready_balance)}/></div>
                  <div className="font-semibold">Sekolah dan komisi</div>
                  <ul className="list-disc space-y-2 pl-5">{rows.map(row=><li key={row.id}>{row.nama_sekolah||'Sekolah'} {row.kode_tenant?`(${row.kode_tenant})`:''} • {row.package_name||row.school_tier} • {row.commission_type} {row.percent}% • {formatRupiah(row.commission_amount)} <span className="text-slate-500">({row.status.replace(/_/g,' ')})</span></li>)}{rows.length===0&&<li>Belum ada sekolah yang tercatat melalui referral ini.</li>}</ul>
                </div>
              </div>
            </div>}
          </div>
          <div className="space-y-3">
            {canAccounting&&<div className="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
              <WalletMetric label="Jumlah Sekolah" value={String(wallet?.school_count??0)}/>
              <WalletMetric label={partner.saving_goal_label||'Saldo Tabungan'} value={formatRupiah(wallet?.saved_balance)}/>
              <WalletMetric label="Saldo Siap Tarik" value={formatRupiah(wallet?.ready_balance)}/>
              <WalletMetric label="Menunggu Jadwal" value={formatRupiah(wallet?.waiting_balance)}/>
              <WalletMetric label="Sudah Ditransfer" value={formatRupiah(wallet?.paid_total)}/>
              <WalletMetric label="Mode & Jeda" value={`${partner.payout_mode==='saved'?'Ditabung':'Langsung'} • ${partner.payout_delay_days} hari`}/>
            </div>}
            {canAccounting&&<div className="flex flex-wrap items-end gap-2 rounded-lg border border-slate-800 bg-slate-950 p-3">
              <label className="min-w-40 flex-1 text-xs text-slate-400">Nominal (kosong = seluruh saldo terpilih)<Input className="mt-1" type="number" min="0.01" step="0.01" value={payoutAmounts[partner.id]??''} onChange={e=>setPayoutAmounts(current=>({...current,[partner.id]:e.target.value}))} placeholder="Nominal pencairan"/></label>
              <label className="flex items-center gap-2 pb-2 text-xs text-slate-300"><input type="checkbox" checked={includeSaved[partner.id]??false} onChange={e=>setIncludeSaved(current=>({...current,[partner.id]:e.target.checked}))}/> Sertakan saldo tabungan</label>
              <Button size="sm" disabled={!canWithdraw||payout.isPending} onClick={()=>payout.mutate({partner_id:partner.id,amount:payoutAmounts[partner.id]?Number(payoutAmounts[partner.id]):null,include_saved:includeSaved[partner.id]??false})}>{payout.isPending?'Memproses…':'Cairkan Komisi'}</Button>
            </div>}
            {canAccounting&&<div className="max-h-64 space-y-2 overflow-y-auto pr-1">
              {rows.map(row=><div key={row.id} className="rounded-lg border border-slate-800 bg-slate-950 p-3 text-xs">
                <div className="flex flex-wrap items-start justify-between gap-2"><strong>{row.nama_sekolah||'Sekolah belum ditautkan'} {row.kode_tenant?`(${row.kode_tenant})`:''}</strong><Badge tone={row.status==='paid'?'success':row.status==='ready_to_payout'?'warning':row.status==='waiting_clearance'?'info':'neutral'}>{row.status.replace(/_/g,' ')}</Badge></div>
                <div className="mt-1 grid gap-1 text-slate-400 sm:grid-cols-2"><span>Jenjang: {row.school_tier}</span><span>Paket: {row.package_name||'—'}</span><span>Komisi {row.commission_type}: {row.percent}% dari {formatRupiah(row.base_amount)}</span><span>Lunas: {formatDate(row.invoice_paid_at)}</span><span>Layak cair: {formatDate(row.eligible_payout_at)}</span><span>Telah ditransfer: {formatRupiah(row.paid_out_amount)}</span></div>
                <div className="mt-1 font-bold text-emerald-300">Komisi: {formatRupiah(row.commission_amount)}</div>
              </div>)}
              {rows.length===0&&<p className="py-3 text-center text-xs text-slate-500">Belum ada rincian komisi.</p>}
            </div>}
          </div>
        </div>
      </Card>
    })}
    {!partners.isLoading&&(partners.data??[]).length===0&&<Card className="border-slate-800 bg-slate-900 p-6 text-center text-sm text-slate-400">Belum ada mitra.</Card>}
  </div>
}

function PartnerSettingsEditor({partner,packages,saving,onSave}:{partner:Partner;packages:SaasPackage[];saving:boolean;onSave:(input:PartnerSettingsInput)=>void}){
  const [mode,setMode]=useState<'direct'|'saved'>(partner.payout_mode||'direct')
  const [label,setLabel]=useState(partner.saving_goal_label||'')
  const [setupRate,setSetupRate]=useState(String(partner.setup_rate??0))
  const [recurringRate,setRecurringRate]=useState(String(partner.recurring_rate??0))
  const [tierRatesJson,setTierRatesJson]=useState(partner.tier_rates_json||'{}')
  const [delay,setDelay]=useState(String(partner.payout_delay_days??0))
  useEffect(()=>{setMode(partner.payout_mode||'direct');setLabel(partner.saving_goal_label||'');setSetupRate(String(partner.setup_rate??0));setRecurringRate(String(partner.recurring_rate??0));setTierRatesJson(partner.tier_rates_json||'{}');setDelay(String(partner.payout_delay_days??0))},[partner.id,partner.payout_mode,partner.saving_goal_label,partner.setup_rate,partner.recurring_rate,partner.tier_rates_json,partner.payout_delay_days])
  const setup=Number(setupRate)
  const recurring=Number(recurringRate)
  const payoutDelay=Number(delay)
  const invalid=!Number.isFinite(setup)||setup<0||setup>100||!Number.isFinite(recurring)||recurring<0||recurring>100||!Number.isInteger(payoutDelay)||payoutDelay<0||payoutDelay>3650||(mode==='saved'&&!label.trim())
  return <details className="rounded-lg border border-slate-800 p-3">
    <summary className="cursor-pointer text-xs font-semibold text-slate-300">Ubah Tarif Komisi & Mode Dompet</summary>
    <div className="mt-3 grid gap-2 sm:grid-cols-2">
      <label className="text-[11px] text-slate-400">Komisi setup (%)<Input className="mt-1" type="number" min="0" max="100" step="0.01" value={setupRate} onChange={e=>setSetupRate(e.target.value)}/></label>
      <label className="text-[11px] text-slate-400">Komisi recurring (%)<Input className="mt-1" type="number" min="0" max="100" step="0.01" value={recurringRate} onChange={e=>setRecurringRate(e.target.value)}/></label>
      <label className="text-[11px] text-slate-400">Jeda pencairan (hari)<Input className="mt-1" type="number" min="0" max="3650" value={delay} onChange={e=>setDelay(e.target.value)}/></label>
      <Select className={ownerSelectClass} value={mode} onChange={e=>setMode(e.target.value as 'direct'|'saved')}><option value="direct">Ambil Langsung / Sesuai Jadwal</option><option value="saved">Ditabung</option></Select>
      {mode==='saved'&&<Input value={label} onChange={e=>setLabel(e.target.value)} placeholder="Label target tabungan"/>}
      <PackageTierRateEditor packages={packages} value={tierRatesJson} onChange={setTierRatesJson}/>
      <Button size="sm" variant="outline" className="sm:col-span-2" disabled={saving||invalid||(mode===partner.payout_mode&&label===(partner.saving_goal_label||'')&&setup===Number(partner.setup_rate)&&recurring===Number(partner.recurring_rate)&&tierRatesJson===(partner.tier_rates_json||'{}')&&payoutDelay===Number(partner.payout_delay_days))} onClick={()=>onSave({id:partner.id,setup_rate:setup,recurring_rate:recurring,tier_rates_json:tierRatesJson,payout_delay_days:payoutDelay,payout_mode:mode,saving_goal_label:label.trim()})}>Simpan Tarif & Dompet</Button>
    </div>
  </details>
}

function PackageTierRateEditor({packages,value,onChange}:{packages:SaasPackage[];value:string;onChange:(value:string)=>void}){
  const [packageCode,setPackageCode]=useState('')
  const [setupRate,setSetupRate]=useState('')
  const [recurringRate,setRecurringRate]=useState('')
  const [error,setError]=useState('')
  const apply=()=>{
    if(!packageCode||!Number.isFinite(Number(setupRate))||!Number.isFinite(Number(recurringRate))||Number(setupRate)<0||Number(setupRate)>100||Number(recurringRate)<0||Number(recurringRate)>100)return
    try{
      const current=JSON.parse(value||'{}') as Record<string,unknown>
      if(!current||Array.isArray(current)||typeof current!=='object')throw new Error('Tarif harus berupa objek JSON.')
      onChange(JSON.stringify({...current,[packageCode]:{setup_rate:Number(setupRate),recurring_rate:Number(recurringRate)}},null,2))
      setError('')
    }catch{
      setError('JSON tarif saat ini tidak valid. Perbaiki isinya sebelum menerapkan tarif paket.')
    }
  }
  return <div className="sm:col-span-2 lg:col-span-4">
    <div className="grid gap-2 sm:grid-cols-[minmax(160px,1fr)_160px_160px_auto]">
      <Select className={ownerSelectClass} value={packageCode} onChange={event=>setPackageCode(event.target.value)}><option value="">Pilih paket untuk tarif khusus</option>{packages.map(item=><option key={item.id} value={item.package_code}>{item.package_name} • {item.package_code}</option>)}</Select>
      <Input type="number" min="0" max="100" step="0.01" value={setupRate} onChange={event=>setSetupRate(event.target.value)} placeholder="Setup (%)"/>
      <Input type="number" min="0" max="100" step="0.01" value={recurringRate} onChange={event=>setRecurringRate(event.target.value)} placeholder="Recurring (%)"/>
      <Button type="button" size="sm" variant="outline" disabled={!packageCode||setupRate===''||recurringRate===''||Number(setupRate)<0||Number(setupRate)>100||Number(recurringRate)<0||Number(recurringRate)>100} onClick={apply}>Terapkan Tarif</Button>
    </div>
    <Textarea className="mt-2" rows={2} value={value} onChange={event=>{onChange(event.target.value);setError('')}} placeholder='{"kode-paket":{"setup_rate":12,"recurring_rate":6},"jenjang":10}'/>
    {error&&<p role="alert" className="mt-1 text-xs text-red-300">{error}</p>}
  </div>
}

function WalletMetric({label,value}:{label:string;value:string}){
  return <div className="rounded-lg border border-slate-800 bg-slate-950 p-2.5"><div className="text-[10px] uppercase tracking-wide text-slate-500">{label}</div><div className="mt-1 text-sm font-bold text-slate-100">{value}</div></div>
}

function KeuanganPanel({role,packages}:{role:Role;packages:SaasPackage[]}){
  const [tenantId,setTenantId]=useState('');const[leadId,setLeadId]=useState('');const[quoteId,setQuoteId]=useState('')
  const [packageCode,setPackageCode]=useState('');const[planTerm,setPlanTerm]=useState<'monthly'|'semester_bos'|'annual'>('monthly');const[partnerId,setPartnerId]=useState('');const[studentCount,setStudentCount]=useState('')
  const [customSetupAmount,setCustomSetupAmount]=useState('');const[customSubscriptionAmount,setCustomSubscriptionAmount]=useState('')
  const [aiTopup,setAiTopup]=useState('0')
  const [invoice,setInvoice]=useState('');const[receiptAmount,setReceiptAmount]=useState('');const[advanceAmount,setAdvanceAmount]=useState('1500000');const[grossSalary,setGrossSalary]=useState('');const[employeeId,setEmployeeId]=useState('');const[employeeName,setEmployeeName]=useState('');const[ym,setYm]=useState(new Date().toISOString().slice(0,7));const[deduction,setDeduction]=useState('0')
  const [purpose,setPurpose]=useState('');const[advanceId,setAdvanceId]=useState('');const[lpjAmount,setLpjAmount]=useState('')
  const [journalResult,setJournalResult]=useState('')
  const accounting=role!=='staff_ops'
  const partners=useQuery({queryKey:['saasowner-quotation-partners'],queryFn:async()=> (await apiFetch<{items:Partner[]}>('/saasowner/partners')).data.items,enabled:accounting})
  const selectedPlan=packages.find(packageItem=>packageItem.package_code===packageCode)
  const quotedStudentCount=Number(studentCount)||0
  const validStudentCount=!!selectedPlan&&Number.isInteger(quotedStudentCount)&&quotedStudentCount>0&&quotedStudentCount>=(Number(selectedPlan.min_siswa)||0)&&(Number(selectedPlan.max_siswa)===0||quotedStudentCount<=Number(selectedPlan.max_siswa))
  const setupAmount=customSetupAmount===''?Number(selectedPlan?.setup_fee??0):Number(customSetupAmount)
  const defaultSubscriptionAmount=selectedPlan?(planTerm==='annual'?Number(selectedPlan.price_annual):Number(selectedPlan.price_monthly)*(planTerm==='semester_bos'?6:1)):0
  const subscriptionAmount=customSubscriptionAmount===''?defaultSubscriptionAmount:Number(customSubscriptionAmount)
  const validPricing=Number.isFinite(setupAmount)&&setupAmount>=0&&Number.isFinite(subscriptionAmount)&&subscriptionAmount>=0
  const quotation=useMutation({mutationFn:()=>apiFetch<{id:number}>('/saasowner/quotation',{method:'POST',body:{tenant_id:Number(tenantId)||0,lead_id:Number(leadId)||0,package_id:Number(selectedPlan?.id)||0,package_code:packageCode,termin:planTerm,student_count:quotedStudentCount,partner_id:Number(partnerId)||0,setup_amount:setupAmount,subscription_amount:subscriptionAmount,ai_topup_amount:Number(aiTopup)||0}}),onSuccess:r=>{setQuoteId(String(r.data.id));setJournalResult(r.message)}})
  const invoiceCreate=useMutation({mutationFn:()=>apiFetch<{id:number}>('/saasowner/invoice',{method:'POST',body:{quotation_id:Number(quoteId)||0,tenant_id:Number(tenantId)||0,lead_id:Number(leadId)||0,package_id:Number(selectedPlan?.id)||0,package_code:packageCode,termin:planTerm,student_count:quotedStudentCount,partner_id:Number(partnerId)||0,setup_amount:setupAmount,subscription_amount:subscriptionAmount,ai_topup_amount:Number(aiTopup)||0}}),onSuccess:r=>{setInvoice(String(r.data.id));setJournalResult(r.message)}})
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
      <Select className={ownerSelectClass} value={packageCode} onChange={e=>{const code=e.target.value;const plan=packages.find(item=>item.package_code===code);setPackageCode(code);setStudentCount(plan&&Number(plan.max_siswa)>0?String(plan.max_siswa):'');setCustomSetupAmount('');setCustomSubscriptionAmount('')}}><option value="">Pilih paket</option>{packages.filter(item=>packageFlag(item.is_active)).map(packageItem=><option key={packageItem.id} value={packageItem.package_code}>{packageItem.package_name} • {Number(packageItem.max_siswa)===0?'Unlimited':`${Number(packageItem.max_siswa).toLocaleString('id-ID')} siswa`}</option>)}</Select>
      <Select className={ownerSelectClass} value={planTerm} onChange={e=>{setPlanTerm(e.target.value as 'monthly'|'semester_bos'|'annual');setCustomSubscriptionAmount('')}}><option value="monthly">Bulanan</option><option value="semester_bos">Semesteran / Dana BOS</option><option value="annual">Tahunan</option></Select>
      <Select className={ownerSelectClass} value={partnerId} onChange={e=>setPartnerId(e.target.value)}><option value="">Tanpa mitra referral</option>{(partners.data??[]).filter(partner=>partner.active).map(partner=><option key={partner.id} value={partner.id}>{partner.nama} • {partner.code}</option>)}</Select>
      <Input type="number" min={Number(selectedPlan?.min_siswa)||1} max={Number(selectedPlan?.max_siswa)||undefined} value={studentCount} onChange={e=>setStudentCount(e.target.value)} placeholder="Jumlah siswa saat ini"/>
      {selectedPlan&&<>
        <div className="rounded-lg border border-slate-700 bg-slate-950 p-3 text-xs leading-5 text-slate-300">{selectedPlan.package_name} • Kapasitas {Number(selectedPlan.max_siswa)===0?'tanpa batas':`${Number(selectedPlan.max_siswa).toLocaleString('id-ID')} siswa`} • {selectedPlan.ai_quota_monthly} kredit AI/bulan{packageFlag(selectedPlan.include_custom_domain)?' • Custom domain':''}{packageFlag(selectedPlan.include_exambrowser)?' • ExamBrowser':''}</div>
        <label className="text-xs text-slate-400">Biaya setup (default katalog: {formatRupiah(selectedPlan.setup_fee)})<Input className="mt-1" type="number" min="0" value={customSetupAmount===''?String(selectedPlan.setup_fee):customSetupAmount} onChange={e=>setCustomSetupAmount(e.target.value)} /></label>
        <label className="text-xs text-slate-400">Harga {planTerm==='annual'?'tahunan':planTerm==='monthly'?'bulanan':'semesteran'} (dapat disesuaikan)<Input className="mt-1" type="number" min="0" value={customSubscriptionAmount===''?String(defaultSubscriptionAmount):customSubscriptionAmount} onChange={e=>setCustomSubscriptionAmount(e.target.value)} /></label>
      </>}
      <Input type="number" min="0" value={aiTopup} onChange={e=>setAiTopup(e.target.value)} placeholder="Top-up pulsa kredit AI (opsional)"/>
      <div className="flex flex-wrap gap-2"><Button disabled={!validStudentCount||!validPricing||quotation.isPending} onClick={()=>quotation.mutate()}>Buat Quotation</Button><Input className="max-w-36" value={quoteId} onChange={e=>setQuoteId(e.target.value)} placeholder="Quotation ID"/><Button variant="outline" disabled={!validStudentCount||!validPricing||!quoteId||invoiceCreate.isPending} onClick={()=>invoiceCreate.mutate()}>Buat Invoice</Button></div>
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

function LegalPanel({tenants}:{tenants:TenantSummary[]}){
  const qc=useQueryClient()
  const [type,setType]=useState('pks_spk')
  const [tenantId,setTenantId]=useState('')
  const [partnerId,setPartnerId]=useState('')
  const partners=useQuery({queryKey:['saasowner-legal-partners'],queryFn:async()=> (await apiFetch<{items:Partner[]}>('/saasowner/partners')).data.items})
  const [search,setSearch]=useState('')
  const [status,setStatus]=useState('')
  const schoolDoc=['pks_spk','domain_sch_id','bast'].includes(type)
  const partnerDoc=['partner_agreement','mou_moa'].includes(type)
  const selectedTenant=tenants.find(item=>String(item.id)===tenantId)
  const selectedPartner=partners.data?.find(item=>String(item.id)===partnerId)
  const params=new URLSearchParams()
  if(search.trim())params.set('q',search.trim())
  if(status)params.set('status',status)
  const queryString=params.toString()
  const docs=useQuery({
    queryKey:['saasowner-legal',search.trim(),status],
    queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>(`/saasowner/legal${queryString?`?${queryString}`:''}`)).data.items,
  })
  const generate=useMutation({
    mutationFn:()=>apiFetch('/saasowner/legal/generate',{method:'POST',body:{
      doc_type:type,
      tenant_id:schoolDoc?Number(tenantId)||0:0,
      partner_id:partnerDoc?Number(partnerId)||0:0,
      school_name:schoolDoc?selectedTenant?.nama_sekolah||'':'',
      partner_name:partnerDoc?selectedPartner?.nama||'':'',
    }}),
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
        <Select className={ownerSelectClass} value={type} onChange={e=>{setType(e.target.value);setTenantId('');setPartnerId('')}}><option value="pks_spk">PKS/SPK</option><option value="mou_moa">MoU/MoA Aliansi</option><option value="partner_agreement">Kontrak Mitra</option><option value="domain_sch_id">Kuasa .sch.id</option><option value="bast">BAST Pelatihan</option></Select>
        {schoolDoc&&<Select className={ownerSelectClass} value={tenantId} onChange={e=>setTenantId(e.target.value)}><option value="">Pilih sekolah tenant</option>{tenants.map(item=><option key={item.id} value={item.id}>{item.nama_sekolah} • {item.kode_tenant}</option>)}</Select>}
        {partnerDoc&&<Select className={ownerSelectClass} value={partnerId} onChange={e=>setPartnerId(e.target.value)}><option value="">Pilih mitra / asosiasi</option>{(partners.data??[]).map(item=><option key={item.id} value={item.id}>{item.nama} • {partnerTypeLabel(item.partner_type)}</option>)}</Select>}
        <Button onClick={()=>generate.mutate()} disabled={generate.isPending||(schoolDoc&&!tenantId)||(partnerDoc&&!partnerId)}>Generate DOCX</Button>
      </div>
      {(generate.error||download.error||partners.error)&&<p role="alert" className="mt-2 text-xs text-red-300">{((generate.error||download.error||partners.error) as Error).message}</p>}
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
  const health=useQuery({queryKey:['saasowner-server-health'],queryFn:async()=> (await apiFetch<ServerHealth>('/saasowner/server-health')).data,refetchInterval:30000})
  const migrate=useMutation({mutationFn:()=>apiFetch('/saasowner/migration/run',{method:'POST',body:{tenant_id:Number(tenant)||0,reason}})})
  const demo=useMutation({mutationFn:()=>apiFetch('/saasowner/demo/reset',{method:'POST',body:{tenant_id:Number(tenant)}}),onSuccess:()=>void qc.invalidateQueries()})
  const backup=useMutation({mutationFn:()=>apiFetch('/saasowner/maintenance/backup',{method:'POST',body:{tenant_id:Number(tenant)||0}})})
  const cleanup=useMutation({mutationFn:()=>apiFetch('/saasowner/maintenance/cleanup',{method:'POST',body:{}})})
  return <div className="grid gap-4 lg:grid-cols-2">
    <Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Cockpit Teknis</CardHeader><div className="mt-3 space-y-2"><Input value={tenant} onChange={e=>setTenant(e.target.value)} placeholder="Tenant ID"/><Textarea value={reason} onChange={e=>setReason(e.target.value)} placeholder="Alasan support / migrasi"/><Button disabled={!reason||migrate.isPending} onClick={()=>migrate.mutate()} variant="outline">Schema Migration Runner</Button><Button disabled={!tenant||demo.isPending} onClick={()=>demo.mutate()} variant="outline">Reset & Isi Data Demo Sekolah Impian</Button><Button disabled={backup.isPending} onClick={()=>backup.mutate()} variant="outline">Backup Terisolasi</Button><Button disabled={cleanup.isPending} onClick={()=>cleanup.mutate()} variant="outline">Cleanup Log & Sampah &gt;14 Hari</Button></div></Card>
    <Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Graceful Suspend</CardHeader><SuspendControls/></Card>
    <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-2">
      <div className="flex flex-wrap items-center justify-between gap-2"><CardHeader>Kesehatan Server & Telemetri Aktual</CardHeader><Button size="sm" variant="outline" disabled={health.isFetching} onClick={()=>void health.refetch()}>{health.isFetching?'Memuat…':'Segarkan'}</Button></div>
      {health.error&&<p role="alert" className="mt-3 text-sm text-red-300">{(health.error as Error).message}</p>}
      {health.data&&<>
        <div className="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
          <WalletMetric label="MariaDB" value={`${health.data.database.status} • ${health.data.database.latency_ms??'—'} ms`}/>
          <WalletMetric label="Tenant Aktif" value={Number(health.data.database.active_tenant_count).toLocaleString('id-ID')}/>
          <WalletMetric label="WA Bridge" value={`${health.data.wa_bridge.status} • ${health.data.wa_bridge.latency_ms} ms`}/>
          <WalletMetric label="Antrean WA (pending / gagal / terkirim hari ini)" value={`${health.data.wa_bridge.pending_count} / ${health.data.wa_bridge.failed_count} / ${health.data.wa_bridge.sent_today_count}`}/>
        </div>
        <div className="mt-3 rounded-lg border border-slate-800 bg-slate-950 p-3">
          <div className="flex justify-between gap-2 text-xs"><span>Disk VPS</span><span>{health.data.disk.used_gb} / {health.data.disk.total_gb} GB • bebas {health.data.disk.free_gb} GB</span></div>
          <div className="mt-2 h-2 overflow-hidden rounded-full bg-slate-800"><div className={`h-full ${health.data.disk.usage_percent>=90?'bg-red-500':health.data.disk.usage_percent>=75?'bg-amber-400':'bg-teal-400'}`} style={{width:`${Math.max(0,Math.min(100,health.data.disk.usage_percent))}%`}}/></div>
          <div className="mt-1 text-right text-[11px] text-slate-400">{health.data.disk.usage_percent}% terpakai</div>
        </div>
        <div className="mt-3"><div className="text-xs font-semibold text-slate-300">Error Log Terbaru</div><div className="mt-2 max-h-48 space-y-1 overflow-y-auto rounded-lg bg-slate-950 p-3 font-mono text-[11px] text-amber-200">{health.data.error_logs.map((line,index)=><div key={`${index}-${line}`}>{line}</div>)}{health.data.error_logs.length===0&&<div className="text-slate-500">Tidak ada baris ERROR terbaru.</div>}</div></div>
      </>}
    </Card>
    <OwnerWhatsappPanel/>
    <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-2">
      <CardHeader>Tenant & Domain Utama Aktif</CardHeader>
      <div className="mt-2 divide-y divide-slate-800">
        {tenants.map(item=><div key={item.id} className="flex flex-wrap items-center justify-between gap-3 py-3"><div><div className="font-semibold">{item.nama_sekolah}</div><div className="mt-0.5 text-xs text-slate-400">{item.kode_tenant} • {item.status} • {item.primary_domain||'Belum ada domain utama aktif'}</div></div><TenantActions tenantId={item.id} primaryDomain={item.primary_domain} owner={true} reason="Akses teknis tenant dari Cockpit SaaS Owner"/></div>)}
        {tenants.length===0&&<div className="py-4 text-sm text-slate-400">Belum ada data tenant.</div>}
      </div>
    </Card>
  </div>
}

function OwnerWhatsappPanel(){
  const qc=useQueryClient()
  const [drafts,setDrafts]=useState<Record<number,string>>({})
  const users=useQuery({queryKey:['saasowner-owner-whatsapp'],queryFn:async()=> (await apiFetch<{items:OwnerWhatsappUser[]}>('/saasowner/owner-whatsapp')).data.items})
  const save=useMutation({mutationFn:(input:{id:number;whatsapp:string})=>apiFetch<{id:number;whatsapp:string}>('/saasowner/owner-whatsapp/save',{method:'POST',body:input}),onSuccess:(r,input)=>{setDrafts(current=>({...current,[input.id]:r.data.whatsapp}));void qc.invalidateQueries({queryKey:['saasowner-owner-whatsapp']})}})
  return <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-2">
    <CardHeader>Nomor WhatsApp Pemulihan Akun Internal</CardHeader>
    <p className="mt-1 text-xs text-slate-400">Nomor ini digunakan untuk verifikasi dan pengiriman OTP reset password.</p>
    {users.error&&<div className="mt-3 text-sm text-red-300">{(users.error as Error).message}</div>}
    {save.error&&<div className="mt-3 text-sm text-red-300">{(save.error as Error).message}</div>}
    <div className="mt-3 divide-y divide-slate-800">
      {(users.data??[]).map(user=><div key={user.id} className="flex flex-wrap items-end gap-3 py-3">
        <div className="min-w-40 flex-1"><div className="mb-1 text-xs text-slate-400">{user.nama} • {user.username} • {user.role}</div><Input value={drafts[user.id]??user.whatsapp} onChange={e=>setDrafts(current=>({...current,[user.id]:e.target.value}))} placeholder="62851... atau 0851..."/></div>
        <Button size="sm" variant="outline" disabled={save.isPending} onClick={()=>save.mutate({id:user.id,whatsapp:drafts[user.id]??user.whatsapp})}>{save.isPending?'Menyimpan…':'Simpan'}</Button>
      </div>)}
      {!users.isLoading&&users.data?.length===0&&<div className="py-4 text-sm text-slate-400">Tidak ada akun internal aktif.</div>}
    </div>
  </Card>
}

function SuspendControls(){
  const [tenant,setTenant]=useState('');const[action,setAction]=useState('grace_warning')
  const mutate=useMutation({mutationFn:()=>apiFetch('/saasowner/suspend',{method:'POST',body:{tenant_id:Number(tenant),action}})})
  return <div className="mt-3 space-y-2"><Input value={tenant} onChange={e=>setTenant(e.target.value)} placeholder="Tenant ID"/><Select className={ownerSelectClass} value={action} onChange={e=>setAction(e.target.value)}><option value="grace_warning">Stage 1: Grace Warning</option><option value="soft_readonly">Stage 2: Soft Readonly</option><option value="active">Pulihkan Active</option></Select><Button disabled={!tenant||mutate.isPending} onClick={()=>mutate.mutate()}>Terapkan</Button></div>
}

function partnerTypeLabel(type:unknown):string{
  return type==='referral'?'Marketing Freelance / Referral':type==='implementator'?'Mitra Implementator':type==='association'?'Jaringan / Asosiasi':String(type||'—')
}

function packageFlag(value:boolean|number):boolean{
  return value===true||Number(value)===1
}

function formatRupiah(value:unknown):string{
  const amount=Number(value)
  return new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(Number.isFinite(amount)?amount:0)
}

function cashBreakdownLabel(key:string):string{
  return ({setup_fee:'Biaya Setup',subscription:'Langganan',ai_topup:'Top-Up AI',other:'Lainnya'} as Record<string,string>)[key]??key
}

function formatDate(value:unknown):string{
  const date=new Date(String(value??''))
  return Number.isNaN(date.getTime())?'—':date.toLocaleDateString('id-ID',{day:'numeric',month:'short',year:'numeric'})
}

function formatDateTime(value:unknown):string{
  const date=new Date(String(value??''))
  return Number.isNaN(date.getTime())?'—':date.toLocaleString('id-ID',{day:'numeric',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'})
}

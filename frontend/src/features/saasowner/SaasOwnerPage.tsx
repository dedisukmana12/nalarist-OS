import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Activity, BarChart3, Blocks, Building2, Camera, Check, Copy, CreditCard, Download, Eye, EyeOff, FileText, Handshake, HeartHandshake, KeyRound, Landmark, LifeBuoy, LockKeyhole, LogOut, MessageCircle, Package, Search, ShieldCheck, ScrollText, Sparkles, UserCog, UserPlus, Users, type LucideIcon } from 'lucide-react'
import { apiDownload, apiFetch, apiUpload } from '../../lib/api-client'
import EkosistemPdpPanel from './EkosistemPdpPanel'
import AddonPlugPlayPanel from './AddonPlugPlayPanel'
import { AndroidBuildCard } from './AndroidBuildCard'
import { Badge, Button, Card, CardHeader, Input, Select, Textarea } from '../../components/ui/ui'
import { QrCodeView } from '../presensi/PresensiShared'

type Role='owner'|'accounting'|'staff_ops'
const ownerSelectClass='border-slate-700 bg-slate-900 text-slate-100 [color-scheme:dark] [&>option]:bg-slate-900 [&>option]:text-slate-100'
interface Actor {id:number;role:Role;nama:string;avatar_url?:string;permissions?:Record<string,boolean>}
interface OwnerWhatsappUser {id:number;username:string;nama:string;role:Role;whatsapp:string}
interface OwnerRecoveryRequest {state:'pairing'|'otp_sent';qr?:string|null;challenge_token?:string}
interface OwnerRecoveryStatus {state:'pairing'|'connecting'|'otp_sent';qr?:string|null}
interface TenantSummary {id:number;kode_tenant:string;nama_sekolah:string;status:string;primary_domain:string|null}
const uatChecklistItems=[
  'Akses Link Domain Sekolah, SSL HTTPS & Login Multi-Peran',
  'Setup Wizard & Identitas Profil Sekolah/Madrasah',
  'Data Master: Periode TP/Semester, Rombel & Smart Import Dapodik/EMIS',
  'Manajemen Akun & Guru Multi-Jabatan (Guru Mapel, Wali Kelas, Waka)',
  'SDM & Kepegawaian GTK',
  'Presensi Gerbang QR Code, Jurnal KBM & Notifikasi WhatsApp',
  'Keselamatan Siswa (Deteksi Bolos Double-Gate, Gate Hold Alert, Lapor TPPK)',
  'Penjadwalan Otomatis & Ruang Kelas E-Learning',
  'Kurikulum, Perangkat Ajar & Ekspor Dokumen Word (.docx)',
  'Ujian CBT: Bank Soal, Jadwal, Pre-Generate Paket Soal & Live Proktor',
  'Penilaian & Cetak Rapor Digital (Merdeka / 8DPL / Narasi / K13 / Ekspor RDM)',
  'Keuangan Siswa: Tagihan SPP, Kasir, Kwitansi & Kas Kelas',
  'Keuangan Institusi: RKAS, Buku Kas Umum (BKU) & Payroll GTK',
  'Studio AI & Asisten AI Spesialis Jabatan Guru',
  'Bimbingan Konseling (BK) & Kesiswaan (OSIS/OSIM, Ekskul, Prestasi)',
  'E-Perpustakaan & Sirkulasi Barcode',
  'Sarana & Prasarana (Inventaris KIR/BMN & Pemeliharaan)',
  'Humas, Kemitraan MoU, Buku Tamu & PPID',
  'Operasional, E-Surat QR Verifikasi, UKS/Tahfidz & Executive Radar EWS',
  'Website Profil Sekolah, PPDB Online, Portal Siswa & Portal Orang Tua',
]
interface AiCreditLedgerEntry {id:number;source_bucket:'package_quota'|'topup_balance';entry_type:string;credits_delta:number;period_ym:string|null;description:string|null;created_at:string}
interface AiCreditSummary {tenant_id:number;kode_tenant:string;nama_sekolah:string;package_quota_monthly:number;package_quota_used:number;package_quota_remaining:number;topup_balance:number;total_available_credits:number;prompt_tokens?:number;completion_tokens?:number;total_tokens?:number;total_ai_cogs_idr?:number;monthly_revenue_idr?:number;gross_margin_idr?:number;ai_credit_ledger:AiCreditLedgerEntry[]}
interface AuditLog {id:number;actor_id:number|null;actor_name:string;actor_role:string|null;action:string;target_type:string;target_id:string;summary:string;metadata_json:string;ip_address:string|null;created_at:string}
interface AccountingSummary {mrr:number;arr:number;cash_collected_total:number;cash_collected_month:number;cash_breakdown:Record<string,number>;cash_breakdown_month:Record<string,number>;ym:string}
interface ServerHealth {database:{status:string;latency_ms:number|null;active_tenant_count:number};disk:{total_gb:number;used_gb:number;free_gb:number;usage_percent:number};wa_bridge:{status:string;latency_ms:number;pending_count:number;failed_count:number;sent_today_count:number;outbox_available:boolean};error_logs:string[]}
interface SaasPackage {
  id:number|string;package_code:string;package_name:string;tagline:string|null;target_segment:string|null
  price_monthly:number;price_annual:number;setup_fee:number;max_siswa:number;min_siswa?:number
  effective_price_monthly?:number;effective_price_annual?:number;effective_setup_fee?:number
  is_public?:boolean|number;promo_active?:boolean|number;promo_label?:string|null;promo_code?:string|null
  promo_price_monthly?:number|null;promo_price_annual?:number|null;promo_setup_fee?:number|null
  promo_start_at?:string|null;promo_end_at?:string|null;promo_status?:string;is_promo_active?:boolean
  ai_quota_monthly:number;include_custom_domain:boolean|number;include_exambrowser:boolean|number;features:string[];module_flags?:Record<string,boolean>
  badge_text:string|null;is_highlighted:boolean|number;is_active:boolean|number;sort_order:number
}
interface PackageResponse {items?:SaasPackage[];packages?:SaasPackage[]}
interface PackageForm {
  id?:number;package_code:string;package_name:string;tagline:string;target_segment:string
  price_monthly:string;price_annual:string;setup_fee:string;max_siswa:string;ai_quota_monthly:string
  include_custom_domain:boolean;include_exambrowser:boolean;features:string;module_flags:Record<string,boolean>;badge_text:string
  is_highlighted:boolean;is_public:boolean;sort_order:string;is_active:boolean
  promo_active:boolean;promo_label:string;promo_code:string
  promo_price_monthly:string;promo_price_annual:string;promo_setup_fee:string
  promo_start_at:string;promo_end_at:string
}
interface SchoolModuleItem {key:string;label:string;group:string;is_core:boolean;is_addon?:boolean}
interface CompanyKnowledgeItem {id:number;slug:string;category:string;title:string;content:string;allowed_roles:string;is_active:number|boolean;updated_at?:string}
interface CompanyProfile {id?:number;company_name:string;legal_entity_name:string;tagline:string;address:string;phone:string;whatsapp:string;email:string;website:string;logo_url:string;bank_name:string;bank_account_no:string;bank_account_holder:string;npwp:string;default_signatory_name:string;default_signatory_title:string;default_quotation_terms:string;updated_at?:string}
interface QuotationCatalogItem {id:number;item_code:string;group_code:'A'|'B'|'C';group_title:string;item_name:string;sub_items:string[];pricing_mode:'amount'|'per_student_month'|'per_student_year'|'included'|'optional';default_price:number;unit_label:string;is_default_checked:number|boolean;sort_order:number;is_active:number|boolean}
interface AiWorkerResponse {reply:string;task_type:string;role:Role;source:string;model:string;context_scope:string;whatsapp_phone:string;whatsapp_draft:string;knowledge_used:string[];citations?:string[];grounding_mode?:string}
interface CrmActivityItem {id:number;lead_id:number;nama_sekolah?:string;activity_type:string;summary:string;outcome?:string|null;next_followup_date?:string|null;created_by_name?:string|null;created_at:string}
interface QuotationLineItem {group_code:'A'|'B'|'C';item_code:string;item_name:string;sub_items:string[];pricing_mode:'amount'|'per_student_month'|'per_student_year'|'included'|'waived'|'optional';price:number;qty:number;unit_label:string;include_in_total?:boolean;display_price_text?:string}
interface QuotationRecord {id:number;tenant_id:number|null;lead_id:number|null;quotation_number:string;display_school?:string;school_name?:string|null;recipient_address?:string|null;recipient_phone?:string|null;attention_to?:string|null;cc_to?:string|null;subject_title?:string|null;termin:string;package_code?:string|null;student_count?:number|null;setup_amount:number;subscription_amount:number;ai_topup_amount:number;base_amount:number;discount_amount:number;concession_discount:number;concession_label?:string|null;final_amount:number;win_win_deal_note?:string|null;line_items_json?:string|null;selected_modules_json?:string|null;terms_conditions?:string|null;signatory_name?:string|null;signatory_title?:string|null;status:string;lifecycle_state:string;valid_until:string;created_at:string}
interface InvoiceRecord {id:number;tenant_id:number|null;lead_id:number|null;quotation_id:number|null;invoice_number:string;display_school?:string;school_name?:string|null;recipient_address?:string|null;recipient_phone?:string|null;attention_to?:string|null;cc_to?:string|null;subject_title?:string|null;termin:string;payment_term_label?:string|null;total_amount:number;paid_amount:number;balance_due:number;status:string;lifecycle_state:string;due_date:string;created_at:string}
interface ReceiptRecord {id:number;invoice_id:number;invoice_number?:string;display_payer?:string;payer_name?:string|null;bank_account_label?:string|null;payment_for_notes?:string|null;receipt_number:string;received_amount:number;payment_method:string;payment_reference?:string|null;received_at:string;lifecycle_state?:string;invoice_status?:string}
interface StaffProfileRecord {id:number;user_id:number|null;staff_no:string;full_name:string;division:string;position:string;ktp_no?:string|null;bank_name?:string|null;bank_account_no?:string|null;bpjs_tk_no?:string|null;bpjs_kes_no?:string|null;npwp?:string|null;base_salary:number;is_active:number}
interface StaffAttendanceItem {id:number;user_id:number;staff_name:string;work_date:string;clock_in?:string|null;clock_out?:string|null;status:string;notes?:string|null}
interface StaffKpiRow {staff_profile_id:number;user_id:number;staff_no:string;full_name:string;division:string;position:string;ym:string;days_present:number;crm_activities_count:number;tickets_handled_count:number;kpi_score:number}
interface PayrollLineItem {label:string;amount:number}
interface PayrollRecord {id:number;employee_id:number;employee_name:string;staff_profile_id?:number|null;staff_no?:string|null;division?:string|null;position?:string|null;ym:string;payslip_number?:string|null;gross_salary:number;employer_contribution_total?:number;deduction:number;kasbon_deduction?:number;net_salary:number;status:string;bank_info?:string|null;ktp_no?:string|null;bpjs_tk_no?:string|null;bpjs_kes_no?:string|null;npwp?:string|null;items?:{income?:PayrollLineItem[];employer_contribution?:PayrollLineItem[];deduction?:PayrollLineItem[];notes?:string}|null}
interface PaymentVoucherRecord {id:number;voucher_number:string;voucher_date:string;payee_name:string;category:string;expense_coa_code:string;coa_name?:string|null;payment_method:string;bank_account_label?:string|null;reference_no?:string|null;description:string;amount:number;status:string;journal_id?:number|null}
interface BankMutationRow {date:string;source:string;ref:string;party:string;description:string;bank_account:string;inflow:number;outflow:number;running_balance:number}
interface GeneralLedgerRow {id:number;journal_id:number;coa_code:string;coa_name:string;account_type:string;normal_balance:string;journal_ref:string;journal_date:string;description:string;memo?:string|null;debit:number;credit:number;running_balance:number}
interface RadarCardItem {key:string;title:string;count:number;amount:number;subtitle:string;target_tab:string;target_subtab:string;tone:'warning'|'success'|'info'|'danger'|'neutral'}
interface TravelAdvanceRecord {id:number;employee_id:number;employee_name:string;purpose:string;advance_amount:number;status:string;lpj_amount:number;settlement_type?:string|null;settlement_amount?:number;created_at:string}
interface MyAccountProfile {id:number;username:string;nama:string;role:Role;whatsapp?:string|null;avatar_url?:string|null;email?:string|null;address?:string|null;bank_name?:string|null;bank_account_no?:string|null;bank_account_holder?:string|null;active?:number;staff_profile?:StaffProfileRecord|null}
interface PermissionCatalogGroup {module:string;title:string;operations:Array<{key:string;label:string}>}
interface OwnerAccountItem {id:number;username:string;nama:string;role:Role;permissions?:Record<string,boolean>;is_custom_permissions?:boolean;whatsapp?:string|null;email?:string|null;avatar_url?:string|null;active:number;created_at?:string}
interface Bootstrap {actor:Actor;overview:{tenant_counts:{total:number;active:number;grace_warning:number;soft_readonly:number};tenants:TenantSummary[];churn_risk:Array<{tenant_id:number;kode_tenant:string;nama_sekolah:string;primary_domain:string|null;last_activity:string|null;status?:string}>;expiring_contracts?:Array<{tenant_id:number;kode_tenant:string;nama_sekolah:string;primary_domain:string|null;status:string;expired_at:string|null;days_remaining:number|null}>;school_module_catalog?:SchoolModuleItem[];sop:Array<{sop_code:string;title:string;checklist_json:string}>;packages?:SaasPackage[];company_knowledge?:CompanyKnowledgeItem[];company_profile?:CompanyProfile;quotation_catalog_items?:QuotationCatalogItem[];central_ai_config?:CentralAiConfig;crm_activities?:CrmActivityItem[];quotations?:QuotationRecord[];invoices?:InvoiceRecord[];receipts?:ReceiptRecord[];staff_profiles?:StaffProfileRecord[];payrolls?:PayrollRecord[];payment_vouchers?:PaymentVoucherRecord[];travel_advances?:TravelAdvanceRecord[];radar?:RadarCardItem[];my_profile?:MyAccountProfile;accounting_summary?:AccountingSummary;ai_credits?:AiCreditSummary[];audit_logs?:AuditLog[]}}
interface TenantOptions {base_domain:string;wildcard_tls_ready:boolean}
interface Partner {id:number;code:string;nama:string;partner_type:string;contact_name?:string|null;no_wa?:string|null;setup_rate:number;recurring_rate:number;tier_rates_json:string|null;payout_delay_days:number;payout_mode:'direct'|'saved';saving_goal_label:string|null;active:number;verification_status?:'pending_verification'|'approved'|'rejected'}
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
  const [forgotStep,setForgotStep]=useState<'request'|'pairing'|'otp'>('request')
  const [forgotUsername,setForgotUsername]=useState('')
  const [forgotWhatsapp,setForgotWhatsapp]=useState('')
  const [forgotOtp,setForgotOtp]=useState('')
  const [forgotNewPassword,setForgotNewPassword]=useState('')
  const [forgotShowPassword,setForgotShowPassword]=useState(false)
  const [forgotNotice,setForgotNotice]=useState('')
  const [forgotChallengeToken,setForgotChallengeToken]=useState('')
  const [forgotQr,setForgotQr]=useState('')
  const [forgotBridgeState,setForgotBridgeState]=useState<'connecting'|'qr_ready'|'error'>('connecting')
  const [forgotBridgeError,setForgotBridgeError]=useState('')
  const [tab,setTab]=useState<string|null>(null)
  const [keuanganInitialSubTab,setKeuanganInitialSubTab]=useState<string>('')
  const [monitoringInitialView,setMonitoringInitialView]=useState<'active'|'churn_risk'|'expiring'|'all'>('active')
  const [prefillQuoteLead,setPrefillQuoteLead]=useState<Record<string,unknown>|null>(null)
  const boot=useQuery({queryKey:['saasowner-bootstrap'],queryFn:async()=> (await apiFetch<Bootstrap>('/saasowner/bootstrap',{redirectOnUnauthorized:false})).data,enabled:logged,retry:false})
  const packageQuery=useQuery({queryKey:['saasowner-packages'],queryFn:async()=>{const result=await apiFetch<PackageResponse|SaasPackage[]>('/saasowner/packages');return Array.isArray(result.data)?result.data:result.data.items??result.data.packages??[]},enabled:logged&&boot.data?.actor.role==='owner'})
  const role=boot.data?.actor.role
  const canSeeCrm=role==='owner'||role==='staff_ops'
  const canSeeHelpdesk=role==='owner'||role==='staff_ops'
  const canSeePartners=role==='owner'||role==='accounting'
  const leadSummary=useQuery({queryKey:['saasowner-leads'],queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>('/saasowner/leads')).data.items,enabled:logged&&canSeeCrm})
  const helpdeskSummary=useQuery({queryKey:['saasowner-helpdesk',''],queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>('/saasowner/helpdesk')).data.items,enabled:logged&&canSeeHelpdesk})
  const partnerSummary=useQuery({queryKey:['saasowner-partners'],queryFn:async()=> (await apiFetch<{items:Partner[]}>('/saasowner/partners')).data.items,enabled:logged&&canSeePartners})
  const login=useMutation({mutationFn:()=>apiFetch<{actor:Actor}>('/saasowner/login',{method:'POST',body:{username,password},redirectOnUnauthorized:false}),onSuccess:(r)=>{setLoginError('');setLogged(true);qc.invalidateQueries({queryKey:['saasowner-bootstrap']})},onError:(err)=>{setLoginError((err as Error).message)}})
  const requestPasswordReset=useMutation({mutationFn:()=>apiFetch<OwnerRecoveryRequest>('/saasowner/forgot-password/request',{method:'POST',body:{username:forgotUsername,whatsapp:forgotWhatsapp},redirectOnUnauthorized:false}),onSuccess:r=>{
    if(r.data.state==='otp_sent'){setForgotNotice('Kode OTP terkirim ke WhatsApp Owner terdaftar.');setForgotStep('otp');return}
    setForgotNotice(r.message)
    if(!r.data.challenge_token){setForgotBridgeError('Sesi pemulihan tidak dapat disiapkan. Mulai ulang proses.');setForgotStep('pairing');return}
    setForgotChallengeToken(r.data.challenge_token);setForgotQr(r.data.qr??'');setForgotBridgeState(r.data.qr?'qr_ready':'connecting');setForgotBridgeError('');setForgotStep('pairing')
  },onError:()=>setForgotNotice('')})
  const resetPassword=useMutation({mutationFn:()=>apiFetch<{actor:Actor}>('/saasowner/forgot-password/reset',{method:'POST',body:{username:forgotUsername,whatsapp:forgotWhatsapp,otp:forgotOtp,new_password:forgotNewPassword},redirectOnUnauthorized:false}),onSuccess:()=>{setForgotOpen(false);setForgotStep('request');setForgotNotice('');setForgotOtp('');setForgotNewPassword('');setForgotChallengeToken('');setForgotQr('');setLogged(true);qc.invalidateQueries({queryKey:['saasowner-bootstrap']})}})
  useEffect(()=>{
    if(!forgotOpen||forgotStep!=='pairing'||!forgotChallengeToken)return
    let active=true
    let timer:ReturnType<typeof window.setTimeout>|undefined
    const poll=async()=>{
      try{
        const response=await apiFetch<OwnerRecoveryStatus>('/saasowner/forgot-password/status',{method:'POST',body:{challenge_token:forgotChallengeToken},redirectOnUnauthorized:false})
        if(!active)return
        if(response.data.state==='otp_sent'){
          setForgotBridgeError('');setForgotNotice('Kode OTP terkirim ke WhatsApp Owner terdaftar.');setForgotStep('otp');setForgotQr('');return
        }
        setForgotBridgeState(response.data.state==='pairing'?(response.data.qr?'qr_ready':'connecting'):'connecting');setForgotQr(response.data.qr??'')
        timer=window.setTimeout(()=>void poll(),2000)
      }catch(error){
        if(!active)return
        setForgotBridgeState('error');setForgotBridgeError((error as Error).message)
      }
    }
    void poll()
    return()=>{active=false;if(timer)window.clearTimeout(timer)}
  },[forgotChallengeToken,forgotOpen,forgotStep])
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
            <button type="button" className="w-full text-center text-sm font-medium text-teal-300 hover:text-teal-200" onClick={()=>{setForgotUsername(username);setForgotOpen(!forgotOpen);setForgotStep('request');setForgotNotice('');setForgotChallengeToken('');setForgotQr('');setForgotBridgeState('connecting');setForgotBridgeError('');setForgotOtp('');setForgotNewPassword('');requestPasswordReset.reset();resetPassword.reset()}}>Lupa Password?</button>
            {forgotOpen&&<div className="space-y-3 rounded-xl border border-slate-700 bg-slate-950 p-4">
              <div className="font-semibold">{forgotStep==='request'?'Pulihkan akses Owner':forgotStep==='pairing'?'Tautkan WhatsApp khusus NOS':'Masukkan kode OTP'}</div>
              {forgotStep==='request'?<>
                <Input value={forgotUsername} onChange={e=>setForgotUsername(e.target.value)} autoComplete="username" placeholder="Username internal"/>
                <Input value={forgotWhatsapp} onChange={e=>setForgotWhatsapp(e.target.value)} autoComplete="tel" placeholder="Nomor WhatsApp terdaftar (62851... / 0851...)"/>
                <Button className="w-full" disabled={requestPasswordReset.isPending||!forgotUsername.trim()||!forgotWhatsapp.trim()} onClick={()=>{setForgotNotice('');requestPasswordReset.mutate()}}>{requestPasswordReset.isPending?'Memeriksa kanal WhatsApp…':'Lanjutkan pemulihan'}</Button>
              </>:forgotStep==='pairing'?<>
                <p className="text-sm text-slate-300">Gunakan WhatsApp khusus platform NOS untuk memindai QR ini. Jangan bagikan QR kepada orang lain. Setelah perangkat terhubung, OTP akan dikirim ke nomor WhatsApp Owner yang terdaftar.</p>
                {forgotQr?<div className="flex justify-center rounded-lg bg-white p-3"><QrCodeView text={forgotQr} size={240} ariaLabel="QR penautan WhatsApp khusus NOS"/></div>:<div role="status" aria-live="polite" className="rounded-lg bg-slate-900 p-4 text-center text-sm text-slate-300">{forgotBridgeState==='connecting'?'Menyiapkan koneksi WhatsApp dan QR…':'Menunggu koneksi WhatsApp…'}</div>}
                {forgotBridgeError&&<div role="alert" className="rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-sm text-red-300">{forgotBridgeError}</div>}
                <p aria-live="polite" className="text-xs text-slate-400">{forgotBridgeState==='connecting'?'Status: sedang menghubungkan perangkat.':forgotBridgeState==='qr_ready'?'Status: QR siap dipindai.':'Status: koneksi belum tersedia.'}</p>
                <button type="button" className="min-h-11 w-full text-center text-sm text-slate-300 hover:text-white" onClick={()=>{setForgotStep('request');setForgotChallengeToken('');setForgotQr('');setForgotBridgeState('connecting');setForgotBridgeError('');setForgotNotice('')}}>Mulai ulang proses</button>
              </>:<>
                <p className="text-xs text-slate-400">{forgotNotice||'Masukkan kode 6 digit yang dikirim ke WhatsApp terdaftar.'}</p>
                <Input value={forgotOtp} onChange={e=>setForgotOtp(e.target.value.replace(/\D/g,'').slice(0,6))} inputMode="numeric" autoComplete="one-time-code" placeholder="Kode OTP 6 digit"/>
                <div className="relative">
                  <Input type={forgotShowPassword?'text':'password'} value={forgotNewPassword} onChange={e=>setForgotNewPassword(e.target.value)} autoComplete="new-password" placeholder="Password baru (minimal 8 karakter)" className="pr-10"/>
                  <button type="button" onClick={()=>setForgotShowPassword(!forgotShowPassword)} aria-label={forgotShowPassword?'Sembunyikan password baru':'Tampilkan password baru'} className="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-200"><span className="sr-only">{forgotShowPassword?'Sembunyikan password baru':'Tampilkan password baru'}</span>{forgotShowPassword?<EyeOff size={16}/>:<Eye size={16}/>}</button>
                </div>
                <Button className="w-full" disabled={resetPassword.isPending||forgotOtp.length!==6||forgotNewPassword.length<8} onClick={()=>resetPassword.mutate()}>{resetPassword.isPending?'Mereset password…':'Reset Password & Masuk'}</Button>
                <button type="button" className="min-h-11 w-full text-center text-xs text-slate-400 hover:text-slate-200" onClick={()=>{setForgotStep('request');setForgotNotice('');setForgotOtp('');setForgotChallengeToken('');setForgotQr('');setForgotBridgeState('connecting');setForgotBridgeError('');requestPasswordReset.reset();resetPassword.reset()}}>Kirim ulang / ubah nomor</button>
              </>}
              {(requestPasswordReset.error||resetPassword.error)&&<div className="rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-sm text-red-300">{((resetPassword.error||requestPasswordReset.error) as Error).message}</div>}
            </div>}
          </div>
        </Card>
        <div className="mt-6 text-center text-xs text-slate-400">
          {(() => {
            const demoUrl = String(import.meta.env.VITE_DEMO_URL || (typeof window !== 'undefined' ? `${window.location.origin}/auth` : '/auth'))
            const platformUrl = String(import.meta.env.VITE_PLATFORM_URL || (typeof window !== 'undefined' ? window.location.origin : '')).replace(/\/+$/, '')
            return <>
              <p>Demo sekolah: <a href={demoUrl} className="font-semibold text-teal-nos hover:underline">{demoUrl.replace(/^https?:\/\//, '').replace(/\/auth$/, '')}</a></p>
              <p className="mt-2"><a href={`${platformUrl}/app/public/landing`} className="text-teal-nos hover:underline">Kembali ke Landing Page</a></p>
            </>
          })()}
        </div>
      </div>
    </main>
  }
  if(boot.isLoading)return <div className="p-8 text-sm text-slate-400">Memuat cockpit SaaS…</div>
  if(boot.error||!boot.data)return <div className="p-8 text-sm text-red-500">{(boot.error as Error|null)?.message||'Sesi tidak tersedia.'}</div>
  const actor=boot.data.actor
  const packages=packageQuery.data??boot.data.overview.packages??[]
  const canAccounting=actor.role==='owner'||actor.role==='accounting'
  const canOps=actor.role==='owner'||actor.role==='staff_ops'
  const hasPerm=(key:string)=>actor.role==='owner'||!actor.permissions||Boolean(actor.permissions[key])
  const activeTickets=(helpdeskSummary.data??[]).filter(ticket=>ticket.status==='open'||ticket.status==='in_progress').length
  const activePartnerCount=(partnerSummary.data??[]).filter(partner=>partner.active).length
  const cashBadge=boot.data.overview.accounting_summary
    ? new Intl.NumberFormat('id-ID',{notation:'compact',maximumFractionDigits:1}).format(boot.data.overview.accounting_summary.cash_collected_month)
    : 'Kas'
  const tabs:Array<{id:string;title:string;description:string;icon:LucideIcon;badge:string;allowed:boolean}>= [
    {id:'ringkasan',title:'Ringkasan & KPI Bisnis',description:'Pantau KPI tenant, pendapatan berulang (MRR/ARR), kas masuk, dan kredit AI.',icon:BarChart3,badge:String(boot.data.overview.tenant_counts.active),allowed:hasPerm('ringkasan.view')},
    {id:'monitoring',title:'Monitoring Sekolah & EWS',description:'Daftar sekolah aktif, early-warning churn >14 hari, dan kontrak menjelang habis (dengan pencarian & halaman).',icon:Building2,badge:String((boot.data.overview.churn_risk?.length??0)+(boot.data.overview.expiring_contracts?.length??0)),allowed:hasPerm('ringkasan.view')},
    {id:'ai_worker',title:'AI Advisor & Worker Perusahaan',description:'Asisten AI internal berbasis budaya perusahaan, playbook SaaS dunia, CRM, SOP, keuangan & technical support.',icon:Sparkles,badge:'AI',allowed:hasPerm('ai_worker.ask')},
    {id:'packages',title:'Katalog Paket & Harga',description:'Kelola paket berlangganan, harga, kapasitas, kuota AI, dan fitur.',icon:Package,badge:String(packages.filter(item=>packageFlag(item.is_active)).length),allowed:actor.role==='owner'},
    {id:'addons',title:'Plug & Play Paket Add-On',description:'Saklar aktivasi add-on NOS Intelligence Prompt per paket/sekolah & katalog blueprint global guru.',icon:Blocks,badge:'ADD-ON',allowed:actor.role==='owner'||canAccounting||canOps},
    {id:'tenant',title:'Onboarding & Daftar Tenant',description:'Provision sekolah baru dan kelola akses serta status tenant.',icon:Building2,badge:String(boot.data.overview.tenant_counts.total),allowed:actor.role==='owner'},
    {id:'crm',title:'CRM & Funneling Prospek',description:'Catat prospek, minat paket, dan tindak lanjut penjualan.',icon:UserPlus,badge:leadSummary.isError?'!':String(leadSummary.data?.length??0),allowed:canSeeCrm&&hasPerm('crm.view')},
    {id:'helpdesk',title:'Helpdesk SLA & Live Chat',description:'Tangani tiket tenant, percakapan, dan target layanan.',icon:LifeBuoy,badge:helpdeskSummary.isError?'!':String(activeTickets),allowed:canOps&&hasPerm('helpdesk.view')},
    {id:'mitra',title:'Mitra, Affiliator & Komisi',description:'Kelola mitra referral, komisi, dompet direct atau tabungan, dan pencairan.',icon:Handshake,badge:partnerSummary.isError?'!':String(activePartnerCount),allowed:canSeePartners&&hasPerm('mitra.view')},
    {id:'keuangan',title:'Keuangan, Billing & Kasbon',description:'Buat quotation, invoice, receipt, payroll, kasbon, dan laporan.',icon:CreditCard,badge:cashBadge,allowed:(canAccounting&&(hasPerm('keuangan_billing.view')||hasPerm('keuangan_akuntansi.view')||hasPerm('keuangan_payroll.manage')||hasPerm('keuangan_kasbon.approve')))||(actor.role==='staff_ops'&&(hasPerm('keuangan_kasbon.request')||hasPerm('keuangan_payroll.self')))},
    {id:'legal',title:'Dokumen Legal & Kontrak',description:'Kelola dokumen kontrak dan status legal tenant.',icon:ScrollText,badge:String(boot.data.overview.tenants.length),allowed:(canAccounting||actor.role==='owner')&&hasPerm('legal.view')},
    {id:'ekosistem_pdp',title:'Ekosistem B2B, Holding & PSE/PDP',description:'Deal Lock 90 hari (NPSN), grup Holding Yayasan/Asosiasi, dan konsol RoPA UU PDP.',icon:ShieldCheck,badge:'PDP',allowed:actor.role==='owner'||canAccounting||canOps},
    {id:'yayasan',title:'Yayasan Executive Rollup',description:'Lihat ringkasan siswa aktif dan tagihan lintas unit sekolah per yayasan/grup.',icon:Landmark,badge:'GRUP',allowed:actor.role==='owner'},
    {id:'audit',title:'Audit Log Keamanan',description:'Telusuri jejak aksi, perubahan, aktor, dan aktivitas keuangan.',icon:FileText,badge:String(boot.data.overview.audit_logs?.length??0),allowed:canAccounting&&hasPerm('audit.view')},
    {id:'teknis',title:'Cockpit Teknis & Kesehatan Server',description:'Pantau telemetri server, koneksi database, disk, WA Bridge, dan log error.',icon:Activity,badge:'LIVE',allowed:actor.role==='owner'},
    {id:'crm_momen',title:'🎯 Momen CRM',description:'Momen tepat untuk menyentuh sekolah — anniversary, semester pertama, fitur baru, dan tenant tidak aktif.',icon:HeartHandshake,badge:'CRM',allowed:actor.role==='owner'},
    {id:'account',title:'Akun & Profil Saya',description:'Kelola foto profil, password, alamat, rekening bank pribadi/perusahaan, dan akun internal.',icon:UserCog,badge:actor.role==='owner'?'PRO':'AKUN',allowed:true},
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
          <div className="flex flex-wrap items-center gap-2">
            <button type="button" onClick={()=>setTab('account')} className="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-700 bg-slate-800/80 px-3 py-1.5 text-xs font-semibold text-slate-200 transition hover:border-teal-500/60 hover:bg-slate-800">
              {actor.avatar_url?<img src={actor.avatar_url} alt={actor.nama} className="h-6 w-6 rounded-lg object-cover"/>:<span className="grid h-6 w-6 place-items-center rounded-lg bg-teal-500/20 text-[11px] font-bold text-teal-300">{(actor.nama||'U').slice(0,2).toUpperCase()}</span>}
              <span>Profil &amp; Akun</span>
            </button>
            <Badge tone={actor.role==='owner'?'danger':actor.role==='accounting'?'info':'neutral'}>{actor.role}</Badge>
            <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-4 py-2 text-sm font-medium hover:bg-slate-700" onClick={()=>window.location.assign('/logout')}><LogOut size={14}/> Keluar</Button>
          </div>
        </header>
        {!activeMenu?<section className="space-y-5">
          <div className="mb-2"><h1 className="text-2xl font-black tracking-tight">Menu Utama Cockpit</h1><p className="mt-1 text-sm text-slate-400">Pilih modul untuk membuka ruang kerja. Menu disesuaikan dengan akses role {actor.role}.</p></div>
          {!!boot.data.overview.radar?.length&&<div className="space-y-2">
            <div className="text-xs font-bold uppercase tracking-wider text-teal-300">📡 Radar Aktif &amp; Click-Through ({actor.role})</div>
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
              {boot.data.overview.radar.map(card=>(
                <button key={card.key} type="button" onClick={()=>{if(card.target_tab==='keuangan'&&card.target_subtab)setKeuanganInitialSubTab(card.target_subtab);setTab(card.target_tab)}} className="group flex cursor-pointer flex-col justify-between rounded-xl border border-slate-800 bg-slate-900/90 p-4 text-left transition hover:border-teal-500/60 hover:bg-slate-800/80">
                  <div className="flex items-center justify-between gap-2">
                    <span className="text-xs font-bold text-slate-300">{card.title}</span>
                    <Badge tone={card.tone}>{card.count}</Badge>
                  </div>
                  <div className="mt-2 text-xs text-slate-400 group-hover:text-slate-200">{card.subtitle}</div>
                  <div className="mt-2 text-[11px] font-semibold text-teal-400">Buka Ruang Kerja →</div>
                </button>
              ))}
            </div>
          </div>}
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
            <Button size="sm" variant="outline" onClick={()=>setTab(null)} className="w-fit rounded-xl border-slate-600/60 bg-slate-800/80 px-4 py-2 text-sm font-medium hover:bg-slate-700">← Kembali ke Menu Cockpit</Button>
            <div className="min-w-0 flex-1 sm:border-l sm:border-slate-800 sm:pl-4"><h1 className="text-xl font-extrabold">{activeMenu.title}</h1><p className="mt-0.5 text-sm text-slate-400">{activeMenu.description}</p></div>
          </header>
          {tab==='ringkasan'&&<Ringkasan data={boot.data.overview} role={actor.role} onOpenMonitoring={(view)=>{setMonitoringInitialView(view);setTab('monitoring')}}/>}
          {tab==='monitoring'&&<MonitoringSekolahPanel role={actor.role} initialView={monitoringInitialView} moduleCatalog={boot.data.overview.school_module_catalog??[]}/>}
          {tab==='ai_worker'&&<CompanyAiPanel role={actor.role} tenants={boot.data.overview.tenants} leads={leadSummary.data??[]} tickets={helpdeskSummary.data??[]} initialKnowledge={boot.data.overview.company_knowledge??[]}/>}
          {tab==='audit'&&canAccounting&&<AuditLogPanel role={actor.role}/>}
          {tab==='tenant'&&actor.role==='owner'&&<TenantPanel packages={packages}/>}
          {tab==='packages'&&actor.role==='owner'&&<PackageCatalogPanel packages={packages} moduleCatalog={boot.data.overview.school_module_catalog??[]} loading={packageQuery.isLoading} error={packageQuery.error as Error|null}/>}
          {tab==='addons'&&<AddonPlugPlayPanel role={actor.role}/>}
          {tab==='crm'&&<CrmPanel role={actor.role} packages={packages} activities={boot.data.overview.crm_activities??[]} onCreateQuotation={lead=>{setPrefillQuoteLead(lead);setTab('keuangan')}}/>}
          {tab==='helpdesk'&&<HelpdeskPanel/>}
          {tab==='mitra'&&<MitraPanel canAccounting={canAccounting} packages={packages}/>}
          {tab==='keuangan'&&<KeuanganPanel role={actor.role} packages={packages} overview={boot.data.overview} leads={leadSummary.data??[]} prefillLead={prefillQuoteLead} onClearPrefillLead={()=>setPrefillQuoteLead(null)} initialSubTab={keuanganInitialSubTab} onClearInitialSubTab={()=>setKeuanganInitialSubTab('')}/>}
          {tab==='legal'&&<LegalPanel tenants={boot.data.overview.tenants}/>}
          {tab==='ekosistem_pdp'&&<EkosistemPdpPanel role={actor.role} tenants={boot.data.overview.tenants}/>}
          {tab==='yayasan'&&actor.role==='owner'&&<YayasanRollupPanel tenants={boot.data.overview.tenants}/>}
          {tab==='teknis'&&actor.role==='owner'&&<TeknisPanel tenants={boot.data.overview.tenants}/>}
          {tab==='account'&&<AccountProfilePanel role={actor.role} initialProfile={boot.data.overview.my_profile}/>}
          {tab==='crm_momen'&&actor.role==='owner'&&<OwnerCrmMomenPanel/>}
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
        <Select className={ownerSelectClass} value={packageCode} onChange={e=>{const code=e.target.value;setPackageCode(code);const item=packages.find(pkg=>pkg.package_code===code);setStudentCapacity(item?String(item.max_siswa):'');setMonthlyPrice(item?String(item.effective_price_monthly??item.price_monthly):'');setSetupFee(item?String(item.effective_setup_fee??item.setup_fee):'')}} disabled={!packages.length}>
          <option value="">Pilih paket</option>
          {packages.filter(item=>packageFlag(item.is_active)).map(p=><option key={p.id} value={p.package_code}>{p.package_name}{p.is_public===0||p.is_public===false?' [Harga Spesial]':''} ({Number(p.max_siswa)===0?'Unlimited':Number(p.max_siswa).toLocaleString('id-ID')} siswa) • {formatRupiah(p.effective_price_monthly??p.price_monthly)}/bulan{p.is_promo_active?' (Promo Aktif)':''}</option>)}
        </Select>
        {selectedPackage&&<div className="grid gap-2 sm:grid-cols-3">
          <label className="text-xs text-slate-400">Kapasitas siswa (0 = unlimited)<Input className="mt-1" type="number" min="0" value={studentCapacity} onChange={e=>setStudentCapacity(e.target.value)}/></label>
          <label className="text-xs text-slate-400">Harga bulanan (dapat disesuaikan)<Input className="mt-1" type="number" min="0" value={monthlyPrice} onChange={e=>setMonthlyPrice(e.target.value)}/></label>
          <label className="text-xs text-slate-400">Biaya setup (dapat disesuaikan)<Input className="mt-1" type="number" min="0" value={setupFee} onChange={e=>setSetupFee(e.target.value)}/></label>
          <p className="text-xs leading-5 text-slate-400 sm:col-span-3">Kuota AI {selectedPackage.ai_quota_monthly}/bulan • Harga tahunan {formatRupiah(selectedPackage.effective_price_annual??selectedPackage.price_annual)}{selectedPackage.is_promo_active?` (Normal ${formatRupiah(selectedPackage.price_annual)})`:''} • {packageFlag(selectedPackage.include_custom_domain)?'Bonus custom domain':''}{packageFlag(selectedPackage.include_exambrowser)?' • ExamBrowser':''}</p>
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

function Ringkasan({data,role,onOpenMonitoring}:{data:Bootstrap['overview'];role:Role;onOpenMonitoring:(view:'active'|'churn_risk'|'expiring'|'all')=>void}){
  const accounting=data.accounting_summary
  const creditRows=data.ai_credits??[]
  const expiringCount=data.expiring_contracts?.length??0
  return (
    <div className="grid gap-4 lg:grid-cols-4">
      {Object.entries(data.tenant_counts).map(([k,v])=>(
        <Card key={k} className="border-slate-800 bg-slate-900 p-4"><div className="text-xs text-slate-400">{k.replace(/_/g,' ')}</div><div className="mt-1 text-2xl font-extrabold">{v}</div></Card>
      ))}
      <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-4">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <CardHeader>🏫 Radar Kesehatan &amp; Kontrak Sekolah</CardHeader>
          <span className="text-xs text-slate-400">Klik kartu untuk membuka daftar terpaginasi di modul Monitoring Sekolah &amp; EWS</span>
        </div>
        <div className="mt-3 grid gap-3 sm:grid-cols-3">
          <button type="button" onClick={()=>onOpenMonitoring('active')} className="cursor-pointer rounded-xl border border-slate-800 bg-slate-950 p-4 text-left transition hover:border-teal-500/60">
            <div className="text-xs text-slate-400">Sekolah Tenant Aktif</div>
            <div className="mt-1 text-2xl font-black text-emerald-300">{data.tenant_counts.active}</div>
            <div className="mt-1 text-xs font-semibold text-teal-400">Lihat &amp; Cari Sekolah Aktif →</div>
          </button>
          <button type="button" onClick={()=>onOpenMonitoring('churn_risk')} className="cursor-pointer rounded-xl border border-slate-800 bg-slate-950 p-4 text-left transition hover:border-amber-500/60">
            <div className="text-xs text-slate-400">Early-Warning Churn (&gt;14 Hari Sepi)</div>
            <div className="mt-1 text-2xl font-black text-amber-300">{data.churn_risk.length}</div>
            <div className="mt-1 text-xs font-semibold text-amber-300">Tindak Lanjut Risiko Churn →</div>
          </button>
          <button type="button" onClick={()=>onOpenMonitoring('expiring')} className="cursor-pointer rounded-xl border border-slate-800 bg-slate-950 p-4 text-left transition hover:border-rose-500/60">
            <div className="text-xs text-slate-400">Menjelang Habis Kontrak (≤30 Hari / Grace)</div>
            <div className="mt-1 text-2xl font-black text-rose-300">{expiringCount}</div>
            <div className="mt-1 text-xs font-semibold text-rose-300">Perpanjang / Penagihan Kontrak →</div>
          </button>
        </div>
      </Card>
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
    </div>
  )
}

interface TenantMonitoringRow {id:number;kode_tenant:string;nama_sekolah:string;status:string;package_id?:number;package_name?:string;primary_domain:string|null;last_activity:string|null;is_churn_risk:boolean;expired_at:string|null;days_remaining:number|null;is_expiring:boolean;module_flags?:Record<string,boolean>;has_module_overrides?:boolean}
interface TenantMonitoringResponse {view:string;q:string;counts:{active:number;churn_risk:number;expiring:number;all:number};items:TenantMonitoringRow[];pagination:{total:number;page:number;per_page:number;total_pages:number}}

function ModuleFlagsEditor({catalog,flags,onChange}:{catalog:SchoolModuleItem[];flags:Record<string,boolean>;onChange:(next:Record<string,boolean>)=>void}){
  const setPreset=(onlyKeys:string[]|null)=>{
    const next:Record<string,boolean>={}
    catalog.forEach(m=>{next[m.key]=m.is_core||(onlyKeys===null?!m.is_addon:onlyKeys.includes(m.key))})
    onChange(next)
  }
  return <div className="space-y-2.5 rounded-xl border border-slate-800 bg-slate-950 p-3.5">
    <div className="flex flex-wrap items-center justify-between gap-2">
      <span className="text-xs font-bold text-teal-300">🎛️ Saklar Modul Sekolah (Core Always-ON + Modul Opsional &amp; Add-On)</span>
      <div className="flex flex-wrap gap-1.5">
        <button type="button" onClick={()=>setPreset(null)} className="cursor-pointer rounded-lg border border-slate-700 bg-slate-900 px-2 py-1 text-[11px] text-slate-200 hover:bg-slate-800">Semua Standar ON</button>
        <button type="button" onClick={()=>setPreset(['cbt'])} className="cursor-pointer rounded-lg border border-slate-700 bg-slate-900 px-2 py-1 text-[11px] text-slate-200 hover:bg-slate-800">Core + CBT Only</button>
        <button type="button" onClick={()=>setPreset(['keuangan','keuangan_institusi'])} className="cursor-pointer rounded-lg border border-slate-700 bg-slate-900 px-2 py-1 text-[11px] text-slate-200 hover:bg-slate-800">Core + Keuangan</button>
      </div>
    </div>
    <div className="grid gap-2 sm:grid-cols-2">
      {catalog.map(m=>{
        const checked=m.is_core||(flags[m.key]??(!m.is_addon))
        return <label key={m.key} className={`flex items-center justify-between gap-2 rounded-lg border px-2.5 py-2 text-xs ${m.is_core?'border-emerald-800/60 bg-emerald-950/20 text-emerald-200':m.is_addon?'cursor-pointer border-teal-800/60 bg-teal-950/20 text-teal-100 hover:border-teal-600':'cursor-pointer border-slate-800 bg-slate-900/70 text-slate-200 hover:border-slate-700'}`}>
          <span className="flex items-center gap-2">
            <input type="checkbox" disabled={m.is_core} checked={checked} onChange={e=>onChange({...flags,[m.key]:e.target.checked})} className="accent-teal-400"/>
            <span>{m.label}</span>
          </span>
          <Badge tone={m.is_core?'success':checked?'info':'neutral'}>{m.is_core?'CORE ON':(m.is_addon?(checked?'ADD-ON ON':'ADD-ON OFF'):(checked?'ON':'TERKUNCI'))}</Badge>
        </label>
      })}
    </div>
  </div>
}

function MonitoringSekolahPanel({role,initialView,moduleCatalog}:{role:Role;initialView:'active'|'churn_risk'|'expiring'|'all';moduleCatalog:SchoolModuleItem[]}){
  const qc=useQueryClient()
  const [view,setView]=useState<'active'|'churn_risk'|'expiring'|'all'>(initialView)
  const [q,setQ]=useState('')
  const [page,setPage]=useState(1)
  const [actionDrafts,setActionDrafts]=useState<Record<number,string>>({})
  const [actionNotice,setActionNotice]=useState('')
  const [modModalTenant,setModModalTenant]=useState<TenantMonitoringRow|null>(null)
  const [modDraft,setModDraft]=useState<Record<string,boolean>>({})
  const [androidKode,setAndroidKode]=useState<string|null>(null)
  useEffect(()=>{setView(initialView);setPage(1)},[initialView])
  const mon=useQuery({
    queryKey:['saasowner-tenant-monitoring',view,q,page],
    queryFn:async()=> (await apiFetch<TenantMonitoringResponse>(`/saasowner/tenants/monitoring?view=${view}&q=${encodeURIComponent(q)}&page=${page}&per_page=15`)).data,
  })
  const lifecycleMut=useMutation({
    mutationFn:({tenant_id,action}:{tenant_id:number;action:string})=>apiFetch<{tenant_id:number;status:string;archive?:{path?:string}|null}>('/saasowner/suspend',{method:'POST',body:{tenant_id,action}}),
    onSuccess:res=>{
      const arch=res.data.archive?.path?` • Arsip data dibuat: ${res.data.archive.path}`:''
      setActionNotice(`Status sekolah #${res.data.tenant_id} diperbarui menjadi ${res.data.status.toUpperCase()}${arch}`)
      void qc.invalidateQueries({queryKey:['saasowner-tenant-monitoring']})
      void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})
    },
  })
  const tenantModulesMut=useMutation({
    mutationFn:({tenant_id,module_flags,reset}:{tenant_id:number;module_flags?:Record<string,boolean>;reset?:boolean})=>apiFetch('/saasowner/tenants/modules/save',{method:'POST',body:{tenant_id,module_flags,reset}}),
    onSuccess:(_r,vars)=>{
      setActionNotice(vars.reset?`Modul sekolah #${vars.tenant_id} dikembalikan ke bawaan paket.`:`Saklar modul (On/Off) sekolah #${vars.tenant_id} disimpan.`)
      setModModalTenant(null)
      void qc.invalidateQueries({queryKey:['saasowner-tenant-monitoring']})
      void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})
    },
  })
  const counts=mon.data?.counts??{active:0,churn_risk:0,expiring:0,all:0}
  const items=mon.data?.items??[]
  const pg=mon.data?.pagination??{total:0,page:1,per_page:15,total_pages:1}
  return <div className="space-y-4">
    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
      {[
        {id:'active' as const,label:'🏫 Sekolah Aktif',count:counts.active},
        {id:'churn_risk' as const,label:'⚠️ Early-Warning Churn (>14 Hari)',count:counts.churn_risk},
        {id:'expiring' as const,label:'⏳ Menjelang Habis Kontrak',count:counts.expiring},
        {id:'all' as const,label:'📋 Semua Sekolah Tenant',count:counts.all},
      ].map(t=>(
        <button key={t.id} type="button" onClick={()=>{setView(t.id);setPage(1)}} className={`flex cursor-pointer items-center justify-between gap-2 rounded-xl border p-3.5 text-left text-xs font-bold transition-all ${view===t.id?'border-teal-500/70 bg-teal-950/30 text-white':'border-slate-800 bg-slate-900 text-slate-300 hover:border-slate-700 hover:bg-slate-800/70'}`}>
          <span>{t.label}</span>
          <span className="rounded-lg border border-slate-700 bg-slate-950 px-2 py-0.5 text-[11px]">{t.count}</span>
        </button>
      ))}
    </div>

    <Card className="border-slate-800 bg-slate-900 p-4 space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="relative min-w-64 flex-1">
          <Search size={14} className="absolute left-3 top-3 text-slate-400"/>
          <Input className="rounded-xl pl-9" value={q} onChange={e=>{setQ(e.target.value);setPage(1)}} placeholder="Cari nama sekolah, kode tenant, atau domain (terpaginasi 15 sekolah/halaman)…"/>
        </div>
        <div className="text-xs text-slate-400">Menampilkan <b>{items.length}</b> dari <b>{pg.total}</b> sekolah • Halaman <b>{pg.page}</b> / <b>{pg.total_pages}</b></div>
      </div>

      {actionNotice&&<div className="rounded-xl border border-emerald-700/60 bg-emerald-950/40 p-3 text-xs text-emerald-200">{actionNotice}</div>}
      {lifecycleMut.error&&<div className="rounded-xl border border-red-700/60 bg-red-950/40 p-3 text-xs text-red-200">{(lifecycleMut.error as Error).message}</div>}
      {mon.isLoading&&<p className="py-4 text-xs text-slate-400">Memuat data monitoring sekolah…</p>}
      {mon.error&&<p className="text-xs text-red-300">{(mon.error as Error).message}</p>}

      <div className="divide-y divide-slate-800">
        {items.map(t=>{
          const selectedAction=actionDrafts[t.id]??(t.status==='expired'?'terminate':(t.status==='trial'?'active':t.status))
          return <div key={t.id} className="flex flex-col gap-3 py-3.5 text-xs">
            <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div className="min-w-0 flex-1 space-y-1">
              <div className="flex flex-wrap items-center gap-2">
                <b className="text-sm text-white">{t.nama_sekolah}</b>
                <span className="font-mono text-teal-300">{t.kode_tenant}</span>
                <Badge tone={t.status==='active'?'success':t.status==='trial'?'info':(t.status==='suspended'||t.status==='expired')?'danger':'warning'}>{t.status}</Badge>
                {t.is_churn_risk&&<Badge tone="warning">Churn Risk (&gt;14h sepi)</Badge>}
                {t.days_remaining!==null&&t.is_expiring&&<Badge tone={t.days_remaining<=7?'danger':'warning'}>{t.days_remaining<0?`Lewat ${Math.abs(t.days_remaining)} hari`:`Sisa ${t.days_remaining} hari`}</Badge>}
              </div>
              <div className="text-slate-400">
                Domain: {t.primary_domain||'Belum ada domain aktif'} • Aktivitas terakhir: {t.last_activity||'Belum ada log'} • Akhir kontrak/trial: {t.expired_at||'—'}
              </div>
            </div>
            <div className="flex flex-wrap items-center gap-2">
              <TenantActions tenantId={t.id} primaryDomain={t.primary_domain} owner={role==='owner'} reason="Tindak lanjut Monitoring Sekolah & EWS"/>
              {role==='owner'&&<Button size="sm" variant="outline" className="h-9 rounded-xl px-3 text-xs" onClick={()=>{setModModalTenant(t);setModDraft(t.module_flags??{})}}>⚙️ Modul {t.has_module_overrides?'(Custom)':'(On/Off)'}</Button>}
              {role==='owner'&&<Button size="sm" variant="outline" className="h-9 rounded-xl px-3 text-xs" onClick={()=>setAndroidKode(prev=>prev===t.kode_tenant?null:t.kode_tenant)}>📱 Build APK</Button>}
              {role==='owner'&&<div className="flex items-center gap-1.5 rounded-xl border border-slate-800 bg-slate-950 p-1">
                <Select className={`${ownerSelectClass} h-8 rounded-lg text-xs`} value={selectedAction} onChange={e=>setActionDrafts(prev=>({...prev,[t.id]:e.target.value}))}>
                  <option value="active">🟢 Aktif (On)</option>
                  <option value="grace_warning">🟡 Grace Warning</option>
                  <option value="soft_readonly">🟠 Soft Readonly</option>
                  <option value="suspended">🔴 Nonaktif (Off / Suspend)</option>
                  <option value="terminate">⛔ Arsip &amp; Putus Kontrak</option>
                </Select>
                <Button size="sm" variant="outline" className="h-8 rounded-lg px-2.5 text-xs" disabled={lifecycleMut.isPending} onClick={()=>{
                  if(selectedAction==='terminate'&&!window.confirm(`Arsipkan data dan putus kontrak ${t.nama_sekolah}? Status menjadi EXPIRED, hitungan MRR dihentikan, dan database tetap tersimpan aman selama masa retensi.`))return
                  setActionNotice('')
                  lifecycleMut.mutate({tenant_id:t.id,action:selectedAction})
                }}>Terapkan</Button>
              </div>}
            </div>
            </div>
            {role==='owner'&&androidKode===t.kode_tenant&&<AndroidBuildCard kode={t.kode_tenant}/>}
          </div>
        })}
        {!mon.isLoading&&items.length===0&&<div className="py-6 text-center text-xs text-slate-400">Tidak ada sekolah yang cocok dengan filter ini.</div>}
      </div>

      {pg.total_pages>1&&<div className="flex items-center justify-between border-t border-slate-800 pt-3 text-xs">
        <Button size="sm" variant="outline" className="rounded-xl" disabled={pg.page<=1} onClick={()=>setPage(p=>Math.max(1,p-1))}>← Sebelumnya</Button>
        <span className="text-slate-400">Halaman {pg.page} dari {pg.total_pages}</span>
        <Button size="sm" variant="outline" className="rounded-xl" disabled={pg.page>=pg.total_pages} onClick={()=>setPage(p=>Math.min(pg.total_pages,p+1))}>Berikutnya →</Button>
      </div>}
    </Card>
    {modModalTenant&&<div role="dialog" aria-modal="true" className="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" onClick={()=>setModModalTenant(null)}>
      <div className="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-slate-700 bg-slate-900 p-5 shadow-2xl space-y-4" onClick={e=>e.stopPropagation()}>
        <div className="flex items-start justify-between gap-3">
          <div><h3 className="text-lg font-bold text-white">Atur Modul Sekolah (On/Off): {modModalTenant.nama_sekolah}</h3><p className="text-xs text-slate-400">Paket: {modModalTenant.package_name||'Default'} • Modul Core (Master, Akun, Pengaturan) selalu ON.</p></div>
          <Button size="sm" variant="outline" className="rounded-xl" onClick={()=>setModModalTenant(null)}>Tutup</Button>
        </div>
        <ModuleFlagsEditor catalog={moduleCatalog} flags={modDraft} onChange={setModDraft}/>
        {tenantModulesMut.error&&<p className="text-xs text-red-300">{(tenantModulesMut.error as Error).message}</p>}
        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-800 pt-3">
          <Button size="sm" variant="outline" className="rounded-xl" disabled={tenantModulesMut.isPending} onClick={()=>tenantModulesMut.mutate({tenant_id:modModalTenant.id,reset:true})}>↺ Reset ke Bawaan Paket</Button>
          <Button size="sm" className="rounded-xl" disabled={tenantModulesMut.isPending} onClick={()=>tenantModulesMut.mutate({tenant_id:modModalTenant.id,module_flags:modDraft})}>{tenantModulesMut.isPending?'Menyimpan…':'💾 Simpan Modul Sekolah'}</Button>
        </div>
      </div>
    </div>}
  </div>
}

function KpiCard({label,value,detail}:{label:string;value:string;detail?:string}){
  return <Card className="border-slate-800 bg-slate-900 p-4"><div className="text-xs text-slate-400">{label}</div><div className="mt-2 text-xl font-extrabold">{value}</div>{detail&&<div className="mt-1 text-xs text-slate-500">{detail}</div>}</Card>
}

function AiCreditPanel({rows}:{rows:AiCreditSummary[]}){
  const qc=useQueryClient()
  const [tenantId,setTenantId]=useState('')
  const [credits,setCredits]=useState('')
  const topup=useMutation({mutationFn:()=>apiFetch('/saasowner/ai-credits/topup',{method:'POST',body:{tenant_id:Number(tenantId),credits:Number(credits)}}),onSuccess:()=>{setCredits('');void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})}})
  const totalTokens=rows.reduce((sum,row)=>sum+Number(row.total_tokens??0),0)
  const totalCogsIdr=rows.reduce((sum,row)=>sum+Number(row.total_ai_cogs_idr??0),0)
  const totalRevenueIdr=rows.reduce((sum,row)=>sum+Number(row.monthly_revenue_idr??0),0)
  const totalMarginIdr=rows.reduce((sum,row)=>sum+Number(row.gross_margin_idr??(Number(row.monthly_revenue_idr??0)-Number(row.total_ai_cogs_idr??0))),0)
  return <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-4">
    <CardHeader>Kuota Paket, Token AI, COGS &amp; Gross Margin</CardHeader>
    <p className="mt-1 text-xs text-slate-400">Pemakaian menggunakan kuota paket bulanan terlebih dahulu, lalu saldo Top-Up yang tidak kedaluwarsa. COGS &amp; margin dihitung dari pemakaian token bulan berjalan.</p>
    {!!rows.length&&<div className="mt-3 grid gap-2 sm:grid-cols-3">
      <WalletMetric label="Total Token AI (Bulan Ini)" value={totalTokens.toLocaleString('id-ID')}/>
      <WalletMetric label="Total COGS AI (IDR)" value={formatRupiah(totalCogsIdr)}/>
      <WalletMetric label="Gross Margin Setelah AI COGS" value={`${formatRupiah(totalMarginIdr)} (Rev ${formatRupiah(totalRevenueIdr)})`}/>
    </div>}
    {topup.error&&<p role="alert" className="mt-2 text-sm text-red-300">{(topup.error as Error).message}</p>}
    <div className="mt-3 grid gap-3 md:grid-cols-[1fr_180px_auto]">
      <Select className={ownerSelectClass} value={tenantId} onChange={event=>setTenantId(event.target.value)}><option value="">Pilih tenant aktif untuk Top-Up</option>{rows.map(row=><option key={row.tenant_id} value={row.tenant_id}>{row.nama_sekolah} • {row.kode_tenant}</option>)}</Select>
      <Input type="number" min="1" step="1" value={credits} onChange={event=>setCredits(event.target.value)} placeholder="Jumlah kredit"/>
      <Button size="sm" disabled={topup.isPending||!tenantId||!Number.isInteger(Number(credits))||Number(credits)<=0} onClick={()=>topup.mutate()}>{topup.isPending?'Menambahkan…':'Tambah Top-Up AI'}</Button>
    </div>
    <div className="mt-4 space-y-3">
      {rows.map(row=><div key={row.tenant_id} className="rounded-lg border border-slate-800 bg-slate-950 p-3">
        <div className="flex flex-wrap items-center justify-between gap-2"><div className="font-semibold">{row.nama_sekolah} <span className="text-xs font-normal text-slate-400">• {row.kode_tenant}</span></div><div className="text-xs text-slate-300">Total tersedia: <b>{Number(row.total_available_credits).toLocaleString('id-ID')}</b></div></div>
        <div className="mt-2 grid gap-2 sm:grid-cols-3 lg:grid-cols-7"><WalletMetric label="Kuota Paket Bulanan" value={Number(row.package_quota_monthly).toLocaleString('id-ID')}/><WalletMetric label="Kuota Terpakai" value={Number(row.package_quota_used).toLocaleString('id-ID')}/><WalletMetric label="Kuota Paket Tersisa" value={Number(row.package_quota_remaining).toLocaleString('id-ID')}/><WalletMetric label="Saldo Top-Up (non-ekspirasi)" value={Number(row.topup_balance).toLocaleString('id-ID')}/><WalletMetric label="Token AI" value={Number(row.total_tokens??0).toLocaleString('id-ID')}/><WalletMetric label="COGS AI (IDR)" value={formatRupiah(row.total_ai_cogs_idr??0)}/><WalletMetric label="Gross Margin" value={formatRupiah(row.gross_margin_idr??0)}/></div>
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

function toDatetimeLocalInput(value?:string|null):string{
  if(!value)return ''
  const cleaned=value.trim().replace(' ','T')
  return cleaned.length>=16?cleaned.slice(0,16):cleaned
}

function emptyPackageForm():PackageForm{
  return {package_code:'',package_name:'',tagline:'',target_segment:'',price_monthly:'0',price_annual:'0',setup_fee:'0',max_siswa:'0',ai_quota_monthly:'0',include_custom_domain:false,include_exambrowser:false,features:'',module_flags:{},badge_text:'',is_highlighted:false,is_public:true,sort_order:'0',is_active:true,promo_active:false,promo_label:'',promo_code:'',promo_price_monthly:'',promo_price_annual:'',promo_setup_fee:'',promo_start_at:'',promo_end_at:''}
}

function packageToForm(item:SaasPackage):PackageForm{
  return {
    id:Number(item.id),package_code:item.package_code,package_name:item.package_name,tagline:item.tagline??'',target_segment:item.target_segment??'',
    price_monthly:String(item.price_monthly),price_annual:String(item.price_annual),setup_fee:String(item.setup_fee),max_siswa:String(item.max_siswa),ai_quota_monthly:String(item.ai_quota_monthly),
    include_custom_domain:packageFlag(item.include_custom_domain),include_exambrowser:packageFlag(item.include_exambrowser),
    features:Array.isArray(item.features)?item.features.join('\n'):'',module_flags:item.module_flags??{},badge_text:item.badge_text??'',
    is_highlighted:packageFlag(item.is_highlighted),is_public:item.is_public===undefined?true:packageFlag(item.is_public),sort_order:String(item.sort_order),is_active:packageFlag(item.is_active),
    promo_active:packageFlag(item.promo_active),promo_label:item.promo_label??'',promo_code:item.promo_code??'',
    promo_price_monthly:item.promo_price_monthly!==null&&item.promo_price_monthly!==undefined?String(item.promo_price_monthly):'',
    promo_price_annual:item.promo_price_annual!==null&&item.promo_price_annual!==undefined?String(item.promo_price_annual):'',
    promo_setup_fee:item.promo_setup_fee!==null&&item.promo_setup_fee!==undefined?String(item.promo_setup_fee):'',
    promo_start_at:toDatetimeLocalInput(item.promo_start_at),promo_end_at:toDatetimeLocalInput(item.promo_end_at),
  }
}

function PackageCatalogPanel({packages,moduleCatalog,loading,error}:{packages:SaasPackage[];moduleCatalog:SchoolModuleItem[];loading:boolean;error:Error|null}){
  const qc=useQueryClient()
  const [subTab,setSubTab]=useState<'packages'|'quotation_catalog'|'company_profile'>('packages')
  const [dialogOpen,setDialogOpen]=useState(false)
  const [copiedCode,setCopiedCode]=useState('')
  const [draft,setDraft]=useState<PackageForm>(emptyPackageForm)
  const optionalPromoNum=(raw:string)=>raw.trim()===''?null:Number(raw)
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
    is_public:draft.is_public?1:0,
    is_active:draft.is_active?1:0,
    promo_active:draft.promo_active?1:0,
    promo_label:draft.promo_label.trim()||null,
    promo_code:draft.promo_code.trim().toUpperCase()||null,
    promo_price_monthly:optionalPromoNum(draft.promo_price_monthly),
    promo_price_annual:optionalPromoNum(draft.promo_price_annual),
    promo_setup_fee:optionalPromoNum(draft.promo_setup_fee),
    promo_start_at:draft.promo_start_at.trim()||null,
    promo_end_at:draft.promo_end_at.trim()||null,
  }}),onSuccess:()=>{setDialogOpen(false);setDraft(emptyPackageForm());void qc.invalidateQueries({queryKey:['saasowner-packages']});void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})}})
  const toggle=useMutation({mutationFn:(item:SaasPackage)=>apiFetch('/saasowner/packages/toggle',{method:'POST',body:{id:Number(item.id),is_active:!packageFlag(item.is_active)}}),onSuccess:()=>{void qc.invalidateQueries({queryKey:['saasowner-packages']});void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})}})
  const remove=useMutation({mutationFn:(item:SaasPackage)=>apiFetch('/saasowner/packages/delete',{method:'POST',body:{id:Number(item.id)}}),onSuccess:()=>{void qc.invalidateQueries({queryKey:['saasowner-packages']});void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})}})
  const updateDraft=<K extends keyof PackageForm>(key:K,value:PackageForm[K])=>setDraft(current=>({...current,[key]:value}))
  const openNew=()=>{setDraft(emptyPackageForm());setDialogOpen(true)}
  const openEdit=(item:SaasPackage)=>{setDraft(packageToForm(item));setDialogOpen(true)}
  const copyPromoLink=(code:string)=>{
    const base=(String(import.meta.env.VITE_PLATFORM_URL||(typeof window!=='undefined'?window.location.origin:''))).replace(/\/+$/,'')
    const url=`${base}/app/public/landing?promo=${encodeURIComponent(code)}#harga`
    if(typeof navigator!=='undefined'&&navigator.clipboard){void navigator.clipboard.writeText(url);setCopiedCode(code);setTimeout(()=>setCopiedCode(''),2500)}
  }
  return <div className="space-y-4">
    <div className="grid gap-3 md:grid-cols-3">
      {[
        {id:'packages' as const,icon:'📦',title:'Paket Langganan Landing Page',desc:'Kelola saas_packages, kapasitas siswa, harga & kuota AI'},
        {id:'quotation_catalog' as const,icon:'☑️',title:'Master Komponen Quotation (Grup A/B/C)',desc:'Ceklis setup, lisensi per siswa & training wilayah EBOSS'},
        {id:'company_profile' as const,icon:'🏢',title:'Profil Perusahaan & Kop Surat Resmi',desc:'Nama badan hukum, bank, NPWP, penandatangan & syarat'},
      ].map(card=>(
        <button
          key={card.id}
          type="button"
          onClick={()=>setSubTab(card.id)}
          className={`cursor-pointer rounded-xl border p-4 text-left transition-all ${subTab===card.id?'border-teal-500/70 bg-teal-950/30 shadow-md':'border-slate-800 bg-slate-900 hover:border-slate-700 hover:bg-slate-800/70'}`}
        >
          <div className="flex items-center gap-2 text-sm font-bold text-white"><span>{card.icon}</span><span>{card.title}</span></div>
          <div className="mt-1 text-xs text-slate-400">{card.desc}</div>
        </button>
      ))}
    </div>
    {subTab==='quotation_catalog'&&<QuotationCatalogManager/>}
    {subTab==='company_profile'&&<CompanyProfileManager/>}
    {subTab==='packages'&&<>
    <Card className="border-slate-800 bg-slate-900 p-4">
      <div className="flex flex-wrap items-center justify-between gap-3"><div><CardHeader>Katalog Paket & Harga (saas_packages)</CardHeader><p className="mt-1 text-xs text-slate-400">Paket, kapasitas, kuota, fitur, dan harga dikelola dari katalog database.</p></div><Button onClick={openNew}>+ Tambah Paket Baru</Button></div>
      {(error||save.error||toggle.error||remove.error)&&<p role="alert" className="mt-3 text-sm text-red-300">{((error||save.error||toggle.error||remove.error) as Error).message}</p>}
      {loading&&<p className="mt-4 text-sm text-slate-400">Memuat katalog paket…</p>}
      <div className="mt-4 overflow-x-auto">
        <table className="min-w-[1320px] w-full border-collapse text-left text-xs">
          <thead><tr className="border-b border-slate-700 text-slate-400">{['Kode Paket','Nama Paket','Visibilitas & Promo','Harga Bulanan','Harga Tahunan','Biaya Setup','Max Siswa','Kuota AI/bln','Domain / ExamBrowser','Urutan','Status','Aksi'].map(label=><th key={label} className="px-2 py-3 font-semibold">{label}</th>)}</tr></thead>
          <tbody>{packages.map(item=>{
            const isPub=item.is_public===undefined?true:packageFlag(item.is_public)
            const pStatus=item.promo_status??'none'
            return <tr key={item.id} className="border-b border-slate-800 align-top">
            <td className="px-2 py-3 font-mono">{item.package_code}</td>
            <td className="px-2 py-3"><div className="font-semibold">{item.package_name}</div><div className="text-[11px] text-slate-400">{item.tagline||item.target_segment||'—'}</div></td>
            <td className="px-2 py-3 space-y-1">
              <div><Badge tone={isPub?'info':'warning'}>{isPub?'Publik':'Harga Spesial (Private)'}</Badge></div>
              {packageFlag(item.promo_active)&&<div className="space-y-0.5 text-[11px]">
                <Badge tone={pStatus==='active'?'success':pStatus==='code_required'?'info':pStatus==='scheduled'?'warning':'neutral'}>
                  {pStatus==='active'?'Promo Aktif':pStatus==='code_required'?`Kode: ${item.promo_code}`:pStatus==='scheduled'?'Promo Terjadwal':pStatus==='expired'?'Promo Berakhir':'Promo'}
                </Badge>
                {item.promo_label&&<div className="text-slate-300">{item.promo_label}</div>}
                {item.promo_code&&<button type="button" onClick={()=>copyPromoLink(item.promo_code!)} className="inline-flex items-center gap-1 text-[11px] font-semibold text-teal-300 hover:underline"><Copy size={11}/>{copiedCode===item.promo_code?'Link disalin!':'Salin Link Promo'}</button>}
              </div>}
            </td>
            <td className="px-2 py-3">
              <div>{formatRupiah(item.price_monthly)}</div>
              {packageFlag(item.promo_active)&&item.promo_price_monthly!==null&&item.promo_price_monthly!==undefined&&<div className="text-[11px] font-semibold text-amber-300">Promo: {formatRupiah(item.promo_price_monthly)}</div>}
            </td>
            <td className="px-2 py-3">
              <div>{formatRupiah(item.price_annual)}</div>
              {packageFlag(item.promo_active)&&item.promo_price_annual!==null&&item.promo_price_annual!==undefined&&<div className="text-[11px] font-semibold text-amber-300">Promo: {formatRupiah(item.promo_price_annual)}</div>}
            </td>
            <td className="px-2 py-3">
              <div>{formatRupiah(item.setup_fee)}</div>
              {packageFlag(item.promo_active)&&item.promo_setup_fee!==null&&item.promo_setup_fee!==undefined&&<div className="text-[11px] font-semibold text-amber-300">Promo: {formatRupiah(item.promo_setup_fee)}</div>}
            </td>
            <td className="px-2 py-3">{Number(item.max_siswa)===0?'Unlimited':Number(item.max_siswa).toLocaleString('id-ID')}</td><td className="px-2 py-3">{item.ai_quota_monthly}</td>
            <td className="px-2 py-3">{packageFlag(item.include_custom_domain)?'Domain':''}{packageFlag(item.include_custom_domain)&&packageFlag(item.include_exambrowser)?' / ':''}{packageFlag(item.include_exambrowser)?'ExamBrowser':''}{!packageFlag(item.include_custom_domain)&&!packageFlag(item.include_exambrowser)?'—':''}</td>
            <td className="px-2 py-3">{item.sort_order}</td><td className="px-2 py-3"><Badge tone={packageFlag(item.is_active)?'success':'neutral'}>{packageFlag(item.is_active)?'Aktif':'Nonaktif'}</Badge></td>
            <td className="px-2 py-3"><div className="flex gap-1"><Button size="sm" variant="outline" onClick={()=>openEdit(item)}>Edit</Button><Button size="sm" variant="outline" disabled={toggle.isPending} onClick={()=>toggle.mutate(item)}>{packageFlag(item.is_active)?'Nonaktifkan':'Aktifkan'}</Button><Button size="sm" variant="danger" disabled={remove.isPending} onClick={()=>{if(window.confirm(`Hapus paket ${item.package_name}?`))remove.mutate(item)}}>Hapus</Button></div></td>
          </tr>})}</tbody>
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
          <label className="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" checked={draft.is_public} onChange={event=>updateDraft('is_public',event.target.checked)}/> Tampilkan di Katalog Publik (matikan untuk Paket Harga Spesial / Private Deal)</label>
          <div className="rounded-xl border border-amber-500/30 bg-amber-950/20 p-4 space-y-3 sm:col-span-2">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div>
                <div className="text-sm font-bold text-amber-200">Pengaturan Harga Promo &amp; Harga Spesial (Dinamis)</div>
                <p className="text-[11px] text-slate-400">Kosongkan kode promo untuk promo publik semua pengunjung, atau isi kode (mis. LAUNCH27) agar harga promo/spesial hanya terbuka via link <code>?promo=KODE</code>.</p>
              </div>
              <label className="flex items-center gap-2 text-xs font-bold text-amber-200"><input type="checkbox" checked={draft.promo_active} onChange={event=>updateDraft('promo_active',event.target.checked)}/> Aktifkan Promo</label>
            </div>
            <div className="grid gap-3 sm:grid-cols-2">
              <label className="text-xs text-slate-300">Label / Badge Promo<Input className="mt-1" value={draft.promo_label} onChange={event=>updateDraft('promo_label',event.target.value)} placeholder="Contoh: Promo Launching 30%"/></label>
              <label className="text-xs text-slate-300">Kode Promo / Voucher (Opsional)<Input className="mt-1 uppercase" value={draft.promo_code} onChange={event=>updateDraft('promo_code',event.target.value.toUpperCase().replace(/[^A-Z0-9_-]/g,''))} placeholder="Kosong = Promo Publik"/></label>
              <label className="text-xs text-slate-300">Harga Promo Bulanan (Opsional)<Input className="mt-1" type="number" min="0" value={draft.promo_price_monthly} onChange={event=>updateDraft('promo_price_monthly',event.target.value)} placeholder="Kosong = pakai harga normal"/></label>
              <label className="text-xs text-slate-300">Harga Promo Tahunan (Opsional)<Input className="mt-1" type="number" min="0" value={draft.promo_price_annual} onChange={event=>updateDraft('promo_price_annual',event.target.value)} placeholder="Kosong = pakai harga normal"/></label>
              <label className="text-xs text-slate-300">Biaya Setup Promo (Opsional, 0 = Gratis)<Input className="mt-1" type="number" min="0" value={draft.promo_setup_fee} onChange={event=>updateDraft('promo_setup_fee',event.target.value)} placeholder="Kosong = pakai setup normal"/></label>
              <div className="hidden sm:block"/>
              <label className="text-xs text-slate-300">Mulai Promo (Opsional)<Input className="mt-1" type="datetime-local" value={draft.promo_start_at} onChange={event=>updateDraft('promo_start_at',event.target.value)}/></label>
              <label className="text-xs text-slate-300">Berakhir Promo (Opsional)<Input className="mt-1" type="datetime-local" value={draft.promo_end_at} onChange={event=>updateDraft('promo_end_at',event.target.value)}/></label>
            </div>
          </div>
          {!!moduleCatalog.length&&<div className="sm:col-span-2"><ModulePresetSelector packageId={draft.id??0} onPresetApplied={(flags)=>updateDraft('module_flags',flags)}/><ModuleFlagsEditor catalog={moduleCatalog} flags={draft.module_flags} onChange={next=>updateDraft('module_flags',next)}/></div>}
        </div>
        {save.error&&<p role="alert" className="mt-3 text-sm text-red-300">{(save.error as Error).message}</p>}
        <div className="mt-4 flex justify-end gap-2"><Button variant="outline" onClick={()=>setDialogOpen(false)}>Batal</Button><Button disabled={save.isPending||!draft.package_code.trim()||!draft.package_name.trim()||[draft.price_monthly,draft.price_annual,draft.setup_fee,draft.max_siswa,draft.ai_quota_monthly,draft.sort_order].some(value=>!value.trim()||!Number.isFinite(Number(value))||Number(value)<0)||[draft.promo_price_monthly,draft.promo_price_annual,draft.promo_setup_fee].some(value=>value.trim()!==''&&(!Number.isFinite(Number(value))||Number(value)<0))} onClick={()=>save.mutate()}>{save.isPending?'Menyimpan…':'Simpan Paket'}</Button></div>
      </div>
    </div>}
    </>}
  </div>
}

function QuotationCatalogManager(){
  const qc=useQueryClient()
  const itemsQuery=useQuery({queryKey:['saasowner-quotation-catalog'],queryFn:async()=> (await apiFetch<{items:QuotationCatalogItem[]}>('/saasowner/quotation-catalog')).data.items})
  const [editId,setEditId]=useState<number|null>(null)
  const [itemCode,setItemCode]=useState('')
  const [groupCode,setGroupCode]=useState<'A'|'B'|'C'>('A')
  const [groupTitle,setGroupTitle]=useState('Setup Cost')
  const [itemName,setItemName]=useState('')
  const [subItemsText,setSubItemsText]=useState('')
  const [pricingMode,setPricingMode]=useState<'amount'|'per_student_month'|'per_student_year'|'included'|'optional'>('amount')
  const [defaultPrice,setDefaultPrice]=useState('0')
  const [unitLabel,setUnitLabel]=useState('Paket')
  const [defaultChecked,setDefaultChecked]=useState(true)
  const [sortOrder,setSortOrder]=useState('10')
  const [isActive,setIsActive]=useState(true)

  const save=useMutation({
    mutationFn:()=>apiFetch('/saasowner/quotation-catalog/save',{
      method:'POST',
      body:{
        id:editId??0,
        item_code:itemCode.trim().toUpperCase(),
        group_code:groupCode,
        group_title:groupTitle.trim(),
        item_name:itemName.trim(),
        sub_items:subItemsText.split('\n').map(s=>s.trim()).filter(Boolean),
        pricing_mode:pricingMode,
        default_price:Number(defaultPrice)||0,
        unit_label:unitLabel.trim()||'Paket',
        is_default_checked:defaultChecked?1:0,
        sort_order:Number(sortOrder)||0,
        is_active:isActive?1:0,
      },
    }),
    onSuccess:()=>{
      setEditId(null);setItemCode('');setItemName('');setSubItemsText('');setDefaultPrice('0')
      void qc.invalidateQueries({queryKey:['saasowner-quotation-catalog']})
      void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})
    },
  })

  const loadForEdit=(item:QuotationCatalogItem)=>{
    setEditId(item.id);setItemCode(item.item_code);setGroupCode(item.group_code);setGroupTitle(item.group_title)
    setItemName(item.item_name);setSubItemsText((item.sub_items||[]).join('\n'));setPricingMode(item.pricing_mode)
    setDefaultPrice(String(item.default_price));setUnitLabel(item.unit_label);setDefaultChecked(Number(item.is_default_checked)===1)
    setSortOrder(String(item.sort_order));setIsActive(Number(item.is_active)===1)
  }

  return <div className="space-y-4">
    <Card className="border-slate-800 bg-slate-900 p-5 space-y-4">
      <div>
        <CardHeader>Master Komponen Ceklis Quotation EBOSS (Grup A / B / C)</CardHeader>
        <p className="mt-1 text-xs text-slate-400">Komponen dinamis untuk penawaran B2B sekolah (Grup A: Setup Cost, Grup B: License, Grup C: Add-Ons &amp; Training Wilayah).</p>
      </div>
      <div className="grid gap-3 sm:grid-cols-3">
        <Input className="rounded-xl" value={itemCode} onChange={e=>setItemCode(e.target.value.toUpperCase())} placeholder="Kode item (mis. C-TRN-BALI)"/>
        <Select className={`${ownerSelectClass} rounded-xl`} value={groupCode} onChange={e=>{const g=e.target.value as 'A'|'B'|'C';setGroupCode(g);setGroupTitle(g==='A'?'Setup Cost':g==='B'?'Yearly / Monthly License Fee':'Others / Add-Ons & Training In School Per Wilayah')}}>
          <option value="A">Grup A — Setup Cost</option>
          <option value="B">Grup B — Yearly / Monthly License Fee</option>
          <option value="C">Grup C — Others / Add-Ons &amp; Training</option>
        </Select>
        <Input className="rounded-xl" value={groupTitle} onChange={e=>setGroupTitle(e.target.value)} placeholder="Judul Grup"/>
        <Input className="rounded-xl sm:col-span-2" value={itemName} onChange={e=>setItemName(e.target.value)} placeholder="Nama Komponen / Deskripsi Utama"/>
        <Select className={`${ownerSelectClass} rounded-xl`} value={pricingMode} onChange={e=>setPricingMode(e.target.value as typeof pricingMode)}>
          <option value="amount">Nominal Rp</option>
          <option value="per_student_month">Per Siswa / Bulan</option>
          <option value="per_student_year">Per Siswa / Tahun</option>
          <option value="included">Included (Gratis)</option>
          <option value="optional">Opsional</option>
        </Select>
        <Input className="rounded-xl" type="number" min="0" value={defaultPrice} onChange={e=>setDefaultPrice(e.target.value)} placeholder="Harga Default (Rp)"/>
        <Input className="rounded-xl" value={unitLabel} onChange={e=>setUnitLabel(e.target.value)} placeholder="Satuan (Paket / / Siswa / / 3 Hari)"/>
        <Input className="rounded-xl" type="number" value={sortOrder} onChange={e=>setSortOrder(e.target.value)} placeholder="Urutan"/>
      </div>
      <Textarea rows={3} className="rounded-xl" value={subItemsText} onChange={e=>setSubItemsText(e.target.value)} placeholder="Sub-item / rincian bullet (satu baris per poin, opsional)"/>
      <div className="flex flex-wrap items-center gap-4 text-xs text-slate-300">
        <label className="flex items-center gap-2"><input type="checkbox" checked={defaultChecked} onChange={e=>setDefaultChecked(e.target.checked)}/> Tercentang Default di Quotation</label>
        <label className="flex items-center gap-2"><input type="checkbox" checked={isActive} onChange={e=>setIsActive(e.target.checked)}/> Komponen Aktif</label>
        <Button size="sm" className="rounded-xl px-4 py-2 text-xs font-semibold" disabled={save.isPending||!itemCode.trim()||!itemName.trim()} onClick={()=>save.mutate()}>{save.isPending?'Menyimpan…':editId?'Simpan Perubahan Komponen':'+ Simpan Komponen'}</Button>
        {editId&&<Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-4 py-2 text-xs" onClick={()=>{setEditId(null);setItemCode('');setItemName('');setSubItemsText('')}}>Batal Edit</Button>}
        {save.error&&<span className="text-red-300">{(save.error as Error).message}</span>}
      </div>
      <div className="grid gap-3 md:grid-cols-2">
        {(itemsQuery.data??[]).map(item=>(
          <div key={item.id} className="rounded-xl border border-slate-800 bg-slate-950 p-4 space-y-2 text-xs">
            <div className="flex items-start justify-between gap-2">
              <div><span className="font-mono text-teal-300">[Grup {item.group_code}] {item.item_code}</span><div className="mt-0.5 text-sm font-bold text-white">{item.item_name}</div></div>
              <Badge tone={Number(item.is_active)===1?'success':'neutral'}>{Number(item.is_active)===1?'Aktif':'Nonaktif'}</Badge>
            </div>
            <div className="text-slate-300">Mode: <b>{item.pricing_mode}</b> • Harga: <b>{item.pricing_mode==='included'?'Included':item.pricing_mode==='optional'?'Opsional':formatRupiah(item.default_price)}</b> {item.unit_label}</div>
            {item.sub_items.length>0&&<ul className="list-disc pl-4 text-slate-400 space-y-0.5">{item.sub_items.map(s=><li key={s}>{s}</li>)}</ul>}
            <div className="pt-1"><Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1 text-xs" onClick={()=>loadForEdit(item)}>Edit Komponen</Button></div>
          </div>
        ))}
      </div>
    </Card>
  </div>
}

function CompanyProfileManager(){
  const qc=useQueryClient()
  const profileQuery=useQuery({queryKey:['saasowner-company-profile'],queryFn:async()=> (await apiFetch<CompanyProfile>('/saasowner/company-profile')).data})
  const [form,setForm]=useState<CompanyProfile>({company_name:'',legal_entity_name:'',tagline:'',address:'',phone:'',whatsapp:'',email:'',website:'',logo_url:'',bank_name:'',bank_account_no:'',bank_account_holder:'',npwp:'',default_signatory_name:'',default_signatory_title:'',default_quotation_terms:''})
  const [notice,setNotice]=useState('')
  useEffect(()=>{if(profileQuery.data?.company_name)setForm(profileQuery.data)},[profileQuery.data])
  const save=useMutation({
    mutationFn:()=>apiFetch<CompanyProfile>('/saasowner/company-profile/save',{method:'POST',body:form}),
    onSuccess:()=>{setNotice('Profil perusahaan & kop surat resmi berhasil disimpan.');void qc.invalidateQueries({queryKey:['saasowner-company-profile']});void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})},
  })
  const setField=<K extends keyof CompanyProfile>(k:K,v:CompanyProfile[K])=>setForm(prev=>({...prev,[k]:v}))
  return <Card className="border-slate-800 bg-slate-900 p-5 space-y-4">
    <div>
      <CardHeader>Profil Perusahaan &amp; Kop Surat Resmi (saas_company_profile)</CardHeader>
      <p className="mt-1 text-xs text-slate-400">Identitas perusahaan, rekening bank resmi Single Billing, NPWP, dan penandatangan default untuk Quotation, Invoice, dan Dokumen Legal.</p>
    </div>
    <div className="grid gap-3 sm:grid-cols-2">
      <label className="text-xs text-slate-400">Nama Perusahaan / Brand<Input className="mt-1 rounded-xl" value={form.company_name} onChange={e=>setField('company_name',e.target.value)}/></label>
      <label className="text-xs text-slate-400">Nama Badan Hukum (PT/CV)<Input className="mt-1 rounded-xl" value={form.legal_entity_name} onChange={e=>setField('legal_entity_name',e.target.value)}/></label>
      <label className="text-xs text-slate-400">Tagline<Input className="mt-1 rounded-xl" value={form.tagline} onChange={e=>setField('tagline',e.target.value)}/></label>
      <label className="text-xs text-slate-400">Website Resmi<Input className="mt-1 rounded-xl" value={form.website} onChange={e=>setField('website',e.target.value)}/></label>
      <label className="text-xs text-slate-400">Telepon<Input className="mt-1 rounded-xl" value={form.phone} onChange={e=>setField('phone',e.target.value)}/></label>
      <label className="text-xs text-slate-400">WhatsApp Resmi<Input className="mt-1 rounded-xl" value={form.whatsapp} onChange={e=>setField('whatsapp',e.target.value)}/></label>
      <label className="text-xs text-slate-400">Email Resmi<Input className="mt-1 rounded-xl" value={form.email} onChange={e=>setField('email',e.target.value)}/></label>
      <label className="text-xs text-slate-400">NPWP Perusahaan<Input className="mt-1 rounded-xl" value={form.npwp} onChange={e=>setField('npwp',e.target.value)}/></label>
      <label className="text-xs text-slate-400">Nama Bank Resmi<Input className="mt-1 rounded-xl" value={form.bank_name} onChange={e=>setField('bank_name',e.target.value)}/></label>
      <label className="text-xs text-slate-400">Nomor Rekening Resmi<Input className="mt-1 rounded-xl" value={form.bank_account_no} onChange={e=>setField('bank_account_no',e.target.value)}/></label>
      <label className="text-xs text-slate-400">Atas Nama Rekening<Input className="mt-1 rounded-xl" value={form.bank_account_holder} onChange={e=>setField('bank_account_holder',e.target.value)}/></label>
      <label className="text-xs text-slate-400">Logo URL (opsional)<Input className="mt-1 rounded-xl" value={form.logo_url} onChange={e=>setField('logo_url',e.target.value)}/></label>
      <label className="text-xs text-slate-400">Pejabat Penandatangan Default<Input className="mt-1 rounded-xl" value={form.default_signatory_name} onChange={e=>setField('default_signatory_name',e.target.value)}/></label>
      <label className="text-xs text-slate-400">Jabatan Penandatangan Default<Input className="mt-1 rounded-xl" value={form.default_signatory_title} onChange={e=>setField('default_signatory_title',e.target.value)}/></label>
      <label className="text-xs text-slate-400 sm:col-span-2">Alamat Kantor<Textarea rows={2} className="mt-1 rounded-xl" value={form.address} onChange={e=>setField('address',e.target.value)}/></label>
      <label className="text-xs text-slate-400 sm:col-span-2">Syarat &amp; Ketentuan Default Quotation<Textarea rows={5} className="mt-1 rounded-xl" value={form.default_quotation_terms} onChange={e=>setField('default_quotation_terms',e.target.value)}/></label>
    </div>
    <div className="flex flex-wrap items-center gap-3">
      <Button className="rounded-xl px-5 py-2.5 text-sm font-semibold" disabled={save.isPending||!form.company_name.trim()||!form.legal_entity_name.trim()} onClick={()=>{setNotice('');save.mutate()}}>{save.isPending?'Menyimpan…':'💾 Simpan Profil Perusahaan'}</Button>
      {notice&&<span className="text-xs text-emerald-300">{notice}</span>}
      {save.error&&<span className="text-xs text-red-300">{(save.error as Error).message}</span>}
    </div>
  </Card>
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

function CrmPanel({role,packages,activities,onCreateQuotation}:{role:Role;packages:SaasPackage[];activities:CrmActivityItem[];onCreateQuotation:(lead:Record<string,unknown>)=>void}){
  const qc=useQueryClient()
  const leads=useQuery({
    queryKey:['saasowner-leads'],
    queryFn:async()=> (await apiFetch<{items:Record<string,unknown>[]}>('/saasowner/leads')).data.items,
  })
  const [editLeadId,setEditLeadId]=useState<number>(0)
  const [nama,setNama]=useState('');const[jenjang,setJenjang]=useState('');const[pic,setPic]=useState('');const[wa,setWa]=useState('');const[students,setStudents]=useState('')
  const [packageCode,setPackageCode]=useState('')
  const [leadStatus,setLeadStatus]=useState('lead_baru')
  const [attentionTo,setAttentionTo]=useState('')
  const [ccTo,setCcTo]=useState('')
  const [address,setAddress]=useState('')
  const [regionZone,setRegionZone]=useState('')
  const [nextFollowupDate,setNextFollowupDate]=useState('')
  const [winWinNotes,setWinWinNotes]=useState('')
  const [actLeadId,setActLeadId]=useState('')
  const [actType,setActType]=useState('whatsapp')
  const [actSummary,setActSummary]=useState('')
  const [actOutcome,setActOutcome]=useState('')
  const [actNextDate,setActNextDate]=useState('')

  const selectedPackage=packages.find(packageItem=>packageItem.package_code===packageCode)
  const resetLeadForm=()=>{setEditLeadId(0);setNama('');setJenjang('');setPic('');setWa('');setStudents('');setPackageCode('');setLeadStatus('lead_baru');setAttentionTo('');setCcTo('');setAddress('');setRegionZone('');setNextFollowupDate('');setWinWinNotes('')}
  const save=useMutation({
    mutationFn:()=>apiFetch('/saasowner/leads/save',{
      method:'POST',
      body:{
        id:editLeadId||undefined,
        nama_sekolah:nama,jenjang,
        jumlah_siswa:Number(students)||selectedPackage?.max_siswa||0,
        student_count:Number(students)||selectedPackage?.max_siswa||0,
        nama_pic:pic,no_wa:wa,paket_minat:packageCode,package_id:Number(selectedPackage?.id)||0,
        status:leadStatus,attention_to:attentionTo,cc_to:ccTo,address,region_zone:regionZone,
        next_followup_date:nextFollowupDate,win_win_notes:winWinNotes,
      },
    }),
    onSuccess:()=>{resetLeadForm();void qc.invalidateQueries({queryKey:['saasowner-leads']})},
  })
  const saveActivity=useMutation({
    mutationFn:()=>apiFetch('/saasowner/crm/activities/save',{
      method:'POST',
      body:{lead_id:Number(actLeadId),activity_type:actType,summary:actSummary,outcome:actOutcome,next_followup_date:actNextDate},
    }),
    onSuccess:()=>{setActSummary('');setActOutcome('');setActNextDate('');void qc.invalidateQueries({queryKey:['saasowner-bootstrap']});void qc.invalidateQueries({queryKey:['saasowner-leads']})},
  })

  const loadLeadForEdit=(l:Record<string,unknown>)=>{
    setEditLeadId(Number(l.id)||0)
    setNama(String(l.nama_sekolah??''))
    setJenjang(String(l.jenjang??''))
    setPic(String(l.nama_pic??''))
    setWa(String(l.no_wa??''))
    setStudents(String(l.student_count||l.jumlah_siswa||''))
    setPackageCode(String(l.paket_minat??''))
    setLeadStatus(String(l.status??'lead_baru'))
    setAttentionTo(String(l.attention_to??''))
    setCcTo(String(l.cc_to??''))
    setAddress(String(l.address??''))
    setRegionZone(String(l.region_zone??''))
    setNextFollowupDate(String(l.next_followup_date??''))
    setWinWinNotes(String(l.win_win_notes??''))
  }

  return (
    <div className="space-y-4">
      <div className="grid gap-4 lg:grid-cols-[420px_1fr]">
        <Card className="border-slate-800 bg-slate-900 p-4 space-y-2.5">
          <div className="flex items-center justify-between"><CardHeader>{editLeadId?'Edit Prospek Sekolah':'Prospek Sekolah Baru'}</CardHeader>{editLeadId>0&&<Button size="sm" variant="outline" className="rounded-xl text-xs" onClick={resetLeadForm}>Batal</Button>}</div>
          <Input className="rounded-xl" value={nama} onChange={e=>setNama(e.target.value)} placeholder="Nama sekolah / yayasan"/>
          <div className="grid gap-2 sm:grid-cols-2">
            <Select className={`${ownerSelectClass} rounded-xl`} value={jenjang} onChange={e=>setJenjang(e.target.value)}>
              <option value="">Jenjang</option><option value="MI">MI</option><option value="SD">SD</option><option value="SMP">SMP/MTs</option><option value="SMA">SMA/MA</option><option value="SMK">SMK</option><option value="YAYASAN">Yayasan</option>
            </Select>
            <Select className={`${ownerSelectClass} rounded-xl`} value={leadStatus} onChange={e=>setLeadStatus(e.target.value)}>
              <option value="lead_baru">Lead Baru</option><option value="dihubungi">Dihubungi</option><option value="jadwal_demo">Jadwal Demo</option><option value="trial">Trial</option><option value="menunggu_bos">Menunggu BOS</option><option value="closing">Closing</option><option value="batal">Batal</option>
            </Select>
          </div>
          <Select className={`${ownerSelectClass} rounded-xl`} value={packageCode} onChange={e=>{const code=e.target.value;setPackageCode(code);const item=packages.find(pkg=>pkg.package_code===code);if(item&&Number(item.max_siswa)>0)setStudents(String(item.max_siswa))}}>
            <option value="">Paket kapasitas yang diminati</option>{packages.filter(item=>packageFlag(item.is_active)).map(packageItem=><option key={packageItem.id} value={packageItem.package_code}>{packageItem.package_name} • {Number(packageItem.max_siswa)===0?'Tanpa batas':`hingga ${Number(packageItem.max_siswa).toLocaleString('id-ID')}`} siswa</option>)}
          </Select>
          <div className="grid gap-2 sm:grid-cols-2">
            <Input className="rounded-xl" type="number" min="0" value={students} onChange={e=>setStudents(e.target.value)} placeholder="Estimasi jumlah siswa"/>
            <Input className="rounded-xl" value={regionZone} onChange={e=>setRegionZone(e.target.value)} placeholder="Zona wilayah (Jabodetabek/Jabar/dll)"/>
            <Input className="rounded-xl" value={pic} onChange={e=>setPic(e.target.value)} placeholder="Nama PIC"/>
            <Input className="rounded-xl" value={wa} onChange={e=>setWa(e.target.value)} placeholder="WhatsApp / Telp"/>
            <Input className="rounded-xl" value={attentionTo} onChange={e=>setAttentionTo(e.target.value)} placeholder="Attention To (UP Kepsek/Ketua)"/>
            <Input className="rounded-xl" value={ccTo} onChange={e=>setCcTo(e.target.value)} placeholder="Cc (Bendahara/Wakasek/Operator)"/>
          </div>
          <Input className="rounded-xl" type="date" value={nextFollowupDate} onChange={e=>setNextFollowupDate(e.target.value)} title="Jadwal Follow-Up Berikutnya"/>
          <Textarea rows={2} className="rounded-xl" value={address} onChange={e=>setAddress(e.target.value)} placeholder="Alamat lengkap sekolah"/>
          <Textarea rows={2} className="rounded-xl" value={winWinNotes} onChange={e=>setWinWinNotes(e.target.value)} placeholder="Catatan Win-Win Negosiasi (Dia Mau Apa vs Kita Dapat Apa)"/>
          {save.error&&<p className="text-xs text-red-300">{(save.error as Error).message}</p>}
          <Button className="w-full rounded-xl" disabled={!nama||save.isPending} onClick={()=>save.mutate()}>{save.isPending?'Menyimpan…':editLeadId?'Simpan Perubahan Prospek':'Tambah Lead'}</Button>
        </Card>
        <div className="space-y-4">
          <Card className="border-slate-800 bg-slate-900 p-4">
            <CardHeader>Pipeline Prospek Sekolah ({(leads.data??[]).length})</CardHeader>
            <div className="mt-3 max-h-[30rem] space-y-2.5 overflow-y-auto pr-1">
              {(leads.data??[]).map((l)=>(
                <div key={String(l.id)} className="rounded-xl border border-slate-800 bg-slate-950 p-3.5 text-sm space-y-2">
                  <div className="flex flex-wrap items-start justify-between gap-2">
                    <div>
                      <div className="font-bold text-white">{String(l.nama_sekolah||'-')} <span className="text-xs font-normal text-slate-400">• {String(l.jenjang||'—')} • {Number(l.student_count||l.jumlah_siswa||0)} siswa</span></div>
                      <div className="mt-0.5 text-xs text-slate-400">PIC: {String(l.nama_pic||'-')} ({String(l.no_wa||'-')}) {l.attention_to?`• UP: ${String(l.attention_to)}`:''} {l.region_zone?`• Zona: ${String(l.region_zone)}`:''}</div>
                    </div>
                    <div className="flex flex-wrap items-center gap-1.5">
                      {Boolean(l.promo_code)&&<Badge tone="warning">Promo: {String(l.promo_code)}</Badge>}
                      <Badge tone="info">{String(l.status||'lead_baru')}</Badge>
                    </div>
                  </div>
                  {Boolean(l.win_win_notes)&&<div className="rounded-lg border border-amber-800/40 bg-amber-950/20 px-2.5 py-1.5 text-xs text-amber-200">Win-Win: {String(l.win_win_notes)}</div>}
                  <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <span className="text-[11px] text-slate-500">{l.next_followup_date?`Follow-up: ${String(l.next_followup_date)}`:'Belum ada jadwal follow-up'}</span>
                    <div className="flex flex-wrap gap-2">
                      <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>loadLeadForEdit(l)}>Edit</Button>
                      <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>setActLeadId(String(l.id))}>+ Log Aktivitas</Button>
                      {role==='owner'&&<Button size="sm" className="rounded-xl px-3 py-1.5 text-xs" onClick={()=>onCreateQuotation(l)}>📄 Buat Quotation EBOSS</Button>}
                    </div>
                  </div>
                </div>
              ))}
            </div>
          </Card>
          <Card className="border-slate-800 bg-slate-900 p-4 space-y-3">
            <CardHeader>Log Aktivitas Follow-Up (WA / Telepon / Visit / Demo)</CardHeader>
            <div className="grid gap-2 sm:grid-cols-3">
              <Select className={`${ownerSelectClass} rounded-xl`} value={actLeadId} onChange={e=>setActLeadId(e.target.value)}>
                <option value="">Pilih Prospek Sekolah</option>
                {(leads.data??[]).map(l=><option key={String(l.id)} value={String(l.id)}>{String(l.nama_sekolah||'')}</option>)}
              </Select>
              <Select className={`${ownerSelectClass} rounded-xl`} value={actType} onChange={e=>setActType(e.target.value)}>
                <option value="whatsapp">WhatsApp</option><option value="call">Telepon</option><option value="visit">Kunjungan Sekolah</option><option value="demo">Demo Aplikasi</option><option value="negotiation">Negosiasi Win-Win</option>
              </Select>
              <Input className="rounded-xl" type="date" value={actNextDate} onChange={e=>setActNextDate(e.target.value)} title="Jadwal follow-up berikutnya"/>
            </div>
            <div className="grid gap-2 sm:grid-cols-[1.5fr_1fr_auto]">
              <Input className="rounded-xl" value={actSummary} onChange={e=>setActSummary(e.target.value)} placeholder="Ringkasan hasil follow-up / keberatan kepsek..."/>
              <Input className="rounded-xl" value={actOutcome} onChange={e=>setActOutcome(e.target.value)} placeholder="Outcome / kesepakatan singkat"/>
              <Button size="sm" className="rounded-xl px-4 py-2 text-xs" disabled={!actLeadId||!actSummary.trim()||saveActivity.isPending} onClick={()=>saveActivity.mutate()}>{saveActivity.isPending?'Menyimpan…':'Catat Aktivitas'}</Button>
            </div>
            <div className="max-h-48 space-y-1.5 overflow-y-auto pr-1">
              {activities.slice(0,20).map(a=><div key={a.id} className="rounded-xl border border-slate-800 bg-slate-950 p-2.5 text-xs">
                <div className="flex justify-between gap-2 font-semibold text-slate-200"><span>[{a.activity_type.toUpperCase()}] {a.nama_sekolah||`Lead #${a.lead_id}`}</span><span className="text-slate-500">{formatDateTime(a.created_at)}</span></div>
                <div className="mt-1 text-slate-300">{a.summary}{a.outcome?` — Outcome: ${a.outcome}`:''}</div>
              </div>)}
              {activities.length===0&&<div className="text-xs text-slate-500">Belum ada aktivitas follow-up tercatat.</div>}
            </div>
          </Card>
        </div>
      </div>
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
  const verifyPartner=useMutation({
    mutationFn:(input:{id:number;active:number;verification_status:'approved'|'rejected'})=>apiFetch('/saasowner/partners/save',{method:'POST',body:input}),
    onSuccess:()=>{void qc.invalidateQueries({queryKey:['saasowner-partners']});void qc.invalidateQueries({queryKey:['saasowner-commissions']})},
  })
  const payout=useMutation({
    mutationFn:(input:{partner_id:number;amount:number|null;include_saved:boolean})=>apiFetch('/saasowner/commissions/payout-partner',{method:'POST',body:input}),
    onSuccess:()=>{void qc.invalidateQueries({queryKey:['saasowner-commissions']});void qc.invalidateQueries({queryKey:['saasowner-partners']})},
  })
  const walletById=new Map((commissions.data?.wallets??[]).map(wallet=>[wallet.partner_id,wallet]))
  const commissionItems=commissions.data?.items??[]
  const formError=save.error||partners.error
  const anyActionError=saveWallet.error||verifyPartner.error||payout.error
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
        <PackageTierRateEditor packages={packages} value={tierRatesJson} onChange={setTierRatesJson} className="sm:col-span-2 lg:col-span-4"/>
        <div className="sm:col-span-2 lg:col-span-4"><Button className="rounded-xl" disabled={!nama.trim()||!code.trim()||save.isPending||Number(setupRate)<0||Number(setupRate)>100||Number(recurringRate)<0||Number(recurringRate)>100||Number(payoutDelayDays)<0||Number(payoutDelayDays)>3650||(payoutMode==='saved'&&!savingGoalLabel.trim())} onClick={()=>save.mutate()}>{save.isPending?'Menyimpan…':'Simpan Mitra & Tarif'}</Button></div>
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
        <div className="grid gap-4 lg:grid-cols-[minmax(300px,1fr)_minmax(0,1.4fr)]">
          <div className="min-w-0 space-y-3">
            <div className="flex flex-wrap items-start justify-between gap-2">
              <div><h3 className="font-bold">{partner.nama}</h3><div className="mt-1 text-xs text-slate-400">{partner.code} • {partnerTypeLabel(partner.partner_type)}</div></div>
              {partner.verification_status==='pending_verification'
                ?<Badge tone="warning">Menunggu Verifikasi</Badge>
                :partner.verification_status==='rejected'
                  ?<Badge tone="danger">Ditolak</Badge>
                  :<Badge tone={partner.active?'success':'neutral'}>{partner.active?'Aktif':'Nonaktif'}</Badge>}
            </div>
            {partner.verification_status==='pending_verification'&&<div className="flex flex-wrap gap-2">
              <Button size="sm" disabled={verifyPartner.isPending} onClick={()=>verifyPartner.mutate({id:partner.id,active:1,verification_status:'approved'})}>Setujui Mitra</Button>
              <Button size="sm" variant="outline" className="border-rose-600/60 text-rose-300 hover:bg-rose-950/60" disabled={verifyPartner.isPending} onClick={()=>verifyPartner.mutate({id:partner.id,active:0,verification_status:'rejected'})}>Tolak</Button>
            </div>}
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
          <div className="min-w-0 space-y-3">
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
  return <details className="rounded-xl border border-slate-800 bg-slate-950/60 p-3.5">
    <summary className="cursor-pointer text-xs font-semibold text-slate-200">Ubah Tarif Komisi &amp; Mode Dompet</summary>
    <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
      <label className="min-w-0 text-[11px] text-slate-400">Komisi setup (%)<Input className="mt-1 rounded-xl" type="number" min="0" max="100" step="0.01" value={setupRate} onChange={e=>setSetupRate(e.target.value)}/></label>
      <label className="min-w-0 text-[11px] text-slate-400">Komisi recurring (%)<Input className="mt-1 rounded-xl" type="number" min="0" max="100" step="0.01" value={recurringRate} onChange={e=>setRecurringRate(e.target.value)}/></label>
      <label className="min-w-0 text-[11px] text-slate-400">Jeda pencairan (hari)<Input className="mt-1 rounded-xl" type="number" min="0" max="3650" value={delay} onChange={e=>setDelay(e.target.value)}/></label>
      <label className="min-w-0 text-[11px] text-slate-400">Mode dompet
        <Select className={`${ownerSelectClass} mt-1 rounded-xl`} value={mode} onChange={e=>setMode(e.target.value as 'direct'|'saved')}><option value="direct">Ambil Langsung / Sesuai Jadwal</option><option value="saved">Ditabung</option></Select>
      </label>
      {mode==='saved'&&<label className="min-w-0 text-[11px] text-slate-400 sm:col-span-2">Label target tabungan<Input className="mt-1 rounded-xl" value={label} onChange={e=>setLabel(e.target.value)} placeholder="Label target tabungan"/></label>}
      <PackageTierRateEditor packages={packages} value={tierRatesJson} onChange={setTierRatesJson} className="sm:col-span-2"/>
      <Button size="sm" variant="outline" className="rounded-xl sm:col-span-2" disabled={saving||invalid||(mode===partner.payout_mode&&label===(partner.saving_goal_label||'')&&setup===Number(partner.setup_rate)&&recurring===Number(partner.recurring_rate)&&tierRatesJson===(partner.tier_rates_json||'{}')&&payoutDelay===Number(partner.payout_delay_days))} onClick={()=>onSave({id:partner.id,setup_rate:setup,recurring_rate:recurring,tier_rates_json:tierRatesJson,payout_delay_days:payoutDelay,payout_mode:mode,saving_goal_label:label.trim()})}>Simpan Tarif &amp; Dompet</Button>
    </div>
  </details>
}

function PackageTierRateEditor({packages,value,onChange,className='sm:col-span-2'}:{packages:SaasPackage[];value:string;onChange:(value:string)=>void;className?:string}){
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
  return <div className={`min-w-0 space-y-2 ${className}`}>
    <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
      <Select className={`${ownerSelectClass} rounded-xl sm:col-span-2`} value={packageCode} onChange={event=>setPackageCode(event.target.value)}><option value="">Pilih paket untuk tarif khusus</option>{packages.map(item=><option key={item.id} value={item.package_code}>{item.package_name} • {item.package_code}</option>)}</Select>
      <Input className="rounded-xl" type="number" min="0" max="100" step="0.01" value={setupRate} onChange={event=>setSetupRate(event.target.value)} placeholder="Setup (%)"/>
      <Input className="rounded-xl" type="number" min="0" max="100" step="0.01" value={recurringRate} onChange={event=>setRecurringRate(event.target.value)} placeholder="Recurring (%)"/>
      <Button type="button" size="sm" variant="outline" className="rounded-xl sm:col-span-2" disabled={!packageCode||setupRate===''||recurringRate===''||Number(setupRate)<0||Number(setupRate)>100||Number(recurringRate)<0||Number(recurringRate)>100} onClick={apply}>Terapkan Tarif Paket</Button>
    </div>
    <Textarea className="rounded-xl font-mono text-xs" rows={2} value={value} onChange={event=>{onChange(event.target.value);setError('')}} placeholder='{"kode-paket":{"setup_rate":12,"recurring_rate":6},"jenjang":10}'/>
    {error&&<p role="alert" className="mt-1 text-xs text-red-300">{error}</p>}
  </div>
}

function WalletMetric({label,value}:{label:string;value:string}){
  return <div className="rounded-lg border border-slate-800 bg-slate-950 p-2.5"><div className="text-[10px] uppercase tracking-wide text-slate-500">{label}</div><div className="mt-1 text-sm font-bold text-slate-100">{value}</div></div>
}

function KeuanganPanel({role,packages,overview,leads,prefillLead,onClearPrefillLead,initialSubTab,onClearInitialSubTab}:{role:Role;packages:SaasPackage[];overview:Bootstrap['overview'];leads:Record<string,unknown>[];prefillLead:Record<string,unknown>|null;onClearPrefillLead:()=>void;initialSubTab?:string;onClearInitialSubTab?:()=>void}){
  const qc=useQueryClient()
  const accounting=role!=='staff_ops'
  const [subTab,setSubTab]=useState<'quotations'|'invoices'|'receipts'|'vouchers'|'reconcile'|'hr_payroll'|'internal'>(accounting?'quotations':'hr_payroll')
  const [editingQuoteId,setEditingQuoteId]=useState<number>(0)
  const [tenantId,setTenantId]=useState('');const[leadId,setLeadId]=useState('');const[quoteId,setQuoteId]=useState('')
  const [schoolName,setSchoolName]=useState('');const[recipientAddress,setRecipientAddress]=useState('');const[recipientPhone,setRecipientPhone]=useState('')
  const [attentionTo,setAttentionTo]=useState('');const[ccTo,setCcTo]=useState('')
  const [subjectTitle,setSubjectTitle]=useState('Quotation For Nalarist OS - Integrated School Information System')
  const [packageCode,setPackageCode]=useState('');const[planTerm,setPlanTerm]=useState<'monthly'|'semester_bos'|'annual'|'bridge_spk_bos'>('monthly');const[partnerId,setPartnerId]=useState('');const[studentCount,setStudentCount]=useState('')
  const [concessionDiscount,setConcessionDiscount]=useState('0');const[concessionLabel,setConcessionLabel]=useState('');const[winWinDealNote,setWinWinDealNote]=useState('')
  const [termsConditions,setTermsConditions]=useState(overview.company_profile?.default_quotation_terms??'')
  const [signatoryName,setSignatoryName]=useState(overview.company_profile?.default_signatory_name??'')
  const [signatoryTitle,setSignatoryTitle]=useState(overview.company_profile?.default_signatory_title??'')
  const [selectedModules,setSelectedModules]=useState<string[]>(()=>uatChecklistItems.slice())
  const [quoteItems,setQuoteItems]=useState<Array<QuotationLineItem&{checked:boolean}>>(()=>(overview.quotation_catalog_items??[]).filter(i=>Number(i.is_active)===1).map(i=>({
    checked:Number(i.is_default_checked)===1,
    group_code:i.group_code,
    item_code:i.item_code,
    item_name:i.item_name,
    sub_items:i.sub_items??[],
    pricing_mode:i.pricing_mode,
    price:Number(i.default_price)||0,
    qty:1,
    unit_label:i.unit_label||'Paket',
    include_in_total:false,
  })))

  // Invoice & Receipt states
  const [invLeadId,setInvLeadId]=useState('');const[invTenantId,setInvTenantId]=useState('');const[invSchoolName,setInvSchoolName]=useState('')
  const [invPaymentTermLabel,setInvPaymentTermLabel]=useState('100% Upon Confirmation')
  const [invTotalOverride,setInvTotalOverride]=useState('')
  const [invDueDate,setInvDueDate]=useState('')
  const [invoice,setInvoice]=useState('');const[receiptAmount,setReceiptAmount]=useState('')
  const [payerName,setPayerName]=useState('');const[paymentMethod,setPaymentMethod]=useState('bank')
  const [bankAccountLabel,setBankAccountLabel]=useState(()=>[overview.company_profile?.bank_name,overview.company_profile?.bank_account_no,overview.company_profile?.bank_account_holder].filter(Boolean).join(' • '))
  const [paymentRef,setPaymentRef]=useState('');const[paymentForNotes,setPaymentForNotes]=useState('')

  // Internal Kasbon/Payroll states
  const [advanceAmount,setAdvanceAmount]=useState('1500000');const[grossSalary,setGrossSalary]=useState('');const[employeeId,setEmployeeId]=useState('');const[employeeName,setEmployeeName]=useState('');const[ym,setYm]=useState(new Date().toISOString().slice(0,7));const[deduction,setDeduction]=useState('0')
  const [purpose,setPurpose]=useState('');const[advanceId,setAdvanceId]=useState('');const[lpjAmount,setLpjAmount]=useState('')
  const [journalResult,setJournalResult]=useState('')

  const applyLeadToQuotation=(lead:Record<string,unknown>)=>{
    setLeadId(String(lead.id??''))
    setSchoolName(String(lead.nama_sekolah??''))
    setRecipientAddress(String(lead.address??''))
    setRecipientPhone(String(lead.no_wa??''))
    setAttentionTo(String(lead.attention_to||lead.nama_pic||''))
    setCcTo(String(lead.cc_to??''))
    setStudentCount(String(lead.student_count||lead.jumlah_siswa||''))
    setWinWinDealNote(String(lead.win_win_notes??''))
    if(lead.paket_minat)setPackageCode(String(lead.paket_minat))
  }

  useEffect(()=>{
    if(!prefillLead)return
    setSubTab('quotations')
    applyLeadToQuotation(prefillLead)
    onClearPrefillLead()
  },[prefillLead,onClearPrefillLead])

  useEffect(()=>{
    if(!initialSubTab)return
    if(initialSubTab==='invoices'&&accounting)setSubTab('invoices')
    else if(initialSubTab==='internal')setSubTab('internal')
    else if(initialSubTab==='hr_payroll')setSubTab('hr_payroll')
    else if(initialSubTab==='vouchers'&&accounting)setSubTab('vouchers')
    else if(initialSubTab==='reconcile'&&accounting)setSubTab('reconcile')
    onClearInitialSubTab?.()
  },[initialSubTab,accounting,onClearInitialSubTab])

  // Fase 3 HR Core, Attendance/KPI & 2-Column Payslip states
  const [hrYm,setHrYm]=useState(new Date().toISOString().slice(0,7))
  const [attStatus,setAttStatus]=useState<'present'|'remote'|'field_visit'|'leave'>('present')
  const [attNotes,setAttNotes]=useState('')
  const [staffEditId,setStaffEditId]=useState<number>(0)
  const [staffNo,setStaffNo]=useState('');const[staffFullName,setStaffFullName]=useState('');const[staffDivision,setStaffDivision]=useState('OPERATIONS');const[staffPosition,setStaffPosition]=useState('')
  const [staffKtp,setStaffKtp]=useState('');const[staffBankName,setStaffBankName]=useState('');const[staffBankAcc,setStaffBankAcc]=useState('');const[staffBpjsTk,setStaffBpjsTk]=useState('');const[staffBpjsKes,setStaffBpjsKes]=useState('');const[staffNpwp,setStaffNpwp]=useState('');const[staffBaseSalary,setStaffBaseSalary]=useState('')
  const [selectedStaffProfileId,setSelectedStaffProfileId]=useState('')
  const [incomeRows,setIncomeRows]=useState<PayrollLineItem[]>([{label:'Basic Salary',amount:0},{label:'Project Allowance',amount:0},{label:'Transport Allowance',amount:0}])
  const [empContribRows,setEmpContribRows]=useState<PayrollLineItem[]>([{label:'BPJS TK Perusahaan',amount:0}])
  const [deductionRows,setDeductionRows]=useState<PayrollLineItem[]>([{label:'BPJS / JAMSOSTEK',amount:0},{label:'DPLK',amount:0},{label:'PPh 21',amount:0}])
  const [autoDeductKasbon,setAutoDeductKasbon]=useState(false)
  const [payslipNotes,setPayslipNotes]=useState('')

  // Fase 4 Payment Voucher & Bank Reconcile / General Ledger states
  const [pvPayee,setPvPayee]=useState('');const[pvCategory,setPvCategory]=useState('vps_cloud');const[pvCoa,setPvCoa]=useState('5001');const[pvAmount,setPvAmount]=useState('');const[pvDate,setPvDate]=useState(new Date().toISOString().slice(0,10));const[pvMethod,setPvMethod]=useState('bank');const[pvRef,setPvRef]=useState('');const[pvDesc,setPvDesc]=useState('')
  const [recYm,setRecYm]=useState('');const[recCoa,setRecCoa]=useState('')

  const hrAttKpi=useQuery({queryKey:['saasowner-hr-att-kpi',hrYm],queryFn:async()=>(await apiFetch<{ym:string;attendance:StaffAttendanceItem[];kpi:StaffKpiRow[]}>(`/saasowner/hr/attendance-kpi?ym=${encodeURIComponent(hrYm)}`)).data,enabled:subTab==='hr_payroll'})
  const recLedger=useQuery({queryKey:['saasowner-bank-rec-ledger',recYm,recCoa],queryFn:async()=>(await apiFetch<{ym:string;coa_code:string;bank_reconcile:{total_inflow:number;total_outflow:number;net_cash_flow:number;mutations:BankMutationRow[]};coa_accounts:Array<{code:string;name:string;account_type:string}>;general_ledger:GeneralLedgerRow[]}>(`/saasowner/finance/bank-reconcile-ledger?ym=${encodeURIComponent(recYm)}&coa_code=${encodeURIComponent(recCoa)}`)).data,enabled:accounting&&subTab==='reconcile'})

  const saveStaffMut=useMutation({
    mutationFn:()=>apiFetch('/saasowner/hr/staff-profiles/save',{method:'POST',body:{id:staffEditId||undefined,staff_no:staffNo,full_name:staffFullName,division:staffDivision,position:staffPosition,ktp_no:staffKtp,bank_name:staffBankName,bank_account_no:staffBankAcc,bpjs_tk_no:staffBpjsTk,bpjs_kes_no:staffBpjsKes,npwp:staffNpwp,base_salary:Number(staffBaseSalary)||0}}),
    onSuccess:()=>{setStaffEditId(0);setStaffNo('');setStaffFullName('');setStaffPosition('');setStaffKtp('');setStaffBankName('');setStaffBankAcc('');setStaffBpjsTk('');setStaffBpjsKes('');setStaffNpwp('');setStaffBaseSalary('');void qc.invalidateQueries({queryKey:['saasowner-bootstrap']});void qc.invalidateQueries({queryKey:['saasowner-hr-att-kpi']})},
  })
  const clockAttMut=useMutation({
    mutationFn:(action:'clock_in'|'clock_out')=>apiFetch('/saasowner/hr/attendance/clock',{method:'POST',body:{action,status:attStatus,notes:attNotes}}),
    onSuccess:()=>{setAttNotes('');void qc.invalidateQueries({queryKey:['saasowner-hr-att-kpi']})},
  })
  const saveDetailedPayrollMut=useMutation({
    mutationFn:()=>apiFetch('/saasowner/payroll',{method:'POST',body:{
      staff_profile_id:Number(selectedStaffProfileId)||undefined,
      employee_id:Number(employeeId)||undefined,
      employee_name:employeeName,
      ym,
      income_items:incomeRows.filter(r=>r.label.trim()!==''&&Number(r.amount)>=0),
      employer_contribution_items:empContribRows.filter(r=>r.label.trim()!==''&&Number(r.amount)>0),
      deduction_items:deductionRows.filter(r=>r.label.trim()!==''&&Number(r.amount)>0),
      auto_deduct_kasbon:autoDeductKasbon,
      notes:payslipNotes,
    }}),
    onSuccess:r=>{setJournalResult(r.message);void qc.invalidateQueries({queryKey:['saasowner-bootstrap']});void qc.invalidateQueries({queryKey:['saasowner-pnl']})},
  })
  const exportPayslipHtml=useMutation({
    mutationFn:({id}:{id:number;preview:Window})=>apiFetch<{html:string}>('/saasowner/hr/payslip/export',{method:'POST',body:{id,format:'html'}}),
    onSuccess:(res,{preview})=>{preview.document.open();preview.document.write(res.data.html);preview.document.close()},
    onError:(_e,{preview})=>preview.close(),
  })
  const downloadPayslipDocx=useMutation({mutationFn:(id:number)=>apiDownload(`/saasowner/hr/payslip/export?id=${id}&format=docx`)})
  const savePvMut=useMutation({
    mutationFn:()=>apiFetch('/saasowner/finance/payment-vouchers/save',{method:'POST',body:{payee_name:pvPayee,category:pvCategory,expense_coa_code:pvCoa,amount:Number(pvAmount),voucher_date:pvDate,payment_method:pvMethod,bank_account_label:bankAccountLabel,reference_no:pvRef,description:pvDesc}}),
    onSuccess:()=>{setPvPayee('');setPvAmount('');setPvRef('');setPvDesc('');void qc.invalidateQueries({queryKey:['saasowner-bootstrap']});void qc.invalidateQueries({queryKey:['saasowner-pnl']});void qc.invalidateQueries({queryKey:['saasowner-bank-rec-ledger']})},
  })
  const exportPvHtml=useMutation({
    mutationFn:({id}:{id:number;preview:Window})=>apiFetch<{html:string}>('/saasowner/finance/payment-vouchers/export',{method:'POST',body:{id,format:'html'}}),
    onSuccess:(res,{preview})=>{preview.document.open();preview.document.write(res.data.html);preview.document.close()},
    onError:(_e,{preview})=>preview.close(),
  })
  const downloadPvDocx=useMutation({mutationFn:(id:number)=>apiDownload(`/saasowner/finance/payment-vouchers/export?id=${id}&format=docx`)})

  const partners=useQuery({queryKey:['saasowner-quotation-partners'],queryFn:async()=> (await apiFetch<{items:Partner[]}>('/saasowner/partners')).data.items,enabled:accounting})
  const checkedItems=quoteItems.filter(it=>it.checked)
  const calcBaseTotal=checkedItems.reduce((sum,it)=>{
    if(it.pricing_mode==='amount')return sum+(Number(it.price)||0)*(Number(it.qty)>0?Number(it.qty):1)
    if((it.pricing_mode==='per_student_month'||it.pricing_mode==='per_student_year')&&it.include_in_total){
      const mult=Number(it.qty)>0?Number(it.qty):(Number(studentCount)||1)
      return sum+(Number(it.price)||0)*mult
    }
    return sum
  },0)
  const calcFinalTotal=Math.max(0,calcBaseTotal-(Number(concessionDiscount)||0))

  const quotation=useMutation({
    mutationFn:()=>apiFetch<{id:number}>('/saasowner/quotation',{
      method:'POST',
      body:{
        id:editingQuoteId||undefined,
        tenant_id:Number(tenantId)||0,
        lead_id:Number(leadId)||0,
        package_code:packageCode||undefined,
        termin:planTerm,
        student_count:Number(studentCount)||0,
        partner_id:Number(partnerId)||0,
        school_name:schoolName,
        recipient_address:recipientAddress,
        recipient_phone:recipientPhone,
        attention_to:attentionTo,
        cc_to:ccTo,
        subject_title:subjectTitle,
        line_items:checkedItems,
        selected_modules:selectedModules,
        concession_discount:Number(concessionDiscount)||0,
        concession_label:concessionLabel,
        win_win_deal_note:winWinDealNote,
        terms_conditions:termsConditions,
        signatory_name:signatoryName,
        signatory_title:signatoryTitle,
      },
    }),
    onSuccess:r=>{
      setEditingQuoteId(0);setQuoteId(String(r.data.id));setJournalResult(r.message)
      void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})
    },
  })

  const invoiceCreate=useMutation({
    mutationFn:()=>apiFetch<{id:number}>('/saasowner/invoice',{
      method:'POST',
      body:{
        quotation_id:Number(quoteId)||0,
        tenant_id:Number(invTenantId||tenantId)||0,
        lead_id:Number(invLeadId||leadId)||0,
        school_name:invSchoolName||schoolName,
        termin:planTerm,
        payment_term_label:invPaymentTermLabel,
        total_amount:invTotalOverride!==''?Number(invTotalOverride):undefined,
        due_date:invDueDate||undefined,
      },
    }),
    onSuccess:r=>{
      setInvoice(String(r.data.id));setJournalResult(r.message)
      void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})
    },
  })

  const receipt=useMutation({
    mutationFn:()=>apiFetch('/saasowner/receipt',{
      method:'POST',
      body:{
        invoice_id:Number(invoice),
        amount:Number(receiptAmount),
        payment_method:paymentMethod,
        payment_reference:paymentRef,
        payer_name:payerName,
        bank_account_label:bankAccountLabel,
        payment_for_notes:paymentForNotes,
      },
    }),
    onSuccess:r=>{setJournalResult(r.message);setReceiptAmount('');setPaymentRef('');void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})},
  })

  const lifecycleMut=useMutation({
    mutationFn:(input:{doc_type:'quotation'|'invoice'|'receipt';id:number;lifecycle_state:'draft'|'confirmed'|'locked'})=>apiFetch('/saasowner/billing/lifecycle',{method:'POST',body:input}),
    onSuccess:()=>{void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})},
  })

  const exportDocHtml=useMutation({
    mutationFn:({doc_type,id}:{doc_type:'quotation'|'invoice'|'receipt';id:number;preview:Window})=>apiFetch<{html:string}>('/saasowner/billing/document/export',{method:'POST',body:{doc_type,id,format:'html'}}),
    onSuccess:(res,{preview})=>{preview.document.open();preview.document.write(res.data.html);preview.document.close()},
    onError:(_e,{preview})=>preview.close(),
  })

  const downloadBillingDocx=useMutation({
    mutationFn:({doc_type,id}:{doc_type:'quotation'|'invoice'|'receipt';id:number})=>apiDownload(`/saasowner/billing/document/export?doc_type=${doc_type}&id=${id}&format=docx`),
  })

  const travel=useMutation({mutationFn:()=>apiFetch('/saasowner/travel/request',{method:'POST',body:{purpose,advance_amount:Number(advanceAmount)}}),onSuccess:r=>setJournalResult(r.message)})
  const lpj=useMutation({mutationFn:()=>apiFetch('/saasowner/travel/lpj',{method:'POST',body:{id:Number(advanceId),lpj_amount:Number(lpjAmount),lpj_items:[]}}),onSuccess:r=>setJournalResult(r.message)})
  const travelPay=useMutation({mutationFn:()=>apiFetch('/saasowner/travel/pay',{method:'POST',body:{id:Number(advanceId)}}),onSuccess:r=>setJournalResult(r.message)})
  const travelSettlement=useMutation({mutationFn:()=>apiFetch('/saasowner/travel/settle',{method:'POST',body:{id:Number(advanceId)}}),onSuccess:r=>setJournalResult(r.message)})
  const payroll=useMutation({mutationFn:()=>apiFetch('/saasowner/payroll',{method:'POST',body:{employee_id:Number(employeeId),employee_name:employeeName,ym,gross_salary:Number(grossSalary),deduction:Number(deduction)}}),onSuccess:r=>setJournalResult(r.message)})
  const reportPnl=useQuery({queryKey:['saasowner-pnl'],queryFn:async()=> (await apiFetch<Record<string,unknown>>('/saasowner/reports/profit-loss')).data,enabled:role==='owner'||role==='accounting'})
  const reportTax=useQuery({queryKey:['saasowner-tax'],queryFn:async()=> (await apiFetch<Record<string,unknown>>('/saasowner/reports/tax')).data,enabled:role==='owner'||role==='accounting'})

  const quotations=overview.quotations??[]
  const invoices=overview.invoices??[]
  const receipts=overview.receipts??[]
  const staffProfiles=overview.staff_profiles??[]
  const payrolls=overview.payrolls??[]
  const paymentVouchers=overview.payment_vouchers??[]
  const travelAdvances=overview.travel_advances??[]
  const calcPayslipIncome=incomeRows.reduce((s,r)=>s+(Number(r.amount)||0),0)
  const calcPayslipDeduction=deductionRows.reduce((s,r)=>s+(Number(r.amount)||0),0)
  const calcPayslipNet=Math.max(0,calcPayslipIncome-calcPayslipDeduction)

  const loadQuotationForEdit=(q:QuotationRecord)=>{
    setEditingQuoteId(q.id);setTenantId(q.tenant_id?String(q.tenant_id):'');setLeadId(q.lead_id?String(q.lead_id):'')
    setSchoolName(q.school_name||q.display_school||'');setRecipientAddress(q.recipient_address||'');setRecipientPhone(q.recipient_phone||'')
    setAttentionTo(q.attention_to||'');setCcTo(q.cc_to||'');setSubjectTitle(q.subject_title||'Quotation For Nalarist OS - Integrated School Information System')
    setStudentCount(q.student_count?String(q.student_count):'');setConcessionDiscount(String(q.concession_discount||0));setConcessionLabel(q.concession_label||'')
    setWinWinDealNote(q.win_win_deal_note||'');setTermsConditions(q.terms_conditions||'');setSignatoryName(q.signatory_name||'');setSignatoryTitle(q.signatory_title||'')
    try{const mods=JSON.parse(q.selected_modules_json||'[]');if(Array.isArray(mods)&&mods.length)setSelectedModules(mods)}catch{/* ignore */}
    try{
      const lines=JSON.parse(q.line_items_json||'[]') as QuotationLineItem[]
      if(Array.isArray(lines)&&lines.length){
        setQuoteItems(lines.map(it=>({...it,checked:true})))
      }
    }catch{/* ignore */}
  }

  return <div className="space-y-4">
    <div className={`grid gap-3 sm:grid-cols-2 ${accounting?'lg:grid-cols-4':'lg:grid-cols-2'}`}>
      {(accounting?[
        {id:'quotations' as const,label:'📝 Quotation EBOSS A/B/C',badge:String(quotations.length)},
        {id:'invoices' as const,label:'🧾 Invoice & Termin BOS',badge:String(invoices.length)},
        {id:'receipts' as const,label:'🏅 Official Receipt',badge:String(receipts.length)},
        {id:'vouchers' as const,label:'💸 Payment Voucher',badge:String(paymentVouchers.length)},
        {id:'reconcile' as const,label:'🏦 Rekonsiliasi Bank & Buku Besar',badge:'GL'},
        {id:'hr_payroll' as const,label:'👥 HR, Absensi/KPI & Slip Gaji',badge:String(payrolls.length)},
        {id:'internal' as const,label:'🧳 Kasbon, LPJ & Laba Rugi',badge:String(travelAdvances.length)},
      ]:[
        {id:'hr_payroll' as const,label:'👥 Absensi, KPI & Slip Gaji Saya',badge:String(payrolls.length)},
        {id:'internal' as const,label:'🧳 Kasbon & LPJ Dinas',badge:String(travelAdvances.length)},
      ]).map(t=>(
        <button key={t.id} type="button" onClick={()=>setSubTab(t.id)} className={`flex cursor-pointer items-center justify-between gap-2 rounded-xl border p-3.5 text-left text-xs font-bold transition-all ${subTab===t.id?'border-teal-500/70 bg-teal-950/30 text-white':'border-slate-800 bg-slate-900 text-slate-300 hover:border-slate-700 hover:bg-slate-800/70'}`}>
          <span>{t.label}</span>
          <span className="rounded-lg border border-slate-700 bg-slate-950 px-2 py-0.5 text-[11px]">{t.badge}</span>
        </button>
      ))}
    </div>

    {accounting&&subTab==='quotations'&&<div className="space-y-4">
      <Card className="border-slate-800 bg-slate-900 p-5 space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div><CardHeader>{editingQuoteId?`Edit Quotation #${editingQuoteId}`:'📝 Builder Quotation EBOSS (Grup A / B / C)'}</CardHeader><p className="mt-1 text-xs text-slate-400">Ceklis komponen Grup A/B/C, sesuaikan harga &amp; mode secara fleksibel, pilih 20 modul, dan catat negosiasi Win-Win lapangan.</p></div>
          {editingQuoteId>0&&<Button size="sm" variant="outline" className="rounded-xl text-xs" onClick={()=>setEditingQuoteId(0)}>+ Mode Buat Baru</Button>}
        </div>

        <div className="grid gap-3 sm:grid-cols-3">
          {role==='owner'&&leads.length>0&&<Select className={`${ownerSelectClass} rounded-xl`} value={leadId} onChange={e=>{const id=e.target.value;setLeadId(id);const found=leads.find(l=>String(l.id)===id);if(found)applyLeadToQuotation(found)}}>
            <option value="">Tarik Data dari Prospek CRM (Opsional)</option>
            {leads.map(l=><option key={String(l.id)} value={String(l.id)}>{String(l.nama_sekolah||'Lead')} ({String(l.status||'')})</option>)}
          </Select>}
          <Select className={`${ownerSelectClass} rounded-xl`} value={tenantId} onChange={e=>{const id=e.target.value;setTenantId(id);const t=overview.tenants.find(x=>String(x.id)===id);if(t)setSchoolName(t.nama_sekolah)}}>
            <option value="">Atau Pilih Tenant Terdaftar (Opsional)</option>
            {overview.tenants.map(t=><option key={t.id} value={t.id}>{t.nama_sekolah} ({t.kode_tenant})</option>)}
          </Select>
          <Select className={`${ownerSelectClass} rounded-xl`} value={packageCode} onChange={e=>setPackageCode(e.target.value)}>
            <option value="">Paket Acuan Katalog (Opsional)</option>
            {packages.filter(item=>packageFlag(item.is_active)).map(p=><option key={p.id} value={p.package_code}>{p.package_name}</option>)}
          </Select>
          <Input className="rounded-xl" value={schoolName} onChange={e=>setSchoolName(e.target.value)} placeholder="Nama Sekolah / Yayasan (To)"/>
          <Input className="rounded-xl" value={attentionTo} onChange={e=>setAttentionTo(e.target.value)} placeholder="Attention To (UP Kepala Sekolah/Ketua)"/>
          <Input className="rounded-xl" value={ccTo} onChange={e=>setCcTo(e.target.value)} placeholder="Cc (Wakasek / Bendahara / Operator)"/>
          <Input className="rounded-xl sm:col-span-2" value={subjectTitle} onChange={e=>setSubjectTitle(e.target.value)} placeholder="Judul Penawaran"/>
          <Input className="rounded-xl" type="number" min="0" value={studentCount} onChange={e=>setStudentCount(e.target.value)} placeholder="Estimasi Jumlah Siswa"/>
          <Input className="rounded-xl sm:col-span-2" value={recipientAddress} onChange={e=>setRecipientAddress(e.target.value)} placeholder="Alamat Lengkap Sekolah"/>
          <Input className="rounded-xl" value={recipientPhone} onChange={e=>setRecipientPhone(e.target.value)} placeholder="No. Telp / WhatsApp Sekolah"/>
          <Select className={`${ownerSelectClass} rounded-xl`} value={planTerm} onChange={e=>setPlanTerm(e.target.value as typeof planTerm)}>
            <option value="monthly">Bulanan</option><option value="semester_bos">Semesteran / Dana BOS</option><option value="annual">Tahunan</option><option value="bridge_spk_bos">Bridge SPK BOS</option>
          </Select>
          <Select className={`${ownerSelectClass} rounded-xl`} value={partnerId} onChange={e=>setPartnerId(e.target.value)}>
            <option value="">Tanpa mitra referral</option>
            {(partners.data??[]).filter(p=>p.active).map(p=><option key={p.id} value={p.id}>{p.nama} • {p.code}</option>)}
          </Select>
        </div>

        <div className="space-y-3 rounded-xl border border-slate-800 bg-slate-950 p-4">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <div className="text-sm font-bold text-teal-300">Komponen Ceklis EBOSS (Grup A / B / C — 100% Editable)</div>
            <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>setQuoteItems(prev=>[...prev,{checked:true,group_code:'C',item_code:`CUSTOM-${prev.length+1}`,item_name:'Komponen Tambahan Kustom',sub_items:[],pricing_mode:'amount',price:0,qty:1,unit_label:'Paket',include_in_total:false}])}>+ Tambah Baris Kustom</Button>
          </div>
          <div className="space-y-2.5">
            {quoteItems.map((it,idx)=>(
              <div key={`${it.item_code}-${idx}`} className={`rounded-xl border p-3 text-xs space-y-2 ${it.checked?'border-teal-700/60 bg-slate-900/90':'border-slate-800/80 bg-slate-950/60 opacity-70'}`}>
                <div className="grid gap-2 sm:grid-cols-[auto_85px_1fr_160px_130px_110px]">
                  <label className="flex items-center gap-1.5 font-bold text-teal-300"><input type="checkbox" className="accent-teal-400" checked={it.checked} onChange={e=>setQuoteItems(prev=>prev.map((x,i)=>i===idx?{...x,checked:e.target.checked}:x))}/></label>
                  <Select className={`${ownerSelectClass} rounded-xl`} value={it.group_code} onChange={e=>setQuoteItems(prev=>prev.map((x,i)=>i===idx?{...x,group_code:e.target.value as 'A'|'B'|'C'}:x))}><option value="A">Grup A</option><option value="B">Grup B</option><option value="C">Grup C</option></Select>
                  <Input className="rounded-xl" value={it.item_name} onChange={e=>setQuoteItems(prev=>prev.map((x,i)=>i===idx?{...x,item_name:e.target.value}:x))} placeholder="Nama Komponen"/>
                  <Select className={`${ownerSelectClass} rounded-xl`} value={it.pricing_mode} onChange={e=>setQuoteItems(prev=>prev.map((x,i)=>i===idx?{...x,pricing_mode:e.target.value as QuotationLineItem['pricing_mode']}:x))}>
                    <option value="amount">Nominal Rp</option>
                    <option value="per_student_month">Per Siswa / Bulan</option>
                    <option value="per_student_year">Per Siswa / Tahun</option>
                    <option value="included">Included</option>
                    <option value="waived">Waived (Konsesi)</option>
                    <option value="optional">Opsional (-)</option>
                  </Select>
                  <Input className="rounded-xl" type="number" min="0" value={String(it.price)} disabled={['included','waived','optional'].includes(it.pricing_mode)} onChange={e=>setQuoteItems(prev=>prev.map((x,i)=>i===idx?{...x,price:Number(e.target.value)||0}:x))} placeholder="Harga Rp"/>
                  <Input className="rounded-xl" value={it.unit_label} onChange={e=>setQuoteItems(prev=>prev.map((x,i)=>i===idx?{...x,unit_label:e.target.value}:x))} placeholder="Satuan"/>
                </div>
                {it.checked&&<div className="grid gap-2 sm:grid-cols-[1fr_auto]">
                  <Textarea rows={1} className="rounded-xl text-[11px]" value={(it.sub_items||[]).join('\n')} onChange={e=>setQuoteItems(prev=>prev.map((x,i)=>i===idx?{...x,sub_items:e.target.value.split('\n').map(s=>s.trim()).filter(Boolean)}:x))} placeholder="Sub-item / bullet (1 baris per poin, opsional)"/>
                  {(it.pricing_mode==='per_student_month'||it.pricing_mode==='per_student_year')&&<label className="flex items-center gap-1.5 text-[11px] text-slate-300"><input type="checkbox" checked={Boolean(it.include_in_total)} onChange={e=>setQuoteItems(prev=>prev.map((x,i)=>i===idx?{...x,include_in_total:e.target.checked}:x))}/> Hitung ke Total Awal</label>}
                </div>}
              </div>
            ))}
          </div>
        </div>

        <details className="rounded-xl border border-slate-800 bg-slate-950 p-4">
          <summary className="cursor-pointer text-xs font-bold text-slate-200">☑️ Checklist 20 Modul Standar Nalarist OS ({selectedModules.length}/20 Modul Terpilih)</summary>
          <div className="mt-3 grid gap-2 sm:grid-cols-2">
            {uatChecklistItems.map(m=>(
              <label key={m} className="flex items-start gap-2 text-xs text-slate-300">
                <input type="checkbox" className="mt-0.5 accent-teal-400" checked={selectedModules.includes(m)} onChange={e=>setSelectedModules(prev=>e.target.checked?[...prev,m]:prev.filter(x=>x!==m))}/>
                <span>{m}</span>
              </label>
            ))}
          </div>
        </details>

        <div className="grid gap-3 rounded-xl border border-amber-800/50 bg-amber-950/15 p-4 sm:grid-cols-2">
          <div className="sm:col-span-2 text-xs font-bold text-amber-300">🤝 Kotak Negosiasi Win-Win Lapangan</div>
          <Input className="rounded-xl" type="number" min="0" value={concessionDiscount} onChange={e=>setConcessionDiscount(e.target.value)} placeholder="Potongan Khusus / Konsesi Komunitas (Rp)"/>
          <Input className="rounded-xl" value={concessionLabel} onChange={e=>setConcessionLabel(e.target.value)} placeholder="Label Konsesi (mis. Potongan Khusus Mitra KKM)"/>
          <Textarea rows={2} className="rounded-xl sm:col-span-2" value={winWinDealNote} onChange={e=>setWinWinDealNote(e.target.value)} placeholder="Catatan Internal Win-Win (Dia Dapat Apa vs Kita Dapat Apa)"/>
          <Input className="rounded-xl" value={signatoryName} onChange={e=>setSignatoryName(e.target.value)} placeholder="Pejabat Penandatangan"/>
          <Input className="rounded-xl" value={signatoryTitle} onChange={e=>setSignatoryTitle(e.target.value)} placeholder="Jabatan Penandatangan"/>
          <Textarea rows={3} className="rounded-xl sm:col-span-2" value={termsConditions} onChange={e=>setTermsConditions(e.target.value)} placeholder="Syarat & Ketentuan Quotation"/>
        </div>

        <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-800 bg-slate-950 p-4">
          <div className="text-sm">Subtotal Tagihan Awal: <b>{formatRupiah(calcBaseTotal)}</b> • Konsesi: <b>-{formatRupiah(concessionDiscount)}</b> • Total Akhir: <b className="text-teal-300">{formatRupiah(calcFinalTotal)}</b></div>
          <Button className="rounded-xl px-5 py-2.5 text-sm font-semibold" disabled={quotation.isPending||(!schoolName.trim()&&!tenantId&&!leadId)} onClick={()=>quotation.mutate()}>{quotation.isPending?'Menyimpan…':editingQuoteId?'💾 Simpan Perubahan Quotation':'💾 Simpan Quotation EBOSS'}</Button>
        </div>
        {quotation.error&&<p className="text-xs text-red-300">{(quotation.error as Error).message}</p>}
        {journalResult&&<p className="text-xs text-emerald-400">{journalResult}</p>}
      </Card>

      <Card className="border-slate-800 bg-slate-900 p-4 space-y-3">
        <CardHeader>Daftar Quotation EBOSS ({quotations.length})</CardHeader>
        <div className="space-y-2.5">
          {quotations.map(q=>(
            <div key={q.id} className="rounded-xl border border-slate-800 bg-slate-950 p-4 text-xs space-y-2">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div><span className="font-mono font-bold text-teal-300">{q.quotation_number}</span> • <b className="text-sm text-white">{q.display_school||q.school_name||'Sekolah Mitra'}</b> {q.attention_to?`• UP: ${q.attention_to}`:''}</div>
                <div className="flex items-center gap-1.5">
                  <Badge tone={q.lifecycle_state==='locked'?'danger':q.lifecycle_state==='confirmed'?'success':'neutral'}>{(q.lifecycle_state||'draft').toUpperCase()}</Badge>
                  <Badge tone="info">{q.status}</Badge>
                </div>
              </div>
              <div className="text-slate-300">Total Komitmen: <b>{formatRupiah(q.final_amount>0?q.final_amount:(Number(q.setup_amount)+Number(q.subscription_amount)+Number(q.ai_topup_amount)))}</b> • Berlaku s/d: {q.valid_until}</div>
              <div className="flex flex-wrap gap-2 pt-1">
                {q.lifecycle_state!=='locked'&&<Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>loadQuotationForEdit(q)}>Edit</Button>}
                <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>{const p=window.open('about:blank','_blank');if(p)exportDocHtml.mutate({doc_type:'quotation',id:q.id,preview:p})}}>🖨️ Cetak / PDF</Button>
                <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>downloadBillingDocx.mutate({doc_type:'quotation',id:q.id})}>📝 Unduh .DOCX</Button>
                {q.lifecycle_state==='draft'&&<Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>lifecycleMut.mutate({doc_type:'quotation',id:q.id,lifecycle_state:'confirmed'})}>✓ Confirm</Button>}
                {q.lifecycle_state!=='locked'&&<Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>lifecycleMut.mutate({doc_type:'quotation',id:q.id,lifecycle_state:'locked'})}>🔒 Lock</Button>}
                <Button size="sm" className="rounded-xl px-3 py-1.5 text-xs" onClick={()=>{
                  setQuoteId(String(q.id));setInvLeadId(q.lead_id?String(q.lead_id):'');setInvTenantId(q.tenant_id?String(q.tenant_id):'')
                  setInvSchoolName(q.display_school||q.school_name||'');setInvTotalOverride(String(q.final_amount>0?q.final_amount:(Number(q.setup_amount)+Number(q.subscription_amount)+Number(q.ai_topup_amount))))
                  setSubTab('invoices')
                }}>➡️ Konversi 1-Klik ke Invoice</Button>
              </div>
            </div>
          ))}
        </div>
      </Card>
    </div>}

    {accounting&&subTab==='invoices'&&<div className="space-y-4">
      <Card className="border-slate-800 bg-slate-900 p-5 space-y-3">
        <CardHeader>🧾 Terbitkan Invoice / Tagihan Termin BOS</CardHeader>
        <div className="grid gap-3 sm:grid-cols-3">
          <Select className={`${ownerSelectClass} rounded-xl`} value={quoteId} onChange={e=>{const id=e.target.value;setQuoteId(id);const q=quotations.find(x=>String(x.id)===id);if(q){setInvSchoolName(q.display_school||q.school_name||'');setInvLeadId(q.lead_id?String(q.lead_id):'');setInvTenantId(q.tenant_id?String(q.tenant_id):'');setInvTotalOverride(String(q.final_amount>0?q.final_amount:(Number(q.setup_amount)+Number(q.subscription_amount))))}}}>
            <option value="">Pilih Quotation Sumber (Opsional)</option>
            {quotations.map(q=><option key={q.id} value={String(q.id)}>{q.quotation_number} • {q.display_school||q.school_name||''}</option>)}
          </Select>
          <Input className="rounded-xl" value={invSchoolName} onChange={e=>setInvSchoolName(e.target.value)} placeholder="Nama Sekolah / Yayasan"/>
          <Input className="rounded-xl" value={invPaymentTermLabel} onChange={e=>setInvPaymentTermLabel(e.target.value)} placeholder="Skema Termin (mis. Termin 1 DP 50% BOS)"/>
          <Input className="rounded-xl" type="number" min="0" value={invTotalOverride} onChange={e=>setInvTotalOverride(e.target.value)} placeholder="Nominal Tagihan Invoice (Rp, editable untuk DP/Termin)"/>
          <Input className="rounded-xl" type="date" value={invDueDate} onChange={e=>setInvDueDate(e.target.value)} title="Jatuh Tempo Invoice"/>
          <Button className="rounded-xl" disabled={invoiceCreate.isPending||(!quoteId&&!invSchoolName.trim()&&!invTenantId)} onClick={()=>invoiceCreate.mutate()}>{invoiceCreate.isPending?'Menerbitkan…':'Terbitkan Invoice Resmi'}</Button>
        </div>
        {invoiceCreate.error&&<p className="text-xs text-red-300">{(invoiceCreate.error as Error).message}</p>}
      </Card>

      <Card className="border-slate-800 bg-slate-900 p-4 space-y-3">
        <CardHeader>Daftar Invoice B2B ({invoices.length})</CardHeader>
        <div className="space-y-2.5">
          {invoices.map(inv=>(
            <div key={inv.id} className="rounded-xl border border-slate-800 bg-slate-950 p-4 text-xs space-y-2">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div><span className="font-mono font-bold text-teal-300">{inv.invoice_number}</span> • <b className="text-sm text-white">{inv.display_school||inv.school_name||'Sekolah Mitra'}</b></div>
                <div className="flex items-center gap-1.5">
                  <Badge tone={inv.lifecycle_state==='locked'?'danger':inv.lifecycle_state==='confirmed'?'success':'neutral'}>{(inv.lifecycle_state||'draft').toUpperCase()}</Badge>
                  <Badge tone={inv.status==='paid'?'success':inv.status==='partial'?'warning':'info'}>{inv.status}</Badge>
                </div>
              </div>
              <div className="text-slate-300">Termin: <b>{inv.payment_term_label||inv.termin}</b> • Total: <b>{formatRupiah(inv.total_amount)}</b> • Dibayar: <b>{formatRupiah(inv.paid_amount)}</b> • Sisa: <b className="text-amber-300">{formatRupiah(inv.balance_due>0?inv.balance_due:Math.max(0,Number(inv.total_amount)-Number(inv.paid_amount)))}</b> • Jatuh Tempo: {inv.due_date}</div>
              <div className="flex flex-wrap gap-2 pt-1">
                <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>{const p=window.open('about:blank','_blank');if(p)exportDocHtml.mutate({doc_type:'invoice',id:inv.id,preview:p})}}>🖨️ Cetak / PDF</Button>
                <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>downloadBillingDocx.mutate({doc_type:'invoice',id:inv.id})}>📝 Unduh .DOCX</Button>
                {inv.lifecycle_state!=='locked'&&<Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>lifecycleMut.mutate({doc_type:'invoice',id:inv.id,lifecycle_state:inv.lifecycle_state==='draft'?'confirmed':'locked'})}>{inv.lifecycle_state==='draft'?'✓ Confirm':'🔒 Lock'}</Button>}
                {inv.status!=='paid'&&<Button size="sm" className="rounded-xl px-3 py-1.5 text-xs" onClick={()=>{
                  const rem=inv.balance_due>0?Number(inv.balance_due):Math.max(0,Number(inv.total_amount)-Number(inv.paid_amount))
                  setInvoice(String(inv.id));setReceiptAmount(String(rem));setPayerName(inv.display_school||inv.school_name||'');setPaymentForNotes(`Pembayaran ${inv.invoice_number}${inv.payment_term_label?` (${inv.payment_term_label})`:''}`);setSubTab('receipts')
                }}>💳 Catat Pembayaran →</Button>}
              </div>
            </div>
          ))}
        </div>
      </Card>
    </div>}

    {accounting&&subTab==='receipts'&&<div className="space-y-4">
      <Card className="border-slate-800 bg-slate-900 p-5 space-y-3">
        <CardHeader>🏅 Verifikasi Pembayaran &amp; Terbitkan Official Receipt</CardHeader>
        <div className="grid gap-3 sm:grid-cols-3">
          <Select className={`${ownerSelectClass} rounded-xl`} value={invoice} onChange={e=>{const id=e.target.value;setInvoice(id);const inv=invoices.find(x=>String(x.id)===id);if(inv){const rem=inv.balance_due>0?Number(inv.balance_due):Math.max(0,Number(inv.total_amount)-Number(inv.paid_amount));setReceiptAmount(String(rem));setPayerName(inv.display_school||inv.school_name||'');setPaymentForNotes(`Pembayaran ${inv.invoice_number}`)}}}>
            <option value="">Pilih Invoice yang Dibayar</option>
            {invoices.filter(i=>i.status!=='paid').map(i=><option key={i.id} value={String(i.id)}>{i.invoice_number} • {i.display_school||i.school_name||''} (Sisa {formatRupiah(i.balance_due>0?i.balance_due:Math.max(0,Number(i.total_amount)-Number(i.paid_amount)))})</option>)}
          </Select>
          <Input className="rounded-xl" type="number" min="1" value={receiptAmount} onChange={e=>setReceiptAmount(e.target.value)} placeholder="Nominal Pembayaran (Penuh / Termin)"/>
          <Input className="rounded-xl" value={payerName} onChange={e=>setPayerName(e.target.value)} placeholder="Telah Terima Dari (Nama Sekolah/Penyetor)"/>
          <Select className={`${ownerSelectClass} rounded-xl`} value={paymentMethod} onChange={e=>setPaymentMethod(e.target.value)}><option value="bank">Transfer Bank Resmi</option><option value="va">Virtual Account</option><option value="qris">QRIS</option><option value="cash">Tunai</option></Select>
          <Input className="rounded-xl" value={bankAccountLabel} onChange={e=>setBankAccountLabel(e.target.value)} placeholder="Rekening Tujuan"/>
          <Input className="rounded-xl" value={paymentRef} onChange={e=>setPaymentRef(e.target.value)} placeholder="Referensi / No. Bukti Transfer"/>
          <Input className="rounded-xl sm:col-span-2" value={paymentForNotes} onChange={e=>setPaymentForNotes(e.target.value)} placeholder="Keterangan Pembayaran (Untuk Pembayaran...)"/>
          <Button className="rounded-xl" disabled={!invoice||Number(receiptAmount)<=0||receipt.isPending} onClick={()=>receipt.mutate()}>{receipt.isPending?'Memproses…':'Verifikasi & Terbitkan Official Receipt'}</Button>
        </div>
        {receipt.error&&<p className="text-xs text-red-300">{(receipt.error as Error).message}</p>}
      </Card>

      <Card className="border-slate-800 bg-slate-900 p-4 space-y-3">
        <CardHeader>Daftar Official Receipt / Kwitansi Resmi ({receipts.length})</CardHeader>
        <div className="space-y-2.5">
          {receipts.map(r=>(
            <div key={r.id} className="rounded-xl border border-slate-800 bg-slate-950 p-4 text-xs space-y-2">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div><span className="font-mono font-bold text-emerald-300">{r.receipt_number}</span> • <b className="text-sm text-white">{r.display_payer||r.payer_name||'Sekolah Mitra'}</b></div>
                <Badge tone="success">{formatRupiah(r.received_amount)}</Badge>
              </div>
              <div className="text-slate-300">Invoice: <b>{r.invoice_number||`#${r.invoice_id}`}</b> • Metode: {r.payment_method} • {r.payment_for_notes||'—'} • Diterima: {formatDateTime(r.received_at)}</div>
              <div className="flex flex-wrap gap-2 pt-1">
                <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>{const p=window.open('about:blank','_blank');if(p)exportDocHtml.mutate({doc_type:'receipt',id:r.id,preview:p})}}>🖨️ Cetak / PDF</Button>
                <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>downloadBillingDocx.mutate({doc_type:'receipt',id:r.id})}>📝 Unduh .DOCX</Button>
              </div>
            </div>
          ))}
        </div>
      </Card>
    </div>}

    {accounting&&subTab==='vouchers'&&<div className="space-y-4">
      <Card className="border-slate-800 bg-slate-900 p-5 space-y-3">
        <CardHeader>💸 Buat Payment Voucher (Biaya Vendor, VPS, API AI &amp; Operasional)</CardHeader>
        <p className="text-xs text-slate-400">Setiap Payment Voucher otomatis memposting Jurnal Double-Entry (Debit Beban COA / Kredit 1001 Kas/Bank) ke Buku Besar.</p>
        <div className="grid gap-3 sm:grid-cols-3">
          <Input className="rounded-xl" value={pvPayee} onChange={e=>setPvPayee(e.target.value)} placeholder="Dibayarkan Kepada (Vendor / Penerima)"/>
          <Select className={`${ownerSelectClass} rounded-xl`} value={pvCoa} onChange={e=>setPvCoa(e.target.value)}>
            <option value="5001">5001 — HPP Server &amp; Cloud (VPS/Domain)</option>
            <option value="5002">5002 — HPP Modal API AI</option>
            <option value="5003">5003 — Beban Komisi Mitra &amp; Asosiasi</option>
            <option value="5004">5004 — Beban Perjalanan Dinas &amp; Pelatihan</option>
            <option value="5005">5005 — Beban Gaji / Payroll Internal</option>
            <option value="5006">5006 — Beban Operasional &amp; Perangkat QR</option>
          </Select>
          <Input className="rounded-xl" type="number" min="1" value={pvAmount} onChange={e=>setPvAmount(e.target.value)} placeholder="Nominal Pengeluaran (Rp)"/>
          <Input className="rounded-xl" type="date" value={pvDate} onChange={e=>setPvDate(e.target.value)}/>
          <Select className={`${ownerSelectClass} rounded-xl`} value={pvCategory} onChange={e=>setPvCategory(e.target.value)}>
            <option value="vps_cloud">VPS / Cloud / Domain</option>
            <option value="ai_api">Top-Up API Key AI</option>
            <option value="hardware_qr">Perangkat QR / Hardware</option>
            <option value="partner_commission">Pencairan Komisi Mitra</option>
            <option value="operational">Operasional Kantor</option>
          </Select>
          <Select className={`${ownerSelectClass} rounded-xl`} value={pvMethod} onChange={e=>setPvMethod(e.target.value)}><option value="bank">Transfer Bank</option><option value="va">Virtual Account</option><option value="qris">QRIS</option><option value="cash">Tunai</option></Select>
          <Input className="rounded-xl" value={pvRef} onChange={e=>setPvRef(e.target.value)} placeholder="No. Referensi / Bukti Transfer"/>
          <Input className="rounded-xl sm:col-span-2" value={pvDesc} onChange={e=>setPvDesc(e.target.value)} placeholder="Keterangan Pengeluaran (mis. Perpanjangan VPS Ubuntu 1 Bulan)"/>
        </div>
        <div className="flex items-center gap-3">
          <Button className="rounded-xl" disabled={!pvPayee.trim()||!pvDesc.trim()||Number(pvAmount)<=0||savePvMut.isPending} onClick={()=>savePvMut.mutate()}>{savePvMut.isPending?'Memposting…':'Posting Payment Voucher & Auto-Jurnal'}</Button>
          {savePvMut.error&&<span className="text-xs text-red-300">{(savePvMut.error as Error).message}</span>}
        </div>
      </Card>
      <Card className="border-slate-800 bg-slate-900 p-4 space-y-3">
        <CardHeader>Daftar Payment Voucher ({paymentVouchers.length})</CardHeader>
        <div className="space-y-2.5">
          {paymentVouchers.map(v=>(
            <div key={v.id} className="rounded-xl border border-slate-800 bg-slate-950 p-4 text-xs space-y-2">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div><span className="font-mono font-bold text-amber-300">{v.voucher_number}</span> • <b className="text-sm text-white">{v.payee_name}</b></div>
                <Badge tone="warning">{formatRupiah(v.amount)}</Badge>
              </div>
              <div className="text-slate-300">{v.voucher_date} • COA: <b>{v.expense_coa_code} {v.coa_name||''}</b> • {v.description}</div>
              <div className="flex flex-wrap gap-2 pt-1">
                <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>{const p=window.open('about:blank','_blank');if(p)exportPvHtml.mutate({id:v.id,preview:p})}}>🖨️ Cetak / PDF</Button>
                <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>downloadPvDocx.mutate(v.id)}>📝 Unduh .DOCX</Button>
              </div>
            </div>
          ))}
          {!paymentVouchers.length&&<p className="text-xs text-slate-400">Belum ada Payment Voucher tercatat.</p>}
        </div>
      </Card>
    </div>}

    {accounting&&subTab==='reconcile'&&<div className="space-y-4">
      <Card className="border-slate-800 bg-slate-900 p-4 space-y-3">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <CardHeader>🏦 Rekonsiliasi Bank &amp; Buku Besar (General Ledger)</CardHeader>
          <div className="flex flex-wrap gap-2">
            <Input type="month" className="w-40 rounded-xl" value={recYm} onChange={e=>setRecYm(e.target.value)} title="Filter Bulan (opsional)"/>
            <Select className={`${ownerSelectClass} w-56 rounded-xl`} value={recCoa} onChange={e=>setRecCoa(e.target.value)}>
              <option value="">Semua Akun COA</option>
              {(recLedger.data?.coa_accounts??[]).map(c=><option key={c.code} value={c.code}>{c.code} — {c.name}</option>)}
            </Select>
          </div>
        </div>
        <div className="grid gap-3 sm:grid-cols-3">
          <KpiCard label="Total Kas Masuk (Official Receipt)" value={formatRupiah(recLedger.data?.bank_reconcile.total_inflow??0)}/>
          <KpiCard label="Total Kas Keluar (Voucher, Kasbon, Payroll)" value={formatRupiah(recLedger.data?.bank_reconcile.total_outflow??0)}/>
          <KpiCard label="Arus Kas Bersih (Net Cash Flow)" value={formatRupiah(recLedger.data?.bank_reconcile.net_cash_flow??0)}/>
        </div>
      </Card>
      <Card className="border-slate-800 bg-slate-900 p-4 space-y-3">
        <CardHeader>Mutasi Rekening Bank (Inflow vs Outflow)</CardHeader>
        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs">
            <thead className="border-b border-slate-800 text-slate-400"><tr><th className="py-2 pr-3">Tanggal</th><th className="py-2 pr-3">Ref</th><th className="py-2 pr-3">Pihak &amp; Keterangan</th><th className="py-2 pr-3 text-right">Masuk (Rp)</th><th className="py-2 pr-3 text-right">Keluar (Rp)</th><th className="py-2 text-right">Saldo Berjalan</th></tr></thead>
            <tbody className="divide-y divide-slate-800/70">
              {(recLedger.data?.bank_reconcile.mutations??[]).slice(0,50).map((m,idx)=>(
                <tr key={`${m.ref}-${idx}`}>
                  <td className="py-2 pr-3 whitespace-nowrap">{m.date}</td>
                  <td className="py-2 pr-3 font-mono text-teal-300">{m.ref}</td>
                  <td className="py-2 pr-3"><div className="font-semibold text-white">{m.party}</div><div className="text-slate-400">{m.description}</div></td>
                  <td className="py-2 pr-3 text-right text-emerald-300">{m.inflow>0?formatRupiah(m.inflow):'—'}</td>
                  <td className="py-2 pr-3 text-right text-amber-300">{m.outflow>0?formatRupiah(m.outflow):'—'}</td>
                  <td className="py-2 text-right font-bold text-white">{formatRupiah(m.running_balance)}</td>
                </tr>
              ))}
              {!(recLedger.data?.bank_reconcile.mutations??[]).length&&<tr><td colSpan={6} className="py-4 text-center text-slate-400">Belum ada mutasi bank pada periode ini.</td></tr>}
            </tbody>
          </table>
        </div>
      </Card>
      <Card className="border-slate-800 bg-slate-900 p-4 space-y-3">
        <CardHeader>Buku Besar (General Ledger) per Akun COA</CardHeader>
        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs">
            <thead className="border-b border-slate-800 text-slate-400"><tr><th className="py-2 pr-3">Tanggal</th><th className="py-2 pr-3">Akun COA</th><th className="py-2 pr-3">Ref &amp; Deskripsi</th><th className="py-2 pr-3 text-right">Debit</th><th className="py-2 pr-3 text-right">Kredit</th><th className="py-2 text-right">Saldo Berjalan</th></tr></thead>
            <tbody className="divide-y divide-slate-800/70">
              {(recLedger.data?.general_ledger??[]).slice(0,100).map(g=>(
                <tr key={g.id}>
                  <td className="py-2 pr-3 whitespace-nowrap">{g.journal_date}</td>
                  <td className="py-2 pr-3 font-semibold">{g.coa_code} • {g.coa_name}</td>
                  <td className="py-2 pr-3"><span className="font-mono text-teal-300">{g.journal_ref}</span> — {g.description}</td>
                  <td className="py-2 pr-3 text-right">{g.debit>0?formatRupiah(g.debit):'—'}</td>
                  <td className="py-2 pr-3 text-right">{g.credit>0?formatRupiah(g.credit):'—'}</td>
                  <td className="py-2 text-right font-bold text-white">{formatRupiah(g.running_balance)}</td>
                </tr>
              ))}
              {!(recLedger.data?.general_ledger??[]).length&&<tr><td colSpan={6} className="py-4 text-center text-slate-400">Belum ada entri buku besar pada filter ini.</td></tr>}
            </tbody>
          </table>
        </div>
      </Card>
    </div>}

    {subTab==='hr_payroll'&&<div className="space-y-4">
      <div className="grid gap-4 lg:grid-cols-2">
        <Card className="border-slate-800 bg-slate-900 p-4 space-y-3">
          <CardHeader>🕒 Kehadiran Harian Staf (Clock-In / Clock-Out)</CardHeader>
          <div className="grid gap-2 sm:grid-cols-2">
            <Select className={`${ownerSelectClass} rounded-xl`} value={attStatus} onChange={e=>setAttStatus(e.target.value as 'present'|'remote'|'field_visit'|'leave')}>
              <option value="present">Hadir Kantor (Present)</option>
              <option value="remote">Kerja Remote / WFH</option>
              <option value="field_visit">Kunjungan Sekolah (Field Visit)</option>
              <option value="leave">Izin / Cuti</option>
            </Select>
            <Input className="rounded-xl" value={attNotes} onChange={e=>setAttNotes(e.target.value)} placeholder="Catatan aktivitas hari ini (opsional)"/>
          </div>
          <div className="flex flex-wrap gap-2">
            <Button className="rounded-xl" disabled={clockAttMut.isPending} onClick={()=>clockAttMut.mutate('clock_in')}>✅ Clock-In Sekarang</Button>
            <Button variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80" disabled={clockAttMut.isPending} onClick={()=>clockAttMut.mutate('clock_out')}>🏁 Clock-Out Sekarang</Button>
          </div>
          {clockAttMut.error&&<p className="text-xs text-red-300">{(clockAttMut.error as Error).message}</p>}
          <div className="max-h-40 space-y-1.5 overflow-y-auto pt-1 text-xs">
            {(hrAttKpi.data?.attendance??[]).slice(0,10).map(a=>(
              <div key={a.id} className="flex flex-wrap justify-between gap-2 rounded-lg border border-slate-800 bg-slate-950 px-3 py-2">
                <span><b>{a.staff_name}</b> • {a.work_date} ({a.status})</span>
                <span className="text-slate-400">In: {a.clock_in?a.clock_in.slice(11,16):'—'} | Out: {a.clock_out?a.clock_out.slice(11,16):'—'}</span>
              </div>
            ))}
          </div>
        </Card>

        <Card className="border-slate-800 bg-slate-900 p-4 space-y-3">
          <div className="flex items-center justify-between gap-2">
            <CardHeader>📊 Rekap KPI Bulanan Staf</CardHeader>
            <Input type="month" className="w-36 rounded-xl" value={hrYm} onChange={e=>setHrYm(e.target.value)}/>
          </div>
          <div className="space-y-2 text-xs">
            {(hrAttKpi.data?.kpi??[]).map(k=>(
              <div key={k.staff_profile_id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-800 bg-slate-950 p-3">
                <div><b className="text-white">{k.staff_no} • {k.full_name}</b><div className="text-slate-400">{k.division} — {k.position}</div></div>
                <div className="text-right">
                  <Badge tone={k.kpi_score>=70?'success':k.kpi_score>=40?'warning':'neutral'}>KPI {k.kpi_score}/100</Badge>
                  <div className="mt-1 text-[11px] text-slate-400">Hadir: {k.days_present} hr • CRM: {k.crm_activities_count} • Tiket: {k.tickets_handled_count}</div>
                </div>
              </div>
            ))}
            {!(hrAttKpi.data?.kpi??[]).length&&<p className="text-slate-400">Belum ada data KPI untuk periode ini.</p>}
          </div>
        </Card>
      </div>

      {accounting&&<Card className="border-slate-800 bg-slate-900 p-5 space-y-3">
        <CardHeader>🪪 Profil Induk Staf (Master HR — Staff No, Bank, BPJS &amp; NPWP)</CardHeader>
        <div className="grid gap-2.5 sm:grid-cols-4">
          <Input className="rounded-xl" value={staffNo} onChange={e=>setStaffNo(e.target.value)} placeholder="Staff No (mis. ID003)"/>
          <Input className="rounded-xl" value={staffFullName} onChange={e=>setStaffFullName(e.target.value)} placeholder="Nama Lengkap"/>
          <Select className={`${ownerSelectClass} rounded-xl`} value={staffDivision} onChange={e=>setStaffDivision(e.target.value)}><option value="EXECUTIVE">EXECUTIVE</option><option value="SALES">SALES</option><option value="FINANCE">FINANCE</option><option value="OPERATIONS">OPERATIONS</option></Select>
          <Input className="rounded-xl" value={staffPosition} onChange={e=>setStaffPosition(e.target.value)} placeholder="Jabatan (mis. Sales Marketing Director)"/>
          <Input className="rounded-xl" value={staffKtp} onChange={e=>setStaffKtp(e.target.value)} placeholder="No KTP"/>
          <Input className="rounded-xl" value={staffBankName} onChange={e=>setStaffBankName(e.target.value)} placeholder="Nama Bank (mis. BCA / Mandiri)"/>
          <Input className="rounded-xl" value={staffBankAcc} onChange={e=>setStaffBankAcc(e.target.value)} placeholder="No Rekening"/>
          <Input className="rounded-xl" type="number" min="0" value={staffBaseSalary} onChange={e=>setStaffBaseSalary(e.target.value)} placeholder="Gaji Pokok Default (Rp)"/>
          <Input className="rounded-xl" value={staffBpjsTk} onChange={e=>setStaffBpjsTk(e.target.value)} placeholder="No BPJS TK / Jamsostek"/>
          <Input className="rounded-xl" value={staffBpjsKes} onChange={e=>setStaffBpjsKes(e.target.value)} placeholder="No BPJS Kes / DPLK"/>
          <Input className="rounded-xl" value={staffNpwp} onChange={e=>setStaffNpwp(e.target.value)} placeholder="NPWP"/>
          <Button className="rounded-xl" disabled={!staffFullName.trim()||saveStaffMut.isPending} onClick={()=>saveStaffMut.mutate()}>{staffEditId?'Perbarui Profil Staf':'Simpan Profil Staf'}</Button>
        </div>
        {!!staffProfiles.length&&<div className="grid gap-2 pt-2 sm:grid-cols-3">
          {staffProfiles.map(sp=>(
            <button key={sp.id} type="button" onClick={()=>{setStaffEditId(sp.id);setStaffNo(sp.staff_no);setStaffFullName(sp.full_name);setStaffDivision(sp.division);setStaffPosition(sp.position);setStaffKtp(sp.ktp_no||'');setStaffBankName(sp.bank_name||'');setStaffBankAcc(sp.bank_account_no||'');setStaffBpjsTk(sp.bpjs_tk_no||'');setStaffBpjsKes(sp.bpjs_kes_no||'');setStaffNpwp(sp.npwp||'');setStaffBaseSalary(String(sp.base_salary||0))}} className="cursor-pointer rounded-xl border border-slate-800 bg-slate-950 p-3 text-left text-xs hover:border-teal-500/60">
              <div className="font-bold text-teal-300">{sp.staff_no} • {sp.full_name}</div>
              <div className="text-slate-400">{sp.division} — {sp.position}</div>
              <div className="mt-1 text-[11px] text-slate-500">Gaji Pokok: {formatRupiah(sp.base_salary)} • {sp.bank_name||'—'}</div>
            </button>
          ))}
        </div>}
      </Card>}

      {accounting&&<Card className="border-slate-800 bg-slate-900 p-5 space-y-4">
        <CardHeader>🧾 Generator Slip Gaji 2-Kolom (Gaya EBOSS Payslip ID003)</CardHeader>
        <div className="grid gap-3 sm:grid-cols-4">
          <Select className={`${ownerSelectClass} rounded-xl`} value={selectedStaffProfileId} onChange={e=>{
            const sid=e.target.value;setSelectedStaffProfileId(sid)
            const sp=staffProfiles.find(x=>String(x.id)===sid)
            if(sp){
              setEmployeeId(String(sp.user_id||sp.id));setEmployeeName(sp.full_name)
              setIncomeRows([{label:'Basic Salary',amount:Number(sp.base_salary)||0},{label:'Project Allowance',amount:0},{label:'Sales Commission',amount:0}])
            }
          }}>
            <option value="">Pilih Profil Staf (Auto-Isi)</option>
            {staffProfiles.map(sp=><option key={sp.id} value={String(sp.id)}>{sp.staff_no} • {sp.full_name} ({sp.division})</option>)}
          </Select>
          <Input className="rounded-xl" value={employeeId} onChange={e=>setEmployeeId(e.target.value)} placeholder="ID Karyawan"/>
          <Input className="rounded-xl" value={employeeName} onChange={e=>setEmployeeName(e.target.value)} placeholder="Nama Karyawan"/>
          <Input className="rounded-xl" type="month" value={ym} onChange={e=>setYm(e.target.value)}/>
        </div>

        <div className="grid gap-4 lg:grid-cols-2">
          <div className="space-y-2 rounded-xl border border-slate-800 bg-slate-950 p-3.5">
            <div className="flex items-center justify-between"><span className="text-xs font-bold text-teal-300">KOLOM KIRI: INCOME &amp; EMPLOYER CONTRIBUTION</span><Button size="sm" variant="outline" className="rounded-lg text-[11px]" onClick={()=>setIncomeRows([...incomeRows,{label:'',amount:0}])}>+ Baris Income</Button></div>
            {incomeRows.map((row,idx)=>(
              <div key={idx} className="grid grid-cols-[1fr_140px] gap-2">
                <Input className="rounded-lg text-xs" value={row.label} onChange={e=>setIncomeRows(incomeRows.map((r,i)=>i===idx?{...r,label:e.target.value}:r))} placeholder="Nama Tunjangan / Gaji"/>
                <Input className="rounded-lg text-xs" type="number" min="0" value={row.amount} onChange={e=>setIncomeRows(incomeRows.map((r,i)=>i===idx?{...r,amount:Number(e.target.value)||0}:r))}/>
              </div>
            ))}
            <div className="pt-2 text-[11px] font-bold text-slate-400">Employer Contribution (Kontribusi Perusahaan):</div>
            {empContribRows.map((row,idx)=>(
              <div key={idx} className="grid grid-cols-[1fr_140px] gap-2">
                <Input className="rounded-lg text-xs" value={row.label} onChange={e=>setEmpContribRows(empContribRows.map((r,i)=>i===idx?{...r,label:e.target.value}:r))} placeholder="Kontribusi Perusahaan"/>
                <Input className="rounded-lg text-xs" type="number" min="0" value={row.amount} onChange={e=>setEmpContribRows(empContribRows.map((r,i)=>i===idx?{...r,amount:Number(e.target.value)||0}:r))}/>
              </div>
            ))}
          </div>

          <div className="space-y-2 rounded-xl border border-slate-800 bg-slate-950 p-3.5">
            <div className="flex items-center justify-between"><span className="text-xs font-bold text-amber-300">KOLOM KANAN: DEDUCTION (POTONGAN)</span><Button size="sm" variant="outline" className="rounded-lg text-[11px]" onClick={()=>setDeductionRows([...deductionRows,{label:'',amount:0}])}>+ Baris Potongan</Button></div>
            {deductionRows.map((row,idx)=>(
              <div key={idx} className="grid grid-cols-[1fr_140px] gap-2">
                <Input className="rounded-lg text-xs" value={row.label} onChange={e=>setDeductionRows(deductionRows.map((r,i)=>i===idx?{...r,label:e.target.value}:r))} placeholder="Nama Potongan"/>
                <Input className="rounded-lg text-xs" type="number" min="0" value={row.amount} onChange={e=>setDeductionRows(deductionRows.map((r,i)=>i===idx?{...r,amount:Number(e.target.value)||0}:r))}/>
              </div>
            ))}
            <label className="flex items-center gap-2 pt-1 text-xs text-slate-300"><input type="checkbox" checked={autoDeductKasbon} onChange={e=>setAutoDeductKasbon(e.target.checked)}/> Otomatis tarik Potongan Kasbon Dinas aktif (status paid)</label>
            <Input className="rounded-lg text-xs" value={payslipNotes} onChange={e=>setPayslipNotes(e.target.value)} placeholder="Catatan slip gaji (opsional)"/>
            <div className="mt-2 rounded-lg border border-slate-700 bg-slate-900 p-3 text-xs space-y-1">
              <div className="flex justify-between"><span>Total Income:</span><b>{formatRupiah(calcPayslipIncome)}</b></div>
              <div className="flex justify-between text-amber-300"><span>Total Deduction:</span><b>({formatRupiah(calcPayslipDeduction)})</b></div>
              <div className="flex justify-between border-t border-slate-700 pt-1 text-sm text-emerald-300"><span>NET INCOME (Take Home Pay):</span><b>{formatRupiah(calcPayslipNet)}</b></div>
            </div>
          </div>
        </div>
        <div className="flex flex-wrap items-center gap-3">
          <Button className="rounded-xl" disabled={!employeeId||!employeeName.trim()||calcPayslipIncome<=0||saveDetailedPayrollMut.isPending} onClick={()=>saveDetailedPayrollMut.mutate()}>{saveDetailedPayrollMut.isPending?'Menyimpan & Memposting…':'Simpan & Posting Slip Gaji 2-Kolom'}</Button>
          {saveDetailedPayrollMut.error&&<span className="text-xs text-red-300">{(saveDetailedPayrollMut.error as Error).message}</span>}
        </div>
      </Card>}

      <Card className="border-slate-800 bg-slate-900 p-4 space-y-3">
        <CardHeader>📄 Daftar Slip Gaji ({payrolls.length})</CardHeader>
        <div className="space-y-2.5">
          {payrolls.map(p=>(
            <div key={p.id} className="rounded-xl border border-slate-800 bg-slate-950 p-4 text-xs space-y-2">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div><span className="font-mono font-bold text-teal-300">{p.payslip_number||`PSL-${p.ym}-${p.staff_no||p.employee_id}`}</span> • <b className="text-sm text-white">{p.employee_name}</b> <span className="text-slate-400">({p.staff_no||`#${p.employee_id}`} • {p.division||'OPERATIONS'})</span></div>
                <Badge tone="success">Net: {formatRupiah(p.net_salary)}</Badge>
              </div>
              <div className="text-slate-300">Periode: <b>{p.ym}</b> • Gross: <b>{formatRupiah(p.gross_salary)}</b> • Potongan: <b className="text-amber-300">({formatRupiah(p.deduction)})</b></div>
              <div className="flex flex-wrap gap-2 pt-1">
                <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>{const win=window.open('about:blank','_blank');if(win)exportPayslipHtml.mutate({id:p.id,preview:win})}}>🖨️ Cetak Slip Gaji (PDF/HTML)</Button>
                <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs" onClick={()=>downloadPayslipDocx.mutate(p.id)}>📝 Unduh Slip Gaji (.docx)</Button>
              </div>
            </div>
          ))}
          {!payrolls.length&&<p className="text-xs text-slate-400">Belum ada slip gaji tercatat.</p>}
        </div>
      </Card>
    </div>}

    {subTab==='internal'&&<div className="grid gap-4 lg:grid-cols-2">
      <Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Kasbon / LPJ Dinas</CardHeader><div className="mt-3 space-y-2">
        <Input value={purpose} onChange={e=>setPurpose(e.target.value)} placeholder="Tujuan perjalanan dinas"/>
        <Input type="number" min="1" value={advanceAmount} onChange={e=>setAdvanceAmount(e.target.value)} placeholder="Uang muka"/>
        <Button className="rounded-xl" disabled={!purpose.trim()||Number(advanceAmount)<=0||travel.isPending} onClick={()=>travel.mutate()}>Ajukan Kasbon</Button>
        <Input value={advanceId} onChange={e=>setAdvanceId(e.target.value)} placeholder="ID Kasbon untuk LPJ / settlement"/>
        <Input type="number" min="0" value={lpjAmount} onChange={e=>setLpjAmount(e.target.value)} placeholder="Total realisasi LPJ"/>
        <div className="flex flex-wrap gap-2"><Button variant="outline" className="rounded-xl" disabled={!advanceId||lpjAmount===''||lpj.isPending} onClick={()=>lpj.mutate()}>Kirim LPJ</Button>{accounting&&<><Button variant="outline" className="rounded-xl" disabled={!advanceId||travelPay.isPending} onClick={()=>travelPay.mutate()}>Cairkan Kasbon</Button><Button variant="outline" className="rounded-xl" disabled={!advanceId||travelSettlement.isPending} onClick={()=>travelSettlement.mutate()}>Settlement LPJ</Button></>}</div>
        {(travel.error||lpj.error||travelPay.error||travelSettlement.error)&&<p className="text-xs text-red-300">{((travel.error||lpj.error||travelPay.error||travelSettlement.error) as Error).message}</p>}
        {journalResult&&<div className="text-xs text-emerald-400">{journalResult}</div>}
        {!!travelAdvances.length&&<div className="mt-3 space-y-1.5 border-t border-slate-800 pt-3 text-xs">
          <div className="font-bold text-slate-400">Daftar Kasbon Dinas ({travelAdvances.length}) — klik untuk pilih ID:</div>
          {travelAdvances.slice(0,12).map(t=>(
            <button key={t.id} type="button" onClick={()=>setAdvanceId(String(t.id))} className="flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg border border-slate-800 bg-slate-950 px-3 py-2 text-left hover:border-teal-500/60">
              <span><b>#{t.id}</b> • {t.employee_name} — {t.purpose}</span>
              <span className="whitespace-nowrap text-teal-300">{formatRupiah(t.advance_amount)} ({t.status})</span>
            </button>
          ))}
        </div>}
      </div></Card>
      {accounting&&<Card className="border-slate-800 bg-slate-900 p-4"><CardHeader>Laba Rugi &amp; Estimasi Pajak</CardHeader><div className="mt-3 space-y-2 text-sm"><div>Laba bersih: <b>{formatRupiah(Number(reportPnl.data?.net_profit??0))}</b></div><div>Estimasi pajak 0,5%: <b>{formatRupiah(Number(reportTax.data?.tax_amount??0))}</b></div><p className="text-xs text-amber-300">Angka pajak ini estimasi internal, bukan perhitungan untuk pelaporan resmi.</p></div></Card>}
    </div>}
  </div>
}

function LegalPanel({tenants}:{tenants:TenantSummary[]}){
  const qc=useQueryClient()
  const [type,setType]=useState('pks_spk')
  const [tenantId,setTenantId]=useState('')
  const [uatChecks,setUatChecks]=useState<boolean[]>(()=>uatChecklistItems.map(()=>false))
  const [uatNotes,setUatNotes]=useState<string[]>(()=>uatChecklistItems.map(()=>'' ))
  const [picHead,setPicHead]=useState('')
  const [picOperator,setPicOperator]=useState('')
  const [trainerName,setTrainerName]=useState('')
  const [trainingDates,setTrainingDates]=useState('')
  const [participantName,setParticipantName]=useState('')
  const [participantRole,setParticipantRole]=useState('Guru Bidang Studi / Wali Kelas / Tenaga Administrasi Sekolah')
  const [generalNotes,setGeneralNotes]=useState('')
  const [documentNotice,setDocumentNotice]=useState('')
  const [previewError,setPreviewError]=useState('')
  const [partnerId,setPartnerId]=useState('')
  const partners=useQuery({queryKey:['saasowner-legal-partners'],queryFn:async()=> (await apiFetch<{items:Partner[]}>('/saasowner/partners')).data.items})
  const [search,setSearch]=useState('')
  const [status,setStatus]=useState('')
  const implementationDoc=['uat_checklist','training_syllabus','training_certificate'].includes(type)
  const schoolDoc=['pks_spk','domain_sch_id','bast','nda','dpa','uat_checklist','training_syllabus','training_certificate'].includes(type)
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
  const download=useMutation({mutationFn:(id:string)=>apiDownload(`/saasowner/legal/docx?id=${encodeURIComponent(id)}`)})
  const generate=useMutation({
    mutationFn:({format}: {format:'html'|'docx';preview:Window|null})=>apiFetch<{id:number;print_html:string}>('/saasowner/legal/generate',{method:'POST',body:{
      doc_type:type,
      tenant_id:schoolDoc?Number(tenantId)||0:0,
      partner_id:partnerDoc?Number(partnerId)||0:0,
      school_name:schoolDoc?selectedTenant?.nama_sekolah||'':'',
      partner_name:partnerDoc?selectedPartner?.nama||'':'',
      checked_items:Object.fromEntries(uatChecks.map((checked,index)=>[index,checked])),
      notes:Object.fromEntries(uatNotes.map((note,index)=>[index,note])),
      general_note:generalNotes,
      pic_kepala_sekolah:picHead,
      kepala_sekolah_name:picHead,
      pic_operator:picOperator,
      operator_name:picOperator,
      trainer_name:trainerName,
      training_dates:trainingDates,
      participant_name:participantName,
      participant_role:participantRole,
      format,
    }}),
    onSuccess:async(result,{format,preview})=>{
      void qc.invalidateQueries({queryKey:['saasowner-legal']})
      setDocumentNotice(format==='html'?'HTML dokumen berhasil dibuat. Cetak, simpan sebagai PDF, atau unduh HTML melalui toolbar dokumen.':'Dokumen Word berhasil dibuat dan diunduh.')
      if(format==='html'&&preview){
        preview.document.open()
        preview.document.write(result.data.print_html)
        preview.document.close()
      }
      if(format==='docx')await download.mutateAsync(String(result.data.id))
    },
    onError:(_error,{preview})=>preview?.close(),
  })
  const openArchive=useMutation({
    mutationFn:({id}:{id:number;preview:Window})=>apiFetch<{print_html:string}>(`/saasowner/legal/detail?id=${encodeURIComponent(String(id))}`),
    onSuccess:(result,{preview})=>{
      preview.document.open()
      preview.document.write(result.data.print_html)
      preview.document.close()
    },
    onError:(_error,{preview})=>preview.close(),
  })
  const updateDocStatus=useMutation({
    mutationFn:(input:{id:number;status:string})=>apiFetch('/saasowner/legal/status',{method:'POST',body:input}),
    onSuccess:()=>void qc.invalidateQueries({queryKey:['saasowner-legal']}),
  })
  return <div className="space-y-4">
    <Card className="border-teal-700/50 bg-slate-900 p-4">
      <CardHeader>Paket Dokumen Implementasi & Pelatihan 3-in-1</CardHeader>
      <p className="mt-1 text-xs text-slate-400">Buat dokumen resmi dalam HTML siap cetak atau Word DOCX. Preview HTML menyediakan tombol Cetak/Simpan PDF dan Unduh HTML.</p>
      <div className="mt-3 grid gap-3 sm:grid-cols-2">
        <Select className={ownerSelectClass} value={type} onChange={event=>{setType(event.target.value);setTenantId('');setPartnerId('');setDocumentNotice('')}}>
          <option value="pks_spk">PKS/SPK</option><option value="mou_moa">MoU/MoA Aliansi</option><option value="partner_agreement">Kontrak Mitra</option><option value="domain_sch_id">Kuasa .sch.id</option><option value="bast">BAST Pelatihan</option><option value="nda">NDA Kerahasiaan</option><option value="dpa">DPA Perlindungan Data (UU PDP)</option>
          <option value="uat_checklist">Checklist Verifikasi UAT 20 Modul</option><option value="training_syllabus">Silabus & Guiderail Trainer 32 JP</option><option value="training_certificate">Sertifikat Kompetensi & Transkrip 32 JP</option>
        </Select>
        {partnerDoc&&<Select className={ownerSelectClass} value={partnerId} onChange={event=>setPartnerId(event.target.value)}><option value="">Pilih mitra / asosiasi</option>{(partners.data??[]).map(item=><option key={item.id} value={item.id}>{item.nama} • {partnerTypeLabel(item.partner_type)}</option>)}</Select>}
        {schoolDoc&&<Select className={ownerSelectClass} value={tenantId} onChange={event=>setTenantId(event.target.value)}><option value="">Pilih sekolah / tenant</option>{tenants.map(item=><option key={item.id} value={item.id}>{item.nama_sekolah} • {item.kode_tenant}</option>)}</Select>}
        {schoolDoc&&<div className="self-center text-xs text-slate-300">{selectedTenant?.primary_domain?<><span className="text-slate-400">Sekolah:</span> {selectedTenant.nama_sekolah}<br/><span className="text-slate-400">URL aplikasi:</span> https://{selectedTenant.primary_domain}/app</>:selectedTenant?`Sekolah: ${selectedTenant.nama_sekolah} • URL domain belum tersedia.`:'Pilih sekolah untuk melihat nama dan URL aplikasinya.'}</div>}
      </div>
      {implementationDoc&&<div className="mt-3 space-y-3">
        <div className="grid gap-3 sm:grid-cols-2">
          <Input value={picHead} onChange={event=>setPicHead(event.target.value)} placeholder="Nama Kepala Sekolah / Wakasek (opsional)"/>
          {(type==='uat_checklist'||type==='training_syllabus')&&<Input value={picOperator} onChange={event=>setPicOperator(event.target.value)} placeholder="Nama Operator / Koordinator IT (opsional)"/>}
          <Input value={trainerName} onChange={event=>setTrainerName(event.target.value)} placeholder="Nama Founder / Trainer Daerah"/>
          <Input value={trainingDates} onChange={event=>setTrainingDates(event.target.value)} placeholder="Tanggal / rentang tanggal pelatihan"/>
        </div>
        {type==='training_certificate'&&<div className="grid gap-3 sm:grid-cols-2">
          <Textarea rows={3} value={participantName} onChange={event=>setParticipantName(event.target.value)} placeholder="Nama peserta; satu nama per baris untuk cetak beberapa sertifikat"/>
          <Input value={participantRole} onChange={event=>setParticipantRole(event.target.value)} placeholder="Jabatan / peran peserta"/>
        </div>}
        {type==='uat_checklist'&&<>
          <Textarea rows={2} value={generalNotes} onChange={event=>setGeneralNotes(event.target.value)} placeholder="Catatan umum serah terima (opsional)"/>
          <div className="flex flex-wrap gap-2">
            <Button size="sm" variant="outline" onClick={()=>setUatChecks(uatChecklistItems.map(()=>true))}>Centang Semua</Button>
            <Button size="sm" variant="outline" onClick={()=>setUatChecks(uatChecklistItems.map(()=>false))}>Kosongkan (Form Cetak Manual)</Button>
          </div>
          <div className="max-h-[34rem] space-y-2 overflow-y-auto pr-1">
            {uatChecklistItems.map((item,index)=><div key={item} className="grid gap-2 rounded-lg border border-slate-800 p-3 sm:grid-cols-[minmax(0,1fr)_minmax(180px,0.65fr)]">
              <label className="flex items-start gap-2 text-sm"><input type="checkbox" className="mt-1 accent-teal-400" checked={uatChecks[index]} onChange={event=>setUatChecks(current=>current.map((checked,itemIndex)=>itemIndex===index?event.target.checked:checked))}/><span><span className="mr-2 text-slate-500">{index+1}.</span>{item}</span></label>
              <Input value={uatNotes[index]} onChange={event=>setUatNotes(current=>current.map((note,itemIndex)=>itemIndex===index?event.target.value:note))} placeholder="Catatan per modul (opsional)"/>
            </div>)}
          </div>
        </>}
        {type==='training_syllabus'&&<Textarea rows={2} value={generalNotes} onChange={event=>setGeneralNotes(event.target.value)} placeholder="Catatan pelaksanaan (opsional)"/>}
      </div>}
      <div className="mt-4 flex flex-wrap gap-2">
        {implementationDoc?<>
          <Button disabled={!tenantId||generate.isPending||(type==='training_certificate'&&!participantName.trim())} onClick={()=>{
            const preview=window.open('about:blank','_blank')
            setPreviewError(preview?'':'Izinkan pop-up browser untuk membuka preview dokumen.')
            if(preview)generate.mutate({format:'html',preview})
          }}>🖨️ Buat & Buka HTML (Cetak / Save PDF)</Button>
          <Button variant="outline" disabled={!tenantId||generate.isPending||download.isPending||(type==='training_certificate'&&!participantName.trim())} onClick={()=>generate.mutate({format:'docx',preview:null})}>📥 Buat & Unduh DOCX</Button>
        </>:<Button onClick={()=>generate.mutate({format:'docx',preview:null})} disabled={generate.isPending||(schoolDoc&&!tenantId)||(partnerDoc&&!partnerId)}>Generate DOCX</Button>}
      </div>
      {(generate.error||download.error||partners.error)&&<p role="alert" className="mt-2 text-sm text-red-300">{((generate.error||download.error||partners.error) as Error).message}</p>}
      {previewError&&<p role="alert" className="mt-2 text-sm text-amber-300">{previewError}</p>}
      {documentNotice&&!generate.error&&!download.error&&<p role="status" className="mt-2 text-sm text-emerald-300">{documentNotice}</p>}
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
          {(updateDocStatus.error||download.error||openArchive.error)&&<p role="alert" className="mt-2 text-xs text-red-300">{((updateDocStatus.error||download.error||openArchive.error) as Error).message}</p>}
          <div className="mt-3 flex flex-wrap justify-end gap-2">{d.status==='draft'&&<Button size="sm" variant="outline" disabled={updateDocStatus.isPending} onClick={()=>updateDocStatus.mutate({id:Number(d.id),status:'sent'})}>Tandai Terkirim</Button>}{d.status==='sent'&&<Button size="sm" variant="outline" disabled={updateDocStatus.isPending} onClick={()=>updateDocStatus.mutate({id:Number(d.id),status:'signed'})}>Tandai Ditandatangani</Button>}<Button size="sm" variant="outline" disabled={openArchive.isPending} onClick={()=>{const preview=window.open('about:blank','_blank');if(preview)openArchive.mutate({id:Number(d.id),preview})}}>Buka / Cetak</Button><Button size="sm" variant="outline" disabled={download.isPending} onClick={()=>download.mutate(String(d.id))}><Download size={12}/> Unduh DOCX</Button></div>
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
    <TeknisAiGatewayCard/>
    <Card className="border-slate-800 bg-slate-900 p-4 lg:col-span-2">
      <CardHeader>Tenant & Domain Utama Aktif</CardHeader>
      <div className="mt-2 divide-y divide-slate-800">
        {tenants.map(item=><div key={item.id} className="flex flex-wrap items-center justify-between gap-3 py-3"><div><div className="font-semibold">{item.nama_sekolah}</div><div className="mt-0.5 text-xs text-slate-400">{item.kode_tenant} • {item.status} • {item.primary_domain||'Belum ada domain utama aktif'}</div></div><TenantActions tenantId={item.id} primaryDomain={item.primary_domain} owner={true} reason="Akses teknis tenant dari Cockpit SaaS Owner"/></div>)}
        {tenants.length===0&&<div className="py-4 text-sm text-slate-400">Belum ada data tenant.</div>}
      </div>
    </Card>
  </div>
}

function TeknisAiGatewayCard(){
  const qc=useQueryClient()
  const cfgQuery=useQuery({queryKey:['saasowner-ai-gateway-teknis'],queryFn:async()=> (await apiFetch<CentralAiConfig>('/saasowner/ai-gateway/config')).data})
  const [provider,setProvider]=useState('openai')
  const [apiUrl,setApiUrl]=useState('https://api.openai.com/v1/chat/completions')
  const [model,setModel]=useState('gpt-4o-mini')
  const [apiKey,setApiKey]=useState('')
  const [isActive,setIsActive]=useState(false)
  const [notice,setNotice]=useState('')
  const [testResult,setTestResult]=useState<CentralAiTestResult|null>(null)
  useEffect(()=>{if(!cfgQuery.data)return;setProvider(cfgQuery.data.provider||'openai');setApiUrl(cfgQuery.data.api_url||'');setModel(cfgQuery.data.model||'');setIsActive(Number(cfgQuery.data.is_active)===1)},[cfgQuery.data])
  const save=useMutation({mutationFn:()=>apiFetch<CentralAiConfig>('/saasowner/ai-gateway/save',{method:'POST',body:{provider,api_url:apiUrl,model,api_key:apiKey,is_active:isActive?1:0}}),onSuccess:()=>{setApiKey('');setNotice('Konfigurasi AI Gateway Pusat disimpan.');void qc.invalidateQueries({queryKey:['saasowner-ai-gateway-teknis']});void qc.invalidateQueries({queryKey:['saasowner-ai-config']})}})
  const test=useMutation({mutationFn:()=>apiFetch<CentralAiTestResult>('/saasowner/ai-gateway/test',{method:'POST',body:{provider,api_url:apiUrl,model,api_key:apiKey,is_active:isActive?1:0}}),onSuccess:r=>setTestResult(r.data)})
  return <Card className="border-slate-800 bg-slate-900 p-5 space-y-4 lg:col-span-2">
    <div className="flex flex-wrap items-center justify-between gap-2">
      <div><CardHeader>🔑 Pengaturan AI Gateway &amp; API Key Pusat (saas_ai_config)</CardHeader><p className="mt-1 text-xs text-slate-400">Managed AI Gateway Pusat dipakai untuk seluruh tenant mode MANAGED &amp; AI Advisor Cockpit; tenant mode BYOK memakai API Key sekolah sendiri.</p></div>
      <Badge tone={cfgQuery.data?.effective_engine==='live_api'?'success':'warning'}>{cfgQuery.data?.effective_engine==='live_api'?'Live API Aktif':'Mode Fallback Lokal (Rp 0)'}</Badge>
    </div>
    <div className="grid gap-3 sm:grid-cols-2">
      <Input className="rounded-xl" value={provider} onChange={e=>setProvider(e.target.value)} placeholder="Provider (openai/deepseek/gemini/groq/openrouter)"/>
      <Input className="rounded-xl" value={model} onChange={e=>setModel(e.target.value)} placeholder="Model"/>
      <Input className="rounded-xl sm:col-span-2" value={apiUrl} onChange={e=>setApiUrl(e.target.value)} placeholder="Endpoint API URL"/>
      <Input type="password" className="rounded-xl sm:col-span-2" value={apiKey} onChange={e=>setApiKey(e.target.value)} placeholder={cfgQuery.data?.has_api_key?`Key tersimpan (${cfgQuery.data.api_key_masked}) — kosongkan jika tetap`:'Masukkan API Key baru'}/>
    </div>
    <label className="flex items-center gap-2 text-xs text-slate-200"><input type="checkbox" className="accent-teal-400" checked={isActive} onChange={e=>setIsActive(e.target.checked)}/> Aktifkan Managed AI Gateway Pusat</label>
    <div className="flex flex-wrap gap-2">
      <Button size="sm" className="rounded-xl px-4 py-2 text-xs font-semibold" disabled={save.isPending} onClick={()=>{setNotice('');save.mutate()}}>{save.isPending?'Menyimpan…':'Simpan Konfigurasi AI'}</Button>
      <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-4 py-2 text-xs" disabled={test.isPending} onClick={()=>{setTestResult(null);test.mutate()}}>{test.isPending?'Menguji…':'🔌 Uji Koneksi AI'}</Button>
    </div>
    {notice&&<div className="text-xs text-emerald-300">{notice}</div>}
    {testResult&&<div className="text-xs text-sky-200">{testResult.message}</div>}
  </Card>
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
  return <div className="mt-3 space-y-2"><Input className="rounded-xl" value={tenant} onChange={e=>setTenant(e.target.value)} placeholder="Tenant ID"/><Select className={`${ownerSelectClass} rounded-xl`} value={action} onChange={e=>setAction(e.target.value)}><option value="active">🟢 Pulihkan Active (On)</option><option value="grace_warning">🟡 Stage 1: Grace Warning</option><option value="soft_readonly">🟠 Stage 2: Soft Readonly</option><option value="suspended">🔴 Stage 3: Suspended (Off)</option><option value="terminate">⛔ Stage 4: Archive &amp; Terminate (Expired)</option></Select><Button className="rounded-xl" disabled={!tenant||mutate.isPending} onClick={()=>mutate.mutate()}>Terapkan</Button>{mutate.data&&<div className="text-xs text-emerald-300">{mutate.data.message}</div>}</div>
}

function AccountProfilePanel({role,initialProfile}:{role:Role;initialProfile?:MyAccountProfile}){
  const qc=useQueryClient()
  const isOwner=role==='owner'
  const [subTab,setSubTab]=useState<'profile'|'security'|'company'|'users'>('profile')
  const profileQuery=useQuery({queryKey:['saasowner-my-profile'],queryFn:async()=> (await apiFetch<MyAccountProfile>('/saasowner/account/profile')).data,initialData:initialProfile})
  const p=profileQuery.data

  const [nama,setNama]=useState(p?.nama??'')
  const [whatsapp,setWhatsapp]=useState(p?.whatsapp??'')
  const [email,setEmail]=useState(p?.email??'')
  const [address,setAddress]=useState(p?.address??'')
  const [bankName,setBankName]=useState(p?.bank_name??'')
  const [bankNo,setBankNo]=useState(p?.bank_account_no??'')
  const [bankHolder,setBankHolder]=useState(p?.bank_account_holder??'')
  const [avatarUrl,setAvatarUrl]=useState(p?.avatar_url??'')
  const [profileNotice,setProfileNotice]=useState('')

  useEffect(()=>{
    if(!profileQuery.data)return
    const d=profileQuery.data
    setNama(d.nama||'');setWhatsapp(d.whatsapp||'');setEmail(d.email||'')
    setAddress(d.address||'');setBankName(d.bank_name||'');setBankNo(d.bank_account_no||'')
    setBankHolder(d.bank_account_holder||'');setAvatarUrl(d.avatar_url||'')
  },[profileQuery.data])

  const saveProfile=useMutation({
    mutationFn:()=>apiFetch<MyAccountProfile>('/saasowner/account/profile/save',{method:'POST',body:{nama,whatsapp,email,address,bank_name:bankName,bank_account_no:bankNo,bank_account_holder:bankHolder,avatar_url:avatarUrl}}),
    onSuccess:()=>{setProfileNotice('Profil pribadi, alamat & rekening bank berhasil disimpan.');void qc.invalidateQueries({queryKey:['saasowner-my-profile']});void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})},
  })
  const uploadAvatar=useMutation({
    mutationFn:(file:File)=>{const fd=new FormData();fd.append('avatar',file);return apiUpload<{avatar_url:string}>('/saasowner/account/avatar',fd)},
    onSuccess:res=>{setAvatarUrl(res.data.avatar_url);setProfileNotice('Foto profil berhasil diperbarui.');void qc.invalidateQueries({queryKey:['saasowner-my-profile']});void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})},
  })

  // Password change states
  const [curPw,setCurPw]=useState('');const[newPw,setNewPw]=useState('');const[confPw,setConfPw]=useState('');const[pwNotice,setPwNotice]=useState('')
  const changePw=useMutation({
    mutationFn:()=>apiFetch('/saasowner/account/password',{method:'POST',body:{current_password:curPw,new_password:newPw,confirm_password:confPw}}),
    onSuccess:()=>{setCurPw('');setNewPw('');setConfPw('');setPwNotice('Password akun Anda berhasil diperbarui.')},
  })

  // Owner internal user management + RBAC permission matrix states
  const accountsQuery=useQuery({queryKey:['saasowner-accounts'],queryFn:async()=> (await apiFetch<{items:OwnerAccountItem[];permission_catalog?:PermissionCatalogGroup[];role_presets?:Record<Role,Record<string,boolean>>}>('/saasowner/accounts')).data,enabled:isOwner&&subTab==='users'})
  const permCatalog=accountsQuery.data?.permission_catalog??[]
  const rolePresets=accountsQuery.data?.role_presets
  const [accEditId,setAccEditId]=useState<number>(0)
  const [accUsername,setAccUsername]=useState('');const[accNama,setAccNama]=useState('');const[accRole,setAccRole]=useState<Role>('staff_ops');const[accWa,setAccWa]=useState('');const[accEmail,setAccEmail]=useState('');const[accPassword,setAccPassword]=useState('');const[accActive,setAccActive]=useState(true)
  const [accPerms,setAccPerms]=useState<Record<string,boolean>>({})
  useEffect(()=>{
    if(accEditId===0&&rolePresets&&Object.keys(accPerms).length===0){
      setAccPerms(rolePresets[accRole]??{})
    }
  },[accEditId,accRole,rolePresets,accPerms])
  const applyPreset=(r:Role)=>{setAccRole(r);if(rolePresets?.[r])setAccPerms({...rolePresets[r]})}
  const saveAcc=useMutation({
    mutationFn:()=>apiFetch('/saasowner/accounts/save',{method:'POST',body:{id:accEditId||undefined,username:accUsername,nama:accNama,role:accRole,permissions:accRole==='owner'?undefined:accPerms,whatsapp:accWa,email:accEmail,password:accPassword||undefined,active:accActive?1:0}}),
    onSuccess:()=>{setAccEditId(0);setAccUsername('');setAccNama('');setAccRole('staff_ops');setAccWa('');setAccEmail('');setAccPassword('');setAccActive(true);setAccPerms(rolePresets?.staff_ops??{});void qc.invalidateQueries({queryKey:['saasowner-accounts']})},
  })

  return <div className="space-y-4">
    <div className={`grid gap-3 sm:grid-cols-2 ${isOwner?'lg:grid-cols-4':'lg:grid-cols-2'}`}>
      {(isOwner?[
        {id:'profile' as const,label:'👤 Profil Saya, Foto & Bank Pribadi',badge:p?.username||'Saya'},
        {id:'security' as const,label:'🔐 Keamanan & Ganti Password',badge:'2FA/PW'},
        {id:'company' as const,label:'🏢 Alamat & Rekening Bank Perusahaan',badge:'Kop Surat'},
        {id:'users' as const,label:'👥 Manajemen Akun & RBAC Tim',badge:String(accountsQuery.data?.items?.length??'Tim')},
      ]:[
        {id:'profile' as const,label:'👤 Profil Saya, Foto & Bank Pribadi',badge:p?.username||'Saya'},
        {id:'security' as const,label:'🔐 Keamanan & Ganti Password',badge:'Password'},
      ]).map(t=>(
        <button key={t.id} type="button" onClick={()=>setSubTab(t.id)} className={`flex cursor-pointer items-center justify-between gap-2 rounded-xl border p-3.5 text-left text-xs font-bold transition-all ${subTab===t.id?'border-teal-500/70 bg-teal-950/30 text-white':'border-slate-800 bg-slate-900 text-slate-300 hover:border-slate-700 hover:bg-slate-800/70'}`}>
          <span>{t.label}</span>
          <span className="rounded-lg border border-slate-700 bg-slate-950 px-2 py-0.5 text-[11px]">{t.badge}</span>
        </button>
      ))}
    </div>

    {subTab==='profile'&&<Card className="border-slate-800 bg-slate-900 p-5 space-y-5">
      <div className="flex flex-wrap items-center gap-4 border-b border-slate-800 pb-4">
        <div className="relative h-20 w-20 overflow-hidden rounded-2xl border border-slate-700 bg-slate-950">
          {avatarUrl?<img src={avatarUrl} alt={nama||'Avatar'} className="h-full w-full object-cover"/>:<div className="grid h-full w-full place-items-center text-2xl font-black text-teal-300">{(nama||p?.username||'U').slice(0,2).toUpperCase()}</div>}
        </div>
        <div className="space-y-1.5">
          <div className="text-base font-extrabold text-white">{nama||p?.nama} <span className="text-xs font-normal text-slate-400">(@{p?.username} • {role})</span></div>
          <label className="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-slate-600/60 bg-slate-800/80 px-3.5 py-2 text-xs font-semibold text-slate-100 hover:bg-slate-700">
            <Camera size={14}/> {uploadAvatar.isPending?'Mengunggah Foto…':'Ganti Foto Profil (JPG/PNG/WEBP)'}
            <input type="file" accept="image/jpeg,image/png,image/webp" className="hidden" onChange={e=>{const f=e.target.files?.[0];if(f){setProfileNotice('');uploadAvatar.mutate(f)}}}/>
          </label>
          {uploadAvatar.error&&<div className="text-xs text-red-300">{(uploadAvatar.error as Error).message}</div>}
        </div>
      </div>

      <div className="grid gap-3 sm:grid-cols-2">
        <label className="text-xs text-slate-400">Nama Lengkap<Input className="mt-1 rounded-xl" value={nama} onChange={e=>setNama(e.target.value)}/></label>
        <label className="text-xs text-slate-400">Email<Input className="mt-1 rounded-xl" type="email" value={email} onChange={e=>setEmail(e.target.value)} placeholder="email@domain.com"/></label>
        <label className="text-xs text-slate-400">Nomor WhatsApp (untuk Notifikasi &amp; OTP)<Input className="mt-1 rounded-xl" value={whatsapp} onChange={e=>setWhatsapp(e.target.value)} placeholder="62851... atau 0851..."/></label>
        <label className="text-xs text-slate-400">URL Foto Profil (opsional, jika tidak upload)<Input className="mt-1 rounded-xl" value={avatarUrl} onChange={e=>setAvatarUrl(e.target.value)} placeholder="/uploads/saasowner_avatars/..."/></label>
        <label className="text-xs text-slate-400 sm:col-span-2">Alamat Pribadi / Domisili<Textarea rows={2} className="mt-1 rounded-xl" value={address} onChange={e=>setAddress(e.target.value)} placeholder="Alamat lengkap sesuai domisili / KTP"/></label>
        <label className="text-xs text-slate-400">Nama Bank Pribadi (untuk Payroll &amp; Reimburse)<Input className="mt-1 rounded-xl" value={bankName} onChange={e=>setBankName(e.target.value)} placeholder="Bank Mandiri / BCA / BRI"/></label>
        <label className="text-xs text-slate-400">Nomor Rekening Pribadi<Input className="mt-1 rounded-xl" value={bankNo} onChange={e=>setBankNo(e.target.value)} placeholder="Nomor rekening"/></label>
        <label className="text-xs text-slate-400 sm:col-span-2">Atas Nama Rekening Pribadi<Input className="mt-1 rounded-xl" value={bankHolder} onChange={e=>setBankHolder(e.target.value)} placeholder="Nama pemilik rekening"/></label>
      </div>
      <div className="flex flex-wrap items-center gap-3">
        <Button className="rounded-xl px-5 py-2.5 text-sm font-semibold" disabled={saveProfile.isPending||!nama.trim()} onClick={()=>{setProfileNotice('');saveProfile.mutate()}}>{saveProfile.isPending?'Menyimpan…':'💾 Simpan Profil & Rekening Pribadi'}</Button>
        {profileNotice&&<span className="text-xs text-emerald-300">{profileNotice}</span>}
        {saveProfile.error&&<span className="text-xs text-red-300">{(saveProfile.error as Error).message}</span>}
      </div>
    </Card>}

    {subTab==='security'&&<Card className="border-slate-800 bg-slate-900 p-5 space-y-4">
      <div><CardHeader><KeyRound className="mr-1.5 inline" size={16}/> Ganti Password Akun Cockpit</CardHeader><p className="mt-1 text-xs text-slate-400">Ubah password login Anda secara langsung tanpa harus logout. Minimal 8 karakter.</p></div>
      <div className="grid max-w-xl gap-3">
        <label className="text-xs text-slate-400">Password Saat Ini<Input type="password" className="mt-1 rounded-xl" value={curPw} onChange={e=>setCurPw(e.target.value)} placeholder="Masukkan password saat ini"/></label>
        <label className="text-xs text-slate-400">Password Baru (min. 8 karakter)<Input type="password" className="mt-1 rounded-xl" value={newPw} onChange={e=>setNewPw(e.target.value)} placeholder="Password baru"/></label>
        <label className="text-xs text-slate-400">Konfirmasi Password Baru<Input type="password" className="mt-1 rounded-xl" value={confPw} onChange={e=>setConfPw(e.target.value)} placeholder="Ulangi password baru"/></label>
      </div>
      <div className="flex flex-wrap items-center gap-3">
        <Button className="rounded-xl px-5 py-2.5 text-sm font-semibold" disabled={changePw.isPending||!curPw||newPw.length<8||newPw!==confPw} onClick={()=>{setPwNotice('');changePw.mutate()}}>{changePw.isPending?'Memperbarui…':'🔐 Perbarui Password'}</Button>
        {pwNotice&&<span className="text-xs text-emerald-300">{pwNotice}</span>}
        {changePw.error&&<span className="text-xs text-red-300">{(changePw.error as Error).message}</span>}
      </div>
    </Card>}

    {isOwner&&subTab==='company'&&<CompanyProfileManager/>}

    {isOwner&&subTab==='users'&&<div className="space-y-4">
      <Card className="border-slate-800 bg-slate-900 p-5 space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <CardHeader>{accEditId?'Edit Akun & Hak Akses RBAC':'Tambah Akun Staf & Atur RBAC'}</CardHeader>
            <p className="mt-1 text-xs text-slate-400">Pilih role dasar, lalu tentukan modul &amp; operasi spesifik yang boleh dibuka dan dijalankan staf ini.</p>
          </div>
          {accRole!=='owner'&&rolePresets&&<Button size="sm" variant="outline" className="rounded-xl text-xs" onClick={()=>applyPreset(accRole)}>↺ Reset ke Preset Role ({accRole})</Button>}
        </div>
        <div className="grid gap-3 sm:grid-cols-3">
          <Input className="rounded-xl" value={accUsername} onChange={e=>setAccUsername(e.target.value)} disabled={accEditId>0} placeholder="Username (huruf kecil, min 3 char)"/>
          <Input className="rounded-xl" value={accNama} onChange={e=>setAccNama(e.target.value)} placeholder="Nama Lengkap"/>
          <Select className={`${ownerSelectClass} rounded-xl`} value={accRole} onChange={e=>applyPreset(e.target.value as Role)}><option value="staff_ops">staff_ops (Operasional / Sales / Support)</option><option value="accounting">accounting (Keuangan / Billing / Payroll)</option><option value="owner">owner (Akses Penuh Seluruh Cockpit)</option></Select>
          <Input className="rounded-xl" value={accWa} onChange={e=>setAccWa(e.target.value)} placeholder="WhatsApp (628... / 08...)"/>
          <Input className="rounded-xl" type="email" value={accEmail} onChange={e=>setAccEmail(e.target.value)} placeholder="Email (opsional)"/>
          <Input className="rounded-xl" type="password" value={accPassword} onChange={e=>setAccPassword(e.target.value)} placeholder={accEditId?'Password baru (kosongkan jika tetap)':'Password awal (min. 8 char)'}/>
        </div>

        {accRole==='owner'?<div className="rounded-xl border border-amber-700/50 bg-amber-950/30 p-3 text-xs text-amber-200">Role <b>owner</b> otomatis memiliki akses penuh ke seluruh 12 modul Cockpit, pengaturan AI Gateway, Profil Perusahaan, dan Manajemen RBAC.</div>:
        <div className="space-y-2 rounded-xl border border-slate-800 bg-slate-950 p-4">
          <div className="text-xs font-bold uppercase tracking-wider text-teal-300">🛡️ Matriks RBAC: Modul yang Boleh Dibuka &amp; Operasi yang Diizinkan ({accRole})</div>
          <p className="text-[11px] text-slate-400">Operasi yang bertanda abu-abu terkunci di luar batas keamanan role <b>{accRole}</b> (Zero-Trust). Centang hanya modul dan operasi yang dibutuhkan staf ini.</p>
          <div className="mt-2 grid gap-3 md:grid-cols-2">
            {permCatalog.map(grp=>(
              <div key={grp.module} className="rounded-xl border border-slate-800/90 bg-slate-900/70 p-3 space-y-2">
                <div className="text-xs font-bold text-white">{grp.title}</div>
                <div className="space-y-1.5">
                  {grp.operations.map(op=>{
                    const roleCanHold=Boolean(rolePresets?.[accRole]?.[op.key])
                    const checked=roleCanHold&&Boolean(accPerms[op.key])
                    return <label key={op.key} className={`flex items-start gap-2 text-xs ${roleCanHold?'cursor-pointer text-slate-200':'cursor-not-allowed text-slate-500 opacity-60'}`}>
                      <input type="checkbox" disabled={!roleCanHold} checked={checked} onChange={e=>setAccPerms(prev=>({...prev,[op.key]:e.target.checked}))} className="mt-0.5 accent-teal-400"/>
                      <span>{op.label}</span>
                    </label>
                  })}
                </div>
              </div>
            ))}
          </div>
        </div>}

        <div className="flex flex-wrap items-center gap-3">
          <label className="flex items-center gap-2 text-xs text-slate-300"><input type="checkbox" checked={accActive} onChange={e=>setAccActive(e.target.checked)}/> Akun Aktif</label>
          <Button className="rounded-xl" disabled={saveAcc.isPending||!accNama.trim()||(!accEditId&&(!accUsername.trim()||accPassword.length<8))} onClick={()=>saveAcc.mutate()}>{saveAcc.isPending?'Menyimpan…':(accEditId?'Simpan Perubahan Akun & RBAC':'Tambah Akun & Terapkan RBAC')}</Button>
          {accEditId>0&&<Button variant="outline" className="rounded-xl" onClick={()=>{setAccEditId(0);setAccUsername('');setAccNama('');setAccWa('');setAccEmail('');setAccPassword('');setAccPerms(rolePresets?.staff_ops??{})}}>Batal Edit</Button>}
          {saveAcc.error&&<span className="text-xs text-red-300">{(saveAcc.error as Error).message}</span>}
        </div>
      </Card>
      <Card className="border-slate-800 bg-slate-900 p-4 space-y-2">
        <CardHeader>Daftar Akun Internal Cockpit ({accountsQuery.data?.items?.length??0})</CardHeader>
        <div className="divide-y divide-slate-800 text-xs">
          {(accountsQuery.data?.items??[]).map(u=>{
            const activePermCount=Object.values(u.permissions??{}).filter(Boolean).length
            return <div key={u.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
              <div>
                <b className="text-sm text-white">{u.nama}</b> <span className="font-mono text-teal-300">@{u.username}</span> • <Badge tone={u.role==='owner'?'danger':u.role==='accounting'?'info':'neutral'}>{u.role}</Badge> <Badge tone={u.active?'success':'warning'}>{u.active?'Aktif':'Nonaktif'}</Badge> <Badge tone="neutral">{u.role==='owner'?'Akses Penuh':`${u.is_custom_permissions?'Custom':'Preset'}: ${activePermCount} operasi`}</Badge>
                <div className="mt-1 text-slate-400">WA: {u.whatsapp||'—'} • Email: {u.email||'—'}</div>
              </div>
              <Button size="sm" variant="outline" className="rounded-xl" onClick={()=>{setAccEditId(u.id);setAccUsername(u.username);setAccNama(u.nama);setAccRole(u.role);setAccWa(u.whatsapp||'');setAccEmail(u.email||'');setAccPassword('');setAccActive(Boolean(u.active));setAccPerms(u.permissions??rolePresets?.[u.role]??{})}}>Edit Akun &amp; RBAC</Button>
            </div>
          })}
        </div>
      </Card>
    </div>}
  </div>
}

function partnerTypeLabel(type:unknown):string{
  return type==='referral'?'Marketing Freelance / Referral':type==='implementator'?'Mitra Implementator':type==='association'?'Jaringan / Asosiasi':String(type||'—')
}

function packageFlag(value:boolean|number|undefined):boolean{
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

interface AiTaskCard {
  id:string
  icon:string
  category:string
  title:string
  description:string
  task:string
  prompt:string
}
interface CentralAiConfig {
  provider:string
  api_url:string
  model:string
  is_active:number
  has_api_key:boolean
  api_key_masked:string
  effective_engine:'live_api'|'local_fallback'
  updated_at:string|null
  tenant_ai_usage?:AiCreditSummary[]
}
interface CentralAiTestResult {
  ok:boolean
  engine:'live_api'|'local_fallback'
  latency_ms:number
  model:string
  message:string
}

const AI_GATEWAY_PRESETS=[
  {label:'OpenAI',provider:'openai',api_url:'https://api.openai.com/v1/chat/completions',model:'gpt-4o-mini'},
  {label:'DeepSeek',provider:'deepseek',api_url:'https://api.deepseek.com/chat/completions',model:'deepseek-chat'},
  {label:'Google Gemini (OpenAI Compatible)',provider:'gemini',api_url:'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions',model:'gemini-2.0-flash'},
  {label:'Groq (Ultra-Fast)',provider:'groq',api_url:'https://api.groq.com/openai/v1/chat/completions',model:'llama-3.3-70b-versatile'},
  {label:'OpenRouter',provider:'openrouter',api_url:'https://openrouter.ai/api/v1/chat/completions',model:'openai/gpt-4o-mini'},
]

function CompanyAiPanel({role,tenants,leads,tickets,initialKnowledge}:{role:Role;tenants:TenantSummary[];leads:Record<string,unknown>[];tickets:Record<string,unknown>[];initialKnowledge:CompanyKnowledgeItem[]}){
  const qc=useQueryClient()
  const [subView,setSubView]=useState<'hub'|'workspace'|'knowledge'|'ai_config'>('hub')
  const [activeTaskCard,setActiveTaskCard]=useState<AiTaskCard|null>(null)
  const [taskType,setTaskType]=useState<string>(role==='owner'?'executive_advisor':role==='accounting'?'finance_collection':'crm_followup')
  const [prompt,setPrompt]=useState('')
  const [contextType,setContextType]=useState<string>('')
  const [contextId,setContextId]=useState<string>('')
  const [copied,setCopied]=useState(false)
  const [kbCategoryFilter,setKbCategoryFilter]=useState('all')
  const [editingId,setEditingId]=useState<number|null>(null)
  const [kbTitle,setKbTitle]=useState('')
  const [kbSlug,setKbSlug]=useState('')
  const [kbCategory,setKbCategory]=useState('culture')
  const [kbAllowedRoles,setKbAllowedRoles]=useState('owner,accounting,staff_ops')
  const [kbContent,setKbContent]=useState('')
  const [kbActive,setKbActive]=useState(true)

  const [cfgProvider,setCfgProvider]=useState('openai')
  const [cfgApiUrl,setCfgApiUrl]=useState('https://api.openai.com/v1/chat/completions')
  const [cfgModel,setCfgModel]=useState('gpt-4o-mini')
  const [cfgApiKey,setCfgApiKey]=useState('')
  const [cfgClearKey,setCfgClearKey]=useState(false)
  const [cfgIsActive,setCfgIsActive]=useState(false)
  const [cfgShowKey,setCfgShowKey]=useState(false)
  const [cfgNotice,setCfgNotice]=useState('')
  const [cfgTestResult,setCfgTestResult]=useState<CentralAiTestResult|null>(null)

  const knowledgeQuery=useQuery({
    queryKey:['saasowner-ai-knowledge',role],
    queryFn:async()=> (await apiFetch<{items:CompanyKnowledgeItem[]}>('/saasowner/ai-worker/knowledge')).data.items,
    initialData:initialKnowledge,
  })

  const aiConfigQuery=useQuery({
    queryKey:['saasowner-ai-config'],
    queryFn:async()=> (await apiFetch<CentralAiConfig>('/saasowner/ai-config')).data,
    enabled:role==='owner',
  })

  useEffect(()=>{
    const d=aiConfigQuery.data
    if(!d)return
    setCfgProvider(d.provider||'openai')
    setCfgApiUrl(d.api_url||'')
    setCfgModel(d.model||'')
    setCfgIsActive(Number(d.is_active)===1)
  },[aiConfigQuery.data])

  const saveAiConfig=useMutation({
    mutationFn:()=>apiFetch<CentralAiConfig>('/saasowner/ai-config/save',{
      method:'POST',
      body:{
        provider:cfgProvider,
        api_url:cfgApiUrl,
        model:cfgModel,
        api_key:cfgApiKey,
        clear_api_key:cfgClearKey,
        is_active:cfgIsActive?1:0,
      },
    }),
    onSuccess:()=>{
      setCfgApiKey('')
      setCfgClearKey(false)
      setCfgNotice('Konfigurasi AI Gateway pusat berhasil disimpan.')
      void qc.invalidateQueries({queryKey:['saasowner-ai-config']})
    },
  })

  const testAiConfig=useMutation({
    mutationFn:()=>apiFetch<CentralAiTestResult>('/saasowner/ai-config/test',{
      method:'POST',
      body:{
        provider:cfgProvider,
        api_url:cfgApiUrl,
        model:cfgModel,
        api_key:cfgApiKey,
        is_active:cfgIsActive?1:0,
      },
    }),
    onSuccess:r=>setCfgTestResult(r.data),
  })

  const ask=useMutation({
    mutationFn:(override?:{task_type?:string;prompt?:string})=>apiFetch<AiWorkerResponse>('/saasowner/ai-worker/ask',{
      method:'POST',
      body:{
        task_type:override?.task_type??taskType,
        prompt:override?.prompt??prompt,
        context_type:contextType,
        context_id:contextId?Number(contextId):0,
      },
    }),
  })

  const saveKb=useMutation({
    mutationFn:(payload:Record<string,unknown>)=>apiFetch<{id:number;item:CompanyKnowledgeItem}>('/saasowner/ai-worker/knowledge/save',{method:'POST',body:payload}),
    onSuccess:()=>{
      setEditingId(null);setKbTitle('');setKbSlug('');setKbCategory('culture');setKbAllowedRoles('owner,accounting,staff_ops');setKbContent('');setKbActive(true)
      void qc.invalidateQueries({queryKey:['saasowner-ai-knowledge']})
      void qc.invalidateQueries({queryKey:['saasowner-bootstrap']})
    },
  })

  const taskCards:AiTaskCard[]=[]
  if(role==='owner'){
    taskCards.push(
      {id:'mrr-strategy',icon:'📊',category:'Strategi SaaS',title:'Analisa Strategi MRR & Pertumbuhan SaaS',description:'Evaluasi MRR, ARR, Cash Collected, dan susun langkah ekspansi B2B EdTech kuartal ini.',task:'executive_advisor',prompt:'Analisa posisi MRR, ARR, Cash Collected, dan rekomendasikan strategi pertumbuhan B2B EdTech untuk kuartal ini.'},
      {id:'pricing-eval',icon:'🎯',category:'Pricing',title:'Evaluasi Katalog Paket & Pricing',description:'Tinjau struktur paket dinamis di database, kapasitas siswa, kuota AI, dan peluang upsell.',task:'executive_advisor',prompt:'Evaluasi struktur paket langganan aktif saat ini, kapasitas siswa, kuota AI, dan peluang upsell.'},
      {id:'yayasan-pitch',icon:'🤝',category:'Pitching B2B',title:'Buat Script Pitching Yayasan / MKKS',description:'Susun materi penawaran Land-and-Expand untuk jaringan sekolah dengan prinsip Single Billing anti-markup BOS.',task:'crm_followup',prompt:'Susun script pitching B2B untuk pengurus Yayasan / MKKS dengan pendekatan Land-and-Expand dan Single Billing anti-markup BOS.'},
      {id:'legal-clause',icon:'📜',category:'Legal & PKS',title:'Draft Klausul Khusus Kontrak / PKS',description:'Buat draf klausul tambahan PKS terkait ekspor data 30 hari (Zero Lock-In) dan kepatuhan UU PDP.',task:'legal_drafter',prompt:'Buatkan draft klausul tambahan PKS mengenai jaminan ekspor data 30 hari (Zero Lock-In) dan kepatuhan UU PDP No. 27/2022.'},
    )
  }
  if(role==='accounting'){
    taskCards.push(
      {id:'invoice-wa',icon:'💳',category:'Penagihan',title:'Buat Pesan WA Penagihan Invoice Sopan & Tegas',description:'Susun pesan pengingat tagihan resmi yang sopan, jelas, dan menekankan alur Single Billing Nalarist OS.',task:'finance_collection',prompt:'Buatkan pesan WhatsApp penagihan invoice B2B yang sopan, tegas, dan menekankan Single Billing resmi Nalarist OS.'},
      {id:'cash-tax',icon:'🧾',category:'Keuangan & Pajak',title:'Analisa Kas Masuk, Komisi Mitra & Pajak 0,5%',description:'Ringkas kas masuk aktual, kewajiban dompet mitra (Direct vs Saved), dan cadangan PPh Final UMKM 0,5%.',task:'finance_collection',prompt:'Analisa kas masuk aktual, kewajiban komisi mitra (Direct vs Saved Wallet), dan estimasi cadangan PPh Final UMKM 0,5%.'},
      {id:'kasbon-lpj',icon:'✈️',category:'Kasbon & LPJ',title:'Evaluasi Kelayakan Kasbon / LPJ Dinas',description:'Dapatkan checklist audit kepatuhan SOP Kasbon & LPJ Dinas H+2 sebelum pencairan atau settlement.',task:'finance_collection',prompt:'Berikan checklist audit kepatuhan SOP Kasbon & LPJ Dinas H+2 sebelum pencairan atau settlement.'},
    )
  }
  if(role==='staff_ops'||role==='owner'){
    taskCards.push(
      {id:'crm-wa',icon:'💬',category:'Sales & CRM',title:'Buat WA Follow-Up Prospek CRM',description:'Hasilkan pesan WhatsApp persuasif yang menonjolkan Smart Import 5 Menit Dapodik/EMIS & pelatihan 32 JP.',task:'crm_followup',prompt:'Buatkan pesan WhatsApp follow-up prospek CRM yang persuasif, menonjolkan Smart Import 5 Menit Dapodik/EMIS dan pelatihan 3 Hari (32 JP).'},
      {id:'helpdesk-sop',icon:'🛠️',category:'Tech Support',title:'Susun Jawaban Tiket Helpdesk Sesuai SOP',description:'Buat balasan tiket yang ramah, terstruktur langkah demi langkah, dan sesuai SLA 3-Level Nalarist OS.',task:'helpdesk_reply',prompt:'Susunkan jawaban tiket Helpdesk yang ramah, terstruktur, dan sesuai SLA 3-Level Nalarist OS.'},
      {id:'onboarding-sop',icon:'📋',category:'Onboarding',title:'Panduan SOP Persiapan Onboarding 3 Hari',description:'Panduan lengkap persiapan H-2, pelatihan 3 Hari (32 JP), hingga serah terima UAT 20 modul.',task:'sop_coach',prompt:'Berikan panduan langkah demi langkah persiapan Onboarding H-2 hingga pelaksanaan pelatihan 3 Hari (32 JP) dan UAT 20 modul.'},
    )
  }

  const customTaskCard:AiTaskCard={
    id:'custom-chat',
    icon:'✨',
    category:'Konsultasi Bebas',
    title:'Tanya & Instruksi Bebas ke AI',
    description:'Tulis pertanyaan atau instruksi kustom sesuai kebutuhan Anda dengan konteks budaya dan data perusahaan.',
    task:'custom_chat',
    prompt:'',
  }

  const openTaskWorkspace=(card:AiTaskCard)=>{
    setActiveTaskCard(card)
    setTaskType(card.task)
    setPrompt(card.prompt)
    ask.reset()
    setSubView('workspace')
  }

  const contextOptions=contextType==='lead'
    ? leads.map(l=>({id:String(l.id),label:`${String(l.nama_sekolah||'Lead')} (${String(l.status||'')})`}))
    : contextType==='ticket'
    ? tickets.map(t=>({id:String(t.id),label:`#${String(t.id)} ${String(t.subject||'Tiket')} • ${String(t.display_school||t.nama_sekolah||'')}`}))
    : contextType==='tenant'
    ? tenants.map(t=>({id:String(t.id),label:`${t.nama_sekolah} (${t.kode_tenant})`}))
    : []

  const replyData=ask.data?.data
  const waTarget=(replyData?.whatsapp_phone||'').replace(/\D/g,'')
  const waText=encodeURIComponent(replyData?.whatsapp_draft||replyData?.reply||'')
  const allKbItems=knowledgeQuery.data??[]
  const activeKbCount=allKbItems.filter(item=>Number(item.is_active)===1).length
  const kbItems=allKbItems.filter(item=>kbCategoryFilter==='all'||item.category===kbCategoryFilter)

  const handleCopy=async()=>{
    if(!replyData?.reply)return
    try{
      await navigator.clipboard.writeText(replyData.reply)
      setCopied(true)
      setTimeout(()=>setCopied(false),2000)
    }catch{/* ignore clipboard errors */}
  }

  const roleGreeting=role==='owner'
    ? 'Halo Owner! Pilih tugas strategis, CRM, legal, atau konsultasi bebas yang ingin dibantu oleh AI Advisor Nalarist OS.'
    : role==='accounting'
    ? 'Halo Tim Accounting! Pilih tugas penagihan invoice, analisa kas/komisi/pajak, atau audit kasbon dinas di bawah ini.'
    : 'Halo Tim Operasional! Pilih tugas follow-up CRM, jawaban tiket Helpdesk sesuai SLA, atau panduan SOP Onboarding 3 Hari. (Mode Zero-Trust: data keuangan perusahaan diisolasi).'

  if(subView==='hub'){
    return <div className="space-y-5">
      <div className="rounded-2xl border border-sky-500/30 bg-gradient-to-r from-slate-900 via-slate-900 to-sky-950/40 p-5">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div className="text-base font-bold text-white">Pilih Tugas AI Advisor &amp; Worker ({role})</div>
          <Badge tone="info">{taskCards.length+1} Tugas AI • {activeKbCount} SOP Aktif</Badge>
        </div>
        <p className="mt-1.5 text-sm leading-relaxed text-slate-300">{roleGreeting}</p>
      </div>

      <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        {taskCards.map(card=>(
          <button
            key={card.id}
            type="button"
            onClick={()=>openTaskWorkspace(card)}
            className="flex cursor-pointer flex-col justify-between gap-4 rounded-2xl border border-slate-700/80 bg-slate-900/70 p-5 text-left transition-all hover:border-sky-500/50 hover:bg-slate-800/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500"
          >
            <div className="space-y-3">
              <div className="flex items-start justify-between gap-3">
                <span className="flex h-12 w-12 items-center justify-center rounded-2xl border border-sky-500/30 bg-sky-500/15 text-2xl">{card.icon}</span>
                <span className="rounded-xl border border-slate-700 bg-slate-950 px-2.5 py-1 text-[11px] font-semibold text-slate-300">{card.category}</span>
              </div>
              <div>
                <div className="text-base font-semibold text-white">{card.title}</div>
                <p className="mt-1.5 text-xs leading-relaxed text-slate-300">{card.description}</p>
              </div>
            </div>
            <div className="text-xs font-medium text-sky-400">Buka Ruang Kerja AI →</div>
          </button>
        ))}

        <button
          type="button"
          onClick={()=>openTaskWorkspace(customTaskCard)}
          className="flex cursor-pointer flex-col justify-between gap-4 rounded-2xl border border-slate-700/80 bg-slate-900/70 p-5 text-left transition-all hover:border-sky-500/50 hover:bg-slate-800/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500"
        >
          <div className="space-y-3">
            <div className="flex items-start justify-between gap-3">
              <span className="flex h-12 w-12 items-center justify-center rounded-2xl border border-sky-500/30 bg-sky-500/15 text-2xl">{customTaskCard.icon}</span>
              <span className="rounded-xl border border-slate-700 bg-slate-950 px-2.5 py-1 text-[11px] font-semibold text-slate-300">{customTaskCard.category}</span>
            </div>
            <div>
              <div className="text-base font-semibold text-white">{customTaskCard.title}</div>
              <p className="mt-1.5 text-xs leading-relaxed text-slate-300">{customTaskCard.description}</p>
            </div>
          </div>
          <div className="text-xs font-medium text-sky-400">Buka Ruang Kerja AI →</div>
        </button>

        <button
          type="button"
          onClick={()=>setSubView('knowledge')}
          className="flex cursor-pointer flex-col justify-between gap-4 rounded-2xl border border-teal-700/60 bg-slate-900/70 p-5 text-left transition-all hover:border-teal-400/60 hover:bg-slate-800/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"
        >
          <div className="space-y-3">
            <div className="flex items-start justify-between gap-3">
              <span className="flex h-12 w-12 items-center justify-center rounded-2xl border border-teal-500/30 bg-teal-500/15 text-2xl">📚</span>
              <span className="rounded-xl border border-teal-700/70 bg-teal-950/60 px-2.5 py-1 text-[11px] font-semibold text-teal-300">{activeKbCount} SOP Aktif</span>
            </div>
            <div>
              <div className="text-base font-semibold text-white">Basis Pengetahuan &amp; SOP Perusahaan</div>
              <p className="mt-1.5 text-xs leading-relaxed text-slate-300">Baca pedoman budaya kerja, playbook SaaS, skrip CRM, dan SOP operasional{role==='owner'?' serta kelola dokumen SOP baru.':'.'}</p>
            </div>
          </div>
          <div className="text-xs font-medium text-teal-300">Buka Basis Pengetahuan →</div>
        </button>

        {role==='owner'&&<button
          type="button"
          onClick={()=>{setCfgNotice('');setCfgTestResult(null);setSubView('ai_config')}}
          className="flex cursor-pointer flex-col justify-between gap-4 rounded-2xl border border-amber-600/60 bg-slate-900/70 p-5 text-left transition-all hover:border-amber-400/70 hover:bg-slate-800/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"
        >
          <div className="space-y-3">
            <div className="flex items-start justify-between gap-3">
              <span className="flex h-12 w-12 items-center justify-center rounded-2xl border border-amber-500/30 bg-amber-500/15 text-2xl">⚙️</span>
              <span className={`rounded-xl border px-2.5 py-1 text-[11px] font-semibold ${aiConfigQuery.data?.effective_engine==='live_api'?'border-emerald-600/70 bg-emerald-950/60 text-emerald-300':'border-amber-700/70 bg-amber-950/60 text-amber-300'}`}>
                {aiConfigQuery.data?.effective_engine==='live_api'?'Live API Aktif':'Mode Fallback Lokal (Rp 0)'}
              </span>
            </div>
            <div>
              <div className="text-base font-semibold text-white">Konfigurasi AI Gateway &amp; API Key Pusat</div>
              <p className="mt-1.5 text-xs leading-relaxed text-slate-300">Atur provider AI (OpenAI, DeepSeek, Gemini, Groq, OpenRouter), model, serta API Key pusat untuk AI Advisor &amp; tenant MANAGED.</p>
            </div>
          </div>
          <div className="text-xs font-medium text-amber-300">Kelola AI Gateway →</div>
        </button>}
      </div>
    </div>
  }

  if(subView==='ai_config'&&role==='owner'){
    const cfgData=aiConfigQuery.data
    return <div className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-800 bg-slate-900 p-4">
        <div className="flex flex-wrap items-center gap-3">
          <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-4 py-2 text-sm font-medium hover:bg-slate-700" onClick={()=>setSubView('hub')}>← Kembali ke Menu AI Advisor</Button>
          <div>
            <div className="text-base font-bold text-white">⚙️ Konfigurasi AI Gateway &amp; API Key Pusat</div>
            <div className="text-xs text-slate-400">Pengaturan terpusat di <code>nos_saas_master.saas_ai_config</code> (prioritas utama di atas file config server).</div>
          </div>
        </div>
        <Badge tone={cfgData?.effective_engine==='live_api'?'success':'warning'}>
          {cfgData?.effective_engine==='live_api'?'Live API Aktif':'Mode Fallback Lokal (Rp 0)'}
        </Badge>
      </div>

      <div className="mx-auto max-w-4xl space-y-5">
        <div className="rounded-2xl border border-sky-500/30 bg-sky-950/30 p-4 text-xs leading-relaxed text-sky-200">
          <div className="font-bold text-white">Skema Transparan Kredit &amp; Biaya AI</div>
          <p className="mt-1">Seluruh tenant sekolah dengan mode <b>MANAGED</b> menggunakan API Key Pusat ini dengan pemotongan Kuota Kredit Paket Bulanan terlebih dahulu lalu Saldo Top-Up (aturan R-10). Apabila API Key dikosongkan atau toggle Live AI Gateway dimatikan, AI Advisor internal tetap berjalan menggunakan <b>Mesin Fallback Kontekstual Internal (Rp 0)</b>.</p>
        </div>

        <Card className="border-slate-800 bg-slate-900 p-5 space-y-4">
          <div>
            <div className="text-sm font-bold text-white">Preset Provider Cepat</div>
            <p className="mt-1 text-xs text-slate-400">Klik salah satu preset di bawah untuk mengisi otomatis Provider, Endpoint URL, dan rekomendasi Model.</p>
          </div>
          <div className="flex flex-wrap gap-2">
            {AI_GATEWAY_PRESETS.map(preset=>(
              <Button
                key={preset.provider}
                size="sm"
                variant="outline"
                className={`rounded-xl px-4 py-2 text-xs font-medium ${cfgProvider===preset.provider?'border-sky-500 bg-sky-500/15 text-sky-200':'border-slate-600/60 bg-slate-800/80 hover:bg-slate-700'}`}
                onClick={()=>{setCfgProvider(preset.provider);setCfgApiUrl(preset.api_url);setCfgModel(preset.model);setCfgNotice('');setCfgTestResult(null)}}
              >
                {preset.label}
              </Button>
            ))}
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs text-slate-400">Provider AI</label>
              <Input className="rounded-xl" value={cfgProvider} onChange={e=>setCfgProvider(e.target.value)} placeholder="openai / deepseek / gemini / groq / openrouter"/>
            </div>
            <div>
              <label className="mb-1 block text-xs text-slate-400">Nama Model AI</label>
              <Input className="rounded-xl" value={cfgModel} onChange={e=>setCfgModel(e.target.value)} placeholder="gpt-4o-mini / deepseek-chat / gemini-2.0-flash"/>
            </div>
            <div className="sm:col-span-2">
              <label className="mb-1 block text-xs text-slate-400">Endpoint API URL (OpenAI Chat Completions Compatible)</label>
              <Input className="rounded-xl" value={cfgApiUrl} onChange={e=>setCfgApiUrl(e.target.value)} placeholder="https://api.openai.com/v1/chat/completions"/>
            </div>
            <div className="sm:col-span-2">
              <div className="mb-1 flex flex-wrap items-center justify-between gap-2 text-xs">
                <label className="text-slate-400">API Key Baru {cfgData?.has_api_key?<span className="text-emerald-300">(Tersimpan saat ini: {cfgData.api_key_masked} — kosongkan jika hanya ganti model)</span>:<span className="text-amber-300">(Belum ada API Key tersimpan)</span>}</label>
                {cfgData?.has_api_key&&<label className="flex items-center gap-1.5 text-rose-300"><input type="checkbox" checked={cfgClearKey} onChange={e=>setCfgClearKey(e.target.checked)}/> Hapus API Key tersimpan</label>}
              </div>
              <div className="relative">
                <Input type={cfgShowKey?'text':'password'} className="rounded-xl pr-10" value={cfgApiKey} disabled={cfgClearKey} onChange={e=>setCfgApiKey(e.target.value)} placeholder={cfgData?.has_api_key?'Biarkan kosong untuk mempertahankan key lama, atau isi key baru...':'Masukkan API Key (sk-... / AIza... / gsk_...)'}/>
                <button type="button" onClick={()=>setCfgShowKey(!cfgShowKey)} className="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-200">{cfgShowKey?<EyeOff size={16}/>:<Eye size={16}/>}</button>
              </div>
            </div>
          </div>

          <label className="flex items-center gap-2.5 text-sm text-slate-200">
            <input type="checkbox" className="accent-teal-400" checked={cfgIsActive} onChange={e=>setCfgIsActive(e.target.checked)}/>
            <span>Aktifkan Live AI Gateway (jika nonaktif, AI Advisor memakai Mode Fallback Lokal Rp 0)</span>
          </label>

          <div className="flex flex-wrap gap-3 pt-1">
            <Button className="rounded-xl px-5 py-2.5 text-sm font-semibold" disabled={saveAiConfig.isPending} onClick={()=>{setCfgNotice('');saveAiConfig.mutate()}}>
              {saveAiConfig.isPending?'Menyimpan…':'💾 Simpan Konfigurasi AI'}
            </Button>
            <Button variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-5 py-2.5 text-sm font-medium hover:bg-slate-700" disabled={testAiConfig.isPending} onClick={()=>{setCfgTestResult(null);testAiConfig.mutate()}}>
              {testAiConfig.isPending?'Menguji Koneksi…':'🔌 Uji Koneksi API Key'}
            </Button>
          </div>

          {(saveAiConfig.error||testAiConfig.error)&&<div className="rounded-xl border border-red-500/30 bg-red-500/10 p-3 text-xs text-red-300">{((saveAiConfig.error||testAiConfig.error) as Error).message}</div>}
          {cfgNotice&&<div className="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3 text-xs text-emerald-300">{cfgNotice}</div>}
          {cfgTestResult&&<div className={`rounded-xl border p-3 text-xs ${cfgTestResult.ok?'border-emerald-500/30 bg-emerald-500/10 text-emerald-200':'border-amber-500/30 bg-amber-500/10 text-amber-200'}`}>
            <b>{cfgTestResult.engine==='live_api'?'Live API':'Fallback Lokal'}</b> • {cfgTestResult.message}
          </div>}
        </Card>

        {!!cfgData?.tenant_ai_usage?.length&&<Card className="border-slate-800 bg-slate-900 p-5 space-y-3">
          <div className="text-sm font-bold text-white">Ringkasan Penggunaan Kredit AI Tenant Aktif</div>
          <div className="grid gap-2 sm:grid-cols-2">
            {cfgData.tenant_ai_usage.map(row=>(
              <div key={row.tenant_id} className="rounded-xl border border-slate-800 bg-slate-950 p-3 text-xs">
                <div className="font-semibold text-white">{row.nama_sekolah} <span className="text-slate-400">({row.kode_tenant})</span></div>
                <div className="mt-1 text-slate-300">Paket: {row.package_quota_used}/{row.package_quota_monthly} • Top-Up: {row.topup_balance} • Total Sisa: <b>{row.total_available_credits}</b></div>
                <div className="mt-1 text-slate-400">Token: {Number(row.total_tokens??0).toLocaleString('id-ID')} • COGS AI: {formatRupiah(row.total_ai_cogs_idr??0)} • Margin: <b className="text-emerald-300">{formatRupiah(row.gross_margin_idr??0)}</b></div>
              </div>
            ))}
          </div>
        </Card>}
      </div>
    </div>
  }

  if(subView==='knowledge'){
    return <div className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-800 bg-slate-900 p-4">
        <div className="flex flex-wrap items-center gap-3">
          <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-4 py-2 text-sm font-medium hover:bg-slate-700" onClick={()=>setSubView('hub')}>← Kembali ke Menu AI Advisor</Button>
          <div>
            <div className="text-base font-bold text-white">Basis Pengetahuan &amp; Budaya Perusahaan</div>
            <div className="text-xs text-slate-400">Pedoman resmi Nalarist OS (`saas_company_knowledge`) yang dibaca AI Worker sesuai role.</div>
          </div>
        </div>
        <Select className={`${ownerSelectClass} w-52 rounded-xl`} value={kbCategoryFilter} onChange={e=>setKbCategoryFilter(e.target.value)}>
          <option value="all">Semua Kategori</option>
          <option value="culture">Budaya &amp; Prinsip</option>
          <option value="saas_playbook">SaaS Playbook</option>
          <option value="sales_crm">Sales &amp; CRM</option>
          <option value="tech_support">Tech Support &amp; SLA</option>
          <option value="sop_ops">SOP Operasional</option>
          {role!=='staff_ops'&&<option value="finance_tax">Keuangan &amp; Pajak</option>}
          <option value="legal_governance">Legal &amp; Governance</option>
        </Select>
      </div>

      {role==='owner'&&<Card className="border-slate-800 bg-slate-900 p-5 space-y-3">
        <div className="text-sm font-bold text-teal-300">{editingId?'Edit Artikel Pengetahuan':'+ Tambah Pengetahuan / SOP Perusahaan Baru'}</div>
        <div className="grid gap-3 sm:grid-cols-3">
          <Input value={kbTitle} onChange={e=>setKbTitle(e.target.value)} placeholder="Judul pedoman / SOP"/>
          <Select className={ownerSelectClass} value={kbCategory} onChange={e=>setKbCategory(e.target.value)}>
            <option value="culture">Budaya &amp; Prinsip</option>
            <option value="saas_playbook">SaaS Playbook</option>
            <option value="sales_crm">Sales &amp; CRM</option>
            <option value="tech_support">Tech Support &amp; SLA</option>
            <option value="sop_ops">SOP Operasional</option>
            <option value="finance_tax">Keuangan &amp; Pajak</option>
            <option value="legal_governance">Legal &amp; Governance</option>
          </Select>
          <Select className={ownerSelectClass} value={kbAllowedRoles} onChange={e=>setKbAllowedRoles(e.target.value)}>
            <option value="owner,accounting,staff_ops">Semua Role (Owner, Accounting, Staff Ops)</option>
            <option value="owner,staff_ops">Owner &amp; Staff Ops</option>
            <option value="owner,accounting">Owner &amp; Accounting (Rahasia Keuangan)</option>
            <option value="owner">Khusus Owner</option>
          </Select>
        </div>
        <Textarea rows={4} value={kbContent} onChange={e=>setKbContent(e.target.value)} placeholder="Isi aturan, playbook, atau skrip operasional perusahaan..."/>
        <div className="flex flex-wrap items-center gap-3">
          <label className="flex items-center gap-2 text-xs text-slate-300"><input type="checkbox" checked={kbActive} onChange={e=>setKbActive(e.target.checked)}/> Aktif dibaca AI Worker</label>
          <Button size="sm" className="rounded-xl px-4 py-2 text-sm font-medium" disabled={saveKb.isPending||!kbTitle.trim()||!kbContent.trim()} onClick={()=>saveKb.mutate({id:editingId??0,slug:kbSlug,title:kbTitle,category:kbCategory,allowed_roles:kbAllowedRoles,content:kbContent,is_active:kbActive?1:0})}>{saveKb.isPending?'Menyimpan…':editingId?'Simpan Perubahan':'Simpan Pengetahuan'}</Button>
          {editingId&&<Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-4 py-2 text-sm font-medium hover:bg-slate-700" onClick={()=>{setEditingId(null);setKbTitle('');setKbSlug('');setKbContent('')}}>Batal Edit</Button>}
          {saveKb.error&&<span className="text-xs text-red-300">{(saveKb.error as Error).message}</span>}
        </div>
      </Card>}

      <div className="grid gap-4 md:grid-cols-2">
        {kbItems.map(item=><div key={item.id} className="rounded-2xl border border-slate-700/80 bg-slate-900/70 p-5 space-y-3">
          <div className="flex flex-wrap items-start justify-between gap-2">
            <div>
              <div className="text-base font-semibold text-white">{item.title}</div>
              <div className="mt-0.5 text-xs text-slate-400">{item.category} • Akses: {item.allowed_roles}</div>
            </div>
            <Badge tone={Number(item.is_active)===1?'success':'neutral'}>{Number(item.is_active)===1?'Aktif':'Nonaktif'}</Badge>
          </div>
          <pre className="whitespace-pre-wrap rounded-xl border border-slate-800 bg-slate-950/80 p-3.5 font-sans text-xs leading-relaxed text-slate-200">{item.content}</pre>
          {role==='owner'&&<div className="flex gap-2 pt-1">
            <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs font-medium hover:bg-slate-700" onClick={()=>{setEditingId(item.id);setKbTitle(item.title);setKbSlug(item.slug);setKbCategory(item.category);setKbAllowedRoles(item.allowed_roles);setKbContent(item.content);setKbActive(Number(item.is_active)===1)}}>Edit</Button>
            <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-3 py-1.5 text-xs font-medium hover:bg-slate-700" disabled={saveKb.isPending} onClick={()=>saveKb.mutate({id:item.id,is_active:Number(item.is_active)===1?0:1})}>{Number(item.is_active)===1?'Nonaktifkan':'Aktifkan'}</Button>
          </div>}
        </div>)}
      </div>
    </div>
  }

  return <div className="space-y-5">
    <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-800 bg-slate-900 p-4">
      <div className="flex flex-wrap items-center gap-3">
        <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-4 py-2 text-sm font-medium hover:bg-slate-700" onClick={()=>setSubView('hub')}>← Pilih Tugas AI Lainnya</Button>
        <div>
          <div className="flex items-center gap-2 text-base font-bold text-white"><span>{activeTaskCard?.icon??'✨'}</span><span>{activeTaskCard?.title??'Ruang Kerja AI'}</span></div>
          <div className="text-xs text-slate-400">{activeTaskCard?.description??'Tulis instruksi Anda untuk AI Advisor Nalarist OS.'}</div>
        </div>
      </div>
      <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-4 py-2 text-sm font-medium hover:bg-slate-700" onClick={()=>setSubView('knowledge')}>📚 Lihat Basis Pengetahuan ({activeKbCount})</Button>
    </div>

    <div className="mx-auto max-w-4xl space-y-5">
      <Card className="border-slate-800 bg-slate-900 p-5 space-y-4">
        <div>
          <div className="text-sm font-bold text-sky-300">Langkah 1 — Konteks Data (Opsional)</div>
          <p className="mt-1 text-xs text-slate-400">Pilih prospek CRM, tiket helpdesk, atau sekolah tenant jika ingin AI menyusun jawaban memakai nama dan data aktual mereka.</p>
        </div>
        <div className="grid gap-3 sm:grid-cols-2">
          <div>
            <label className="mb-1 block text-xs text-slate-400">Jenis Konteks Rekaman</label>
            <Select className={`${ownerSelectClass} rounded-xl`} value={contextType} onChange={e=>{setContextType(e.target.value);setContextId('')}}>
              <option value="">Tanpa konteks rekaman</option>
              {(role==='owner'||role==='staff_ops')&&<option value="lead">Prospek CRM (Lead)</option>}
              {(role==='owner'||role==='staff_ops')&&<option value="ticket">Tiket Helpdesk</option>}
              <option value="tenant">Sekolah Tenant</option>
            </Select>
          </div>
          <div>
            <label className="mb-1 block text-xs text-slate-400">Pilih Data Spesifik</label>
            <Select className={`${ownerSelectClass} rounded-xl`} value={contextId} onChange={e=>setContextId(e.target.value)} disabled={!contextType}>
              <option value="">— Pilih —</option>
              {contextOptions.map(o=><option key={o.id} value={o.id}>{o.label}</option>)}
            </Select>
          </div>
        </div>
      </Card>

      <Card className="border-slate-800 bg-slate-900 p-5 space-y-4">
        <div>
          <div className="text-sm font-bold text-sky-300">Langkah 2 — Instruksi AI</div>
          <p className="mt-1 text-xs text-slate-400">Instruksi sudah terisi otomatis sesuai tugas yang Anda pilih. Anda bebas mengubah atau menambahkan detail sebelum memproses.</p>
        </div>
        <Textarea rows={5} className="rounded-xl text-sm leading-relaxed" value={prompt} onChange={e=>setPrompt(e.target.value)} placeholder="Tulis instruksi spesifik, misalnya: Buatkan draft WA follow-up untuk sekolah yang masih ragu migrasi Dapodik..."/>
        <div className="flex flex-wrap items-center justify-between gap-3">
          <Button className="rounded-xl px-5 py-2.5 text-sm font-semibold" disabled={ask.isPending||!prompt.trim()} onClick={()=>ask.mutate(undefined)}>
            <Sparkles size={15}/> {ask.isPending?'Sedang Menyusun Analisa & Draft…':'✨ Buat Analisa & Draft Sekarang'}
          </Button>
          {ask.error&&<span className="text-xs text-red-300">{(ask.error as Error).message}</span>}
        </div>
      </Card>

      <Card className="border-slate-800 bg-slate-900 p-5 space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div className="text-sm font-bold text-emerald-300">Langkah 3 — Hasil &amp; Draft Siap Pakai</div>
          {replyData&&<Badge tone="info">{replyData.source} • {replyData.context_scope}</Badge>}
        </div>
        {replyData ? (
          <div className="space-y-4">
            <div className="rounded-2xl border border-slate-700/80 bg-slate-950/90 p-5 text-sm leading-relaxed whitespace-pre-wrap text-slate-100">{replyData.reply}</div>
            {((replyData.citations&&replyData.citations.length>0)||replyData.knowledge_used.length>0)&&<div className="rounded-xl border border-teal-800/60 bg-teal-950/20 p-3.5 space-y-2">
              <div className="text-xs font-bold text-teal-300">📌 Sumber Data &amp; SOP Terverifikasi (Grounded AI — Tanpa Mengarang Harga)</div>
              <div className="flex flex-wrap gap-1.5">
                {(replyData.citations&&replyData.citations.length>0?replyData.citations:replyData.knowledge_used).map(c=><span key={c} className="rounded-xl border border-teal-700/50 bg-slate-900 px-2.5 py-1 text-[11px] font-medium text-teal-200">{c}</span>)}
              </div>
            </div>}
            <div className="flex flex-wrap gap-2.5 border-t border-slate-800 pt-3">
              <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-4 py-2 text-sm font-medium hover:bg-slate-700" onClick={handleCopy}>{copied?<><Check size={14}/> Tersalin</>:<><Copy size={14}/> 📋 Salin Hasil</>}</Button>
              <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-4 py-2 text-sm font-medium hover:bg-slate-700" onClick={()=>{
                const url=waTarget?`https://wa.me/${waTarget}?text=${waText}`:`https://wa.me/?text=${waText}`
                window.open(url,'_blank','noopener,noreferrer')
              }}><MessageCircle size={14}/> 💬 Kirim via WhatsApp</Button>
              <Button size="sm" variant="outline" className="rounded-xl border-slate-600/60 bg-slate-800/80 px-4 py-2 text-sm font-medium hover:bg-slate-700" disabled={ask.isPending||!prompt.trim()} onClick={()=>ask.mutate(undefined)}>🔄 Buat Ulang</Button>
            </div>
          </div>
        ) : (
          <div className="rounded-2xl border border-dashed border-slate-700/80 bg-slate-950/40 p-8 text-center text-sm text-slate-400">
            Klik tombol <b>✨ Buat Analisa &amp; Draft Sekarang</b> di atas untuk menghasilkan analisa atau draft WhatsApp siap kirim.
          </div>
        )}
      </Card>
    </div>
  </div>
}

// ============================================================================
// NOS-P3-01: ModulePresetSelector — applies Good/Better/Best preset to a package
// ============================================================================
interface PresetItem { label:string; description:string; module_flags:Record<string,boolean> }
interface PresetsResponse { presets: Record<'good'|'better'|'best', PresetItem> }

function ModulePresetSelector({packageId, onPresetApplied}:{packageId:number; onPresetApplied:(flags:Record<string,boolean>)=>void}) {
  const [pendingPreset, setPendingPreset] = useState<'good'|'better'|'best'|null>(null)
  const [confirmOpen, setConfirmOpen] = useState(false)

  const presetsQuery = useQuery<PresetsResponse>({
    queryKey: ['saasowner-module-presets'],
    queryFn: async () => (await apiFetch<PresetsResponse>('/saasowner/module-presets')).data,
    staleTime: 5 * 60 * 1000,
  })

  const applyMut = useMutation({
    mutationFn: (preset: 'good'|'better'|'best') =>
      apiFetch<{preset:string;package_id:number;module_flags:Record<string,boolean>}>(
        `/saasowner/packages/${packageId}/apply-preset`,
        { method: 'POST', body: { preset } }
      ),
    onSuccess: (res) => {
      onPresetApplied(res.data.module_flags)
      setConfirmOpen(false)
      setPendingPreset(null)
    },
  })

  const presetColors: Record<string, string> = {
    good: 'border-emerald-700/60 bg-emerald-950/20 hover:border-emerald-500/80 text-emerald-200',
    better: 'border-teal-700/60 bg-teal-950/20 hover:border-teal-500/80 text-teal-200',
    best: 'border-violet-700/60 bg-violet-950/20 hover:border-violet-500/80 text-violet-200',
  }

  if (presetsQuery.isLoading) return <div className="mb-2 text-xs text-slate-400">Memuat preset…</div>

  return (
    <div className="mb-3 space-y-2">
      <div className="flex flex-wrap items-center gap-1.5">
        <span className="text-xs font-bold text-slate-300">⚡ Terapkan Preset Modul:</span>
        {(['good','better','best'] as const).map(p => (
          <button
            key={p}
            type="button"
            disabled={!packageId || applyMut.isPending}
            className={`min-h-[44px] cursor-pointer rounded-xl border px-3 py-2 text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-50 ${presetColors[p]}`}
            aria-label={`Terapkan preset ${presetsQuery.data?.presets[p]?.label ?? p}`}
            onClick={() => { setPendingPreset(p); setConfirmOpen(true) }}
          >
            {presetsQuery.data?.presets[p]?.label ?? p.charAt(0).toUpperCase() + p.slice(1)}
          </button>
        ))}
      </div>
      {!packageId && <p className="text-[11px] text-amber-400">Simpan paket terlebih dahulu agar preset dapat diterapkan ke database.</p>}
      {confirmOpen && pendingPreset && (
        <div role="dialog" aria-modal="true" aria-label="Konfirmasi Preset Modul" className="fixed inset-0 z-[60] flex items-center justify-center bg-black/70 p-4" onClick={() => setConfirmOpen(false)}>
          <div className="w-full max-w-md rounded-2xl border border-slate-700 bg-slate-900 p-5 shadow-2xl" onClick={e => e.stopPropagation()}>
            <h4 className="text-base font-bold">Terapkan Preset <span className="capitalize">{pendingPreset}</span>?</h4>
            <p className="mt-2 text-sm text-slate-300">{presetsQuery.data?.presets[pendingPreset]?.description}</p>
            <p className="mt-2 text-xs text-amber-300">⚠️ Harga paket <b>tidak akan berubah</b>. Hanya flag modul yang diperbarui.</p>
            <ul className="mt-3 max-h-40 overflow-y-auto space-y-0.5 text-xs text-slate-400">
              {presetsQuery.data && Object.entries(presetsQuery.data.presets[pendingPreset].module_flags)
                .filter(([,v]) => v)
                .map(([k]) => <li key={k} className="pl-2">✓ {k}</li>)}
            </ul>
            {applyMut.error && <p role="alert" className="mt-2 text-sm text-red-300">{(applyMut.error as Error).message}</p>}
            <div className="mt-4 flex justify-end gap-2">
              <Button size="sm" variant="outline" onClick={() => setConfirmOpen(false)}>Batal</Button>
              <Button size="sm" disabled={applyMut.isPending} onClick={() => applyMut.mutate(pendingPreset)}>
                {applyMut.isPending ? 'Menerapkan…' : 'Ya, Terapkan Preset'}
              </Button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
// -------------------------------------------------------------------------
// Messenger Tahap 5 — Owner CRM Momen Panel
// -------------------------------------------------------------------------

interface CrmMomen {
  tenant_id: number
  kode_tenant: string
  nama_sekolah: string
  momen_type: string
  momen_label: string
  momen_date: string
  suggested_action: string
}

interface CrmAction {
  id: number
  tenant_id: number
  owner_user_id: number
  action_type: string
  catatan: string
  created_at: string
}

const CRM_ACTION_ICONS: Record<string, string> = {
  pesan: '✉️',
  telepon: '📞',
  hadir: '🤝',
  promo: '🎁',
  lainnya: '📝',
}
const CRM_ACTION_LABELS: Record<string, string> = {
  pesan: 'Catat Pesan',
  telepon: 'Catat Telepon',
  hadir: 'Catat Hadir',
  promo: 'Catat Promo',
}

function OwnerCrmMomenPanel() {
  const qc = useQueryClient()
  const momens = useQuery({
    queryKey: ['saasowner-crm-moments'],
    queryFn: async () => (await apiFetch<{ data: CrmMomen[] }>('/saasowner/crm/moments')).data.data ?? [],
  })
  const [modalOpen, setModalOpen] = useState(false)
  const [modalTenant, setModalTenant] = useState<CrmMomen | null>(null)
  const [modalType, setModalType] = useState<string>('pesan')
  const [modalCatatan, setModalCatatan] = useState('')
  const [toast, setToast] = useState('')
  const [expandedTenant, setExpandedTenant] = useState<number | null>(null)

  const historyQuery = useQuery({
    queryKey: ['saasowner-crm-history', expandedTenant],
    queryFn: async () => {
      if (!expandedTenant) return []
      return (await apiFetch<{ data: CrmAction[] }>(`/saasowner/crm/history/${expandedTenant}`)).data.data ?? []
    },
    enabled: expandedTenant !== null,
  })

  const logAction = useMutation({
    mutationFn: () =>
      apiFetch('/saasowner/crm/actions', {
        method: 'POST',
        body: { tenant_id: modalTenant?.tenant_id, action_type: modalType, catatan: modalCatatan },
      }),
    onSuccess: () => {
      setModalOpen(false)
      setModalCatatan('')
      setToast('Tindakan berhasil dicatat!')
      void qc.invalidateQueries({ queryKey: ['saasowner-crm-history', modalTenant?.tenant_id] })
      setTimeout(() => setToast(''), 3000)
    },
  })

  function openModal(momen: CrmMomen, type: string) {
    setModalTenant(momen)
    setModalType(type)
    setModalCatatan('')
    setModalOpen(true)
  }

  const momenTypeColors: Record<string, string> = {
    anniversary: 'border-amber-500/40 bg-amber-950/30',
    fitur_baru: 'border-teal-500/40 bg-teal-950/30',
    tidak_aktif: 'border-red-500/40 bg-red-950/30',
    semester_pertama: 'border-violet-500/40 bg-violet-950/30',
  }
  const momenTypeEmoji: Record<string, string> = {
    anniversary: '🎂',
    fitur_baru: '✨',
    tidak_aktif: '⚠️',
    semester_pertama: '🎓',
  }

  return (
    <div className="space-y-5">
      {toast && (
        <div role="status" aria-live="polite" className="rounded-xl border border-teal-500/40 bg-teal-950/40 px-4 py-3 text-sm font-medium text-teal-200">
          {toast}
        </div>
      )}

      {momens.isLoading && (
        <p className="text-sm text-slate-400">Memuat momen CRM…</p>
      )}
      {momens.isError && (
        <div role="alert" className="rounded-xl border border-red-700/60 bg-red-950/40 p-3 text-sm text-red-200">
          Gagal memuat momen: {(momens.error as Error).message}
        </div>
      )}

      {momens.data && momens.data.length === 0 && (
        <div className="rounded-2xl border border-slate-700 bg-slate-900/60 py-14 text-center">
          <p className="text-3xl">🎉</p>
          <p className="mt-3 text-base font-semibold text-slate-200">Tidak ada momen spesial minggu ini.</p>
          <p className="mt-1 text-sm text-slate-400">Semua sekolah sedang berjalan lancar!</p>
        </div>
      )}

      {(momens.data ?? []).map((momen) => (
        <div
          key={`${momen.tenant_id}-${momen.momen_type}`}
          className={`rounded-2xl border p-5 ${momenTypeColors[momen.momen_type] ?? 'border-slate-700 bg-slate-900/60'}`}
        >
          <div className="flex flex-wrap items-start justify-between gap-3">
            <div className="min-w-0 flex-1">
              <div className="flex items-center gap-2">
                <span className="text-xl" aria-hidden="true">{momenTypeEmoji[momen.momen_type] ?? '📌'}</span>
                <span className="text-sm font-bold text-slate-100">{momen.nama_sekolah}</span>
                <span className="rounded-full bg-slate-800 px-2 py-0.5 text-[11px] font-semibold text-slate-300">{momen.kode_tenant}</span>
              </div>
              <p className="mt-1 text-sm text-slate-300">{momen.momen_label}</p>
              <p className="mt-0.5 text-xs text-slate-400">Saran: <span className="text-teal-300">{momen.suggested_action}</span></p>
            </div>
            <div className="flex flex-wrap gap-2">
              {Object.entries(CRM_ACTION_LABELS).map(([type, label]) => (
                <button
                  key={type}
                  type="button"
                  aria-label={`${CRM_ACTION_ICONS[type]} ${label} untuk ${momen.nama_sekolah}`}
                  onClick={() => openModal(momen, type)}
                  className="flex min-h-[44px] min-w-[44px] items-center gap-1.5 rounded-xl border border-slate-600 bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-100 transition hover:border-teal-500/60 hover:bg-slate-700"
                >
                  <span aria-hidden="true">{CRM_ACTION_ICONS[type]}</span>
                  {label}
                </button>
              ))}
            </div>
          </div>

          <div className="mt-3">
            <button
              type="button"
              onClick={() => setExpandedTenant(expandedTenant === momen.tenant_id ? null : momen.tenant_id)}
              className="text-xs font-semibold text-teal-400 hover:text-teal-300"
              aria-expanded={expandedTenant === momen.tenant_id}
            >
              {expandedTenant === momen.tenant_id ? '▾ Sembunyikan riwayat' : '▸ Lihat riwayat tindakan'}
            </button>
            {expandedTenant === momen.tenant_id && (
              <div className="mt-3 space-y-2">
                {historyQuery.isLoading && <p className="text-xs text-slate-400">Memuat riwayat…</p>}
                {historyQuery.isError && <p className="text-xs text-red-300">Gagal memuat riwayat.</p>}
                {historyQuery.data && historyQuery.data.length === 0 && (
                  <p className="text-xs text-slate-500">Belum ada riwayat tindakan.</p>
                )}
                {(historyQuery.data ?? []).map((item) => (
                  <div key={item.id} className="flex items-start gap-2 rounded-lg border border-slate-700 bg-slate-900 px-3 py-2">
                    <span className="text-sm" aria-hidden="true">{CRM_ACTION_ICONS[item.action_type] ?? '📝'}</span>
                    <div className="min-w-0 flex-1">
                      <span className="text-xs font-semibold capitalize text-slate-200">{item.action_type}</span>
                      {item.catatan && <p className="mt-0.5 text-xs text-slate-400">{item.catatan}</p>}
                      <p className="mt-0.5 text-[11px] text-slate-500">{item.created_at}</p>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>
      ))}

      {modalOpen && modalTenant && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label={`Catat ${modalType} untuk ${modalTenant.nama_sekolah}`}
          className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4"
          onClick={() => setModalOpen(false)}
        >
          <div
            className="w-full max-w-md rounded-2xl border border-slate-700 bg-slate-900 p-5 shadow-2xl"
            onClick={(e) => e.stopPropagation()}
          >
            <h4 className="text-base font-bold">
              {CRM_ACTION_ICONS[modalType]} {CRM_ACTION_LABELS[modalType] ?? 'Catat Tindakan'}
            </h4>
            <p className="mt-1 text-sm text-slate-300">{modalTenant.nama_sekolah}</p>
            <label htmlFor="crm-catatan" className="mt-4 block text-xs font-semibold text-slate-300">
              Catatan (opsional)
            </label>
            <textarea
              id="crm-catatan"
              className="mt-1 w-full rounded-xl border border-slate-600 bg-slate-800 px-3 py-2 text-sm text-slate-100 placeholder-slate-500 focus:border-teal-500 focus:outline-none"
              rows={3}
              placeholder="Tuliskan catatan singkat…"
              value={modalCatatan}
              onChange={(e) => setModalCatatan(e.target.value)}
            />
            {logAction.error && (
              <p role="alert" className="mt-2 text-sm text-red-300">{(logAction.error as Error).message}</p>
            )}
            <div className="mt-4 flex justify-end gap-2">
              <Button variant="outline" onClick={() => setModalOpen(false)}>Batal</Button>
              <Button disabled={logAction.isPending} onClick={() => logAction.mutate()} className="min-h-[44px]">
                {logAction.isPending ? 'Menyimpan…' : 'Simpan'}
              </Button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
// ============================================================================
// NOS-P3-02: YayasanRollupPanel — executive rollup per yayasan group
// ============================================================================
interface YayasanGroup { id:number; nama_yayasan:string; kode_yayasan:string; contact_email?:string|null; contact_phone?:string|null; unit_count?:number }
interface YayasanUnit { kode_tenant:string; nama_sekolah:string; siswa_aktif:number; tagihan_terbuka:number; status:'ok'|'unreachable' }
interface YayasanRollup { yayasan_id:number; nama_yayasan:string; units:YayasanUnit[]; aggregate:{total_siswa:number;total_units:number;reachable_units:number} }

function YayasanRollupPanel({tenants}:{tenants:TenantSummary[]}) {
  const qc = useQueryClient()
  const [selectedId, setSelectedId] = useState<number|null>(null)
  const [formOpen, setFormOpen] = useState(false)
  const [editGroup, setEditGroup] = useState<YayasanGroup|null>(null)
  const [namaYayasan, setNamaYayasan] = useState('')
  const [kodeYayasan, setKodeYayasan] = useState('')
  const [contactEmail, setContactEmail] = useState('')
  const [contactPhone, setContactPhone] = useState('')
  const [assignTenantId, setAssignTenantId] = useState<number|null>(null)
  const [assignYayasanId, setAssignYayasanId] = useState<number|null>(null)
  const [assignConfirmOpen, setAssignConfirmOpen] = useState(false)
  const [notice, setNotice] = useState('')

  const listQuery = useQuery<{items:YayasanGroup[]}>({
    queryKey: ['saasowner-yayasan-list'],
    queryFn: async () => (await apiFetch<{items:YayasanGroup[]}>('/saasowner/yayasan')).data,
  })

  const rollupQuery = useQuery<YayasanRollup>({
    queryKey: ['saasowner-yayasan-rollup', selectedId],
    queryFn: async () => (await apiFetch<YayasanRollup>(`/saasowner/yayasan/${selectedId}/rollup`)).data,
    enabled: selectedId !== null,
  })

  const saveMut = useMutation({
    mutationFn: () => apiFetch<{id:number}>('/saasowner/yayasan', { method:'POST', body:{
      id: editGroup?.id ?? 0, nama_yayasan: namaYayasan.trim(), kode_yayasan: kodeYayasan.trim(),
      contact_email: contactEmail.trim() || null, contact_phone: contactPhone.trim() || null,
    }}),
    onSuccess: () => {
      setFormOpen(false); setEditGroup(null); setNamaYayasan(''); setKodeYayasan(''); setContactEmail(''); setContactPhone('')
      void qc.invalidateQueries({queryKey:['saasowner-yayasan-list']})
      setNotice('Grup yayasan berhasil disimpan.')
    },
  })

  const assignMut = useMutation({
    mutationFn: ({tenantId, yayasanId}:{tenantId:number;yayasanId:number}) =>
      apiFetch(`/saasowner/yayasan/${yayasanId}/assign-tenant`, {method:'POST', body:{tenant_id:tenantId}}),
    onSuccess: (_r, vars) => {
      setAssignConfirmOpen(false); setAssignTenantId(null); setAssignYayasanId(null)
      void qc.invalidateQueries({queryKey:['saasowner-yayasan-list']})
      void qc.invalidateQueries({queryKey:['saasowner-yayasan-rollup', vars.yayasanId]})
      setNotice('Sekolah berhasil diasosiasikan ke yayasan.')
    },
  })

  const openEdit = (g:YayasanGroup) => {
    setEditGroup(g); setNamaYayasan(g.nama_yayasan); setKodeYayasan(g.kode_yayasan)
    setContactEmail(g.contact_email ?? ''); setContactPhone(g.contact_phone ?? '')
    setFormOpen(true)
  }

  const rollup = rollupQuery.data
  const groups = listQuery.data?.items ?? []

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <CardHeader>Yayasan Executive Rollup</CardHeader>
          <p className="mt-1 text-xs text-slate-400">Lihat ringkasan siswa aktif dan tagihan lintas unit sekolah per grup yayasan.</p>
        </div>
        <Button onClick={() => { setEditGroup(null); setNamaYayasan(''); setKodeYayasan(''); setContactEmail(''); setContactPhone(''); setFormOpen(true) }}>+ Tambah Grup Yayasan</Button>
      </div>
      {notice && <p className="rounded-xl border border-teal-700/40 bg-teal-950/20 p-3 text-sm text-teal-200">{notice}</p>}

      {listQuery.isLoading && <p className="text-xs text-slate-400">Memuat…</p>}
      {!listQuery.isLoading && groups.length === 0 && <p className="text-sm text-slate-400">Belum ada grup yayasan. Klik <b>+ Tambah Grup Yayasan</b> untuk memulai.</p>}
      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        {groups.map(g => (
          <button
            key={g.id}
            type="button"
            aria-label={`Lihat rollup yayasan ${g.nama_yayasan}`}
            className={`min-h-[44px] cursor-pointer rounded-xl border p-4 text-left transition ${selectedId===g.id?'border-teal-500/70 bg-teal-950/30':'border-slate-700 bg-slate-900 hover:border-slate-600'}`}
            onClick={() => setSelectedId(selectedId===g.id ? null : g.id)}
          >
            <div className="text-sm font-bold text-slate-100">{g.nama_yayasan}</div>
            <div className="mt-0.5 flex flex-wrap gap-2 text-xs text-slate-400">
              <span className="rounded bg-slate-800 px-1.5 py-0.5">{g.kode_yayasan}</span>
              <span>{g.unit_count ?? 0} unit</span>
            </div>
            <div className="mt-2 flex gap-1.5">
              <Button size="sm" variant="outline" className="h-8 px-2 text-[11px]" onClick={e=>{e.stopPropagation();openEdit(g)}}>Edit</Button>
            </div>
          </button>
        ))}
      </div>

      {groups.length > 0 && (
        <Card className="border-slate-800 bg-slate-900 p-4 space-y-3">
          <div className="text-xs font-bold text-slate-300">Hubungkan Sekolah ke Yayasan</div>
          <div className="flex flex-wrap gap-2">
            <Select
              className={`${ownerSelectClass} min-h-[44px] rounded-xl`}
              aria-label="Pilih sekolah"
              value={assignTenantId ?? ''}
              onChange={e => setAssignTenantId(Number(e.target.value) || null)}
            >
              <option value="">— Pilih Sekolah —</option>
              {tenants.map(t => <option key={t.id} value={t.id}>{t.nama_sekolah} ({t.kode_tenant})</option>)}
            </Select>
            <Select
              className={`${ownerSelectClass} min-h-[44px] rounded-xl`}
              aria-label="Pilih yayasan"
              value={assignYayasanId ?? ''}
              onChange={e => setAssignYayasanId(Number(e.target.value) || null)}
            >
              <option value="">— Pilih Yayasan —</option>
              {groups.map(g => <option key={g.id} value={g.id}>{g.nama_yayasan}</option>)}
            </Select>
            <Button
              className="min-h-[44px]"
              disabled={!assignTenantId || !assignYayasanId}
              onClick={() => setAssignConfirmOpen(true)}
            >
              Hubungkan
            </Button>
          </div>
          {assignMut.error && <p role="alert" className="text-sm text-red-300">{(assignMut.error as Error).message}</p>}
        </Card>
      )}

      {selectedId !== null && (
        <Card className="border-slate-800 bg-slate-900 p-4 space-y-3">
          {rollupQuery.isLoading && <p className="text-xs text-slate-400">Memuat rollup…</p>}
          {rollupQuery.error && <p className="text-sm text-red-300">{(rollupQuery.error as Error).message}</p>}
          {rollup && (
            <>
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-teal-200">{rollup.nama_yayasan}</div>
                {rollup.aggregate.reachable_units < rollup.aggregate.total_units && (
                  <Badge tone="warning">⚠️ {rollup.aggregate.total_units - rollup.aggregate.reachable_units} unit tidak terjangkau</Badge>
                )}
              </div>
              <div className="overflow-x-auto">
                <table className="w-full min-w-[480px] text-left text-xs">
                  <thead>
                    <tr className="border-b border-slate-800 text-slate-400">
                      <th className="p-2">Nama Sekolah</th>
                      <th className="p-2 text-right">Siswa Aktif</th>
                      <th className="p-2 text-right">Tagihan Terbuka</th>
                      <th className="p-2">Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    {rollup.units.map(u => (
                      <tr key={u.kode_tenant} className="border-b border-slate-800/60">
                        <td className="p-2 text-slate-100">{u.nama_sekolah}</td>
                        <td className="p-2 text-right tabular-nums">{u.status==='ok' ? u.siswa_aktif.toLocaleString('id-ID') : '—'}</td>
                        <td className="p-2 text-right tabular-nums">{u.status==='ok' ? `Rp ${u.tagihan_terbuka.toLocaleString('id-ID')}` : '—'}</td>
                        <td className="p-2">
                          {u.status==='ok'
                            ? <Badge tone="success">OK</Badge>
                            : <Badge tone="danger">Unreachable</Badge>}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                  <tfoot>
                    <tr className="border-t-2 border-teal-700/40 font-bold text-slate-100">
                      <td className="p-2">Total ({rollup.aggregate.reachable_units}/{rollup.aggregate.total_units} unit)</td>
                      <td className="p-2 text-right tabular-nums">{rollup.aggregate.total_siswa.toLocaleString('id-ID')}</td>
                      <td className="p-2 text-right">—</td>
                      <td className="p-2"/>
                    </tr>
                  </tfoot>
                </table>
              </div>
            </>
          )}
        </Card>
      )}

      {formOpen && (
        <div role="dialog" aria-modal="true" aria-label={editGroup ? 'Edit Grup Yayasan' : 'Tambah Grup Yayasan'} className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" onClick={() => setFormOpen(false)}>
          <div className="w-full max-w-md rounded-2xl border border-slate-700 bg-slate-900 p-5 shadow-2xl" onClick={e => e.stopPropagation()}>
            <h4 className="text-base font-bold">{editGroup ? 'Edit Grup Yayasan' : 'Tambah Grup Yayasan'}</h4>
            <div className="mt-4 space-y-3">
              <label className="block text-xs text-slate-400">Nama Yayasan<Input className="mt-1" value={namaYayasan} onChange={e => setNamaYayasan(e.target.value)} placeholder="Yayasan Pendidikan Nalarist"/></label>
              <label className="block text-xs text-slate-400">Kode Yayasan (unik, huruf besar)<Input className="mt-1 uppercase" value={kodeYayasan} onChange={e => setKodeYayasan(e.target.value.toUpperCase().replace(/[^A-Z0-9_\-]/g,''))} placeholder="YNL"/></label>
              <label className="block text-xs text-slate-400">Email Kontak (opsional)<Input className="mt-1" type="email" value={contactEmail} onChange={e => setContactEmail(e.target.value)} placeholder="contact@yayasan.or.id"/></label>
              <label className="block text-xs text-slate-400">Telepon Kontak (opsional)<Input className="mt-1" type="tel" value={contactPhone} onChange={e => setContactPhone(e.target.value)} placeholder="08xxxxx"/></label>
            </div>
            {saveMut.error && <p role="alert" className="mt-2 text-sm text-red-300">{(saveMut.error as Error).message}</p>}
            <div className="mt-4 flex justify-end gap-2">
              <Button variant="outline" onClick={() => setFormOpen(false)}>Batal</Button>
              <Button disabled={saveMut.isPending || !namaYayasan.trim() || kodeYayasan.length < 2} onClick={() => saveMut.mutate()}>
                {saveMut.isPending ? 'Menyimpan…' : 'Simpan Yayasan'}
              </Button>
            </div>
          </div>
        </div>
      )}

      {assignConfirmOpen && assignTenantId !== null && assignYayasanId !== null && (
        <div role="dialog" aria-modal="true" aria-label="Konfirmasi Hubungkan Sekolah" className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" onClick={() => setAssignConfirmOpen(false)}>
          <div className="w-full max-w-sm rounded-2xl border border-slate-700 bg-slate-900 p-5 shadow-2xl" onClick={e => e.stopPropagation()}>
            <h4 className="text-base font-bold">Konfirmasi Asosiasi</h4>
            <p className="mt-2 text-sm text-slate-300">
              Hubungkan <b>{tenants.find(t=>t.id===assignTenantId)?.nama_sekolah ?? assignTenantId}</b> ke yayasan <b>{groups.find(g=>g.id===assignYayasanId)?.nama_yayasan ?? assignYayasanId}</b>?
            </p>
            {assignMut.error && <p role="alert" className="mt-2 text-sm text-red-300">{(assignMut.error as Error).message}</p>}
            <div className="mt-4 flex justify-end gap-2">
              <Button variant="outline" onClick={() => setAssignConfirmOpen(false)}>Batal</Button>
              <Button disabled={assignMut.isPending} onClick={() => assignMut.mutate({tenantId:assignTenantId!,yayasanId:assignYayasanId!})}>
                {assignMut.isPending ? 'Menyimpan…' : 'Ya, Hubungkan'}
              </Button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}

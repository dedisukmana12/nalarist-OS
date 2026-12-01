import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { KeyRound, Save } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input, Select } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'

interface ByogConfig { configured:boolean;provider:string;merchant_code:string;masked_api_key:string;masked_callback_secret:string;admin_fee_mode:string;qris_fee_percent:number;va_fee_flat:number }

export default function ByogTab(){
  const qc=useQueryClient();const{toast}=useToast();
  const query=useQuery({queryKey:['keuangan-byog-config'],queryFn:async()=> (await apiFetch<ByogConfig>('/keuangan/byog/config')).data});
  const [provider,setProvider]=useState('custom');const[merchant,setMerchant]=useState('');const[apiKey,setApiKey]=useState('');const[secret,setSecret]=useState('');const[feeMode,setFeeMode]=useState('surcharge_parent');const[qris,setQris]=useState(0.7);const[va,setVa]=useState(5000);
  useEffect(()=>{if(query.data){setProvider(query.data.provider);setMerchant(query.data.merchant_code);setFeeMode(query.data.admin_fee_mode);setQris(query.data.qris_fee_percent);setVa(query.data.va_fee_flat)}},[query.data]);
  const save=useMutation({mutationFn:()=>apiFetch<ByogConfig>('/keuangan/byog/config/save',{method:'POST',body:{provider,merchant_code:merchant,api_key:apiKey,callback_secret:secret,admin_fee_mode:feeMode,qris_fee_percent:qris,va_fee_flat:va}}),
    onSuccess:(res)=>{toast(res.message,'success');setApiKey('');setSecret('');void qc.invalidateQueries({queryKey:['keuangan-byog-config']})},onError:(e:Error)=>toast(e.message,'error')});
  if(query.isLoading)return <div className="text-sm text-[var(--muted)]">Memuat konfigurasi gateway…</div>;
  const data=query.data;
  return <Card className="p-4"><CardHeader className="flex items-center gap-2"><KeyRound size={16}/> BYOG Payment Gateway</CardHeader>
    <p className="mt-2 text-xs text-amber-700 dark:text-amber-300">Konfigurasi dapat disimpan, tetapi checkout QRIS/VA dinonaktifkan sampai adapter provider resmi tersedia.</p>
    <div className="mt-4 grid gap-3 sm:grid-cols-2">
      <label className="text-xs font-bold">Provider<Select className="mt-1" value={provider} onChange={(e)=>setProvider(e.target.value)}><option value="midtrans">Midtrans</option><option value="xendit">Xendit</option><option value="duitku">Duitku</option><option value="tripay">Tripay</option><option value="custom">Custom</option></Select></label>
      <label className="text-xs font-bold">Merchant Code<Input className="mt-1" value={merchant} onChange={(e)=>setMerchant(e.target.value)} /></label>
      <label className="text-xs font-bold">API Key Baru<Input type="password" className="mt-1" value={apiKey} onChange={(e)=>setApiKey(e.target.value)} placeholder={data?.masked_api_key||'Belum dikonfigurasi'} /></label>
      <label className="text-xs font-bold">Callback Secret Baru<Input type="password" className="mt-1" value={secret} onChange={(e)=>setSecret(e.target.value)} placeholder={data?.masked_callback_secret||'Belum dikonfigurasi'} /></label>
      <label className="text-xs font-bold">Biaya Admin<Select className="mt-1" value={feeMode} onChange={(e)=>setFeeMode(e.target.value)}><option value="surcharge_parent">Ditanggung orang tua</option><option value="absorb_school">Ditanggung sekolah</option></Select></label>
      <label className="text-xs font-bold">QRIS Fee (%)<Input type="number" min="0" max="10" step="0.001" className="mt-1" value={qris} onChange={(e)=>setQris(Number(e.target.value))}/></label>
      <label className="text-xs font-bold">VA Fee Flat (Rp)<Input type="number" min="0" max="100000" className="mt-1" value={va} onChange={(e)=>setVa(Number(e.target.value))}/></label>
      <div className="flex items-end"><Badge tone="warning">{data?.configured?'Konfigurasi tersimpan — checkout belum tersedia':'Belum dikonfigurasi'}</Badge></div>
    </div>
    <Button className="mt-4" disabled={save.isPending} onClick={()=>save.mutate()}><Save size={14}/> Simpan Konfigurasi BYOG</Button>
  </Card>
}

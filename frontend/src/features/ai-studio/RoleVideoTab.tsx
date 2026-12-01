import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BriefcaseBusiness, RefreshCw, Video } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input, Select, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'

export default function RoleVideoTab({ mapelList, canManage }: { mapelList: Array<{ id_mapel: number; nama_mapel: string | null }>; canManage: boolean }) {
  const qc=useQueryClient();const{toast}=useToast();
  const roles=useQuery({queryKey:['ai-specialist-roles'],queryFn:async()=> (await apiFetch<{roles:string[];active_role:string|null}>('/ai/specialist/roles')).data});
  const jobs=useQuery({queryKey:['ai-video-jobs'],queryFn:async()=> (await apiFetch<{items:Array<{id:number;title:string;status:string;package_path:string|null;mp4_path:string|null}>}>('/ai/video/jobs')).data.items});
  const [role,setRole]=useState('');
  const [prompt,setPrompt]=useState('');
  const [answer,setAnswer]=useState('');
  const [title,setTitle]=useState('');
  const [mapel,setMapel]=useState('');
  const [generative,setGenerative]=useState(false);
  const specialist=useMutation({mutationFn:()=>apiFetch<{status:string;answer:string;sources:Array<{doc_code:string}>}>('/ai/specialist/generate',{method:'POST',body:{role:role||roles.data?.active_role,prompt}}),
    onSuccess:(r)=>{setAnswer(r.data.answer);toast(r.message,'success')},onError:(e:Error)=>toast(e.message,'error')});
  const video=useMutation({mutationFn:()=>apiFetch('/ai/video/enqueue',{method:'POST',body:{title,topic:title,id_mapel:Number(mapel),generative_clip:generative,duration_seconds:5,height:720}}),
    onSuccess:(r)=>{toast(r.message,'success');setTitle('');void qc.invalidateQueries({queryKey:['ai-video-jobs']})},onError:(e:Error)=>toast(e.message,'error')});
  const worker=useMutation({mutationFn:()=>apiFetch('/ai/video/worker',{method:'POST',body:{limit:5}}),onSuccess:(r)=>{toast(r.message,'success');void qc.invalidateQueries({queryKey:['ai-video-jobs']})},onError:(e:Error)=>toast(e.message,'error')});
  return <div className="grid gap-4 lg:grid-cols-2">
    <Card className="p-4"><CardHeader className="flex items-center gap-2"><BriefcaseBusiness size={16}/> AI Spesialis Jabatan</CardHeader>
      <div className="mt-3 space-y-3"><Select value={role} onChange={(e)=>setRole(e.target.value)}><option value="">Pakai topi aktif</option>{(roles.data?.roles??[]).map((r)=><option key={r} value={r}>{r.replace(/_/g,' ')}</option>)}</Select>
      <Textarea value={prompt} onChange={(e)=>setPrompt(e.target.value)} placeholder="Contoh: Susun kisi-kisi dari materi yang sudah diajarkan..." />
      <Button disabled={specialist.isPending||!prompt.trim()} onClick={()=>specialist.mutate()}>{specialist.isPending?'Memproses…':'Buat Output Spesialis'}</Button>
      {answer&&<div className="rounded-xl border border-[var(--border)] p-3 text-sm whitespace-pre-wrap">{answer}</div>}</div>
    </Card>
    <Card className="p-4"><CardHeader className="flex items-center justify-between"><span className="flex items-center gap-2"><Video size={16}/> Video Materi Queue</span>{canManage&&<Button size="sm" variant="outline" disabled={worker.isPending} onClick={()=>worker.mutate()}><RefreshCw size={13}/> Jalankan Worker</Button>}</CardHeader>
      <div className="mt-3 space-y-3"><Input value={title} onChange={(e)=>setTitle(e.target.value)} placeholder="Judul materi"/>
      <Select value={mapel} onChange={(e)=>setMapel(e.target.value)}><option value="">Pilih mata pelajaran</option>{mapelList.map((m)=><option key={m.id_mapel} value={m.id_mapel}>{m.nama_mapel||'Mapel '+m.id_mapel}</option>)}</Select>
      <label className="flex items-center gap-2 text-xs"><input type="checkbox" checked={generative} onChange={(e)=>setGenerative(e.target.checked)}/> Klip visual ilustratif 5 detik / 720p (20 kredit)</label>
      {generative&&<p className="text-xs text-[var(--muted)]">Paket ini memakai storyboard dan title-card; belum menghasilkan video generatif.</p>}
      <Button disabled={video.isPending||!title.trim()||!mapel} onClick={()=>video.mutate()}>{video.isPending?'Mengantrekan…':'Buat Paket Video 10 Kredit'}</Button>
      <div className="space-y-2">{(jobs.data??[]).map((job)=><div key={job.id} className="flex items-center justify-between rounded-lg border border-[var(--border)] p-2 text-xs"><span className="truncate pr-2">{job.title}</span><Badge tone={job.status==='ready'||job.status==='published'?'success':job.status==='failed'?'danger':'warning'}>{job.status}</Badge></div>)}</div></div>
    </Card>
  </div>
}

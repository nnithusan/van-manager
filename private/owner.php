<?php
/* Owner app script. Only appjs.php (after sign-in) may output this; opening it directly shows nothing. */
if (!defined('VM_OWNER_JS')) { http_response_code(404); exit; }
?>
{
const $=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)];
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const num=v=>{const n=parseFloat(v);return isFinite(n)?n:0};
const rs=n=>(n<-0.5?'−':'')+'Rs '+Math.round(Math.abs(n)).toLocaleString('en-LK');
const rsk=n=>Math.abs(n)>=100000?(n<0?'−':'')+(Math.abs(n)/1000).toFixed(0)+'k':Math.round(n).toLocaleString('en-LK');
const iso=d=>new Date(d-d.getTimezoneOffset()*6e4).toISOString().slice(0,10);
const today=()=>iso(new Date());
const fmtDay=k=>{const t=today(),y=iso(new Date(Date.now()-864e5));return k===t?'Today':k===y?'Yesterday':new Date(k+'T00:00').toLocaleDateString('en-GB',{weekday:'short',day:'numeric',month:'short',year:k.slice(0,4)===t.slice(0,4)?undefined:'numeric'})};
const uid=p=>p+Date.now().toString(36)+Math.random().toString(36).slice(2,6);
const EXP_CATS=['PickMe payment','Repair / Service','Tyres','Insurance / License','Driver salary','Leasing / Loan','Washing','Parking / Toll','Other'];
const KIND={Normal:{t:'Hire',c:'var(--brand)',i:'i-van'},PickMe:{t:'PickMe',c:'var(--pm)',i:'i-phone'},Family:{t:'Family use',c:'var(--fam)',i:'i-home'},fuel:{t:'Fuel',c:'var(--exp)',i:'i-fuel'},exp:{t:'Expense',c:'#7a5af8',i:'i-wrench'}};
const kindOf=i=>i.type==='trip'?(i.hire||'Normal'):/Petrol/.test(i.cat)?'fuel':'exp';
/* bookings: only finished trips count in profit; upcoming bookings and website requests wait */
const isDone=i=>i.type!=='trip'||!i.status||i.status==='done';
const intl=p=>{let d=String(p||'').replace(/\D/g,'');if(d.startsWith('0'))d='94'+d.slice(1);else if(d.length===9)d='94'+d;return d};
const waUrl=(p,t)=>'https://wa.me/'+intl(p)+'?text='+encodeURIComponent(t);
const t12=t=>{if(!t)return'';const [h,m]=t.split(':').map(Number);return (h%12||12)+':'+String(m).padStart(2,'0')+(h<12?' AM':' PM')};
const byDT=(a,b)=>a.date.localeCompare(b.date)||(a.time||'99').localeCompare(b.time||'99');
const dayName=k=>{const t=today(),tm=iso(new Date(Date.now()+864e5));return k===t?'Today':k===tm?'Tomorrow':fmtDay(k)};

let items=[],cfg={name:'My Van',plate:'',pmPct:15,svcEvery:5000,lastSvc:0,target:0,good:20,renew:'',fuelPrice:0,insRenew:'',emiRenew:'',oilEvery:5000,lastOil:0,reviews:''};
let period='month',month=today().slice(0,7),filt='',view='home';

/* ---------- storage: PHP + MySQL API ---------- */
const CSRF=document.querySelector('meta[name=csrf]').content;
async function api(action,body){
 const r=await fetch('api.php?action='+action,{method:body?'POST':'GET',credentials:'same-origin',
  headers:body?{'Content-Type':'application/json','X-CSRF-Token':CSRF}:{},body:body?JSON.stringify(body):undefined});
 if(r.status===401){location.href='login.php';throw new Error('Signed out')}
 // Free hosts (InfinityFree) sometimes answer with a browser-check page instead of data.
 // Reloading the page once passes that check; then the call works normally.
 if(!(r.headers.get('content-type')||'').includes('json')){
  if(r.status<500&&!sessionStorage.getItem('vmReload')){try{sessionStorage.setItem('vmReload','1')}catch(e){}location.reload();throw new Error('Reloading…')}
  throw new Error(r.status===503?'Database not reachable — try again in a minute':'Server error ('+r.status+') — please reload');
 }
 try{sessionStorage.removeItem('vmReload')}catch(e){}
 let j;try{j=await r.json()}catch(e){throw new Error('Server error ('+r.status+')')}
 if(!j.ok)throw new Error(j.error||'Something went wrong');return j;
}
const store={
 async load(){const j=await api('all');items=j.items;cfg={...cfg,...j.settings};render()},
 async put(it){
  if(it.type==='settings'){const {id,type,...rest}=it;const j=await api('settings',rest);cfg={...cfg,...j.settings};render();return}
  const j=await api('save',it);const i=items.findIndex(x=>x.id===j.item.id);i>=0?items[i]=j.item:items.push(j.item);render()},
 async del(id){await api('delete',{id});items=items.filter(x=>x.id!==id);render()}
};
const note=$('#storeNote');
store.load().then(()=>{note.textContent='Saved in your MySQL database · Van Manager'}).catch(e=>{note.textContent='Could not load records: '+e.message});

/* ---------- period ---------- */
function range(){
 const t=today();
 if(period==='today')return[t,t];
 if(period==='week')return[iso(new Date(Date.now()-6*864e5)),t];
 if(period==='month'){const [y,m]=month.split('-').map(Number);return[month+'-01',iso(new Date(y,m,0))]}
 return['0000','9999'];
}
const inP=i=>{const [a,b]=range();return i.date>=a&&i.date<=b};
const pLabel=()=>period==='today'?'today':period==='week'?'last 7 days':period==='all'?'all time':new Date(month+'-01T00:00').toLocaleString('en',{month:'long',year:'numeric'});
function chips(){
 const set=new Set(items.map(i=>i.date.slice(0,7)));set.add(today().slice(0,7));set.add(month);
 const ms=$('#month');ms.innerHTML=[...set].sort().reverse().map(m=>`<option value="${esc(m)}">${new Date(m+'-01T00:00').toLocaleString('en',{month:'short',year:'numeric'})}</option>`).join('');
 ms.value=month;ms.classList.toggle('on',period==='month');
 $$('#chips .chip').forEach(b=>b.setAttribute('aria-pressed',b.dataset.p===period));
}
$('#chips').addEventListener('click',e=>{const b=e.target.closest('[data-p]');if(b){period=b.dataset.p;render()}});
$('#month').addEventListener('change',e=>{month=e.target.value;period='month';render()});
$('#month').addEventListener('click',()=>{if(period!=='month'){period='month';render()}});

/* ---------- maths ---------- */
function sums(list){
 const s={inc:0,exp:0,km:0,trips:0,lit:0,comm:0,cats:{},fkm:0,ftrips:0,fcost:0,petrol:0,norm:0,pm:0,pend:0,pendN:0,days:new Set()};
 for(const i of list){
  if(!isDone(i))continue;
  const k=kindOf(i);
  if(k==='Family'){s.fkm+=num(i.km);s.ftrips++;s.fcost+=num(i.cost)}
  else if(i.type==='trip'){const a=num(i.amount);s.inc+=a;s.km+=num(i.km);s.trips++;s.days.add(i.date);k==='PickMe'?s.pm+=a:s.norm+=a;
   if(i.paid===false){s.pend+=Math.max(0,a-num(i.commission)-num(i.advance));s.pendN++}
   if(num(i.commission)){s.comm+=num(i.commission);s.cats['PickMe commission']=(s.cats['PickMe commission']||0)+num(i.commission)}}
  else{const a=num(i.amount);s.exp+=a;s.cats[i.cat]=(s.cats[i.cat]||0)+a;if(k==='fuel'){s.lit+=num(i.litres);s.petrol+=a}}
 }
 s.tkm=s.km+s.fkm;
 s.fshare=s.tkm&&s.fkm?s.petrol*s.fkm/s.tkm:0;
 if(s.fshare&&s.cats['Petrol / Diesel'])s.cats['Petrol / Diesel']-=s.fshare;
 s.exp+=s.comm-s.fshare;s.fam=s.fcost+s.fshare;s.profit=s.inc-s.exp;return s;
}
function verdict(s){
 if(!s.inc&&!s.exp)return['No records yet','#9aa1b2'];
 const m=s.inc?s.profit/s.inc:-1,g=num(cfg.good)/100||.2;
 if(s.profit<0)return['நட்டம் · Loss','#e2553f'];
 if(m<g)return['பரவாயில்லை · Okay · '+Math.round(m*100)+'% margin','#e9a100'];
 return['இலாபம் · Good profit · '+Math.round(m*100)+'% margin','#0e9f5a'];
}
const odoNow=()=>items.reduce((m,i)=>Math.max(m,num(i.endKm),num(i.odo)),0);

/* ---------- render ---------- */
function render(){
 chips();
 const hr=new Date().getHours();$('#greet').textContent=hr<12?'Good morning':hr<17?'Good afternoon':'Good evening';
 $('#vanName').textContent=cfg.name||'My Van';$('#vanPlate').textContent=cfg.plate?cfg.plate+' · hire business':'Hire business tracker';
 const o=odoNow();$('#odoNow').textContent=o?o.toLocaleString()+' km':'– km';
 const nr=items.filter(i=>i.status==='request').length,nb=$('#navBadge');nb.hidden=!nr;nb.textContent=nr;
 if(view==='home')home();if(view==='bookings')bookings();if(view==='fare')fare();if(view==='records')records();if(view==='reports')reports();if(view==='settings')settings();
}
function home(){
 const list=items.filter(inP),s=sums(list);
 $('#hLbl').textContent='Net profit · '+pLabel();
 countUp($('#hProfit'),s.profit);$('#hProfit').classList.toggle('loss',s.profit<0);
 const [vt,vc]=verdict(s);$('#hPill').style.setProperty('--c',vc);$('#hPill span').textContent=vt;
 countUp($('#hInc'),s.inc);countUp($('#hExp'),s.exp);$('#hKm').textContent=Math.round(s.km).toLocaleString()+' km';
 const tg=$('#hTgt'),T=num(cfg.target);tg.hidden=!(T&&period==='month');
 if(!tg.hidden){const p=Math.max(0,Math.min(100,s.profit/T*100));tg.innerHTML=`Monthly target ${esc(rs(T))} · <b>${Math.round(s.profit/T*100)}%</b> reached${s.profit<T?' · '+esc(rs(T-s.profit))+' to go':''}<div class="track"><i style="width:${p}%"></i></div>`}
 $('#iPk').textContent=s.km?rs(s.inc/s.km):'–';$('#iNpk').textContent=s.km?rs(s.profit/s.km):'–';
 $('#iCpk').textContent=s.km?rs(s.exp/s.km):'–';$('#iMil').textContent=s.lit&&s.tkm?(s.tkm/s.lit).toFixed(1)+' km/L':'–';
 $('#iAvg').textContent=s.trips?rs(s.inc/s.trips):'–';$('#iDays').textContent=s.days.size;
 // alerts
 const al=[];
 if(s.ftrips)al.push(['i-home','var(--fam)',`Family use: <b>${s.ftrips} trip${s.ftrips>1?'s':''} · ${Math.round(s.fkm)} km</b> · cost ≈ <b>${rs(s.fam)}</b> — kept out of business profit`]);
 const allPend=sums(items).pend,pn=sums(items).pendN;
 if(pn)al.push(['i-cash','var(--warn)',`<b>${rs(allPend)}</b> still to collect from ${pn} hire${pn>1?'s':''} <button class="link" data-pend>View</button>`]);
 if(num(cfg.svcEvery)&&num(cfg.lastSvc)&&o0()){const left=num(cfg.lastSvc)+num(cfg.svcEvery)-o0();al.push(['i-wrench',left<500?'var(--exp)':'var(--mut)',left<=0?`Service overdue by <b>${Math.abs(left).toLocaleString()} km</b>`:`Next service in <b>${left.toLocaleString()} km</b>`])}
 const due=(k,l)=>{if(!cfg[k])return;const d=Math.round((new Date(cfg[k]+'T00:00')-new Date(today()+'T00:00'))/864e5);
  if(d<=30)al.push(['i-bell','var(--exp)',d<0?`${l} — overdue by <b>${-d} days</b>`:d===0?`${l} — <b>today</b>`:`${l} in <b>${d} days</b>`])};
 due('renew','Revenue licence renew');due('insRenew','Insurance renew');due('emiRenew','Emission test');
 if(num(cfg.oilEvery)&&num(cfg.lastOil)&&o0()){const left=num(cfg.lastOil)+num(cfg.oilEvery)-o0();if(left<500)al.push(['i-oil',left<=0?'var(--exp)':'var(--warn)',left<=0?`Oil change overdue by <b>${Math.abs(left).toLocaleString()} km</b>`:`Oil change in <b>${left.toLocaleString()} km</b>`])}
 $('#alerts').innerHTML=al.map(([i,c,h])=>`<div class="alert" style="--c:${c}"><span class="aic"><svg class="svg"><use href="#${i}"/></svg></span><span>${h}</span></div>`).join('');
 // income split
 $('#incSplit').innerHTML=s.inc?`<div class="split"><i style="width:${s.norm/s.inc*100}%;background:var(--brand)"></i><i style="width:${s.pm/s.inc*100}%;background:var(--pm)"></i></div><div class="legend"><span><i style="background:var(--brand)"></i>Normal hire ${rs(s.norm)}</span><span><i style="background:var(--pm)"></i>PickMe ${rs(s.pm)}${s.comm?' (−'+rs(s.comm)+' commission)':''}</span></div>`:'<p class="empty" style="padding:8px">No hire income in this period.</p>';
 const cats=Object.entries(s.cats).filter(c=>c[1]>0.5).sort((a,b)=>b[1]-a[1]),mx=cats[0]?.[1]||1;
 $('#catBars').innerHTML=cats.length?cats.map(([c,v])=>`<div class="bar"><span>${esc(c)}</span><div class="t"><i style="width:${Math.max(3,v/mx*100)}%"></i></div><span>${rs(v)}</span></div>`).join(''):'<p class="empty" style="padding:8px">No expenses in this period.</p>';
 upcoming();
 const rec=items.filter(isDone).sort(sorter).slice(0,8);
 $('#recent').innerHTML=rec.length?feed(rec,false):'<p class="empty">Nothing yet. Tap <b>Hire</b>, <b>PickMe</b>, <b>Family</b>, <b>Fuel</b> or <b>Expense</b> above to add your first record.</p>';
 draw();
}
const o0=()=>odoNow();
const sorter=(a,b)=>b.date.localeCompare(a.date)||(b.ts||0)-(a.ts||0);
function rowHtml(i){
 const k=kindOf(i),K=KIND[k];let t,sub,am,cls;
 if(i.type==='trip'){t=`${esc(i.from)} ${i.round?'⇄':'→'} ${esc(i.to)}`;sub=[K.t+(i.round?' · Return':''),i.customer&&esc(i.customer),num(i.km)?num(i.km)+' km':''].filter(Boolean).join(' · ');
  if(k==='Family'){am=num(i.cost)?'−'+rs(num(i.cost)):'–';cls='';}
  else{am='+'+rs(num(i.amount)-num(i.commission));cls='pos';if(i.paid===false)am+='<small>Pending</small>'}}
 else{t=esc(i.cat);sub=[num(i.litres)?num(i.litres).toFixed(1)+' L'+(num(i.price)?' @ '+rs(num(i.price)):''):'',i.odo?num(i.odo).toLocaleString()+' km':'',i.note&&esc(i.note)].filter(Boolean).join(' · ')||'Expense';am='−'+rs(num(i.amount));cls='neg'}
 return `<button class="row" data-id="${esc(i.id)}" style="--c:${K.c}"><span class="ic"><svg class="svg"><use href="#${K.i}"/></svg></span><span class="tx"><b>${t}</b><small>${sub}</small></span><span class="am ${cls}">${am}</span><svg class="svg rchev"><use href="#i-chev"/></svg></button>`;
}
function feed(list,totals){
 const g={};list.forEach(i=>(g[i.date]=g[i.date]||[]).push(i));
 return Object.keys(g).sort().reverse().map(d=>{const s=sums(g[d]);return `<div class="day"><span>${fmtDay(d)}</span>${totals&&(s.inc||s.exp)?`<span class="${s.profit<0?'neg':'pos'}">${rs(s.profit)}</span>`:''}</div>`+g[d].map(rowHtml).join('')}).join('');
}
document.addEventListener('click',e=>{
 const r=e.target.closest('.row');if(r){const i=items.find(x=>x.id===r.dataset.id);if(i)openSheet(kindOf(i),i)}
 const g=e.target.closest('[data-go]');if(g)go(g.dataset.go);
 if(e.target.closest('[data-pend]')){filt='pending';go('records')}
});

/* ---------- chart ---------- */
function draw(){
 const svg=$('#chart'),W=svg.clientWidth,H=svg.clientHeight;if(!W)return;
 const [a,b]=range();let keys=[],lab;
 const css=getComputedStyle(document.body),inc=css.getPropertyValue('--inc'),ex=css.getPropertyValue('--exp'),mut=css.getPropertyValue('--mut'),line=css.getPropertyValue('--line');
 if(period==='all'){keys=[...new Set(items.map(i=>i.date.slice(0,7)))].sort().slice(-12);lab=k=>new Date(k+'-01T00:00').toLocaleString('en',{month:'short'})}
 else{const end=b>today()?today():b;for(let d=new Date(a+'T00:00');iso(d)<=end;d.setDate(d.getDate()+1))keys.push(iso(d));lab=k=>String(+k.slice(8))}
 const row=s=>{const f=Math.max(0,s.petrol-s.fshare);return[s.inc,s.exp,f]};
 if(period==='today'){keys=['t'];var data=[row(sums(items.filter(inP)))];lab=()=>'Today'}
 else var data=keys.map(k=>row(sums(items.filter(i=>period==='all'?i.date.startsWith(k):i.date===k))));
 const mx=Math.max(1,...data.map(d=>Math.max(d[0],d[1])));const L=44,B=24,T=10,cw=(W-L-6)/Math.max(1,keys.length),bw=Math.max(2,Math.min(16,cw/2-2));
 const y=v=>T+(H-T-B)*(1-v/mx);
 let h='';for(let t=0;t<=3;t++){const v=mx*t/3,yy=y(v);h+=`<line x1="${L}" x2="${W}" y1="${yy}" y2="${yy}" stroke="${line}"/><text x="${L-6}" y="${yy+4}" text-anchor="end" font-size="11" fill="${mut}">${rsk(v)}</text>`}
 const every=Math.ceil(keys.length/(W<520?8:16));
 keys.forEach((k,i)=>{const x=L+i*cw+cw/2;const [vi,ve,vf]=data[i],vo=Math.max(0,ve-vf);
  if(vi)h+=`<rect x="${x-bw-1}" y="${y(vi)}" width="${bw}" height="${H-B-y(vi)}" rx="3" fill="${inc}"><title>${esc(lab(k))}: income ${esc(rs(vi))}</title></rect>`;
  if(ve){const tip=`<title>${esc(lab(k))}: expenses ${esc(rs(ve))} (fuel ${esc(rs(vf))}, other ${esc(rs(vo))})</title>`;
   h+=`<g>${tip}<rect x="${x+1}" y="${y(ve)}" width="${bw}" height="${H-B-y(ve)}" rx="3" fill="#7a5af8"/>${vf?`<rect x="${x+1}" y="${y(vf)}" width="${bw}" height="${H-B-y(vf)}" rx="${vo?0:3}" fill="${ex}"/>`:''}</g>`}
  if(i%every===0)h+=`<text x="${x}" y="${H-6}" text-anchor="middle" font-size="11" fill="${mut}">${esc(lab(k))}</text>`;
  h+=`<rect class="hit" data-i="${i}" x="${L+i*cw}" y="${T}" width="${cw}" height="${H-B-T}" fill="transparent"/>`});
 chartData={keys,data,lab,W};
 if(!data.flat().some(Boolean))h+=`<text x="${W/2}" y="${H/2}" text-anchor="middle" font-size="14" fill="${mut}">No records in this period yet</text>`;
 svg.innerHTML=h;$('#ctip').hidden=true;
 const sig=JSON.stringify(data);if(sig!==draw.sig){draw.sig=sig;svg.classList.remove('grow');void svg.getBoundingClientRect();svg.classList.add('grow')}
}
/* chart tooltip: hover on computer, tap on phone */
let chartData=null;
function chartTip(e){
 const r=e.target.closest&&e.target.closest('.hit'),tip=$('#ctip');
 $$('#chart .hit.on').forEach(x=>x!==r&&x.classList.remove('on'));
 if(!r||!chartData){tip.hidden=true;return}
 r.classList.add('on');
 const i=+r.dataset.i,[vi,ve,vf]=chartData.data[i],k=chartData.keys[i],p=vi-ve;
 const name=period==='today'?'Today':period==='all'?new Date(k+'-01T00:00').toLocaleString('en',{month:'long',year:'numeric'}):fmtDay(k);
 tip.innerHTML=`<b>${esc(name)}</b><span><i style="background:var(--inc)"></i>Income<em>${rs(vi)}</em></span><span><i style="background:var(--exp)"></i>Fuel<em>${rs(vf)}</em></span><span><i style="background:#7a5af8"></i>Other<em>${rs(Math.max(0,ve-vf))}</em></span><span class="tp ${p<0?'neg':'pos'}">Profit<em>${rs(p)}</em></span>`;
 tip.hidden=false;
 const x=+r.getAttribute('x')+ +r.getAttribute('width')/2,tw=tip.offsetWidth,W=chartData.W;
 tip.style.left=Math.max(0,Math.min(W-tw,x-tw/2))+'px';
}
$('#chart').addEventListener('pointermove',chartTip);
$('#chart').addEventListener('pointerdown',chartTip);
$('#chart').addEventListener('pointerleave',e=>{if(e.pointerType==='mouse'){$('#ctip').hidden=true;$$('#chart .hit.on').forEach(x=>x.classList.remove('on'))}});

/* numbers roll to their new value */
function countUp(el,val){
 const from=+(el.dataset.v||0);el.dataset.v=val;cancelAnimationFrame(el._raf);
 if(from===val||matchMedia('(prefers-reduced-motion: reduce)').matches){el.textContent=rs(val);return}
 const t0=performance.now(),step=now=>{const k=Math.min(1,(now-t0)/500),e=1-Math.pow(1-k,3);
  el.textContent=rs(from+(val-from)*e);if(k<1)el._raf=requestAnimationFrame(step)};
 el._raf=requestAnimationFrame(step);
}
const ro=new ResizeObserver(()=>{if(view==='home')draw()});ro.observe($('#fig'));

/* ---------- records ---------- */
function records(){
 $$('#fchips .chip').forEach(b=>b.setAttribute('aria-pressed',b.dataset.f===filt));
 const q=$('#q').value.trim().toLowerCase();
 const list=items.filter(isDone).filter(i=>filt==='pending'?(i.paid===false):inP(i)).filter(i=>!filt||filt==='pending'||kindOf(i)===filt)
  .filter(i=>!q||[i.from,i.to,i.customer,i.phone,i.note,i.cat,i.hire].join(' ').toLowerCase().includes(q)).sort(sorter);
 $('#list').innerHTML=list.length?feed(list,true):`<p class="empty">No records for ${esc(filt==='pending'?'pending payments':pLabel())}.</p>`;
}
$('#fchips').addEventListener('click',e=>{const b=e.target.closest('[data-f]');if(b){filt=b.dataset.f;records()}});
$('#q').addEventListener('input',records);

/* ---------- reports ---------- */
function reports(){
 const ms=[...new Set(items.filter(isDone).map(i=>i.date.slice(0,7)))].sort().reverse();
 $('#monthly').innerHTML=ms.length?`<table><thead><tr><th>Month</th><th class="n">Profit</th><th class="n">Margin</th><th class="n">Income</th><th class="n">Expenses</th><th class="n">Hires</th><th class="n">Hire km</th><th class="n">Family km</th></tr></thead><tbody>${ms.map(m=>{const s=sums(items.filter(i=>i.date.startsWith(m)));return `<tr><td class="n" style="text-align:left">${new Date(m+'-01T00:00').toLocaleString('en',{month:'short',year:'numeric'})}</td><td class="n ${s.profit<0?'neg':'pos'}"><b>${rs(s.profit)}</b></td><td class="n">${s.inc?Math.round(s.profit/s.inc*100)+'%':'–'}</td><td class="n">${rs(s.inc)}</td><td class="n">${rs(s.exp)}</td><td class="n">${s.trips}</td><td class="n">${Math.round(s.km).toLocaleString()}</td><td class="n">${s.fkm?Math.round(s.fkm).toLocaleString():''}</td></tr>`}).join('')}</tbody></table>`:'<p class="empty">No records yet.</p>';
 $('#dailyTitle').textContent='Day by day · '+pLabel();
 const g={};items.filter(isDone).filter(inP).forEach(i=>(g[i.date]=g[i.date]||[]).push(i));const ds=Object.keys(g).sort().reverse();
 $('#daily').innerHTML=ds.length?`<table><thead><tr><th>Date</th><th class="n">Profit</th><th class="n">Income</th><th class="n">Expenses</th><th class="n">Hires</th><th class="n">Hire km</th><th class="n">Family km</th></tr></thead><tbody>${ds.map(d=>{const s=sums(g[d]);return `<tr><td class="n" style="text-align:left">${fmtDay(d)}</td><td class="n ${s.profit<0?'neg':'pos'}"><b>${rs(s.profit)}</b></td><td class="n">${rs(s.inc)}</td><td class="n">${rs(s.exp)}</td><td class="n">${s.trips}</td><td class="n">${Math.round(s.km)}</td><td class="n">${s.fkm?Math.round(s.fkm):''}</td></tr>`}).join('')}</tbody></table>`:`<p class="empty">No records for ${esc(pLabel())}.</p>`;
 customers();
}
/* customers: grouped by phone (or name), most money first */
function custGroups(){
 const g={};
 items.filter(i=>i.type==='trip'&&i.hire==='Normal'&&isDone(i)&&(i.customer||i.phone)).forEach(i=>{
  const k=i.phone?intl(i.phone):'n:'+i.customer.trim().toLowerCase(),c=g[k]=g[k]||{name:'',phone:'',n:0,tot:0,due:0,dueN:0,last:''};
  if(i.customer&&(!c.name||i.date>=c.last))c.name=i.customer;if(i.phone)c.phone=i.phone;
  c.n++;c.tot+=num(i.amount);if(i.paid===false){c.due+=Math.max(0,num(i.amount)-num(i.advance));c.dueN++}if(i.date>c.last)c.last=i.date});
 return Object.values(g).sort((a,b)=>b.tot-a.tot);
}
function customers(){
 const list=custGroups().slice(0,60),biz=cfg.bizName||cfg.name||'Van hire';
 $('#custTable').innerHTML=list.length?`<table><thead><tr><th>Customer</th><th>Phone</th><th class="n">Hires</th><th class="n">Total</th><th class="n">Balance</th><th class="n">Last trip</th><th></th></tr></thead><tbody>${list.map(c=>{
  const msg=c.due?`Hi ${c.name||''}, gentle reminder from ${biz} 🙏\nBalance to pay: ${rs(c.due)}${c.dueN>1?' ('+c.dueN+' trips)':''}.\nThank you!`:`Hi ${c.name||''}! 👋 ${biz} here.`;
  return `<tr><td style="text-align:left"><b>${esc(c.name||'–')}</b></td><td>${esc(c.phone||'')}</td><td class="n">${c.n}</td><td class="n">${rs(c.tot)}</td><td class="n ${c.due?'neg':''}">${c.due?rs(c.due):''}</td><td class="n">${esc(fmtDay(c.last))}</td><td>${c.phone?`<a class="link" target="_blank" rel="noopener" href="${esc(waUrl(c.phone,msg))}">${c.due?'Remind':'WhatsApp'}</a>`:''}</td></tr>`}).join('')}</tbody></table>`
  :'<p class="empty">Hire record-la customer name / phone pottaa inga varum.</p>';
}
function custOptions(){
 $('#custList').innerHTML=custGroups().filter(c=>c.name).slice(0,200).map(c=>`<option value="${esc(c.name)}">${esc(c.phone||'')}</option>`).join('');
}

/* ---------- bookings: website requests, calendar, upcoming ---------- */
let calM=today().slice(0,7),calD='';
const biz=()=>cfg.bizName||cfg.name||'Van hire';
const routeTxt=i=>`${i.from} ${i.round?'⇄':'→'} ${i.to}${i.round?' (return)':''}`;
function confirmMsg(i){
 const due=Math.max(0,num(i.amount)-num(i.advance));
 return [`Hi ${i.customer||''}! Your van booking is confirmed ✅`,`📅 ${['Today','Tomorrow'].includes(dayName(i.date))?dayName(i.date)+' · ':''}${new Date(i.date+'T00:00').toLocaleDateString('en-GB',{weekday:'short',day:'numeric',month:'short'})}${i.time?' · '+t12(i.time):''}`,
  `📍 ${routeTxt(i)}`,num(i.amount)?`💰 Price: ${rs(num(i.amount))}`:'',num(i.advance)?`Advance received: ${rs(num(i.advance))}\nBalance: ${rs(due)}`:'',
  `🚐 ${biz()}${cfg.plate?' · '+cfg.plate:''}`,cfg.phone?`📞 ${cfg.phone}`:''].filter(Boolean).join('\n');
}
function receiptMsg(i){
 const due=Math.max(0,num(i.amount)-num(i.advance));
 return [`🧾 *Receipt — ${biz()}*`,cfg.plate?`Van: ${cfg.plate}`:'',`Date: ${new Date(i.date+'T00:00').toLocaleDateString('en-GB',{day:'numeric',month:'short',year:'numeric'})}`,
  i.customer?`Customer: ${i.customer}`:'',`Trip: ${routeTxt(i)}`,num(i.km)?`Distance: ${num(i.km)} km`:'',`Amount: ${rs(num(i.amount))}`,
  num(i.advance)?`Advance paid: ${rs(num(i.advance))}`:'',i.paid===false?`*Balance due: ${rs(due)}*`:'*Paid in full ✅*','\nThank you for travelling with us! 🙏',cfg.phone?`📞 ${cfg.phone}`:''].filter(Boolean).join('\n');
}
function reminderMsg(i){
 const due=Math.max(0,num(i.amount)-num(i.advance));
 return `Hi ${i.customer||''}, gentle reminder from ${biz()} 🙏\nTrip on ${new Date(i.date+'T00:00').toLocaleDateString('en-GB',{day:'numeric',month:'short'})}: ${routeTxt(i)}\nBalance to pay: *${rs(due)}*\nThank you!`;
}
function reqReply(i){
 return `Hi ${i.customer&&i.customer!=='Customer'?i.customer:''}! Thank you for your booking request 🙏\n📅 ${new Date(i.date+'T00:00').toLocaleDateString('en-GB',{weekday:'short',day:'numeric',month:'short'})}${i.time?' · '+t12(i.time):''}\n📍 ${routeTxt(i)}\n${num(i.amount)?'Price: '+rs(num(i.amount))+'\n':''}The van is available ✅ Shall I confirm it for you?\n— ${biz()}`;
}
function bkCard(i){
 const req=i.status==='request',done=isDone(i),late=!done&&!req&&i.date<today(),due=Math.max(0,num(i.amount)-num(i.advance));
 const sub=[i.customer&&esc(i.customer),i.phone&&esc(i.phone),num(i.km)?num(i.km)+' km':'',!done&&num(i.advance)?'Advance '+rs(num(i.advance))+' · balance '+rs(due):''].filter(Boolean).join(' · ');
 const wa=i.phone?`<a class="bb wa" href="${esc(waUrl(i.phone,req?reqReply(i):done?receiptMsg(i):confirmMsg(i)))}" target="_blank" rel="noopener" data-noedit><svg class="svg"><use href="#i-chat"/></svg>WhatsApp</a><a class="bb" href="tel:${esc(String(i.phone).replace(/\s/g,''))}" data-noedit><svg class="svg"><use href="#i-call"/></svg>Call</a>`:'';
 const act=req?`<button type="button" class="bb ok" data-act="accept"><svg class="svg"><use href="#i-check"/></svg>Accept</button><button type="button" class="bb no" data-act="decline">Decline</button>`
  :done?'':`<button type="button" class="bb ok" data-act="done"><svg class="svg"><use href="#i-check"/></svg>Trip done</button>`;
 return `<div class="bk${req?' req':''}${done?' isdone':''}" data-bk="${esc(i.id)}" style="--c:${req?'var(--pm)':done?'var(--inc)':late?'var(--exp)':'var(--brand)'}" role="button" tabindex="0">
  <div class="bkw"><span class="bkd"><svg class="svg"><use href="#i-clock"/></svg>${esc(dayName(i.date))}${i.time?' · '+t12(i.time):''}${req?' · <em>New request</em>':done?' · <em>Done</em>':''}</span>${num(i.amount)?`<span class="bka">${rs(num(i.amount))}</span>`:''}</div>
  <b class="bkr">${esc(i.from)} ${i.round?'⇄':'→'} ${esc(i.to)}</b>${sub?`<small class="bks">${sub}</small>`:''}
  ${req&&i.note?`<small class="bkn">${esc(i.note)}</small>`:''}
  ${wa||act?`<div class="bkb">${wa}${act}</div>`:''}</div>`;
}
function upcoming(){
 const reqs=items.filter(i=>i.status==='request').length,late=items.filter(i=>i.status==='booked'&&i.date<today()).length;
 const up=items.filter(i=>i.status==='booked'&&i.date>=today()).sort(byDT);
 $('#upReq').innerHTML=(reqs?`<button class="alert reqal" type="button" data-go="bookings" style="--c:var(--pm)"><span class="aic"><svg class="svg"><use href="#i-inbox"/></svg></span><span><b>${reqs} new booking request${reqs>1?'s':''}</b> from your website — tap to see</span></button>`:'')
  +(late?`<button class="alert reqal" type="button" data-go="bookings" style="--c:var(--exp)"><span class="aic"><svg class="svg"><use href="#i-bell"/></svg></span><span><b>${late} past booking${late>1?'s':''}</b> — tap "Trip done" so ${late>1?'they count':'it counts'} in profit</span></button>`:'');
 $('#upList').innerHTML=up.length?up.slice(0,3).map(bkCard).join('')+(up.length>3?`<button class="link more" type="button" data-go="bookings">+ ${up.length-3} more bookings</button>`:'')
  :'<p class="empty" style="padding:10px 4px">No upcoming bookings. Advance booking vandhaa <b>Add booking</b> tap pannunga.</p>';
}
function bookings(){
 const reqs=items.filter(i=>i.status==='request').sort(byDT),late=items.filter(i=>i.status==='booked'&&i.date<today()).sort(byDT);
 $('#reqBox').hidden=!reqs.length;$('#reqList').innerHTML=reqs.map(bkCard).join('');
 $('#lateBox').hidden=!late.length;$('#lateList').innerHTML=late.map(bkCard).join('');
 calendar();
 let list,title;
 const near=k=>['Today','Tomorrow'].includes(dayName(k));
 if(calD){list=items.filter(i=>i.type==='trip'&&i.hire!=='Family'&&i.date===calD).sort(byDT);
  title=near(calD)?dayName(calD)+' · '+new Date(calD+'T00:00').toLocaleDateString('en-GB',{day:'numeric',month:'short'}):fmtDay(calD)}
 else{list=items.filter(i=>i.status==='booked'&&i.date>=today()).sort(byDT);title='Upcoming bookings'}
 $('#dayTitle').innerHTML=`<svg class="svg hic"><use href="#i-cal"/></svg>${esc(title)}`;$('#dayAll').hidden=!calD;
 $('#dayList').innerHTML=list.length?list.map(bkCard).join(''):`<p class="empty">${calD?'Indha naalukku booking illai — van free ✅':'No upcoming bookings yet.'}</p>`;
 $('#addBkLbl').textContent=calD&&calD>=today()?'Add booking for '+(near(calD)?dayName(calD).toLowerCase():new Date(calD+'T00:00').toLocaleDateString('en-GB',{day:'numeric',month:'short'})):'Add booking';
}
function calendar(){
 const [y,m]=calM.split('-').map(Number),first=new Date(y,m-1,1),days=new Date(y,m,0).getDate(),lead=(first.getDay()+6)%7,t=today();
 $('#calTitle').textContent=first.toLocaleString('en',{month:'long',year:'numeric'});
 const by={};items.filter(i=>i.type==='trip'&&i.hire!=='Family'&&i.date.startsWith(calM)).forEach(i=>(by[i.date]=by[i.date]||[]).push(i));
 let h=['Mon','Tue','Wed','Thu','Fri','Sat','Sun'].map(d=>`<span class="cw">${d}</span>`).join('')+'<span></span>'.repeat(lead);
 for(let d=1;d<=days;d++){const k=calM+'-'+String(d).padStart(2,'0'),l=by[k]||[];
  const dots=['booked','done','request'].map(s=>l.some(i=>(i.status||'done')===s)?`<i class="d-${s}"></i>`:'').join('');
  const bk=l.filter(i=>i.status==='booked').length;
  h+=`<button type="button" class="cd${k===t?' tdy':''}${k===calD?' sel':''}${k<t?' past':''}${bk?' busy':''}" data-day="${k}" aria-label="${esc(fmtDay(k))}${l.length?', '+l.length+' trips':''}"><span>${d}</span><em>${dots}</em></button>`}
 $('#cal').innerHTML=h;
}
$('#cal').addEventListener('click',e=>{const b=e.target.closest('[data-day]');if(!b)return;calD=calD===b.dataset.day?'':b.dataset.day;bookings();
 if(calD&&innerWidth<900)$('#dayList').scrollIntoView({behavior:'smooth',block:'nearest'})});
$('#calPrev').addEventListener('click',()=>{const [y,m]=calM.split('-').map(Number);calM=iso(new Date(y,m-2,1)).slice(0,7);bookings()});
$('#calNext').addEventListener('click',()=>{const [y,m]=calM.split('-').map(Number);calM=iso(new Date(y,m,1)).slice(0,7);bookings()});
$('#dayAll').addEventListener('click',()=>{calD='';bookings()});
document.addEventListener('click',e=>{if(e.target.closest('[data-addbk]'))openSheet('Normal',null,{st:'booked',date:view==='bookings'&&calD&&calD>=today()?calD:''})});
let decSure=null;
async function bkClick(e){
 const card=e.target.closest('[data-bk]');if(!card||e.target.closest('[data-noedit]'))return;
 const i=items.find(x=>x.id===card.dataset.bk);if(!i)return;
 const a=e.target.closest('[data-act]');
 if(!a){openSheet(kindOf(i),i);return}
 if(a.dataset.act==='done'){openSheet('Normal',i,{st:'done'});return}
 if(a.dataset.act==='accept'){a.disabled=true;try{await store.put({...i,status:'booked',paid:true});toast(i.phone?'Accepted — WhatsApp tap panni customer-ku confirm pannunga':'Accepted — booking calendar-la irukku')}catch(x){a.disabled=false;toast(x.message)}return}
 if(a.dataset.act==='decline'){
  if(decSure!==i.id){decSure=i.id;a.textContent='Tap again';a.classList.add('sure');setTimeout(()=>{if(decSure===i.id)decSure=null;if(a.isConnected){a.textContent='Decline';a.classList.remove('sure')}},3500);return}
  decSure=null;try{await store.del(i.id);toast('Request removed')}catch(x){toast(x.message)}}
}
document.addEventListener('click',bkClick);
document.addEventListener('keydown',e=>{if(e.key==='Enter'&&e.target.matches&&e.target.matches('[data-bk]'))bkClick(e)});
$('#printBtn').addEventListener('click',()=>window.print());

/* ---------- settings ---------- */
const sf=$('#setForm');
const bf=$('#bizForm'),BIZ=['bizName','area','phone','vanModel','seats','features','reviews'];
const SET_TXT=['name','plate','renew','insRenew','emiRenew'],SET_NUM=['target','svcEvery','lastSvc','good','fuelPrice','oilEvery','lastOil'];
function settings(){for(const k of[...SET_TXT,...SET_NUM])if(document.activeElement!==sf[k])sf[k].value=cfg[k]??'';
 for(const k of BIZ)if(document.activeElement!==bf[k])bf[k].value=cfg[k]??''}
bf.addEventListener('submit',async e=>{e.preventDefault();const n={};for(const k of BIZ)n[k]=bf[k].value.trim();
 try{await store.put({...cfg,...n,id:'settings',type:'settings'});toast('Customer page saved')}catch(x){toast('Could not save')}});
sf.addEventListener('submit',async e=>{e.preventDefault();const n={};for(const k of SET_TXT)n[k]=sf[k].value.trim();for(const k of SET_NUM)n[k]=num(sf[k].value);
 try{await store.put({...cfg,...n,id:'settings',type:'settings'});toast('Settings saved')}catch(x){toast('Could not save')}});
$('#oilNow').addEventListener('click',async()=>{const o=odoNow();if(!o){toast('Add a trip with odometer first');return}await store.put({...cfg,lastOil:o,id:'settings',type:'settings'}).catch(()=>{});toast('Oil change noted at '+o.toLocaleString()+' km')});
$('#svcNow').addEventListener('click',async()=>{const o=odoNow();if(!o){toast('Add a trip with odometer first');return}await store.put({...cfg,lastSvc:o,id:'settings',type:'settings'}).catch(()=>{});toast('Service noted at '+o.toLocaleString()+' km')});
let sure=0;
$('#bkRestore').addEventListener('click',async e=>{
 const f=$('#bkFile').files[0];if(!f){toast('Choose a backup file first');return}
 let d;try{d=JSON.parse(await f.text()).data}catch(x){}
 if(!Array.isArray(d)){toast('That file is not a Van Manager backup');return}
 const n=d.filter(x=>x&&x.type!=='settings').length;
 if(!sure){sure=1;e.target.textContent='Tap again to add '+n+' records';e.target.classList.add('sure');setTimeout(()=>{sure=0;e.target.textContent='Restore';e.target.classList.remove('sure')},4000);return}
 sure=0;e.target.textContent='Restore';e.target.classList.remove('sure');
 try{const j=await api('import',{data:d});await store.load();$('#bkFile').value='';toast(j.count+' records restored')}catch(x){toast(x.message)}
});
$('#pwForm').addEventListener('submit',async e=>{e.preventDefault();const f=e.target;
 try{await api('password',{current:f.current.value,new:f.new.value});f.reset();toast('Password changed')}catch(x){toast(x.message)}});

/* ---------- sheet (add / edit) ---------- */
const ov=$('#ov'),F=$('#f');let cur=null,kind='Normal',delSure=0,rt=false,st='done';
const isBk=()=>kind==='Normal'&&st!=='done';
const paidNow=()=>{const b=$('#paidTog [data-p="1"]');return b?b.getAttribute('aria-pressed')==='true':true};
const fld=(n,l,a='',cls='')=>`<label class="${cls}">${l}<input name="${n}" ${a}></label>`;
function buildForm(i){
 const isTrip=['Normal','PickMe','Family'].includes(kind),K=KIND[kind],bk=isBk(),req=!!(i&&i.status==='request');
 $('#shTitle').textContent=req?'Booking request':(i?'Edit ':'Add ')+(bk?'booking':K.t.toLowerCase());
 $('#shIc').innerHTML=`<span class="logo" style="background:${bk?'var(--brand)':K.c};width:40px;height:40px;border-radius:12px"><svg class="svg"><use href="#${bk?'i-cal':K.i}"/></svg></span>`;
 $('#shSeg').hidden=!isTrip||!!(i&&i.status&&i.status!=='done');$$('#shSeg button').forEach(b=>b.setAttribute('aria-pressed',b.dataset.k===kind));
 const o=odoNow();let h='';
 if(kind==='Normal')h+=`<label class="full">Status<div class="tog" id="stTog"><button type="button" data-s="done"><svg class="svg"><use href="#i-check"/></svg>Trip done</button><button type="button" data-s="booked"><svg class="svg"><use href="#i-cal"/></svg>Booking (upcoming)</button></div></label>`;
 h+=fld('date','Date',`type="date" required`);
 if(isTrip){
  if(bk)h+=fld('time','Pickup time','type="time"');
  h+=fld('customer',kind==='Family'?'Purpose':'Customer',`placeholder="${kind==='Family'?'e.g. Temple visit':'e.g. Kumar – wedding'}"`+(kind==='Normal'?' list="custList"':''));
  if(kind==='Normal')h+=fld('phone','Customer phone','type="tel" inputmode="tel" maxlength="20" placeholder="07X XXX XXXX"');
  h+=fld('from','From','required placeholder="Trincomalee"')+fld('to','To','required placeholder="Kandy"');
  h+=`<label class="full">Trip<div class="tog" id="rtTog"><button type="button" data-r="0"><svg class="svg"><use href="#i-arrow"/></svg>One way</button><button type="button" data-r="1"><svg class="svg"><use href="#i-swap"/></svg>Return</button></div></label>`;
  if(!bk)h+=fld('startKm','Start odometer','type="number" inputmode="numeric" min="0" step="1"'+(o?` placeholder="${o}"`:''))+fld('endKm','End odometer','type="number" inputmode="numeric" min="0" step="1"');
  h+=fld('km','<span id="kmLbl">Distance (km)</span>','type="number" inputmode="decimal" min="0" step="0.1"'+(bk?' placeholder="approx"':' required'));
  if(kind!=='Family'){h+=fld('amount',bk?'Agreed price (Rs)':'Amount (Rs)','type="number" inputmode="decimal" min="0" step="1"'+(bk?'':' required'));
   if(kind==='Normal'&&(bk||num(i&&i.advance)))h+=fld('advance','Advance received (Rs)','type="number" inputmode="decimal" min="0" step="1" placeholder="0"');
   if(kind==='PickMe'&&i&&num(i.commission))h+=fld('commission','Commission deducted (old record)','type="number" inputmode="decimal" min="0" step="1"');
   if(!bk)h+=`<label class="full">Payment<div class="tog" id="paidTog"><button type="button" data-p="1">Received</button><button type="button" data-p="0">Pending</button></div></label>`}
  else h+=fld('cost','Other costs (Rs)','type="number" inputmode="decimal" min="0" step="1" placeholder="Toll, parking"');
  if(req&&i.note)h+=`<div class="hint reqnote"><span><b>Customer sent:</b> ${esc(i.note)}</span></div>`;
  h+=`<div class="hint" id="hint"></div>`;
 }else if(kind==='fuel'){
  h+=fld('amount','Amount paid (Rs)','type="number" inputmode="decimal" min="0" step="1" required')+fld('price','Price per litre (Rs)','type="number" inputmode="decimal" min="0" step="0.01" required placeholder="e.g. 299"');
  h+=fld('litres','Litres (auto)','type="number" readonly tabindex="-1" style="opacity:.75"');
  h+=fld('odo','Odometer (km)','type="number" inputmode="numeric" min="0" step="1"'+(o?` placeholder="${o}"`:''))+fld('note','Station','placeholder="e.g. Lanka IOC"');
  h+=`<div class="hint" id="hint"></div>`;
 }else{
  h+=`<label>Type<select name="cat" required>${EXP_CATS.map(c=>`<option>${esc(c)}</option>`).join('')}</select></label>`;
  h+=fld('amount','Amount (Rs)','type="number" inputmode="decimal" min="0" step="1" required')+fld('odo','Odometer (km)','type="number" inputmode="numeric" min="0" step="1"')+fld('note','Note','placeholder="e.g. Brake pads"');
 }
 h+=`<div class="btns full">${i?`<button type="button" class="btn del" id="del">${req?'Decline':'Delete'}</button>`:''}<button class="btn" type="submit">${req?'Accept booking':i?'Save changes':bk?'Save booking':'Save'}</button></div>`;
 if(kind==='Normal')h+=`<div class="btns full shbtn"><button type="button" class="btn ghost" id="shareBtn"><svg class="svg"><use href="#i-chat"/></svg><span id="shareLbl">Send</span></button></div>`;
 F.innerHTML=h;
 const v=i||{};F.date.value=v.date||today();
 for(const k of['time','customer','phone','from','to','startKm','endKm','km','amount','advance','commission','cost','litres','odo','note','cat'])if(F[k]&&v[k]!=null&&v[k]!==''&&!(k==='advance'&&!num(v[k])))F[k].value=v[k];
 if(isTrip&&F.startKm&&!F.startKm.value&&o&&(!i||!isDone(i)))F.startKm.value=o;
 if(!i&&kind==='fuel'&&o)F.odo.value=o;
 if(kind==='fuel'){const p=num(v.price)||(num(v.litres)&&num(v.amount)?num(v.amount)/num(v.litres):0)||lastPrice();if(p)F.price.value=Math.round(p*100)/100;calcLit()}
 if(F.commission&&!i)F.commission.dataset.auto='1';
 $$('#stTog button').forEach(b=>b.setAttribute('aria-pressed',b.dataset.s===(bk?'booked':'done')));
 setPaid(v.paid!==false||(i&&!isDone(i)));setRT(rt);hint();
}
/* rebuild the form (status / kind change) and keep what was typed */
function rebuild(){const keep={};for(const el of F.elements)if(el.name)keep[el.name]=el.value;const p=paidNow();buildForm(cur);
 for(const k in keep)if(F[k]&&keep[k]!=='')F[k].value=keep[k];setPaid(p);setRT(rt);hint()}
/* the trip as typed in the form right now (for WhatsApp messages) */
function formTrip(){const g=k=>F[k]?F[k].value.trim():'';
 return {date:g('date')||today(),time:g('time')||(cur&&cur.time)||'',customer:g('customer'),phone:g('phone'),from:g('from'),to:g('to'),round:rt,km:num(g('km')),amount:num(g('amount')),
  advance:F.advance?num(g('advance')):0,paid:isBk()?true:paidNow()}}
function shareMsg(){const i=formTrip();return isBk()?confirmMsg(i):i.paid?receiptMsg(i):reminderMsg(i)}
function calcLit(){const a=num(F.amount.value),p=num(F.price.value);F.litres.value=a&&p?(Math.round(a/p*100)/100):''}
function lastPrice(){if(num(cfg.fuelPrice))return num(cfg.fuelPrice);const f=items.filter(i=>kindOf(i)==='fuel'&&num(i.price)).sort(sorter)[0];return f?num(f.price):0}
function setRT(r){rt=r;$$('#rtTog button').forEach(b=>b.setAttribute('aria-pressed',(b.dataset.r==='1')===r));const l=$('#kmLbl');if(l)l.textContent=r?'Total km (both ways)':'Distance (km)'}
const hasOdo=()=>F.startKm&&F.startKm.value&&F.endKm.value;
function setPaid(p){$$('#paidTog button').forEach(b=>b.setAttribute('aria-pressed',(b.dataset.p==='1')===p))}
function hint(){
 const h=$('#hint');if(!h)return;
 if(kind==='fuel'){const l=num(F.litres.value);h.innerHTML=l?`<span>You got <b>${l.toFixed(2)} litres</b></span><span>Price is remembered for next time</span>`:'<span>Enter the amount and today\'s price per litre — litres are worked out for you.</span>';return}
 if(kind==='Family'&&!(F.startKm.value&&F.endKm.value&&num(F.endKm.value)<num(F.startKm.value))){h.innerHTML='<span>Not counted as income. Petrol for these km is worked out from your fuel fill-ups and kept out of business profit.</span>';return}
 const sl=$('#shareLbl');if(sl){const t=formTrip();sl.textContent=(isBk()?'Send booking confirmation':t.paid?'Send receipt':'Send payment reminder')+(t.phone?' on WhatsApp':' (copy)')}
 const bad=F.startKm&&F.startKm.value&&F.endKm.value&&num(F.endKm.value)<num(F.startKm.value);
 if(bad){h.innerHTML='<span class="neg"><b>End odometer is lower than start</b> — please check the readings.</span>';return}
 if(isBk()){const a=num(F.amount.value),ad=num(F.advance&&F.advance.value),clash=items.filter(x=>x.status==='booked'&&x.date===F.date.value&&x.id!==(cur&&cur.id));
  h.innerHTML=`<span>Balance to collect <b>${rs(Math.max(0,a-ad))}</b></span>`+(clash.length?`<span class="neg"><b>Same day already booked:</b> ${clash.map(x=>esc((x.time?t12(x.time)+' ':'')+(x.customer||'')+' → '+x.to)).join(', ')}</span>`:F.date.value?'<span class="pos">Van free that day ✓</span>':'');return}
 const a=num(F.amount?.value),c=F.commission?num(F.commission.value):0,k=num(F.km.value),n=a-c,ad=F.advance?num(F.advance.value):0;
 h.innerHTML=`<span>You keep <b>${rs(n)}</b></span><span>Per km <b>${k?rs(n/k):'–'}</b></span>`+(ad&&!paidNow()?`<span>Balance due <b>${rs(Math.max(0,a-ad))}</b></span>`:'');
}
F.addEventListener('input',e=>{
 const n=e.target.name;
 if(n==='date'&&kind==='Normal'&&!cur&&st==='done'&&F.date.value>today()){st='booked';rebuild();toast('Varum naal — booking-aa save aagum');return}
 if(n==='customer'&&F.phone&&!F.phone.value){const c=custGroups().find(c=>c.name===F.customer.value.trim()&&c.phone);if(c)F.phone.value=c.phone}
 if((n==='startKm'||n==='endKm')&&F.startKm&&F.startKm.value&&F.endKm.value){const d=num(F.endKm.value)-num(F.startKm.value);if(d>=0)F.km.value=d}
 if(n==='amount'&&F.commission&&F.commission.dataset.auto)F.commission.value=Math.round(num(F.amount.value)*num(cfg.pmPct)/100)||'';
 if(n==='commission')delete F.commission.dataset.auto;
 if(kind==='fuel'&&(n==='amount'||n==='price'))calcLit();
 hint();
});
F.addEventListener('click',async e=>{
 const p=e.target.closest('#paidTog button');if(p){setPaid(p.dataset.p==='1');hint()}
 const sb=e.target.closest('#stTog button');if(sb){if(sb.dataset.s!==st){st=sb.dataset.s;rebuild()}return}
 if(e.target.closest('#shareBtn')){const t=formTrip();if(!t.from||!t.to){toast('From / To mudhalla podunga');return}
  t.phone?window.open(waUrl(t.phone,shareMsg()),'_blank','noopener'):copy(shareMsg(),'Copied — WhatsApp-la paste pannunga');return}
 const r=e.target.closest('#rtTog button');if(r){const nr=r.dataset.r==='1';
  if(nr!==rt&&!hasOdo()&&num(F.km.value)){F.km.value=Math.round((nr?num(F.km.value)*2:num(F.km.value)/2)*10)/10;toast(nr?'Distance doubled for the return trip':'Distance halved for one way')}
  setRT(nr);hint()}
 if(e.target.id==='del'){
  if(!delSure){delSure=1;e.target.textContent='Tap again to delete';e.target.classList.add('sure');setTimeout(()=>{delSure=0;if(e.target.isConnected){e.target.textContent='Delete';e.target.classList.remove('sure')}},3500);return}
  delSure=0;const id=cur.id;closeSheet();try{await store.del(id);toast('Deleted')}catch(x){toast(x.message)}
 }
});
F.addEventListener('submit',async e=>{
 e.preventDefault();const isTrip=['Normal','PickMe','Family'].includes(kind);
 let it={id:cur?.id||'',ts:cur?.ts||Date.now(),date:F.date.value};
 if(isTrip)Object.assign(it,{type:'trip',hire:kind,status:kind==='Normal'?st:'done',time:F.time?F.time.value:(cur&&cur.time)||'',customer:F.customer.value.trim(),phone:F.phone?F.phone.value.trim():'',
  from:F.from.value.trim(),to:F.to.value.trim(),round:rt,startKm:F.startKm?num(F.startKm.value)||null:null,endKm:F.endKm?num(F.endKm.value)||null:null,km:num(F.km.value),
  amount:kind==='Family'?0:num(F.amount.value),advance:F.advance?num(F.advance.value):0,commission:kind==='PickMe'&&F.commission?num(F.commission.value):0,cost:kind==='Family'?num(F.cost.value):0,
  paid:kind==='Family'||isBk()?true:paidNow(),note:(cur&&cur.note)||''});
 else Object.assign(it,{type:'exp',cat:kind==='fuel'?'Petrol / Diesel':F.cat.value,amount:num(F.amount.value),litres:kind==='fuel'?num(F.litres.value):0,price:kind==='fuel'?num(F.price.value):0,odo:num(F.odo.value)||null,note:F.note.value.trim()});
 const was=!!cur,wasSt=cur&&cur.status,nowSt=it.status;closeSheet();
 if(kind==='fuel'&&it.price&&it.price!==num(cfg.fuelPrice))store.put({...cfg,fuelPrice:it.price,id:'settings',type:'settings'}).catch(()=>{});
 try{await store.put(it);toast(nowSt==='booked'?(wasSt==='request'?'Booking accepted ✓':was?'Booking saved':'Booking saved — calendar-la irukku'):wasSt&&wasSt!=='done'&&nowSt==='done'?'Trip done ✓ — profit-la serndhuduchu':was?'Changes saved':'Saved')}catch(x){toast(x.message||'Could not save — try again')}
});
function openSheet(k,i,o={}){cur=i||null;kind=k;delSure=0;rt=!!(i&&i.round);
 st=o.st||(i?(isDone(i)?'done':'booked'):'done');custOptions();buildForm(i);if(o.date&&!i){F.date.value=o.date;hint()}ov.classList.add('open');setTimeout(()=>{const f=i?null:(F.from||F.amount);f&&f.focus({preventScroll:true})},60)}
function closeSheet(){ov.classList.remove('open');cur=null}
$('#shX').addEventListener('click',closeSheet);
ov.addEventListener('click',e=>{if(e.target===ov)closeSheet()});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&ov.classList.contains('open'))closeSheet()});
$('#shSeg').addEventListener('click',e=>{const b=e.target.closest('[data-k]');if(!b)return;
 kind=b.dataset.k;if(kind!=='Normal')st='done';rebuild()});
$('#qa').addEventListener('click',e=>{const b=e.target.closest('[data-k]');if(b)openSheet(b.dataset.k)});
$('.hadd').addEventListener('click',()=>openSheet('Normal'));

/* ---------- fare calculator ----------
   The calculator itself is assets/fare.js — the same one customers use, so the price
   and the form are exactly the same. Only this owner part adds your running cost,
   profit and bargain limit. Those rates come from the server after sign-in (appjs.php). */
const RATE=window.VM_RATE;
const fuelP=()=>num(cfg.fuelPrice)||RATE.basePetrol;
const adj=kmL=>(fuelP()-RATE.basePetrol)/kmL;                 // extra Rs per km when petrol moves
const r5=n=>Math.max(0,Math.round(n/5)*5);                      // keep rates in clean Rs 5 steps
const up100=n=>Math.ceil(n/100)*100;                           // quote rounded up to Rs 100
/* Customer prices — same maths as customer_rates() in shared.php, but uses the fuel price
   saved in Settings right now (no page reload needed after you change it). */
function custRates(){
 const C=RATE.city,D=RATE.day,L=RATE.long,cityKm=r5(C.perKm+adj(RATE.cityKmL)),lk=kmL=>r5(kmL+adj(RATE.longKmL));
 return {city:{min:C.min,minKm:C.minKm,perKm:cityKm,freeWait:C.freeWait,waitHr:C.waitHr,returnKm:r5(C.returnKm+adj(RATE.cityKmL))},
  day:{price:D.price,hrs:D.hrs,km:D.km,perKm:cityKm,extraHr:D.extraHr},
  long:{day:L.day,perKm:lk(L.perKm),minKmDay:L.minKmDay,returnKm:lk(L.returnKm),batta:L.batta}};
}
/* Your side of a quote: running cost, profit and the lowest price you can accept */
function ownerSide(q){
 const cCost=RATE.runCost+fuelP()/RATE.cityKmL,lCost=RATE.runCost+fuelP()/RATE.longKmL,i=q.inp;
 let cost=0,floor=0,drive=q.km;
 if(q.type==='city'){const C=RATE.city,w=Math.max(0,num(i.wait)-C.freeWait);
  drive=q.round?q.km:q.km*2;cost=drive*cCost;   // one-way: van comes back empty, so count that petrol too
  const fl=k=>Math.max(C.min*.8,k*r5(C.floorKm+adj(RATE.cityKmL)));
  floor=(q.round?fl(q.km):Math.min(fl(q.km)+q.km*cCost,fl(q.km*2)))+w*C.waitHr}   // one-way: + empty return, never above the return floor
 if(q.type==='day'){cost=q.km*cCost;floor=q.raw*.9}
 if(q.type==='long'){const G=RATE.long,hire=q.km;drive=q.round?hire:hire*2;cost=drive*lCost;
  floor=i.days*G.floorDay+Math.max(hire,G.minKmDay*i.days)*r5(G.floorKm+adj(RATE.longKmL))+(q.round?0:hire*lCost)+i.nights*G.batta}
 floor=up100(floor);
 return {cost,floor,drive,profit:q.total-cost,fProfit:floor-cost};
}
let fQuote=null,fare=()=>{};
function fareMine(q){
 fQuote=q;const box=$('#fMine');if(!box)return;
 if(!q){box.innerHTML='<p class="empty" style="padding:10px 4px">Pickup, destination thervu pannunga — unga cost, laabam, bargain limit inga varum.</p>';$('#fNote').innerHTML=fNote();return}
 const o=ownerSide(q),m=q.total?Math.round(o.profit/q.total*100):0,room=q.total-o.floor;
 const pos=q.total>o.floor?Math.round((o.floor-o.cost)/(q.total-o.cost)*100):100;
 box.innerHTML=`<div class="mine3">
   <div style="--c:var(--exp)"><span class="iic"><svg class="svg"><use href="#i-fuel"/></svg></span><small>Unga cost (approx)</small><b>${rs(o.cost)}</b><em>${Math.round(o.drive)} km odum</em></div>
   <div style="--c:var(--inc)"><span class="iic"><svg class="svg"><use href="#i-up"/></svg></span><small>Laabam</small><b class="${o.profit<0?'neg':'pos'}">${rs(o.profit)}</b><em>${m}% margin</em></div>
   <div style="--c:var(--pm)"><span class="iic"><svg class="svg"><use href="#i-tag"/></svg></span><small>Bargain limit</small><b>${rs(o.floor)}</b><em>${room>0?rs(room)+' kuraikkalaam':'kuraikka mudiyaathu'}</em></div>
  </div>
  <div class="brange" aria-hidden="true"><div class="bbar"><i class="bz" style="width:${Math.max(0,Math.min(100,pos))}%"></i><span class="bm" style="left:${Math.max(0,Math.min(100,pos))}%"></span></div>
   <div class="blbl"><span>Cost ${rs(o.cost)}</span><span>Limit ${rs(o.floor)}</span><span>Quote ${rs(q.total)}</span></div></div>
  <p class="bhint">Customer bargain pannina <b>${rs(o.floor)}</b>-kku keela pogaatheenga — athukku keela ponaa laabam kuraiyum / loss. Limit-la vitta laabam <b class="${o.fProfit<0?'neg':'pos'}">${rs(o.fProfit)}</b>.</p>`;
 $('#fNote').innerHTML=fNote(q);
}
function fNote(q){
 const f=q&&q.from&&q.to,pl=n=>{const p=F_&&F_.place(n);return p?p.lat+','+p.lon:(n==='from'?q.from:q.to)+', Sri Lanka'};
 const g=f?'https://www.google.com/maps/dir/?api=1&travelmode=driving&origin='+encodeURIComponent(pl('from'))+'&destination='+encodeURIComponent(pl('to')):'';
 return `<div class="fnote">Petrol <b>Rs ${fuelP()}</b>/L vachu calculate pannirukku${num(cfg.fuelPrice)?'':' (Settings-la fuel price podala, default use pannuthu)'}.</div>`
  +(g?`<a class="btn ghost gmap" target="_blank" rel="noopener" href="${esc(g)}"><svg class="svg"><use href="#i-map"/></svg> Google Maps-la route paarunga</a>`:'');
}
let F_=null;
function startFare(){
 F_=VMFare({rates:custRates,toast,onQuote:fareMine});
 fare=()=>F_.refresh();
}
startFare();

$('#fCopy').addEventListener('click',()=>{if(!fQuote){toast('Mudhalla pickup, destination thervu pannunga');return}
 const q=fQuote,route=q.from||q.to?`${q.from||'?'} ${q.round?'⇄':'→'} ${q.to||'?'}\n`:'',when=[q.date,q.time].filter(Boolean).join(' · ');
 copy(`🚐 ${cfg.name||'Van'} hire quote\n${route}${when?'📅 '+when+'\n':''}${q.lines.map(([t,a])=>`• ${t}: ${rs(a)}`).join('\n')}\n\nமொத்தம் / Total: *${rs(q.total)}*\n(AC van · driver + fuel included${q.type==='long'?' · toll & parking extra':''})`,'Quote copied — WhatsApp-la paste pannunga')});
$('#fBook').addEventListener('click',()=>{if(!fQuote){toast('Mudhalla pickup, destination thervu pannunga');return}
 const q=fQuote,o=ownerSide(q),past=q.date&&q.date<today();openSheet('Normal',null,{st:past?'done':'booked'});setRT(q.round);if(q.from)F.from.value=q.from;if(q.to)F.to.value=q.to;
 if(q.date&&F.date)F.date.value=q.date;if(q.time&&F.time)F.time.value=q.time;F.km.value=Math.round(o.drive);F.amount.value=q.total;hint()});

/* ---------- nav / misc ---------- */
function go(v){view=v;$$('#nav button').forEach(b=>b.dataset.v===v?b.setAttribute('aria-current','page'):b.removeAttribute('aria-current'));
 ['home','bookings','fare','records','reports','settings'].forEach(x=>$('#v-'+x).hidden=x!==v);$('#chips').hidden=['settings','fare','bookings'].includes(v);document.title=(v==='home'?'':v[0].toUpperCase()+v.slice(1)+' · ')+'Van Manager';render();window.scrollTo({top:0})}
$('#nav').addEventListener('click',e=>{const b=e.target.closest('[data-v]');if(b)go(b.dataset.v)});
let tt;function toast(m){const t=$('#toast');t.textContent=m;t.classList.add('on');clearTimeout(tt);tt=setTimeout(()=>t.classList.remove('on'),2200)}
async function copy(txt,msg){try{await navigator.clipboard.writeText(txt);toast(msg)}catch(e){toast('Copy blocked by the browser')}}
render();
}

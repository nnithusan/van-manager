/* Van hire — public customer page.
   Shows only the customer price. Rates arrive from the server already
   adjusted for fuel; no running cost, profit or bargain limit is ever sent here. */
{
const $=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)];
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const rs=n=>'Rs '+Math.round(Math.abs(n)).toLocaleString('en-LK');
const today=()=>{const d=new Date();return new Date(d-d.getTimezoneOffset()*6e4).toISOString().slice(0,10)};
const S=window.VM_SITE,R=S.rates,CSRF=($('meta[name=csrf]')||{}).content||'';
const store={get:k=>{try{return localStorage.getItem(k)}catch(e){return null}},set:(k,v)=>{try{localStorage.setItem(k,v)}catch(e){}}};
let tt;function toast(m){const t=$('#toast');t.textContent=m;t.classList.add('on');clearTimeout(tt);tt=setTimeout(()=>t.classList.remove('on'),2600)}

/* ---------- language: English / Tamil / Sinhala ---------- */
const DICT=window.VM_LANG||{};
let lang=store.get('vmLang')||(/^ta/i.test(navigator.language)?'ta':/^si/i.test(navigator.language)?'si':'en');
if(!DICT[lang])lang='en';
const T=k=>(lang!=='en'&&DICT[lang]&&DICT[lang][k])||k;
const fill=(k,v)=>T(k).replace(/\{(\w+)\}/g,(_,x)=>v&&v[x]!=null?esc(v[x]):'');
const FONT={ta:'Noto+Sans+Tamil',si:'Noto+Sans+Sinhala'};
function setLang(l){
 lang=DICT[l]||l==='en'?l:'en';store.set('vmLang',lang);
 document.documentElement.lang=lang;document.body.dataset.lang=lang;
 if(FONT[lang]&&!$('#font-'+lang)){const k=document.createElement('link');k.id='font-'+lang;k.rel='stylesheet';k.href=`https://fonts.googleapis.com/css2?family=${FONT[lang]}:wght@400;600;700&display=swap`;document.head.appendChild(k)}
 $$('[data-tr]').forEach(el=>{let v=null;try{v=el.dataset.trv?JSON.parse(el.dataset.trv):null}catch(e){}el.innerHTML=fill(el.dataset.tr,v)});
 $$('#lang [data-lang]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.lang===lang));
 if(F){F.relabel();mbFare(F.quote)}
 document.dispatchEvent(new Event('vm:lang'));
}
$('#lang')?.addEventListener('click',e=>{const b=e.target.closest('[data-lang]');if(b&&b.dataset.lang!==lang)setLang(b.dataset.lang)});

/* ---------- photo gallery dots ---------- */
const gal=$('#gallery');
if(gal&&$('#gdots')){
 const dots=$$('#gdots button'),n=dots.length,cur=()=>Math.round(gal.scrollLeft/gal.clientWidth);
 const go=i=>gal.scrollTo({left:((i%n+n)%n)*gal.clientWidth,behavior:'smooth'});
 gal.addEventListener('scroll',()=>{const i=cur();dots.forEach((d,k)=>d.classList.toggle('on',k===i))},{passive:true});
 dots.forEach((d,k)=>d.addEventListener('click',()=>go(k)));
 $$('[data-g]').forEach(b=>b.addEventListener('click',()=>go(cur()+ +b.dataset.g)));
}

/* ---------- fare calculator (shared with the owner app: assets/fare.js) ---------- */
let F=null;
function mbFare(q){const mb=$('#mbTotal');if(!mb)return;if(q){mb.removeAttribute('data-tr');mb.textContent=rs(q.total)}else{mb.dataset.tr='Get a price';mb.textContent=T('Get a price')}}
F=VMFare({rates:()=>R,toast,t:T,onQuote:mbFare});
window.VMSite={F,T,toast,esc,rs};   // used by the trip helper (planner.js)
if(lang!=='en')setLang(lang);

/* ---------- popular trips: fill the calculator in one tap ---------- */
$$('[data-pop]').forEach(b=>b.addEventListener('click',()=>{
 const p=S.popular[+b.dataset.pop];if(!p)return;
 if(F.type!==p.type)F.setType(p.type);
 F.setRound(!!p.round);
 const home=S.home;
 F.setPlace('to',{name:p.name,lat:p.lat,lon:p.lon,area:'',label:p.name});
 // pickup: keep the customer's own; otherwise start from town (they can change it)
 if(!F.place('from')&&!F.form.from.value.trim())F.setPlace('from',{name:home.name,lat:home.lat,lon:home.lon,area:'',label:home.name,rough:true});
 if(F.place('from'))toast(T('Finding the road distance…'));
 $('#fare').scrollIntoView({block:'start'});
}));

/* ---------- booking: name + phone, saved for the owner, then WhatsApp ---------- */
const ov=$('#bkOv'),bf=$('#bkF');
function tripText(){
 const ff=F.form,q=F.quote,fType=F.type,fRound=F.round;
 const kind=fType==='city'?'Town ride · '+(fRound?'Return':'One-way'):fType==='day'?'Full day':'Long trip · '+(fRound?'Return':'One-way drop');
 const extra=[];
 if(fType==='day'&&ff.hrs)extra.push(`Hours: ${ff.hrs.value}`);
 if(fType==='long'&&ff.days)extra.push(`Days: ${ff.days.value} · Nights: ${ff.nights.value}`);
 if(fType==='city'&&ff.wait&&+ff.wait.value)extra.push(`Waiting: ${ff.wait.value} hr`);
 const rt=q&&q.route;   // places to visit, from the trip helper
 if(rt&&rt.via&&rt.via.length)extra.push(`Also visiting: ${rt.via.join(', ')}`);
 if(rt&&rt.extra)extra.push(`Includes about ${rt.extra} km for going around`);
 return {kind,extra,q};
}
function openBook(){
 const ff=F.form,from=ff.from.value.trim(),to=ff.to.value.trim();
 if(!from||!to){toast(T('Please enter pickup and destination first'));const el=ff[from?'to':'from'];$('#fare').scrollIntoView({block:'start'});setTimeout(()=>el.focus({preventScroll:true}),350);return}
 const {q}=tripText();
 $('#bkSum').innerHTML=`<b>${esc(from)} ${F.round?'⇄':'→'} ${esc(to)}</b>`+(q?`<span>${esc(rs(q.total))}</span>`:'');
 bf.name.value=store.get('vmName')||'';bf.phone.value=store.get('vmPhone')||'';
 bf.date.min=today();bf.date.value=ff.date.value||'';bf.time.value=ff.time.value||'';
 ov.classList.add('open');setTimeout(()=>(bf.phone.value?bf.querySelector('.wabtn'):bf[bf.name.value?'phone':'name']).focus({preventScroll:true}),80);
}
function closeBook(){ov.classList.remove('open')}
ov.addEventListener('click',e=>{if(e.target===ov||e.target.closest('[data-bkclose]'))closeBook()});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&ov.classList.contains('open'))closeBook()});
bf.addEventListener('submit',e=>{
 e.preventDefault();
 const name=bf.name.value.trim(),phone=bf.phone.value.trim();
 if(phone.replace(/\D/g,'').length<9){toast(T('Please enter your phone number'));bf.phone.focus();return}
 store.set('vmName',name);store.set('vmPhone',phone);
 const ff=F.form,from=ff.from.value.trim(),to=ff.to.value.trim(),{kind,extra,q}=tripText();
 const date=bf.date.value,time=bf.time.value;ff.date.value=date;ff.time.value=time;
 const P={from:F.place('from'),to:F.place('to')};
 // a map pin only for a real place; town centre (rough) is marked so the owner asks for the exact pickup
 const pin=n=>!P[n]?'':P[n].rough?' (exact place to confirm)':` (https://maps.google.com/?q=${(+P[n].lat).toFixed(5)},${(+P[n].lon).toFixed(5)})`;
 const lines=[`Hi! I'd like to book the ${S.van} 🚐`,name?`Name: ${name}`:'',`Phone: ${phone}`,`Trip: ${kind}`,`From: ${from}${pin('from')}`,`To: ${to}${pin('to')}`];
 const when=[date,time].filter(Boolean).join(' · ');if(when)lines.push(`When: ${when}`);
 lines.push(...extra);
 if(q)lines.push(`Distance: ${q.km} km`,`Estimated fare: ${rs(q.total)}`);
 // saved for the owner app (Bookings → New requests) even if the WhatsApp message is never sent
 try{fetch('request.php',{method:'POST',keepalive:true,credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':CSRF},
  body:JSON.stringify({name,phone,from,to,date,time,round:F.round,km:q?q.km:0,fare:q?q.total:0,details:[kind,...extra].join(' · '),website:bf.website.value})}).catch(()=>{})}catch(x){}
 window.open('https://wa.me/'+S.phone+'?text='+encodeURIComponent(lines.filter(Boolean).join('\n')),'_blank','noopener');
 closeBook();
});
$('#fBook').addEventListener('click',openBook);
$('#mbBook')?.addEventListener('click',openBook);

/* ---------- service tiles: set up the calculator ---------- */
$$('[data-pick]').forEach(b=>b.addEventListener('click',()=>{
 F.setType(b.dataset.pick);
 $('#fare').scrollIntoView({block:'start'});
 setTimeout(()=>F.form.from&&F.form.from.focus({preventScroll:true}),450);
}));

/* ---------- top bar shadow, sticky bar, reveal on scroll ---------- */
const tb=$('#topbar'),mbar=$('#mbar'),hero=$('.hero2');
function onScroll(){
 tb&&tb.classList.toggle('scrolled',scrollY>8);
 if(mbar&&hero){const past=hero.getBoundingClientRect().bottom<60;
  const out=$('#fareOut').getBoundingClientRect(),seen=out.top<innerHeight&&out.bottom>0;
  mbar.classList.toggle('on',past&&!seen&&!ov.classList.contains('open'))}
}
addEventListener('scroll',onScroll,{passive:true});addEventListener('resize',onScroll);onScroll();
if('IntersectionObserver' in window){
 const io=new IntersectionObserver(es=>es.forEach(x=>{if(x.isIntersecting){const el=x.target;el.classList.add('in');io.unobserve(el);setTimeout(()=>{el.classList.remove('rv','in');el.style.transitionDelay=''},900)}}),{rootMargin:'0px 0px -8% 0px'});
 $$('.rv').forEach((el,i)=>{el.style.transitionDelay=(i%3)*70+'ms';io.observe(el)});
}else $$('.rv').forEach(el=>el.classList.add('in'));

}

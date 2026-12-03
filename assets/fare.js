/* Fare calculator shared by the customer page (index.php) and the owner app (app.php),
   so both always look and price exactly the same.
   It shows only the customer price. The owner app adds its cost / profit / bargain limit
   through onQuote — those rates never come to this file or to the public page.
   VMFare({rates:()=>customerRates, onQuote:q=>{}, toast:msg=>{}}) */
window.VMFare=function(opt){
const $=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)];
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const num=v=>{const n=parseFloat(v);return isFinite(n)?n:0};
const rs=n=>'Rs '+Math.round(Math.abs(n)).toLocaleString('en-LK');
const up100=n=>Math.ceil(n/100)*100;
const today=()=>{const d=new Date();return new Date(d-d.getTimezoneOffset()*6e4).toISOString().slice(0,10)};
const toast=m=>opt.toast?opt.toast(m):alert(m);
/* words: the customer page passes a translator (Tamil / Sinhala); the owner app keeps English */
const t=(k,v)=>(opt.t?opt.t(k):k).replace(/\{(\w+)\}/g,(_,x)=>v&&v[x]!=null?v[x]:'');

/* ---------- form ---------- */
const ff=$('#fareF');
let fType=opt.type||'city',fRound=true,fQuote=null;
const fld=(n,l,a='',cls='')=>`<label class="${cls}">${l}<input name="${n}" ${a}></label>`;
const hasTrip=()=>fType==='city'||fType==='long';            // town & long trips: Return or One-way
const isRound=()=>fType==='day'||fRound;                      // full day always comes back
const kmLbl=()=>t(fRound?(fType==='city'?'Total km (there & back)':'Total km (both ways)'):'One-way km');
function fareForm(){
 const R=opt.rates();
 const keep={};for(const el of ff.elements)if(el.name)keep[el.name]=el.value;
 const pf=(n,l,ph,gps)=>`<div class="pf full"><div class="pfi">${fld(n,l,`placeholder="${ph}" autocomplete="off"`)}<div class="sug" data-for="${n}" hidden></div></div>`
  +`<div class="pact"><button type="button" data-map="${n}"><svg class="svg"><use href="#i-map"/></svg> ${t('Choose on map')}</button>${gps?`<button type="button" data-gps="${n}"><svg class="svg"><use href="#i-gps"/></svg> ${t('My location')}</button>`:''}</div></div>`;
 let h=pf('from',t('Pickup from'),t('e.g. Uppuveli'),true)+pf('to',t('Going to'),t('e.g. Kandy'),false);
 if(hasTrip())h+=`<label class="full">${t('Trip')}<div class="tog" id="fRt"><button type="button" data-r="1" aria-pressed="${fRound}"><svg class="svg"><use href="#i-swap"/></svg>${t('Return')}</button><button type="button" data-r="0" aria-pressed="${!fRound}"><svg class="svg"><use href="#i-arrow"/></svg>${t(fType==='city'?'One-way':'One-way drop')}</button></div></label>`;
 h+=`<div class="full fnote" id="fRouteInfo" hidden></div>`;
 if(fType==='city')h+=fld('km',`<span id="fKmLbl">${kmLbl()}</span>`,'type="number" inputmode="decimal" min="0" step="1" placeholder="auto"')+fld('wait',t('Waiting hours'),'type="number" inputmode="decimal" min="0" step="0.5" placeholder="0"');
 if(fType==='day')h+=fld('hrs',t('Hours'),'type="number" inputmode="decimal" min="1" step="0.5" value="'+R.day.hrs+'"')+fld('km',t('Total km'),'type="number" inputmode="decimal" min="0" step="1" value="'+R.day.km+'"');
 if(fType==='long'){
  h+=fld('km',`<span id="fKmLbl">${kmLbl()}</span>`,'type="number" inputmode="decimal" min="0" step="1" placeholder="auto"');
  h+=fld('days',t('Days'),'type="number" inputmode="numeric" min="1" step="1" value="1"')+fld('nights',t('Nights stay'),'type="number" inputmode="numeric" min="0" step="1" value="0"');
 }
 h+=fld('date',t('Date'),'type="date" min="'+today()+'"')+fld('time',t('Pickup time'),'type="time"');
 ff.innerHTML=h;for(const k in keep)if(ff[k]&&keep[k]!=='')ff[k].value=keep[k];
 $$('#fType button').forEach(b=>b.setAttribute('aria-pressed',b.dataset.t===fType));
 applyRoute();calc();
}

/* ---------- price (customer price only) ----------
   One place for the fare rules: the calculator below and the trip helper (planner.js) both use it.
   x = {km, round, wait, hrs, days, nights} → {total, raw, km, lines, note, has, bill} */
function price(type,x){
 const R=opt.rates(),L=[];let km=0,note='',bill=0;const round=type==='day'||!!x.round;
 if(type==='city'){
  km=num(x.km);const C=R.city,w=Math.max(0,num(x.wait)-C.freeWait);let short=false;
  const town=k=>{const ex=Math.max(0,k-C.minKm),o=[[t('Minimum fare (up to {km} km)',{km:C.minKm}),C.min]];if(ex)o.push([t('Extra {km} km × {rate}',{km:ex,rate:C.perKm}),ex*C.perKm]);return o};
  const sum=a=>a.reduce((s,x)=>s+x[1],0);
  if(round||!km)L.push(...town(km));
  else{ // one-way: driver comes back empty (lower rate), but never more than the return fare
   const one=town(km),back=town(km*2);if(C.returnKm)one.push([t("Driver's empty return {km} km × {rate}",{km,rate:C.returnKm}),km*C.returnKm]);
   if(sum(one)<sum(back))L.push(...one);else{L.push(...back);short=true}}
  if(w)L.push([t('Waiting {h} hr × {rate}',{h:w,rate:C.waitHr}),w*C.waitHr]);
  note=(short?t('Short ride — one-way costs the same as return. '):'')+t('First {min} minutes of waiting is free.',{min:C.freeWait*60});
  bill=Math.max(km,C.minKm);
 }
 if(type==='day'){
  const D=R.day,h=num(x.hrs);km=num(x.km);const ek=Math.max(0,km-D.km),eh=Math.max(0,h-D.hrs);
  L.push([t('{hrs} hours + {km} km package',{hrs:D.hrs,km:D.km}),D.price]);if(ek)L.push([t('Extra {km} km × {rate}',{km:ek,rate:D.perKm}),ek*D.perKm]);if(eh)L.push([t('Extra {h} hr × {rate}',{h:eh,rate:D.extraHr}),eh*D.extraHr]);
  bill=Math.max(km,D.km);
 }
 if(type==='long'){
  const G=R.long,d=Math.max(1,Math.round(num(x.days))||1),n=Math.max(0,Math.round(num(x.nights)));
  const hire=num(x.km),rate=G.perKm;bill=Math.max(hire,G.minKmDay*d);km=hire;
  L.push([t('Van + driver {d} day × {rate}',{d,rate:G.day}),d*G.day]);   // the van and driver are yours for the whole day
  L.push([t('{km} km × {rate}',{km:bill,rate})+(bill>hire?t(' (minimum {km} km/day)',{km:G.minKmDay}):''),bill*rate]);
  if(!round&&hire)L.push([t("Driver's empty return {km} km × {rate}",{km:hire,rate:G.returnKm}),hire*G.returnKm]);
  if(n)L.push([t('Driver stay {n} night × {rate}',{n,rate:G.batta}),n*G.batta]);
  note=t('Highway toll and parking are extra.');
 }
 const raw=L.reduce((s,x)=>s+x[1],0),has=km>0||type==='day';
 return {total:has?up100(raw):0,raw,km,lines:L,note,has,bill};
}
function calc(){
 const v=k=>ff[k]?num(ff[k].value):0,inp={};
 if(fType==='city')inp.wait=v('wait');
 if(fType==='day')inp.hrs=v('hrs');
 if(fType==='long'){inp.days=Math.max(1,Math.round(v('days'))||1);inp.nights=Math.max(0,Math.round(v('nights')))}
 const P=price(fType,{...inp,km:v('km'),round:fRound}),L=P.lines,note=P.note,raw=P.raw,km=P.km,has=P.has,total=P.total;
 showTotal(total);
 $('#fLines').innerHTML=has?L.map(([t,a])=>`<div class="fline"><span>${esc(t)}</span><span>${rs(a)}</span></div>`).join('')+(note?`<div class="fline fn"><span>${esc(note)}</span></div>`:'')
  :`<div class="fline fn"><span>${esc(t('Choose your pickup and destination — the fare appears here.'))}</span></div>`;
 fQuote=has?{total,raw,km,lines:L,note,type:fType,round:isRound(),inp,
  from:ff.from.value.trim(),to:ff.to.value.trim(),date:ff.date.value,time:ff.time.value,route:fRoute}:null;
 opt.onQuote&&opt.onQuote(fQuote);
}

/* ---------- places: suggestions, map, my location (OpenStreetMap, free) ---------- */
let fRoute=null,fAuto=null;
const FF=()=>ff;
const fPlace={from:null,to:null},sugList={from:[],to:[]},sugTimer={},sugCtl={},cache={};
const LK_BBOX='79.4,5.8,82.0,10.0';
async function places(q,signal){
 const k=q.toLowerCase();if(cache[k])return cache[k];
 const r=await fetch(`https://photon.komoot.io/api/?limit=10&bbox=${LK_BBOX}&lat=8.57&lon=81.23&q=`+encodeURIComponent(q),{signal});
 if(!r.ok)throw new Error('busy');
 const j=await r.json(),seen=new Set(),out=[];
 for(const f of j.features||[]){const p=f.properties||{};if(p.countrycode!=='LK'||!p.name)continue;
  const area=[p.city!==p.name&&p.city,p.county||p.district||p.state].filter(Boolean).join(', ');
  const key=p.name+'|'+area;if(seen.has(key))continue;seen.add(key);
  out.push({name:p.name,area,kind:String(p.osm_value||'').replace(/_/g,' '),lon:f.geometry.coordinates[0],lat:f.geometry.coordinates[1]});
  if(out.length>=6)break}
 return cache[k]=out;
}
/* Nominatim: wider Sri Lanka search. Their rules allow it on a button press only (no search-as-you-type). */
const nomCache={};let nomLast=0;
async function placesAll(q){
 const k=q.toLowerCase();if(nomCache[k])return nomCache[k];
 const w=nomLast+1100-Date.now();if(w>0)await new Promise(r=>setTimeout(r,w));nomLast=Date.now();
 const r=await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=8&countrycodes=lk&accept-language=en&q='+encodeURIComponent(q));
 if(!r.ok)throw new Error('busy');
 const seen=new Set(),out=[];
 for(const x of await r.json()){const parts=String(x.display_name||'').split(', ').filter(p=>p!=='Sri Lanka'&&!/^\d+$/.test(p));
  const name=x.name||parts[0];if(!name)continue;
  const dist=parts.find(p=>/District$/.test(p))||parts.find(p=>/Province$/.test(p))||'';
  const near=parts.slice(1).find(p=>p!==name&&p!==dist&&!/(Province|DS Division)$/.test(p));
  const area=[near,dist].filter(Boolean).join(', ');const key=name+'|'+area;if(seen.has(key))continue;seen.add(key);
  out.push({name,area,kind:String(x.type||'').replace(/_/g,' '),lat:+x.lat,lon:+x.lon})}
 return nomCache[k]=out;
}
/* Best guess when the user typed a name but did not pick from the list */
async function placeGuess(q){
 try{const l=await places(q);if(l[0])return l[0]}catch(e){}
 try{const l=await placesAll(q);if(l[0])return l[0]}catch(e){}
 return null;
}
async function placeAt(lat,lon){
 const base={lat,lon,name:`Pin ${(+lat).toFixed(5)}, ${(+lon).toFixed(5)}`,area:'',kind:'map point'};
 try{const r=await fetch(`https://photon.komoot.io/reverse?limit=1&lat=${lat}&lon=${lon}`);const j=await r.json();const p=j.features?.[0]?.properties;
  if(!p)return base;const name=p.name||p.street||p.locality||p.district||p.city;if(!name)return base;
  const area=[...new Set([p.street!==name&&p.name&&p.street,p.locality||p.district,p.city,p.county].filter(x=>x&&x!==name))].slice(0,2).join(', ');
  return {...base,name,area,label:name+(area?', '+area.split(', ')[0]:'')};
 }catch(e){return base}
}
function coordsIn(v){
 let t=v;try{t=decodeURIComponent(v)}catch(e){}
 const m=t.match(/(-?\d{1,2}\.\d{3,})\s*,\s*(-?\d{2,3}\.\d{3,})/);if(!m)return null;
 const lat=+m[1],lon=+m[2];return lat>5.5&&lat<10.2&&lon>79.3&&lon<82.2?{lat,lon}:null;
}
function hideSug(n){const b=$(`.sug[data-for="${n}"]`);if(b)b.hidden=true}
function sugHtml(list,more,msg){
 return list.map((p,i)=>`<button type="button" data-i="${i}"><b>${esc(p.name)}</b><small>${esc([p.kind,p.area].filter(Boolean).join(' · '))}</small></button>`).join('')
  +(msg?`<p class="sugnone">${msg}</p>`:'')
  +(more?`<button type="button" class="sugmore" data-more><svg class="svg"><use href="#i-search"/></svg> ${esc(t(list.length?'Not in the list? Search all Sri Lanka':'Search all Sri Lanka'))}</button>`:'');
}
function suggest(n){
 clearTimeout(sugTimer[n]);const q=FF()[n].value.trim();
 if(q.length<3){hideSug(n);return}
 sugTimer[n]=setTimeout(async()=>{
  sugCtl[n]?.abort();sugCtl[n]=new AbortController();
  let list=[],down=false;
  try{list=await places(q,sugCtl[n].signal)}catch(e){if(e.name==='AbortError')return;down=true}
  if(FF()[n].value.trim()!==q)return;
  sugList[n]=list;const box=$(`.sug[data-for="${n}"]`);if(!box)return;
  box.innerHTML=sugHtml(list,true,down?esc(t('Quick search is busy — tap below to search all Sri Lanka.')):'');box.hidden=false;
 },350);
}
async function searchAll(n){
 const q=FF()[n].value.trim(),box=$(`.sug[data-for="${n}"]`);if(!box||q.length<2)return;
 box.innerHTML=`<p class="sugnone">${esc(t('Searching all Sri Lanka…'))}</p>`;box.hidden=false;
 try{const list=await placesAll(q);if(FF()[n].value.trim()!==q)return;sugList[n]=list;
  box.innerHTML=sugHtml(list,false,list.length?'':esc(t('Not found — try a nearby town, or choose on the map.')))}
 catch(e){box.innerHTML=sugHtml([],false,esc(t('Search is busy — please try again, or choose on the map.')))}
}
function applyPlace(n,p){
 if(!ff[n])return;ff[n].value=p.label||p.name;fPlace[n]=p;hideSug(n);
 if(fRoute){fRoute=null;fAuto=null;applyRoute()}
 if(fPlace.from&&fPlace.to)findRoute();else if(n==='from'&&!ff.to.value.trim())ff.to.focus();
 calc();
}
const routeKm=()=>!fRoute?null:Math.round(fRoute.km*(isRound()?2:1));
function applyRoute(){
 const box=$('#fRouteInfo');if(!box)return;
 if(!fRoute){box.hidden=true;return}
 const k=routeKm();
 if(ff.km&&(ff.km.value===''||num(ff.km.value)===fAuto)){ff.km.value=k;fAuto=k}
 const h=Math.floor(fRoute.min/60),m=fRoute.min%60;
 box.hidden=false;
 box.innerHTML=`<svg class="svg"><use href="#i-route"/></svg><div class="ri"><b>${esc(fRoute.a)} → ${esc(fRoute.b)}</b><br>`
  +(fRoute.via&&fRoute.via.length?t('via {places}',{places:esc(fRoute.via.join(', '))})+'<br>':'')
  +t('Road distance <b>{km} km</b> · about <b>{time}</b> one way',{km:fRoute.km.toFixed(1),time:(h?t('{h} hr ',{h}):'')+t('{m} min',{m})})
  +(k>Math.round(fRoute.km)?'<br>'+t('Fare counts <b>{km} km</b> (there & back).',{km:k}):'')
  +(fRoute.extra?'<br>'+t('Includes about {km} km for going around there.',{km:fRoute.extra}):'')+'</div>';
}
async function findRoute(){
 const from=ff.from.value.trim(),to=ff.to.value.trim();
 if(!from||!to){toast(t('Please enter pickup and destination'));return}
 try{
  const a=fPlace.from||await placeGuess(from);if(!a)throw new Error(t('"{p}" not found — choose from the list or the map',{p:from}));
  const b=fPlace.to||await placeGuess(to);if(!b)throw new Error(t('"{p}" not found — choose from the list or the map',{p:to}));
  fPlace.from=a;fPlace.to=b;
  const r=await fetch(`https://router.project-osrm.org/route/v1/driving/${a.lon},${a.lat};${b.lon},${b.lat}?overview=false`);
  const j=await r.json();if(j.code!=='Ok'||!j.routes||!j.routes[0])throw new Error(t('No road route found'));
  const nm=p=>p.label||p.name+(p.area?', '+p.area.split(', ')[0]:'');
  fRoute={km:j.routes[0].distance/1000,min:Math.round(j.routes[0].duration/60),a:nm(a),b:nm(b)};
  fAuto=null;if(ff.km)ff.km.value='';applyRoute();calc();
 }catch(e){toast(e.message&&!/fetch/i.test(e.message)?e.message:t('Please check your internet connection'))}
}
function myPos(){
 return new Promise((ok,no)=>{
  if(!window.isSecureContext)return no(new Error(t('Location needs the https:// address')));
  if(!navigator.geolocation)return no(new Error(t('Location is not available in this browser')));
  navigator.geolocation.getCurrentPosition(p=>ok({lat:p.coords.latitude,lon:p.coords.longitude,acc:p.coords.accuracy}),
   e=>no(new Error(t(e.code===1?'Please allow location access in your browser':'Could not get your location — turn on GPS'))),
   {enableHighAccuracy:true,timeout:15000,maximumAge:60000});
 });
}
async function gpsPlace(btn){
 const n=btn.dataset.gps,t=btn.innerHTML;btn.disabled=true;btn.textContent=t('Finding you…');
 try{const c=await myPos();applyPlace(n,await placeAt(c.lat,c.lon))}catch(e){toast(e.message)}finally{btn.disabled=false;btn.innerHTML=t}
}
let leafletP=null,pick={n:null,map:null,mk:null,p:null,seq:0},mapOv=null;
function loadLeaflet(){
 if(window.L)return Promise.resolve();if(leafletP)return leafletP;
 return leafletP=new Promise((ok,no)=>{
  const c=document.createElement('link');c.rel='stylesheet';c.href='https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';c.integrity='sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=';c.crossOrigin='';document.head.appendChild(c);
  const s=document.createElement('script');s.src='https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';s.integrity='sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=';s.crossOrigin='';
  s.onload=ok;s.onerror=()=>{leafletP=null;s.remove();no(new Error(t('Map could not load — check your internet')))};document.head.appendChild(s);
 });
}
function mapUI(){
 if(mapOv)return mapOv;
 mapOv=document.createElement('div');mapOv.className='ov';
 mapOv.innerHTML=`<div class="sheet mapsheet" role="dialog" aria-modal="true" aria-labelledby="mTitle"><div class="sh"><h3 id="mTitle"></h3><button class="x" type="button" data-mclose aria-label="Close"><svg class="svg"><use href="#i-x"/></svg></button></div>`
  +`<p class="mhelp" id="mHelp"></p><div id="pickMap"></div><div class="mlbl" id="mLbl"></div>`
  +`<div class="btns"><button class="btn ghost" type="button" data-mgps><svg class="svg"><use href="#i-gps"/></svg> <span id="mGps"></span></button><button class="btn" type="button" data-mok disabled></button></div></div>`;
 document.body.appendChild(mapOv);
 mapOv.addEventListener('click',async e=>{
  if(e.target===mapOv||e.target.closest('[data-mclose]')){closeMap();return}
  if(e.target.closest('[data-mok]')&&pick.p){const n=pick.n,p=pick.p,cb=pick.cb;closeMap();cb?cb(p):applyPlace(n,p);return}
  const g=e.target.closest('[data-mgps]');if(g){const t=g.innerHTML;g.disabled=true;g.textContent=t('Finding…');
   try{const c=await myPos();pick.map.setView([c.lat,c.lon],16);setPick(c.lat,c.lon)}catch(x){toast(x.message)}finally{g.disabled=false;g.innerHTML=t}}
 });
 return mapOv;
}
function setPick(lat,lon){
 const id=++pick.seq,lbl=$('#mLbl'),ok=mapOv.querySelector('[data-mok]');
 if(pick.mk)pick.mk.setLatLng([lat,lon]);else pick.mk=L.marker([lat,lon]).addTo(pick.map);
 pick.p={lat,lon,name:`Pin ${lat.toFixed(5)}, ${lon.toFixed(5)}`,area:''};ok.disabled=false;
 lbl.innerHTML=esc(t('Finding the name…'));
 placeAt(lat,lon).then(p=>{if(id!==pick.seq)return;pick.p=p;lbl.innerHTML=`<b>${esc(p.name)}</b>${p.area?' · '+esc(p.area):''}`});
}
/* cb + near: used by the trip helper (planner.js) — the chosen place goes back to it, not to the calculator */
async function openMap(n,cb,near){
 try{await loadLeaflet()}catch(e){toast(e.message);return}
 const ov=mapUI();pick.n=n;pick.cb=cb||null;pick.p=null;pick.seq++;
 document.body.appendChild(ov);   // keep the map above any other open sheet
 $('#mTitle').textContent=t(n==='from'?'Choose pickup place':n==='stop'?'Choose a place to visit':'Choose destination');
 $('#mHelp').innerHTML=t('Zoom in and <b>tap</b> the exact place.');$('#mGps').textContent=t('My location');ov.querySelector('[data-mok]').textContent=t('Use this place ✓');
 $('#mLbl').textContent=t('Nothing chosen yet');ov.querySelector('[data-mok]').disabled=true;
 ov.classList.add('open');
 const mine=cb?near:fPlace[n],here=mine||(cb?null:fPlace[n==='from'?'to':'from']),c=here?[+here.lat,+here.lon]:[8.5711,81.2335];
 if(!pick.map){pick.map=L.map('pickMap').setView(c,here?15:13);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap'}).addTo(pick.map);
  pick.map.on('click',e=>setPick(e.latlng.lat,e.latlng.lng))}
 else pick.map.setView(c,here?15:13);
 if(pick.mk){pick.mk.remove();pick.mk=null}
 if(mine)setPick(+mine.lat,+mine.lon);
 setTimeout(()=>pick.map.invalidateSize(),80);
}
function closeMap(){if(mapOv)mapOv.classList.remove('open')}
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&mapOv?.classList.contains('open'))closeMap()});

/* ---------- events ---------- */
$('#fType').addEventListener('click',e=>{const b=e.target.closest('[data-t]');if(b){fType=b.dataset.t;fareForm()}});
ff.addEventListener('input',e=>{
 const n=e.target.name;
 if(n==='from'||n==='to'){
  fPlace[n]=null;if(fRoute){fRoute=null;fAuto=null;applyRoute()}
  const v=e.target.value,c=coordsIn(v);
  if(c){hideSug(n);placeAt(c.lat,c.lon).then(p=>applyPlace(n,p));return}
  suggest(n);
 }
 calc();
});
ff.addEventListener('focusout',e=>{const n=e.target.name;if(n==='from'||n==='to')setTimeout(()=>hideSug(n),200)});
ff.addEventListener('keydown',e=>{const n=e.target.name;if((n==='from'||n==='to')&&e.key==='Enter'){e.preventDefault();const box=$(`.sug[data-for="${n}"]`),b=box&&box.querySelector('button');if(b&&!box.hidden)b.click()}});
ff.addEventListener('pointerdown',e=>{if(e.target.closest('.sug button'))e.preventDefault()});
ff.addEventListener('click',e=>{
 const sm=e.target.closest('[data-more]');if(sm){searchAll(sm.closest('.sug').dataset.for);return}
 const sb=e.target.closest('.sug button');if(sb){const n=sb.closest('.sug').dataset.for,p=sugList[n][+sb.dataset.i];if(p)applyPlace(n,p);return}
 const mb=e.target.closest('[data-map]');if(mb){openMap(mb.dataset.map);return}
 const gb=e.target.closest('[data-gps]');if(gb){gpsPlace(gb);return}
 const b=e.target.closest('#fRt button');if(b){fRound=b.dataset.r==='1';
  $$('#fRt button').forEach(x=>x.setAttribute('aria-pressed',x===b));$('#fKmLbl').textContent=kmLbl();applyRoute();calc()}
});


/* ---------- animated total ---------- */
let shown=0,raf=0;
function showTotal(total){
 const el=$('#fTotal'),from=shown,t0=performance.now(),still=matchMedia('(prefers-reduced-motion: reduce)').matches;
 cancelAnimationFrame(raf);
 if(total===shown){el.textContent=rs(total);return}
 shown=total;
 if(still){el.textContent=rs(total);return}
 el.classList.add('bump');setTimeout(()=>el.classList.remove('bump'),200);
 const step=now=>{const k=Math.min(1,(now-t0)/450),e=1-Math.pow(1-k,3);
  el.textContent=rs(Math.round((from+(total-from)*e)/10)*10);if(k<1)raf=requestAnimationFrame(step);else el.textContent=rs(total)};
 raf=requestAnimationFrame(step);
}

fareForm();
return {
 form:ff,
 get quote(){return fQuote},
 get type(){return fType},
 get round(){return isRound()},
 place:n=>fPlace[n],
 setType(x){fType=x;fareForm()},
 setRound(r){if(!hasTrip())return;fRound=!!r;fareForm()},
 /* fill a place from a ready list (popular trips); finds the road distance when both are set */
 setPlace(n,p){applyPlace(n,{...p})},
 /* trip helper (planner.js): same fare rules, place search and road distance */
 price,
 search:q=>places(q),
 searchAll:q=>placesAll(q),
 guess:q=>placeGuess(q),
 /* phone GPS → named place (acc = accuracy in metres) */
 async myPlace(){const c=await myPos();const p=await placeAt(c.lat,c.lon);return {...p,acc:Math.round(c.acc||0)}},
 pickOnMap:(n,cb,near)=>openMap(n,cb,near),
 /* road km + minutes through all points. Return trips loop back to the first point.
    OSRM "trip" puts the stops in the shortest order; plain "route" is the fallback. */
 async routeVia(pts,back){
  const c=pts.map(p=>`${(+p.lon).toFixed(5)},${(+p.lat).toFixed(5)}`).join(';');
  const base='https://router.project-osrm.org/';
  const get=async u=>{const r=await fetch(base+u);const j=await r.json();return j.code==='Ok'?j:null};
  let j=null;
  if(pts.length>2)try{j=await get(`trip/v1/driving/${c}?source=first&overview=false`+(back?'&roundtrip=true':'&roundtrip=false&destination=last'))}catch(e){}
  if(j&&j.trips&&j.trips[0])return {km:j.trips[0].distance/1000,min:Math.round(j.trips[0].duration/60)};
  j=await get(`route/v1/driving/${back?c+';'+c.split(';')[0]:c}?overview=false`);
  if(!j||!j.routes||!j.routes[0])throw new Error(t('No road route found'));
  return {km:j.routes[0].distance/1000,min:Math.round(j.routes[0].duration/60)};
 },
 /* fill the calculator with a plan the customer chose in the trip helper */
 applyPlan(p){
  fType=p.type;if(hasTrip())fRound=!!p.round;
  fareForm();
  const nm=x=>x.label||x.name;
  fPlace.from=p.from;fPlace.to=p.to;ff.from.value=nm(p.from);ff.to.value=nm(p.to);hideSug('from');hideSug('to');
  const k=Math.round(p.km);
  fRoute={km:isRound()?k/2:k,min:p.min||0,a:nm(p.from),b:nm(p.to),via:p.via||[],extra:p.extra||0};
  if(ff.km){ff.km.value=k;fAuto=k}
  if(ff.wait)ff.wait.value=p.wait||'';
  if(ff.hrs)ff.hrs.value=p.hrs||opt.rates().day.hrs;
  if(ff.days)ff.days.value=p.days||1;
  if(ff.nights)ff.nights.value=p.nights||0;
  if(p.date&&ff.date)ff.date.value=p.date;
  applyRoute();calc();
 },
 relabel(){fareForm();if(fRoute)applyRoute()},
 refresh(){if(ff.elements.length)calc();else fareForm()}
};
};

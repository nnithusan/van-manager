/* Trip helper — "Which plan is best for me?" (customer page only).
   A few simple questions → works out every plan that fits (town ride, full day, long trip)
   with the SAME fare rules as the calculator (VMFare.price) → shows the cheapest first.
   When an answer is "not sure", it makes a safe guess and shows that guess to the customer.
   Choosing a plan fills the calculator, so booking works exactly as before. */
{
const $=s=>document.querySelector(s);
const X=window.VMSite,S=window.VM_SITE,F=X.F,T=X.T,esc=X.esc,rs=X.rs;
const tx=(k,v)=>T(k).replace(/\{(\w+)\}/g,(_,x)=>v&&v[x]!=null?esc(v[x]):'');   // translated + safe values
const R=()=>S.rates;
const half=n=>Math.ceil(n*2)/2;
const clamp=(n,a,b)=>Math.min(b,Math.max(a,n));
const TOWN_KM=40;            // town ride only when the place is within this many km one way
const ROAD_SLOW=1.2;         // map times are a bit fast for Sri Lankan roads
const STOP_HRS=0.5;          // time at each extra place
const AROUND_KMH=10;         // sightseeing in town: about 10 km for each hour
const STAY_OPT=[             // time spent at the destination (same-day return)
 {v:0.5,k:'Under 30 minutes',s:'Drop and pick up'},
 {v:2,k:'1 – 2 hours',s:'A visit, a meeting, the hospital'},
 {v:4,k:'About half a day',s:'Around 4 hours'},
 {v:8,k:'The whole day',s:'Around 8 hours'},
 {v:0,k:'Not sure yet',s:'We will plan for about 4 hours'}];
const AROUND_OPT=[           // how long they want the van (sightseeing)
 {v:2,k:'About 2 hours',s:'A short ride around'},
 {v:4,k:'About half a day',s:'Around 4 hours'},
 {v:8,k:'The whole day',s:'Around 8 hours'},
 {v:0,k:'Not sure yet',s:'We will plan for about 4 hours'}];
const GUESS_HRS=4;
const nights=n=>n===1?tx('The driver stays with you for 1 night'):tx('The driver stays with you for {n} nights',{n});

// rough = town centre only, not the customer's real pickup place yet
const home=()=>({name:S.home.name,label:S.home.name,lat:S.home.lat,lon:S.home.lon,area:'',rough:true});
let st,ov,box;const routeCache={};
function reset(){
 st={step:0,from:F.place('from')||home(),to:F.place('to')||null,around:false,
  style:'',days:2,stopMode:'',stops:[],stay:null,editFrom:false,res:null,busy:false,err:''};
}

/* ---------- sheet ---------- */
function ui(){
 if(ov)return;
 ov=document.createElement('div');ov.className='ov';ov.id='planOv';
 ov.innerHTML='<div class="sheet plansheet" role="dialog" aria-modal="true" aria-labelledby="plTitle"><div id="plBox"></div></div>';
 document.body.appendChild(ov);box=$('#plBox');
 ov.addEventListener('click',onClick);
 ov.addEventListener('input',onInput);
 ov.addEventListener('keydown',e=>{if(e.key==='Enter'&&e.target.matches('[data-q]')){e.preventDefault();const b=box.querySelector('.plsug button[data-i]');if(b)b.click()}});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&ov.classList.contains('open'))close()});
}
function open(){ui();reset();ov.classList.add('open');draw()}
function close(){if(ov)ov.classList.remove('open')}

/* which questions this customer gets (sightseeing skips "how do you travel") */
const steps=()=>st.around?['where','stops','time']:st.style==='back'?['where','style','stops','time']:['where','style','stops'];
const head=(title,sub)=>{
 const s=steps(),i=Math.min(st.step,s.length),n=s.length;
 return `<div class="sh"><div>${i<n?`<small class="plstep">${tx('Question {i} of {n}',{i:i+1,n})}</small>`:''}<h3 id="plTitle">${title}</h3></div>`
  +`<button class="x" type="button" data-close aria-label="Close"><svg class="svg"><use href="#i-x"/></svg></button></div>`
  +`<div class="plbar"><i style="width:${Math.round(Math.min(1,(i+1)/(n+1))*100)}%"></i></div>`+(sub?`<p class="plsub">${sub}</p>`:'');
};
const opt=(attr,on,icon,title,sub)=>`<button type="button" class="popt" ${attr} aria-pressed="${!!on}"><span class="poi"><svg class="svg"><use href="#${icon}"/></svg></span><span><b>${title}</b>${sub?`<small>${sub}</small>`:''}</span></button>`;
const nav=(next,label)=>`<div class="btns plnav">${st.step?`<button class="btn ghost" type="button" data-back><svg class="svg"><use href="#i-left"/></svg> ${tx('Back')}</button>`:''}`
 +(next?`<button class="btn" type="button" data-next>${label||tx('Next')} <svg class="svg"><use href="#i-arrow"/></svg></button>`:'')+'</div>';
const pname=p=>p.label||p.name;
const search=(id,ph)=>`<div class="plsearch"><svg class="svg"><use href="#i-search"/></svg><input data-q="${id}" placeholder="${esc(ph)}" autocomplete="off" enterkeyhint="search"></div><div class="plsug" data-for="${id}" hidden></div>`;

function draw(){
 const s=steps(),name=s[st.step]||'result';
 ({where,style,stops,time,result})[name]();
 const f=box.querySelector('[data-q]');if(f&&matchMedia('(min-width:700px)').matches)f.focus({preventScroll:true});
}

const mapBtn=n=>`<button type="button" data-map="${n}"><svg class="svg"><use href="#i-map"/></svg> ${tx('Choose on map')}</button>`;
/* pickup: phone location / map / type — so the driver knows the exact place */
function pickup(){
 const f=st.from,warn=f.rough?`<small class="plwarn">${tx('Town centre — please set your exact pickup place.')}</small>`
  :f.acc>100?`<small class="plwarn">${tx('Location is approximate (about {m} m) — check it on the map.',{m:f.acc})}</small>`
  :`<small class="plok"><svg class="svg"><use href="#i-check"/></svg>${tx('Exact place set')}</small>`;
 return `<div class="plfromq${f.rough?' rough':''}"><p class="pllbl">${tx('Pickup from')}</p>`
  +`<div class="plfl"><svg class="svg"><use href="#i-pin"/></svg><span><b>${esc(pname(f))}</b>${warn}</span></div>`
  +(st.editFrom?search('from',T('Pickup place, e.g. Uppuveli')):'')
  +`<div class="plact"><button type="button" data-gps><svg class="svg"><use href="#i-gps"/></svg> ${tx('My location')}</button>${mapBtn('from')}`
  +(st.editFrom?'':`<button type="button" data-editfrom><svg class="svg"><use href="#i-search"/></svg> ${tx('Type')}</button>`)+`</div></div>`;
}
function where(){
 const pops=S.popular.map((p,i)=>`<button type="button" class="chip" data-pop="${i}" aria-pressed="${!!(st.to&&st.to.name===p.name)}">${tx(p.name)}</button>`).join('');
 box.innerHTML=head(tx('Where do you want to go?'),tx('Type a town or place, or tap one below.'))
  +pickup()
  +`<p class="pllbl">${tx('Going to')}</p>`
  +(st.to&&!st.around?`<div class="plpick"><svg class="svg"><use href="#i-route"/></svg><b>${esc(pname(st.to))}</b><button type="button" class="link" data-clearto>${tx('Change')}</button></div>`
    :search('to',T('e.g. Kandy, Nilaveli, the airport'))+`<div class="plact">${mapBtn('to')}</div>`)
  +`<div class="plchips">${pops}</div>`
  +opt('data-around',st.around,'i-sun',tx('Just sightseeing around {area}',{area:S.area}),tx('No fixed place — beaches, temples, the fort…'))
  +(st.err?`<p class="plerr">${st.err}</p>`:'')
  +nav(!!(st.to||st.around));
}
function style(){
 box.innerHTML=head(tx('How will you travel?'),tx('{from} to {to}',{from:pname(st.from),to:pname(st.to)}))
  +opt('data-style="drop"',st.style==='drop','i-arrow',tx('Drop me there'),tx("One way — the van doesn't wait"))
  +opt('data-style="back"',st.style==='back','i-swap',tx('Go and come back the same day'),tx('The van waits and brings you back'))
  +opt('data-style="stay"',st.style==='stay','i-clock',tx('Stay there and come back another day'),tx('The driver stays with you'))
  +(st.style==='stay'?`<div class="plcount"><span>${tx('How many days in total?')}</span><div class="stepper"><button type="button" data-days="-1" aria-label="−">−</button><b>${st.days}</b><button type="button" data-days="1" aria-label="+">+</button></div><small>${tx('{d} days · {n} nights',{d:st.days,n:st.days-1})}</small></div>`:'')
  +nav(!!st.style);
}
function stops(){
 const list=st.stops.map((p,i)=>`<span class="plstop">${esc(pname(p))}<button type="button" data-rmstop="${i}" aria-label="Remove"><svg class="svg"><use href="#i-x"/></svg></button></span>`).join('');
 box.innerHTML=head(st.around?tx('Which places do you want to see?'):tx('Will you visit other places too?'),st.around?'':tx('On the way or after you reach {to}.',{to:pname(st.to)}))
  +opt('data-stopmode="none"',st.stopMode==='none','i-check',st.around?tx('Show us around — we will decide there'):tx('No, just {to}',{to:pname(st.to)}),st.around?tx('We will plan some km for going around'):'')
  +opt('data-stopmode="known"',st.stopMode==='known','i-pin',tx('Yes, I know the places'),tx('Add them — the road km is worked out for you'))
  +(st.stopMode==='known'?`<div class="plstops">${list}${st.stops.length<6?search('stop',T('Add a place'))+`<div class="plact">${mapBtn('stop')}</div>`:''}</div>`:'')
  +(st.around?'':opt('data-stopmode="unsure"',st.stopMode==='unsure','i-map',tx('Yes, but we will decide there'),tx('We will plan some km for going around')))
  +(st.err?`<p class="plerr">${st.err}</p>`:'')
  +nav(!!st.stopMode,steps().length===st.step+1?tx('Show my plans'):'');
}
function time(){
 const O=st.around?AROUND_OPT:STAY_OPT;
 box.innerHTML=head(st.around?tx('How long do you want the van?'):tx('How long will you spend at {to}?',{to:pname(st.to)}),'')
  +O.map(o=>opt(`data-stay="${o.v}"`,st.stay===o.v,o.v?'i-clock':'i-info',tx(o.k),tx(o.s))).join('')
  +nav(st.stay!=null,tx('Show my plans'));
}

/* ---------- working out the plans ---------- */
async function work(){
 const around=st.around,back=around||st.style!=='drop',days=st.style==='stay'?st.days:1;
 const pts=around?[st.from,...st.stops]:[st.from,...st.stops,st.to];
 let km=0,min=0;
 if(pts.length>1){const k=JSON.stringify([pts.map(p=>[p.lat,p.lon]),back]);const r=routeCache[k]||(routeCache[k]=await F.routeVia(pts,back));km=r.km;min=r.min}
 let drive=min/60*ROAD_SLOW;const oneWay=back?km/2:km,notes=[];
 let extra=0,stay=st.stay;
 if(around){
  if(!stay){stay=GUESS_HRS;notes.push(tx('You were not sure how long, so we planned for about {h} hours.',{h:GUESS_HRS}))}
  if(st.stopMode!=='known'){extra=Math.max(20,stay*AROUND_KMH);notes.push(tx('We added about {km} km for going around {area}.',{km:extra,area:S.area}))}
 }else{
  if(st.style==='back'&&!stay){stay=GUESS_HRS;notes.push(tx('You were not sure how long, so we planned for about {h} hours there.',{h:GUESS_HRS}))}
  if(st.stopMode==='unsure'){
   extra=st.style==='stay'?30*days:st.style==='drop'?Math.round(clamp(oneWay*0.1,5,30)):Math.round(clamp(oneWay*0.15,15,50));
   notes.push(tx('You will decide the places there, so we added about {km} km for going around.',{km:extra}));
  }
 }
 const total=Math.round(km+extra);
 if(around&&pts.length<2)drive=extra/25;
 const there=(around?stay:(st.style==='back'?stay:0))+(st.stopMode==='known'?st.stops.length*STOP_HRS:0);
 const hrs=around?Math.max(stay,drive):drive+there;   // sightseeing: the hours they gave are the whole van time
 const rt=R(),plans=[];
 const add=(id,type,x,title,inc)=>{const p=F.price(type,{...x,km:total});if(p.total)plans.push({id,type,x,title,inc,p})};
 const town=oneWay<=TOWN_KM;
 const waitH=half(Math.max(0,hrs-drive));
 if(st.style==='drop'&&!around){
  if(town)add('city1','city',{round:false},tx('Town ride · One-way'),[]);
  else add('long1','long',{round:false,days:1},tx('Long trip · One-way drop'),[]);
 }else if(st.style==='stay'&&!around){
  add('longN','long',{round:true,days,nights:days-1},tx('Long trip · {d} days',{d:days}),[nights(days-1)]);
 }else{
  if(town)add('city','city',{round:true,wait:waitH},tx('Town ride · Return'),[waitH>rt.city.freeWait?tx('{h} hours waiting included',{h:waitH}):tx('First {min} minutes of waiting is free.',{min:rt.city.freeWait*60})]);
  if(total<=rt.day.km*2.5)add('day','day',{hrs:Math.max(rt.day.hrs,half(hrs))},tx('Full day'),[]);
  if(!town||total>=rt.long.minKmDay)add('long','long',{round:true,days:1},tx('Long trip · Return'),[]);
  if(hrs>12&&!around){
   notes.push(tx('This is about {h} hours in one day — a 1-night stay may be more comfortable.',{h:Math.round(hrs)}));
   add('long2','long',{round:true,days:2,nights:1},tx('Long trip · 2 days'),[nights(1)]);
  }
 }
 plans.sort((a,b)=>a.p.total-b.p.total);
 for(const p of plans)p.inc.push(...included(p));
 const best=plans[0];if(best)best.badge='best';
 // not sure about time or places? the full-day package gives freedom for a little more
 const unsure=st.stay===0||st.stopMode==='unsure'||(around&&st.stopMode!=='known');
 const day=plans.find(p=>p.id==='day');
 if(unsure&&day&&day!==best&&day.p.total<=best.p.total*1.15)day.badge='free';
 return {plans,notes,km:total,routeKm:km,min,hrs,extra,back,days};
}
/* "what you get" lines for one plan — so the customer knows what is and isn't covered */
function included(pl){
 const rt=R(),p=pl.p,o=[];
 if(pl.type==='city'){o.unshift(tx('Up to {km} km',{km:p.bill}));o.push(tx('After that: Rs {km} per km · Rs {hr} per waiting hour',{km:rt.city.perKm,hr:rt.city.waitHr}))}
 if(pl.type==='day'){const h=pl.x.hrs;o.unshift(tx('{h} hours and up to {km} km included',{h,km:p.bill}));o.push(tx('After that: Rs {km} per km · Rs {hr} per hour',{km:rt.day.perKm,hr:rt.day.extraHr}))}
 if(pl.type==='long'){
  const L=rt.long,rate=L.perKm;
  o.unshift(tx('Up to {km} km included',{km:p.bill}));
  if(p.bill>p.km+5)o.push(tx('Your trip is about {km} km — you can still travel {free} km more at no extra cost.',{km:p.km,free:p.bill-p.km}));
  o.push(tx('After that: Rs {km} per km',{km:rate}),tx('Highway toll and parking are extra.'));
 }
 return o;
}
async function result(){
 box.innerHTML=head(tx('Your best plans'),'')+`<div class="plwait"><span class="spin"></span>${tx('Working out the road distance…')}</div>`;
 try{st.res=await work()}catch(e){
  box.innerHTML=head(tx('Your best plans'),'')+`<p class="plerr">${tx('Could not work out the road distance. Please check your internet and try again.')}</p>`
   +`<div class="btns plnav"><button class="btn ghost" type="button" data-back><svg class="svg"><use href="#i-left"/></svg> ${tx('Back')}</button><button class="btn" type="button" data-retry>${tx('Try again')}</button></div>`;
  return;
 }
 const r=st.res,route=st.around?tx('Around {area}',{area:S.area}):`${esc(pname(st.from))} ${r.back?'⇄':'→'} ${esc(pname(st.to))}`;
 const via=st.stops.length?`<small>${tx('via {places}',{places:st.stops.map(pname).join(', ')})}</small>`:'';
 const facts=[r.km?tx('about {km} km',{km:r.km}):'',r.hrs?tx('about {h} hours',{h:Math.max(1,Math.round(r.hrs))}):'',r.days>1?tx('{d} days',{d:r.days}):''].filter(Boolean).join(' · ');
 const cards=r.plans.map((pl,i)=>`<div class="plan${pl.badge?' '+pl.badge:''}">`
  +(pl.badge?`<span class="pbadge">${pl.badge==='best'?tx('Lowest price'):tx('More freedom')}</span>`:'')
  +`<div class="phd"><b>${pl.title}</b><span class="pamt">${rs(pl.p.total)}</span></div>`
  +`<ul>${pl.inc.map(x=>`<li><svg class="svg"><use href="#i-check"/></svg><span>${x}</span></li>`).join('')}</ul>`
  +`<button class="btn${pl.badge?'':' ghost'}" type="button" data-choose="${i}">${tx('Choose this plan')}</button></div>`).join('');
 box.innerHTML=head(tx('Your best plans'),'')
  +`<div class="plsum"><b>${route}</b>${via}<span>${facts}</span></div>`
  +(r.notes.length?`<div class="plnotes">${r.notes.map(n=>`<p><svg class="svg"><use href="#i-info"/></svg><span>${n}</span></p>`).join('')}</div>`:'')
  +`<div class="plans">${cards||`<p class="plerr">${tx('Please call or WhatsApp us for this trip.')}</p>`}</div>`
  +`<p class="plfoot">${tx('All plans include the driver and fuel. We confirm the final price on WhatsApp.')}</p>`
  +`<div class="btns plnav"><button class="btn ghost" type="button" data-restart><svg class="svg"><use href="#i-left"/></svg> ${tx('Change answers')}</button></div>`;
}
function choose(i){
 const r=st.res,pl=r.plans[i];if(!pl)return;
 const to=st.around?(st.stops.length?st.stops[st.stops.length-1]:{...st.from,label:T('Around {area}').replace('{area}',S.area)}):st.to;
 F.applyPlan({type:pl.type,round:pl.type==='day'||!!pl.x.round,from:st.from,to,km:r.km,min:Math.round(r.min/(r.back?2:1)),
  via:st.around?st.stops.slice(0,-1).map(pname):st.stops.map(pname),extra:r.extra,
  wait:pl.x.wait,hrs:pl.x.hrs,days:pl.x.days,nights:pl.x.nights});
 close();
 $('#fare').scrollIntoView({block:'start'});
 X.toast(T('Plan added — check the details and book'));
}

/* ---------- place search inside the helper ---------- */
let sugT=0,sugCtl=null;const sug={};
function onInput(e){
 const n=e.target.dataset.q;if(!n)return;
 clearTimeout(sugT);const q=e.target.value.trim(),b=box.querySelector(`.plsug[data-for="${n}"]`);
 if(q.length<3){b.hidden=true;return}
 sugT=setTimeout(async()=>{
  sugCtl?.abort();sugCtl=new AbortController();let list=[],down=false;
  try{list=await F.search(q)}catch(x){down=true}
  if(e.target.value.trim()!==q)return;
  showSug(n,list,true,down?tx('Quick search is busy — tap below to search all Sri Lanka.'):'');
 },350);
}
function showSug(n,list,more,msg){
 const b=box.querySelector(`.plsug[data-for="${n}"]`);if(!b)return;sug[n]=list;
 b.innerHTML=list.map((p,i)=>`<button type="button" data-i="${i}" data-n="${n}"><b>${esc(p.name)}</b><small>${esc([p.kind,p.area].filter(Boolean).join(' · '))}</small></button>`).join('')
  +(msg?`<p class="sugnone">${msg}</p>`:'')
  +(more?`<button type="button" class="sugmore" data-all="${n}"><svg class="svg"><use href="#i-search"/></svg> ${tx(list.length?'Not in the list? Search all Sri Lanka':'Search all Sri Lanka')}</button>`:'');
 b.hidden=false;
}
async function searchAll(n){
 const q=(box.querySelector(`[data-q="${n}"]`)||{}).value?.trim()||'';if(q.length<2)return;
 const b=box.querySelector(`.plsug[data-for="${n}"]`);b.innerHTML=`<p class="sugnone">${tx('Searching all Sri Lanka…')}</p>`;b.hidden=false;
 try{const l=await F.searchAll(q);showSug(n,l,false,l.length?'':tx('Not found — try a nearby town, or choose on the map.'))}
 catch(x){showSug(n,[],false,tx('Search is busy — please try again, or choose on the map.'))}
}
function setPlace(n,p){
 p={...p,label:p.label||p.name};st.err='';
 if(n==='from'){st.from=p;st.editFrom=false}
 if(n==='to'){st.to=p;st.around=false}
 if(n==='stop'&&st.stops.length<6&&!st.stops.some(s=>s.name===p.name))st.stops.push(p);
 draw();
}
/* typed a name but didn't tap the list: take the best match */
async function typed(n){
 const el=box.querySelector(`[data-q="${n}"]`),q=el?el.value.trim():'';
 if(!q)return true;
 const p=await F.guess(q).catch(()=>null);
 if(!p){st.err=tx('"{p}" not found — choose from the list or the map',{p:q});draw();return false}
 if(n==='to'){st.to={...p,label:p.name};st.around=false}else if(n==='from')st.from={...p,label:p.name};else st.stops.push({...p,label:p.name});
 return true;
}

/* ---------- taps ---------- */
async function onClick(e){
 const t=e.target;
 if(t===ov||t.closest('[data-close]')){close();return}
 const sb=t.closest('.plsug button[data-i]');if(sb){const p=sug[sb.dataset.n][+sb.dataset.i];if(p)setPlace(sb.dataset.n,p);return}
 const sa=t.closest('[data-all]');if(sa){searchAll(sa.dataset.all);return}
 if(t.closest('[data-editfrom]')){st.editFrom=true;draw();box.querySelector('[data-q="from"]')?.focus();return}
 const gb=t.closest('[data-gps]');if(gb){
  const keep=gb.innerHTML;gb.disabled=true;gb.textContent=T('Finding you…');
  try{const p=await F.myPlace();st.from={...p,label:p.label||p.name};st.editFrom=false;st.err='';draw()}
  catch(x){X.toast(x.message);gb.disabled=false;gb.innerHTML=keep}
  return}
 const mb=t.closest('[data-map]');if(mb){const n=mb.dataset.map;
  F.pickOnMap(n,p=>setPlace(n,p),n==='from'?(st.from.rough?null:st.from):n==='to'?st.to:(st.stops[st.stops.length-1]||st.to));return}
 if(t.closest('[data-clearto]')){st.to=null;draw();return}
 const pp=t.closest('[data-pop]');if(pp){const p=S.popular[+pp.dataset.pop];setPlace('to',{name:p.name,label:p.name,lat:p.lat,lon:p.lon,area:''});return}
 if(t.closest('[data-around]')){st.around=!st.around;if(st.around){st.to=null;st.style='back'}else st.style='';st.stopMode='';st.stops=[];st.stay=null;draw();return}
 const sy=t.closest('[data-style]');if(sy){st.style=sy.dataset.style;if(st.style!=='stay'){st.step++}draw();return}
 const dd=t.closest('[data-days]');if(dd){st.days=clamp(st.days+ +dd.dataset.days,2,14);draw();return}
 const sm=t.closest('[data-stopmode]');if(sm){st.stopMode=sm.dataset.stopmode;st.err='';if(st.stopMode!=='known'){st.stops=[];st.step++}draw();return}
 const rm=t.closest('[data-rmstop]');if(rm){st.stops.splice(+rm.dataset.rmstop,1);draw();return}
 const sy2=t.closest('[data-stay]');if(sy2){st.stay=+sy2.dataset.stay;st.step++;draw();return}
 if(t.closest('[data-back]')){st.err='';st.step=Math.max(0,st.step-1);draw();return}
 if(t.closest('[data-restart]')){st.step=0;draw();return}
 if(t.closest('[data-retry]')){draw();return}
 const ch=t.closest('[data-choose]');if(ch){choose(+ch.dataset.choose);return}
 if(t.closest('[data-next]')){
  if(st.busy)return;st.busy=true;
  try{for(const n of ['from','to','stop'])if(box.querySelector(`[data-q="${n}"]`)?.value.trim()&&!(await typed(n)))return}
  finally{st.busy=false}
  if(steps()[st.step]==='where'&&!st.to&&!st.around){st.err=tx('Please choose where you are going');draw();return}
  if(steps()[st.step]==='stops'&&st.stopMode==='known'&&!st.stops.length){st.err=tx('Please add at least one place');draw();return}
  st.err='';st.step++;draw();
 }
}

/* language switch: redraw in the new language */
document.addEventListener('vm:lang',()=>{if(ov&&ov.classList.contains('open'))draw()});
document.querySelectorAll('[data-plan]').forEach(b=>b.addEventListener('click',open));
window.VMPlanner={open};
}

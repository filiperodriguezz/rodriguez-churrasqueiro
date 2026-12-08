'use strict';
document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{
  if(!window.confirm(form.dataset.confirm)) event.preventDefault();
}));
const eventForm = document.querySelector('#event-form');
const formatMoney = cents => new Intl.NumberFormat('pt-BR', {style:'currency',currency:'BRL'}).format(cents/100);
if (eventForm) {
  const f = eventForm.elements;
  const shortDate = date => new Intl.DateTimeFormat('pt-BR',{timeZone:'UTC',dateStyle:'short'}).format(date);
  const shortTime = date => date.toISOString().slice(11,16);
  const times = (changed) => {
    if (!f.event_date.value || !f.start.value) return;
    const start = new Date(`${f.event_date.value}T${f.start.value}:00Z`);
    if (Number.isNaN(start.valueOf())) return;
    if (changed === 'end' && f.end.value) {
      let minutes = Number(f.end.value.slice(0,2))*60 + Number(f.end.value.slice(3)) - Number(f.start.value.slice(0,2))*60 - Number(f.start.value.slice(3));
      if (minutes <= 0) minutes += 1440;
      f.duration.value = String(Number((minutes/60).toFixed(10)));
    }
    const arrival = new Date(start.valueOf()-90*60000);
    document.querySelector('#arrival-preview').textContent = `${shortTime(arrival)} em ${shortDate(arrival)}`;
    if (Number(f.duration.value)>0) {
      const end = new Date(start.valueOf()+Math.round(Number(f.duration.value)*60)*60000);
      f.end.value = shortTime(end);
      document.querySelector('#end-preview').textContent = `Término: ${shortTime(end)} em ${shortDate(end)}`;
    }
  };
  ['event_date','start','duration','end'].forEach(key=>f[key].addEventListener('change',()=>times(key)));
  times();
  document.querySelector('#same-address').addEventListener('change',e=>{ if(e.target.checked) f.event_address.value=f.address.value; });
  f.address.addEventListener('input',()=>{ if(document.querySelector('#same-address').checked) f.event_address.value=f.address.value; });
  f.event_address.addEventListener('input',()=>{ if(f.event_address.value!==f.address.value) document.querySelector('#same-address').checked=false; });
  ['assistant','waiter'].forEach(key=>{
    const update=()=>{f[`${key}_qty`].disabled=!f[key].checked; f[`${key}_qty`].required=f[key].checked;if(f[key].checked&&Number(f[`${key}_qty`].value)<1)f[`${key}_qty`].value='1';};
    f[key].addEventListener('change',update);update();
  });
  document.querySelectorAll('[data-other]').forEach(toggle=>{
    const field=f[toggle.dataset.other];
    const wrapper=document.querySelector(`[data-other-field="${toggle.dataset.other}"]`);
    const update=()=>{wrapper.hidden=!toggle.checked;field.disabled=!toggle.checked;};
    toggle.addEventListener('change',update);update();
  });
  if(f.service_value) {
    const update=()=>{
      f.travel_value.disabled=f.travel_mode.value==='included';
      f.deposit_date.required=Number(f.deposit_pct.value)>0;
      const cents=k=>Math.round(Number(f[k].value||0)*100);
      const total=cents('service_value')+(f.travel_mode.value==='separate'?cents('travel_value'):0);
      const deposit=Math.round(total*Number(f.deposit_pct.value||0)/100);
      document.querySelector('#total-preview').textContent=formatMoney(total);
      document.querySelector('#deposit-preview').textContent=formatMoney(deposit);
      document.querySelector('#balance-preview').textContent=formatMoney(total-deposit);
    };
    // Disabled controls are not posted; the server explicitly treats included travel as zero.
    ['service_value','travel_mode','travel_value','deposit_pct'].forEach(k=>f[k].addEventListener('input',update)); update();
  }
  eventForm.addEventListener('submit',e=>{
    times();
    if(!eventForm.reportValidity()) {e.preventDefault();return;}
    if(!f.standard.checked&&!f.assistant.checked&&!f.waiter.checked&&!f.other_services.value.trim()) {
      e.preventDefault();f.standard.focus();alert('Selecione pelo menos um serviço.');return;
    }
    const submitter=e.submitter;
    if(submitter) { submitter.setAttribute('aria-busy','true'); setTimeout(()=>{submitter.disabled=true;},0); }
  });
}
document.querySelectorAll('[data-copy]').forEach(button=>button.addEventListener('click',async()=>{
  const input=document.querySelector('[data-share-link]');
  const status=document.querySelector('.copy-status');
  try { await navigator.clipboard.writeText(input.value);status.textContent='Link copiado.'; }
  catch { input.focus();input.select();status.textContent='Selecione e copie o link acima.'; }
}));
document.querySelector('#search-events')?.addEventListener('input',e=>{
  const term=e.target.value.toLocaleLowerCase('pt-BR');let found=0;
  document.querySelectorAll('[data-event-row]').forEach(row=>{row.hidden=!row.textContent.toLocaleLowerCase('pt-BR').includes(term);if(!row.hidden)found++;});
  document.querySelector('#search-empty').hidden=found>0||!term;
});

// A navegação acompanha a leitura sem esconder campos nem interromper o preenchimento.
const sectionLinks = [...document.querySelectorAll('.form-nav a')];
const sections = [...document.querySelectorAll('[data-form-section]')];
if (sectionLinks.length && sections.length && 'IntersectionObserver' in window) {
  const visibleSections = new Set();
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => entry.isIntersecting ? visibleSections.add(entry.target.id) : visibleSections.delete(entry.target.id));
    const current = sections.filter(section => visibleSections.has(section.id)).pop();
    if (!current) return;
    sectionLinks.forEach(link => {
      if (link.hash === `#${current.id}`) link.setAttribute('aria-current','step');
      else link.removeAttribute('aria-current');
    });
  }, {rootMargin:'-80px 0px -45% 0px',threshold:0});
  sections.forEach(section => observer.observe(section));
}

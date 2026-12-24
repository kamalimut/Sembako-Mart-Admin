document.addEventListener('DOMContentLoaded',()=>{
  const $=s=>document.querySelector(s),$$=s=>document.querySelectorAll(s);

  $('#menuBtn')?.addEventListener('click',()=>$('#nav').classList.toggle('open'));

  $$('form[data-confirm]').forEach(f=>f.addEventListener('submit',e=>{if(!confirm(f.dataset.confirm))e.preventDefault()}));

  $$('input[type=file][data-preview]').forEach(i=>i.addEventListener('change',()=>{if(i.files[0])document.getElementById(i.dataset.preview).src=URL.createObjectURL(i.files[0])}));

  $$('.flash').forEach(f=>setTimeout(()=>f.remove(),5000));

  $$('select[data-auto]').forEach(s=>s.addEventListener('change',()=>s.form.submit()));

  $$('.qty button').forEach(b=>b.addEventListener('click',()=>{const i=b.parentNode.querySelector('input');
i.value=Math.max(1,(+i.value||1)+(+b.dataset.d));
i.dispatchEvent(new Event('change'))}));

  $$('form.auto input[name=qty]').forEach(i=>i.addEventListener('change',()=>i.form.submit()));

  function toast(m){const t=document.createElement('div');
t.className='toast';
t.textContent=m;
document.body.append(t);
setTimeout(()=>t.remove(),2200)}
  $$('form.ajax-cart').forEach(f=>f.addEventListener('submit',async e=>{
    e.preventDefault();
const d=new FormData(f);
d.append('ajax','1');

    try{const j=await (await fetch(f.action,{method:'POST',body:d})).json();

      $$('.cnt').forEach(c=>{c.textContent=j.count;
c.hidden=!j.count});
toast(j.msg)}catch(_){f.submit()}
  }));

  const m=$('#metode');
if(m){const g=()=>{$('#trf').hidden=m.value!=='Transfer';
$('#channel').required=m.value==='Transfer'};
m.addEventListener('change',g);
g()}
});

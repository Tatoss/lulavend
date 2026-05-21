document.addEventListener('DOMContentLoaded',()=>{
  document.querySelectorAll('[data-confirm]').forEach(btn=>btn.addEventListener('click',e=>{if(!confirm(btn.dataset.confirm||'Are you sure?'))e.preventDefault()}));
  document.querySelectorAll('form[data-loading-text]').forEach(form=>form.addEventListener('submit',()=>{
    const btn=form.querySelector('button[type="submit"],button:not([type])'); if(btn){btn.disabled=true;btn.dataset.originalText=btn.innerHTML;btn.innerHTML='<span class="spinner-mini"></span> '+(form.dataset.loadingText||'Processing...');}
    form.classList.add('is-processing');
  }));
  document.querySelectorAll('[data-toast]').forEach(t=>{setTimeout(()=>t.classList.add('show'),80);setTimeout(()=>t.classList.remove('show'),4200);});
  document.querySelectorAll('[data-skeleton]').forEach(el=>{el.classList.add('skeleton-ready');});
});

document.addEventListener('submit',e=>{const b=e.target.querySelector('button[type="submit"],button:not([type])');if(b){b.disabled=true;b.dataset.old=b.textContent;b.textContent='در حال ارسال…';}});
(function(){
 const digits=s=>String(s||'').replace(/[۰-۹]/g,d=>String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d))).replace(/[٠-٩]/g,d=>String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)));
 const raw=v=>digits(v).replace(/[^0-9]/g,'');
 const fmt=n=>Math.max(0,Number(n)||0).toLocaleString('en-US');
 document.querySelectorAll('[data-money-input]').forEach(el=>{
  const format=()=>{const v=raw(el.value);el.value=v?fmt(v):'';};
  el.addEventListener('input',format);el.addEventListener('blur',format);
 });
 const cat=document.getElementById('order-category'),service=document.getElementById('order-service'),qty=document.getElementById('order-quantity');
 if(cat&&service&&qty){
  const options=Array.from(service.options);
  const selected=service.value;
  const refreshCategories=()=>{
   const value=cat.value;
   options.forEach((o,i)=>{if(i===0)return;o.hidden=value!=='0'&&o.dataset.category!==value;});
   if(service.selectedOptions[0]?.hidden){const next=options.find(o=>o.value&& !o.hidden);service.value=next?next.value:'';}
   update();
  };
  const update=()=>{
   const o=service.selectedOptions[0],name=document.getElementById('order-service-name'),desc=document.getElementById('order-service-description'),price=document.getElementById('order-unit-price'),minEl=document.getElementById('order-min'),maxEl=document.getElementById('order-max'),total=document.getElementById('order-total');
   if(!o||!o.value){name.textContent='جزئیات خدمت';desc.textContent='خدمتی در این دسته‌بندی موجود نیست.';price.textContent=minEl.textContent=maxEl.textContent='-';total.textContent='۰ تومان';qty.removeAttribute('min');qty.removeAttribute('max');return;}
   const p=Number(o.dataset.price||0),min=Number(o.dataset.min||0),max=Number(o.dataset.max||0),count=Number(raw(qty.value)||0);
   name.textContent=o.dataset.name||o.textContent;desc.textContent=o.dataset.description||'توضیحی برای این خدمت ثبت نشده است.';
   price.textContent=fmt(p)+' تومان';minEl.textContent=fmt(min);maxEl.textContent=fmt(max);
   qty.min=min;qty.max=max;if(count>max)qty.value=max;if(count>0&&count<min)qty.value=min;
   const q=Number(raw(qty.value)||0);total.textContent=fmt(Math.ceil(q*p/1000))+' تومان';
  };
  cat.addEventListener('change',refreshCategories);service.addEventListener('change',update);qty.addEventListener('input',update);
  if(selected){const chosen=options.find(o=>o.value===selected);if(chosen)cat.value=chosen.dataset.category||'0';}
  refreshCategories();update();
 }
})();




(function(){
 document.querySelectorAll("[data-balance-open]").forEach(button=>button.addEventListener("click",()=>{
  const dialog=document.getElementById(button.dataset.balanceOpen);
  if(dialog){dialog.showModal();const input=dialog.querySelector("[name=amount]");if(input){input.value="";input.focus();}}
 }));
 document.querySelectorAll(".balance-dialog").forEach(dialog=>{
  const close=dialog.querySelector(".balance-dialog-close");
  if(close)close.addEventListener("click",()=>dialog.close());
  dialog.addEventListener("click",event=>{if(event.target===dialog)dialog.close();});
 });
})();


(function(){
 const groups=Array.from(document.querySelectorAll('.sidebar-group'));
 if(!groups.length)return;
 const key='smm-sidebar-open-group';
 const name=g=>(g.querySelector('summary')?.textContent||'').trim();
 let saved=null;
 try{saved=sessionStorage.getItem(key);}catch(e){}
 if(saved){
  groups.forEach(g=>{g.open=name(g)===saved;});
 }
 const persist=()=>{
  const opened=groups.find(g=>g.open);
  try{if(opened)sessionStorage.setItem(key,name(opened));else sessionStorage.removeItem(key);}catch(e){}
 };
 groups.forEach(g=>{
  g.addEventListener('toggle',()=>{
   if(g.open){
    groups.forEach(other=>{if(other!==g)other.open=false;});
   }
   persist();
  });
  g.querySelectorAll('a').forEach(link=>{
   link.addEventListener('click',()=>{
    g.open=true;
    groups.forEach(other=>{if(other!==g)other.open=false;});
    try{sessionStorage.setItem(key,name(g));}catch(e){}
   });
  });
 });
})();;


(function(){
 const groups=Array.from(document.querySelectorAll('.settings-group'));
 groups.forEach(group=>group.addEventListener('toggle',()=>{
  if(group.open)groups.forEach(other=>{if(other!==group)other.open=false;});
 }));
})();


// FAQ accordion: keep every item closed initially and allow only one open item.
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.faq-section').forEach(function (section) {
    const items = section.querySelectorAll('details.faq-item');
    items.forEach(function (item) {
      item.removeAttribute('open');
      item.addEventListener('toggle', function () {
        if (!item.open) return;
        items.forEach(function (other) {
          if (other !== item && other.open) other.open = false;
        });
      });
    });
  });
});


// HTML source formatting for legal content and FAQ editors.
(function(){
 const voidTags=new Set(['area','base','br','col','embed','hr','img','input','link','meta','param','source','track','wbr']);
 const blockTags=new Set(['address','article','aside','blockquote','body','caption','dd','details','dialog','div','dl','dt','fieldset','figcaption','figure','footer','form','h1','h2','h3','h4','h5','h6','header','hr','html','li','main','nav','ol','p','section','summary','table','tbody','td','tfoot','th','thead','tr','ul']);
 function formatHtml(source){
  const tokens=String(source||'').replace(/>\s*</g,'><').match(/<!--[\s\S]*?-->|<![^>]*>|<\?[\s\S]*?\?>|<[^>]+>|[^<]+/g)||[];
  const out=[];let depth=0;
  for(const raw of tokens){const token=raw.trim();if(!token)continue;
   if(token.startsWith('</')){const name=(token.match(/^<\/\s*([\w:-]+)/)||[])[1]?.toLowerCase();if(name&&blockTags.has(name))depth=Math.max(0,depth-1);out.push('  '.repeat(depth)+token);continue;}
   if(token.startsWith('<')){const name=(token.match(/^<\s*([\w:-]+)/)||[])[1]?.toLowerCase();out.push('  '.repeat(depth)+token);if(name&&blockTags.has(name)&&!voidTags.has(name)&&! /\/\s*>$/.test(token))depth++;continue;}
   out.push('  '.repeat(depth)+token);
  }
  return out.join('\n');
 }
 document.querySelectorAll('.html-source-editor, .faq-editor-form textarea[name="answer"], .faq-admin-item textarea[name="answer"]').forEach(el=>{if(el.value.trim())el.value=formatHtml(el.value);});
 document.querySelectorAll('[data-format-html]').forEach(button=>button.addEventListener('click',()=>{const area=button.closest('label')?.querySelector('textarea');if(!area)return;area.value=formatHtml(area.value);area.focus();}));
 document.querySelectorAll('.html-source-editor, .faq-editor-form textarea[name="answer"], .faq-admin-item textarea[name="answer"]').forEach(area=>area.addEventListener('keydown',event=>{if(event.key==='Tab'){event.preventDefault();area.setRangeText('  ',area.selectionStart,area.selectionEnd,'end');}}));
})();


// Live filtering on the public services page and autocomplete on the order form.
(function(){
 const normalize=value=>String(value||'').toLocaleLowerCase('fa').replace(/[ي]/g,'ی').replace(/[ك]/g,'ک').trim();
 const publicSearch=document.getElementById('services-search');
 if(publicSearch){
  const rows=Array.from(document.querySelectorAll('.service-row[data-service-search]'));
  publicSearch.addEventListener('input',()=>{
   const query=normalize(publicSearch.value);let shown=0;
   rows.forEach(row=>{const serviceName=row.querySelector('.service-main h3')?.textContent||row.dataset.serviceSearch||'';const match=normalize(serviceName).includes(query);row.hidden=!match;if(match)shown++;});
   let empty=document.getElementById('services-search-empty');
   if(!empty){empty=document.createElement('p');empty.id='services-search-empty';empty.className='service-search-empty';publicSearch.closest('label')?.parentNode?.insertBefore(empty,document.querySelector('.service-list')?.nextSibling);}
   if(empty)empty.textContent=shown?'': 'خدمتی با این عبارت پیدا نشد.';
   if(empty)empty.hidden=shown>0;
  });
 }
 const input=document.getElementById('order-search'),category=document.getElementById('order-category'),select=document.getElementById('order-service'),results=document.getElementById('order-service-results');
 if(!input||!category||!select||!results)return;
 const options=Array.from(select.options).filter(option=>option.value);
 const close=()=>{results.hidden=true;input.setAttribute('aria-expanded','false');};
 const render=()=>{
  const query=normalize(input.value),cat=category.value;
  const matches=options.filter(option=>(cat==='0'||option.dataset.category===cat)&&(!query||normalize(option.dataset.name||option.textContent).includes(query)));
  results.replaceChildren();
  if(!matches.length){const empty=document.createElement('div');empty.className='service-search-empty';empty.textContent='خدمتی با این عبارت پیدا نشد.';results.append(empty);}
  else matches.slice(0,60).forEach(option=>{
   const button=document.createElement('button');button.type='button';button.className='service-search-option';button.setAttribute('role','option');button.setAttribute('aria-selected',option.value===select.value?'true':'false');
   const name=document.createElement('strong');name.textContent=option.dataset.name||option.textContent;
   const meta=document.createElement('small');meta.textContent='حداقل '+Number(option.dataset.min||0).toLocaleString('fa-IR')+' · حداکثر '+Number(option.dataset.max||0).toLocaleString('fa-IR')+' · '+Number(option.dataset.price||0).toLocaleString('fa-IR')+' تومان برای هر ۱۰۰۰';
   button.append(name,meta);button.addEventListener('click',()=>{select.value=option.value;select.dispatchEvent(new Event('change',{bubbles:true}));input.value=option.dataset.name||option.textContent;close();});results.append(button);
  });
  results.hidden=false;input.setAttribute('aria-expanded','true');
 };
 input.addEventListener('input',render);input.addEventListener('focus',render);
 category.addEventListener('change',()=>{const chosen=options.find(option=>option.value===select.value);if(chosen&&(category.value==='0'||chosen.dataset.category===category.value))input.value=chosen.dataset.name||chosen.textContent;else input.value='';render();});
 select.addEventListener('change',()=>{const chosen=options.find(option=>option.value===select.value);if(chosen)input.value=chosen.dataset.name||chosen.textContent;});
 document.addEventListener('click',event=>{if(!event.target.closest('.order-service-picker'))close();});
 input.addEventListener('keydown',event=>{if(event.key==='Escape')close();if(event.key==='ArrowDown'&&!results.hidden){event.preventDefault();results.querySelector('button')?.focus();}});
 results.addEventListener('keydown',event=>{if(event.key==='Escape'){close();input.focus();}});
 const initial=options.find(option=>option.selected&&option.value);
 if(initial){input.value=initial.dataset.name||initial.textContent;}
 if(!initial&&options.length===1){select.value=options[0].value;input.value=options[0].dataset.name||options[0].textContent;select.dispatchEvent(new Event('change',{bubbles:true}));}
})();

/* Dynamic trust-badge rows in site content settings */
(function(){
 const list=document.getElementById('trust-badge-editor-list'),add=document.getElementById('add-trust-badge');
 if(!list||!add)return;
 const bind=row=>{row.querySelector('.remove-trust-badge')?.addEventListener('click',()=>{if(list.querySelectorAll('.trust-badge-editor-row').length>1)row.remove();else{row.querySelectorAll('input,textarea').forEach(input=>{if(input.type==='checkbox')input.checked=true;else input.value='';});}});};
 list.querySelectorAll('.trust-badge-editor-row').forEach(bind);
 add.addEventListener('click',()=>{const row=list.querySelector('.trust-badge-editor-row')?.cloneNode(true);if(!row)return;row.querySelectorAll('input').forEach(input=>{if(input.type==='checkbox'){input.checked=true;input.name='badge_active['+list.querySelectorAll('.trust-badge-editor-row').length+']';}else input.value='';});row.querySelectorAll('textarea').forEach(area=>area.value='');list.append(row);bind(row);});
 list.closest('form')?.addEventListener('submit',()=>{list.querySelectorAll('.trust-badge-editor-row').forEach((row,index)=>{const checkbox=row.querySelector('input[type="checkbox"][name^="badge_active"]');if(checkbox)checkbox.name='badge_active['+index+']';});});
})();


/* Mobile sidebar drawer controls */
(function(){
 const toggle=document.querySelector('.mobile-menu-toggle');
 const sidebar=document.getElementById('mobile-sidebar');
 const backdrop=document.querySelector('.sidebar-backdrop');
 if(!toggle||!sidebar||!backdrop)return;
 const isMobile=()=>window.matchMedia('(max-width: 850px)').matches;
 const setOpen=open=>{
  const active=Boolean(open)&&isMobile();
  document.body.classList.toggle('mobile-sidebar-open',active);
  toggle.setAttribute('aria-expanded',active?'true':'false');
  toggle.setAttribute('aria-label',active?'بستن منو':'باز کردن منو');
  if(active){
   const first=sidebar.querySelector('summary, a, button');
   if(first)first.focus({preventScroll:true});
  }
 };
 toggle.addEventListener('click',()=>setOpen(!document.body.classList.contains('mobile-sidebar-open')));
 backdrop.addEventListener('click',()=>setOpen(false));
 sidebar.addEventListener('click',event=>{
  if(event.target.closest('a'))setOpen(false);
 });
 document.addEventListener('keydown',event=>{
  if(event.key==='Escape'&&document.body.classList.contains('mobile-sidebar-open')){
   setOpen(false);
   toggle.focus({preventScroll:true});
  }
 });
 window.addEventListener('resize',()=>{if(!isMobile())setOpen(false);},{passive:true});
})();


/* Live filtering for admin user cards */
(function(){
 const input=document.getElementById('user-search');
 const grid=document.querySelector('.user-balance-grid');
 if(!input||!grid)return;
 const cards=Array.from(grid.querySelectorAll('.user-balance-card'));
 const empty=document.getElementById('user-search-empty');
 const normalize=value=>String(value||'')
  .replace(/[۰-۹]/g,d=>String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)))
  .replace(/[٠-٩]/g,d=>String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)))
  .toLocaleLowerCase('fa')
  .replace(/[\s\u200c\u200f]+/g,'')
  .trim();
 const filter=()=>{
  const query=normalize(input.value);
  let visible=0;
  cards.forEach(card=>{
   const haystack=normalize(card.dataset.userSearch||card.textContent);
   const match=!query||haystack.includes(query);
   card.hidden=!match;
   if(match)visible++;
  });
  if(empty)empty.hidden=visible!==0;
 };
 input.addEventListener('input',filter);
 input.addEventListener('search',filter);
 filter();
})();



// Header dropdowns start closed, close each other, and dismiss on outside click or Escape.
(function(){
 const menus=Array.from(document.querySelectorAll('.header-nav-dropdown'));
 menus.forEach(menu=>{
  menu.removeAttribute('open');
  menu.addEventListener('toggle',()=>{
   if(menu.open)menus.forEach(other=>{if(other!==menu)other.open=false;});
  });
  menu.querySelectorAll('a').forEach(link=>link.addEventListener('click',()=>{menu.open=false;}));
 });
 document.addEventListener('click',event=>{
  if(!event.target.closest('.header-nav-dropdown'))menus.forEach(menu=>menu.open=false);
 });
 document.addEventListener('keydown',event=>{
  if(event.key==='Escape')menus.forEach(menu=>menu.open=false);
 });
})();

/* Admin services: modal editing and AJAX CRUD without page reloads. */
(function(){
 const root=document.querySelector('.admin-services-panel');
 if(!root)return;
 const endpoint=window.location.href,dialog=document.getElementById('service-edit-dialog'),editForm=dialog?.querySelector('form'),list=document.getElementById('admin-services-list'),bulk=document.getElementById('services-bulk-delete'),all=document.getElementById('services-select-all'),count=document.getElementById('services-selected-count'),toastRegion=document.getElementById('service-toast-region');
 const escapeHtml=value=>String(value??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
 const money=value=>Number(value||0).toLocaleString('en-US')+' تومان';
 const toast=(message,type='success')=>{if(!toastRegion)return;const item=document.createElement('div');item.className='service-toast '+(type==='error'?'is-error':'is-success');item.textContent=message;toastRegion.append(item);requestAnimationFrame(()=>item.classList.add('is-visible'));setTimeout(()=>{item.classList.remove('is-visible');setTimeout(()=>item.remove(),220);},3400);};
 const selected=()=>Array.from(list?.querySelectorAll('.service-row-check:checked')||[]).map(el=>el.value);
 const updateSelection=()=>{const ids=selected(),checks=Array.from(list?.querySelectorAll('.service-row-check')||[]);checks.forEach(check=>check.closest('tr')?.classList.toggle('is-selected',check.checked));if(bulk)bulk.disabled=!ids.length;if(count)count.textContent=ids.length.toLocaleString('fa-IR')+' خدمت انتخاب شده';if(all){all.checked=checks.length>0&&ids.length===checks.length;all.indeterminate=ids.length>0&&ids.length<checks.length;}};
 const rowHtml=s=>'<tr data-service-row="'+Number(s.id)+'" data-service="'+escapeHtml(JSON.stringify({id:Number(s.id),category_id:Number(s.category_id),name:s.name,description:s.description,price:Number(s.price),min:Number(s.min),max:Number(s.max)}))+'"><td data-label="انتخاب"><input type="checkbox" class="service-row-check" value="'+Number(s.id)+'" aria-label="انتخاب خدمت"></td><td data-label="شناسه">'+Number(s.id)+'</td><td data-label="خدمت" class="service-row-name">'+escapeHtml(s.name)+'</td><td data-label="دسته" class="service-row-category">'+escapeHtml(s.category||'')+'</td><td data-label="قیمت" class="service-row-price">'+money(s.price)+'</td><td data-label="وضعیت">'+(Number(s.active)===1?'فعال':'غیرفعال')+'</td><td data-label="عملیات" class="service-row-actions"><button type="button" class="button secondary service-edit-btn">ویرایش</button> <button type="button" class="button danger service-delete-btn">حذف</button> <a class="service-preview-icon" href="?p=service&id='+Number(s.id)+'" target="_blank" rel="noopener" title="مشاهده صفحه خدمت" aria-label="مشاهده صفحه خدمت"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></a></td></tr>';
 const send=async data=>{const response=await fetch(endpoint,{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},body:data,credentials:'same-origin'});let result;try{result=await response.json();}catch(e){throw new Error('پاسخ سرور قابل خواندن نیست.');}if(!response.ok||!result.success)throw new Error(result.message||'عملیات انجام نشد.');return result;};
 const priceInput=editForm?.elements.namedItem('price');
 const rawPrice=value=>String(value??'').replace(/[٬,\s]/g,'').replace(/[^0-9.]/g,'');
 const formatPrice=value=>{const raw=rawPrice(value);if(!raw)return '';const parts=raw.split('.');return Number(parts.shift()||0).toLocaleString('en-US')+(parts.length?'.'+parts.join(''): '');};
 const openEdit=row=>{try{const s=JSON.parse(row.dataset.service||'{}');Object.entries(s).forEach(([key,value])=>{const input=editForm.elements.namedItem(key);if(input)input.value=value??'';});if(priceInput)priceInput.value=formatPrice(s.price);dialog.showModal();editForm.elements.namedItem('name')?.focus();}catch(e){toast('اطلاعات خدمت قابل بارگذاری نیست.','error');}};
 priceInput?.addEventListener('input',()=>{const start=priceInput.selectionStart??priceInput.value.length, before=priceInput.value.slice(0,start), digitsBefore=rawPrice(before).length;priceInput.value=formatPrice(priceInput.value);let pos=0,seen=0;while(pos<priceInput.value.length&&seen<digitsBefore){if(/[0-9.]/.test(priceInput.value[pos]))seen++;pos++;}priceInput.setSelectionRange(pos,pos);});
 const close=()=>dialog?.close();
 root.addEventListener('click',async event=>{
  const edit=event.target.closest('.service-edit-btn'),del=event.target.closest('.service-delete-btn');
  if(edit){openEdit(edit.closest('tr'));return;}
  if(del){const row=del.closest('tr');if(!confirm('این خدمت حذف شود؟'))return;del.disabled=true;try{const data=new FormData();data.set('_csrf',root.querySelector('[name="_csrf"]').value);data.set('action','delete');data.set('id',row.dataset.serviceRow);const result=await send(data);row.remove();updateSelection();if(!list.querySelector('tr'))list.closest('.tablewrap').insertAdjacentHTML('beforebegin','<p class="muted" id="services-empty-state">موردی برای نمایش وجود ندارد.</p>');toast(result.message);}catch(error){toast(error.message,'error');del.disabled=false;}}
 });
 all?.addEventListener('change',()=>{list.querySelectorAll('.service-row-check').forEach(el=>el.checked=all.checked);updateSelection();});
 list?.addEventListener('change',event=>{if(event.target.matches('.service-row-check'))updateSelection();});
 bulk?.addEventListener('click',async()=>{const ids=selected();if(!ids.length||!confirm('تعداد '+ids.length+' خدمت حذف شود؟'))return;bulk.disabled=true;try{const data=new FormData();data.set('_csrf',root.querySelector('[name="_csrf"]').value);data.set('action','bulk_delete');ids.forEach(id=>data.append('ids[]',id));const result=await send(data);ids.forEach(id=>list.querySelector('[data-service-row="'+id+'"]')?.remove());updateSelection();if(!list.querySelector('tr'))list.closest('.tablewrap').insertAdjacentHTML('beforebegin','<p class="muted" id="services-empty-state">موردی برای نمایش وجود ندارد.</p>');toast(result.message);}catch(error){toast(error.message,'error');updateSelection();}});
 root.querySelector('.admin-service-create-form')?.addEventListener('submit',async event=>{event.preventDefault();const form=event.currentTarget,button=form.querySelector('button[type="submit"]');button.disabled=true;try{const result=await send(new FormData(form));document.getElementById('services-empty-state')?.remove();if(!list){toast('خدمت اضافه شد؛ برای نمایش فهرست صفحه را دوباره باز کنید.');}else list.insertAdjacentHTML('afterbegin',rowHtml(result.service));form.reset();updateSelection();toast(result.message);}catch(error){toast(error.message,'error');}finally{button.disabled=false;}});
 editForm?.addEventListener('submit',async event=>{event.preventDefault();const button=editForm.querySelector('button[type="submit"]');button.disabled=true;try{const payload=new FormData(editForm);payload.set('price',rawPrice(priceInput?.value));const result=await send(payload),row=list.querySelector('[data-service-row="'+result.service.id+'"]');if(row){const s=result.service;row.dataset.service=JSON.stringify({id:Number(s.id),category_id:Number(s.category_id),name:s.name,description:s.description,price:Number(s.price),min:Number(s.min),max:Number(s.max)});row.querySelector('.service-row-name').textContent=s.name;row.querySelector('.service-row-category').textContent=s.category||'';row.querySelector('.service-row-price').textContent=money(s.price);}close();toast(result.message);}catch(error){toast(error.message,'error');}finally{button.disabled=false;}});
 dialog?.querySelectorAll('.service-dialog-close,.service-dialog-cancel').forEach(button=>button.addEventListener('click',close));
 dialog?.addEventListener('click',event=>{if(event.target===dialog)close();});
 updateSelection();
})();
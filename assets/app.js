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

const byId=id=>document.getElementById(id);
const links=Array.from(document.querySelectorAll('a[data-mime]')).filter(a=>['application/pdf','image/png','image/jpeg'].includes(a.dataset.mime));
let pdf, page=1, request=0;
async function show(n){
  const rev=++request;
  page=n;
  byId('prev').disabled=n<=1;
  byId('next').disabled=!pdf||n>=pdf.numPages;
  byId('pages').textContent=pdf?n+' / '+pdf.numPages:'Ảnh';
  if(!pdf)return;
  const sheet=await pdf.getPage(n);
  const viewport=sheet.getViewport({scale:1});
  const scaled=sheet.getViewport({scale:Math.min(1520/viewport.width,2300/viewport.height)});
  const canvas=document.createElement('canvas');
  canvas.width=scaled.width;
  canvas.height=scaled.height;
  await sheet.render({canvasContext:canvas.getContext('2d'),viewport:scaled}).promise;
  if(rev===request)byId('sheet').replaceChildren(canvas);
}
async function openFile(a){
  const rev=++request;
  links.forEach(l=>l.parentElement.classList.toggle('selected',l===a));
  byId('viewer').hidden=false;
  byId('sheet').textContent='Đang tải…';
  byId('save').href=a.parentElement.querySelector('a[download]').href;
  byId('zoom-name').textContent=a.textContent;
  byId('zoom-name').title=a.textContent;
  byId('zoom-icon').className=a.parentElement.querySelector('i').className;
  pdf?.destroy();
  pdf=null;
  try{
    if(a.dataset.mime==='application/pdf'){
      const lib=await import('/pdfjs/pdf.js');
      lib.GlobalWorkerOptions.workerSrc='/pdfjs/worker.js';
      const doc=await lib.getDocument({url:a.href,isEvalSupported:false}).promise;
      if(request!==rev){doc.destroy();return}
      pdf=doc;
    }else{
      const img=new Image();
      img.src=a.href;
      byId('sheet').replaceChildren(img);
    }
    await show(1);
  }catch(err){
    if(rev===request)byId('sheet').textContent='Không xem trước được. Hãy tải tệp để mở.';
  }
}
byId('prev').onclick=()=>show(page-1);
byId('next').onclick=()=>show(page+1);
const zoom=byId('zoom');
function renderZoom(){
  if(!zoom.open)return;
  const sheet=byId('sheet');
  const item=sheet.firstElementChild;
  if(!item){
    byId('paper').textContent=sheet.textContent;
    return;
  }
  const copy=item.cloneNode();
  if(copy.tagName==='CANVAS')copy.getContext('2d').drawImage(item,0,0);
  byId('paper').replaceChildren(copy);
}
new MutationObserver(renderZoom).observe(byId('sheet'),{childList:true});
zoom.addEventListener('close',()=>zoom.querySelector('section').scrollTop=0);
function openZoom(){
  zoom.showModal();
  renderZoom();
}
byId('sheet').onclick=openZoom;
byId('zoom-button').onclick=openZoom;
links.forEach(a=>a.onclick=e=>{e.preventDefault();openFile(a)});
if(links.length)openFile(links[0]);

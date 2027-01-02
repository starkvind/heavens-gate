/* Synthetic browser check. No application server or private data required. */
'use strict';
const {spawn}=require('node:child_process');
const {mkdtempSync,rmSync}=require('node:fs');
const {tmpdir}=require('node:os');
const {join,resolve,dirname,basename}=require('node:path');
const {pathToFileURL}=require('node:url');
const delay=ms=>new Promise(r=>setTimeout(r,ms));
(async()=>{
 const profile=mkdtempSync(join(tmpdir(),'hg-visibility-browser-'));
 const browser=spawn(process.env.CHROME_BIN||'google-chrome',[
  '--headless','--no-sandbox','--disable-gpu','--disable-background-networking',
  '--no-first-run','--allow-file-access-from-files','--remote-debugging-pipe',
  '--user-data-dir='+profile
 ],{stdio:['ignore','ignore','pipe','pipe','pipe'],windowsHide:true});
 let serial=0,buffer='',closed=false;
 const pending=new Map();
 function fail(error){closed=true;for(const p of pending.values())p.reject(error);pending.clear();}
 browser.on('error',fail);
 browser.stdio[3].on('error',fail);
 browser.on('exit',()=>fail(new Error('Browser exited before check completed')));
 browser.stderr.on('data',()=>{});
 browser.stdio[4].on('data',chunk=>{
  buffer+=chunk.toString();
  let end;
  while((end=buffer.indexOf('\0'))>=0){
   const line=buffer.slice(0,end);buffer=buffer.slice(end+1);
   if(!line)continue;
   const reply=JSON.parse(line),p=pending.get(reply.id);
   if(!p)continue;
   pending.delete(reply.id);
   if(reply.error)p.reject(new Error(JSON.stringify(reply.error)));
   else p.resolve(reply.result);
  }
 });
 function send(method,params={},sessionId){
  if(closed)return Promise.reject(new Error('Browser unavailable'));
  const id=++serial;
  return new Promise((resolve,reject)=>{
   pending.set(id,{resolve,reject});
   browser.stdio[3].write(JSON.stringify({id,method,params,sessionId})+'\0');
  });
 }
 let ok=false;
 const timeout=setTimeout(()=>{fail(new Error('Browser check timed out'));browser.kill();},30000);
 try{
  const {targetId}=await send('Target.createTarget',{url:'about:blank'});
  const {sessionId}=await send('Target.attachToTarget',{targetId,flatten:true});
  await send('Page.enable',{},sessionId);
  const fixture=resolve(__dirname,'entity-visibility-browser.html');
  await send('Page.navigate',{url:pathToFileURL(fixture).href},sessionId);
  async function evaluate(expression){
   const answer=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true},sessionId);
   if(answer.exceptionDetails)throw new Error(answer.exceptionDetails.exception?.description||answer.exceptionDetails.text);
   return answer.result.value;
  }
  async function wait(expression){for(let i=0;i<100;i++){if(await evaluate(expression))return;await delay(50);}throw new Error('Missing: '+expression);}
  await wait('document.querySelectorAll("[role=switch]:not(:disabled)").length===11');
  if(!await evaluate('Array.from(document.querySelectorAll("[role=switch]")).every(b=>b.textContent==="" && b.getAttribute("aria-label") && document.getElementById(b.getAttribute("aria-describedby")) && b.title)'))throw Error('Compact switch lost its accessible description');
  if(!await evaluate('Array.from(document.querySelectorAll("tbody .hg-entity-visibility-cell")).every(c=>!c.querySelector("a") && c.nextElementSibling.querySelector(".hg-entity-visibility__history--compact"))'))throw Error('History must remain in the actions cell');
  if(!await evaluate('document.querySelector(\'[data-entity-visibility="character_relation"]\').closest("tr").querySelector(".hg-entity-visibility__history").getAttribute("href")==="/talim?s=admin_relations&visibility_entity=1#relationVisibilityHistory"'))throw Error('Relation history link changed');
  const modal='document.getElementById("hgEntityVisibilityHistoryDialog")';
  const historyReady=modal+'?.open && '+modal+'.querySelector("tbody tr")';
  const cases=[];
  for(const kind of ['character','group','organization','chapter','season','chronicle','item','document','map_poi','timeline_event','character_relation']){
   const node='document.querySelector(\'[data-entity-visibility="'+kind+'"]\')';
   await evaluate(node+'.querySelector("button").click()');
   await wait(node+'.state.editorial_public===false');
   if(await evaluate(node+'.querySelector("button").getAttribute("aria-checked")')!=='false')throw Error('Accessible state lost');
   await evaluate(node+'.querySelector("button").click()');
   await wait(node+'.state.editorial_public===true');
   const history=node+'.closest("tr").querySelector(".hg-entity-visibility__history")';
   await evaluate(history+'.focus({preventScroll:true});'+history+'.click()');
   await wait(historyReady);
   if(!await evaluate(modal+'.querySelector("#hgEntityVisibilityHistoryEntity").textContent.includes('+JSON.stringify(kind)+') && !'+modal+'.querySelector("img") && location.href===window.initialHref'))throw Error('History uses wrong entity, unsafe HTML or navigation: '+kind);
   if(!await evaluate(modal+'.querySelector("tbody").textContent.includes("Synthetic admin")'))throw Error('Audit data missing');
   await evaluate(modal+'.querySelector("button").click()');
   await wait('!'+modal+'.open && document.activeElement==='+history);
   cases.push(kind+' hide/republish and history');
  }
  if(!await evaluate('document.querySelector(\'[data-entity-visibility="chapter"]\').textContent.includes("Oculta por temporada")'))throw Error('Inherited state lost');
  if(!await evaluate('document.querySelector(\'[data-entity-visibility="season"]\').textContent.includes("Oculta por crónica")'))throw Error('Chronicle inherited state lost');
  if(!await evaluate('document.querySelector(\'[data-entity-visibility="chapter"] button\').dataset.inheritedHidden==="true" && document.querySelector(\'[data-entity-visibility="chapter"] button\').title.includes("Oculta por temporada")'))throw Error('Inherited hidden state must remain apparent');
  await evaluate('window.rejectNextWrite=true;document.querySelector(\'[data-entity-visibility="character"] button\').click()');
  await wait('document.querySelector(\'[data-entity-visibility="character"] [role=status]\').dataset.error==="true"');
  if(!await evaluate('document.querySelector(\'[data-entity-visibility="character"]\').state.editorial_public'))throw Error('Failed write falsely changed state');
  if(!await evaluate('document.querySelector(\'[data-entity-visibility="character"] button\').dataset.error==="true" && document.querySelector(\'[data-entity-visibility="character"] button\').title.includes("Fallo sintético")'))throw Error('Write error not shown in compact control');
  await evaluate('window.loseNextResponseAfterWrite=true;document.querySelector(\'[data-entity-visibility="character"] button\').click()');
  await wait('document.querySelector(\'[data-entity-visibility="character"]\').state?.editorial_public===false');
  await evaluate('document.querySelector(\'[data-entity-visibility="character"] button\').click()');
  await wait('document.querySelector(\'[data-entity-visibility="character"]\').state?.editorial_public===true');
  // Refreshes and dynamic row replacement must not duplicate controls/listeners.
  await evaluate('Promise.all([HGEntityVisibility.refresh(document),HGEntityVisibility.refresh(document)])');
  if(await evaluate('document.querySelectorAll("[role=switch]").length')!==11)throw Error('Duplicate switches');
  await evaluate('document.querySelector(\'[data-entity-visibility="group"]\').outerHTML=HGEntityVisibility.markup("group",1);HGEntityVisibility.refresh(document)');
  await wait('document.querySelector(\'[data-entity-visibility="group"]\').state.editorial_public===true');
  const recent='document.getElementById("recentHistory")';
  await evaluate(recent+'.focus({preventScroll:true});'+recent+'.click()');
  await wait(historyReady);
  if(!await evaluate(modal+'.querySelectorAll("tbody tr").length===2 && '+modal+'.querySelector("th").textContent==="Entidad"'))throw Error('Recent history missing');
  await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27},sessionId);
  await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape',windowsVirtualKeyCode:27},sessionId);
  await wait('!'+modal+'.open && document.activeElement==='+recent);
  await evaluate('window.emptyNextHistory=true;'+recent+'.click()');
  await wait(modal+'.querySelector("[role=status]").textContent.includes("Sin decisiones")');
  await evaluate(modal+'.querySelector("button").click()');
  await evaluate('window.rejectNextHistory=true;'+recent+'.click()');
  await wait(modal+'.querySelector("[role=status]").dataset.error==="true"');
  await evaluate(modal+'.querySelector("button").click()');
  const characterHistory='document.querySelector(\'[data-entity-visibility-history="character"][data-entity-id="1"]\')';
  const groupHistory='document.querySelector(\'[data-entity-visibility-history="group"][data-entity-id="1"]\')';
  await evaluate('window.slowNextHistory=true;'+characterHistory+'.click()');
  await evaluate(modal+'.querySelector("button").click();'+groupHistory+'.click()');
  await wait(historyReady);
  await delay(350);
  if(!await evaluate(modal+'.querySelector("#hgEntityVisibilityHistoryEntity").textContent.includes("group") && !'+modal+'.querySelector("#hgEntityVisibilityHistoryEntity").textContent.includes("character")'))throw Error('Stale history response replaced the new dialog');
  await evaluate(modal+'.querySelector("button").click()');
  for(const width of [1280,390]){
   await send('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width<500},sessionId);
   if(!await evaluate('Array.from(document.querySelectorAll("[role=switch]")).every(b=>b.getBoundingClientRect().height>=36 && b.getBoundingClientRect().width>=36)'))throw Error('Unusable switch target');
   if(!await evaluate('Array.from(document.querySelectorAll(".hg-entity-visibility-cell")).every(c=>c.getBoundingClientRect().width<=40)'))throw Error('Visibility column exceeds switch width');
   if(!await evaluate('document.querySelectorAll(".hg-entity-visibility__history--compact").length===11'))throw Error('Duplicate or missing history actions');
   await evaluate('window.scrollTo(0,100);window.beforeHistoryScroll=scrollY;window.longNextHistory=true;'+recent+'.focus({preventScroll:true});'+recent+'.click()');
   await wait(historyReady);
   if(!await evaluate('(()=>{const d='+modal+',r=d.getBoundingClientRect(),body=d.querySelector(".hg-entity-visibility-history-modal__body");return r.width<=innerWidth-30 && r.height<=innerHeight-30 && Math.abs((r.left+r.right)/2-innerWidth/2)<=2 && Math.abs((r.top+r.bottom)/2-innerHeight/2)<=2 && body.scrollHeight>body.clientHeight && d.querySelector("button").getBoundingClientRect().height>=40;})()'))throw Error('History dialog is not centered, bounded and scrollable at '+width);
   await send('Input.dispatchMouseEvent',{type:'mousePressed',x:3,y:3,button:'left',clickCount:1},sessionId);
   await send('Input.dispatchMouseEvent',{type:'mouseReleased',x:3,y:3,button:'left',clickCount:1},sessionId);
   await wait('!'+modal+'.open && document.activeElement==='+recent);
   if(!await evaluate('location.href===window.initialHref && scrollY===window.beforeHistoryScroll'))throw Error('Closing history moved the underlying page');
  }
  await send('Page.navigate',{url:pathToFileURL(fixture).href+'?legacy=1'},sessionId);
  await wait('document.querySelector("[data-entity-visibility-history-fallback]")?.hidden && '+historyReady);
  if(!await evaluate(modal+'.querySelector("#hgEntityVisibilityHistoryEntity").textContent.includes("Relación #1")'))throw Error('Legacy history URL not enhanced');
  console.log(JSON.stringify({ok:true,cases,inheritance:true,writeFailure:true,lostResponseReconciled:true,dynamicRows:true,compactColumns:true,historyModal:true,historyErrors:true,historyRace:true,historyLegacy:true,widths:[1280,390]}));
  ok=true;
 }catch(error){console.error(error.message);process.exitCode=1;}
 finally{
  clearTimeout(timeout);
  try{await Promise.race([send('Browser.close'),delay(1000)]);}catch{}
  browser.kill();
  browser.stdio[3].destroy(); browser.stdio[4].destroy(); browser.stderr.destroy(); browser.unref();
  await delay(200);
  const target=resolve(profile);
  if(dirname(target)===resolve(tmpdir())&&basename(target).startsWith('hg-visibility-browser-')){
   try{rmSync(target,{recursive:true,force:true});}catch{}
  }
 }
 if(!ok)process.exitCode=1;
})();

/* Synthetic browser check. No application server or private data required. */
'use strict';
const {spawn}=require('node:child_process');
const {mkdtempSync,rmSync}=require('node:fs');
const {tmpdir}=require('node:os');
const {join,resolve,dirname,basename}=require('node:path');
const {pathToFileURL}=require('node:url');
const delay=ms=>new Promise(r=>setTimeout(r,ms));
(async()=>{
 const profile=mkdtempSync(join(tmpdir(),'hg-table-browser-'));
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
  const fixture=resolve(__dirname,'admin-table-pointer-browser.html');
  await send('Page.navigate',{url:pathToFileURL(fixture).href},sessionId);
  let report;
  for(let i=0;i<200;i++){
   const {result}=await send('Runtime.evaluate',{
    expression:"(()=>{try{const r=JSON.parse(document.querySelector('#result').textContent);return r.cases?.length===4?r:null}catch{return null}})()",
    returnByValue:true
   },sessionId);
   if(result.value){report=result.value;break;}
   await delay(100);
  }
  console.log(JSON.stringify(report||{error:'No completed browser report'}));
  if(!report?.ok||report.cases.length!==4)throw new Error('Admin table pointer regression failed');
  ok=true;
 }catch(error){console.error(error.message);process.exitCode=1;}
 finally{
  clearTimeout(timeout);
  try{await send('Browser.close');}catch{}
  browser.kill();
  await delay(200);
  const target=resolve(profile);
  if(dirname(target)===resolve(tmpdir())&&basename(target).startsWith('hg-table-browser-')){
   try{rmSync(target,{recursive:true,force:true});}catch{}
  }
 }
 if(!ok)process.exitCode=1;
})();

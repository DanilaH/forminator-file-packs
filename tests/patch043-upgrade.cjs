/* Native WP AJAX after actual 0.4.2 -> 0.4.3 update; two genuine logins. */
const {chromium}=require(process.env.FFP_PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto');
const {execFileSync}=require('node:child_process'); const assert=require('node:assert/strict');
if(process.env.FFP_TEST_LAB!=='1')throw new Error('Disposable lab only');
const f=JSON.parse(fs.readFileSync(process.env.FFP_043_UPGRADE_FIXTURE));
const base=process.env.FFP_TEST_URL; const wp=JSON.parse(process.env.FFP_WP_COMMAND); const out=process.env.FFP_TEST_ARTIFACTS;
const digest=b=>crypto.createHash('sha256').update(b).digest('hex'), checks=[];
const ok=(x,n)=>{assert(x,n);checks.push(n);console.log('PASS '+n)};
const cli=(...args)=>execFileSync(wp[0],[...wp.slice(1),...args],{encoding:'utf8'});
const old=f.old.id,u=f.unfinished.id;
(async()=>{
 const browser=await chromium.launch({headless:true}); const contexts=[];
 const open=async (user,pw)=>{const ctx=await browser.newContext({viewport:{width:1360,height:1000},acceptDownloads:true});contexts.push(ctx);const p=await ctx.newPage();p.setDefaultTimeout(120000);await p.goto(base+'/wp-login.php');await p.locator('#user_login').fill(user);await p.locator('#user_pass').fill(pw);await Promise.all([p.waitForURL(/wp-admin/),p.locator('#wp-submit').click()]);await p.goto(base+'/wp-admin/tools.php?page=file-packs-for-forminator');await p.waitForFunction(()=>window.FILEPAFO&&FILEPAFO.nonce);return p};
 const post=async(p,action,form={})=>{const cfg=await p.evaluate(()=>({url:FILEPAFO.url,nonce:FILEPAFO.nonce}));return p.request.post(cfg.url,{form:{action:'filepafo_'+action,nonce:cfg.nonce,...form}})};
 const data=async(p,action,form={})=>{const r=await post(p,action,form); const j=await r.json();ok(r.ok()&&j.success===true,'Native '+action+' request successful');return j.data};
 const reject=async(p,action,form={})=>{const r=await post(p,action,form);let success=false;try{success=(await r.json()).success===true}catch{}ok(!r.ok()&&!success&&!/attachment/i.test(r.headers()['content-disposition']||''),'Native '+action+' refusal returns no attachment')};
 const drain=async(p,id)=>{for(let i=0;i<100;i++){let v=(await latest(p)).job;if(!v)return;await post(p,'job_status',{job:id})}throw Error('Task cleanup did not finish')};
 const ready=async(p,formId,ids)=>{const j=await data(p,'job_create',{form_id:String(formId),mode:'manual',from:'',to:'',expected_count:String(ids.length)});await data(p,'job_append',{job:j.id,sequence:'0',ids:JSON.stringify(ids)});await data(p,'job_finish',{job:j.id});let s;for(let i=0;i<100;i++){s=await data(p,'job_status',{job:j.id});if(s.status==='review')break}ok(s.status==='review','Actual checked current task');await data(p,'job_start',{job:j.id});for(let i=0;i<100;i++){s=await data(p,'job_status',{job:j.id});if(s.status==='ready')break}ok(s.status==='ready','Current task reaches ready');return s};
 const download=async(p,id,expected)=>{const r=await post(p,'job_file',{job:id,page:'1'});ok(r.ok()&&/application\/zip/i.test(r.headers()['content-type']||'')&&/attachment/i.test(r.headers()['content-disposition']||''),'Native authorized ZIP response');const b=await r.body();ok(b.length===expected.bytes&&digest(b)===expected.sha,'Download exact original ready ZIP bytes');return b};
 const latest=p=>data(p,'job_latest');
 try{
  const a=await open(process.env.FFP_TEST_USER||'lab',process.env.FFP_TEST_PASSWORD); const b=await open('ffp043-old-other',f.other_pass);const stale=await a.context().newPage();await stale.goto(base+'/wp-admin/tools.php?page=file-packs-for-forminator');await stale.waitForFunction(()=>window.FILEPAFO&&FILEPAFO.nonce);
  const oldJ=(await latest(a)).job;ok(oldJ.id===old&&oldJ.status==='ready'&&oldJ.legacy===true&&oldJ.expires===f.old.expires&&oldJ.manifest_available===false,'Legacy ready owner/expiry intact via actual native API');
  await download(a,old,f.old.files['archive-0.zip']);
  await reject(b,'job_file',{job:old,page:'1'});await reject(a,'job_manifest',{job:old});await reject(a,'job_cancel',{job:old});await reject(a,'job_delete',{job:old,confirm_id:u});
  await reject(stale,'job_create',{form_id:String(f.form),mode:'manual',from:'',to:'',expected_count:String(f.ids.length)});
  let again=(await latest(a)).job;ok(again.id===old&&again.expires===oldJ.expires,'Stale tab replacement refused with same legacy owner pointer and TTL');await download(a,old,f.old.files['archive-0.zip']);
  // Real capability loss while a logged-in browser retains its prior nonce.
  try{cli('eval',"get_user_by('id',1)->set_role('subscriber');");await reject(a,'job_file',{job:old,page:'1'});}finally{cli('eval',"get_user_by('id',1)->set_role('administrator');");}
  await a.reload();await a.waitForFunction(()=>window.FILEPAFO&&FILEPAFO.nonce);await download(a,old,f.old.files['archive-0.zip']);
  const undone=(await latest(b)).job;ok(undone.id===u&&undone.status==='restart_required','Other legacy unfinished task explicitly requires restart');await reject(b,'job_append',{job:u,sequence:'1',ids:JSON.stringify([f.ids[3]])});await reject(b,'job_start',{job:u});await reject(b,'job_finish',{job:u});await reject(b,'job_file',{job:u,page:'1'});await data(b,'job_cancel',{job:u});await drain(b,u);
  // User explicitly deletes old archive after verifying its original download.
  await data(a,'job_delete',{job:old,confirm_id:old});await reject(a,'job_file',{job:old,page:'1'});
  await drain(a,old);
  const current=await ready(a,f.form,[f.ids[2],f.ids[3]]);ok(current.id!==old&&current.legacy===false&&current.manifest_available===true,'New current job allowed after explicit old deletion');
  const p=(await data(a,'job_parts',{job:current.id,page:'1'})).rows[0];const r1=await post(a,'job_file',{job:current.id,page:'1'});ok(r1.ok(),'Current archive download succeeds');const first=await r1.body();await reject(stale,'job_create',{form_id:String(f.form),mode:'manual',from:'',to:'',expected_count:String(f.ids.length)});const j2=(await latest(a)).job;ok(j2.id===current.id&&j2.expires===current.expires,'New ready A cannot be implicitly replaced by B; TTL unchanged');
  const r2=await post(a,'job_file',{job:current.id,page:'1'});ok(r2.ok()&&digest(await r2.body())===digest(first),'Current ready archive byte-identical after stale direct create');await data(a,'job_delete',{job:current.id,confirm_id:current.id});await reject(a,'job_file',{job:current.id,page:'1'});await drain(a,current.id);
  fs.writeFileSync(path.join(out,'patch043-upgrade-results.json'),JSON.stringify({count:checks.length,checks},null,2));
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});

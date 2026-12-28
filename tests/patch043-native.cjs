/* Native new list scope, deep links, uncertain network responses and multipart hand-off. */
const {chromium}=require(process.env.FFP_PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
if(process.env.FFP_TEST_LAB!=='1')throw new Error('Disposable lab only');
const f=JSON.parse(fs.readFileSync(process.env.FFP_TEST_FIXTURE)),x=f.patch043,out=process.env.FFP_TEST_ARTIFACTS,base=process.env.FFP_TEST_URL;
const checks=[],check=(v,n)=>{assert(v,n);checks.push(n);console.log('PASS '+n)},same=(a,b,n)=>{assert.deepEqual(a,b,n);checks.push(n);console.log('PASS '+n)};
const hash=b=>crypto.createHash('sha256').update(b).digest('hex');
const slug=base+'/wp-admin/tools.php?page=file-packs-for-forminator';
(async()=>{
 const browser=await chromium.launch({headless:true});let accepting=true;const page=await browser.newPage({viewport:{width:1360,height:1000},acceptDownloads:true});page.setDefaultTimeout(120000);page.on('dialog',d=>accepting?d.accept():d.dismiss());
 const errors=[];page.on('pageerror',e=>errors.push(e.message));
 const id=s=>page.locator('#filepafo-'+s);
 const idle=()=>page.waitForFunction(()=>document.querySelector('#filepafo-app')?.getAttribute('aria-busy')==='false');
 const post=async(action,inputs={})=>{const cfg=await page.evaluate(()=>({url:FILEPAFO.url,nonce:FILEPAFO.nonce}));return page.request.post(cfg.url,{form:{action:'filepafo_'+action,nonce:cfg.nonce,...inputs}})};
 const data=async(action,inputs={})=>{const r=await post(action,inputs);const j=await r.json();assert(r.ok()&&j.success===true,'Native '+action+' failure: '+r.status());return j.data};
 const reject=async(action,inputs={})=>{const r=await post(action,inputs);let s=false;try{s=(await r.json()).success===true}catch{}check(!r.ok()&&!s&&!/attachment/i.test(r.headers()['content-disposition']||''),'Native '+action+' rejected without data/download')};
 const latest=async()=> (await data('job_latest')).job;
 const nativeContext=async(link,form,entry=null)=>{
  const expected=new URL(slug);
  const matches=url=>url.origin===expected.origin&&url.pathname===expected.pathname&&url.searchParams.get('page')==='file-packs-for-forminator'&&url.searchParams.get('fp_form')===String(form)&&(entry===null?!url.searchParams.has('fp_entry'):url.searchParams.get('fp_entry')===String(entry));
  try { await Promise.all([page.waitForURL(matches,{waitUntil:'domcontentloaded'}),link.click()]); }
  catch(error){const actual=new URL(page.url());console.error('NATIVE_CONTEXT_MISMATCH',{sameOrigin:actual.origin===expected.origin,pathMatches:actual.pathname===expected.pathname,pageMatches:actual.searchParams.get('page')==='file-packs-for-forminator',formMatches:actual.searchParams.get('fp_form')===String(form),entryMatches:entry===null?!actual.searchParams.has('fp_entry'):actual.searchParams.get('fp_entry')===String(entry)});throw error;}
 };
 const entries=(form,page=1,search='',attachments='all')=>data('entries',{form_id:String(form),page:String(page),from:'',to:'',search,attachments});
 const select=async form=>{await id('form').selectOption(String(form));await idle();await id('rows').locator('input').first().waitFor()};
 const allPage=async()=>{await id('all').check();await idle()};
 const cancelActive=async()=>{await id('job-cancel').click();await idle();for(let i=0;i<100;i++){let j=await latest();if(!j)return;await post('job_status',{job:j.id});}throw Error('Task cleanup did not finish')};
 try{
  await page.goto(base+'/wp-login.php');await page.locator('#user_login').fill(process.env.FFP_TEST_USER||'lab');await page.locator('#user_pass').fill(process.env.FFP_TEST_PASSWORD);await Promise.all([page.waitForURL(/wp-admin/),page.locator('#wp-submit').click()]);
  const sourceNative=base+'/wp-admin/admin.php?page=forminator-entries&form_type=forminator_forms&form_id='+x.form;await page.goto(sourceNative);
  const formNotice=page.locator('a.filepafo-native-form');await formNotice.waitFor();check((await formNotice.getAttribute('href')).includes('fp_form='+x.form),'Actual native Forminator site-only form notice');
  await nativeContext(formNotice,x.form);await idle();check(await id('form').inputValue()===String(x.form)&&(await id('count').getAttribute('data-count'))==='0','Native form link chooses form without auto export');
  await page.goto(sourceNative);const opening=x.all.at(-1);const nativeRow=page.locator('tr.sui-accordion-item[data-entry-id="'+opening+'"]');await nativeRow.waitFor();const desktopIndicator=nativeRow.locator('.sui-accordion-open-indicator:not(.fui-mobile-only):visible');await desktopIndicator.waitFor();check(await desktopIndicator.count()===1,'One visible native desktop row toggle for exact submission');await desktopIndicator.click();
  const detail=nativeRow.locator('xpath=following-sibling::tr[1]').locator('a[href*="fp_entry="]');await detail.waitFor();check((await detail.getAttribute('href')).includes('fp_entry='+opening),'Actual upstream detail iterator includes exact entry action');
  await nativeContext(detail,x.form,opening);await idle();check(await id('form').inputValue()===String(x.form)&&(await id('count').getAttribute('data-count'))==='1'&&await id('rows').locator('input[data-entry="'+opening+'"]').isChecked(),'Native clicked entry context selects exact persisted entry, no export');
  check(await id('job').isHidden(),'Native link does not start a task');
  await page.goto(slug+'&fp_form='+x.form+'&fp_entry='+x.cross_id);await idle();check(await page.evaluate(()=>FILEPAFO.context.invalid===true)&&await id('preview-button').isDisabled(),'Cross-form native GET hint rejected before selection/action');
  await page.goto(slug);await idle();await select(x.form);
  for(const key of ['from','to','period']) await reject('entries',{form_id:String(x.form),page:'1',[key+'[]']:'unexpected'});
  for(const key of ['from','to']) await reject('job_create',{form_id:String(x.form),mode:'manual',expected_count:'1',[key+'[]']:'unexpected'});
  check((await latest())===null,'Malformed array date/period inputs never create a saved task');
  // API reference answers across real native saved rows, not one visible page.
  const p1=await entries(x.form,1),p2=await entries(x.form,2);same([...p1.entries,...p2.entries].map(r=>r.id).sort((a,b)=>a-b),x.all.slice().sort((a,b)=>a-b),'Unfiltered list spans both actual pages');
  const found=await entries(x.form,1,'NEEDLE-ALPHA','all');same(found.entries.map(r=>r.id).sort((a,b)=>a-b),x.matches.map(r=>r.id).sort((a,b)=>a-b),'Search all scoped persisted candidate rows');
  check(found.period_total===x.all.length&&found.total===x.matches.length,'Filtered count and entire applied period total separate');
  for (const row of found.entries){const ref=x.matches.find(r=>r.id===row.id);same([row.attachment_count,row.attachment_available,row.attachment_unavailable],[ref.refs,ref.available,ref.unavailable],'Truthful direct/missing upload refs #'+row.id);}
  for(const filter of ['with','without']){const filtered=await entries(x.form,1,'NEEDLE-ALPHA',filter);same(filtered.entries.map(r=>r.id).sort((a,b)=>a-b),x.matches.filter(r=>filter==='with'?r.refs>0:r.refs===0).map(r=>r.id).sort((a,b)=>a-b),'Native '+filter+' filters saved refs not availability');check(filtered.period_total===x.all.length,'Entire period count retained');}
  const wrong=await entries(x.form,1,String(x.cross_id),'all');check(wrong.entries.length===0,'Exact ID from another form never shown in scoped list');
  await reject('entries',{form_id:String(f.large_cap.form),page:'1',from:'',to:'',search:'LARGE',attachments:'all'});
  const exact=await entries(f.large_cap.form,1,String(f.large_cap.id),'all');check(exact.entries.length===1&&exact.entries[0].id===f.large_cap.id,'Exact ID lookup bypasses bounded full search, no cross-form data');
  // Real repeater frontend evidence exists from earlier suite across six modes.
  for(const mode of ['single','single-media','multiple','multiple-media','ajax','ajax-media']){const rep=JSON.parse(fs.readFileSync(path.join(out,'repeater-'+mode+'-fixture.json')));const r=await entries(rep.form,1,'REPEATER-TEST','with');check(r.entries.length===1&&r.entries[0].id===rep.entry&&r.entries[0].attachment_count===2*rep.files_per_row&&r.entries[0].attachment_available===2*rep.files_per_row&&r.entries[0].attachment_unavailable===0,'Actual persisted repeated upload references: '+mode)}
  // Selected row hidden by text query stays checked in selection, and clear list filters restores it.
  let first=id('rows').locator('input[type=checkbox]').first();await first.check();let selected=await id('count').getAttribute('data-count');check(selected==='1','Real selected row before filtering');
  await id('entry-search').fill('no-such-needle-p43');await id('entry-search').press('Enter');await idle();check((await id('count').getAttribute('data-count'))==='1'&&await id('filter-note').isVisible(),'Search preserves selection and shows separate scope');
  await id('entry-clear').click();await idle();check((await id('count').getAttribute('data-count'))==='1','Clearing list filters does not clear selected export');await id('entry-search').fill('NEEDLE-ALPHA');await id('entry-filter').click();await idle();await id('select-period').click();check((await id('count').getAttribute('data-count'))===String(x.all.length),'Select all period uses all scoped entries, not filtered list');await id('clear').click();await id('entry-clear').click();await idle();await id('rows').locator('input[type=checkbox]').first().check();
  // Form search not matching current form must preserve active form/selection.
  await id('form-search').locator('summary').click();await id('search').fill('P43 unrelated form');await id('search-button').click();await idle();check(await id('form').inputValue()===String(x.form)&&(await id('count').getAttribute('data-count'))==='1','Form search preserves active form and selection');
  accepting=false;await id('form').selectOption(String(x.cross_form));await idle();check(await id('form').inputValue()===String(x.form)&&(await id('count').getAttribute('data-count'))==='1','Dismissing actual form-switch confirmation keeps selection');accepting=true;
  await id('search').fill('');await id('search-button').click();await idle();await id('clear').click();await select(f.large.form);
  // Lost create response: issue real server request, observe committed JSON, abort delivery only.
  let lost=null,createCount=0;const faultCreate=async route=>{const params=new URLSearchParams(route.request().postData()||'');if(params.get('action')==='filepafo_job_create'){createCount++;if(!lost){const resp=await route.fetch();const j=await resp.json();assert(resp.ok()&&j.success===true,'Committed create witness');lost=j.data.id;return route.abort('failed')}}return route.continue()};
  await page.route('**/wp-admin/admin-ajax.php',faultCreate);await id('select-period').click();await id('preview-button').click();await id('job-recover').waitFor();check(lost&&createCount===1,'Actual committed create response deliberately lost, no blind duplicate request');await id('job-recover').click();await idle();check((await latest()).id===lost&&createCount===1,'Explicit native recovery discovers exactly committed server task');await page.unroute('**/wp-admin/admin-ajax.php',faultCreate);await cancelActive();
  // Lost append after actual first sequence accepted; no partial finish or automatic job_create.
  await page.reload();await idle();await select(f.large.form);for(let i=0;i<5;i++){await allPage();if(i<4){await id('next').click();await idle()}}
  check((await id('count').getAttribute('data-count'))==='101','Manual >100 across pages frozen before upload');
  let appendLost=null,appendCount=0,finishCount=0,creationCount=0;const faultAppend=async route=>{const q=new URLSearchParams(route.request().postData()||'');const a=q.get('action');if(a==='filepafo_job_create')creationCount++;if(a==='filepafo_job_finish')finishCount++;if(a==='filepafo_job_append'){appendCount++;if(!appendLost){const resp=await route.fetch();const j=await resp.json();assert(resp.ok()&&j.success===true,'Committed chunk witness');appendLost=j.data.id;return route.abort('failed')}}return route.continue()};
  await page.route('**/wp-admin/admin-ajax.php',faultAppend);await id('preview-button').click();await id('job-recover').waitFor();check(appendLost&&appendCount===1&&creationCount===1&&finishCount===0,'Actual first committed chunk response lost; no implicit incomplete finish');await id('job-recover').click();await idle();const recovery=await latest();check(recovery.id===appendLost&&recovery.status==='selecting'&&recovery.next_sequence===1&&recovery.total===100&&appendCount===1&&finishCount===0,'Explicit reconciliation retains committed chunk and restart/cancel state');await page.unroute('**/wp-admin/admin-ajax.php',faultAppend);await reject('job_finish',{job:appendLost});await cancelActive();
  // Direct complete batch creates >=3 independently downloadable parts and real final manifest.
  const j=await data('job_create',{form_id:String(x.batch_form),mode:'manual',from:x.day,to:x.day,expected_count:String(x.batch_ids.length)});
  await data('job_append',{job:j.id,sequence:'0',ids:JSON.stringify(x.batch_ids)});const duplicate=await data('job_append',{job:j.id,sequence:'0',ids:JSON.stringify(x.batch_ids)});check(duplicate.total===x.batch_ids.length&&duplicate.next_sequence===1,'Committed exact sequence retry idempotent');await reject('job_append',{job:j.id,sequence:'0',ids:JSON.stringify(x.batch_ids.slice().reverse())});await data('job_finish',{job:j.id});
  let s;for(let i=0;i<100;i++){s=await data('job_status',{job:j.id});if(s.status==='review')break}check(s.status==='review'&&s.total===x.batch_ids.length,'Batch checked complete exact selection');await data('job_start',{job:j.id});for(let i=0;i<100;i++){s=await data('job_status',{job:j.id});if(s.status==='ready')break}
  check(s.status==='ready'&&s.parts>=3&&s.completed_parts===s.parts&&s.manifest_available===true,'Actual >=3 committed parts and manifest available');check(/^[a-f0-9]{32}$/.test(s.batch_id)&&s.batch_id!==j.id,'Independent public batch ID not auth task ID');
  await page.reload();await id('job-result').waitFor();await id('job-manifest').waitFor();check((await id('job-batch').textContent()).includes(s.batch_id),'Actual restored native UI shows matching batch identity');
  const d=page.waitForEvent('download');await id('job-manifest').focus();await page.keyboard.press('Enter');const dl=await d;check(dl.suggestedFilename()==='file-packs-'+s.batch_id+'-manifest.json','Actual native manifest suggested filename groups the batch');const manifestPath=path.join(out,'patch043-batch-manifest.json');await dl.saveAs(manifestPath);const manifest=JSON.parse(fs.readFileSync(manifestPath));check(!JSON.stringify(manifest).includes(j.id),'Manifest does not expose private job identifier');
  // Browser downloads each actual ready ZIP independently; Python verifies all.
  const partRows=await data('job_parts',{job:j.id,page:'1'});check(partRows.rows.length===s.parts,'Native actual listed all committed fixture parts');
  const savedParts=[];for(let i=0;i<s.parts;i++){const response=await post('job_file',{job:j.id,page:String(i+1)});assert(response.ok());const disposition=response.headers()['content-disposition']||'';check(disposition.includes(partRows.rows[i].name)&&!disposition.includes(j.id),'Actual part attachment filename is stable and not the private task ID');const bytes=await response.body();let file=path.join(out,'patch043-part-'+String(i+1).padStart(4,'0')+'.zip');fs.writeFileSync(file,bytes);savedParts.push({number:i+1,path:file,sha256:hash(bytes),size:bytes.length})}
  const evidence=path.join(out,'patch043-parts-fixture.json');fs.writeFileSync(evidence,JSON.stringify({savedParts,manifestPath,batch:s.batch_id,expected:x.batch_ids,attachmentHash:x.batch_hash,day:x.day}));execFileSync('python3',[path.join(__dirname,'patch043-parts-verify.py'),evidence],{stdio:'inherit'});check(true,'Independent ZIP/CSV/JSON/manifest oracle');
  await select(f.large.form);await id('select-period').click();let blockedCreate=0;const staleIntent=async route=>{if(new URLSearchParams(route.request().postData()||'').get('action')==='filepafo_job_create')blockedCreate++;return route.continue()};await page.route('**/wp-admin/admin-ajax.php',staleIntent);await id('preview-button').click();await idle();check(blockedCreate===0&&await id('job-result').isVisible()&&await page.evaluate(()=>document.activeElement.id)==='filepafo-job-cancel','Ready predecessor blocks native new saved intent, focuses explicit deletion without replacing A');await page.unroute('**/wp-admin/admin-ajax.php',staleIntent);const fresh=(await latest());check(fresh.id===j.id&&fresh.expires===s.expires,'Original batch TTL and ID intact after new intent');
  await page.setViewportSize({width:390,height:844});await id('job-result').waitFor();check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Actual narrow ready batch layout fits viewport');await id('job').screenshot({path:path.join(out,'patch043-ready-mobile.png')});

  // Real narrow keyboard traversal with the previous-ready notification still present.
  check(await id('notification').isVisible(),'Previous-ready toast remains present during narrow keyboard reachability');
  const countParts=await id('job-parts').locator('button').count();check(countParts===s.parts&&countParts>=5,'All saved part controls rendered on narrow screen');
  const reachable=new Set();
  const recordFocus=async()=>{
   let focused=await page.evaluate(()=>{const a=document.activeElement,part=a.closest('#filepafo-job-parts li');return {key:a.id==='filepafo-job-cancel'?'delete':a.id==='filepafo-job-manifest'?'manifest':part&&a.tagName==='BUTTON'?'part-'+Array.from(part.parentNode.children).indexOf(part):'',top:a.getBoundingClientRect().top,bottom:a.getBoundingClientRect().bottom,toastTop:document.getElementById('filepafo-notification').getBoundingClientRect().top}});
   if(!focused.key||reachable.has(focused.key))return;
   // Native keyboard focus scrolls. If fixed chrome obscures the target, exercise real wheel scroll.
   let delta=focused.top<50?focused.top-100:focused.bottom>Math.min(824,focused.toastTop-12)?focused.bottom-Math.min(774,focused.toastTop-35):0;
   if(delta){await page.mouse.move(190,420);await page.mouse.wheel(0,delta);}
   await page.waitForFunction(()=>{const a=document.activeElement,r=a.getBoundingClientRect(),x=r.left+r.width/2,y=r.top+r.height/2;if(x<0||x>=innerWidth||y<0||y>=innerHeight)return false;const hit=document.elementFromPoint(x,y);return !!hit&&(hit===a||a.contains(hit));},{},{timeout:5000});
   check(await page.evaluate(()=>document.activeElement.matches(':focus-visible')),'Real narrow keyboard focus and unobscured hit target: '+focused.key);reachable.add(focused.key);
  };
  // Existing stale-attempt action naturally focused Delete. Shift+Tab visits actual native controls.
  check(await page.evaluate(()=>document.activeElement.id==='filepafo-job-cancel'),'Ready warning focuses native Delete on mobile');
  await page.keyboard.press('Shift+Tab');await page.keyboard.press('Tab');await recordFocus();
  for(let i=0;i<30&&reachable.size<countParts+2;i++){await page.keyboard.press('Shift+Tab');await recordFocus();}
  same([...reachable].sort(),['delete','manifest',...Array.from({length:countParts},(_,i)=>'part-'+i)].sort(),'All five parts, manifest and delete reachable by actual mobile keyboard despite toast');
  await page.screenshot({path:path.join(out,'patch043-ready-mobile-keyboard.png')});
  await cancelActive();await reject('job_file',{job:j.id,page:'1'});check(errors.length===0,'No client-side JS exceptions');
  fs.writeFileSync(path.join(out,'patch043-native-results.json'),JSON.stringify({checks,count:checks.length},null,2));
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});

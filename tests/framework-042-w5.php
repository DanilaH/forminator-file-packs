<?php
// Disposable synthetic QA probe only; not packaged.
if (!defined('WP_CLI') || !WP_CLI || getenv('FFP_TEST_LAB') !== '1') throw new RuntimeException('lab only');
use ForminatorFilePacks\Jobs;
use ForminatorFilePacks\Adapter;
use ForminatorFilePacks\Package;
function verify($condition, $message) { echo ($condition ? 'PASS ' : 'DEFECT ') . $message . PHP_EOL; }
function deny(callable $fn) { try {$fn(); return false;} catch (RuntimeException $e) {return true;} }
function statefile($id) {return Package::private_root().'/export-'.$id.'/state.json';}
function state($id) {return json_decode(file_get_contents(statefile($id)), true, 512, JSON_THROW_ON_ERROR);}
function fixture() {
    $id=Forminator_API::add_form('Synthetic W5 form',[],['formName'=>'Synthetic W5 form','form-type'=>'default','store_submissions'=>'1']);
    if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
    Forminator_API::add_form_field($id,'text',['field_label'=>'Token','required'=>'true']);
    $entry=Forminator_API::add_form_entry($id,[['name'=>'text-1','value'=>'synthetic-site-'.get_current_blog_id()]]);
    if (is_wp_error($entry)) throw new RuntimeException($entry->get_error_message());
    return [$id,$entry];
}
function ready($id) {
  for ($i=0;$i<15;$i++) {
     $s=Jobs::status($id);
     if ($s['status']==='review') Jobs::command($id,'start',false);
     elseif ($s['status']==='ready') return;
     elseif ($s['status']==='error') throw new RuntimeException('task error: '.$s['error']);
     Jobs::run($id);
  }
  throw new RuntimeException('task failed to become ready');
}
$phase=getenv('FFP_PHASE'); $lab=getenv('RUNNER_TEMP').'/w5-fixtures.json';
wp_set_current_user(1);
if ($phase==='seed') {
  [$form,$entry]=fixture();
  $j=Jobs::create($form,'all'); $id=$j['id'];
  ready($id);
  $s=Jobs::status($id);
  verify($s['status']==='ready' && $s['built']===1, 'native saved export ready blog '.get_current_blog_id());
  $zip=dirname(statefile($id)).'/archive-0.zip';
  $z=new ZipArchive(); if ($z->open($zip)!==true) throw new RuntimeException('archive unreadable');
  $d=$z->getFromName('data.json'); $z->close();
  verify(str_contains($d,'synthetic-site-'.get_current_blog_id()),'archive own blog data');
  $all=is_file($lab)?json_decode(file_get_contents($lab),true):[];
  $all[(string)get_current_blog_id()]=['form'=>$form,'entry'=>$entry,'job'=>$id,'archive_sha'=>hash_file('sha256',$zip)];
  file_put_contents($lab,json_encode($all));
} elseif ($phase==='isolation') {
  $all=json_decode(file_get_contents($lab),true);
  $mine=$all[(string)get_current_blog_id()]; $other=$all['1']; $id=$mine['job'];
  verify(Jobs::latest()['id']===$id,'same owner latest pointer scoped to blog');
  verify(deny(fn()=>Jobs::status($other['job'])),'same owner cross-blog status denied');
  verify(deny(fn()=>Jobs::parts($other['job'],1)),'same owner cross-blog part list denied');
  $hash=hash_file('sha256',statefile($other['job']));
  Jobs::run($other['job']); verify(hash_file('sha256',statefile($other['job']))===$hash,'wrong-blog cron cannot alter other state');
  verify(deny(fn()=>Jobs::command($other['job'],'cancel')),'same owner other blog cancel denied');
  $uid=wp_insert_user(['user_login'=>'w5-subscriber','user_pass'=>wp_generate_password(),'role'=>'subscriber','user_email'=>'w5-synthetic@example.test']);
  if (is_wp_error($uid)) throw new RuntimeException($uid->get_error_message());
  wp_set_current_user($uid);
  verify(deny(fn()=>Adapter::authorize()),'subscriber denied');
  $user=get_user_by('id',$uid); $cap=Adapter::capability(); $user->add_cap($cap);
  wp_set_current_user(0);wp_set_current_user($uid);
  // Actual Forminator capability may be a delegated meta cap: test and report.
  $granted=!deny(fn()=>Adapter::authorize()); verify($granted,'explicit resolved capability grant allows adapter');
  if ($granted) verify(deny(fn()=>Jobs::status($id)),'different authorized owner cannot read ready task');
  $user->remove_cap($cap);wp_set_current_user(0);wp_set_current_user($uid);
  verify(deny(fn()=>Adapter::authorize()),'revoked capability denied');
  wp_set_current_user(1);
  $path=statefile($id);$raw=file_get_contents($path);$s=state($id);$s['version']='0.4.1';
  file_put_contents($path,json_encode($s));
  verify(deny(fn()=>Jobs::status($id)),'ready preceding version rejected by exact-version guard');
  verify(deny(fn()=>Jobs::download($id,0)),'old-version ready archive inaccessible');
  verify(file_exists(dirname($path).'/archive-0.zip'),'old-version ready archive still retained');
  // Restore test checkpoint; this simulated version mismatch did not alter shipped PHP or source entries.
  file_put_contents($path,$raw);
  verify(Jobs::status($id)['status']==='ready','restored exact task version ready');
  verify(hash_file('sha256',dirname($path).'/archive-0.zip')===$mine['archive_sha'],'ready bytes unchanged after synthetic version mismatch');
  $s=state($id);$s['expires']=time()-1;file_put_contents($path,json_encode($s));
  Jobs::run($id);
  verify(!is_dir(dirname($path)),'expired owned task cleaned');
  verify(is_file(statefile($other['job'])),'expiry cleanup preserves other blog task');
  [$form,$entry]=[$mine['form'],$mine['entry']];
  verify(Adapter::entry($form,$entry)->entry_id==$entry,'synthetic Forminator source remains intact');
  // New ready task for network uninstall semantics.
  $j=Jobs::create($form,'all'); ready($j['id']);
  $all[(string)get_current_blog_id()]['job']=$j['id'];file_put_contents($lab,json_encode($all));
} elseif ($phase==='uninstall') {
  $all=json_decode(file_get_contents($lab),true);
  // A true network uninstall is allowed to delete plugin-owned exports from all blogs.
  Jobs::uninstall();
  foreach ($all as $blog=>$f) {
    switch_to_blog((int)$blog);
    verify(!is_file(statefile($f['job'])),'network uninstall removes own task blog '.$blog);
    verify(!get_user_meta(1,'_filepafo_export_'.$blog,true),'network uninstall removes own pointer blog '.$blog);
    verify(!wp_next_scheduled('filepafo_export_step',[$f['job']]),'network uninstall clears exact job callback blog '.$blog);
    verify(!wp_next_scheduled('filepafo_export_gc'),'network uninstall clears GC callback blog '.$blog);
    restore_current_blog();
  }
} elseif ($phase==='postuninstall') {
  $all=json_decode(file_get_contents($lab),true);
  $f=$all[(string)get_current_blog_id()];
  verify(Adapter::entry($f['form'],$f['entry'])->entry_id==$f['entry'],'fresh blog context after cleanup preserves Forminator source blog '.get_current_blog_id());
  verify(!is_file(statefile($f['job'])),'fresh blog context old export remains absent');
} else throw new RuntimeException('unknown phase');

<?php
/** Actual filesystem checkpoint fault during disposable manual append. */
namespace ForminatorFilePacks {
 function rename($from,$to,...$rest) {
  if ( ! empty($GLOBALS['p43_fail_marker']) && $to===$GLOBALS['p43_fail_marker'] ) { return false; }
  return \rename($from,$to,...$rest);
 }
}
namespace {
 use ForminatorFilePacks\Jobs;use ForminatorFilePacks\Package;
 if(!defined('WP_CLI')||!WP_CLI||getenv('FFP_TEST_LAB')!=='1'){throw new RuntimeException('Disposable lab only');}
 wp_set_current_user(1); $f=json_decode(file_get_contents(getenv('FFP_TEST_FIXTURE')),true)['patch043']; $checks=array();
 function intent_ok($v,$label){if(!$v){throw new RuntimeException($label);} $GLOBALS['checks'][]=$label;echo 'PASS '.$label."\n";}
 function intent_reject($fn,$label){try{$fn();}catch(RuntimeException $e){intent_ok(true,$label);return;}throw new RuntimeException('Expected failure: '.$label);}
 function intent_remove($id){Jobs::command($id,'cancel');for($i=0;$i<200;++$i){Jobs::run($id);if(!is_dir(Package::private_root().'/export-'.$id)){return;}}throw new RuntimeException('Cleanup did not finish');}
 intent_ok(Jobs::latest()===null,'No predecessor for isolated append intent');
 $ids=array_slice($f['all'],0,4);
 intent_reject(static fn()=>Jobs::create($f['form'],'manual','','',0),'Manual expected_count zero rejected');
 $task=Jobs::create($f['form'],'manual','','',3);$id=$task['id'];$dir=Package::private_root().'/export-'.$id;
 intent_reject(static fn()=>Jobs::append($id,0,array($f['cross_id'])),'Cross-form manual append refused');
 intent_reject(static fn()=>Jobs::append($id,0,$ids),'Manual append cannot exceed frozen expected_count');
 $GLOBALS['p43_fail_marker']=$dir.'/seen-'.$ids[1].'.json';
 try{intent_reject(static fn()=>Jobs::append($id,0,array($ids[0],$ids[1])),'Real native write fault after first marker');}finally{unset($GLOBALS['p43_fail_marker']);}
 $pending=Jobs::status($id);intent_ok('selecting'===$pending['status']&&0===$pending['total']&&0===$pending['next_sequence']&&is_file($dir.'/intent-0.json')&&is_file($dir.'/seen-'.$ids[0].'.json')&&!is_file($dir.'/ids-0.json'),'Intent persisted before marker; partial checkpoint not committed');
 intent_reject(static fn()=>Jobs::command($id,'finish'),'Unsettled intent blocks finish');
 intent_reject(static fn()=>Jobs::append($id,0,array($ids[0],$ids[2])),'Same-count altered retry refuses frozen intent');
 $same=Jobs::append($id,0,array($ids[0],$ids[1]));intent_ok(2===$same['total']&&1===$same['next_sequence']&&!file_exists($dir.'/intent-0.json'),'Identical retry commits both intended IDs once despite actual partial marker');
 $retry=Jobs::append($id,0,array($ids[0],$ids[1]));intent_ok(2===$retry['total']&&1===$retry['next_sequence'],'Exact committed retry does not duplicate count');
 $snapshot=static function()use($dir){$out=array();foreach(scandir($dir) as $file){if($file==='.'||$file==='..'){continue;}$path=$dir.'/'.$file;if(is_file($path)){$out[$file]=hash_file('sha256',$path);} else {$out[$file]='directory';}}ksort($out);return $out;};
 $before=$snapshot();intent_reject(static fn()=>Jobs::append($id,1,array($ids[0],$ids[1])),'New all-duplicate sequence refused');
 intent_reject(static fn()=>Jobs::append($id,1,array($ids[1],$ids[0])),'Repeated new all-duplicate reversed sequence refused');
 intent_reject(static fn()=>Jobs::append($id,1,array($ids[0])),'Repeated duplicate-only single-ID sequence refused');
 $after=Jobs::status($id);intent_ok($before===$snapshot()&&2===$after['total']&&1===$after['next_sequence']&&!file_exists($dir.'/intent-1.json')&&!file_exists($dir.'/ids-1.json'),'All-duplicate rejection leaves exact file-set and hashes, count and sequence unchanged');
 intent_reject(static fn()=>Jobs::command($id,'finish'),'Incomplete selection remains incomplete');
 $next=Jobs::append($id,1,array($ids[0],$ids[2]));intent_ok(3===$next['total']&&2===$next['next_sequence']&&is_file($dir.'/ids-1.json')&&!file_exists($dir.'/intent-1.json'),'Next valid sequence succeeds and commits only unseen third ID');
 $s=Jobs::command($id,'finish');intent_ok('checking'===$s['status'],'Only complete frozen selection may finish');intent_remove($id);
 $later=Jobs::create($f['form'],'manual','2099-01-01','2099-01-02',1);intent_reject(static fn()=>Jobs::append($later['id'],0,array($ids[0])),'Captured period excludes unrelated actual old entry');intent_remove($later['id']);
 file_put_contents(getenv('FFP_TEST_ARTIFACTS').'/patch043-intent-results.json',wp_json_encode(array('checks'=>$checks,'count'=>count($checks)),JSON_PRETTY_PRINT));
}

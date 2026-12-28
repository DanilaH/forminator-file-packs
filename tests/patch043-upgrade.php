<?php
/** Actual 0.4.2 private ready and unfinished task fixture; no fabricated checkpoint. */
use ForminatorFilePacks\Jobs;
use ForminatorFilePacks\Package;
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'FFP_TEST_LAB' ) ) { throw new RuntimeException( 'Disposable lab only.' ); }
function p43_check( $ok, $label ) { if ( ! $ok ) { throw new RuntimeException( $label ); } echo 'PASS ' . $label . "\n"; }
function p43_advance( $id, $goal ) {
 for ( $i=0; $i<200; ++$i ) { Jobs::run( $id ); $s=Jobs::status( $id ); if ( $goal === $s['status'] ) { return $s; } if ( 'error' === $s['status'] ) { throw new RuntimeException( 'Actual task failed' ); } }
 throw new RuntimeException( 'Task did not advance' );
}
function p43_bytes( $id ) { $p=Package::private_root().'/export-'.$id; $s=json_decode( file_get_contents( $p.'/state.json' ), true ); $files=array(); foreach ( glob($p.'/archive-*.zip') as $file ) { $files[basename($file)]=array('sha'=>hash_file('sha256',$file),'bytes'=>filesize($file)); } ksort($files); return array('id'=>$id,'expires'=>$s['expires'],'schema'=>$s['schema'],'version'=>$s['version'],'owner'=>$s['owner'],'blog'=>$s['blog'],'status'=>$s['status'],'files'=>$files); }
function p43_reject( $f, $label ) { try { $f(); } catch ( RuntimeException $e ) { p43_check(true,$label); return; } throw new RuntimeException( $label.' unexpectedly succeeded' ); }
$fixture=getenv('FFP_043_UPGRADE_FIXTURE'); if ( ! $fixture ) { throw new RuntimeException('Fixture path missing'); }
wp_set_current_user(1);
if ( 'seed' === getenv('FFP_043_PHASE') ) {
 p43_check( '0.4.2' === \ForminatorFilePacks\VERSION, 'Actual installed old plugin 0.4.2' );
 p43_check(!Jobs::latest(),'Owner one starts with clean disposable task pointer');
 $form=Forminator_API::add_form('043 old archive witness',array(),array('formName'=>'043 old archive witness','store_submissions'=>'1'));
 Forminator_API::add_form_field($form,'text',array('field_label'=>'Serial'));
 $ids=array();
 for($i=0;$i<4;++$i){$ids[]=Forminator_API::add_form_entry($form,array(array('name'=>'text-1','value'=>'P43-OLD-SYNTH-'.$i))); }
 $task=Jobs::create($form,'manual'); $id=$task['id']; Jobs::append($id,0,array($ids[0],$ids[1])); Jobs::command($id,'finish'); p43_advance($id,'review'); Jobs::command($id,'start'); p43_advance($id,'ready');
 $old=p43_bytes($id); p43_check(1===count($old['files'])&&$old['expires']>time(),'Actual old ready ZIP and unexpired retention');
 $other_pass=wp_generate_password(24,true,true); $other=wp_insert_user(array('user_login'=>'ffp043-old-other','user_pass'=>$other_pass,'role'=>'administrator')); if(is_wp_error($other)){ throw new RuntimeException('Cannot create synthetic second owner'); } wp_set_current_user($other);
 $unfinished=Jobs::create($form,'manual'); Jobs::append($unfinished['id'],0,array($ids[2]));
 $u=p43_bytes($unfinished['id']); p43_check('selecting'===$u['status']&&array()===$u['files'],'Actual unfinished 0.4.2 selection persisted');
 wp_set_current_user(1); file_put_contents($fixture,wp_json_encode(array('form'=>$form,'ids'=>$ids,'old'=>$old,'unfinished'=>$u,'other'=>$other,'other_pass'=>$other_pass))); return;
}
if ( 'observe' === getenv('FFP_043_PHASE') ) {
 p43_check( '0.4.3' === \ForminatorFilePacks\VERSION, 'Actual installed update 0.4.3' );
 $f=json_decode(file_get_contents($fixture),true); $old=$f['old']; $u=$f['unfinished'];
 p43_check($old===p43_bytes($old['id']),'Old ready state, exact original ZIP digest, size, owner, blog and retained expiry unchanged after actual update');
 $new=Jobs::latest(); p43_check(is_array($new)&&$new['id']===$old['id']&&'ready'===$new['status']&&true===$new['legacy']&&$old['expires']===$new['expires']&&false===$new['manifest_available'],'Old ready discoverable via owner pointer; no fabricated current manifest');
 wp_set_current_user($f['other']);
 p43_reject(static fn()=>Jobs::status($old['id']),'Other old owner cannot read ready archive');
 $v=Jobs::latest(); p43_check(is_array($v)&&$v['id']===$u['id']&&'restart_required'===$v['status'],'Unfinished old task explicitly requires restart');
 Jobs::run($u['id']); p43_check($u===p43_bytes($u['id']),'Old unfinished worker does not rewrite old state or generate artifacts');
 p43_reject(static fn()=>Jobs::append($u['id'],1,array($f['ids'][3])),'Old unfinished append denied');
 p43_reject(static fn()=>Jobs::command($u['id'],'finish'),'Old unfinished finish denied');
 p43_reject(static fn()=>Jobs::command($u['id'],'start'),'Old unfinished start denied');
 wp_set_current_user(1); return;
}
throw new RuntimeException('Unknown fixture phase');

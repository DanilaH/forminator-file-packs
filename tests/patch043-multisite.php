<?php
/** Site-specific synthetic WordPress multisite source and actual task lifecycle. */
if(!defined('WP_CLI')||!WP_CLI||getenv('FFP_TEST_LAB')!=='1'||!is_multisite()){throw new RuntimeException('Disposable multisite lab only');}
function ms43($ok,$label){if(!$ok){throw new RuntimeException($label);}echo 'PASS '.$label."\n";}
$path=getenv('FFP_043_SITE_FIXTURE');if(!$path){throw new RuntimeException('Fixture path missing');}
$blog=get_current_blog_id();
if(getenv('FFP_043_PHASE')==='seed'){
 ms43(class_exists('Forminator_API')&&class_exists('\ForminatorFilePacks\Jobs'),'Actual site plugin set active');
 $admin=(int)getenv('FFP_043_SITE_ADMIN');ms43($admin>1&&is_user_member_of_blog($admin,$blog),'Distinct native local administrator');
 wp_set_current_user(1);$form=Forminator_API::add_form('P43 site '.$blog,array(),array('formName'=>'P43 site '.$blog,'store_submissions'=>'1'));Forminator_API::add_form_field($form,'text',array('field_label'=>'Site identity'));
 $entry=Forminator_API::add_form_entry($form,array(array('name'=>'text-1','value'=>'P43-SITE-'.$blog)));
 $jobs=array();foreach(array(1,$admin) as $owner){wp_set_current_user($owner);$job=\ForminatorFilePacks\Jobs::create($form,'manual','','',1);\ForminatorFilePacks\Jobs::append($job['id'],0,array($entry));$jobs[]=array('id'=>$job['id'],'owner'=>$owner);
  update_user_meta($owner,'ffp043_unrelated_'.$blog,'P43-KEEP-'.$blog);
  ms43(wp_next_scheduled('filepafo_export_step',array($job['id']))!==false,'Actual argument-bearing task cron');
 }
 ms43(wp_next_scheduled('filepafo_export_gc')!==false,'Actual native collector cron');
 wp_schedule_single_event(time()+7200,'ffp043_unrelated',array('site',$blog));ms43(wp_next_scheduled('ffp043_unrelated',array('site',$blog))!==false,'Independent unrelated cron witness');
 $root=\ForminatorFilePacks\Package::private_root();
 file_put_contents($path,wp_json_encode(array('blog'=>$blog,'admin'=>$admin,'form'=>$form,'entry'=>$entry,'jobs'=>$jobs,'root'=>$root)));
 return;
}
$f=json_decode(file_get_contents($path),true);ms43($blog===$f['blog'],'Native current blog matches fixture');
if(getenv('FFP_043_PHASE')==='isolation'){
 $foreign=json_decode(file_get_contents(getenv('FFP_043_OTHER_SITE_FIXTURE')),true);ms43($foreign['blog']!==$blog,'A distinct real site exists');
 wp_set_current_user(1);$own=\ForminatorFilePacks\Jobs::latest();ms43($own['id']===$f['jobs'][0]['id'],'Same owner current pointer site-local');
 try{\ForminatorFilePacks\Jobs::status($foreign['jobs'][0]['id']);throw new LogicException('Wrong blog read unexpectedly succeeded');}catch(RuntimeException $e){ms43(true,'Cross-blog same-owner direct task denied');}
 $state=$foreign['root'].'/export-'.$foreign['jobs'][0]['id'].'/state.json';$hash=hash_file('sha256',$state);\ForminatorFilePacks\Jobs::run($foreign['jobs'][0]['id']);ms43($hash===hash_file('sha256',$state),'Wrong blog worker cannot mutate foreign checkpoint');
 wp_set_current_user($f['admin']);$local=\ForminatorFilePacks\Jobs::latest();ms43($local['id']===$f['jobs'][1]['id'],'Independent local owner has own pointer');
 try{\ForminatorFilePacks\Jobs::status($f['jobs'][0]['id']);throw new LogicException('Wrong owner read unexpectedly succeeded');}catch(RuntimeException $e){ms43(true,'Other site administrator cannot access local different owner task');}return;
}
if(getenv('FFP_043_PHASE')==='after'){
 ms43(!class_exists('\ForminatorFilePacks\Jobs'),'Actual plugin removed after native uninstall');
 $cron=_get_cron_array();foreach($cron as $time=>$hooks){ms43(!isset($hooks['filepafo_export_gc'])&&!isset($hooks['filepafo_export_step']),'No collector or argument-bearing task hook at timestamp '.$time);}
 ms43(wp_next_scheduled('ffp043_unrelated',array('site',$blog))!==false,'Unrelated actual cron preserved');
 foreach($f['jobs'] as $j){ms43(!is_dir($f['root'].'/export-'.$j['id']),'Only plugin task directory removed');ms43(''===get_user_meta($j['owner'],'_filepafo_export_'.$blog,true),'Exact site owner pointer removed');ms43('P43-KEEP-'.$blog===get_user_meta($j['owner'],'ffp043_unrelated_'.$blog,true),'Unrelated owner metadata preserved');}
 wp_set_current_user(1);ms43(!is_wp_error(Forminator_API::get_entry($f['form'],$f['entry'])),'Actual Forminator source remains queryable');return;
}
throw new RuntimeException('Unknown phase');

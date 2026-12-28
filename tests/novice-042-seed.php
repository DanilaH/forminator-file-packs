<?php
if (!defined('WP_CLI') || !WP_CLI || getenv('FFP_TEST_LAB')!=='1') throw new RuntimeException('Disposable only');
wp_set_current_user(1);
function form($title) {
 $id=Forminator_API::add_form($title,array(),array('formName'=>$title,'form-type'=>'default','store_submissions'=>'1'));
 if(is_wp_error($id)) throw new RuntimeException($id->get_error_message());
 Forminator_API::add_form_field($id,'text',array('field_label'=>'Case reference'));
 Forminator_API::add_form_field($id,'textarea',array('field_label'=>'Problem'));
 Forminator_API::add_form_field($id,'upload',array('field_label'=>'Documents','file-type'=>'multiple','upload-method'=>'submission','use_library'=>'false'));
 return $id;
}
function entry($f,$ref,$days,$missing=false) {
 global $wpdb;
 $root=forminator_get_upload_path($f,'uploads');wp_mkdir_p($root);
 $file=$root.'/'.($missing?'missing':'sample').'-'.$ref.'.txt';
 if(!$missing) file_put_contents($file,'Synthetic test attachment '.$ref."\n");
 $id=Forminator_API::add_form_entry($f,array(array('name'=>'text-1','value'=>$ref),array('name'=>'textarea-1','value'=>'Synthetic repair case '.$ref),array('name'=>'upload-1','value'=>array('file'=>array('file_path'=>$file,'file_url'=>'')))));
 if(is_wp_error($id)) throw new RuntimeException($id->get_error_message());
 $date=gmdate('Y-m-d H:i:s',time()-$days*86400);
 $changed=$wpdb->update($wpdb->prefix.'frmt_form_entry',array('date_created'=>$date),array('entry_id'=>(int)$id));
 if($changed===false) throw new RuntimeException('fixture date failed');
 return (int)$id;
}
$clean=form('Repair cases (synthetic)');
$ids=array(entry($clean,'CASE-RECENT-A',1),entry($clean,'CASE-RECENT-B',2),entry($clean,'CASE-OLDER',40));
$broken=form('Incomplete case (synthetic)');$missing=entry($broken,'CASE-MISSING',1,true);
$large=form('Archive batch (synthetic)');for($i=1;$i<=101;$i++)entry($large,'BATCH-'.$i,1);
file_put_contents(getenv('FFP_TEST_FIXTURE'),wp_json_encode(array('clean'=>$clean,'ids'=>$ids,'broken'=>$broken,'missing'=>$missing,'large'=>$large,'from'=>gmdate('Y-m-d',time()-3*86400),'to'=>gmdate('Y-m-d'))));
echo "PASS synthetic fixtures: 3 complete, one missing, 101 batch entries\n";

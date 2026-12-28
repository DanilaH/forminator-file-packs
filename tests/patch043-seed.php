<?php
/** Actual native Forminator API-persisted search and multi-part witness. */
if(!defined('WP_CLI')||!WP_CLI||getenv('FFP_TEST_LAB')!=='1'){throw new RuntimeException('Disposable lab only');}
wp_set_current_user(1);
function p43form($name){$f=Forminator_API::add_form($name,array(),array('formName'=>$name,'store_submissions'=>'1'));if(is_wp_error($f)){throw new RuntimeException('Fixture form failed');}return $f;}
function p43entry($f,$m){$id=Forminator_API::add_form_entry($f,$m);if(is_wp_error($id)||!$id){throw new RuntimeException('Fixture entry failed');}return (int)$id;}
function p43m($name,$value){return array('name'=>$name,'value'=>$value);}
$form=p43form('P43 Search independent witness');Forminator_API::add_form_field($form,'text',array('field_label'=>'Serial'));Forminator_API::add_form_field($form,'upload',array('field_label'=>'File','file-type'=>'multiple','upload-method'=>'submission'));
$dir=forminator_get_upload_path($form,'uploads');wp_mkdir_p($dir);$file=$dir.'/p43-search-witness.txt';file_put_contents($file,'P43 SYNTHETIC ATTACHMENT');$found=array();$all=array();
for($i=0;$i<34;++$i){$tag=0===$i%3?'NEEDLE-ALPHA':'ordinary';$kind=$i%4;$m=array(p43m('text-1',$tag.'-'.$i));
 if(0===$kind||1===$kind){$p=0===$kind?$file:$dir.'/p43-absent-'.$i.'.txt';$m[]=p43m('upload-1',array('file'=>array('file_path'=>$p,'file_url'=>'')));}
 $id=p43entry($form,$m);$all[]=$id;if(0===$i%3){$found[]=array('id'=>$id,'refs'=>($kind<2?1:0),'available'=>($kind===0?1:0),'unavailable'=>($kind===1?1:0));}
}
$cross=p43form('P43 unrelated form');Forminator_API::add_form_field($cross,'text',array('field_label'=>'Serial'));$crossId=p43entry($cross,array(p43m('text-1','NEEDLE-ALPHA unrelated')));
$batch=p43form('P43 multi-part independent witness');Forminator_API::add_form_field($batch,'textarea',array('field_label'=>'Bulk synthetic'));Forminator_API::add_form_field($batch,'text',array('field_label'=>'Left column'));Forminator_API::add_form_field($batch,'text',array('field_label'=>'Right column'));Forminator_API::add_form_field($batch,'upload',array('field_label'=>'File','file-type'=>'multiple','upload-method'=>'submission'));
$batchdir=forminator_get_upload_path($batch,'uploads');wp_mkdir_p($batchdir);$batchfile=$batchdir.'/p43-batch.txt';file_put_contents($batchfile,'P43-BATCH-FILE');
$batchIds=array();for($i=0;$i<5;++$i){$m=array(p43m('textarea-1',str_repeat(chr(65+$i),600*1024)),p43m($i%2?'text-1':'text-2','P43-BATCH-'.$i),p43m('upload-1',array('file'=>array('file_path'=>$batchfile,'file_url'=>''))));$batchIds[]=p43entry($batch,$m);}
$path=getenv('FFP_TEST_FIXTURE');$f=json_decode(file_get_contents($path),true);$f['patch043']=array('form'=>$form,'all'=>$all,'matches'=>$found,'cross_form'=>$cross,'cross_id'=>$crossId,'batch_form'=>$batch,'batch_ids'=>$batchIds,'batch_hash'=>hash_file('sha256',$batchfile),'day'=>wp_date('Y-m-d'));
file_put_contents($path,wp_json_encode($f));echo "PASS synthetic source search, other form and bounded five-part fixture persisted\n";

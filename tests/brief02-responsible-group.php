<?php
// Offline importer and selected-link contract. Optional exact Radar output.
define('ABSPATH',dirname(__DIR__).'/');
function wp_check_invalid_utf8($s){return $s;}
function absint($v){return abs((int)$v);}
function sanitize_text_field($v){return trim(strip_tags($v));}
function sanitize_textarea_field($v){return trim(strip_tags($v));}
function esc_url_raw($v){return filter_var($v,FILTER_VALIDATE_URL)?$v:'';}
function is_wp_error($v){return false;}
function get_terms($v){return $v['taxonomy']==='category'?[(object)['term_id'=>1238,'name'=>'Moda']]:[(object)['term_id'=>1283,'name'=>'Accesorios']];}
function current_time($v){return '2026-12-08 00:00:00';}
require ABSPATH.'includes/class-radar-importer.php';
function ok($condition,$message){if(!$condition){fwrite(STDERR,"FAIL: $message\n");exit(1);}echo "PASS: $message\n";}
$url='https://meridian.example.org/about';
$g=['version'=>'radar-gerizim-responsibles/1','responsables'=>[
 ['nombre'=>'Atlas Motor','roles'=>['collaborator'],'url_oficial'=>null,'estado_url'=>'pendiente'],
 ['nombre'=>'Meridian Bags','roles'=>['collaborator'],'url_oficial'=>$url,'estado_url'=>'documentada']
],'enlace_editorial'=>['nombre'=>'Meridian Bags','url'=>$url]];
$p=['sistema'=>'radar-editorial-ideasdi','destino'=>'gerizim-wp','version_exportacion'=>'1.1','fecha_exportacion'=>'2026-12-08T00:00:00Z','brief'=>['id'=>99999,'responsable'=>'Atlas Motor y Meridian Bags','responsable_url'=>$url,'fuente_oficial'=>'https://atlas.example.org/news/collection','keyword_principal'=>'Atlas Motor x Meridian Bags','categoria_wp'=>'Moda','tipo_pieza'=>'Actualidad','responsabilidad_compartida'=>$g],'contenido_editorial'=>['hecho_base'=>'Colección de bolsos con materiales y superficies documentados.','angulo_editorial'=>'Analizar el diseño de los bolsos y la relación entre sus materiales, el uso y las superficies.']];
if(isset($argv[1])){$p=json_decode(file_get_contents($argv[1]),true,512,JSON_THROW_ON_ERROR);ok($p['brief']['responsabilidad_compartida']===$g,'exact Radar output matches group contract');}
$r=IDG_Radar_Importer::import_from_json_string(json_encode($p),[]);
ok($r['success'],'group import');
$w=$r['workflow'];ok($w['entity']==='Atlas Motor y Meridian Bags'&&$w['radar_responsibility_group']===$g,'retain complete group and unknown URL');
ok($w['responsible_official_url']===$url&&$w['source_information_url']===$p['brief']['fuente_oficial'],'one external target separate from source');
ok(IDG_Responsible_Group::link_entity($w)==='Meridian Bags','selected entity');
ok(IDG_Responsible_Group::anchor_allowed($w,'la propuesta de Meridian Bags'),'selected contextual anchor');
ok(!IDG_Responsible_Group::anchor_allowed($w,'Atlas Motor')&&!IDG_Responsible_Group::anchor_allowed($w,'Atlas Motor y Meridian Bags'),'other or whole group anchor rejected');
foreach(['name','url','role','duplicate','pending'] as $mode){
 $q=$p;
 switch($mode){
 case 'name':$q['brief']['responsabilidad_compartida']['enlace_editorial']['nombre']='Atlas Motor';break;
 case 'url':$q['brief']['responsable_url']='https://unknown.example.org/';break;
 case 'role':$q['brief']['responsabilidad_compartida']['responsables'][0]['roles']=['publisher'];break;
 case 'duplicate':$q['brief']['responsabilidad_compartida']['responsables'][0]['url_oficial']=$url;$q['brief']['responsabilidad_compartida']['responsables'][0]['estado_url']='documentada';break;
 case 'pending':$q['brief']['responsabilidad_compartida']['responsables'][1]['estado_url']='pendiente';break;
 }
 ok(!IDG_Radar_Importer::import_from_json_string(json_encode($q),[])['success'],'reject '.$mode);
}
foreach(['1.0','1.1','1.2'] as $v){
 $q=$p;unset($q['brief']['responsabilidad_compartida']);$q['version_exportacion']=$v;
 $r=IDG_Radar_Importer::import_from_json_string(json_encode($q),[]);
 ok($r['success']&&!isset($r['workflow']['radar_responsibility_group']),'legacy '.$v);
}
$changed=$w;$changed['canonical_context']=['responsible_official_url'=>'https://other.example.org/'];
ok(IDG_Responsible_Group::from_workflow($changed)===null&&!IDG_Responsible_Group::anchor_allowed($changed,'Meridian Bags'),'canonical URL drift blocked');

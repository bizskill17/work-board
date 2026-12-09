<?php
// Exercise the production redirect guard without bootstrapping WordPress.
$source=file_get_contents(__DIR__.'/../business-board.php');
$start=strpos($source,'    public function block_business_board_backend(){');
$end=strpos($source,'    public function hide_business_board_admin_bar(', $start);
$guard=substr($source,$start,$end-$start);
function is_user_logged_in(){return true;}
function current_user_can($cap){return $GLOBALS['admin'];}
function wp_doing_ajax(){return false;}
function wp_get_current_user(){return (object)['roles'=>['bb_employee']];}
function wp_safe_redirect($url){throw new RuntimeException('redirect');}
eval('class RoutingFixture {'.$guard.' public function current_employee(){return true;} public function current_party(){return false;} public function frontend_url(){return "/workspaces/";} }');
$fixture=new RoutingFixture();
$cases=[
    [false,'admin-post.php','bb_export_math_excel',false],
    [false,'admin.php','bb_export_math_excel',true],
    [false,'admin-post.php','bb_export_backup',true],
    [false,'admin-post.php','',true],
    [false,'index.php','',true],
    [true,'admin-post.php','bb_export_math_excel',false],
];
foreach($cases as [$admin,$pagenow,$action,$expected]){
    $_REQUEST=['action'=>$action]; $redirect=false;
    try{$fixture->block_business_board_backend();}catch(RuntimeException $e){$redirect=true;}
    if($redirect!==$expected) throw new Exception('Unexpected redirect for '.$pagenow.' / '.$action);
}
echo "PASS: employee and administrator export routing; other backend routes remain blocked\n";

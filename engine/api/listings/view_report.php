<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

include "../LMS/db/mBase.php";
$mbase = new mBase();
$mcon = $mbase->con;

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail');
$full_date = date("Y-m-d H:i");

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];

        if (isset($data->send)) {
            $filter = json_decode($data->send);


            if (isset($filter->userID)) {
            $user = mysqli_real_escape_string($tcon, $filter->userID);
                
                
            $agent_details=$dbase->queryto_fetch_api("SELECT user.job,user.emp_id,user.userID,user.id,user.status, user.dp,CONCAT(user.first_name,' ',user.last_name) AS `name` ,user.first_name,user.last_name,user.id,user.branch,user.userID  FROM `user` WHERE `userID`='$user'  ");
            $emp_id=$agent_details['emp_id'];
                
            $pf_listing_total=$dbase->queryto_fetch_api("SELECT 'Property Finder' AS `portal_name` ,listing_cost.portal,SUM(`total_published`) AS `total`,SUM(`leads`) AS `leads`,SUM(`listing_cost`) AS `listing_cost` FROM `listing_cost` WHERE `portal`='pf' AND `userID`='$user' ");
            $by_listing_total=$dbase->queryto_fetch_api("SELECT 'Bayut' AS `portal_name`, listing_cost.portal,SUM(`total_published`) AS `total`,SUM(`leads`) AS `leads`,SUM(`listing_cost`) AS `listing_cost` FROM `listing_cost` WHERE `portal`='by' AND `userID`='$user' ");
            $du_listing_total=$dbase->queryto_fetch_api("SELECT 'Dubizzle' AS `portal_name`, listing_cost.portal,SUM(`total_published`) AS `total`,SUM(`leads`) AS `leads`,SUM(`listing_cost`) AS `listing_cost` FROM `listing_cost` WHERE `portal`='dub' AND `userID`='$user' ");
            $listing_total=$dbase->queryto_fetch_api("SELECT 'Total' AS `portal_name`,listing_cost.portal,SUM(`total_published`) AS `total`,SUM(`leads`) AS `leads`,SUM(`listing_cost`) AS `listing_cost` FROM `listing_cost` WHERE `userID`='$user' ");
            
            $portal_listing_data=array(
                'total'=>$listing_total,
               'pf'=> $pf_listing_total,
                'by'=>$by_listing_total,
               'dub'=>$du_listing_total
                );
            
            $lms_user=$mbase->queryto_fetch_api("SELECT `userID` FROM `user` WHERE `emp_id`='$emp_id' ");
            $lms_userID=$lms_user['userID'];
            $all_leads = $mbase->queryto_fetch_api("SELECT COUNT(DISTINCT lead.id) AS `count` FROM `lead` WHERE lead.agent='$lms_userID'");
            $closed = $mbase->queryto_fetch_api("SELECT COUNT(DISTINCT lead.id) AS `count` FROM `lead` WHERE lead.agent='$lms_userID' AND lead.status='C' ");
                
            $finance_query=$dbase->queryto_fetch_api("SELECT SUM(deal_accounts_calc.net_indus) AS `net_indus`,SUM(deal.gross_commission) AS `gross` FROM `deal_accounts_calc` LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID=deal_accounts_calc.dealID LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID WHERE deal_internal_share.agentID='$user' ");
            
            $accounts_closed = $dbase->queryto_fetch_api("SELECT COUNT(DISTINCT deal.id) AS `count` FROM `deal` LEFT JOIN `deal_internal_share` ON deal.id = deal_internal_share.dealID WHERE deal.id<>'' AND deal_internal_share.agentID='$user'");
            
            
            $finance = array('net_indus'=>$finance_query['net_indus'],'gross'=>$finance_query['gross'],'leads'=>$all_leads['count'],'closed'=>$closed['count'],'conversion'=>$accounts_closed['count']);
            
            $response = array('id'=>$user,'status' => 'success','listings'=>$portal_listing_data,'agent_details'=>$agent_details,'finance'=>$finance);
            
            }
        }
    }
}

echo json_encode($response);

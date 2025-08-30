<?php
include "../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail');
$full_date = date("Y-m-d H:i");
$current_month = date('m');
$current_year = date('Y');;
$fy = $current_year;

$pagesize = 20;
$page = 1;
$from = 0;
$sort = " DESC ";

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");

    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.dp,user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $dated_query = '';
        $branch_query = '';
        $fy_query = " AND  YEAR(deal.deal_date) = '$current_year' ";
        
          if (isset($data->pagesize)) {
            $pagesize = mysqli_real_escape_string($tcon, $data->pagesize);
        }


        if (isset($data->page)) {
            $page = mysqli_real_escape_string($tcon, $data->page);
            if ($page == '' or $page == 0) {
                $from = 0;
            } else {
                $from = ($page - 1) * $pagesize;
            }
        }



        if (isset($data->send)) {
            $send = json_decode($data->send);

            if (isset($send->fy)) {
                $fy = mysqli_real_escape_string($tcon, $send->fy);
                $fy_query = " AND  YEAR(deal.deal_date) = '$fy' ";
            }

            if (isset($send->start_date) and isset($send->end_date)) {
                $start_date = mysqli_real_escape_string($tcon, $send->start_date);
                $end_date = mysqli_real_escape_string($tcon, $send->end_date);
                if ($start_date != '' and $end_date != '') {
                    $fy_query='';
                    $dated_query = " AND DATE(deal.deal_date) >= '" . $start_date . "' AND DATE(deal.deal_date)<= '" . $end_date . "' ";
                }
            }
            $project_query='';
            if (isset($send->project)) {
                $project = mysqli_real_escape_string($tcon, $send->project);
                if ($project != '') {
                    $project_query = " AND ( deal.project = '$project' OR deal.project LIKE '%" . $project . "%' )  ";
                }
            }
            $unit_query='';
            if (isset($send->unit)) {
                $unit = mysqli_real_escape_string($tcon, $send->unit);
                if ($unit != '') {
                    $unit_query = " AND ( deal.unit = '$unit' OR deal.unit LIKE '%" . $unit . "%' )  ";
                }
            }
            
            $price_query = '';
            if (isset($send->start_price) and isset($send->end_price)) {
                $end_price = mysqli_real_escape_string($tcon, $send->end_price);
                $start_price = mysqli_real_escape_string($tcon, $send->start_price);
                if ($start_price != '' and $end_price != '') {
                    $price_query = " AND (deal.purchase_price > " . $start_price . " AND deal.purchase_price < " . $end_price . " )";
                }
            }
            
            $commission_query = '';
            if (isset($filter->start_comm) and isset($filter->end_comm)) {
                $end_comm = mysqli_real_escape_string($tcon, $filter->end_comm);
                $start_comm = mysqli_real_escape_string($tcon, $filter->start_comm);
                if ($start_comm != '' and $end_comm != '') {
                    $commission_query = " AND (deal.commission_amount > " . $start_comm . " AND deal.commission_amount < " . $end_comm . " )";
                }
            }

            if (isset($send->branch)) {
                if ($send->branch != 'all') {
                    $branch = mysqli_real_escape_string($tcon, $send->branch);
                    $branch_query = " AND  deal.branch = '$branch' ";
                }
            }
            
             $ref_query = '';
            if (isset($send->start_ref) and isset($send->end_ref)) {
                $end_ref_ = mysqli_real_escape_string($tcon, $send->end_ref);
                $start_ref_ = mysqli_real_escape_string($tcon, $send->start_ref);

                $start_ref = explode('-', $start_ref_)[3];
                $end_ref = explode('-', $end_ref_)[3];

                if ($start_ref != '' and $end_ref != '') {
                    $ref_query = " AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(ref_number, '-', -1), '-', 1) AS UNSIGNED)
                    BETWEEN '$start_ref' AND '$end_ref' ";
                }
            }
            
            $first_party_query='';
            if (isset($send->first_party)) {
                $first_party = mysqli_real_escape_string($tcon, $send->first_party);
                if ($first_party != '') {
                    $first_party_query = " AND deal.first_party = '$first_party'  ";
                }
            }
            $second_party_query='';
            if (isset($send->second_party)) {
                $second_party = mysqli_real_escape_string($tcon, $send->second_party);
                if ($second_party != '') {
                    $second_party_query = " AND deal.second_party = '$second_party'  ";
                }
            }


            if (isset($send->agent)) {

                $agent_combined = '';
                if (is_array($send->agent)) {
                    $user_join="LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id LEFT JOIN `user` ON deal_internal_share.agentID = user.userID";
                    $agent_len = sizeof($send->agent);
                    if ($agent_len > 0) {
                        for ($si = 0; $si < $agent_len; $si++) {
                            $agent_combined .= "'" . $send->agent[$si] . "',";
                        }
                        $agent_combined = rtrim($agent_combined, ',');
                        $agent_query = " AND user.userID IN ($agent_combined)  ";
                    }
                } else {
                    $agent_combined = $send->agent;
                    $agent_query = " AND user.userID = '$agent_combined'  ";
                }
            }
            $invoice_query='';
             if (isset($send->invoice)) {
                $invoice_v = mysqli_real_escape_string($tcon, $send->invoice);
                if ($invoice_v == 'not-submitted') {
                    $invoice_query = " AND (  deal_accounts_calc.invoice =  '0' OR  deal_accounts_calc.invoice = '' ) ";
                } elseif ($invoice_v == 'partial') {
                    $invoice_query = " AND ( deal_accounts_calc.invoice > 0 AND deal_accounts_calc.invoice < 99.78 ) ";
                } elseif ($invoice_v == 'full') {
                    $invoice_query = " AND (  deal_accounts_calc.invoice = 100 ) ";
                } else {
                    $invoice_v = intval($invoice_v);
                    if (is_int($invoice_v)) {
                        $invoice_query = " AND (  deal_accounts_calc.invoice = '$invoice_v' ) ";
                    }
                }
            }
            
              if (isset($send->com_rec)) {
                $com_rec = mysqli_real_escape_string($tcon, $send->com_rec);
                if ($com_rec == 'true') {
                    $com_rec_query = " AND deal_accounts_calc.commission_received > 99  ";
                }
                if ($com_rec == 'false') {
                    $com_rec_query = " AND ( deal_accounts_calc.commission_received = '0' OR deal_accounts_calc.commission_received = '' ) ";
                }
                if ($com_rec == 'partial') {
                    $com_rec_query = " AND ( deal_accounts_calc.commission_received > '0' AND deal_accounts_calc.commission_received < 100 ) ";
                }
                if ($com_rec != 'false' and $com_rec != 'true' and $com_rec != 'partial' ) {
                    $com_rec_query = " AND deal_accounts_calc.commission_received =  $com_rec ";
                }
            }
            
            
            

            $res_query = " AND deal.cancelled <> 1 AND deal.deleted <> 1 ";
            $query_hub = $recvd_amount_query.$com_rec_query. $invoice_query. $ref_query .$first_party_query.$second_party_query. $unit_query . $commission_query .$branch_query . $price_query . $agent_query . $fy_query .$project_query. $dated_query . $res_query;
            
            $sort_order = " ORDER BY deal.id DESC ";

            $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID = deal.id  LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id LEFT JOIN `user` ON deal_internal_share.agentID = user.userID  WHERE deal.id<>'' " . $query_hub);
            
            $deal_group = $dbase->queryToWhile_2("SELECT deal.commission_percentage,deal.location,deal.unit_number,deal.project,deal.first_party,deal.second_party,DATE(deal.deal_date) AS `deal_date` ,deal.id,deal.ref_number,deal.purchase_price AS `deal_value`,deal.branch,deal.commission_amount FROM `deal` LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID = deal.id  LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id LEFT JOIN `user` ON deal_internal_share.agentID = user.userID  WHERE deal.id<>'' " . $query_hub . "  GROUP BY deal.id " . $sort_order . " LIMIT " . $from . " , " . $pagesize );


            $whole_array = [];
            
            foreach (array_filter($deal_group) as $dealk => $deal_val) {
                
                
                $temp_array = [];

                $first_party = $deal_val['first_party'];
                $second_party = $deal_val['second_party'];
                $dealID = $deal_val['id'];
                $deal_value= $deal_val['deal_value'];
                
                $calc_data=$dbase->queryto_fetch_api("SELECT deal_accounts_calc.invoice,deal_accounts_calc.commission_received FROM `deal_accounts_calc` WHERE `dealID`='$dealID' ");
                
                $internal_share = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `name`,deal_internal_share.final_agent_amount AS `agent_amount` FROM `deal_internal_share` LEFT JOIN `user` ON user.userID= deal_internal_share.agentID WHERE deal_internal_share.dealID='$dealID' ");
                $first_party_query = $dbase->queryto_fetch_api("SELECT `initial`,`name`,`phone_1`,`id`,`email` FROM `customer` WHERE `id`='$first_party' ");
                $second_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1`,`id`,`email` FROM `customer` WHERE `id`='$second_party' ");
                
               $deal_invoice_list_main = $dbase->queryToWhile_2("SELECT invoices.amount,invoices.status,invoices.id, invoices.invoice_number, SUM(invoices.amount) AS `amt_sum`, SUM(invoices.percentage) AS `perc_sum` , invoices.percentage, invoices.note, invoices.invoice_date, invoices.due_date FROM `invoices`  WHERE invoices.dealID ='$dealID'  GROUP BY invoices.id ");
               $deal_invoice_list=[];
               
               $invoice_total = $dbase->queryto_fetch_api("SELECT SUM(invoices.percentage) AS `perc_sum`,SUM(invoices.amount) AS `perc_amt` FROM `invoices` WHERE invoices.dealID ='$dealID'  GROUP BY invoices.id ");
               
               foreach (array_filter( $deal_invoice_list_main) as $invoicek => $invoice_v) {
                    
                  $temp_invoice_array=[];
                   
                  $not_generated = 100 - $invoice_v['perc_sum'];
                
                  $invoiceID = $invoice_v['id'];
                  
                  $rec_item_data = $dbase->queryto_fetch_api("SELECT SUM(reciept_voucher_item.amount) AS `amount`,reciept_voucher_item.recieptID FROM `reciept_voucher_item`  WHERE reciept_voucher_item.refID='$invoiceID' GROUP BY reciept_voucher_item.refID  ");
                  $rec_amount = $rec_item_data['amount'];
                  $recieptID = $rec_item_data['recieptID'];
                
                  $rec_main_data=$dbase->queryto_fetch_api("SELECT `payment_date` FROM `reciept_voucher` WHERE `id`='$recieptID' ");
        
                  
                  $temp_invoice_array = array( 
                       'rec_amount'=>$rec_amount,
                       'invoice_date' => $invoice_v['invoice_date'],
                       'invoice_number' => $invoice_v['invoice_number'],
                       'percentage' => $invoice_v['percentage'],
                       'invoice_amount' => $invoice_v['amt_sum'],
                       'not_generated' => $not_generated,
                        'rec_date'=>$rec_main_data['payment_date']      
                   );
                   array_push($deal_invoice_list, $temp_invoice_array);
                   
                   
                }
                
                
                if(sizeof($deal_invoice_list)==0){
                    $deal_invoice_list=[];
                }
                
                
                
                $rec_total_data = $dbase->queryto_fetch_api("SELECT SUM(reciept_voucher_item.amount) AS `amount` FROM `reciept_voucher_item`  WHERE reciept_voucher_item.dealID='$dealID' GROUP BY reciept_voucher_item.dealID  ");
                $total_rec_amount=$rec_total_data['amount'];
                $deal_value = $deal_val['deal_value'];
                
                
                $commission_received = $calc_data['commission_received'];
                $commission_invoiced = $calc_data['invoice'];
                
                $invoiced_pending=0;
                if($commission_received>0 AND $commission_invoiced>0 ){
                $invoiced_pending = $commission_invoiced - $commission_received;
                }
                
                
                
                

                $temp_array = array(
                    'invoices'=> array_filter($deal_invoice_list),
                    'commission_percentage'=>$deal_val['commission_percentage'],
                    'purchase_price'=>$deal_val['deal_value'],
                    'unit'=>$deal_val['unit_number'],
                    'location'=>$deal_val['location'],
                    'project'=>$deal_val['project'],
                    'fp_name'=>$first_party_query['name'],
                    'sp_name'=>$second_party_query['name'],
                    'fp_phone'=>$first_party_query['phone_1'],
                    'sp_phone'=>$second_party_query['phone_1'],
                    'branch' =>$deal_val['branch'],
                    'deal_date' => $deal_val['deal_date'],
                    'deal_value' => $deal_val['deal_value'],
                    'total_commission' => $deal_val['commission_amount'],
                    'dealID' => $deal_val['id'],
                    'ref' => $deal_val['ref_number'],
                    'internal_share'=>array_filter($internal_share),
                    'total_rec'=>$total_rec_amount,
                    'total_invoiced'=>$invoice_total['perc_sum'],
                    'invoiced_pending'=> $invoiced_pending,
                    'commission_invoiced'=> $commission_invoiced ,'commission_received'=> $commission_received
                );

                array_push($whole_array, $temp_array);

                
            }

            $column_pref = '';
            $expl_column = '';

            $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE `userID`='$cUser' AND `module`='commission_report' AND `setting_type`='column' ");
            if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
                $expl_column = array_filter(explode(',', $column_pref['setting_value']));
            }


            $response = array('whole_array' => array_filter($whole_array), 'status' => 'success', 'columns' => $expl_column,'count'=>$count['count'],'q'=>"SELECT COUNT(*) AS `count` FROM `deal` LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID = deal.id  LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id LEFT JOIN `user` ON deal_internal_share.agentID = user.userID  WHERE deal.id<>'' . $query_hub .  GROUP BY deal.id  ");
        }
    }
}
echo json_encode($response);

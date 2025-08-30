<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

include "db/mBase.php";
$mbase = new mBase();
$mcon = $mbase->con;

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail');
$full_date = date("Y-m-d H:i");

$whole_array = [];

$data = json_decode(file_get_contents("php://input"));

if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $mbase->countQuery("SELECT `id` FROM `access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $mbase->queryto_fetch_api("SELECT user.emp_id,user.type,user.userID,user.rank,user.name,user.dp,user.job FROM `access_log` LEFT JOIN `user` ON user.userID = access_log.userID  WHERE access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $emp_id = $api_row['emp_id'];
        if (isset($api_row['emp_id']) and  $emp_id != '') {
            $acc_user_row = $dbase->queryto_fetch_api("SELECT user.id FROM `user` WHERE `emp_id`='$emp_id' ");
            $acc_user_id = $acc_user_row['id'];


            if (isset($data->send)) {
                $send = json_decode($data->send);
                if (isset($send->mode)) {
                    $mode = mysqli_real_escape_string($tcon, $send->mode);

                        
                        
                    
                    if ($mode == 'cdf-internal-share') {

                        if (isset($send->id)) {

                $id = mysqli_real_escape_string($tcon, $send->id);
                
                $cdf_data = $dbase->queryto_fetch_api("SELECT `total_commission`,`purchase_price` FROM `cdf_request` WHERE `id`='$id' ");
                $internal_share = $dbase->queryToWhile_2("SELECT user.userID,CONCAT(user.first_name ,' ',user.last_name) AS `user_name` ,cdf_internal_share.id, cdf_internal_share.cdfID,cdf_internal_share.agentID, cdf_internal_share.percentage,cdf_internal_share.amount,cdf_internal_share.modified_date FROM `cdf_internal_share` LEFT JOIN `user` ON user.userID = cdf_internal_share.agentID WHERE cdf_internal_share.cdfID='$id' ORDER BY cdf_internal_share.id DESC ");
                
                $internal_share_sum = $dbase->queryto_fetch_api("SELECT SUM(`percentage`) AS `sum_percentage` ,SUM(`amount`) AS `sum_amount` FROM `cdf_internal_share` WHERE `cdfID`='$id' ");        
                $external_share_sum = $dbase->queryto_fetch_api("SELECT SUM(`percentage`) AS `sum_percentage` ,SUM(`amount`) AS `sum_amount`  FROM `cdf_external_share` WHERE `cdfID`='$id' ");        
                
                
                $total_internal_percentage = $internal_share_sum['sum_percentage'];
                $total_internal_amount = $internal_share_sum['sum_amount'];
                
                
                $total_ext_amount = $external_share_sum['sum_amount'];
            

                $response = array('status' => 'success','list'=>array_filter($internal_share),'cdf_data'=>$cdf_data, 'CU'=>$api_row,'total_internal_percentage'=>$total_internal_percentage,
                'total_internal_amount'=>$total_internal_amount,'total_ext_amount'=>$total_ext_amount,'other_expenses'=>$other_expenses);


                        }
                    }
                    
                    
                     if ($mode == 'cdf-external-share') {

                        if (isset($send->id)) {

                $id = mysqli_real_escape_string($tcon, $send->id);
                
                $cdf_data = $dbase->queryto_fetch_api("SELECT `total_commission`,`purchase_price` FROM `cdf_request` WHERE `id`='$id' ");
                $external_share = $dbase->queryToWhile_2("SELECT `id`, `cdfID`, `user_type`, `name`,`phone`,`email`, `percentage`,`amount`,`VAT`,`VAT_amount` ,`modified_date` FROM `cdf_external_share` WHERE `cdfID`='$id' ORDER BY `id` DESC ");

                $external_share_sum = $dbase->queryto_fetch_api("SELECT SUM(`percentage`) AS `sum_percentage` ,SUM(`amount`) AS `sum_amount`,SUM(`VAT_amount`) AS `sum_vat`  FROM `cdf_external_share` WHERE `cdfID`='$id' ");        
                $total_external_percentage = $external_share_sum['sum_percentage'];
                $total_external_amount = $external_share_sum['sum_amount'];
                $total_ext_vat=$external_share_sum['sum_vat'];
            

                $response = array('status' => 'success','list'=>array_filter($external_share),'cdf_data'=>$cdf_data, 'CU'=>$api_row,'total_external_percentage'=>$total_external_percentage,
                'total_external_amount'=>$total_external_amount,'total_external_vat'=>$total_ext_vat);


                        }
                    }



                    if($mode=='list-agents'){
                        
                    $list = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `name`,user.userID,user.dp,user.phone FROM `user` WHERE user.rank='4' ");
                    $response = array('list' => array_filter($list), 'CU' => $api_row,'status' => 'success');
                        
                    }



                    if ($mode == 'read-cdf') {

                        if (isset($send->cdfID)) {

                            $cdfID = mysqli_real_escape_string($tcon, $send->cdfID);

                            $cdf_data = $dbase->queryto_fetch_api("SELECT `vat_percentage`,`vat_amount`,`total_commission`, `id`,`name`,`email`,`phone`,`commission_percentage`,`commission_amount`,`purchase_price`,`comment`,`location`,`category` FROM `cdf_request` WHERE `id`='$cdfID' ");
                            $total_commission = $cdf_data['commission_amount'];

                          
                            $cdf_files = $dbase->queryToWhile_2("SELECT `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_expiry_date`, `doc_issued_authority`,
                            `file_1`,`created_date` FROM `attachments` WHERE `refID`='$cdfID' AND `doc_type`='CDF' AND `doc_for`='CDF' ");



                            $response = array('files' => array_filter($cdf_files), 'CU' => $api_row, 'CDF' => $cdf_data, 'status' => 'success');
                        }
                    }

                    if ($mode == 'search-lead') {

                        if (isset($send->key)) {

                            $key = mysqli_real_escape_string($mcon, $send->key);

                            if ($key != '') {

                                $my_leads_ = $mbase->queryToWhile_2("SELECT area.title AS `community`, lead.name, lead.phone, lead.email, lead.rent_sale,lead.id FROM `lead` LEFT JOIN `area` ON lead.com = area.slug WHERE lead.agent='$cUser' AND ( lead.phone LIKE '%" . $key . "%' OR lead.name LIKE '%" . $key . "%' OR lead.email LIKE '%" . $key . "%' ) GROUP BY lead.id ORDER BY lead.name LIMIT 50 ");
                                $other_leads_ = $mbase->queryToWhile_2("SELECT area.title AS `community`, lead.name, lead.phone, lead.email, lead.rent_sale,lead.id FROM `lead` LEFT JOIN `area` ON lead.com = area.slug WHERE lead.agent<>'$cUser' AND ( lead.phone LIKE '%" . $key . "%' OR lead.name LIKE '%" . $key . "%' OR lead.email LIKE '%" . $key . "%' ) GROUP BY lead.id ORDER BY lead.name LIMIT 50 ");



                                $my_leads = [];
                                $other_leads = [];
                                if (sizeof($other_leads_) > 0) {
                                    $other_leads = $mbase->utf8_converter($other_leads_);
                                }
                                if (sizeof($my_leads_) > 0) {
                                    $my_leads = $mbase->utf8_converter($my_leads_);
                                }

                                $response = array('CU' => $api_row, 'status' => 'success', 'my_leads' => array_filter($my_leads), 'other_leads' => array_filter($other_leads));
                            }
                        }
                    }










                    if ($mode == 'deal-report') {




                        $query_hub = '';

                        $id = $acc_user_id;

                        $agent_data = $dbase->queryto_fetch_api("SELECT user.is_login,user.biometric_id,user.emp_id,agent.advance_commission,user.reporting_manager,user.position,user.join_date,user.branch,agent.commission_percentage ,user.salary,agent.brn,DATE(user.date_of_birth) AS `date_of_birth` ,user.address,user.country,user.gender,user.dp,user.job,user.color,user.id,user.first_name,user.last_name,user.last_name,user.phone,user.email,user.userID,user.status,user.rank,user.created_date,user.created_by,user.modified_date,user.created_by FROM `user` LEFT JOIN `agent` ON agent.userID = user.id WHERE user.rank='4' AND user.id = '$id' ");

                        $internal_agent = $agent_data['userID'];

                        $total_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID WHERE deal_internal_share.agentID ='$internal_agent'   ");
                        $internal_share_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal_internal_share.percentage_A_A<>'100' AND deal_internal_share.agentID ='$internal_agent'  ");
                        $direct_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal.commission_type='direct' AND deal_internal_share.agentID ='$internal_agent'  ");
                        $shared_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,ROUND(SUM(deal.commission_amount),2) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal.commission_type='shared' AND deal_internal_share.agentID ='$internal_agent' ");

                        $rent = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,deal.category,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal` LEFT JOIN `deal_internal_share` ON deal.id=deal_internal_share.dealID WHERE deal_internal_share.agentID='$internal_agent' AND deal.category='rent' ");
                        $sale = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,deal.category,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal` LEFT JOIN `deal_internal_share` ON deal.id=deal_internal_share.dealID WHERE deal_internal_share.agentID='$internal_agent' AND deal.category='sale' ");
                        $offplan = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,deal.category,SUM(deal.purchase_price) AS `total_price`,ROUND(SUM(deal.commission_amount),2) AS `commission_amount` FROM `deal` LEFT JOIN `deal_internal_share` ON deal.id=deal_internal_share.dealID WHERE deal_internal_share.agentID='$internal_agent' AND deal.category='offplan' ");

                        $count_array = array(
                            'total_count' => $total_count['count'], 'rent' => $rent['count'], 'sale' => $sale['count'], 'internal_share_count' => $internal_share_count['count'], 'direct' => $direct_count['count'], 'shared' => $shared_count['count'], 'offplan' => $offplan['count']
                        );


                        $internal_share_total = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_internal_share.amount_I),2) AS `internal_share`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal_internal_share.agentID ='$internal_agent' " . $query_hub . " ");
                        $internal_share_rent = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_internal_share.amount_I),2) AS `internal_share`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal_internal_share.agentID ='$internal_agent' AND deal.category='rent' " . $query_hub . " ");
                        $internal_share_sale = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_internal_share.amount_I),2) AS `internal_share`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal_internal_share.agentID ='$internal_agent' AND deal.category='sale' " . $query_hub . " ");
                        $internal_share_offplan = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_internal_share.amount_I),2) AS `internal_share`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal_internal_share.agentID ='$internal_agent' AND deal.category='offplan' " . $query_hub . " ");
                        $internal_share_direct = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_internal_share.amount_I),2) AS `internal_share`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal_internal_share.agentID ='$internal_agent' AND deal.commission_type='direct' " . $query_hub . " ");
                        $internal_share_shared = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_internal_share.amount_I),2) AS `internal_share`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal_internal_share.agentID ='$internal_agent' AND deal.commission_type='shared' " . $query_hub . " ");

                        // new code TEST LAB BUD 1

                        $agent_INT_loop = $dbase->queryToWhile_2("SELECT deal_internal_share.dealID,deal_internal_share.agentID  
                        FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal_internal_share.agentID ='$internal_agent' " . $query_hub . " ");

                        $chart_loop = $dbase->queryToWhile_2("SELECT deal_internal_share.dealID,deal_internal_share.agentID,YEAR(deal.deal_date) AS `year`,MONTH(deal.deal_date) AS `month`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal_internal_share.agentID ='$internal_agent' " . $query_hub . " GROUP BY MONTH(deal.deal_date) ");

                        $temp_rrr = [];
                        $whole_chart = [];
                        foreach (array_filter($chart_loop) as $agent_key => $agent_va) {

                            $dealID = $agent_va['dealID'];
                            $agentID = $agent_va['agentID'];
                            $year = $agent_va['year'];
                            $month = $agent_va['month'];

                            $rent_chart = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,deal.category,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal` LEFT JOIN `deal_internal_share` ON deal.id=deal_internal_share.dealID WHERE deal_internal_share.agentID='$internal_agent' AND deal.category='rent' AND MONTH(deal.deal_date)='$month' AND YEAR(deal.deal_date)='$year' ");
                            $sale_chart = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,deal.category,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal` LEFT JOIN `deal_internal_share` ON deal.id=deal_internal_share.dealID WHERE deal_internal_share.agentID='$internal_agent' AND ( deal.category='sale' OR deal.category='sale' ) AND MONTH(deal.deal_date)='$month' AND YEAR(deal.deal_date)='$year' ");
                            $offplan_chart = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,deal.category,SUM(deal.purchase_price) AS `total_price`,ROUND(deal.commission_amount) AS `commission_amount` FROM `deal` LEFT JOIN `deal_internal_share` ON deal.id=deal_internal_share.dealID WHERE deal_internal_share.agentID='$internal_agent' AND deal.category='offplan' AND MONTH(deal.deal_date)='$month' AND YEAR(deal.deal_date)='$year' ");

                            $temp_rrr = array('year' => $year, 'month' => $month, 'rent' => $rent_chart['count'], 'sale' => $sale_chart['count'], 'offplan' => $offplan_chart['count']);
                            array_push($whole_chart, $temp_rrr);
                        }

                        $external_share_total = 0;
                        $external_share_rent = 0;
                        $external_share_sale = 0;
                        $external_share_offplan = 0;
                        $external_share_direct = 0;
                        $external_share_shared = 0;
                        foreach (array_filter($agent_INT_loop) as $agnt_key => $agnt_va) {

                            $dealID = $agnt_va['dealID'];
                            $agentID = $agnt_va['agentID'];

                            $external_share_total_q = $dbase->queryto_fetch_api("SELECT SUM(deal_external_share.share_amount) AS `external_share`  FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID WHERE deal.id ='$dealID' " . $query_hub . " ");
                            $external_share_total = $external_share_total_q['external_share'] + $external_share_total;
                            $external_share_total = round($external_share_total, 2);

                            $external_share_rent_q = $dbase->queryto_fetch_api("SELECT SUM(deal_external_share.share_amount) AS `external_share`  FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID WHERE deal.id ='$dealID' AND deal.category='rent' " . $query_hub . "  ");
                            $external_share_rent = $external_share_rent_q['external_share'] + $external_share_rent;
                            $external_share_rent = round($external_share_rent, 2);

                            $external_share_sale_q = $dbase->queryto_fetch_api("SELECT SUM(deal_external_share.share_amount) AS `external_share`  FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID WHERE deal.id ='$dealID' AND deal.category='sale' " . $query_hub . "  ");
                            $external_share_sale = $external_share_sale_q['external_share'] + $external_share_sale;
                            $external_share_sale = round($external_share_sale, 2);

                            $external_share_offplan_q = $dbase->queryto_fetch_api("SELECT SUM(deal_external_share.share_amount) AS `external_share`  FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID WHERE deal.id ='$dealID' AND deal.category='offplan' " . $query_hub . "  ");
                            $external_share_offplan = $external_share_offplan_q['external_share'] + $external_share_offplan;
                            $external_share_offplan = round($external_share_offplan, 2);

                            $external_share_direct_q = $dbase->queryto_fetch_api("SELECT SUM(deal_external_share.share_amount) AS `external_share`  FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID WHERE deal.id ='$dealID' AND deal.commission_type='direct' " . $query_hub . "  ");
                            $external_share_direct = $external_share_direct_q['external_share'] + $external_share_direct;
                            $external_share_direct = round($external_share_direct, 2);

                            $external_share_shared_q = $dbase->queryto_fetch_api("SELECT SUM(deal_external_share.share_amount) AS `external_share`  FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID WHERE deal.id ='$dealID' AND deal.commission_type='shared' " . $query_hub . " ");
                            $external_share_shared = $external_share_shared_q['external_share'] + $external_share_shared;
                            $external_share_shared = round($external_share_shared, 2);
                        }









                        $amount_array = array(
                            'total_amount' => $total_count['total_price'], 'rent_total' => $rent['total_price'], 'sale_total' => $sale['total_price'], 'offplan_total' => $offplan['total_price'], 'direct_total' => $direct_count['total_price'], 'shared_total' => $shared_count['total_price'],
                            'total_commission' => $total_count['commission_amount'], 'rent_commission' => $rent['commission_amount'], 'sale_commission' => $sale['commission_amount'], 'offplan_commission' => $offplan['commission_amount'], 'direct_commission' => $direct_count['commission_amount'], 'shared_commission' => $shared_count['commission_amount'],

                            'internal_share_total' => $internal_share_total['internal_share'], 'internal_share_rent' => $internal_share_rent['internal_share'], 'internal_share_sale' => $internal_share_sale['internal_share'], 'internal_share_offplan' => $internal_share_offplan['internal_share'], 'internal_share_direct' => $internal_share_direct['internal_share'], 'internal_share_shared' => $internal_share_shared['internal_share'],

                            'external_share_total' => $external_share_total, 'external_share_rent' => $external_share_rent, 'external_share_sale' => $external_share_sale, 'external_share_offplan' => $external_share_offplan, 'external_share_direct' => $external_share_direct, 'external_share_shared' => $external_share_shared
                        );



                        $category_loop = $dbase->queryToWhile_2("SELECT COUNT(*) AS `count`,deal.category FROM `deal` LEFT JOIN `deal_internal_share` ON deal.id=deal_internal_share.dealID WHERE deal_internal_share.agentID='$internal_agent'  GROUP BY deal.category ORDER BY `count` DESC LIMIT 4 ");

                        $quar_loop = $dbase->queryToWhile_2("SELECT QUARTER(deal.deal_date) AS `quarter`,COUNT(*) AS `count`,SUM(deal.purchase_price) AS `value` FROM `deal_internal_share` LEFT JOIN `deal`
                         ON deal.id=deal_internal_share.dealID WHERE deal_internal_share.agentID='$internal_agent' AND deal.deal_date<>''  GROUP BY `quarter` ");

                        // invoices & commission share 
                        $invoices_submitted = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(invoices.total_amount),2) AS `total_amount` FROM `invoices` LEFT JOIN `deal` ON deal.id =invoices.dealID LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id WHERE invoices.is_valid<>'NO' AND deal_internal_share.agentID='$internal_agent'  " . $query_hub . " ");
                        $partially_received = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(invoices.total_amount),2) AS `total_amount` FROM `invoices` LEFT JOIN `deal` ON deal.id =invoices.dealID LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id WHERE invoices.is_valid<>'NO'  " . $query_hub . " AND invoices.status ='partially_recieved' AND deal_internal_share.agentID='$internal_agent' ");
                        $fully_received = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(invoices.total_amount),2) AS `total_amount` FROM `invoices` LEFT JOIN `deal` ON deal.id =invoices.dealID LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id WHERE invoices.is_valid<>'NO' AND invoices.status ='fully_recieved' AND deal_internal_share.agentID='$internal_agent' " . $query_hub . "  ");
                        $commission_pending = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(invoices.total_amount),2) AS `total_amount` FROM `invoices` LEFT JOIN `deal` ON deal.id =invoices.dealID LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id WHERE invoices.is_valid<>'NO' AND invoices.status ='pending' AND deal_internal_share.agentID='$internal_agent' ");
                        $credit_notes = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(invoices.total_amount),2) AS `total_amount` FROM `invoices` LEFT JOIN `deal` ON deal.id =invoices.dealID LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id WHERE invoices.is_valid='NO' AND deal_internal_share.agentID='$internal_agent' " . $query_hub . " ");

                        $invoices_data = array('valid_invoices' => $invoices_submitted['count'], 'valid_invoices_amt' => $invoices_submitted['total_amount'], 'partially_received_amt' => $partially_received['total_amount'], 'partially_received' => $partially_received['count'], 'fully_received' => $fully_received['count'], 'fully_received_amt' => $fully_received['total_amount'], 'credit_note' => $credit_notes['count'], 'commission_pending' => $commission_pending['count'], 'commission_pending_amt' => $commission_pending['total_amount']);


                        $developer_loop = $dbase->querytoWhile_2("SELECT developer.title,COUNT(*) AS `count`, ROUND(SUM(`purchase_price`),2) AS 'purchase_price',ROUND(SUM(`commission_amount`),2) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID  LEFT JOIN `developer` ON developer.id = deal.developer WHERE deal.developer<>'' AND deal_internal_share.agentID='$internal_agent'  " . $query_hub . " GROUP BY deal.developer ORDER BY `count` DESC LIMIT 20 ");


                        $response = array(
                            'chart_data' => array_filter($whole_chart), 'invoices_data' => $invoices_data, 'developer_loop' => array_filter($developer_loop),
                            'status' => 'success', 'agent_data' => $agent_data, 'count_array' => $count_array, 'category_loop' => array_filter($category_loop), 'quar_data' => array_filter($quar_loop),
                            'amount_array' => $amount_array
                        );
                    }


                    if ($send->mode == 'view_internal_user') {


                        $id =  $acc_user_id;





                        $bank_details = $dbase->queryToWhile_2("SELECT `id`,`account_number`, `account_name`, `bank_name`, `branch_name`, `iban_number`, `swift`, `type_currency_account`, `account_type`, `status` FROM `bank_details` WHERE `customerID`='$id' AND `user_type`='internal_user' ");

                        $user_data = $dbase->queryto_fetch_api("SELECT user.emp_id,agent.advance_commission,user.reporting_manager,user.position,agent.commission_percentage ,user.join_date,user.branch,user.salary,agent.brn,user.id,user.userID,user.rank,user.first_name,user.last_name,user.phone,user.email,user.address,user.country,user.gender,user.date_of_birth,user.job,user.biometric_id,user.color,user.dp,user.modified_by,user.modified_date,user.created_by,user.created_date,user.status FROM `user` LEFT JOIN `agent` ON agent.userID = user.id LEFT JOIN `_country` ON _country.iso = user.country WHERE user.id='$id' ");

                        $userID = $user_data['userID'];

                        $nationality = $user_data['country'];
                        $nationality_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$nationality' ");
                        $items = [];
                        if ($mode == '4') {

                            $items = $dbase->queryToWhile_2("SELECT deal_internal_share.id AS `shareID` , deal_internal_share.dealID, deal_internal_share.agentID, deal_internal_share.percentage_A_A, deal_internal_share.amount_A, deal_internal_share.percentage_A_I, deal_internal_share.amount_I ,deal.id, deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.first_party, deal.second_party, deal.property_type AS `type` , deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name`, deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom, deal.created_by, DATE(deal.created_date) AS `created_date`, deal.modified_by, deal.modified_date, deal.gross_commission FROM `deal_internal_share`  LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID  WHERE deal_internal_share.agentID='$userID' ORDER BY deal.id DESC LIMIT 20 ");
                        }
                        $whole_array = [];
                        foreach (array_filter($items) as $item_key => $item_val) {
                            $first_party = $item_val['first_party'];
                            $second_party = $item_val['second_party'];
                            $first_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1` FROM `customer` WHERE `id`='$first_party' ");
                            $second_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1` FROM `customer` WHERE `id`='$second_party' ");
                            $temp_array = array('first_party_name' => $first_party_query['name'], 'second_party_name' => $second_party_query['name'], 'size' => $item_val['size'], 'size_unit' => $item_val['size_unit'], 'location' => $item_val['location'], 'project_name' => $item_val['project_name'], 'id' => $item_val['id'], 'type' => $item_val['type'], 'created_date' => $item_val['created_date'], 'commission_type' => $item_val['commission_type'], 'purchase_price' => $item_val['purchase_price'], 'gross_commission' => $item_val['gross_commission'], 'category' => $item_val['category'], 'commission_amount' => $item_val['commission_amount'], 'commission_percentage' => $item_val['commission_percentage'], 'first_party_phone' => $first_party_query['phone_1'], 'second_party_phone' => $second_party_query['phone_1']);
                            array_push($whole_array, $temp_array);
                        }

                        $leave_loop = $dbase->queryToWhile_2("SELECT  `title` ,`slug`,`max` FROM `leave_types` WHERE `status`='0'  ");
                        $temp_array = [];
                        $leave_whole = [];
                        foreach (array_filter($leave_loop) as $leave_key => $leave_val) {

                            $l_type = $leave_val['slug'];

                            $requests = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `leave_request` WHERE `requested_by`='$userID' AND YEAR(`from_date`)='$current_year' AND `leave_type`='$l_type' AND `status`='APPROVED' ");
                            $balance = $leave_val['max'] - $requests['count'];
                            $temp_array = array('title' => $leave_val['title'], 'slug' => $leave_val['slug'], 'max' => $leave_val['max'], 'used' => $requests['count'], 'balance' => $balance);
                            array_push($leave_whole, $temp_array);
                        }

                        $response = array(
                            'leave_array' => array_filter($leave_whole),
                            'data' => $user_data,
                            'deals' => array_filter($whole_array),
                            'nationality_data' => $nationality_data,
                            'bank' => array_filter($bank_details),
                            'status' => 'success'

                        );
                    }








                    if ($mode == 'list-cdf') {

                        $status_query = '';
                        if (isset($send->filter)) {
                        
                         $filter = json_decode($send->filter);
                         
                           
                            if (isset($filter->status)) {
                $status = mysqli_real_escape_string($tcon, $filter->status);
                if ($status != '') {
                    $status_query = " AND ( cdf_request.status = '$status' ) ";
                }
            }
                            
                            
                        }



                        $cdf_loop = $dbase->queryToWhile_2("SELECT `leadID`,`id`,`name`,`email`,`phone`,`commission_percentage`,`commission_amount`,`purchase_price`,`status`,`created_date`,`category` FROM `cdf_request` WHERE `agent`='$acc_user_id' ".$status_query." ");


                        $whole_array = [];
                        foreach (array_filter($cdf_loop) as $cdf_key => $cdf_val) {
                            $temp_array = [];
                            $cdfID = $cdf_val['id'];
                            $leadID = $cdf_val['leadID'];
                            $cdf_external_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `cdf_external_share` WHERE `cdfID`='$cdfID' ");
                            $cdf_internal_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `cdf_internal_share` WHERE `cdfID`='$cdfID' ");
                            $external_sum = $cdf_external_sum['sum'];
                            $internal_sum = $cdf_internal_sum['sum'];
                            $gross_commission =  $cdf_val['commission_amount'] - $external_sum;
                            $lead_data = $mbase->queryto_fetch_api("SELECT lead.id,lead.rent_sale AS `category`,lead.phone,lead.name,lead.email,lead.phone,area.title AS `community_name` FROM `lead`  LEFT JOIN `area` ON area.id = lead.com WHERE lead.id='$leadID' ");
                            $lead_profile = $mbase->queryto_fetch_api("SELECT `property_type` FROM `lead_profile` WHERE `leadID`='$leadID' ");


                            $temp_array = array(
                                'lead_data' => $lead_data, 'profile' => $lead_profile, 'cdfID' => $cdfID, 'leadID' => $cdf_val['leadID'], 'category' => $cdf_val['category'], 'external_sum' => $external_sum, 'internal_sum' => $internal_sum, 'gross_commission' => $gross_commission, 'purchase_price' => $cdf_val['purchase_price'],
                                'commission_amount' => $cdf_val['commission_amount'], 'phone' => $cdf_val['phone'], 'name' => $cdf_val['name'], 'email' => $cdf_val['email'], 'status' => $cdf_val['status'], 'created_date' => $cdf_val['created_date'],
                                'gross_commission' => $gross_commission
                            );

                            array_push($whole_array, $temp_array);
                        }



                        $response = array('list' => $whole_array, 'status' => 'success');
                    }
                }
            }
        }
    }
}



echo json_encode($response);

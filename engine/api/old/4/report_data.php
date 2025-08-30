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

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");

    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $keyw_query = '';
        if (isset($data->send)) {
            $send = json_decode($data->send);
            if (isset($send->mode)) {



                if ($send->mode == 'deal_list_report') {

                    $search_query = '';
                    $category_query = '';
                    $added_by_query = '';
                    $completion_query = '';
                    $dated_query = '';
                    $type_query = '';
                    $first_party_query = '';
                    $second_party_query = '';
                    $agent_query = '';
                    $agent_join = '';
                    $branch_query = '';
                    $ref_query = '';
                    $price_query = '';
                    $commission_type_query = '';

                    if (isset($send->filter)) {

                        $filter = json_decode($send->filter);

                        if (isset($filter->search)) {
                            $keyw = mysqli_real_escape_string($tcon, $filter->search);
                            if ($keyw != '') {
                                $search_query = " AND ( deal.ref_number = '$keyw' OR deal.location LIKE '%" . $keyw . "%' ) ";
                            }
                        }

                        if (isset($filter->p)) {
                            $party = mysqli_real_escape_string($tcon, $filter->p);
                            if ($party != '') {
                                $party_query = " AND (  deal.first_party = '$party' OR deal.second_party = '$party' ) ";
                            }
                        }
                        if (isset($filter->branch)) {
                            $branch = mysqli_real_escape_string($tcon, $filter->branch);
                            if ($branch != '') {
                                $branch_query = " AND (  deal.branch = '$branch' OR deal.branch = '$branch' ) ";
                            }
                        }

                        if (isset($filter->first_party)) {
                            $first_party = mysqli_real_escape_string($tcon, $filter->first_party);
                            if ($first_party != '') {
                                $first_party_query = " AND deal.first_party = '$first_party'  ";
                            }
                        }

                        if (isset($filter->second_party)) {
                            $second_party = mysqli_real_escape_string($tcon, $filter->second_party);
                            if ($second_party != '') {
                                $second_party_query = " AND deal.second_party = '$second_party'  ";
                            }
                        }

                        if (isset($filter->added_by)) {
                            $added_by = mysqli_real_escape_string($tcon, $filter->added_by);
                            if ($added_by != '') {
                                $added_by_query = " AND (  deal.created_by = '$added_by') ";
                            }
                        }

                        if (isset($filter->agent)) {
                            $agent = mysqli_real_escape_string($tcon, $filter->agent);
                            if ($agent != '') {
                                $agent_join = "LEFT JOIN `deal_internal_share` ON deal.id = deal_internal_share.dealID  ";
                                $agent_query = " AND deal_internal_share.agentID = '$agent' ";
                            }
                        }

                        if (isset($filter->type)) {
                            $type = mysqli_real_escape_string($tcon, $filter->type);
                            if ($type != '') {
                                $type_query = " AND (  deal.property_type = '$type') ";
                            }
                        }


                        if (isset($filter->commission_type)) {
                            $commission_type = mysqli_real_escape_string($tcon, $filter->commission_type);
                            if ($commission_type != '') {
                                $commission_type_query = " AND (  deal.commission_type = '$commission_type') ";
                            }
                        }

                        if (isset($filter->start_date) and isset($filter->end_date)) {
                            $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                            $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                            if ($start_date != '' and $end_date != '') {
                                $dated_query = " AND DATE(deal.deal_date) >= '" . $start_date . "' AND DATE(deal.deal_date)<= '" . $end_date . "' ";
                            }
                        }

                        if (isset($filter->start_ref) and isset($filter->end_ref)) {
                            $end_ref_ = mysqli_real_escape_string($tcon, $filter->end_ref);
                            $start_ref_ = mysqli_real_escape_string($tcon, $filter->start_ref);

                            $start_ref = explode('-', $start_ref_)[3];
                            $end_ref = explode('-', $end_ref_)[3];
                            if ($start_ref != '' and $end_ref != '') {
                                $ref_query = " AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(ref_number, '-', -1), '-', 1) AS UNSIGNED)
                    BETWEEN '$start_ref' AND '$end_ref' ";
                            }
                        }


                        if (isset($filter->start_price) and isset($filter->end_price)) {
                            $end_price = mysqli_real_escape_string($tcon, $filter->end_price);
                            $start_price = mysqli_real_escape_string($tcon, $filter->start_price);
                            if ($start_price != '' and $end_price != '') {
                                $price_query = " AND (deal.purchase_price > " . $start_price . " AND deal.purchase_price < " . $end_price . " )";
                            }
                        }

                        if (isset($filter->completion)) {
                            $completion = mysqli_real_escape_string($tcon, $filter->completion);
                            if ($completion != '') {
                                switch ($completion) {
                                    case 'l30':
                                        $completion_query = " AND deal.completion < '30' ";
                                        break;
                                    case 'b3050':
                                        $completion_query = " AND deal.completion >= '30' AND  deal.completion < '50' ";
                                        break;
                                    case 'b3050':
                                        $completion_query = " AND deal.completion >= '30' AND  deal.completion < '50' ";
                                        break;
                                    case 'b5075':
                                        $completion_query = " AND deal.completion >= '50' AND  deal.completion < '75' ";
                                        break;
                                    case 'a75':
                                        $completion_query = " AND deal.completion >=75 ";
                                        break;

                                    default:
                                        $completion_query = '';
                                        break;
                                }
                            }
                        }

                        if (isset($filter->category)) {
                            $category = mysqli_real_escape_string($tcon, $filter->category);
                            if ($category != '') {
                                $category_query = " AND (  deal.category = '$category') ";
                            }
                        }
                    }


                    $query_hub = $category_query . $completion_query . $price_query . $ref_query . $commission_type_query . $branch_query . $first_party_query . $second_party_query . $added_by_query . $agent_query . $type_query;

                    $total_deals = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` ,SUM(`purchase_price`) AS `total_price`,SUM(`commission_amount`) AS `commission_amount` FROM `deal` WHERE deal.id<>'' " . $query_hub . " ");
                    $internal_share_total = $dbase->queryto_fetch_api("SELECT SUM(deal_internal_share.final_agent_amount) AS `internal_share`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal.id <>'' " . $query_hub . " ");
                    $external_share_total = $dbase->queryto_fetch_api("SELECT SUM(deal_external_share.share_amount) AS `external_share`  FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID WHERE deal.id <>'' " . $query_hub . " ");
                    $total_indus = $dbase->queryto_fetch_api("SELECT SUM(deal_internal_share.amount_I) AS `sum`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal.id <>'' " . $query_hub . " ");
                    $turn_over = $dbase->queryto_fetch_api("SELECT SUM(deal.purchase_price) AS `sum`  FROM `deal` WHERE deal.id<>'' " . $query_hub . " ");

                    $response = array('turn_over' => $turn_over, 'total_indus' => $total_indus, 'total_deals' => $total_deals, 'internal_share_total' => $internal_share_total, 'external_share_total' => $external_share_total, 'status' => 'success');
                }



                if ($send->mode == 'agent_report') {
                    if (isset($send->id)) {

                        $query_hub = '';

                        $id = mysqli_real_escape_string($tcon, $send->id);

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
                            array_push($whole_chart,$temp_rrr);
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



                        $response = array('chart_data'=>array_filter($whole_chart),'invoices_data' => $invoices_data, 'developer_loop' => array_filter($developer_loop), 'status' => 'success', 'agent_data' => $agent_data, 'count_array' => $count_array, 'category_loop' => array_filter($category_loop), 'quar_data' => array_filter($quar_loop), 'amount_array' => $amount_array);
                    }
                }


                if ($send->mode == 'deal_report_general') {

                    $dated_query = '';
                    $developer_query = '';
                    if (isset($send->filter)) {
                        $filter = json_decode($send->filter);

                        if (isset($filter->start_date) and isset($filter->end_date)) {
                            $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                            $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                            if ($end_date != '' and $start_date != '') {
                                $dated_query = " AND DATE(deal.deal_date) >= '" . $start_date . "' AND DATE(deal.deal_date)<= '" . $end_date . "' ";
                            }
                        }
                        if (isset($filter->developer)) {
                            $developer = mysqli_real_escape_string($tcon, $filter->developer);
                            if ($developer != '') {
                                $developer_query = " AND deal.developer = '" . $developer . "'  ";
                            }
                        }
                    }
                    $query_hub = $dated_query . $developer_query;

                    $total_deals = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(`purchase_price`),2) AS `total_price`,ROUND(SUM(`commission_amount`),2) AS `commission_amount` FROM `deal` WHERE deal.id<>'' " . $query_hub . " ");
                    $rent = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(`purchase_price`),2) AS `total_price`,ROUND(SUM(`commission_amount`),2) AS `commission_amount` FROM `deal` WHERE `category`='rent' " . $query_hub . " ");
                    $sale = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(`purchase_price`),2) AS `total_price`,ROUND(SUM(`commission_amount`),2) AS `commission_amount` FROM `deal` WHERE `category`='sale' " . $query_hub . " ");
                    $offplan = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(`purchase_price`),2) AS `total_price`,ROUND(SUM(`commission_amount`),2) AS `commission_amount` FROM `deal` WHERE `category`='offplan' " . $query_hub . " ");
                    $direct = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(`purchase_price`),2) AS `total_price`,ROUND(SUM(`commission_amount`),2) AS `commission_amount` FROM `deal` WHERE `commission_type`='direct' " . $query_hub . " ");
                    $shared = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(`purchase_price`),2) AS `total_price`,ROUND(SUM(`commission_amount`),2) AS `commission_amount` FROM `deal` WHERE `commission_type`='shared' " . $query_hub . " ");
                    $bdo = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` WHERE `branch`='BDO' " . $query_hub . " ");
                    $dmcc = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` WHERE `branch`='DMCC' " . $query_hub . " ");

                    $agent_dmcc = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `user` WHERE user.rank='4' AND `branch`='DMCC' AND user.status<>'1' ");
                    $agent_bdo = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `user` WHERE user.rank='4' AND `branch`='BDO' AND user.status<>'1' ");

                    $dmcc_category = $dbase->queryToWhile_2("SELECT COUNT(*) AS `count`,`category` FROM `deal` WHERE `branch`='DMCC' " . $query_hub . " GROUP BY `category` ORDER BY `count` DESC LIMIT 4 ");
                    $bdo_category = $dbase->queryToWhile_2("SELECT COUNT(*) AS `count`,`category` FROM `deal` WHERE `branch`='BDO' " . $query_hub . " GROUP BY `category` ORDER BY `count` DESC LIMIT 4 ");



                    $internal_share_total = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_internal_share.final_agent_amount),2) AS `internal_share`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal.id <>'' " . $query_hub . " ");
                    $internal_share_rent = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_internal_share.final_agent_amount),2) AS `internal_share`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal.category='rent' " . $query_hub . " ");
                    $internal_share_sale = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_internal_share.final_agent_amount),2) AS `internal_share`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal.category='sale' " . $query_hub . " ");
                    $internal_share_offplan = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_internal_share.final_agent_amount),2) AS `internal_share`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal.category='offplan' " . $query_hub . " ");
                    $internal_share_direct = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_internal_share.final_agent_amount),2) AS `internal_share`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal.commission_type='direct' " . $query_hub . " ");
                    $internal_share_shared = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_internal_share.final_agent_amount),2) AS `internal_share`  FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal.commission_type='shared' " . $query_hub . " ");

                    $external_share_total = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_external_share.share_amount),2) AS `external_share`  FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID WHERE deal.id <>'' " . $query_hub . " ");
                    $external_share_rent = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_external_share.share_amount),2) AS `external_share`  FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID WHERE deal.category='rent' " . $query_hub . "  ");
                    $external_share_sale = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_external_share.share_amount),2) AS `external_share`  FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID WHERE deal.category='sale' " . $query_hub . "  ");
                    $external_share_offplan = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_external_share.share_amount),2) AS `external_share`  FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID WHERE deal.category='offplan' " . $query_hub . "  ");
                    $external_share_direct = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_external_share.share_amount),2) AS `external_share`  FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID WHERE deal.commission_type='direct' " . $query_hub . "  ");
                    $external_share_shared = $dbase->queryto_fetch_api("SELECT ROUND(SUM(deal_external_share.share_amount),2) AS `external_share`  FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID WHERE deal.commission_type='shared' " . $query_hub . " ");





                    $count_array = array('total' => $total_deals['count'], 'rent' => $rent['count'], 'sale' => $sale['count'], 'offplan' => $offplan['count'], 'direct' => $direct['count'], 'shared' => $shared['count'], 'bdo' => $bdo['count'], 'dmcc' => $dmcc['count'], 'agent_dmcc' => $agent_dmcc['count'], 'agent_bdo' => $agent_bdo['count'], 'bdo_category' => array_filter($bdo_category), 'dmcc_category' => array_filter($dmcc_category));

                    $amount_array = array(
                        'total_amount' => $total_deals['total_price'], 'rent_total' => $rent['total_price'], 'sale_total' => $sale['total_price'], 'offplan_total' => $offplan['total_price'], 'direct_total' => $direct['total_price'], 'shared_total' => $shared['total_price'],
                        'total_commission' => $total_deals['commission_amount'], 'rent_commission' => $rent['commission_amount'], 'sale_commission' => $sale['commission_amount'], 'offplan_commission' => $offplan['commission_amount'], 'direct_commission' => $direct['commission_amount'], 'shared_commission' => $shared['commission_amount'],

                        'internal_share_total' => $internal_share_total['internal_share'], 'internal_share_rent' => $internal_share_rent['internal_share'], 'internal_share_sale' => $internal_share_sale['internal_share'], 'internal_share_offplan' => $internal_share_offplan['internal_share'], 'internal_share_direct' => $internal_share_direct['internal_share'], 'internal_share_shared' => $internal_share_shared['internal_share'],

                        'external_share_total' => $external_share_total['external_share'], 'external_share_rent' => $external_share_rent['external_share'], 'external_share_sale' => $external_share_sale['external_share'], 'external_share_offplan' => $external_share_offplan['external_share'], 'external_share_direct' => $external_share_direct['external_share'], 'external_share_shared' => $external_share_shared['external_share']



                    );

                    $total_indus = $dbase->queryto_fetch_api("SELECT SUM(deal_internal_share.amount_I) AS `sum`  FROM `deal_internal_share` ");
                    $turn_over = $dbase->queryto_fetch_api("SELECT SUM(deal.purchase_price) AS `sum`  FROM `deal` WHERE deal.id<>'' " . $query_hub . " ");

                    $monthly_group = $dbase->querytoWhile_2("SELECT COUNT(*) AS `count`, SUM(`purchase_price`) AS 'sum', YEAR(deal.deal_date) AS `YEAR`,MONTH(deal.deal_date) AS `MONTH` FROM `deal` WHERE DATE(deal.deal_date) >= now()-interval 11  MONTH GROUP BY MONTH(deal.deal_date) ORDER BY DATE(deal.deal_date) ASC  ");


                    $agent_group = $dbase->queryToWhile_2("SELECT COUNT(*) AS `count` ,user.dp,user.first_name,user.last_name,user.id,user.userID,user.gender FROM `deal_internal_share`  LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID LEFT JOIN `user` ON user.userID=deal_internal_share.agentID WHERE user.rank='4' " . $query_hub . " GROUP BY deal_internal_share.agentID ORDER BY `count` DESC ");

                    $whole_array = [];
                    foreach (array_filter($agent_group) as $agk => $ag_val) {

                        $userID = $ag_val['userID'];
                        $user_name = $ag_val['first_name'] . ' ' . $ag_val['last_name'];
                        $deal_count = $ag_val['count'];
                        $deal_sum_ = $dbase->queryto_fetch_api("SELECT ROUND(SUM(`final_agent_amount`),2) AS `sum` FROM `deal_internal_share` WHERE `agentID`='$userID'  ");
                        $deal_sum = $deal_sum_['sum'];

                        $temp_array = array('id' => $ag_val['id'], 'amount' => $deal_sum, 'deal_count' => $deal_count, 'user_name' => $user_name, 'gender' => $ag_val['gender'], 'userID' => $userID, 'dp' => $ag_val['dp']);
                        array_push($whole_array, $temp_array);
                    }

                    $quar_loop_BDO = $dbase->queryToWhile_2("SELECT QUARTER(deal.deal_date) AS `quarter`,COUNT(*) AS `count`,SUM(deal.purchase_price) AS `value`,SUM(deal.commission_amount) AS `commission` FROM `deal` WHERE `branch`='BDO'  GROUP BY `quarter` ");

                    $quar_loop_DMCC = $dbase->queryToWhile_2("SELECT QUARTER(deal.deal_date) AS `quarter`,COUNT(*) AS `count`,SUM(deal.purchase_price) AS `value`,SUM(deal.commission_amount) AS `commission` FROM `deal` WHERE `branch`='DMCC'  GROUP BY `quarter` ");


                    // invoices & commission share 
                    $invoices_submitted = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(invoices.total_amount),2) AS `total_amount` FROM `invoices` LEFT JOIN `deal` ON deal.id =invoices.dealID WHERE invoices.is_valid<>'NO'  " . $query_hub . " ");
                    $partially_received = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(invoices.total_amount),2) AS `total_amount` FROM `invoices` LEFT JOIN `deal` ON deal.id =invoices.dealID WHERE invoices.is_valid<>'NO'  " . $query_hub . " AND invoices.status ='partially_recieved' ");
                    $fully_received = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(invoices.total_amount),2) AS `total_amount` FROM `invoices` LEFT JOIN `deal` ON deal.id =invoices.dealID WHERE invoices.is_valid<>'NO' AND invoices.status ='fully_recieved' " . $query_hub . "  ");
                    $commission_pending = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(invoices.total_amount),2) AS `total_amount` FROM `invoices` LEFT JOIN `deal` ON deal.id =invoices.dealID WHERE invoices.is_valid<>'NO' AND invoices.status ='pending'  ");
                    $credit_notes = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,ROUND(SUM(invoices.total_amount),2) AS `total_amount` FROM `invoices` LEFT JOIN `deal` ON deal.id =invoices.dealID WHERE invoices.is_valid='NO' " . $query_hub . " ");

                    $invoices_data = array('valid_invoices' => $invoices_submitted['count'], 'partially_received' => $partially_received['count'], 'fully_received' => $fully_received['count'], 'credit_note' => $credit_notes['count'], 'commission_pending' => $commission_pending['count'], 'valid_invoices_amt' => $invoices_submitted['total_amount'], 'partially_received_amt' => $partially_received['total_amount'], 'fully_received_amt' => $fully_received['total_amount'], 'credit_note_amt' => $credit_notes['total_amount'], 'commission_pending_amt' => $commission_pending['total_amount']);

                    $developer_loop = $dbase->querytoWhile_2("SELECT developer.title,COUNT(*) AS `count`, ROUND(SUM(`purchase_price`),2) AS 'purchase_price',ROUND(SUM(`commission_amount`),2) AS `commission_amount` FROM `deal` LEFT JOIN `developer` ON developer.id = deal.developer WHERE deal.developer<>''  " . $query_hub . " GROUP BY deal.developer ORDER BY `count` DESC LIMIT 20 ");


                    $response = array('developer_loop' => array_filter($developer_loop), 'amount_array' => array_filter($amount_array), 'invoices_data' => $invoices_data, 'status' => 'success', 'count_array' => array_filter($count_array), 'agent_loop' => array_filter($whole_array), 'month_group' => array_filter($monthly_group), 'quar_data_BDO' => array_filter($quar_loop_BDO), 'quar_data_DMCC' => array_filter($quar_loop_DMCC));
                }
            }
        }
    }
}


echo json_encode($response);

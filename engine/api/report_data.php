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

$current_year = date('Y');
$fy = $current_year;

ini_set('display_errors', 1);
error_reporting(E_ALL);




$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");

    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.company,user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $cCompany = $api_row['company'];

        $branch_query='';
        $branch_query_alt='';
        if($cCompany=='indus-speciality'){
        $branch_query_alt = " AND deal.branch = 'indus-speciality'  ";
        }

        if (isset($data->send)) {
            $send = json_decode($data->send);
            if (isset($send->mode)) {



               if ($send->mode == 'agent_report_single') {


                    $query_hub = '';
                    $commrec_query = '';


                    $fy_query = " AND YEAR(deal.deal_date) = '$fy' ";
                    if (isset($send->agent)) {
                        $agent = mysqli_real_escape_string($tcon, $send->agent);
                    }
                    if (isset($send->commrec)) {
                        $commrec = mysqli_real_escape_string($tcon, $send->commrec);
                        if ($commrec == 'SR') {
                            $commrec_query = " AND deal_accounts_calc.invoice > 0 AND deal_accounts_calc.commission_received > 0 ";
                        }
                        if ($commrec == 'SNR') {
                            $commrec_query = " AND deal_accounts_calc.invoice > 0 AND deal_accounts_calc.commission_received = 0 ";
                        }
                        if ($commrec == 'NS') {
                            $commrec_query = " AND deal_accounts_calc.invoice = 0 ";
                        }
                    }

                    $agent_data = $dbase->queryto_fetch_api("SELECT user.payment_package,user.multiple_factor,user.pay_type,DATE(user.join_date) AS `join_date`,user.is_login,user.biometric_id,user.emp_id,agent.advance_commission,user.reporting_manager,user.position,user.join_date,user.branch,agent.commission_percentage ,user.salary,agent.brn,DATE(user.date_of_birth) AS `date_of_birth` ,user.address,user.country,user.gender,user.dp,user.job,user.color,user.id,CONCAT(user.first_name,' ',user.last_name) AS `fullname`,user.first_name ,user.phone,user.email,user.userID,user.status,user.rank,user.created_date,user.created_by,user.modified_date,user.created_by FROM `user` LEFT JOIN `agent` ON agent.userID = user.id WHERE user.userID = '$agent' ");

                    $report_data = $dbase->queryto_fetch_api("SELECT user.status,SUM(deal.purchase_price) AS `deal_value`, user.dp,user.branch,user.first_name,user.last_name,user.id,user.branch,user.userID  FROM `user` INNER JOIN `deal_internal_share` ON deal_internal_share.agentID = user.userID LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID=deal.id WHERE user.userID='$agent' " . $fy_query . " " . $commrec_query . "  ");

                    if (isset($send->fy)) {
                        $fy = mysqli_real_escape_string($tcon, $send->fy);
                        $fy_query = " AND  YEAR(deal.deal_date) = '$fy' ";
                    }



                    $currentMonth = date('n');
                    $currentQuarter = $dbase->getQuarter($currentMonth);
                    $months_worked = $dbase->getMonthsWorked($agent_data, $fy);

                    if ($fy != $current_year) {
                        $fy_full_date = $fy . '-12-31';
                    } else {
                        $fy_full_date = date('Y-m-d');
                    }

                    $join_date = isset($agent_data['join_date']) ? $agent_data['join_date'] : '';

                    $fraction = $currentMonth;
                    if ($join_date != '') {
                        $join_year = date('Y', strtotime($join_date));
                        if ($join_year == $fy) {
                            $dateA = $join_date;
                            $dateB = $fy_full_date;
                            $fraction =  $dbase->findDateFraction($dateA, $dateB);
                        } else {
                            $dateA = $fy . '-01-01';
                            $dateB = $fy_full_date;
                            $fraction =  $dbase->findDateFraction($dateA, $dateB);
                        }
                    }



                    $res_query = " AND deal.cancelled <> 1 AND deal.deleted <> 1 ";

                    $deal_row = $dbase->queryto_fetch_api("SELECT SUM(deal_accounts_calc.net_indus) AS `net_indus`,SUM(deal_accounts_calc.external_share) AS `external_share` ,COUNT(*) AS `count` ,SUM(deal.purchase_price) AS `deal_value`,SUM(deal.gross_commission) AS `gross_commission` ,SUM(deal.commission_amount) AS `total_commission` ,deal.id AS `dealID` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID = deal.id  LEFT JOIN `user` ON deal_internal_share.agentID = user.userID WHERE deal_internal_share.agentID='$agent' " . $fy_query . " " . $commrec_query . " " . $res_query . "  ");


                    $main_internal_share_ = $dbase->queryto_fetch_api("SELECT SUM(deal_internal_share.final_agent_amount) AS `sum`,SUM(deal_internal_share.amount_I) AS `sum_amount_I`,SUM(deal_internal_share.amount_A) AS `sum_amount_A` FROM `deal_internal_share` LEFT JOIN `user` ON user.userID= deal_internal_share.agentID LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID=deal.id WHERE deal_internal_share.agentID='$agent' " . $fy_query . " " . $commrec_query . " " . $res_query . " ");
                    $main_agent_comm = $main_internal_share_['sum'];

                    $main_agent_gross = $main_internal_share_['sum_amount_A'];
                    $monthly_avg = 0;
                    $net_indus = $main_internal_share_['sum_amount_I'];
                    $monthly_net_avg = 0;

                    $monthly_agent_gross = $main_agent_gross / $fraction;
                    $quarter_elig = $monthly_agent_gross / 3;

                    // check leap year later
                    $other_agent_gross = $deal_row['gross_commission'] -  $main_agent_gross;

                    $total_internal_share_ = $dbase->queryto_fetch_api("SELECT SUM(deal_internal_share.amount_I) AS `sum_amount_I`,SUM(deal_internal_share.amount_A) AS `sum_amount_A` FROM `deal_internal_share` LEFT JOIN `user` ON user.userID= deal_internal_share.agentID LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID=deal.id WHERE deal.id<>'' " . $fy_query . " " . $commrec_query . " " . $res_query . " ");
                    $total_agent_gross = $total_internal_share_['sum_amount_A'];
                    $total_net_indus = $total_internal_share_['sum_amount_I'];

                    $report_array = array('quarter_gross' => $quarter_elig, 'monthly_agent_gross' => $monthly_agent_gross, 'fraction' => $fraction, 'months' => $months_worked, 'salary' => $agent_data['salary'], 'pay_type' => $agent_data['pay_type'], 'branch' => $agent_data['branch'], 'dp' => $agent_data['dp'], 'fullname' => $agent_data['fullname'], 'userID' => $agent, 'total_deals' => $deal_row['count'], 'total_value' => $deal_row['deal_value'], 'total_commission' => $deal_row['total_commission'], 'total_external' => $deal_row['external_share'], 'gross_commission' => $deal_row['gross_commission'], 'main_agent_comm' => $main_agent_comm, 'main_agent_gross' => $main_agent_gross, 'other_agent_gross' => $other_agent_gross, 'net_indus' => $main_internal_share_['sum_amount_I'], 'monthly_avg' => $monthly_avg, 'monthly_net_indus' => $monthly_net_avg, 'total_agent_gross' => $total_agent_gross, 'total_net_indus' => $total_net_indus);


                    // new code end
                    if (isset($agent_data['userID'])) {
                        $internal_agent = $agent_data['userID'];


                        $category_loop_main = $dbase->queryToWhile_2("SELECT SUM(deal_internal_share.final_agent_amount) AS `main_agent_commission`,SUM(deal_internal_share.amount_I) AS `indus_amount`,SUM(deal_internal_share.amount_A) AS `agent_gross`,deal.category,_datatypes.slug,_datatypes.name, SUM(deal_accounts_calc.net_indus) AS `net_indus`,SUM(deal_accounts_calc.external_share) AS `external_share` ,COUNT(*) AS `count` ,SUM(deal.purchase_price) AS `deal_value`,SUM(deal.gross_commission) AS `gross_commission` ,SUM(deal.commission_amount) AS `total_commission` ,deal.id AS `dealID` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID = deal.id  LEFT JOIN `user` ON deal_internal_share.agentID = user.userID LEFT JOIN `_datatypes` ON  _datatypes.slug = deal.category WHERE deal_internal_share.agentID='$agent' " . $fy_query . " $commrec_query " . $res_query . " GROUP BY deal.category ORDER BY `count` DESC ");
                        $category_loop = [];

                        $cat_developer_loop = $dbase->queryToWhile_2("SELECT customer.name AS `name` ,SUM(deal_internal_share.final_agent_amount) AS `main_agent_commission`,SUM(deal_internal_share.amount_I) AS `indus_amount`,SUM(deal_internal_share.amount_A) AS `agent_gross`,deal.category,deal.first_party AS `slug` , SUM(deal_accounts_calc.net_indus) AS `net_indus`,SUM(deal_accounts_calc.external_share) AS `external_share` ,COUNT(*) AS `count` ,SUM(deal.purchase_price) AS `deal_value`,SUM(deal.gross_commission) AS `gross_commission` ,SUM(deal.commission_amount) AS `total_commission` ,deal.id AS `dealID` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID = deal.id  LEFT JOIN `user` ON deal_internal_share.agentID = user.userID LEFT JOIN `customer` ON  customer.id = deal.first_party WHERE deal_internal_share.agentID='$agent' AND deal.category = 'offplan' " . $fy_query . " $commrec_query " . $res_query . " GROUP BY deal.first_party ORDER BY `count` DESC  ");

                        foreach (array_filter($category_loop_main) as $cat_key => $cat_val) {
                            $category_temp = [];
                            $category = $cat_val['category'];

                            $other_agent_gross_temp = $cat_val['gross_commission'] -  $cat_val['agent_gross'];
                            $category_temp = array('slug' => $cat_val['slug'], 'name' => $cat_val['name'], 'count' => $cat_val['count'], 'purchase_price' => $cat_val['deal_value'], 'commission_amount' => $cat_val['total_commission'], 'gross_commission' => $cat_val['gross_commission'], 'external_share' => $cat_val['external_share'], 'agent_gross' => $cat_val['agent_gross'], 'agent_commission' => $cat_val['main_agent_commission'], 'other_agent_gross' => $other_agent_gross_temp, 'indus_amount' => $cat_val['indus_amount']);
                            array_push($category_loop, $category_temp);
                        }

                        // $quar_loop = $dbase->queryToWhile_2("SELECT QUARTER(deal.deal_date) AS `quarter`,COUNT(*) AS `count`,SUM(deal_accounts_calc.internal_share) AS `value` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID=deal.id  WHERE deal_internal_share.agentID='$internal_agent' AND deal.deal_date<>'' " . $fy_query . " $commrec_query " . $res_query . " GROUP BY `quarter` ");

                        $quar_loop = $dbase->queryToWhile_2("SELECT
    QUARTER(deal.deal_date) AS `quarter`,
    COUNT(*) AS `count`,
    SUM(COALESCE(deal.gross_commission, 0)) AS `value`
FROM `deal_internal_share`
LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID
LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID = deal.id
WHERE
    deal_internal_share.agentID = '$internal_agent'
    AND deal.deal_date IS NOT NULL
    " . $fy_query . " $commrec_query " . $res_query . "
GROUP BY QUARTER(deal.deal_date) ");




                        $total_deals = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal_accounts_calc.internal_share) AS `gross_commission`,SUM(deal_internal_share.final_agent_amount) AS `final_agent_amount`,SUM(deal_internal_share.amount_I) AS `indus_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID LEFT JOIN `deal_accounts_calc` ON  deal_accounts_calc.dealID = deal.id WHERE deal_internal_share.agentID ='$internal_agent' " . $fy_query . " $commrec_query " . $res_query . " ");

                        $expenses = $dbase->queryToWhile_2("SELECT expenses.amount,expenses.dated,expenses.comment,expenses.purpose FROM `expenses` WHERE expenses.userID ='$internal_agent' AND `type`<>'pandl' AND YEAR(expenses.dated)='$fy' ");
                        $incomes = $dbase->queryToWhile_2("SELECT incomes.id, incomes.purpose, incomes.comment, incomes.userID, incomes.dated, incomes.amount, incomes.created_date, incomes.created_by, incomes.modified_date, incomes.modified_by, incomes.income_type FROM `incomes` WHERE incomes.userID ='$internal_agent' AND YEAR(incomes.dated)='$fy'  ");
                        $pandl_expenses = $dbase->queryToWhile_2("SELECT expenses.amount,expenses.dated,expenses.comment,expenses.purpose FROM `expenses` WHERE expenses.userID ='$internal_agent' AND `type`='pandl' AND YEAR(expenses.dated)='$fy' ");
                        $expenses_total = $dbase->queryto_fetch_api("SELECT SUM(expenses.amount) AS `amount` FROM `expenses` WHERE expenses.userID ='$internal_agent' AND `type`<>'pandl' AND YEAR(expenses.dated)='$fy' ");
                        $pandl_total = $dbase->queryto_fetch_api("SELECT SUM(expenses.amount) AS `amount` FROM `expenses` WHERE expenses.userID ='$internal_agent' AND `type`='pandl' AND YEAR(expenses.dated)='$fy' ");
                        $income_total_q = $dbase->queryto_fetch_api("SELECT SUM(incomes.amount) AS `amount` FROM `incomes` WHERE incomes.userID ='$internal_agent' AND YEAR(incomes.dated)='$fy' ");
                        $fy_minus = $fy - 1;
                        $opening_balance = $dbase->queryto_fetch_api("SELECT `amount` FROM `opening_balance` WHERE `userID` ='$internal_agent' AND `year`='$fy_minus' ");

                        $outstanding = $total_deals['final_agent_amount'] - $expenses_total['amount'];

                        $pandl_total = isset($pandl_total['amount']) ? $pandl_total['amount'] : 0;
                        $income_total = isset($income_total_q['amount']) ? $income_total_q['amount'] : 0;


                        $op_balance = 0;
                        if ($fy == '2023') {
                            $op_balance = isset($opening_balance['amount']) ? $opening_balance['amount'] : 0;
                        } else {
                            $op_balance = $dbase->getOpeningBalance($agent, $fy);
                        }

                        $active_package = $dbase->getActivePackage2($agent_data, $fy);


                        $response = array('income_list'=>array_filter($incomes),'income_total'=>$income_total,'active_package' => $active_package, 'pandl_total' => $pandl_total, 'pandl_expenses' => array_filter($pandl_expenses), 'opening_balance' => $op_balance, 'expenses' => array_filter($expenses), 'total_expense' => $expenses_total['amount'], 'outstanding' => $outstanding, 'developer_loop' => array_filter($cat_developer_loop), 'status' => 'success', 'agent_data' => $agent_data, 'category_loop' => array_filter($category_loop), 'quar_data' => array_filter($quar_loop), 'report_data' => $report_array);
                    }
                }

                if ($send->mode == 'deal_list_report') {

                    $search_query = '';
                    $category_query = '';
                    $added_by_query = '';
                    $completion_query = '';
                    $dated_query = '';
                    $type_query = '';
                    $first_party_query = '';
                    $gross_query = '';
                    $second_party_query = '';
                    $agent_query = '';
                    $agent_join = '';
                    // $branch_query = '';
                    $location_query = '';
                    $ref_query = '';
                    $price_query = '';
                    $unit_query = '';
                    $project_query = '';
                    $invoice_query = '';
                    $tally_query = '';
                    $commission_type_query = '';
                    $commission_query = '';
                    $lms_id_query = '';
                    $lms_con_query = '';
                    $com_rec_query = '';
                    $cancelled_query = '';
                    $lead_source_query = '';
                    $cancelled = '';
                    $canc_query='';
                    $fy_query = " AND YEAR(deal.deal_date) IN ($fy)  ";

                    if (isset($send->filter)) {

                        $filter = json_decode($send->filter);

                        // $fy_query = " AND YEAR(deal.deal_date) = '$fy' ";
                        // if (isset($filter->fy)) {
                        //     $fy = mysqli_real_escape_string($tcon, $filter->fy);
                        //     $fy_query = " AND  YEAR(deal.deal_date) = '$fy' ";
                        // }

                        if (isset($filter->fy)) {
                    $fy_combined=$filter->fy;
                    if($fy_combined!=''){
                    $fy_query = " AND YEAR(deal.deal_date) IN ($fy_combined)  ";
                    }
            }

                        if (isset($filter->search)) {
                            $keyw = mysqli_real_escape_string($tcon, $filter->search);
                            if ($keyw != '') {
                                $search_query = " AND ( deal.ref_number = '$keyw' OR deal.location LIKE '%" . $keyw . "%' ) ";
                            }
                        }


                        if (isset($filter->lead_source)) {
                            $lead_source = mysqli_real_escape_string($tcon, $filter->lead_source);
                            if ($lead_source != '') {
                                $lead_source_query = " AND (  deal.lead_source = '$lead_source') ";
                            }
                        }

                        if (isset($filter->tally)) {
                            $tally_v = mysqli_real_escape_string($tcon, $filter->tally);
                            if ($tally_v == 'true') {
                                $tally_query = " AND (  deal_accounts_calc.tally = '0') ";
                            } elseif ($tally_v == 'incomplete') {
                                $tally_query = " AND (  deal_accounts_calc.tally = 'incomplete') ";
                            } else {
                                $tally_query = " AND (  deal_accounts_calc.tally <> 'incomplete' AND  deal_accounts_calc.tally <> '0'  ) ";
                            }
                        }


                        if (isset($filter->invoice)) {
                            $invoice_v = mysqli_real_escape_string($tcon, $filter->invoice);
                            if ($invoice_v == 'not-submitted') {
                                $invoice_query = " AND (  deal_accounts_calc.invoice =  '0' OR  deal_accounts_calc.invoice = '' ) ";
                            } elseif ($invoice_v == 'partial') {
                                $invoice_query = " AND ( deal_accounts_calc.invoice > 0 AND deal_accounts_calc.invoice < 100 ) ";
                            } elseif ($invoice_v == 'full') {
                                $invoice_query = " AND (  deal_accounts_calc.invoice = 100 ) ";
                            } else {
                                $invoice_v = intval($invoice_v);
                                if (is_int($invoice_v)) {
                                    $invoice_query = " AND (  deal_accounts_calc.invoice = '$invoice_v' ) ";
                                }
                            }
                        }


                        if (isset($filter->unit)) {
                            $unit = mysqli_real_escape_string($tcon, $filter->unit);
                            if ($unit != '') {
                                $unit_query = " AND ( deal.unit_number = '$unit' OR deal.unit_number LIKE '%" . $unit . "%' ) ";
                            }
                        }

                        if (isset($filter->location)) {
                            $location = mysqli_real_escape_string($tcon, $filter->location);
                            if ($location != '') {
                                $location_query = " AND ( deal.location = '$location' OR deal.location LIKE '%" . $location . "%' ) ";
                            }
                        }




                        if (isset($filter->p)) {
                            $party = mysqli_real_escape_string($tcon, $filter->p);
                            if ($party != '') {
                                $party_query = " AND (  deal.first_party = '$party' OR deal.second_party = '$party' ) ";
                            }
                        }
                        // if (isset($filter->branch)) {
                        //     $branch = mysqli_real_escape_string($tcon, $filter->branch);
                        //     if ($branch != '') {
                        //         $branch_query = " AND (  deal.branch = '$branch' OR deal.branch = '$branch' ) ";
                        //     }
                        // }

                        if($cCompany=='indus-speciality'){
                        $branch_query = " " ;
                        }
                        if($cCompany!='indus-speciality'){
                        $branch_query = "AND ( deal.branch = 'Both' OR deal.branch = 'BDO' OR deal.branch = 'DMCC'  )" ;
                        }
                        if (isset($filter->branch)) {
                            $branch_combined = '';
                            if (is_array($filter->branch)) {
                                $branch_len = sizeof($filter->branch);
                                if ($branch_len > 0) {
                                    for ($si = 0; $si < $branch_len; $si++) {
                                        $branch_combined .= "'" . mysqli_real_escape_string($tcon, $filter->branch[$si]) . "',";
                                    }
                                    $branch_combined = rtrim($branch_combined, ',');
                                    $branch_query = " AND deal.branch IN ($branch_combined) ";
                                }
                            } else {
                                $branch = mysqli_real_escape_string($tcon, $filter->branch);
                                if ($branch != '') {
                                    // Check if it's a comma-separated list
                                    if (strpos($branch, ',') !== false) {
                                        $branch_arr = explode(',', $branch);
                                        $branch_combined = '';
                                        foreach ($branch_arr as $b) {
                                            $branch_combined .= "'" . mysqli_real_escape_string($tcon, trim($b)) . "',";
                                        }
                                        $branch_combined = rtrim($branch_combined, ',');
                                        $branch_query = " AND deal.branch IN ($branch_combined) ";
                                    } else {
                                        $branch_query = " AND   deal.branch = '$branch' ";
                                    }
                                }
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

                        // if (isset($filter->agent)) {
                        //     $agent = mysqli_real_escape_string($tcon, $filter->agent);
                        //     if ($agent != '') {
                        //         $agent_join = "LEFT JOIN `deal_internal_share` ON deal.id = deal_internal_share.dealID  ";
                        //         $agent_query = " AND deal_internal_share.agentID = '$agent' ";
                        //     }
                        // }

                        if (isset($filter->agent)) {

                            $agent_combined = '';
                            if (is_array($filter->agent)) {
                                $agent_len = sizeof($filter->agent);
                                $agent_join = "LEFT JOIN `deal_internal_share` ON deal.id = deal_internal_share.dealID  ";
                                if ($agent_len > 0) {
                                    for ($si = 0; $si < $agent_len; $si++) {
                                        $agent_combined .= "'" . $filter->agent[$si] . "',";
                                    }
                                    $agent_combined = rtrim($agent_combined, ',');
                                    $agent_query = " AND deal_internal_share.agentID IN ($agent_combined)  ";
                                }
                            } else {
                                $agent_combined = $send->agent;
                                $agent_query = " AND deal_internal_share.agentID = '$agent_combined'  ";
                            }
                        }




                        if (isset($filter->type)) {
                            $type = mysqli_real_escape_string($tcon, $filter->type);
                            if ($type != '') {
                                $type_query = " AND (  deal.property_type = '$type') ";
                            }
                        }

                        if (isset($filter->project)) {
                            $project = mysqli_real_escape_string($tcon, $filter->project);
                            if ($project != '') {
                                $project_query = " AND ( deal.project = '$project' OR deal.project LIKE '%" . $project . "%' )  ";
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
                                $fy_query='';
                                $dated_query = " AND DATE(deal.deal_date) >= '" . $start_date . "' AND DATE(deal.deal_date)<= '" . $end_date . "' ";
                            }
                        }

                        if (isset($filter->start_ref) and isset($filter->end_ref)) {
                            $end_ref_ = mysqli_real_escape_string($tcon, $filter->end_ref);
                            $start_ref_ = mysqli_real_escape_string($tcon, $filter->start_ref);

                            $start_ref = explode('-', $start_ref_)[3];
                            $end_ref = explode('-', $end_ref_)[3];
                            if ($start_ref != '' and $end_ref != '') {
                                $ref_query = " AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(ref_number, '-', -1), '-', 1) AS UNSIGNED) BETWEEN '$start_ref' AND '$end_ref' ";
                            }
                        }


                        if (isset($filter->start_comm) and isset($filter->end_comm)) {
                            $end_comm = mysqli_real_escape_string($tcon, $filter->end_comm);
                            $start_comm = mysqli_real_escape_string($tcon, $filter->start_comm);
                            if ($start_comm != '' and $end_comm != '') {
                                $commission_query = " AND (deal.commission_amount > " . $start_comm . " AND deal.commission_amount < " . $end_comm . " )";
                            }
                        }


                        if (isset($filter->start_price) and isset($filter->end_price)) {
                            $end_price = mysqli_real_escape_string($tcon, $filter->end_price);
                            $start_price = mysqli_real_escape_string($tcon, $filter->start_price);
                            if ($start_price != '' and $end_price != '') {
                                $price_query = " AND (deal.purchase_price > " . $start_price . " AND deal.purchase_price < " . $end_price . " )";
                            }
                        }

                        if (isset($filter->start_gross) and isset($filter->end_gross)) {
                            $end_gross = mysqli_real_escape_string($tcon, $filter->end_gross);
                            $start_gross = mysqli_real_escape_string($tcon, $filter->start_gross);
                            if ($start_gross != '' and $end_gross != '') {
                                $gross_query = " AND (deal.gross_commission > " . $start_gross . " AND deal.gross_commission < " . $end_gross . " )";
                            }
                        }
                        $external_query = '';
                        if (isset($filter->start_ext) and isset($filter->end_ext)) {
                            $end_ext = mysqli_real_escape_string($tcon, $filter->end_ext);
                            $start_ext = mysqli_real_escape_string($tcon, $filter->start_ext);
                            if ($start_ext != '' and $end_ext != '') {
                                $external_query = " AND (deal_accounts_calc.external_share > " . $start_ext . " AND deal_accounts_calc.external_share < " . $end_ext . " )";
                            }
                        }
                        $internal_query = '';
                        if (isset($filter->start_int) and isset($filter->end_int)) {
                            $end_int = mysqli_real_escape_string($tcon, $filter->end_int);
                            $start_int = mysqli_real_escape_string($tcon, $filter->start_int);
                            if ($start_int != '' and $end_int != '') {
                                $internal_query = " AND (deal_accounts_calc.internal_share > " . $start_int . " AND deal_accounts_calc.internal_share < " . $end_int . " )";
                            }
                        }
                        $vat_query = '';
                        if (isset($filter->start_vat) and isset($filter->end_vat)) {
                            $end_vat = mysqli_real_escape_string($tcon, $filter->end_vat);
                            $start_vat = mysqli_real_escape_string($tcon, $filter->start_vat);
                            if ($start_vat != '' and $end_vat != '') {
                                $vat_query = " AND (deal.VAT_amount > " . $start_vat . " AND deal.VAT_amount < " . $end_vat . " )";
                            }
                        }

                        $size_query = '';
                        if (isset($filter->start_size) and isset($filter->end_size)) {
                            $end_size = mysqli_real_escape_string($tcon, $filter->end_size);
                            $start_size = mysqli_real_escape_string($tcon, $filter->start_size);
                            if ($start_size != '' and $end_size != '') {
                                $size_query = " AND (deal.size > " . $start_size . " AND deal.size < " . $end_size . " )";
                            }
                        }

                         $si_agent_query = '';
            if (isset($filter->si_agent)) {
                $si_agent = mysqli_real_escape_string($tcon, $filter->si_agent);
                if ($si_agent != '') {
                    $agent_join = " LEFT JOIN `deal_internal_share` ON deal.id = deal_internal_share.dealID ";
                    $si_agent_query = " AND deal_internal_share.agentID = '$si_agent ' ";
                }
            }


                        $net_indus_query = '';
                        if (isset($filter->start_net) and isset($filter->end_net)) {
                            $end_net = mysqli_real_escape_string($tcon, $filter->end_net);
                            $start_net = mysqli_real_escape_string($tcon, $filter->start_net);
                            if ($start_net != '' and $end_net != '') {
                                $net_indus_query = " AND (deal_accounts_calc.net_indus > " . $start_net . " AND deal_accounts_calc.net_indus < " . $end_net . " )";
                            }
                        }

                        if (isset($filter->lms_id)) {
                            $lms_id = mysqli_real_escape_string($tcon, $filter->lms_id);
                            if ($lms_id != '') {
                                $lms_id_query = " AND (  deal.lms_id = '$lms_id') ";
                            }
                        }
                        if (isset($filter->lms_con)) {
                            $lms_con = mysqli_real_escape_string($tcon, $filter->lms_con);
                            if ($lms_con == 'YES') {
                                $lms_con_query = " AND   deal.lms_id <> '' ";
                            }
                            if ($lms_con == 'NO') {
                                $lms_con_query = " AND   deal.lms_id = '' ";
                            }
                        }

                         if (isset($filter->com_rec)) {
                $com_rec = mysqli_real_escape_string($tcon, $filter->com_rec);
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
                            error_log("Report API - Category filter received: " . print_r($filter->category, true));
                            $cat_combined = '';
                            if (is_array($filter->category)) {
                                $cat_len = sizeof($filter->category);
                                if ($cat_len > 0) {
                                    for ($si = 0; $si < $cat_len; $si++) {
                                        $cat_combined .= "'" . $filter->category[$si] . "',";
                                    }
                                    $cat_combined = rtrim($cat_combined, ',');
                                    $category_query = " AND deal.category IN ($cat_combined)  ";
                                }
                            } else if (is_string($filter->category) && !empty($filter->category)) {
                                // Handle comma-separated string
                                $categories = explode(',', $filter->category);
                                if (count($categories) > 0) {
                                    for ($si = 0; $si < count($categories); $si++) {
                                        $cat_combined .= "'" . trim($categories[$si]) . "',";
                                    }
                                    $cat_combined = rtrim($cat_combined, ',');
                                    $category_query = " AND deal.category IN ($cat_combined)  ";
                                }
                            }
                        }

                        $payout_internal_query = '';
                        if (isset($filter->end_payout_internal) and isset($filter->start_payout_internal)) {
                            $end_payout_internal = mysqli_real_escape_string($tcon, $filter->end_payout_internal);
                            $start_payout_internal = mysqli_real_escape_string($tcon, $filter->start_payout_internal);
                            if ($start_payout_internal != '' and $end_payout_internal != '') {
                                $payout_internal_query = " AND (deal_accounts_calc.payout_internal > " . $start_payout_internal . " AND deal_accounts_calc.payout_internal < " . $end_payout_internal . " )";
                            }
                        }

                        $payout_external_query = '';
                        if (isset($filter->start_payout_external) and isset($filter->end_payout_external)) {

                            $start_payout_external = mysqli_real_escape_string($tcon, $filter->start_payout_external);
                            $end_payout_external = mysqli_real_escape_string($tcon, $filter->end_payout_external);

                            if ($start_payout_external != '' and $end_payout_external != '') {
                                $payout_external_query = " AND (deal_accounts_calc.payout_external > " . $start_payout_external . " AND deal_accounts_calc.payout_external < " . $end_payout_external . " )";
                            }
                        }

                          $payout_query = '';
            if (isset($filter->start_payout) and isset($filter->end_payout)) {
                $end_payout = mysqli_real_escape_string($tcon, $filter->end_payout);
                $start_payout = mysqli_real_escape_string($tcon, $filter->start_payout);
                if ($start_payout != '' and $end_payout != '') {
                    $payout_query = " AND (deal_accounts_calc.payout > " . $start_payout . " AND deal_accounts_calc.payout < " . $end_payout . " )";
                }
            }


                         if (isset($filter->cancelled)) {
                $cancelled = mysqli_real_escape_string($tcon, $filter->cancelled);
                if ($cancelled != '') {
                    if($cancelled=='YES'){
                    $cancelled_query = " ";
                    }
                    elseif($cancelled=='NO'){
                    $cancelled_query = " AND ( deal.cancelled <> '1' OR deal.cancelled = '' )  ";
                    }
                }
            }

               if (isset($filter->canc)) {
                $canc = mysqli_real_escape_string($tcon, $filter->canc);
                if ($canc != '') {
                     $cancelled_query='';
                    $canc_query = " AND (  deal.cancelled = '$canc') ";
                }
            }
                    }
                    $can_query = '';
                    if ($cancelled == '') {
                        $can_query = " AND deal.cancelled<>'1' ";
                    }
                    $calc_join = "LEFT JOIN `deal_accounts_calc` ON deal.id = deal_accounts_calc.dealID ";
                    $restrict_query = " AND deal.deleted<>'1' " . $can_query;

                     $query_hub = $category_query . $lead_source_query . $completion_query .$payout_query. $price_query . $cancelled_query .$canc_query .$ref_query . $commission_type_query . $branch_query . $branch_query_alt . $first_party_query . $second_party_query . $added_by_query . $lms_id_query . $lms_con_query . $agent_query . $type_query . $net_indus_query . $unit_query . $location_query . $tally_query . $invoice_query . $project_query . $commission_query . $gross_query . $external_query . $internal_query . $size_query . $vat_query . $dated_query . $si_agent_query . $fy_query . $com_rec_query . $payout_external_query . $payout_internal_query . $restrict_query;
                     error_log("Report API - Category query: " . $category_query);
                     error_log("Report API - Final query hub: " . $query_hub);

                    $total_deals = $dbase->queryto_fetch_api("SELECT  SUM(deal.purchase_price)  AS `total_value`,SUM(deal.gross_commission)  AS `total_gross`,SUM(deal_accounts_calc.external_share)  AS `total_external`,SUM(deal_accounts_calc.internal_share)  AS `total_internal`,SUM(deal_accounts_calc.net_indus)  AS `total_indus`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal` " . $calc_join . " " . $agent_join . " WHERE deal.id<>'' " . $query_hub . " ");

                    $additional_expense_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `deal` LEFT JOIN `internal_expenses` ON deal.id = internal_expenses.dealID " . $calc_join . " " . $agent_join . " WHERE deal.id<>'' " . $query_hub . "  ");

                    $internals_data = $dbase->queryto_fetch_api("SELECT SUM(deal_internal_share.amount_A) AS `agent_gross_commission`,SUM(deal_internal_share.final_agent_amount) AS `agent_commission_amount`,SUM(deal_internal_share.incentive_amount) AS `incentive_amount` FROM  `deal` LEFT JOIN `deal_internal_share` ON deal.id = deal_internal_share.dealID " . $calc_join . "  WHERE deal.id<>'' " . $query_hub . "  ");

                    // $gross_data = $dbase->queryto_fetch_api("SELECT SUM(deal_internal_share.amount_A) AS `agent_gross_commission` FROM `deal` LEFT JOIN `deal_internal_share` ON deal.id = deal_internal_share.dealID " . $calc_join . "  WHERE deal_internal_share.agentID='$agent' AND deal.id<>'' " . $query_hub . "  ");


                    $other_expenses = $additional_expense_sum['sum'];
                    $internals = array('other' => $other_expenses, 'otheragent_gross_commission' => $internals_data['agent_gross_commission'], 'agent_gross_commission' => $internals_data['agent_gross_commission'], 'agent_commission' => $internals_data['agent_commission_amount'], 'incentive' => $internals_data['incentive_amount']);

                    $response = array('total_deals' => $total_deals, 'internals' => $internals, 'status' => 'success');
                }
            }
        }
    }
}


echo json_encode($response);

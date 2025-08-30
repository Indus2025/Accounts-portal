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

$response = array('status' => 'fail', 'items' => []);
$current_date = date("Y-m-d");

$current_year = date('Y');;
$fy = $current_year;


$pagesize = 20;
$page = 1;
$from = 0;
$sort = " DESC ";
$whole_array = [];

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.company,user.type,user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $cCompany = $api_row['company'];


       $branch_query='';
       $restric_query ='';
        // Agent logged In

        if ($cRank == '4') {
            $restric_query = " AND  ";
        }
        if($cCompany=='indus-speciality'){
        $restric_query = " AND deal.branch = 'indus-speciality'  ";
        }
        if($cCompany!='indus-speciality'){
        $branch_query = "AND ( deal.branch = 'Both' OR deal.branch = 'BDO' OR deal.branch = 'DMCC'  )" ;
        }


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


        $sort_end_query = " ORDER BY CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(ref_number, '-', -1), '-', 1) AS UNSIGNED) " . $sort . "";
        $fy_query = " AND  YEAR(deal.deal_date) = '$current_year' ";
        $search_query = '';
        $party_query = '';
        $category_query = '';
        $update_dated_query = '';
        $added_by_query = '';
        $completion_query = '';
        $location_query = '';
        $dated_query = '';
        $commission_query = '';
        $tally_query = '';
        $type_query = '';
        $first_party_query = '';
        $second_party_query = '';
        $agent_query = '';
        $agent_join = '';
        $invoice_query = '';
        $commission_type_query = '';
        $unit_query = '';
        $project_query = '';
        $gross_query = '';
        $lms_id_query = '';
        $lms_con_query = '';
        $com_rec_query = '';
        $cancelled_query ;
        // = " AND ( deal.cancelled <> '1' AND deal.cancelled <> '' ) ";
        $rest_mania = '';
        $lead_source_query = '';
        $payout_query = '';
        $canc_query='';

        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            if (isset($filter->sort)) {
                $sort = mysqli_real_escape_string($tcon, $filter->sort);
            }

            if (isset($filter->sort_type)) {
                $sort_type = mysqli_real_escape_string($tcon, $filter->sort_type);
                if ($sort_type == 'ext_filter') {
                    $sort_end_query = " ORDER BY CONVERT(deal_accounts_calc.external_share, SIGNED INTEGER) " . $sort . " ";
                }
                if ($sort_type == 'int_filter') {
                    $sort_end_query = " ORDER BY CONVERT(deal_accounts_calc.internal_share, SIGNED INTEGER) " . $sort . " ";
                }
                if ($sort_type == 'net_filter') {
                    $sort_end_query = " ORDER BY CONVERT(deal_accounts_calc.net_indus, SIGNED INTEGER) " . $sort . " ";
                }
                if ($sort_type == 'gross_filter') {
                    $sort_end_query = " ORDER BY CONVERT(deal.gross_commission, SIGNED INTEGER)  " . $sort . " ";
                }
                if ($sort_type == 'price_filter') {
                    $sort_end_query = " ORDER BY CONVERT(deal.purchase_price, SIGNED INTEGER) " . $sort . " ";
                }
                if ($sort_type == 'commission_filter') {
                    $sort_end_query = " ORDER BY CONVERT(deal.commission_amount, SIGNED INTEGER) " . $sort . " ";
                }
                if ($sort_type == 'vat_filter') {
                    $sort_end_query = " ORDER BY CONVERT(deal.VAT_amount, SIGNED INTEGER) " . $sort . " ";
                }
                if ($sort_type == 'vat_filter') {
                    $sort_end_query = " ORDER BY CONVERT(deal.VAT_amount, SIGNED INTEGER) " . $sort . " ";
                }
                if ($sort_type == 'com_rec_filter') {
                    $sort_end_query = " ORDER BY CONVERT(deal_accounts_calc.commission_received, SIGNED INTEGER) " . $sort . " ";
                }
                if ($sort_type == 'invoice_filter') {
                    $sort_end_query = " ORDER BY CONVERT(deal_accounts_calc.invoice, SIGNED INTEGER) " . $sort . " ";
                }
                if ($sort_type == 'size_filter') {
                    $sort_end_query = " ORDER BY CONVERT(deal.size, SIGNED INTEGER) " . $sort . " ";
                }
                if ($sort_type == 'completion_filter') {
                    $sort_end_query = " ORDER BY CONVERT(deal.completion, SIGNED INTEGER) " . $sort . " ";
                }
                if ($sort_type == 'payout') {
                    $sort_end_query = " ORDER BY CONVERT(deal_accounts_calc.payout, SIGNED INTEGER) " . $sort . " ";
                }
                if ($sort_type == 'payout_internal') {
                    $sort_end_query = " ORDER BY CONVERT(deal_accounts_calc.payout_internal, SIGNED INTEGER) " . $sort . " ";
                }
                if ($sort_type == 'payout_external') {
                    $sort_end_query = " ORDER BY CONVERT(deal_accounts_calc.payout_external, SIGNED INTEGER) " . $sort . " ";
                }
            }

            if (isset($filter->search)) {
                $keyw = mysqli_real_escape_string($tcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND ( deal.ref_number = '$keyw' OR deal.location LIKE '%" . $keyw . "%' ) ";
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
            //         $branch_query = " AND   deal.branch = '$branch' ";
            //     }
            // }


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

            if (isset($filter->project)) {
                $project = mysqli_real_escape_string($tcon, $filter->project);
                if ($project != '') {
                    $project_query = " AND ( deal.project = '$project' OR deal.project LIKE '%" . $project . "%' )  ";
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

            $si_agent_query = '';
            if (isset($filter->si_agent)) {
                $si_agent = mysqli_real_escape_string($tcon, $filter->si_agent);
                if ($si_agent != '') {
                    $agent_join = " LEFT JOIN `deal_internal_share` ON deal.id = deal_internal_share.dealID ";
                    $si_agent_query = " AND deal_internal_share.agentID = '$si_agent ' ";
                }
            }

            // if (isset($filter->fy)) {
            //     $fy = mysqli_real_escape_string($tcon, $filter->fy);
            //     if ($fy != '') {
            //         $fy_query = " AND YEAR(deal.deal_date) = '$fy' ";
            //     }
            // }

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

            if (isset($filter->fy)) {
                    $fy_combined=$filter->fy;
                    if($fy_combined!=''){
                    $fy_query = " AND YEAR(deal.deal_date) IN ($fy_combined)  ";
                    }
            }





            if (isset($filter->type)) {
                $type = mysqli_real_escape_string($tcon, $filter->type);
                if ($type != '') {
                    $type_query = " AND (  deal.property_type = '$type') ";
                }
            }
            if (isset($filter->lead_source)) {
                $lead_source = mysqli_real_escape_string($tcon, $filter->lead_source);
                if ($lead_source != '') {
                    $lead_source_query = " AND (  deal.lead_source = '$lead_source') ";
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

            if (isset($filter->update_end_date) and isset($filter->update_start_date)) {
                $update_start_date = mysqli_real_escape_string($tcon, $filter->update_start_date);
                $update_end_date = mysqli_real_escape_string($tcon, $filter->update_end_date);
                if ($update_start_date != '' and $update_end_date != '') {
                    $update_dated_query = " AND DATE(deal.modified_date) >= '" . $update_start_date . "' AND DATE(deal.modified_date)<= '" . $update_end_date . "' ";
                }
            }

           $ref_query = '';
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
            if (isset($filter->ref_manual)) {
                $refs = $filter->ref_manual;
                if (is_string($refs)) {
                    $refs = array_map('trim', explode(',', $refs));
                }
                if (is_array($refs) && count($refs) > 0) {
                    $refs = array_map(function($ref) use ($tcon) {
                        return "'" . mysqli_real_escape_string($tcon, $ref) . "'";
                    }, $refs);
                    $ref_query = " AND deal.ref_number IN (" . implode(',', $refs) . ") ";
                }
            }
            $price_query = '';
            if (isset($filter->start_price) and isset($filter->end_price)) {
                $end_price = mysqli_real_escape_string($tcon, $filter->end_price);
                $start_price = mysqli_real_escape_string($tcon, $filter->start_price);
                if ($start_price != '' and $end_price != '') {
                    $price_query = " AND (deal.purchase_price > " . $start_price . " AND deal.purchase_price < " . $end_price . " )";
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
            $commission_query = '';
            if (isset($filter->start_comm) and isset($filter->end_comm)) {
                $end_comm = mysqli_real_escape_string($tcon, $filter->end_comm);
                $start_comm = mysqli_real_escape_string($tcon, $filter->start_comm);
                if ($start_comm != '' and $end_comm != '') {
                    $commission_query = " AND (deal.commission_amount > " . $start_comm . " AND deal.commission_amount < " . $end_comm . " )";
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
                $size_unit = mysqli_real_escape_string($tcon, $filter->unit_size);
                $start_size = mysqli_real_escape_string($tcon, $filter->start_size);
                if ($start_size != '' and $end_size != '') {
                    $size_query = " AND (deal.size > " . $start_size . " AND deal.size < " . $end_size . " ) AND deal.size_unit = '" . $size_unit . "' ";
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
            if (isset($filter->start_gross) and isset($filter->end_gross)) {
                $end_gross = mysqli_real_escape_string($tcon, $filter->end_gross);
                $start_gross = mysqli_real_escape_string($tcon, $filter->start_gross);
                if ($start_gross != '' and $end_gross != '') {
                    $gross_query = " AND (deal.gross_commission > " . $start_gross . " AND deal.gross_commission < " . $end_gross . " )";
                }
            }


            if (isset($filter->completion)) {
                $completion = mysqli_real_escape_string($tcon, $filter->completion);
                if ($completion != '') {
                    switch ($completion) {
                        case 'l30':
                            $completion_query = " AND deal.completion < 30 ";
                            break;
                        case 'b3050':
                            $completion_query = " AND deal.completion >= 30 AND  deal.completion < 50 ";
                            break;
                        case 'b5075':
                            $completion_query = " AND deal.completion >= 50 AND  deal.completion < 75 ";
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
                error_log("Category filter received: " . print_r($filter->category, true));
                $cat_combined = '';
                if (is_array($filter->category)) {
                    $cat_len = sizeof($filter->category);
                    if ($cat_len > 0) {
                        for ($si = 0; $si < $cat_len; $si++) {
                            $cat_combined .= "'" . $filter->category[$si] . "',";
                        }
                        $cat_combined = rtrim($cat_combined, ',');
                        $category_query = " AND deal.category IN ($cat_combined)  ";
                        error_log("Category query (array): " . $category_query);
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
                        error_log("Category query (string): " . $category_query);
                    }
                }
            }

            if (isset($filter->lms_id)) {
                $lms_id = mysqli_real_escape_string($tcon, $filter->lms_id);
                if ($lms_id != '') {
                    $lms_id_query = " AND (  deal.lms_id = '$lms_id') ";
                }
            }
            if (isset($filter->canc)) {
                $canc = mysqli_real_escape_string($tcon, $filter->canc);
                if ($canc != '') {
                    $cancelled_query='';
                    $canc_query = " AND (  deal.cancelled = '$canc') ";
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

            $payout_query = '';
            if (isset($filter->start_payout) and isset($filter->end_payout)) {
                $end_payout = mysqli_real_escape_string($tcon, $filter->end_payout);
                $start_payout = mysqli_real_escape_string($tcon, $filter->start_payout);
                if ($start_payout != '' and $end_payout != '') {
                    $payout_query = " AND (deal_accounts_calc.payout > " . $start_payout . " AND deal_accounts_calc.payout < " . $end_payout . " )";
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

            if (isset($filter->tally)) {
                $tally_v = mysqli_real_escape_string($tcon, $filter->tally);
                if ($tally_v == 'true') {
                    $tally_query = " AND (  deal_accounts_calc.tally = '0') ";
                } elseif ($tally_v == 'idle') {
                    $tally_query = " AND (  deal_accounts_calc.tally = 'incomplete') ";
                } else {
                    $tally_query = " AND ( deal_accounts_calc.tally <> 'incomplete' AND  deal_accounts_calc.tally <> '0'  ) ";
                }
            }
            if (isset($filter->invoice)) {
                $invoice_v = mysqli_real_escape_string($tcon, $filter->invoice);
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
        }

        if ($cUser == '65c08952230b8') {
            $start_ref = '1';
            $end_ref = '86';
            $rest_mania = " AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(ref_number, '-', -1), '-', 1) AS UNSIGNED)
                    BETWEEN '$start_ref' AND '$end_ref'   ";
        }


        $final_query = "SELECT COUNT(*) AS `count` FROM `deal` LEFT JOIN `deal_accounts_calc` ON deal.id=deal_accounts_calc.dealID " . $agent_join . " WHERE deal.deleted<>'1' " . $search_query . " " . $lead_source_query . " " . $rest_mania . " " . $agent_query . " " . $party_query . " " . $payout_query . " " . $category_query . " " . $added_by_query . " " . $completion_query . " " . $commission_type_query . " " . $location_query . " " . $type_query . " " . $gross_query . " " . $size_query . " " . $first_party_query . " " . $second_party_query . " " . $dated_query . " " . $branch_query . " " . $tally_query . " " . $ref_query . " " . $lms_con_query . " " . $price_query . " " . $unit_query . " " . $external_query . " " . $update_dated_query . " " . $internal_query . " " . $net_indus_query . " " . $project_query . " " . $invoice_query . " " . $lms_id_query . " " . $vat_query . " " . $commission_query . " " . $payout_external_query . " " . $payout_internal_query . " " . $fy_query . " ".$restric_query." " . $si_agent_query . " " . $com_rec_query . " ".$canc_query." " . $cancelled_query . " ";
        error_log("Final SQL Query: " . $final_query);
        $count = $dbase->queryto_fetch_api($final_query);

        if ($count['count'] > 0) {
            $items = $dbase->queryToWhile_2("SELECT deal.cancelled,deal_accounts_calc.commission_received,deal.lms_id,deal_accounts_calc.external_share,deal_accounts_calc.net_indus,deal_accounts_calc.internal_share,deal_accounts_calc.invoice,deal_accounts_calc.tally,deal.branch,deal.ref_number ,user.gender,CONCAT(user.first_name,' ',user.last_name) AS `created_by_name`,user.dp ,deal.completion ,deal.id,DATE(deal.deal_date) AS `deal_date`, deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.first_party, deal.second_party, deal.property_type AS `type` , deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom, deal.created_by, deal.created_date, deal.modified_by, deal.modified_date, deal.gross_commission FROM `deal` LEFT JOIN `deal_accounts_calc` ON deal.id=deal_accounts_calc.dealID " . $agent_join . "  LEFT JOIN `user` ON user.userID=deal.created_by WHERE deal.deleted<>'1' AND deal.id<>'' " . $search_query . " " . $lead_source_query . " " . $category_query . " " . $lms_con_query . " " . $size_query . " " . $vat_query . " " . $external_query . " " . $internal_query . " " . $tally_query . " " . $project_query . " " . $update_dated_query . " " . $location_query . " " . $commission_query . " " . $branch_query . " " . $payout_query . " " . $added_by_query . " " . $first_party_query . " " . $unit_query . " " . $second_party_query . " " . $gross_query . " " . $agent_query . " " . $invoice_query . " " . $dated_query . " " . $ref_query . " ".$canc_query." " . $com_rec_query . " " . $payout_external_query . " " . $payout_internal_query . " " . $commission_type_query . " " . $price_query . " " . $lms_id_query . " " . $net_indus_query . " " . $type_query . " " . $completion_query . " " . $fy_query . " " . $cancelled_query . " " . $rest_mania . " " . $si_agent_query . " ".$restric_query." " . $party_query . " GROUP BY deal.id " . $sort_end_query . "  LIMIT " . $from . " , " . $pagesize);

            // Debug: Log unique categories in the results
            $unique_categories = array();
            foreach (array_filter($items) as $item) {
                if (!empty($item['category'])) {
                    $unique_categories[] = $item['category'];
                }
            }
            $unique_categories = array_unique($unique_categories);
            error_log("Unique categories in results: " . print_r($unique_categories, true));

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {


                $first_party = $item_val['first_party'];
                $second_party = $item_val['second_party'];
                $first_party_query = $dbase->queryto_fetch_api("SELECT `initial`,`name`,`phone_1`,`id`,`email` FROM `customer` WHERE `id`='$first_party' ");
                $second_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1`,`id`,`email` FROM `customer` WHERE `id`='$second_party' ");
                $created_by_name = $item_val['created_by_name'];
                $dealID = $item_val['id'];
                $remaining_to_invoice_percentage = 0;
                if (isset($item_val['invoice'])) {
                    $remaining_to_invoice_percentage = 100 - $item_val['invoice'];
                }

                $internal_share = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `name`,deal_internal_share.final_agent_amount AS `agent_amount` FROM `deal_internal_share` LEFT JOIN `user` ON user.userID= deal_internal_share.agentID WHERE deal_internal_share.dealID='$dealID' ");


                $leadID = $item_val['lms_id'];
                $lead_query = $mbase->queryto_fetch_api("SELECT _source.name,_source.short FROM `lead` LEFT JOIN `_source` ON _source.short = lead.source WHERE lead.id='$leadID' ");
                $lead_source = $lead_query['name'];
                $lead_source_short = $lead_query['short'];



                // $dbase->execute("UPDATE `deal` SET `lead_source`='$lead_source_short'  WHERE `id`='$dealID' ");
                $payout = $dbase->queryto_fetch_api("SELECT SUM(`total_amount`) AS `amount` FROM `payment_voucher` WHERE `dealID`='$dealID' AND `category`='deal' ");
                $payout_amount = $payout['amount'];

                $payout_internal = $dbase->queryto_fetch_api("SELECT SUM(`total_amount`) AS `amount` FROM `payment_voucher` WHERE `dealID`='$dealID' AND `category`='deal' AND `internal_external`='internal' ");
                $payout_internal_amount = $payout_internal['amount'];

                $payout_external = $dbase->queryto_fetch_api("SELECT SUM(`total_amount`) AS `amount` FROM `payment_voucher` WHERE `dealID`='$dealID' AND `category`='deal' AND `internal_external`='external' ");
                $payout_external_amount = $payout_external['amount'];


                $temp_array = array('payout' => $payout_amount,'payout_external' => $payout_external_amount,'payout_internal' => $payout_internal_amount, 'lead_source' => $lead_source, 'cancelled' => $item_val['cancelled'], 'commission_received' => $item_val['commission_received'], 'internal_share_data' => array_filter($internal_share), 'tally' => $item_val['tally'], 'net_indus' => $item_val['net_indus'], 'internal_share_total' => $item_val['internal_share'], 'lms_id' => $item_val['lms_id'], 'branch' => $item_val['branch'], 'external_sum' => $item_val['external_share'], 'vat_percentage' => $item_val['VAT_percentage'], 'unit_number' => $item_val['unit_number'], 'vat' => $item_val['VAT_amount'], 'ref_number' => $item_val['ref_number'], 'gender' => $item_val['gender'], 'created_by_name' => $created_by_name, 'completion' => $item_val['completion'], 'deal_date' => $item_val['deal_date'], 'sp_name' => $second_party_query['name'], 'fp_name' => $first_party_query['name'], 'size' => $item_val['size'], 'size_unit' => $item_val['size_unit'], 'location' => $item_val['location'], 'project_name' => $item_val['project_name'], 'dp' => $item_val['dp'], 'id' => $item_val['id'], 'type' => $item_val['type'], 'created_date' => $item_val['created_date'], 'modified_date' => $item_val['modified_date'], 'commission_type' => $item_val['commission_type'], 'purchase_price' => $item_val['purchase_price'], 'gross_commission' => $item_val['gross_commission'], 'category' => $item_val['category'], 'commission_amount' => $item_val['commission_amount'], 'commission_percentage' => $item_val['commission_percentage'], 'first_party_initial' => $first_party_query['initial'], 'first_party_phone' => $first_party_query['phone_1'], 'second_party_phone' => $second_party_query['phone_1'], 'first_party_email' => $first_party_query['email'], 'second_party_email' => $second_party_query['email'], 'first_party' => $first_party_query['id'], 'second_party' => $second_party_query['id'], 'invoice_percentage' => $item_val['invoice'], 'remaining_to_invoice_percentage' => $remaining_to_invoice_percentage);

                if ($temp_array != null) {
                    array_push($whole_array, $temp_array);
                }
            }
        }
        $column_pref = '';
        $expl_column = '';

        $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE `userID`='$cUser' AND `module`='deal' AND `setting_type`='column' ");
        if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
            $expl_column = array_filter(explode(',', $column_pref['setting_value']));
        }


        // Debug: Get all available categories from database
        $all_categories = $dbase->queryToWhile_2("SELECT DISTINCT category FROM deal WHERE category IS NOT NULL AND category != ''");
        error_log("All available categories in database: " . print_r($all_categories, true));

        // Add branch list logic for UI with company checking
        $branch_list = array();
        if($cCompany=='indus-speciality'){
            $branch_list = array(
                array('name' => 'Indus Speciality', 'slug' => 'indus-speciality', 'selected' => true)  // Only show Indus Speciality for this company
            );
        } else {
            $branch_list = array(
                array('name' => 'Indus Speciality', 'slug' => 'indus-speciality', 'selected' => false),  // Show but unchecked
                array('name' => 'BDO', 'slug' => 'BDO', 'selected' => true),                      // Show and checked
                array('name' => 'DMCC', 'slug' => 'DMCC', 'selected' => true)                     // Show and checked
            );
        }

        $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'CU' => $api_row, 'status' => 'success', 'columns' => $expl_column, 'branch_list' => $branch_list);
    }
}
echo json_encode($response);

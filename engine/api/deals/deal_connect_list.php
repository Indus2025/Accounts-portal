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
        $api_row = $dbase->queryto_fetch_api("SELECT user.type,user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];

        $restric_query = '';

        if (isset($data->pagesize)) {
            $pagesize = mysqli_real_escape_string($tcon, $data->pagesize);
        }
        if (isset($data->sort)) {
            $sort = mysqli_real_escape_string($tcon, $data->sort);
        }

        if (isset($data->page)) {
            $page = mysqli_real_escape_string($tcon, $data->page);
            if ($page == '' or $page == 0) {
                $from = 0;
            } else {
                $from = ($page - 1) * $pagesize;
            }
        }

        $search_query = '';
        $party_query = '';
        $category_query = '';
        $update_dated_query = '';
        $added_by_query = '';
        $location_query = '';
        $dated_query = '';
        $commission_query = '';
        $type_query = '';
        $first_party_query = '';
        $second_party_query = '';
        $agent_query = '';
        $agent_join = '';
        $branch_query = '';
        $commission_type_query = '';
        $unit_query = '';
        $project_query = '';
        $gross_query = '';
        $lmsID_query = '';
        $lead_source_query='';

        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            if (isset($filter->search)) {
                $keyw = mysqli_real_escape_string($tcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND ( deal.ref_number = '$keyw' OR deal.location LIKE '%" . $keyw . "%' ) ";
                }
            }
            if (isset($filter->lmsID)) {
                $lmsID = mysqli_real_escape_string($tcon, $filter->lmsID);
                if ($lmsID != '') {
                    $lmsID_query = " AND ( deal_lms_integration.leadID = '$lmsID' ) ";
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
            if (isset($filter->branch)) {
                $branch = mysqli_real_escape_string($tcon, $filter->branch);
                if ($branch != '') {
                    $branch_query = " AND   deal.branch = '$branch' ";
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
            
            if (isset($filter->lead_source)) {
                $lead_source = mysqli_real_escape_string($tcon, $filter->lead_source);
                if ($lead_source != '') {
                    $lead_source_query = " AND deal.lead_source = '$lead_source'  ";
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

            $size_query = '';
            if (isset($filter->start_size) and isset($filter->end_size)) {
                $end_size = mysqli_real_escape_string($tcon, $filter->end_size);
                $size_unit = mysqli_real_escape_string($tcon, $filter->unit_size);
                $start_size = mysqli_real_escape_string($tcon, $filter->start_size);
                if ($start_size != '' and $end_size != '') {
                    $size_query = " AND (deal.size > " . $start_size . " AND deal.size < " . $end_size . " ) AND deal.size_unit = '" . $size_unit . "' ";
                }
            }

            if (isset($filter->start_gross) and isset($filter->end_gross)) {
                $end_gross = mysqli_real_escape_string($tcon, $filter->end_gross);
                $start_gross = mysqli_real_escape_string($tcon, $filter->start_gross);
                if ($start_gross != '' and $end_gross != '') {
                    $gross_query = " AND (deal.gross_commission > " . $start_gross . " AND deal.gross_commission < " . $end_gross . " )";
                }
            }

            if (isset($filter->category)) {
                $category = mysqli_real_escape_string($tcon, $filter->category);
                if ($category != '') {
                    $category_query = " AND (  deal.category = '$category') ";
                }
            }
        }

        $sort = 'DESC';
        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` LEFT JOIN `deal_lms_integration` ON deal_lms_integration.dealID = deal.id LEFT JOIN `deal_accounts_calc` ON deal.id=deal_accounts_calc.dealID " . $agent_join . " WHERE deal.deleted<>'1' " . $search_query . " " . $agent_query . " " . $party_query . " " . $category_query . " " . $added_by_query . " " . $commission_type_query . " " . $location_query . " " . $lmsID_query . " " . $type_query . " " . $gross_query . " " . $size_query . " " . $first_party_query . " " . $second_party_query . " " . $dated_query . " " . $branch_query . " " . $ref_query . " " . $price_query . " " . $unit_query . " " . $update_dated_query . " " . $net_indus_query . " " . $project_query . " " . $commission_query . " ".$lead_source_query." ");
        if ($count['count'] > 0) {
            $items = $dbase->queryToWhile_2("SELECT deal.lms_id,deal.lead_source,deal_lms_integration.leadID,deal_lms_integration.comment,deal_accounts_calc.external_share,deal_accounts_calc.net_indus,deal_accounts_calc.internal_share,deal_accounts_calc.invoice,deal_accounts_calc.tally,deal.branch,deal.ref_number ,user.gender,CONCAT(user.first_name,' ',user.last_name) AS `created_by_name`,user.dp ,deal.completion ,deal.id,DATE(deal.deal_date) AS `deal_date`, deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.first_party, deal.second_party, deal.property_type AS `type` , deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom, deal.created_by, deal.created_date, deal.modified_by, deal.modified_date, deal.gross_commission FROM `deal` LEFT JOIN `deal_accounts_calc` ON deal.id=deal_accounts_calc.dealID  " . $agent_join . "  LEFT JOIN `user` ON user.userID=deal.created_by LEFT JOIN `deal_lms_integration` ON deal_lms_integration.dealID = deal.id WHERE deal.deleted<>'1' AND deal.id<>'' " . $search_query . " " . $category_query . " " . $size_query . " " . $lmsID_query . " " . $project_query . " " . $update_dated_query . " " . $location_query . " " . $commission_query . " " . $branch_query . " " . $added_by_query . " " . $first_party_query . " " . $unit_query . " " . $second_party_query . " " . $gross_query . " " . $agent_query . " " . $dated_query . " " . $ref_query . " " . $commission_type_query . " ".$lead_source_query." " . $price_query . " " . $net_indus_query . " " . $type_query . " " . $party_query . " GROUP BY deal.id  ORDER BY (deal.deal_date) " . $sort . "  LIMIT " . $from . " , " . $pagesize);

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {

                $first_party = $item_val['first_party'];
                $second_party = $item_val['second_party'];
                $first_party_query = $dbase->queryto_fetch_api("SELECT `initial`,`name`,`phone_1`,`id`,`email` FROM `customer` WHERE `id`='$first_party' ");
                $second_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1`,`id`,`email` FROM `customer` WHERE `id`='$second_party' ");
                $created_by_name = $item_val['created_by_name'];
                $dealID = $item_val['id'];

                $leadID = $item_val['lms_id'];
                $lead_query = $mbase->queryto_fetch_api("SELECT _source.img AS `src_img`,_source.name,_source.short FROM `lead` LEFT JOIN `_source` ON _source.short = lead.source WHERE lead.id='$leadID' ");
                $lead_source = $lead_query['name'];
                $lead_source_short = $lead_query['short'];


                $internal_share = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `name` FROM `deal_internal_share` LEFT JOIN `user` ON user.userID= deal_internal_share.agentID WHERE deal_internal_share.dealID='$dealID' ");

                $temp_array = array('src_img' => $lead_query['src_img'],'lead_source' => $lead_source, 'internal_share_data' => array_filter($internal_share), 'net_indus' => $item_val['net_indus'], 'commission_amount' => $item_val['commission_amount'], 'branch' => $item_val['branch'], 'unit_number' => $item_val['unit_number'], 'ref_number' => $item_val['ref_number'], 'gender' => $item_val['gender'], 'created_by_name' => $created_by_name, 'deal_date' => $item_val['deal_date'], 'sp_name' => $second_party_query['name'], 'fp_name' => $first_party_query['name'], 'size' => $item_val['size'], 'size_unit' => $item_val['size_unit'], 'location' => $item_val['location'], 'project_name' => $item_val['project_name'], 'dp' => $item_val['dp'], 'id' => $item_val['id'], 'type' => $item_val['type'], 'created_date' => $item_val['created_date'], 'modified_date' => $item_val['modified_date'], 'commission_type' => $item_val['commission_type'], 'purchase_price' => $item_val['purchase_price'], 'gross_commission' => $item_val['gross_commission'], 'category' => $item_val['category'], 'first_party_initial' => $first_party_query['initial'], 'first_party_phone' => $first_party_query['phone_1'], 'second_party_phone' => $second_party_query['phone_1'], 'first_party_email' => $first_party_query['email'], 'second_party_email' => $second_party_query['email'], 'first_party' => $first_party_query['id'], 'second_party' => $second_party_query['id'], 'lmsID' => $item_val['leadID'], 'integrate_comment' => $item_val['comment']);

                if ($temp_array != null) {
                    array_push($whole_array, $temp_array);
                }
            }
        }
        $column_pref = '';
        $expl_column = '';

        $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE `userID`='$cUser' AND `module`='deal_connect' AND `setting_type`='column' ");
        if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
            $expl_column = array_filter(explode(',', $column_pref['setting_value']));
        }


        $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'CU' => $api_row, 'status' => 'success', 'columns' => $expl_column);
    }
}
echo json_encode($response);

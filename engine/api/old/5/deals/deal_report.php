<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail', 'items' => []);
$current_date = date("Y-m-d");

$pagesize = 50;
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
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];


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
        $added_by_query = '';
        $completion_query = '';

        $dated_query = '';
        $type_query = '';
        $first_party_query = '';
        $commission_type_query = '';
        $second_party_query = '';



        $internal_agent = '';
        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            if (isset($filter->category)) {
                $category = mysqli_real_escape_string($tcon, $filter->category);
                if ($category != '') {
                    $category_query = " AND (  deal.category = '$category') ";
                }
            }

            if (isset($filter->search)) {
                $keyw = mysqli_real_escape_string($tcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND (  deal.location LIKE '%" . $keyw . "%' ) ";
                }
            }

            if (isset($filter->p)) {
                $party = mysqli_real_escape_string($tcon, $filter->p);
                if ($party != '') {
                    $party_query = " AND (  deal.first_party = '$party' OR deal.second_party = '$party' ) ";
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

            if (isset($filter->agent)) {
                $internal_agent = mysqli_real_escape_string($tcon, $filter->agent);
            }




            if (isset($filter->start_date) and isset($filter->start_date)) {
                $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                if ($start_date != '' and $end_date != '') {
                    $dated_query = " AND DATE(deal.deal_date) >= '" . $start_date . "' AND DATE(deal.deal_date)<= '" . $end_date . "' ";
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
        }




        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID WHERE deal_internal_share.agentID ='$internal_agent' " . $search_query . " " . $commission_type_query . " " . $party_query . " " . $category_query . " " . $added_by_query . " " . $completion_query . " " . $type_query . " " . $first_party_query . " " . $second_party_query . " " . $dated_query . "  ");


        $internal_share_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal_internal_share.percentage_A_A<>'100' AND deal_internal_share.agentID ='$internal_agent' " . $search_query . " " . $party_query . " " . $category_query . " " . $added_by_query . " " . $completion_query . " " . $type_query . " " . $first_party_query . " " . $second_party_query . " " . $dated_query . " ");

        $direct_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal.commission_type='direct' AND deal_internal_share.agentID ='$internal_agent' " . $search_query . " " . $party_query . " " . $category_query . " " . $added_by_query . " " . $completion_query . " " . $type_query . " " . $first_party_query . " " . $second_party_query . " " . $dated_query . " ");

        $shared_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal.commission_type='referral' AND deal_internal_share.agentID ='$internal_agent' " . $search_query . " " . $party_query . " " . $category_query . " " . $added_by_query . " " . $completion_query . " " . $type_query . " " . $first_party_query . " " . $second_party_query . " " . $dated_query . " ");

        $total_amount = $dbase->queryto_fetch_api("SELECT SUM(deal_internal_share.amount_A) AS `sum` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID   WHERE deal_internal_share.agentID ='$internal_agent' " . $search_query . " " . $party_query . " " . $category_query . " " . $added_by_query . " " . $completion_query . " " . $type_query . " " . $first_party_query . " " . $second_party_query . " " . $dated_query . " ");



        if ($count['count'] > 0) {
            $items = $dbase->queryToWhile_2("SELECT deal_internal_share.percentage_A_A,deal_internal_share.amount_A,deal.ref_number ,user.gender,user.last_name AS `created_by_lname`,user.first_name AS `created_by_fname`,user.dp ,deal.completion,deal.location AS `community_name`  ,deal.id,DATE(deal.deal_date) AS `deal_date`, deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.first_party, deal.second_party, deal.property_type AS `type` , deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom, deal.created_by, deal.created_date, deal.modified_by, deal.modified_date, deal.gross_commission  FROM `deal` LEFT JOIN `deal_internal_share` ON deal.id=deal_internal_share.dealID LEFT JOIN `user` ON user.userID=deal.created_by WHERE deal_internal_share.agentID='$internal_agent' " . $search_query . " " . $category_query . " " . $commission_type_query . " " . $added_by_query . " " . $first_party_query . " " . $second_party_query . " " . $dated_query . " " . $type_query . " " . $completion_query . "  " . $party_query . " GROUP BY deal.id ORDER BY deal.id " . $sort . "  LIMIT " . $from . " , " . $pagesize);

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {
                $first_party = $item_val['first_party'];
                $second_party = $item_val['second_party'];
                $first_party_data = $dbase->queryto_fetch_api("SELECT `name`,`phone_1`,`id`FROM `customer` WHERE `id`='$first_party' ");
                $second_party_data = $dbase->queryto_fetch_api("SELECT `name`,`phone_1`,`id` FROM `customer` WHERE `id`='$second_party' ");

                $created_by_name = $item_val['created_by_fname'] . ' ' . $item_val['created_by_lname'];
                $dealID = $item_val['id'];
                $temp_array = array('amount_A' => $item_val['amount_A'], 'percentage_A_A' => $item_val['percentage_A_A'], 'ref_number' => $item_val['ref_number'], 'gender' => $item_val['gender'], 'created_by_name' => $created_by_name, 'completion' => $item_val['completion'], 'deal_date' => $item_val['deal_date'], 'sp_name' => $second_party_data['name'], 'fp_name' => $first_party_data['name'], 'size' => $item_val['size'], 'size_unit' => $item_val['size_unit'], 'location' => $item_val['community_name'], 'project_name' => $item_val['project_name'], 'id' => $item_val['id'], 'type' => $item_val['type'], 'created_date' => $item_val['created_date'], 'commission_type' => $item_val['commission_type'], 'purchase_price' => $item_val['purchase_price'], 'gross_commission' => $item_val['gross_commission'], 'category' => $item_val['category'], 'commission_amount' => $item_val['commission_amount'], 'commission_percentage' => $item_val['commission_percentage'], 'first_party_phone' => $first_party_data['phone_1'], 'second_party_phone' => $second_party_data['phone_1'], 'first_party' => $first_party_data['id'], 'second_party' => $second_party_data['id']);
                if ($temp_array != null) {
                    array_push($whole_array, $temp_array);
                }
            }
        }
        $column_pref = '';
        $expl_column = '';

        $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE `userID`='$cUser' AND `module`='report' AND `setting_type`='column' ");
        if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
            $expl_column = array_filter(explode(',', $column_pref['setting_value']));
        }

        $user_data = $dbase->queryto_fetch_api("SELECT agent.commission_percentage ,user.join_date,user.branch,user.salary,agent.brn,user.id,user.userID,user.rank,user.first_name,user.last_name,user.phone,user.email,user.address,user.country,user.gender,user.date_of_birth,user.job,user.color,user.dp,user.modified_by,user.modified_date,user.created_by,user.created_date,user.status,_country.nicename AS `country_name` FROM `user` LEFT JOIN `agent` ON agent.userID = user.id LEFT JOIN `_country` ON _country.iso = user.country WHERE user.userID='$internal_agent' ");




        $counter_array = array('internal_share' => $internal_share_count['count'], 'direct' => $direct_count['count'], 'shared' => $shared_count['count'], 'total_amount' => $total_amount['sum']);

        $response = array('counter_array' => $counter_array, 'user_data' => $user_data, 'list' => array_filter($whole_array), 'count' => $count['count'], 'status' => 'success', 'columns' => $expl_column);
    }
}
echo json_encode($response);

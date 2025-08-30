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

$sort = " DESC ";
$sort_by = "transaction_count";

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];

        if (isset($data->sort)) {
            $sort = mysqli_real_escape_string($tcon, $data->sort);
        }
        if (isset($data->sort_by)) {
            $sort_by_ = mysqli_real_escape_string($tcon, $data->sort_by);
            if ($sort_by_ == 'name') {
                $sort_by = 'c.name';
            }
            if ($sort_by_ == 'total_value') {
                $sort_by = 'total_value';
            }
            if ($sort_by_ == 'net_indus') {
                $sort_by = 'net_indus';
            }
            if ($sort_by_ == 'transaction_count') {
                $sort_by = 'transaction_count';
            }
            if ($sort_by_ == 'gross_commission') {
                $sort_by = 'gross_commission';
            }
        }


        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            $search_query = '';
            if (isset($filter->search)) {
                $search = mysqli_real_escape_string($tcon, $filter->search);
                if ($search != '') {
                    $search_query = " AND ( c.name LIKE '%" . $search . "%' OR c.ref_number LIKE '%" . $search . "%' OR c.phone_1 LIKE '%" . $search . "%' OR c.phone_2 LIKE '%" . $search . "%' OR c.address_1 LIKE '%" . $search . "%'  ) ";
                }
            }
            $type_query = '';
            if (isset($filter->type)) {
                $customer_type = mysqli_real_escape_string($tcon, $filter->type);
                if ($customer_type != '') {
                    $type_query = " AND c.customer_type = '$customer_type' ";
                }
            }
            $nationality_query = '';
            if (isset($filter->nationality)) {
                $nationality = mysqli_real_escape_string($tcon, $filter->nationality);
                if ($nationality != '') {
                    $nationality_query = " AND c.nationality = '$nationality' ";
                }
            }
            $fy_query = '';
            if (isset($filter->fy)) {
                $fy = mysqli_real_escape_string($tcon, $filter->fy);
                if ($fy != '') {
                    $fy_query = " AND YEAR(d.deal_date) = '$fy' ";
                }
            }
            $top = '50';
            if (isset($filter->top)) {
                $top = mysqli_real_escape_string($tcon, $filter->top);
            }
        }


        $items = $dbase->queryToWhile_2("SELECT SUM(d.commission_amount) AS `commission_amount`, YEAR(d.deal_date) AS `deal_date` ,c.designation,c.nationality,c.date_of_birth,c.customer_type,c.ref_number,c.phone_1,c.id, c.name, c.email, COUNT(d.second_party) AS transaction_count,SUM(d.gross_commission) AS `gross_commission`,SUM(d.purchase_price) AS `total_value`,SUM(ac.external_share) AS `external_share` ,SUM(ac.net_indus) AS `net_indus` FROM customer c JOIN deal d ON c.id = d.second_party JOIN deal_accounts_calc ac ON ac.dealID=d.id WHERE d.deleted<>'1' AND d.cancelled <>'1' " . $type_query . " " . $fy_query . " " . $search_query . " GROUP BY c.id HAVING COUNT(d.second_party) > 0 ORDER BY " . $sort_by . " " . $sort . " LIMIT " . $top . " ");

        $whole_array = [];
        $temp_array = [];
        foreach (array_filter($items) as $item_key => $item_val) {

            $customerID = $item_val['id'];

            $internal_share = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `name` FROM `deal_internal_share` LEFT JOIN `user` ON user.userID= deal_internal_share.agentID LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID  WHERE deal.second_party='$customerID' GROUP BY user.id ");

            $temp_array = array('internal_share' => array_filter($internal_share), 'external_share'=>$item_val['external_share'],'deal_date' => $item_val['deal_date'], 'nationality' => $item_val['nationality'],'total_commission' => $item_val['commission_amount'], 'date_of_birth' => $item_val['date_of_birth'], 'customer_type' => $item_val['customer_type'], 'phone_1' => $item_val['phone_1'], 'id' => $item_val['id'], 'name' => $item_val['name'], 'email' => $item_val['email'], 'transaction_count' => $item_val['transaction_count'], 'gross_commission' => $item_val['gross_commission'], 'total_value' => $item_val['total_value'], 'net_indus' => $item_val['net_indus'], 'net_indus' => $item_val['net_indus']);


            if ($temp_array != null) {
                array_push($whole_array, $temp_array);
            }
        }


        $column_pref = '';
        $expl_column = '';

        $count = sizeof(array_filter($items));

        $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE `userID`='$cUser' AND `module`='top_customer' AND `setting_type`='column' ");
        if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
            $expl_column = array_filter(explode(',', $column_pref['setting_value']));
        }


        $response = array('list' => array_filter($whole_array), 'CU' => $api_row, 'status' => 'success', 'columns' => $expl_column, 'count' => $count,'q'=>"SELECT YEAR(d.deal_date) AS `deal_date` ,c.designation,c.nationality,c.date_of_birth,c.customer_type,c.ref_number,c.phone_1,c.id, c.name, c.email, COUNT(d.second_party) AS transaction_count,SUM(d.gross_commission) AS `gross_commission`,SUM(d.purchase_price) AS `total_value`,SUM(ac.net_indus) AS `net_indus` FROM customer c JOIN deal d ON c.id = d.second_party JOIN deal_accounts_calc ac ON ac.dealID=d.id WHERE d.deleted<>'1' AND d.cancelled <>'1' " . $type_query . " " . $fy_query . " " . $search_query . " GROUP BY c.id HAVING COUNT(d.second_party) > 0 ORDER BY " . $sort_by . " " . $sort . " LIMIT " . $top . " ");
    }
}
echo json_encode($response);

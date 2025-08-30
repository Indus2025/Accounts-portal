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
$sort_by = " external_user.id";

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
        if (isset($data->sort_by)) {
            $sort_by_ = mysqli_real_escape_string($tcon, $data->sort_by);
            if ($sort_by_ == 'name') {
                $sort_by = 'external_user.name';
            }
            if ($sort_by_ == 'date') {
                $sort_by = 'external_user.created_date';
            }
        }

        if (isset($data->page)) {
            $page = mysqli_real_escape_string($tcon, $data->page);
            if ($page == '' or $page == 0) {
                $from = 0;
            } else {
                $from = ($page - 1) * $pagesize;
            }
        }


        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            $search_query = '';
            if (isset($filter->search)) {
                $search = mysqli_real_escape_string($tcon, $filter->search);
                if ($search != '') {
                    $search_query = " AND ( external_user.email LIKE '%" . $search . "%' OR external_user.name LIKE '%" . $search . "%' OR external_user.id LIKE '%" . $search . "%' OR external_user.phone LIKE '%" . $search . "%' OR external_user.address LIKE '%" . $search . "%'  ) ";
                }
            }
            $type_query = '';
            if (isset($filter->type)) {
                $type = mysqli_real_escape_string($tcon, $filter->type);
                if ($type != '') {
                    $type_query = " AND external_user.type = '$type' ";
                }
            }
        }
        $end_query=" AND external_user.status <> 'DEA' ";

        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `external_user` WHERE external_user.id<>'' " . $search_query . " " . $type_query . " ".$end_query." ");
        $items = $dbase->queryToWhile_2("SELECT user.first_name AS `created_by_fname` ,user.last_name AS `created_by_lname` ,_country.nicename AS `nationality_name`,external_user.id, external_user.name,external_user.type,external_user.gender,external_user.date_of_birth,external_user.country,external_user.address,external_user.phone,external_user.email,external_user.last_updated_by,external_user.created_date,external_user.created_by,external_user.last_updated,external_user.status FROM `external_user` LEFT JOIN `_country` ON _country.iso = external_user.country LEFT JOIN `user` ON user.userID = external_user.created_by WHERE external_user.id <>'' " . $search_query . " " . $type_query . " ".$end_query."  GROUP BY external_user.id ORDER BY " . $sort_by . " " . $sort . "  LIMIT " . $from . " , " . $pagesize);

        $whole_array = [];
        foreach (array_filter($items) as $cus_key => $cus_val) {

            $temp_array = array(
                'gender' => $cus_val['gender'],
                'nationality_name' => $cus_val['nationality_name'],
                'id' => $cus_val['id'],
                'type' => $cus_val['type'],
                'name' => $cus_val['name'],
                'phone' => $cus_val['phone'],
                'created_by_lname' => $cus_val['created_by_lname'],
                'created_by_fname' => $cus_val['created_by_fname'],
                'email' => $cus_val['email'],
                'date_of_birth' => $cus_val['date_of_birth'],
                'created_date' => $cus_val['created_date'],
                'last_updated' => $cus_val['last_updated'],
                'status' => $cus_val['status'],
                'address' => $cus_val['address']
            );

            array_push($whole_array, $temp_array);
        }


        $column_pref = '';
        $expl_column = '';

        $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE `userID`='$cUser' AND `module`='external_user' AND `setting_type`='column' ");
        if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
            $expl_column = array_filter(explode(',', $column_pref['setting_value']));
        }


        $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'status' => 'success', 'columns' => $expl_column);
    }
}
echo json_encode($response);

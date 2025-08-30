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
        $api_row = $dbase->queryto_fetch_api("SELECT user.type,user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];

        $restric_query = '';
        // Agent logged In
        if ($cRank == '4') {
            $restric_query = " AND  ";
        }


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
        $added_by_query = '';
        $status_query = '';
        $dated_query = '';


        if (isset($data->send)) {
            $send = $data->send;

            if (isset($send->search)) {
                $keyw = mysqli_real_escape_string($tcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND ( locer_folder.name LIKE '%" . $keyw . "%' ) ";
                }
            }

            if (isset($filter->start_date) and isset($filter->end_date)) {
                $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                if ($start_date != '' and $end_date != '') {
                    // $dated_query = " AND DATE(deal.deal_date) >= '" . $start_date . "' AND DATE(deal.deal_date)<= '" . $end_date . "' ";
                }
            }
        }




        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `locker_folder` WHERE locker_folder.status='ACT' " . $search_query . "  " . $added_by_query . "  " . $dated_query . "   ");


        if ($count['count'] > 0) {
            $items = $dbase->queryToWhile_2("SELECT locker_folder.id,locker_folder.name,user.first_name,user.last_name,user.dp,locker_folder.modified_date,locker_folder.created_by,locker_folder.created_date FROM `locker_folder` LEFT JOIN `user` ON user.userID=locker_folder.modified_by WHERE locker_folder.status='ACT' " . $search_query . "  " . $added_by_query . "  " . $dated_query . "  GROUP BY locker_folder.id  " . $sort . "  LIMIT " . $from . " , " . $pagesize);

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {
                $folderID = $item_val['id'];
                $created_by_name = $item_val['first_name'] . ' ' . $item_val['last_name'];

                $file_count_ = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(`size`) AS `total_size`  FROM `locker_files` WHERE `folderID`='$folderID' ");
                $file_count = $file_count_['count'];

                $temp_array = array('total_size' => $file_count_['total_size'], 'file_count' => $file_count, 'name' => $item_val['name'], 'created_by_name' => $created_by_name, 'id' => $folderID, 'created_by' => $item_val['created_by'], 'dp' => $item_val['dp'], 'created_date' => $item_val['created_date'], 'modified_date' => $item_val['modified_date']);

                if ($temp_array != null) {
                    array_push($whole_array, $temp_array);
                }
            }
        }


        $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'CU' => $api_row, 'status' => 'success');
    }
}
echo json_encode($response);

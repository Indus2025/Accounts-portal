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



        $search_query = '';
        $added_by_query = '';
        $status_query = '';
        $dated_query = '';


        if (isset($data->send)) {
            $send = json_decode($data->send);



            if (isset($send->search)) {
                $keyw = mysqli_real_escape_string($tcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND ( locker_files.file_name LIKE '%" . $keyw . "%' ) ";
                }
            }

            $folder_query = '';
            $folder_data = '';
            if (isset($send->folder)) {
                $folder = mysqli_real_escape_string($tcon, $send->folder);
                $folder_data = $dbase->queryto_fetch_api("SELECT `name` FROM `locker_folder` WHERE locker_folder.id='$folder' ");
                $folder_query = " AND ( locker_files.folderID = '$folder' ) ";
            }
        }




        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `locker_files` WHERE locker_files.file_name<>'' " . $search_query . " " . $folder_query . " " . $added_by_query . "  " . $dated_query . "   ");


        if ($count['count'] > 0) {
            $items = $dbase->queryToWhile_2("SELECT locker_files.password,locker_files.is_lock,locker_files.privacy,locker_files.format,locker_files.url,locker_files.size,locker_files.id,locker_files.file_name,user.first_name,user.last_name,user.dp,locker_files.modified_date,locker_files.created_by,locker_files.created_date FROM `locker_files` LEFT JOIN `user` ON user.userID=locker_files.modified_by WHERE locker_files.file_name<>'' " . $search_query . "  " . $added_by_query . " " . $folder_query . "  " . $dated_query . "  GROUP BY locker_files.id  ORDER BY locker_files.id DESC ");

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {
                $fileID = $item_val['id'];
                $created_by_name = $item_val['first_name'] . ' ' . $item_val['last_name'];

                $temp_array = array('is_lock' => $item_val['is_lock'], 'password' => $item_val['password'], 'privacy' => $item_val['privacy'], 'format' => $item_val['format'], 'url' => $item_val['url'], 'size' => $item_val['size'], 'name' => $item_val['file_name'], 'created_by_name' => $created_by_name, 'id' => $fileID, 'created_by' => $item_val['created_by'], 'created_date' => $item_val['created_date'], 'modified_date' => $item_val['modified_date']);

                if ($temp_array != null) {
                    array_push($whole_array, $temp_array);
                }
            }
        }


        $response = array('folder' => $folder_data, 'list' => array_filter($whole_array), 'count' => $count['count'], 'CU' => $api_row, 'status' => 'success');
    }
}
echo json_encode($response);

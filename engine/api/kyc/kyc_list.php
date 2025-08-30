<?php
include "../../db/kBase.php";
$kbase = new kBase();
$kcon = $kbase->con;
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

     
        if (isset($data->pagesize)) {
            $pagesize = mysqli_real_escape_string($kcon, $data->pagesize);
        }
        if (isset($data->sort)) {
            $sort = mysqli_real_escape_string($kcon, $data->sort);
        }

        if (isset($data->page)) {
            $page = mysqli_real_escape_string($kcon, $data->page);
            if ($page == '' or $page == 0) {
                $from = 0;
            } else {
                $from = ($page - 1) * $pagesize;
            }
        }



        $search_query = '';
        $name_query = '';
        $update_dated_query = '';
        $added_by_query = '';
        $status_query = '';
        $location_query = '';
        $dated_query = '';
        $type_query = '';
        $branch_query = '';


        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            if (isset($filter->search)) {
                $keyw = mysqli_real_escape_string($kcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND ( cdf_request.name LIKE '%" . $keyw . "%' OR cdf_request.phone LIKE '%" . $keyw . "%' OR cdf_request.email LIKE '%" . $keyw . "%' ) ";
                }
            }

            if (isset($filter->branch)) {
                $branch = mysqli_real_escape_string($kcon, $filter->branch);
                if ($branch != '') {
                    $branch_query = " AND   user.branch = '$branch' ";
                }
            }

            if (isset($filter->added_by)) {
                $added_by = mysqli_real_escape_string($kcon, $filter->added_by);
                if ($added_by != '') {
                    $added_by_query = " AND (  cdf_request.agent = '$added_by') ";
                }
            }

            if (isset($filter->type)) {
                $type = mysqli_real_escape_string($kcon, $filter->type);
                if ($type != '') {
                    $type_query = " AND (  cdf_request.property_type = '$type') ";
                }
            }


            if (isset($filter->update_end_date) and isset($filter->update_start_date)) {
                $update_start_date = mysqli_real_escape_string($kcon, $filter->update_start_date);
                $update_end_date = mysqli_real_escape_string($kcon, $filter->update_end_date);
                if ($update_start_date != '' and $update_end_date != '') {
                    $update_dated_query = " AND DATE(cdf_request.modified_date) >= '" . $update_start_date . "' AND DATE(cdf_request.modified_date)<= '" . $update_end_date . "' ";
                }
            }

            if (isset($filter->status)) {
                $status = mysqli_real_escape_string($kcon, $filter->status);
                if ($status != '') {

                    $status_query = " AND cdf_request.status = '$status' ";
                }
            }
        }


    }


    $count = $kbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `kyc` WHERE kyc.id<>'' " . $search_query . " ");

    if ($count['count'] > 0) {
        $items = $kbase->queryToWhile_2("SELECT kyc.is_completed,_country.nicename AS `nationality` ,DATE(kyc.created_date) AS `created_date` ,kyc.status,kyc.fullname,kyc.phone,kyc.id,kyc.email,kyc.dob FROM `kyc` LEFT JOIN `_country` ON _country.iso=kyc.nationality WHERE kyc.id<>'' " . $search_query . "    GROUP BY kyc.id " . $sort . "  LIMIT " . $from . " , " . $pagesize);

        $response = array('list' => array_filter($items), 'count' => $count['count'], 'CU' => $api_row, 'status' => 'success');
    }
}
echo json_encode($response);

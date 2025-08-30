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
        $name_query = '';
        $category_query = '';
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
                $keyw = mysqli_real_escape_string($tcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND ( cdf_request.name LIKE '%" . $keyw . "%' OR cdf_request.phone LIKE '%" . $keyw . "%' OR cdf_request.email LIKE '%" . $keyw . "%' ) ";
                }
            }


            if (isset($filter->location)) {
                $location = mysqli_real_escape_string($tcon, $filter->location);
                if ($location != '') {
                    $location_query = " AND ( cdf_request.location = '$location' OR cdf_request.location LIKE '%" . $location . "%' ) ";
                }
            }

            if (isset($filter->branch)) {
                $branch = mysqli_real_escape_string($tcon, $filter->branch);
                if ($branch != '') {
                    $branch_query = " AND   user.branch = '$branch' ";
                }
            }

            if (isset($filter->added_by)) {
                $added_by = mysqli_real_escape_string($tcon, $filter->added_by);
                if ($added_by != '') {
                    $added_by_query = " AND (  cdf_request.agent = '$added_by') ";
                }
            }



            if (isset($filter->type)) {
                $type = mysqli_real_escape_string($tcon, $filter->type);
                if ($type != '') {
                    $type_query = " AND (  cdf_request.property_type = '$type') ";
                }
            }


            if (isset($filter->update_end_date) and isset($filter->update_start_date)) {
                $update_start_date = mysqli_real_escape_string($tcon, $filter->update_start_date);
                $update_end_date = mysqli_real_escape_string($tcon, $filter->update_end_date);
                if ($update_start_date != '' and $update_end_date != '') {
                    $update_dated_query = " AND DATE(cdf_request.modified_date) >= '" . $update_start_date . "' AND DATE(cdf_request.modified_date)<= '" . $update_end_date . "' ";
                }
            }

            $price_query = '';
            if (isset($filter->start_price) and isset($filter->end_price)) {
                $end_price = mysqli_real_escape_string($tcon, $filter->end_price);
                $start_price = mysqli_real_escape_string($tcon, $filter->start_price);
                if ($start_price != '' and $end_price != '') {
                    $price_query = " AND (cdf_request.purchase_price > " . $start_price . " AND cdf_request.purchase_price < " . $end_price . " )";
                }
            }

            $commission_query = '';
            if (isset($filter->start_comm) and isset($filter->end_comm)) {
                $end_comm = mysqli_real_escape_string($tcon, $filter->end_comm);
                $start_comm = mysqli_real_escape_string($tcon, $filter->start_comm);
                if ($start_comm != '' and $end_comm != '') {
                    $commission_query = " AND (cdf_request.commission_amount > " . $start_comm . " AND cdf_request.commission_amount < " . $end_comm . " )";
                }
            }


            if (isset($filter->status)) {
                $status = mysqli_real_escape_string($tcon, $filter->status);
                if ($status != '') {

                    $status_query = " AND cdf_request.status = '$status' ";
                }
            }
        }

        if (isset($filter->category)) {
            $category = mysqli_real_escape_string($tcon, $filter->category);
            if ($category != '') {
                $category_query = " AND (  cdf_request.category = '$category') ";
            }
        }
    }


    $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `cdf_request` WHERE cdf_request.id<>'' " . $search_query . " " . $category_query . " " . $added_by_query . " " . $status_query . " " . $name_query . " " . $location_query . " " . $type_query . " " . $dated_query . " " . $branch_query . " " . $price_query . " " . $update_dated_query . " " . $commission_query . " ");

    if ($count['count'] > 0) {
        $items = $dbase->queryToWhile_2("SELECT cdf_request.location,user.dp AS `agent_dp`,CONCAT(user.first_name,' ',user.last_name) AS `agent_name` ,cdf_request.leadID,cdf_request.id,cdf_request.name,cdf_request.email,cdf_request.phone,cdf_request.commission_percentage,cdf_request.commission_amount,cdf_request.purchase_price,cdf_request.status,cdf_request.created_date,cdf_request.category,cdf_request.property_type 
            FROM `cdf_request` LEFT JOIN `user` ON cdf_request.agent=user.id WHERE cdf_request.id<>'' " . $search_query . " " . $category_query . " " . $added_by_query . " " . $status_query . " " . $name_query . " " . $location_query . " " . $type_query . " " . $dated_query . " " . $branch_query . " " . $price_query . " " . $update_dated_query . " " . $commission_query . "   GROUP BY cdf_request.id " . $sort . "  LIMIT " . $from . " , " . $pagesize);

        $whole_array = [];
        foreach (array_filter($items) as $item_key => $cdf_val) {

            $temp_array = [];
            $cdfID = $cdf_val['id'];
            $leadID = $cdf_val['leadID'];
            $cdf_external_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `cdf_external_share` WHERE `cdfID`='$cdfID' ");
            $cdf_internal_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `cdf_internal_share` WHERE `cdfID`='$cdfID' ");
            $external_sum = $cdf_external_sum['sum'];
            $internal_sum = $cdf_internal_sum['sum'];
            $gross_commission =  $cdf_val['commission_amount'] - $external_sum;

            $temp_array = array(
                'location' => $cdf_val['location'],
                'id' => $cdfID,'cdfID' => $cdfID, 'leadID' => $cdf_val['leadID'],'type' => $cdf_val['property_type'],'commission_percentage' => $cdf_val['commission_percentage'], 'category' => $cdf_val['category'], 'external_sum' => $external_sum, 'internal_sum' => $internal_sum, 'gross_commission' => $gross_commission, 'purchase_price' => $cdf_val['purchase_price'],
                'commission_amount' => $cdf_val['commission_amount'], 'phone' => $cdf_val['phone'], 'name' => $cdf_val['name'], 'email' => $cdf_val['email'], 'status' => $cdf_val['status'], 'created_date' => $cdf_val['created_date'],
                'gross_commission' => $gross_commission,
                'agent_name' => $cdf_val['agent_name'],
                'agent_dp' => $cdf_val['agent_dp']
            );
            array_push($whole_array, $temp_array);
        }
        $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'CU' => $api_row, 'status' => 'success');
    }
}
echo json_encode($response);

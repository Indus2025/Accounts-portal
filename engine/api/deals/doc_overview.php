<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail');
$full_date = date("Y-m-d H:i");

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $keyw_query = '';
        if (isset($data->send)) {
            $filter = json_decode($data->send);

            $deal_cat_docs = [];

            if (isset($filter->dealID)) {

$dealID = mysqli_real_escape_string($tcon, $filter->dealID);

$deal_data = $dbase->queryto_fetch_api("SELECT deal.ref_number,deal.category,deal.location,deal.id, deal.category,deal.first_party,deal.second_party,u1.name AS fp_name,u2.name AS sp_name,u1.customer_type AS fp_type,u2.customer_type AS sp_type,u1.is_resident AS fp_is_resident,u2.is_resident AS sp_is_resident FROM `deal` LEFT JOIN `customer` u1 ON deal.first_party = u1.id LEFT JOIN `customer` u2 ON deal.second_party = u2.id WHERE deal.id = '$dealID' ");

                $first_party = $deal_data['first_party'];
                $second_party = $deal_data['second_party'];
                $fp_type = $deal_data['fp_type'];
                $sp_type = $deal_data['sp_type'];
                $fp_is_resident = $deal_data['fp_is_resident'];
                $sp_is_resident = $deal_data['sp_is_resident'];
                $deal_category = $deal_data['category'];
                
                

//   Customer

$fp_res_query=" "; 
if($fp_is_resident=='resident'){ $fp_res_query=" AND ata.is_resident<> 'non-resident' "; }
$major_query_fp = $dbase->queryToWhile_2("SELECT a.doc_name,a.file_format,ata.slug, ata.is_required, ata.doc_for, a.id AS attachment_id, a.file_1, a.refID FROM attachment_types ata LEFT JOIN attachments a ON ata.slug = a.doc_type AND a.refID = '$first_party' WHERE ata.doc_for='customer' AND ata.type='$fp_type' AND ata.is_required='YES' AND ata.party<>'2' ".$fp_res_query." AND ata.slug<> 'screening_report' GROUP BY ata.slug ");

$sp_res_query="  "; 
if($sp_is_resident=='resident'){ $sp_res_query=" AND ata.is_resident<> 'non-resident' "; }
$major_query_sp = $dbase->queryToWhile_2("SELECT a.doc_name,a.file_format,ata.slug, ata.is_required, ata.doc_for, a.id AS attachment_id, a.file_1, a.refID FROM attachment_types ata LEFT JOIN attachments a ON ata.slug = a.doc_type AND a.refID = '$second_party' WHERE ata.doc_for='customer' AND ata.type='$sp_type' AND ata.is_required='YES' AND ata.party<>'1' ".$sp_res_query." AND ata.slug<> 'screening_report' GROUP BY ata.slug ");

//   Customer End

$renwl_res_query=" "; 
$major_query_deal = $dbase->queryToWhile_2("SELECT a.doc_name,a.file_format,ata.slug, ata.is_required, ata.doc_for, a.id AS attachment_id, a.file_1, a.refID FROM attachment_types ata LEFT JOIN attachments a ON ata.slug = a.doc_type AND a.refID = '$dealID' WHERE ata.doc_for='deal' AND ata.type='$deal_category' AND ata.is_required='YES' AND ata.slug<> 'screening_report'  GROUP BY ata.slug ");


                $response = array('deal_data' => $deal_data, 'fp_docs' => array_filter($major_query_fp), 'sp_docs' => array_filter($major_query_sp), 'deal_cat'=>array_filter($major_query_deal),'status' => 'success');
            }
        }
    }
}
echo json_encode($response);

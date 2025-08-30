<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
echo "<pre>";
$full_date = date("Y-m-d H:i");

$loop = $dbase->queryToWhile_2("SELECT * FROM `aml_screening` WHERE `risk`='0' ");

foreach (array_filter($loop) as $key => $value) {
    echo  $id = $value['id'];
    echo "--";
    $dbase->checkAMLFull($id);

//     $nationality = $value['nationality'];

//     $industry = $value['industry'];
//     $employment = $value['employment_type'];
//     $resident_risk = isset($current_resident_data['risk_score']) ? $current_resident_data['risk_score'] : 0;


//     $industry_data = $dbase->queryto_fetch_api("SELECT * FROM `_industry` WHERE `id` = '$industry' ");
//     $industry_risk = isset($industry_data['risk_score']) ? $industry_data['risk_score'] : 0;

//     $employment_data = $dbase->queryto_fetch_api("SELECT * FROM `_employment_type` WHERE `id` = '$employment' ");
//     $employment_risk = isset($employment_data['risk_score']) ? $employment_data['risk_score'] : 0;


//     $country_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$nationality' ");
//     $country_risk = isset($country_data['risk_score']) ? $country_data['risk_score'] : 0;

//     $work_location = $value['work_location'];
//     $work_location_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$work_location' ");
//     $work_risk = isset($work_location_data['risk_score']) ? $work_location_data['risk_score'] : 0;

//     $birth_place = $value['birth_place'];
//     $birth_place_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$birth_place' ");
//     $birth_risk = isset($birth_place_data['risk_score']) ? $birth_place_data['risk_score'] : 0;

    

//     $current_resident = $value['current_resident'];
//     $current_resident_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$current_resident' ");
//     $resident_risk = isset($current_resident_data['risk_score']) ? $current_resident_data['risk_score'] : 0;

//     $fund_source = 'other';
//     if (isset($value['fund_source']) and $value['fund_source'] != '') {
//         $fund_source = $value['fund_source'];
//     }
//     $fund_source_risk = $dbase->fundSourceScore($fund_source);
//     $screening = 0;
//     $screen_doc = $dbase->queryto_fetch_api("SELECT attachments.screening  FROM `attachments` WHERE `refID` ='$id' AND attachments.doc_type='screening_report' ORDER BY DATE(`created_date`) DESC ,TIME(`created_date`) DESC ");
//     if (isset($screen_doc['screening']) and $screen_doc['screening'] != '') {
//         $screening = $dbase->screenScore($screen_doc['screening']);
//     }

//     $bbc = $dbase->calculateRisk2($country_risk, $industry_risk, $employment_risk, $resident_risk, $birth_risk, $work_risk, $fund_source_risk, $screening);
//     $screening_completion=$dbase->checkScreenCompletion($country_risk, $industry_risk, $employment_risk, $resident_risk, $birth_risk, $work_risk, $fund_source_risk, $screening);

//     $level = 0;
//     if ($bbc >= 50) {
//         $level = 'high';
//     } elseif ($bbc >= 25 and $bbc < 50) {
//         $level = 'medium';
//     } elseif ($bbc > 0 and $bbc < 25) {
//         $level = 'low';
//     }
// echo $level;
//     $check_exist = $dbase->queryto_fetch_api("SELECT  `id`,COUNT(*)  AS `count` FROM `aml_screening` WHERE `refID` ='$id' AND `type`='customer' ");
//     if ($check_exist['count'] == 0) {
//         $dbase->execute("INSERT INTO `aml_screening` (`completion`,`type`, `refID`, `screening`, `risk`, `score`, `status`, `created_date`, `created_by`) VALUES ('$screening_completion','customer','$id','','$level','$bbc','ACTIVE','$full_date','as68MnftQS') ");
//     } else {
//         $existID = $check_exist['id'];
//         $dbase->execute(" UPDATE  `aml_screening` SET  `completion`='$screening_completion',`score`='$bbc',`modified_by`='as68MnftQS',`modified_date`='$full_date',`risk`='$level' WHERE `id`='$existID' ");
//     }

//     echo $bbc;
//     echo "<br>";
}

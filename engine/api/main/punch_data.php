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
$current_time = date("H:i:s");
$ua = $dbase->getBrowser();
$browser = $ua['name'];
$os = $ua['platform'];
$thisip = $dbase->getUserIP();

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
     $key = md5($key_);
    
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_main_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        
        $api_row = $dbase->queryto_fetch_api("
            SELECT 
                user.biometric_id, 
                user.userID, 
                user.rank, 
                user.company AS company,
                CONCAT(user.first_name, ' ', user.last_name) AS name
            FROM user_main_log 
            LEFT JOIN user ON user.userID = user_main_log.userID 
            WHERE user_main_log.token='$key'
        ");

        $cUser = $api_row['userID'];
        $employee_id = $api_row['biometric_id'];
        $employee_name = $api_row['name'];
        $company = $api_row['company'];

        if (isset($data->send)) {
            $send = json_decode($data->send);
            if (isset($send->mode)) {
                $mode = mysqli_real_escape_string($tcon, $send->mode);

                // Fetch punch-in data
                if ($mode == 'punch_data') {
                    $punch_data = $dbase->queryto_fetch_api("
                        SELECT 
                            check_out,dated, employee_id, name AS employee_name, company AS company, check_in 
                        FROM att 
                        WHERE employee_id = '$employee_id' 
                          AND DATE(dated) = '$current_date' 
                        ORDER BY TIME(check_in) ASC 
                        LIMIT 1
                    ");

                    $last_punch_data = $dbase->queryto_fetch_api("
                        SELECT 
                            dated, employee_id, name AS employee_name, company AS company, check_in 
                        FROM att 
                        WHERE employee_id = '$employee_id' 
                          AND DATE(dated) = '$current_date' 
                        ORDER BY TIME(check_in) DESC 
                        LIMIT 1
                    ");
                    
                    $last_punch_exit = $dbase->queryto_fetch_api("
                        SELECT 
                            dated, employee_id, name AS employee_name, company AS company, check_in 
                        FROM att 
                        WHERE employee_id = '$employee_id' 
                          AND DATE(dated) = '$current_date' AND `check_out`='end'
                    ");

                    $response = array(
                        'last_punch_exit'=>$last_punch_exit,
                        'last_punch' => $last_punch_data,
                        'punch_data' => $punch_data,
                        'CU' => $api_row,
                        'ip' => $thisip,
                        'browser' => $browser,
                        'status' => 'success'
                    );
                }

                if ($mode == 'punch_update') {
                    $geo = mysqli_real_escape_string($tcon, $send->geo);
                    $check_out = mysqli_real_escape_string($tcon, $send->type);

                    $dbase->execute("
                        INSERT INTO att (employee_id, name, company, check_in, type, geo_location, dated,check_out) 
                        VALUES ('$employee_id', '$employee_name', '$company', '$current_time', 'web', '$geo', '$current_date','$check_out')
                    ");

                    $response = array(
                        'status' => 'success'
                    );
                }
            }
        }
    }
}

echo json_encode($response);
?>

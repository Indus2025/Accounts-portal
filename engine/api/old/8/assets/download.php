<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");


if (isset($_GET['id'])) {

    $id = mysqli_real_escape_string($tcon, $_GET['id']);
    if ($id != '') {

        $file_data = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`url` FROM `locker_files` WHERE locker_files.id='$id' ");
        $file_name = $file_data['url'];

        if ($file_data['count'] == 1 and $file_name != '') {
            $file_path = '../../uploads/assets/' . $file_name;

            // Check if the file exists
            if (file_exists($file_path)) {
                // Set headers for the download
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename=' . basename($file_path));
                header('Content-Transfer-Encoding: binary');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($file_path));

                // Open and stream the file
                $file = fopen($file_path, 'rb');
                if ($file) {
                    while (!feof($file)) {
                        echo fread($file, 1024); // You can adjust the chunk size if needed
                        ob_flush();
                        flush();
                    }
                    fclose($file);
                }

                // Exit the script after sending the file
                exit;
            } else {
                // File not found
                echo 'File not found.';
            }
        }
    }
}

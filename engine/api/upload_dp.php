<?php
include "../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail');
$data_incoming = json_decode(file_get_contents("php://input"));
$crrentDate = date("Y-m-d H:i");


if (isset($data_incoming->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data_incoming->API_KEY);
    $key = md5($key_);
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT `userID` FROM `user_access_log` WHERE `token`='$key' ");
        $cUser = $api_row['userID'];

        if (isset($data_incoming->send)) {
            $send = json_decode($data_incoming->send);
            if (isset($send->image) and isset($send->id) and isset($send->type)) {

                $id = mysqli_real_escape_string($tcon, $send->id);
                $type = mysqli_real_escape_string($tcon, $send->type);



                $banner_64 = $send->image;
                $str = "data:image/png;base64,";
                $data = str_replace($str, "", $banner_64);
                $data = base64_decode($data);

                $uniq = uniqid();
                $newname = $uniq . '.jpg';



                $saved = file_put_contents('../uploads_public/dp/' . $newname, $data);


                if ($saved != '') {
                    $fileMani = '../uploads_public/dp/' . $newname;
                    $current_image = imagecreatefrompng($fileMani);
                    $original_info = getimagesize($fileMani);
                    $original_w = $original_info[0];
                    $original_h = $original_info[1];

                    $thumb_w = 200;
                    $thumb_h = 200;
                    $thumb_img = imagecreatetruecolor($thumb_w, $thumb_h);
                    imagecopyresampled(
                        $thumb_img,
                        $current_image,
                        0,
                        0,
                        0,
                        0,
                        $thumb_w,
                        $thumb_h,
                        $original_w,
                        $original_h
                    );

                    imagejpeg($thumb_img, '../uploads_public/dp/thumb/' . $newname);
                    imagedestroy($thumb_img);
                    imagedestroy($current_image);


                    if ($type == 'internal_user') {

                        $user_row = $dbase->queryto_fetch_api("SELECT `dp` FROM `user` WHERE `id`='$id' ");
                        if (isset($user_row['dp'])) {
                            $current_file = '../uploads_public/dp/' . $user_row['dp'];
                            $current_file_th = '../uploads_public/dp/thumb/' . $user_row['dp'];
                            if (is_file($current_file_th)) {
                                unlink('../uploads_public/dp/thumb/' . $user_row['dp']);
                            }
                            if (is_file($current_file)) {
                                unlink('../uploads_public/dp/' . $user_row['dp']);
                            }
                        }

                        $dbase->execute("UPDATE `user` SET `dp`='$newname',`modified_date`='$crrentDate',`modified_by`='$cUser' WHERE `id`='$id' ");
                        $response = array('status' => 'success');
                    }
                }
            }
        }
    }
}


echo json_encode(array_filter($response));

<?php
include "../../db/dBase.php";
include "../../db/dEmail.php";
$dbase = new dBase();
$tcon = $dbase->con;

$dmail = new dEmail();
$econ = $dmail->con;

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
require_once '../../plugins/lib-swift/swift_required.php';
$full_date = date("Y-m-d H:i");

$name='Mr.Narayan Nihalani';


echo $body = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8"><title>Congratulations on successfully - Indusecosystem</title><meta name="viewport" content="width=device-width,initial-scale=1"></head><body style="margin:0;padding:0"><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td style="padding:10px 0 30px 0"><table align="center" border="0" cellpadding="0" cellspacing="0" width="600" style="border:1px solid #f2f2f2;border-collapse:collapse"><tr><td bgcolor="#ffffff" style="padding:0;text-align:center"><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td><img width="650" src="https://ci3.googleusercontent.com/meips/ADKq_NYzF77ngkAwFXrj1EKot7BApCyWD70zioGSJ-ZBZsn-A02x3E9HXQbAuQ9NspqJ6uEYHrpl03dmuFktwC1MssvbzE2yizLpuA=s0-d-e1-ft#https://indusecosystem.com/assets/images/con_2.gif"></td></tr></table></td></tr><tr><td bgcolor="#ffffff" style="padding:0 30px 0 30px"><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td style="font-weight:700;padding:10px 0 0 0;color:#153643;font-family:Arial,sans-serif;font-size:16px;line-height:20px">Congradulations '.$name.' ,</td></tr><tr><td style="padding:10px 0 10px 0;color:#153643;font-family:Arial,sans-serif;font-size:14px;line-height:20px">I hope this message finds you well. Congratulations on successfully closing the <b> Resale </b> deal for the property located at<b>Dubai Marina</b>! This is a fantastic achievement, especially considering the property value of<b>AED 350,000</b>. Your hard work and dedication have truly paid off, and we wanted to take a moment to recognize your incredible effort.<br><br>Thank you for being a valued member of our team, and we look forward to celebrating more successes with you in the future.<br><br><br><br></td></tr></table></td></tr><tr><td bgcolor="#f2f2f2" style="padding:30px 30px 30px 30px"><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td style="color:#333;font-family:Arial,sans-serif;font-size:13px" width="75%"><b>Disclaimer :</b>The information in this email is confidential and may be legally privileged. It is intended solely for the addressee. Access to this email by anyone else is unauthorized. If you are not the intended recipient, any disclosure, copying, distribution, or any action taken or omitted to be taken in reliance on it, is prohibited and may be unlawful</td></tr><tr><td style="color:#333;font-family:Arial,sans-serif;font-size:13px;padding-top:15px" width="75%">This is a sytem generated email, you were sent this email because you chose to receive updates from Indus.</td></tr></table></td></tr><tr><td bgcolor="#ffffff" style="padding:40px 0 0 0;text-align:center"><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td><img style="width:100%" src="https://eu-west-2.api.getmessagecontrol.com/onprem_image_fetch?dep=HMGvruZFbsbqA57gDEf%2BHw%3D%3DL023ikFEavGwoy9954GvFJuNu%2Bz7JpbMeSTNpQghfmwAV5WpGwk71D3wMMxbUZZBhxq5uWgP5WdBvZGZ5ndlNsRLvW0H8TkAm4c524ele%2BizcsX3H6B0BvNoqHeysH114FU8m0SF2Ptnr%2Fdpkc0dJpk6XqOj5obgIS%2FddhA5X1jh0uv6AkO57C5a6tQN7nPSyBpDDqYcoKj1SSF33Dc3fM%2FAW9D2oNU0uZF3dqQeFmWYOYbFZbI4RDYghy737braa%2FAztm%2BLR60QxgAPUUXTIv1r1tTZh5lZJ0%2FcDJjeg9fMdt1nvelt6NEgNPsA7GX0wj57S%2BnG6%2BXhJ4Y1WeXlBr3N2I7NaO3vW5dHLiDHtxot1JHIuWqDF19wQu50eHg%2BUEvo4XbuleokCACrAjgQsYCyzqdBgJyZn4ZtaJpYMw7VxnWlToWtrM%2FuAH5mQJyCpZn8U0Ty4NR6fRj%2Fmzcpm8BsJBBQBvRG9d59gdgTwwwHE12SeC41wLdP%2F4mJRf0gZbuP6T8pWs%2FrfL1a3KJJCACEVP23Le14%2BuCi%2FykOzuYqs6WdR6tEk5ef5pDl5tFq7FXl5VppUZJlIy4NrDnloEoUQAedZ7JOMhXp7%2BJc%2Fyq076ckqg4BAhYkJYz7Khfh3DuJBAeM%2FuzjPTY5bijAN4HkI6UewVjP9oKD3n0Ve5o%3D"></td></tr></table></td></tr></table></td></tr></table></body></html>';
$to=array('websupport@indusre.ae','mhdasifit@gmail.com');
// echo $dmail->sendMailManual('Congradulations',$body,$to);


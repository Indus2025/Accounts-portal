<?php 
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");


  include "dBase.php";
  $dbase = new dBase();
  $tcon = $dbase->con;
  $created_date = date("Y-m-d H:i");

$response=array('status'=>'error','data'=>[]);


$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);


    if ($key_ == 'Xb7TuhRxbz4TCaq9') {

        

        if (isset($data->send)) {

    
     $send=json_decode($data->send);
    
     $emp_query="";
    if(isset($send->emp_code)){
        $emp_code_filter=mysqli_real_escape_string($tcon,$send->emp_code);
        if($emp_code_filter!=''){
             $emp_query= " AND `emp_code`='$emp_code_filter' "; 
        }
        
    }
    
     $branch_query="";
    if(isset($_GET['branch'])){
        $branch_filter=mysqli_real_escape_string($tcon,$_GET['branch']);
        if($branch_filter!=''){
            $branch_query= " AND `branch`='$branch_filter' "; 
        }
        
    }
    
      $date_on_query="";
    if(isset($send->date)){
        $date_filter=mysqli_real_escape_string($tcon,$send->date);
        if($date_filter!=''){
            $date_filter=$dbase->dateAnyFormat($date_filter,'Y-m-d');
            $date_on_query= " AND DATE(`punch_time`)='$date_filter' "; 
        }
        
    }
    
    
   
    $date_query="";$date_type="";
    if(isset($_GET['start_date']) AND isset($_GET['end_date'])){
        $date_type=isset($_GET['date_type'])?mysqli_real_escape_string($tcon,$_GET['start_date']):$_GET['date_type'];
        $start_date_filter=mysqli_real_escape_string($tcon,$_GET['start_date']);
        $end_date_filter=mysqli_real_escape_string($tcon,$_GET['end_date']);
        if($date_type==''){
        if($start_date_filter!='' AND $end_date_filter!='' ){
            $date_query= " AND DATE(transaction.punch_time) >= '" . $start_date_filter . "' AND DATE(transaction.punch_time)<= '" .$end_date_filter."' " ; 
        }
        }else{
              if($start_date_filter!='' AND $end_date_filter!='' ){
            $date_query= " AND DATE(transaction.created_date) >= '" . $start_date_filter . "' AND DATE(transaction.created_date)<= '" .$end_date_filter."' " ; 
        }
    }
    }
    
    
    

  $loop = $dbase->querytoWhile_2("SELECT `branch`,`bio_id`,`id`, `emp_code`, `punch_time`, `terminal_sn`, `created_date`, `upload_time`, `first_name`, `last_name`, `status` FROM `transaction` WHERE DATE(`punch_time`)<>'' ".$date_query." ".$emp_query." ".$branch_query." ".$date_on_query." ORDER BY DATE(`punch_time`) DESC, TIME(`punch_time`) ASC LIMIT 200");



  $final_array=[];
  foreach (array_filter($loop) as $key => $value) {

    $branch=$value['branch'];
    $bio_id=$value['bio_id'];
    $id=$value['id'];
    $emp_code=$value['emp_code'];
    $punch=$value['punch_time'];
    $created_date=$value['created_date'];
    $name=$value['first_name'].' '.$value['last_name'];
    $akr_id=sprintf("%010d", $emp_code);

     
   $temp= array('emp_id'=>$emp_code,'name'=>$name,'punch_time'=>$punch,'branch'=>$branch,'bio_id'=>$bio_id,'id'=>$id,'akr_employee_id'=>$akr_id,'created_date'=>$created_date);
    
    array_push($final_array,$temp);
  
  }      
    }
  
  $response=array('status'=>'success','data'=>$final_array);
  
}
}
  
  echo json_encode($response);


?>
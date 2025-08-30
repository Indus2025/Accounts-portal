<?php
require_once('tcpdf_include.php');
include "../../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;


if (isset($_GET['id'])) {


    $id = mysqli_real_escape_string($tcon, $_GET['id']);

    $sign_need = 'false';
    if (isset($_GET['si'])) {
        $sign_need = mysqli_real_escape_string($tcon, $_GET['si']);
    }
    $sign_html = '';

    if ($sign_need == 'true') {
        $sign_html = '<tr>
  <td align="left" colspan="2" > <img src="images/sign.png" width="120"> <br><span style="font-size:10px;color:#777;" >Authorized Signature</span> </td>  
  <td align="right" colspan="2" > <img src="images/stamp.png" width="120" > </td>  
 </tr>';
    }
      $sign_html = '';

    $rec_data = $dbase->queryto_fetch_api("SELECT reciept_voucher.cheque_date,reciept_voucher.cheque_number,reciept_voucher.user_id,reciept_voucher.user_type,reciept_voucher_item.id,reciept_voucher_item.refID,reciept_voucher_item.voucher_percentage,reciept_voucher_item.amount,reciept_voucher_item.percentage,reciept_voucher.payment_mode,reciept_voucher.payment_date,reciept_voucher.comment FROM `reciept_voucher_item` LEFT JOIN `reciept_voucher` ON reciept_voucher_item.recieptID = reciept_voucher.id WHERE reciept_voucher_item.id ='$id' AND reciept_voucher_item.type='invoice' ");

    $refID = $rec_data['refID'];

    $invoice_data = $dbase->queryto_fetch_api("SELECT deal.branch FROM `invoices` LEFT JOIN `deal` ON deal.id=invoices.dealID  WHERE invoices.id ='$refID' ");

    if ($invoice_data['branch'] == 'BDO' or $invoice_data['branch'] == 'Both' or $invoice_data['branch'] == '') {
        $address = 'Burdubai, Dubai, UAE, PO:118163';
    }
    if ($invoice_data['branch'] == 'DMCC') {
        $address = '4H Almas Tower, JLT <br> (Cluster G), Dubai, UAE, PO:118163';
    }


    $user_id = $rec_data['user_id'];
    $user_type = $rec_data['user_type'];
    if ($user_type == 'other') {
        $from_user_data = $dbase->queryto_fetch_api("SELECT `name`,`phone`,`address`,`id` FROM `external_user` WHERE `id` = '$user_id' ");
    } else {
        $from_user_data = $dbase->queryto_fetch_api("SELECT `initial`,`TRN`,`phone_1` AS `phone` ,`email`,`name`,`address_1` AS `address` ,DATE(`date_of_birth`) AS `date_of_birth`,`id`,`customer_type`,`nationality`,`gender`,`address_1`,`address_2` FROM `customer` WHERE `id` = '$user_id' ");
    }




    // create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    // set document information
    $pdf->setCreator(PDF_CREATOR);
    $pdf->setAuthor('Indus Real Estate LLC');
    $pdf->setTitle('Reciept Voucher');
    $pdf->setSubject('Reciept Voucher');
    $pdf->setKeywords('Reciept Voucher, Indus Real Estate LLC');


    // set header and footer fonts
    $pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
    $pdf->setFooterFont(array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->setDefaultMonospacedFont(PDF_FONT_MONOSPACED);

    $pdf->setMargins(20, 20, 20);
    $pdf->setHeaderMargin(PDF_MARGIN_HEADER);
    $pdf->setFooterMargin(PDF_MARGIN_FOOTER);

    $pdf->setAutoPageBreak(TRUE, 0);
    

    $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);


    // set some language-dependent strings (optional)
    if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
        require_once(dirname(__FILE__) . '/lang/eng.php');
        $pdf->setLanguageArray($l);
    }



    // set font
    $pdf->setFont('helvetica', '', 10);
    $pdf->AddPage();
    $pdf->Ln(35);
    $html = '<body>
<style>
	h1 {
		color: black;
		font-family: arial;
		font-size: 13pt;
		text-decoration: underline;
	}
    
    </style>
<table >
 <tr>
  <td align="left"><span style="font-weight:bolder;font-size:13px;line-height:25px;" >Indus Real Estate LLC
  </span><br><span style="margin-bottom:0px" >' . $address . '</span><br></td><td align="center" style="vertical-align: middle;" ><h1 style="text-align:center;text-transform:uppercase;font-size:17px;" >Reciept Voucher</h1></td>
  <td align="right" ><span style="color:#000;font-size:13px;line-height:25px;" >' . $dbase->dateAnyFormat($rec_data["payment_date"], 'd M Y') . '</span><br><span style="color:#000;font-size:13px;font-weight:normal;" > Ref:IRE-PAY-' . $rec_data["id"] . '</span>
  </td>
 </tr> 
 </table>';
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Ln(10);
    $html = '
 <table cellpadding="5" > 
 <tbody>
 <tr>
  <td style="border-bottom:1px solid #ccc;" >Recieved From   </td>
  <td style="border-bottom:1px solid #ccc;" >' . $from_user_data["name"] . '</td>
  </tr>
  <tr>
  <td style="border-bottom:1px solid #ccc;" >Amount   </td>
  <td style="border-bottom:1px solid #ccc;" >' . number_format($rec_data["amount"], 2) . '/-</td>
  </tr>  
  <tr>
  <td style="border-bottom:1px solid #ccc;" >Payment Date  </td>
  <td style="border-bottom:1px solid #ccc;" >' . $dbase->dateAnyFormat($rec_data["payment_date"], 'd M Y') . '</td>
  </tr>
  <tr>
  <td style="border-bottom:1px solid #ccc;" >Payment Mode   </td>
  <td style="border-bottom:1px solid #ccc;" >' . ucfirst($rec_data["payment_mode"]) . '</td>
  </tr>
 </tbody>
 </table>';
   $pdf->writeHTML($html, true, false, true, false, '');
    if ($rec_data['payment_mode'] == 'cheque') {
        // $pdf->writeHTML($html, true, false, true, false, '');
        $html = '
 <table cellpadding="5" > 
 <tbody>
  <tr>
  <td style="border-bottom:1px solid #ccc;" >Cheque Number   </td>
  <td style="border-bottom:1px solid #ccc;" >' . $rec_data["cheque_number"] . '</td>
  </tr>
  <tr>
  <td style="border-bottom:1px solid #ccc;" >Cheque Date  </td>
  <td style="border-bottom:1px solid #ccc;" >' . $dbase->dateAnyFormat($rec_data["cheque_date"], 'd M Y') . '</td>
  </tr>
 </tbody>
 </table>';

        $pdf->writeHTML($html, true, false, true, false, '');
    }

    if ($rec_data['payment_mode'] == 'bank_transfer') {
        $pdf->writeHTML($html, true, false, true, false, '');
        $html = '
 <table cellpadding="5" > 
 <tbody>
  <tr>
  <td style="border-bottom:1px solid #ccc;" >TT Number   </td>
  <td style="border-bottom:1px solid #ccc;" >' . $rec_data["TT_number"] . '</td>
  </tr> 
 </tbody>
 </table>';

        $pdf->writeHTML($html, true, false, true, false, '');
    }

    $html = '<table>
 <tr>  
  <td colspan="3" ><span style="font-weight:bold;" >Note :</span> ' . $rec_data['comment'] . '
</td>  
 </tr>
 <tr><td></td><td></td></tr>
 <tr><td></td><td></td></tr> 
 <tr><td></td><td></td></tr>
 ' . $sign_html . '
 <tr><td></td><td></td></tr>
 </table>
 ';
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Ln(10);

    // Set the Y position to the bottom of the page
    $pdf->SetY(-40);


    $imageY = $pdf->getPageHeight() - 30; // Adjust the 50 to your desired margin

    // Set the image file path
    $imagePath = 'images/footer.png';

    // Add the image to the page
    // $pdf->Image($imagePath, 0, $imageY, 220);

    $pdf->lastPage();
    $pdf->Output('Receipt_Voucher_ref.pdf', 'I');
}

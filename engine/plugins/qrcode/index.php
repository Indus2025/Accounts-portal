<?php
require_once __DIR__ . '/vendor/autoload.php';

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

if (isset($_GET['text'])) {

    $id = $_GET['text'];

    $url = 'https://indus-inhouse.com/qr/' . $id;

    // Set the options for the QR code
    $options = new QROptions([
        'version' => 5,
        'outputType' => QRCode::OUTPUT_IMAGE_PNG,
        'eccLevel' => QRCode::ECC_H,
        'imageBase64' => false,
        'scale' => 3,
        'addQuietzone' => false,
        'moduleValues' => [
            // finder
            1536 => '000000', // dark
            384  => 'ffffff', // light

            // alignment
            1024 => '000000',
            256  => 'ffffff',

            // timing
            128  => '000000',
            32   => 'ffffff',

            // format
            512  => '000000',
            128  => 'ffffff',

            // version
            2048 => '000000',
            512  => 'ffffff',

            // data
            64   => '000000',
            16   => 'ffffff',
        ],
    ]);

    // Generate the QR code image
    $qrcode = new QRCode($options);
    $image = $qrcode->render($url);

    // Output the image to the browser with appropriate headers
    header('Content-Type: image/png');
    echo $image;
}

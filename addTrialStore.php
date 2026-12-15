<?php
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once("config.php");

for ($i = 0; $i < 90; $i++) {
    $cluster = 1;
    if ($i > 30) {
        $cluster = 2;
    } else if ($i > 60) {
        $cluster = 3;
    }

    $number = $i + 1;

    $nama = "Toko Trial Apple " . $number;
    $nomor_hp = "62895636998639";
    $store_owner = "Kipli Josjis";
    $tgl_lahir = '0000-00-00';
    $id_city = 103;
    $mapsUrl = "-7.4610547,112.7516211";
    $termin_payment = 30;
    $nomor_cat_1 = "Owner";
    $address = "Kawasan industri safe n lock block AH5827, Jalan Lingkar Timur, Rangkah Kidul, Kec. Sidoarjo, Kabupaten Sidoarjo, Jawa Timur 61234";

    $result = mysqli_query($conn, "INSERT INTO tb_contact(nama, nomorhp, store_owner, tgl_lahir, id_city, maps_url,termin_payment, nomor_cat_1, address, cluster) VALUES('$nama', '$nomor_hp','$store_owner', '$tgl_lahir', $id_city, '$mapsUrl', $termin_payment, '$nomor_cat_1','$address',$cluster)");
}

$response = ["response" => 200, "status" => "ok", "message" => "Berhasil menambah data kontak!"];
echo json_encode($response);

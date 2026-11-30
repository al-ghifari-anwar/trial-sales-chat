<?php
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once("config.php");



if ($_SERVER['REQUEST_METHOD'] == "GET") {
    $id_city = $_GET['id_city'];

    $cluster1 = mysqli_query($conn, " SELECT COUNT(*) AS jml FROM tb_contact WHERE id_city = '$id_city' AND cluster = 1 ")->fetch_array(MYSQLI_ASSOC);
    $cluster2 = mysqli_query($conn, " SELECT COUNT(*) AS jml FROM tb_contact WHERE id_city = '$id_city' AND cluster = 2 ")->fetch_array(MYSQLI_ASSOC);
    $cluster3 = mysqli_query($conn, " SELECT COUNT(*) AS jml FROM tb_contact WHERE id_city = '$id_city' AND cluster = 3 ")->fetch_array(MYSQLI_ASSOC);
    $getToko = mysqli_query($conn, "SELECT * FROM tb_contact WHERE id_city = $id_city");

    $tokoArray = [];

    while ($row = $getToko->fetch_array(MYSQLI_ASSOC)) {
        $id_contact = $row['id_contact'];
        $id_city = $row['id_city'];
        $getBadScore = mysqli_query($conn, "SELECT * FROM tb_bad_score WHERE id_contact = '$id_contact'");
        $rowBadscore = $getBadScore->fetch_array(MYSQLI_ASSOC);

        $row['validation_status'] = 'valid';
        if ($row['cluster'] == 0 || $row['id_promo'] == 0 || $row['payment_method'] == 'not set') {
            $row['validation_status'] = 'invalid';
        }

        $city = mysqli_query($conn, "SELECT * FROM tb_city WHERE id_city = '$id_city'")->fetch_array(MYSQLI_ASSOC);

        if (str_contains($city['nama_city'], 'X')) {
            $tokoArray[] = $row;
        } else {
            if ($rowBadscore) {
                if ($rowBadscore['is_approved'] != 1) {
                    $tokoArray[] = $row;
                }
            } else {
                $tokoArray[] = $row;
            }
        }
    }

    $result = [
        'cluster_1' => $cluster1['jml'] . "",
        'cluster_2' => $cluster2['jml'] . "",
        'cluster_3' => $cluster3['jml'] . "",
        'total_toko' => count($tokoArray) . "",
        'max_cluster_1' => "30",
        'max_cluster_2' => "30",
        'max_cluster_3' => "30",
        'max_toko' => "90",
    ];

    echo json_encode(array("status" => "ok", "results" => $result));
    die;
}

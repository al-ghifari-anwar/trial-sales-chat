<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);

include_once("config.php");
date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    if ($_GET['type'] == 'tagihan') {
        $id_city = $_GET['id_city'];
        $dateNow = date('Y-m-d');

        $getStepRenvis = mysqli_query($conn, " SELECT * FROM tb_step_renvi JOIN tb_contact ON tb_contact.id_contact = tb_step_renvi.id_contact WHERE date_step_renvi = '$dateNow' AND number_step_renvi IN(1,2,3) AND tb_step_renvi.id_city = '$id_city' AND is_visited = 0 ORDER BY number_step_renvi ASC ");

        $renvis = array();

        while ($rowStepRenvi = $getStepRenvis->fetch_array(MYSQLI_ASSOC)) {
            $id_contact = $rowStepRenvi['id_contact'];
            $id_renvi = $rowStepRenvi['id_renvi'];

            $getRenviTagihan = mysqli_query($conn, " SELECT * FROM tb_renvis_jatem WHERE id_renvis_jatem = '$id_renvi' ")->fetch_array(MYSQLI_ASSOC);

            $rowStepRenvi['renvi'] = $getRenviTagihan;

            $rowStepRenvi['id_invoice'] = $getRenviTagihan ? $getRenviTagihan['id_invoice'] : "0";

            $renvis[] = $rowStepRenvi;
        }

        if ($renvis == null) {
            echo json_encode(array("status" => "empty", "results" => []));
        } else {
            echo json_encode(array("status" => "ok", "results" => $renvis));
        }
    } else if ($_GET['type'] == 'selected') {
        $id_city = $_GET['id_city'];
        $dateNow = date('Y-m-d');

        $renvi = mysqli_query($conn, " SELECT * FROM tb_step_renvi JOIN tb_contact ON tb_contact.id_contact = tb_step_renvi.id_contact WHERE date_step_renvi = '$dateNow' AND number_step_renvi NOT IN(1,2,3) AND is_active = 1 AND is_visited = 0 AND tb_step_renvi.id_city = '$id_city' ")->fetch_array(MYSQLI_ASSOC);

        if ($renvi) {
            $id_renvi = $renvi['id_renvi'];
            $id_contact = $renvi['id_contact'];

            $getRenviTagihan = mysqli_query($conn, " SELECT * FROM tb_renvis_jatem WHERE id_renvis_jatem = '$id_renvi' ")->fetch_array(MYSQLI_ASSOC);

            $getRenviNonTagihan = mysqli_query($conn, " SELECT * FROM tb_rencana_visit WHERE id_rencana_visit = '$id_renvi' ")->fetch_array(MYSQLI_ASSOC);

            $renvi['renvi'] = $getRenviTagihan ?? $getRenviNonTagihan;

            $renvitagihans = mysqli_query($conn, " SELECT * FROM tb_renvis_jatem WHERE id_contact = '$id_contact' AND is_visited = 0 LIMIT 1 ")->fetch_array(MYSQLI_ASSOC);

            $invoiceWaiting = mysqli_query($conn, " SELECT * FROM tb_invoice JOIN tb_surat_jalan ON tb_surat_jalan.id_surat_jalan = tb_invoice.id_surat_jalan WHERE tb_surat_jalan.id_contact = '$id_contact' AND tb_invoice.status_invoice = 'waiting' AND total_invoice > 500 ")->fetch_array(MYSQLI_ASSOC);

            $id_invoice = "0";

            if ($getRenviTagihan) {
                $id_invoice = $getRenviTagihan['id_invoice'];
            } else {
                if ($invoiceWaiting) {
                    $id_invoice = $invoiceWaiting['id_invoice'];
                }
            }

            $renvi['id_invoice'] = $id_invoice;

            $can_visit_tagihan = "0";

            if ($renvi['store_status'] == 'active' || $renvi['store_status'] == 'data') {
                if ($invoiceWaiting != null) {
                    if ($renvitagihans) {
                        $can_visit_tagihan = "1";
                    } else {
                        $can_visit_tagihan = "1";
                    }
                } else {
                    $can_visit_tagihan = "0";
                }
            }

            // 
            $renvi['can_visit_tagihan'] = $can_visit_tagihan;

            if ($renvi == null) {
                echo json_encode(array("status" => "empty", "results" => []));
            } else {
                echo json_encode(array("status" => "ok", "results" => $renvi));
            }
        } else {
            echo json_encode(array("status" => "empty", "results" => []));
        }
    } else if ($_GET['type'] == 'suggestion') {
        $id_city = $_GET['id_city'];
        $long = $_GET['long'];
        $lat = $_GET['lat'];

        $dateNow = date('Y-m-d');

        $getStepRenvis = mysqli_query($conn, " SELECT * FROM tb_step_renvi JOIN tb_contact ON tb_contact.id_contact = tb_step_renvi.id_contact WHERE date_step_renvi = '$dateNow' AND number_step_renvi NOT IN(1,2,3) AND is_active = 0 AND tb_step_renvi.id_city = '$id_city' ORDER BY number_step_renvi ASC");

        $renvis = array();
        $coordinates = array();

        $coordinates[] = $long . "," . $lat;

        while ($rowStepRenvi = $getStepRenvis->fetch_array(MYSQLI_ASSOC)) {
            $id_contact = $rowStepRenvi['id_contact'];
            $id_renvi = $rowStepRenvi['id_renvi'];

            // Last of All Type Visit
            // $allTypLastVisit = $this->db->order_by('date_visit', 'DESC')->get_where('tb_visit', ['id_contact' => $id_contact])->row_array();
            $date1allVisit = new DateTime(date("Y-m-d"));
            $date2allVisit = new DateTime($rowStepRenvi['last_visit_step_renvi']);
            $daysAllVisit  = $date2allVisit->diff($date1allVisit)->format('%a');
            $operan = "";
            if ($date1allVisit < $date2allVisit) {
                $operan = "-";
            }
            $daysAllVisit = $operan . $daysAllVisit;

            if ($rowStepRenvi['days_step_renvi'] > 7) {
                // koordinat toko
                // $store_coordinate = explode(",", $rowStepRenvi['maps_url']);

                // $coordinates[] = $store_coordinate[1] . ',' . $store_coordinate[0];

                // $renvis[] = $rowStepRenvi;
                $store_coordinate = explode(",", $rowStepRenvi['maps_url']);

                // Validasi koordinat
                if (count($store_coordinate) !== 2) {
                    continue;
                }

                $storeLat = trim($store_coordinate[0]);
                $storeLong = trim($store_coordinate[1]);

                if (!is_numeric($storeLat) || !is_numeric($storeLong)) {
                    continue;
                }

                // Get id_invoice
                $renvitagihans = mysqli_query($conn, " SELECT * FROM tb_renvis_jatem WHERE id_contact = '$id_contact' AND is_visited = 0 LIMIT 1 ")->fetch_array(MYSQLI_ASSOC);

                $invoiceWaiting = mysqli_query($conn, " SELECT * FROM tb_invoice JOIN tb_surat_jalan ON tb_surat_jalan.id_surat_jalan = tb_invoice.id_surat_jalan WHERE tb_surat_jalan.id_contact = '$id_contact' AND tb_invoice.status_invoice = 'waiting' AND total_invoice > 500 ")->fetch_array(MYSQLI_ASSOC);

                $id_invoice = "0";

                if ($getRenviTagihan) {
                    $id_invoice = $getRenviTagihan['id_invoice'];
                } else {
                    if ($invoiceWaiting) {
                        $id_invoice = $invoiceWaiting['id_invoice'];
                    }
                }

                $rowStepRenvi['id_invoice'] = $id_invoice;

                // Kedua array harus selalu sinkron
                $renvis[] = $rowStepRenvi;
                $coordinates[] = $storeLong . ',' . $storeLat;
            }
        }

        if ($renvis == null) {
            echo json_encode(array("status" => "empty", "results" => []));
        } else {
            // Hit OSRM untuk jarak
            $coordinateString = implode(';', $coordinates);

            $url = 'http://router.project-osrm.org/table/v1/driving/' . $coordinateString . '?sources=0&destinations=' . urlencode(implode(';', range(1, count($renvis)))) . '&annotations=duration,distance';

            $curl = curl_init();

            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,

                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,

                CURLOPT_USERAGENT => 'Mozilla/5.0',

                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                ],
            ]);

            $response = curl_exec($curl);

            $info = curl_getinfo($curl);
            $errorNo = curl_errno($curl);
            $error = curl_error($curl);

            if ($response === false) {
                // curl_close($curl);

                // echo json_encode([
                //     "status" => "error",
                //     "message" => "Failed to connect OSRM"
                // ]);

                // exit;
                echo '<pre>';
                var_dump([
                    'url' => $url,
                    'response' => $response,
                    'curl_errno' => $errorNo,
                    'curl_error' => $error,
                    'http_code' => $info['http_code'] ?? null,
                    'content_type' => $info['content_type'] ?? null,
                    'total_time' => $info['total_time'] ?? null,
                ]);
                echo '</pre>';

                exit;
            }

            curl_close($curl);

            $osrm = json_decode($response, true);

            if (!isset($osrm['code']) || $osrm['code'] !== 'Ok') {

                // echo json_encode([
                //     "status" => "error",
                //     "message" => "OSRM error",
                //     "osrm" => $osrm
                // ]);

                // exit;
                echo '<pre>';
                var_dump([
                    'url' => $url,
                    'response' => $response,
                    'curl_errno' => $errorNo,
                    'curl_error' => $error,
                    'http_code' => $info['http_code'] ?? null,
                    'content_type' => $info['content_type'] ?? null,
                    'total_time' => $info['total_time'] ?? null,
                ]);
                echo '</pre>';

                exit;
            }

            // Assign koordinat dan durasi
            foreach ($renvis as $index => &$renvi) {
                // Hitung estimasi durasi
                // $rawDuration = $osrm['distances'][0][$index] / 35000;
                // $duration = $rawDuration * 60;

                // Karena index 0 adalah source
                // $osrmIndex = $index + 1;

                // $renvi['distance'] = $osrm['distances'][0][$index];
                // $renvi['duration'] = $duration;
                // OSRM distance dalam meter
                $distance = $osrm['distances'][0][$index] ?? null;

                // OSRM duration dalam detik
                $duration = $osrm['durations'][0][$index] ?? null;

                $renvi['distance'] = $distance !== null
                    ? (float) $distance
                    : null;

                // Konversi detik ke menit
                $renvi['duration'] = $duration !== null
                    ? round($duration / 60, 2)
                    : null;
            }

            unset($renvi);

            // Sorting array
            usort($renvis, function ($a, $b) {

                return $a['distance'] <=> $b['distance'];
            });

            echo json_encode(array("status" => "ok", "results" => $renvis));
        }
    }
} else if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_step_renvi = $_POST['id_step_renvi'];

    $save = mysqli_query($conn, " UPDATE tb_step_renvi SET is_active = 1 WHERE id_step_renvi = $id_step_renvi ");

    if ($save) {
        $response = ["response" => 200, "status" => "ok", "message" => "Berhasil pilih renvi!"];
        echo json_encode($response);
    } else {
        $response = ["response" => 200, "status" => "failed", "message" => "Gagal pilih renvi! " . mysqli_error($conn), "detail" => mysqli_error($conn)];
        echo json_encode($response);
    }
}

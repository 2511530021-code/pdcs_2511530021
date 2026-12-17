<?php

require_once    "../config.php";
require_once    "../helpers/response.php";

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        
        // ini untuk get by id (mahasiswa.php?id=<id>)
        if(isset($_GET['id'])) {
            // pertahanan pertama, validasi id = integer
            $id = (int) ($_GET['id'] ?? 0);
            
            // pertahanan kedua, prepre statment
            $q = "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan FROM mahasiswa m LEFT JOIN jurusan j on m.jurusan_id = j.id WHERE m.id =?";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);

            $r = mysqli_stmt_get_result($stmt);
            if (!$r) {
                sendResponse(false,"query gagal: " . mysqli_error($koneksi), null, 500);
            }
        
            $data = mysqli_fetch_assoc($r);
            if(!$data) {
                sendResponse(false, "data tidak ditemukan", null, 404);
            }
                sendResponse(true, "berhasil", $data, 200);
        }
    

        //ini untuk get search (mahasiswa.php?search=<key>)
        if(isset($_GET['search'])) {
            $search = '%' . $_GET['search'] . '%';
            $q = "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan FROM mahasiswa m LEFT JOIN jurusan j on m.jurusan_id = j.id where m.nama LIKE ? OR m.nim LIKE ? ORDER BY m.id DESC";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, 'ss', $search, $search);
            mysqli_stmt_execute($stmt);
            $r = mysqli_stmt_get_result($stmt);
            if (!$r) {
                sendResponse(false,"query gagal: " . mysqli_error($koneksi), null, 500);
            } 
        
            $data = [];
            while ($row = mysqli_fetch_assoc($r)) {
            $data[] = $row;
        };
        
         sendResponse(true, "berhasil", $data, 200);       
     }

        // get All
        // api/mahasiswa.php
        $q = "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan FROM mahasiswa m LEFT JOIN jurusan j on m.jurusan_id = j.id ORDER BY m.id DESC";

        $r = mysqli_query($koneksi, $q);
        if (!$r) {
        sendResponse(false,"query gagal: " . mysqli_error($koneksi), null, 500);
        }
        $data = [];
        while ($row = mysqli_fetch_assoc($r)) 
        $data[] = $row;

         sendResponse(true, "berhasil", $data, 200);
        
        break;

    case 'POST':
       // ambil input
       $input = json_decode(file_get_contents("php://input"), true);
       // validasi input
        if (!$input || !isset($input['nama']) || !isset($input['nim']) || !isset($input['jurusan_id'])) {
            sendResponse(false, "field nama, nim, jurusan_id tidak boleh kosong", null, 400);
         }

        $nama = $input['nama'];
        $nim = $input['nim'];
        $jurusan_id = (int) $input['jurusan_id'];
       
        // cek jurusan
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $jurusan_id);
        mysqli_stmt_execute($stmt);
        $s_jurusan = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($s_jurusan) == 0) {
            sendResponse(false, "jurusan id tidak ditemukan", null, 404);
        }

       // cek nim
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE nim = ?");
        mysqli_stmt_bind_param($stmt, "s", $nim);
        mysqli_stmt_execute($stmt);
        $s_nim = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($s_nim) > 0) {
            sendResponse(false, "nim sudah terdaftar", null, 409);
        }

       //simpan
        $q = "INSERT INTO mahasiswa (nama, nim, jurusan_id, created_at) VALUES (?, ?, ?, CURDATE())";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "ssi", $nama, $nim, $jurusan_id);

        //jika berhasil
        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil disimpan", ['id' => mysqli_insert_id($koneksi)], 201);
        } else {
            sendResponse(false, "query gagal:". mysqli_error($koneksi), null, 500);
        }
        break;
    
    case 'PUT':
        // cek id
        if(!isset($_GET['id'])) {
            sendResponse(false, "id  wajib di isi di url", null, 400); 
        }

        //validasi input
        //ambil input
        $input = json_decode (file_get_contents("php://input"), true);
        //validasi input
        if(!$input || !isset($input['nama']) || !isset($input['nim']) || !isset($input['jurusan_id'])) {
            sendResponse(false, "field nama, nim, jurusan_id tidak boleh kosong", null, 400);
        }

        $id = (int) $_GET['id'];
        $nama = $input['nama'];
        $nim = $input['nim'];
        $jurusan_id = (int) $input['jurusan_id'];

        //cek nim by id
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "data tidak ditemukan", null, 404);
        }

        //cek jurusan
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $jurusan_id);
        mysqli_stmt_execute($stmt);
        $s_jurusan = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($s_jurusan) == 0) {
            sendResponse(false, "jurusan id tidak ditemukan", null, 404);
        }

        //cek nim no unique kecuali id yang akan di ubah
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE nim = ? AND id = ?");
        mysqli_stmt_bind_param($stmt, "si", $nim, $id);
        mysqli_stmt_execute($stmt);
        $s_nim = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($s_nim) > 0) {
            sendResponse(false, "nim sudah terdaftar", null, 409);
        }
        //update
        $q = "UPDATE mahasiswa SET nama = ?, nim = ?, jurusan_id = ? WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "ssii", $nama, $nim, $jurusan_id, $id);
        
        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil di perbaharui", ['id' => $id], 200);
        } else {
            sendResponse(false, "query gagal:". mysqli_error($koneksi), null, 500);
        }

        break;
    case 'DELETE':
        //cek id
        if(!isset($_GET['id'])) {
            sendResponse(false, "id  wajib di isi di url", null, 400); 
        }
        // cek apakah mahasiswa ada dengan id tersebut
        $id = (int) $_GET['id'] ?? 0;

        //cek nim by id
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "data tidak ditemukan", null, 404);
        }

        // hapus
        $q = "DELETE FROM mahasiswa WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt)){
            sendResponse(true, "data berhasil di hapus", ['id' => $id], 200);
        } else {
            sendResponse(false, "query gagal:". mysqli_error($koneksi), null, 500);
        }

        break;
    default:
        sendResponse(false, "metode not allowed", null, 405);
<<<<<<< HEAD
}
=======
}
>>>>>>> e822136b420585a386e4dd3678a23c7cb18d0546

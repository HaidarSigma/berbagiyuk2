<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=berbagiyuk', 'root', '');
$q = $pdo->query("SELECT l.id, l.permintaan_id, l.status, l.ditugaskan_ke, t.petugas_id, t.status AS tugas_status FROM laporan_masalah l LEFT JOIN tugas t ON t.permintaan_id = l.permintaan_id ORDER BY l.id DESC LIMIT 10");
foreach ($q as $r) echo implode('|', [$r['id'], $r['permintaan_id'], $r['status'], $r['ditugaskan_ke'] ?? 'null', $r['petugas_id'] ?? 'null', $r['tugas_status'] ?? 'null']), "\n";

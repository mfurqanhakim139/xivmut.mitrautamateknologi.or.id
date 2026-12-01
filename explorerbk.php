<?php
// Memuat konfigurasi database dan variabel sistem
require_once 'config.php';

// ==========================================================================================
// FITUR DOWNLOAD SEMUA (ZIP ARCHIVE)
// ==========================================================================================
if (isset($_GET['download_zip']) && !empty($_GET['download_zip'])) {
    $folder_to_zip = trim($_GET['download_zip']);
    $target_dir = DOWNLOAD_DIR . DIRECTORY_SEPARATOR . $folder_to_zip;
    
    if (is_dir($target_dir)) {
        $clean_zip_name = 'ArXiv_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $folder_to_zip) . '.zip';
        $zip_file_path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $clean_zip_name;
        
        $zip = new ZipArchive();
        if ($zip->open($zip_file_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            $files = glob($target_dir . '/*.pdf');
            foreach ($files as $file) {
                $zip->addFile($file, basename($file));
            }
            $zip->close();
            
            if (file_exists($zip_file_path)) {
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $clean_zip_name . '"');
                header('Content-Length: ' . filesize($zip_file_path));
                header('Pragma: no-cache');
                header('Expires: 0');
                readfile($zip_file_path);
                unlink($zip_file_path);
                exit;
            }
        }
    }
}

// ==========================================================================================
// FITUR EXPORT TO RIS (MENDELEY / ZOTERO)
// ==========================================================================================
if (isset($_GET['export_ris']) && !empty($_GET['export_ris'])) {
    $folder_to_ris = trim($_GET['export_ris']);
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM jurnal_downloads WHERE folder_tujuan = ? ORDER BY id DESC");
        $stmt->execute([$folder_to_ris]);
        $jurnals_ris = $stmt->fetchAll();
        
        if (!empty($jurnals_ris)) {
            $ris_content = "";
            
            foreach ($jurnals_ris as $j) {
                $ris_content .= "TY  - JOUR\r\n"; // Tipe: Journal
                $ris_content .= "TI  - " . htmlspecialchars_decode($j['judul']) . "\r\n";
                
                // Memisahkan nama penulis (dipisahkan koma) agar Zotero/Mendeley membacanya sebagai penulis berbeda
                $authors = explode(',', $j['penulis']);
                foreach ($authors as $author) {
                    $ris_content .= "AU  - " . trim($author) . "\r\n";
                }
                
                if (!empty($j['kata_kunci'])) {
                    $ris_content .= "KW  - " . htmlspecialchars_decode($j['kata_kunci']) . "\r\n";
                }
                if (!empty($j['url_pdf']) && $j['url_pdf'] !== '#') {
                    $ris_content .= "UR  - " . $j['url_pdf'] . "\r\n";
                }
                
                // Mengambil tahun unduh sebagai perkiraan tahun jika diperlukan
                $year = date('Y', strtotime($j['created_at']));
                $ris_content .= "PY  - " . $year . "\r\n";
                
                $ris_content .= "ER  - \r\n\r\n"; // Penutup Record
            }
            
            $clean_ris_name = 'Citation_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $folder_to_ris) . '.ris';
            
            // Header agar browser membaca output ini sebagai file RIS yang didownload
            header('Content-Type: application/x-research-info-systems');
            header('Content-Disposition: attachment; filename="' . $clean_ris_name . '"');
            header('Content-Length: ' . strlen($ris_content));
            header('Pragma: no-cache');
            header('Expires: 0');
            
            echo $ris_content;
            exit;
        }
    } catch (Exception $e) {}
}
// ==========================================================================================

// 1. Mengambil daftar folder dari Database
$folders = [];
try {
    $stmt = $pdo->query("SELECT DISTINCT folder_tujuan FROM jurnal_downloads ORDER BY folder_tujuan ASC");
    $folders = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {}

// Fallback: Jika DB belum berisi data
if (empty($folders) && is_dir(DOWNLOAD_DIR)) {
    $fs_folders = array_filter(glob(DOWNLOAD_DIR . '/*'), 'is_dir');
    foreach ($fs_folders as $f) {
        $folders[] = basename($f);
    }
}

// 2. Menentukan folder yang sedang aktif dibuka
$active_folder = isset($_GET['folder']) ? trim($_GET['folder']) : '';

// 3. Mengambil daftar jurnal di dalam folder yang dipilih
$jurnals = [];
if ($active_folder) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM jurnal_downloads WHERE folder_tujuan = ? ORDER BY id DESC");
        $stmt->execute([$active_folder]);
        $jurnals = $stmt->fetchAll();
    } catch (Exception $e) {}

    // Fallback: Jika di DB tidak ada record
    if (empty($jurnals)) {
        $target_dir = DOWNLOAD_DIR . DIRECTORY_SEPARATOR . $active_folder;
        if (is_dir($target_dir)) {
            $files = glob($target_dir . '/*.pdf');
            foreach ($files as $file) {
                $fname = basename($file);
                $jurnals[] = [
                    'id' => 0,
                    'judul' => $fname,
                    'penulis' => 'Metadata tidak tersedia',
                    'kata_kunci' => '-',
                    'file_path' => 'downloads/' . rawurlencode($active_folder) . '/' . rawurlencode($fname),
                    'url_pdf' => '#',
                    'created_at' => date("Y-m-d H:i:s", filemtime($file))
                ];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ArXiv File Explorer</title>
    <style>
        :root { 
            --primary: #4f46e5; 
            --primary-hover: #4338ca;
            --surface: #ffffff; 
            --background: #f3f4f6; 
            --text-main: #1f2937; 
            --text-muted: #6b7280;
            --border: #e5e7eb; 
            --success: #10b981;
            --success-hover: #059669;
            --warning: #f59e0b;
            --warning-hover: #d97706;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { background-color: var(--background); color: var(--text-main); display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        
        .main-layout { display: flex; flex: 1; overflow: hidden; }
        
        .sidebar { width: 320px; background: var(--surface); border-right: 1px solid var(--border); overflow-y: auto; padding: 1.5rem; }
        .sidebar h3 { font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 1rem; font-weight: 700; }
        .folder-link { display: flex; align-items: center; justify-content: space-between; padding: 0.85rem 1rem; text-decoration: none; color: var(--text-main); border-radius: 8px; margin-bottom: 0.5rem; font-weight: 500; transition: all 0.2s; border: 1px solid transparent; }
        .folder-link:hover { background: #f9fafb; border-color: var(--border); }
        .folder-link.active { background: #eef2ff; color: var(--primary); border-color: #c7d2fe; font-weight: 700; }

        .content { flex: 1; padding: 2rem; overflow-y: auto; }
        .content-header { margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; background: var(--surface); padding: 1.5rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid var(--border); }
        .content-header h2 { font-size: 1.5rem; font-weight: 800; margin-bottom: 0.25rem; }
        .content-header p { color: var(--text-muted); margin: 0; }

        .header-actions { display: flex; gap: 0.75rem; flex-wrap: wrap; justify-content: flex-end;}
        .btn-action { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.25rem; font-size: 0.95rem; font-weight: 600; text-decoration: none; border-radius: 8px; transition: background 0.2s; color: white; border: none; cursor: pointer; }
        .btn-zip { background: var(--success); }
        .btn-zip:hover { background: var(--success-hover); }
        .btn-ris { background: var(--warning); }
        .btn-ris:hover { background: var(--warning-hover); }

        .jurnal-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1.5rem; }
        .jurnal-card { background: var(--surface); border-radius: 12px; border: 1px solid var(--border); padding: 1.5rem; display: flex; flex-direction: column; box-shadow: 0 1px 3px rgba(0,0,0,0.05); transition: transform 0.2s, box-shadow 0.2s; }
        .jurnal-card:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
        
        .badge-keyword { align-self: flex-start; background: #e0e7ff; color: #3730a3; font-size: 0.75rem; font-weight: 600; padding: 0.25rem 0.6rem; border-radius: 6px; margin-bottom: 0.75rem; }
        .jurnal-title { font-size: 1rem; font-weight: 700; line-height: 1.4; margin-bottom: 0.5rem; color: var(--text-main); }
        .jurnal-author { font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem; flex-grow: 1; }
        
        .card-actions { display: flex; gap: 0.5rem; margin-top: auto; border-top: 1px solid var(--border); padding-top: 1rem; }
        .btn { flex: 1; text-align: center; padding: 0.6rem; border-radius: 6px; font-size: 0.85rem; font-weight: 600; text-decoration: none; transition: background 0.2s; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-hover); }
        .btn-secondary { background: #f3f4f6; color: var(--text-main); }
        .btn-secondary:hover { background: #e5e7eb; }
        
        .empty-state { text-align: center; padding: 4rem 2rem; color: var(--text-muted); }
        .empty-state h3 { font-size: 1.25rem; color: var(--text-main); margin-bottom: 0.5rem; }
    </style>
</head>
<body>

<!-- Memuat Menu Navigasi Global -->
<?php include 'nav.php'; ?>

<div class="main-layout">
    <!-- Sidebar Kategori Folder -->
    <aside class="sidebar">
        <h3>Daftar Kategori / Folder</h3>
        <?php if (empty($folders)): ?>
            <p style="font-size: 0.9rem; color: var(--text-muted);">Belum ada folder diunduh.</p>
        <?php else: ?>
            <?php foreach ($folders as $f): ?>
                <a href="?folder=<?php echo urlencode($f); ?>" 
                   class="folder-link <?php echo ($active_folder === $f) ? 'active' : ''; ?>">
                    <span>📁 <?php echo htmlspecialchars($f); ?></span>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </aside>

    <!-- Area Konten Berkas PDF -->
    <main class="content">
        <?php if (!$active_folder): ?>
            <div class="empty-state">
                <h3>Pilih Folder di Sidebar 👈</h3>
                <p>Pilih salah satu folder kategori di sebelah kiri untuk menampilkan daftar berkas PDF dan metadata jurnal.</p>
            </div>
        <?php elseif (empty($jurnals)): ?>
            <div class="empty-state">
                <h3>Folder Kosong 📭</h3>
                <p>Tidak ada berkas PDF atau catatan data yang ditemukan di folder <strong><?php echo htmlspecialchars($active_folder); ?></strong>.</p>
            </div>
        <?php else: ?>
            <div class="content-header">
                <div>
                    <h2>Folder: <?php echo htmlspecialchars($active_folder); ?></h2>
                    <p>Menampilkan <?php echo count($jurnals); ?> jurnal yang tersimpan.</p>
                </div>
                
                <!-- TOMBOL EKSPOR & UNDUH -->
                <div class="header-actions">
                    <a href="?export_ris=<?php echo urlencode($active_folder); ?>&folder=<?php echo urlencode($active_folder); ?>" class="btn-action btn-ris">
                        📑 Export to RIS
                    </a>
                    <a href="?download_zip=<?php echo urlencode($active_folder); ?>&folder=<?php echo urlencode($active_folder); ?>" class="btn-action btn-zip">
                        📦 Download ZIP
                    </a>
                </div>
            </div>

            <div class="jurnal-grid">
                <?php foreach ($jurnals as $j): ?>
                    <div class="jurnal-card">
                        <?php if (!empty($j['kata_kunci'])): ?>
                            <span class="badge-keyword">🔍 <?php echo htmlspecialchars($j['kata_kunci']); ?></span>
                        <?php endif; ?>

                        <div class="jurnal-title"><?php echo htmlspecialchars($j['judul']); ?></div>
                        <div class="jurnal-author">✍️ <?php echo htmlspecialchars($j['penulis']); ?></div>

                        <div class="card-actions">
                            <a href="<?php echo htmlspecialchars($j['file_path']); ?>" target="_blank" class="btn btn-primary">
                                📄 Buka PDF
                            </a>
                            <?php if (!empty($j['url_pdf']) && $j['url_pdf'] !== '#'): ?>
                                <a href="<?php echo htmlspecialchars($j['url_pdf']); ?>" target="_blank" class="btn btn-secondary">
                                    🔗 Link ArXiv
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

</body>
</html>
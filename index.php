<?php
// Memuat konfigurasi database dan variabel sistem
require_once 'config.php';

$message = "";
$message_type = "";
$output_log = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'download') {
    
    // Mengamankan input dari karakter berbahaya sebelum dikirim ke terminal OS
    $keyword = escapeshellarg($_POST['keyword']);
    $limit = (int)$_POST['limit'];
    
    // Membersihkan nama folder (hanya izinkan huruf, angka, spasi, dan strip)
    $folder_name = preg_replace('/[^a-zA-Z0-9_\- ]/', '', $_POST['folder_name']);
    $safe_folder = escapeshellarg($folder_name);
    
    // Path menuju skrip Python Anda
    $python_script = "/home/mitra432/public_html/unduhpdf/run.py";
    
    // Eksekusi Python (2>&1 digunakan agar error dari OS juga tertangkap oleh PHP)
    $command = "python3 {$python_script} {$keyword} {$limit} {$safe_folder} 2>&1";
    $output_log = shell_exec($command);
    
    if ($output_log) {
        $message = "Perintah berhasil dikirim ke mesin Python. Silakan periksa log hasil di bawah.";
        $message_type = "success";
    } else {
        $message = "Gagal mengeksekusi Python. Pastikan fungsi shell_exec() aktif di server hosting Anda.";
        $message_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ArXiv Downloader - Python Engine</title>
    <style>
        :root { 
            --primary: #4f46e5; 
            --primary-hover: #4338ca;
            --surface: #ffffff; 
            --background: #f3f4f6; 
            --text-main: #1f2937; 
            --text-muted: #6b7280;
            --border: #e5e7eb; 
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { background-color: var(--background); color: var(--text-main); line-height: 1.6; padding-bottom: 50px; }
        
        .container { max-width: 900px; margin: 0 auto; padding: 0 20px; }
        
        .page-header { text-align: center; padding: 2.5rem 1rem 1.5rem; }
        .page-header h2 { color: var(--text-main); font-weight: 800; font-size: 2rem; margin-bottom: 0.5rem;}
        .page-header p { color: var(--text-muted); font-size: 1.1rem; }
        
        .card { background: var(--surface); border-radius: 12px; padding: 2rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); margin-bottom: 2rem; }
        
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 0.5rem; font-size: 0.95rem; }
        .form-group input { width: 100%; padding: 0.85rem; border: 1px solid var(--border); border-radius: 8px; font-size: 1rem; background: #f9fafb; transition: all 0.2s; }
        .form-group input:focus { outline: none; border-color: var(--primary); background: #fff; box-shadow: 0 0 0 3px rgba(79,70,229,0.1); }
        
        .btn-submit { width: 100%; background: var(--primary); color: white; border: none; padding: 1rem; font-size: 1.1rem; font-weight: 600; border-radius: 8px; cursor: pointer; transition: background 0.2s; }
        .btn-submit:hover { background: var(--primary-hover); }
        
        .alert { padding: 1rem 1.5rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: 500; border-left: 4px solid transparent; }
        .alert-success { background: #dcfce7; color: #166534; border-color: #16a34a; }
        .alert-error { background: #fee2e2; color: #991b1b; border-color: #dc2626; }
        
        .log-header { font-size: 1.25rem; font-weight: 700; margin-bottom: 1rem; }
        .terminal-log { background: #1e1e1e; color: #a3be8c; padding: 1.5rem; border-radius: 8px; font-family: 'Courier New', Courier, monospace; white-space: pre-wrap; max-height: 400px; overflow-y: auto; font-size: 0.9rem; line-height: 1.5; box-shadow: inset 0 2px 4px rgba(0,0,0,0.5); }
    </style>
</head>
<body>

<!-- Memuat Menu Navigasi -->
<?php include 'nav.php'; ?>

<div class="page-header">
    <h2>Mesin Unduh ArXiv</h2>
    <p>Otomatisasi pencarian jurnal via Python Engine di latar belakang.</p>
</div>

<div class="container">
    <div class="card">
        <?php if($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" onsubmit="document.getElementById('submitBtn').innerHTML = 'Mengeksekusi Python...';">
            <input type="hidden" name="action" value="download">
            
            <div class="form-group">
                <label for="keyword">Kata Kunci Pencarian (Topik Jurnal)</label>
                <input type="text" id="keyword" name="keyword" value="<?php echo isset($_POST['keyword']) ? htmlspecialchars($_POST['keyword']) : 'Internal Quality Assurance System'; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="folder_name">Nama Folder Tujuan (Dibuat otomatis di dalam explorer)</label>
                <input type="text" id="folder_name" name="folder_name" value="<?php echo isset($_POST['folder_name']) ? htmlspecialchars($_POST['folder_name']) : 'SPMI_Docs'; ?>" required>
            </div>

            <div class="form-group">
                <label for="limit">Jumlah Maksimal Jurnal yang Diunduh</label>
                <input type="number" id="limit" name="limit" value="<?php echo isset($_POST['limit']) ? (int)$_POST['limit'] : '5'; ?>" min="1" max="100">
            </div>

            <button type="submit" class="btn-submit" id="submitBtn">Jalankan Mesin Python</button>
        </form>
    </div>

    <?php if($output_log): ?>
        <h3 class="log-header">Terminal Output</h3>
        <div class="terminal-log"><?php echo htmlspecialchars($output_log); ?></div>
    <?php endif; ?>
</div>

</body>
</html>
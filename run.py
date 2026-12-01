import arxiv
import os
import requests
import time
import sys
import mysql.connector

# Konfigurasi Database MySQL (Sesuai config.php)
DB_CONFIG = {
    'host': 'localhost',
    'user': 'mitra432_root',
    'password': '20061996Lk#',
    'database': 'mitra432_arxiv'
}

def simpan_ke_database(judul, penulis, kata_kunci, folder_tujuan, url_pdf, file_path):
    """Fungsi untuk menyimpan metadata jurnal ke tabel jurnal_downloads"""
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()
        
        query = """
        INSERT INTO jurnal_downloads (judul, penulis, kata_kunci, folder_tujuan, url_pdf, file_path)
        VALUES (%s, %s, %s, %s, %s, %s)
        """
        cursor.execute(query, (judul, penulis, kata_kunci, folder_tujuan, url_pdf, file_path))
        conn.commit()
        
        cursor.close()
        conn.close()
    except Exception as db_err:
        print(f"    [DB ERROR] Gagal menyimpan ke database: {db_err}")

def unduh_jurnal_otomatis(kata_kunci, jumlah_jurnal, folder_tujuan):
    # Path absolut direktori penyimpanan di cPanel
    base_dir = "/home/mitra432/xivmut.mitrautamateknologi.or.id/downloads"
    full_path = os.path.join(base_dir, folder_tujuan)
    
    # Membuat folder tujuan jika belum ada
    if not os.path.exists(full_path):
        os.makedirs(full_path, exist_ok=True)
        
    print(f"Mencari {jumlah_jurnal} paper untuk topik: '{kata_kunci}'...")
    print(f"Folder Tujuan: {full_path}\n")

    # Client ArXiv
    client = arxiv.Client()
    search = arxiv.Search(
        query=kata_kunci,
        max_results=jumlah_jurnal,
        sort_by=arxiv.SortCriterion.Relevance
    )

    # Header User-Agent untuk mencegah blokir 403 Forbidden
    headers = {
        'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'
    }

    count = 0
    for hasil in client.results(search):
        count += 1
        judul_asli = hasil.title
        penulis_list = ", ".join([a.name for a in hasil.authors])
        
        # Membersihkan karakter terlarang untuk nama file
        clean_title = judul_asli.replace('/', '-').replace(':', '').replace('\\', '').replace('?', '')
        url_pdf = hasil.pdf_url
        
        file_name = f"{clean_title[:60]}.pdf"
        file_path_abs = os.path.join(full_path, file_name)
        file_path_rel = f"downloads/{folder_tujuan}/{file_name}"
        
        print(f"[{count}] Menemukan: {judul_asli[:60]}...")
        
        try:
            response = requests.get(url_pdf, stream=True, headers=headers)
            if response.status_code == 200:
                with open(file_path_abs, 'wb') as f:
                    f.write(response.content)
                
                # Simpan metadata ke MySQL
                simpan_ke_database(judul_asli, penulis_list, kata_kunci, folder_tujuan, url_pdf, file_path_rel)
                print(f"    [SUCCESS] Tersimpan di Server & Database.")
            else:
                print(f"    [FAILED] Status HTTP Code: {response.status_code}")
                
            time.sleep(1) # Jeda 1 detik agar tidak dianggap serangan DDoS
            
        except Exception as e:
            print(f"    [ERROR] Terjadi kesalahan: {e}")

    print("\n[FINISHED] Seluruh proses pengunduhan selesai.")

if __name__ == "__main__":
    # Jika dipanggil dari PHP via terminal (Menerima parameter input)
    if len(sys.argv) > 3:
        keyword_input = sys.argv[1]
        jumlah_input = int(sys.argv[2])
        folder_input = sys.argv[3]
        
        unduh_jurnal_otomatis(keyword_input, jumlah_input, folder_input)
    else:
        # Nilai default jika dijalankan secara manual via Terminal/SSH untuk pengujian
        keyword = "basic agrarian law indonesia"
        jumlah_yang_diinginkan = 50
        folder_simpan = "agrarian"
        
        unduh_jurnal_otomatis(keyword, jumlah_yang_diinginkan, folder_simpan)
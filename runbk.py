import arxiv
import os
import requests

def unduh_jurnal_otomatis(kata_kunci, jumlah_jurnal, folder_tujuan):
    # Membuat folder jika belum ada
    if not os.path.exists(folder_tujuan):
        os.makedirs(folder_tujuan)
        
    print(f"Mencari {jumlah_jurnal} paper untuk: '{kata_kunci}'...")

    # Membangun query pencarian
    client = arxiv.Client()
    search = arxiv.Search(
        query=kata_kunci,
        max_results=jumlah_jurnal,
        sort_by=arxiv.SortCriterion.Relevance
    )

    # Memproses setiap hasil pencarian
    for hasil in client.results(search):
        judul = hasil.title.replace('/', '-').replace(':', '') # Membersihkan nama file
        url_pdf = hasil.pdf_url
        
        print(f"\nMenemukan: {judul}")
        print(f"URL: {url_pdf}")
        
        # Proses pengunduhan
        file_path = os.path.join(folder_tujuan, f"{judul[:50]}.pdf")
        
        try:
            response = requests.get(url_pdf, stream=True)
            if response.status_code == 200:
                with open(file_path, 'wb') as f:
                    f.write(response.content)
                print(f"[SUCCESS] Tersimpan: {file_path}")
            else:
                print(f"[FAILED] Gagal mengunduh status code: {response.status_code}")
        except Exception as e:
            print(f"[ERROR] Terjadi kesalahan: {e}")

if __name__ == "__main__":
    # Contoh penggunaan: Mencari paper terkait teori komputasi
    keyword = "Internal Quality Assurance System"
    jumlah_yang_diinginkan = 50
    folder_simpan = "Internal Quality Assurance System"
    
    unduh_jurnal_otomatis(keyword, jumlah_yang_diinginkan, folder_simpan)
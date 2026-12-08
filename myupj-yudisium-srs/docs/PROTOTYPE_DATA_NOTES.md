# Catatan Dataset Prototype

Paket final memakai data sintetis agar ZIP source tidak mendistribusikan identitas dan catatan akademik mahasiswa dari file sumber sebelumnya.

- `database/seeders/data/demo_students.json`: 63 identitas demo, terdiri dari 10 contoh untuk masing-masing enam program Sarjana dan 3 contoh Profesi Arsitek.
- `database/seeders/data/demo_krs_status.json`: 63 status KRS simulasi yang dipasangkan melalui NIM demo.
- Lima akun cohort dipilih sebagai contoh eligible Sarjana: satu masing-masing dari ARS, DKV, INF, SIF, dan TSP. Data KOTA, MKU, wajib/pilihan, status KRS, dan checklist pada profil tersebut adalah fixture demo, bukan transkrip resmi.
- `DEMO-SIF-001` disediakan oleh seeder mahasiswa Sistem Informasi tambahan yang bersifat opsional. ID ini sengaja tidak digunakan oleh cohort sintetis utama.
- Nama, NIM, gender, tanggal lahir, pembimbing, IPK, SKS, dan status pada fixture tidak mewakili orang atau catatan akademik sungguhan.

Jangan gunakan dataset, password demo, atau hasil simulasi sebagai bukti kelayakan resmi. Saat UAT, gunakan dataset yang telah disetujui pemilik proses dan periksa silang ke sumber kampus secara manual.

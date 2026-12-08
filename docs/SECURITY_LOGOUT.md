# Keamanan Logout dan Navigasi Kembali

## Implementasi

1. `LoginController::logout()` memanggil `Auth::guard('web')->logout()`, menginvalidasi session, dan membuat ulang token CSRF.
2. Middleware `PreventBackHistory` dipasang di group `web` sehingga respons halaman dinamis tidak disimpan browser (`Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0`, `Pragma: no-cache`, dan `Expires` lampau).
3. `public/js/private-navigation.js` memaksa request ulang ketika halaman dipulihkan melalui navigasi Back/Forward (BFCache/history traversal).
4. Route privat tetap dilindungi middleware `auth` di `routes/web.php`. Jika session sudah berakhir, request ulang ke route privat diarahkan ke login oleh Laravel.

## Skenario verifikasi manual

1. Login memakai akun demo.
2. Buka dashboard dan satu halaman yang menampilkan data pribadi.
3. Klik Keluar.
4. Pastikan browser diarahkan ke `/login`.
5. Tekan tombol Back browser.
6. Halaman privat tidak boleh menampilkan data lama; browser harus melakukan request ulang dan Laravel mengarahkan pengguna kembali ke `/login`.
7. Coba ketik URL privat langsung, misalnya `/dashboard` atau `/admin/pengguna`; tanpa session aktif, aplikasi harus mengarahkan ke login.
8. Login kembali dan pastikan halaman dapat diakses sesuai role.

## Catatan

Pencegahan ini mengandalkan kombinasi invalidasi session di server, middleware autentikasi, header no-store, dan pemuatan ulang saat halaman dipulihkan dari history. Jangan mengandalkan JavaScript atau menyembunyikan tombol Back saja sebagai kontrol keamanan.

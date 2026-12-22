# Pengujian browser dengan Laravel Dusk

## Persiapan (sekali saja)

1. `composer install` lalu `npm install && npm run build`
2. Buat database kosong bernama `aksesibel_dusk`.
3. `cp .env.dusk.example .env.dusk.local`, sesuaikan akses database, lalu `php artisan key:generate --env=dusk.local`
4. `php artisan storage:link`
5. `php artisan dusk:chrome-driver --detect`

## Menjalankan

Terminal 1 (biarkan menyala):

    php artisan serve --port=8766

Terminal 2:

    php artisan dusk

Database `aksesibel_dusk` dikosongkan pada setiap tes. Tes menolak berjalan bila nama database tidak berakhiran `_dusk`.

## Cakupan

| Berkas | PBI |
| --- | --- |
| AuthTest | pendaftaran, masuk/keluar, hak akses per peran |
| AdminFacilityTest | 01, 02 |
| PublicFacilityTest | 03 |
| AccessibilityTest | 04, 05, 06 |
| ReportTest | 07, 09 |
| SupportingDataTest | 08, 16, 17, 18 |
| VerificationTest | 10, 11, 12 |
| FollowUpTest | 13, 14, 15 |

Setiap PBI diuji pada alur utamanya, bukan semua kemungkinan input.

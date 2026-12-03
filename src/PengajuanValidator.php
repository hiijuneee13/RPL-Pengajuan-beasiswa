<?php
declare(strict_types=1);

namespace App;

/** FR-06: pemeriksaan kelengkapan data & berkas (NFR-SEC-02: PDF/JPG/PNG, maks 2 MB). */
final class PengajuanValidator
{
    public const BERKAS_WAJIB = [
        'transkrip'   => 'Transkrip Nilai',
        'surat_aktif' => 'Surat Keterangan Aktif Kuliah',
    ];
    public const EKSTENSI = ['pdf', 'jpg', 'jpeg', 'png'];
    public const MAKS_BYTES = 2 * 1024 * 1024;

    /** @return string[] daftar pesan kesalahan (kosong = valid) */
    public static function validate(array $input, array $files): array
    {
        $errors = [];

        $ipk = str_replace(',', '.', trim((string) ($input['ipk'] ?? '')));
        if ($ipk === '' || !is_numeric($ipk) || (float) $ipk < 0 || (float) $ipk > 4) {
            $errors[] = 'IPK wajib diisi dengan angka antara 0,00 sampai 4,00.';
        }

        if (mb_strlen(trim((string) ($input['motivasi'] ?? ''))) < 20) {
            $errors[] = 'Motivasi wajib diisi minimal 20 karakter.';
        }

        foreach (self::BERKAS_WAJIB as $key => $label) {
            $file = $files[$key] ?? null;
            $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

            if ($file === null || $error === UPLOAD_ERR_NO_FILE) {
                $errors[] = "Berkas {$label} belum diunggah.";
                continue;
            }
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                $errors[] = "Ukuran berkas {$label} maksimal 2 MB.";
                continue;
            }
            if ($error !== UPLOAD_ERR_OK) {
                $errors[] = "Berkas {$label} gagal diunggah, coba lagi.";
                continue;
            }

            $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, self::EKSTENSI, true)) {
                $errors[] = "Format berkas {$label} harus PDF, JPG, atau PNG.";
            } elseif ((int) $file['size'] > self::MAKS_BYTES) {
                $errors[] = "Ukuran berkas {$label} maksimal 2 MB.";
            }
        }

        return $errors;
    }
}

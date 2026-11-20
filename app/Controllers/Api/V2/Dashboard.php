<?php

namespace App\Controllers\Api\V2;

/**
 * Endpoint dashboard API V2.
 *
 * Mengekspos ringkasan KPI dan grafik dashboard RSUD Ar Rozy yang
 * sebelumnya hanya ada di frontend, sebagai data read-only untuk
 * integrasi. Sumber query: plan/dashboard-queries.md.
 */
class Dashboard extends BaseApiV2Controller
{
    /**
     * GET api/v2/dashboard
     */
    public function index($segment = null)
    {
        $apiKey = $this->requireKey();

        if ($apiKey instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $apiKey;
        }

        return $this->respondSuccess([
            'data' => $this->buildDashboard(),
        ], 'Data dashboard');
    }

    /**
     * @return array<string,mixed>
     */
    private function buildDashboard(): array
    {
        $rawatInap   = $this->rawatInapSaatIni();
        $igd         = $this->igdHariIni();
        $poli        = $this->poliHariIni();
        $operasi     = $this->operasiHariIni();
        $bayiLahir   = $this->bayiLahirHariIni();
        $totalPasien = $this->totalPasien();

        $summary = [
            'rawat_inap_saat_ini'    => $rawatInap,
            'igd_hari_ini'           => $igd,
            'poli_hari_ini'          => $poli,
            'operasi_hari_ini'       => $operasi,
            'bayi_lahir_hari_ini'    => $bayiLahir,
            'total_pasien_terdaftar' => $totalPasien,
        ];

        $chartHarian = $this->chartHarian();
        $chartPoli   = $this->chartPoli();
        $chartTahun  = $this->chartTahun();
        $jenisKelamin = $this->jenisKelamin();
        $penjamin    = $this->penjamin();
        $statusKamar = $this->statusKamar();
        $domisili    = $this->domisili();
        $penyakit    = $this->penyakitBulanIni();
        $tempatTidur = $this->tempatTidur();

        return array_merge($summary, [
            'summary'                 => $summary,
            'summary_kpi'             => $summary,
            'kpi'                     => $summary,
            'rawat_inap'              => $rawatInap,
            'igd'                     => $igd,
            'poli'                    => $poli,
            'operasi'                 => $operasi,
            'bayi_lahir'              => $bayiLahir,
            'total_pasien'            => $totalPasien,

            'chart_harian'            => $chartHarian,
            'chart_harian_14_hari'    => $chartHarian,
            'chart_poli'              => $chartPoli,
            'chart_poli_hari_ini'     => $chartPoli,
            'chart_tahun'             => $chartTahun,
            'chart_tahunan'           => $chartTahun,

            'jenis_kelamin'           => $jenisKelamin,
            'penjamin'                => $penjamin,
            'status_kamar'            => $statusKamar,
            'domisili'                => $domisili,
            'domisili_pasien'         => $domisili,
            'penyakit_bulan_ini'      => $penyakit,
            'penyakit'                => $penyakit,
            'tempat_tidur'            => $tempatTidur,
            'tempat_tidur_per_bangsal' => $tempatTidur,
            'bed'                     => $tempatTidur,
        ]);
    }

    private function rawatInapSaatIni(): int
    {
        $row = $this->db->query("
            SELECT COUNT(*) AS total
            FROM kamar_inap
            WHERE DATE(tgl_masuk) <= CURDATE()
              AND (tgl_keluar IS NULL
                   OR tgl_keluar = '0000-00-00'
                   OR DATE(tgl_keluar) > CURDATE())
        ")->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    private function igdHariIni(): int
    {
        $row = $this->db->query("
            SELECT COUNT(*) AS total
            FROM reg_periksa
            WHERE tgl_registrasi >= CURDATE()
              AND tgl_registrasi < CURDATE() + INTERVAL 1 DAY
              AND kd_poli = 'IGDK'
        ")->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    private function poliHariIni(): int
    {
        $row = $this->db->query("
            SELECT COUNT(*) AS total
            FROM reg_periksa
            WHERE tgl_registrasi >= CURDATE()
              AND tgl_registrasi < CURDATE() + INTERVAL 1 DAY
              AND kd_poli <> 'IGDK'
        ")->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    private function operasiHariIni(): int
    {
        $row = $this->db->query("
            SELECT COUNT(*) AS total
            FROM booking_operasi
            WHERE tanggal = CURDATE()
        ")->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    private function bayiLahirHariIni(): int
    {
        $row = $this->db->query("
            SELECT COUNT(*) AS total
            FROM pasien
            WHERE DATE(tgl_lahir) = CURDATE()
        ")->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    private function totalPasien(): int
    {
        $row = $this->db->query("SELECT COUNT(*) AS total FROM pasien")->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    private function chartHarian(): array
    {
        return $this->db->query("
            SELECT DATE(tgl_registrasi) AS tgl, COUNT(*) AS total
            FROM reg_periksa
            WHERE tgl_registrasi >= CURDATE() - INTERVAL 13 DAY
            GROUP BY DATE(tgl_registrasi)
            ORDER BY DATE(tgl_registrasi)
        ")->getResultArray();
    }

    private function chartPoli(): array
    {
        return $this->db->query("
            SELECT p.nm_poli, COUNT(r.no_rawat) AS total
            FROM poliklinik p
            LEFT JOIN reg_periksa r
              ON p.kd_poli = r.kd_poli
             AND r.tgl_registrasi >= CURDATE()
             AND r.tgl_registrasi < CURDATE() + INTERVAL 1 DAY
            GROUP BY p.nm_poli
        ")->getResultArray();
    }

    private function chartTahun(): array
    {
        return $this->db->query("
            SELECT YEAR(tgl_daftar) AS tahun, COUNT(*) AS total
            FROM pasien
            GROUP BY YEAR(tgl_daftar)
            ORDER BY YEAR(tgl_daftar)
        ")->getResultArray();
    }

    private function jenisKelamin(): array
    {
        $rows = $this->db->query("
            SELECT jk, COUNT(*) AS total
            FROM pasien
            GROUP BY jk
        ")->getResultArray();

        foreach ($rows as &$row) {
            $row['label'] = ($row['jk'] ?? '') === 'L' ? 'Laki-laki' : 'Perempuan';
        }
        unset($row);

        return $rows;
    }

    private function penjamin(): array
    {
        return $this->db->query("
            SELECT rp.kd_pj, pj.png_jawab, COUNT(*) AS cnt
            FROM reg_periksa rp
            JOIN penjab pj ON rp.kd_pj = pj.kd_pj
            GROUP BY rp.kd_pj, pj.png_jawab
            ORDER BY cnt DESC
        ")->getResultArray();
    }

    private function statusKamar(): array
    {
        return $this->db->query("
            SELECT status, COUNT(*) AS cnt
            FROM kamar
            GROUP BY status
            ORDER BY cnt DESC
        ")->getResultArray();
    }

    private function domisili(): array
    {
        return $this->db->query("
            SELECT kabupatenpj, COUNT(*) AS total
            FROM pasien
            GROUP BY kabupatenpj
            ORDER BY total DESC
        ")->getResultArray();
    }

    private function penyakitBulanIni(): array
    {
        return $this->db->query("
            SELECT penyakit.nm_penyakit, COUNT(*) AS cnt
            FROM reg_periksa
            JOIN diagnosa_pasien ON diagnosa_pasien.no_rawat = reg_periksa.no_rawat
            JOIN penyakit ON penyakit.kd_penyakit = diagnosa_pasien.kd_penyakit
            WHERE MONTH(reg_periksa.tgl_registrasi) = MONTH(CURDATE())
              AND YEAR(reg_periksa.tgl_registrasi) = YEAR(CURDATE())
            GROUP BY penyakit.nm_penyakit
            ORDER BY cnt DESC
        ")->getResultArray();
    }

    private function tempatTidur(): array
    {
        $rows = $this->db->query("
            SELECT b.nm_bangsal,
                   COUNT(k.kd_kamar) AS jumlah_bed,
                   SUM(CASE WHEN k.status = 'ISI' THEN 1 ELSE 0 END) AS bed_terisi,
                   SUM(CASE WHEN k.status = 'KOSONG' THEN 1 ELSE 0 END) AS bed_kosong
            FROM bangsal b
            JOIN kamar k ON b.kd_bangsal = k.kd_bangsal
            WHERE b.status = '1'
              AND k.statusdata = '1'
            GROUP BY b.nm_bangsal
        ")->getResultArray();

        foreach ($rows as &$row) {
            $jumlah = (int) ($row['jumlah_bed'] ?? 0);
            $terisi = (int) ($row['bed_terisi'] ?? 0);
            $row['bor'] = $jumlah > 0 ? round($terisi / $jumlah * 100, 2) : 0.0;
        }
        unset($row);

        return $rows;
    }
}

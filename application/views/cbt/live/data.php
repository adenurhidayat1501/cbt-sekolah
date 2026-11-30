<?php
defined('BASEPATH') or exit('No direct script access allowed');
/**
 * View Live Monitor Ujian Siswa & Monitor Sistem
 * SMP Negeri Satu Atap 2 Cipatujah (SADUCI CBT)
 */
?>

<div class="content-wrapper bg-light">
    <!-- Header Content -->
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center mb-2">
                <div class="col-sm-6">
                    <h1 class="font-weight-bold text-dark m-0" style="font-size: 1.6rem;">
                        <i class="fas fa-satellite-dish text-danger mr-2"></i><?= $judul ?>
                    </h1>
                    <small class="text-muted">Pantau aktivitas ujian siswa, progres soal, pengawas, dan resource server secara real-time.</small>
                </div>
                <div class="col-sm-6 text-sm-right mt-2 mt-sm-0">
                    <button type="button" id="btn-run-preflight" class="btn btn-sm btn-success mr-1 mb-1">
                        <i class="fas fa-clipboard-check mr-1"></i>Cek Kesiapan Ujian
                    </button>
                    <button type="button" id="btn-open-audit" class="btn btn-sm btn-outline-dark mr-1 mb-1" data-toggle="collapse" data-target="#card-proctor-audit">
                        <i class="fas fa-history mr-1"></i>Log Pengawas
                    </button>
                    <a href="<?= base_url('cbtfoto') ?>" class="btn btn-sm btn-info mb-1">
                        <i class="fas fa-camera mr-1"></i>Bukti Foto
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <section class="content">
        <div class="container-fluid">

            <!-- ===================================================================
                 WIDGET 1: MONITOR RESOURCE SISTEM & SERVER HEALTH
                 =================================================================== -->
            <div class="card card-outline card-primary my-shadow mb-4">
                <div class="card-header border-0 py-2">
                    <div class="d-flex justify-content-between align-items-center w-100">
                        <h6 class="card-title font-weight-bold m-0 text-primary">
                            <i class="fas fa-microchip mr-2"></i>Status & Kesehatan Server Real-Time
                        </h6>
                        <div class="card-tools d-flex align-items-center">
                            <span class="badge badge-success px-2 py-1 mr-2" id="sys-conn-badge">
                                <span class="pulse-online mr-1"></span> Live Sync
                            </span>
                            <small class="text-muted mr-3" id="sys-server-time"><i class="far fa-clock mr-1"></i>--:--:--</small>
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-1 pb-3">
                    <div class="row">
                        <!-- CPU Load -->
                        <div class="col-6 col-md-3 mb-2">
                            <div class="sys-metric-card p-3 rounded border bg-white h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted font-weight-bold text-xs text-uppercase">CPU Load</span>
                                    <span class="badge badge-info" id="sys-cpu-cores">-- Core</span>
                                </div>
                                <div class="d-flex align-items-baseline mb-2">
                                    <h4 class="font-weight-bold m-0 mr-2 text-dark" id="sys-cpu-val">0%</h4>
                                    <small class="text-muted" id="sys-cpu-avg">avg: 0.00</small>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-info" id="sys-cpu-bar" style="width: 0%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- RAM Usage -->
                        <div class="col-6 col-md-3 mb-2">
                            <div class="sys-metric-card p-3 rounded border bg-white h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted font-weight-bold text-xs text-uppercase">RAM Memory</span>
                                    <span class="badge badge-primary" id="sys-ram-percent">0%</span>
                                </div>
                                <div class="d-flex align-items-baseline mb-2">
                                    <h4 class="font-weight-bold m-0 mr-2 text-dark" id="sys-ram-used">0.0 GB</h4>
                                    <small class="text-muted" id="sys-ram-total">/ 0.0 GB</small>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-primary" id="sys-ram-bar" style="width: 0%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- MariaDB Threads & Live Students -->
                        <div class="col-6 col-md-3 mb-2">
                            <div class="sys-metric-card p-3 rounded border bg-white h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted font-weight-bold text-xs text-uppercase">Siswa Live Online</span>
                                    <span class="badge badge-success" id="sys-db-threads">DB: --</span>
                                </div>
                                <div class="d-flex align-items-baseline mb-2">
                                    <h4 class="font-weight-bold m-0 mr-2 text-success" id="sys-live-students">0</h4>
                                    <small class="text-muted">sedang ujian</small>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-success" style="width: 100%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Storage & Uptime -->
                        <div class="col-6 col-md-3 mb-2">
                            <div class="sys-metric-card p-3 rounded border bg-white h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted font-weight-bold text-xs text-uppercase">Penyimpanan / Disk</span>
                                    <span class="badge badge-warning" id="sys-disk-percent">0%</span>
                                </div>
                                <div class="d-flex align-items-baseline mb-2">
                                    <h4 class="font-weight-bold m-0 mr-2 text-dark" id="sys-disk-free">0 GB</h4>
                                    <small class="text-muted" id="sys-disk-total">free of 0 GB</small>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-warning" id="sys-disk-bar" style="width: 0%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===================================================================
                 WIDGET 1B: KONTROL & MONITORING APLIKASI SADUCI EXAMBRO
                 =================================================================== -->
            <?php
            $ex_set = isset($exambro_setting) ? $exambro_setting : (object)[
                'require_exambro' => 0,
                'custom_exit_code' => '',
                'min_version' => '1.0.0',
                'apk_download_url' => '',
                'alarm_enabled' => 1,
                'snapshot_enabled' => 0,
                'snapshot_interval_min' => 3,
                'wa_alert_enabled' => 1,
                'wa_cpu_threshold' => 85,
            ];
            $active_exit = isset($active_exit_code) ? $active_exit_code : ('SDC' . date('dm'));
            ?>
            <div class="card card-outline card-dark my-shadow mb-4">
                <div class="card-header border-0 py-2">
                    <div class="d-flex justify-content-between align-items-center w-100">
                        <h6 class="card-title font-weight-bold m-0 text-dark">
                            <i class="fas fa-mobile-alt text-info mr-2"></i>Kontrol &amp; Monitoring Aplikasi Saduci Exambro (Android)
                        </h6>
                        <div class="card-tools d-flex align-items-center">
                            <span class="badge <?= !empty($ex_set->require_exambro) ? 'badge-success' : 'badge-secondary' ?> px-2 py-1 mr-2" id="badge-wajib-exambro">
                                <?= !empty($ex_set->require_exambro) ? '🔒 Wajib Exambro: ON' : '🔓 Wajib Exambro: OFF' ?>
                            </span>
                            <span class="badge <?= !empty($ex_set->snapshot_enabled) ? 'badge-primary' : 'badge-light border' ?> px-2 py-1 mr-2" id="badge-snapshot-status">
                                <?= !empty($ex_set->snapshot_enabled) ? '📸 Snapshot: ON' : '📸 Snapshot: OFF' ?>
                            </span>
                            <button type="button" class="btn btn-xs btn-outline-primary mr-2" data-toggle="collapse" data-target="#collapse-exambro-settings">
                                <i class="fas fa-sliders-h mr-1"></i>Atur Kontrol
                            </button>
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-1 pb-3">
                    <div class="row align-items-center">
                        <!-- Kode Keluar Aktif & Darurat -->
                        <div class="col-12 col-lg-5 mb-2 mb-lg-0">
                            <div class="p-3 rounded border bg-light h-100">
                                <div class="text-xs font-weight-bold text-uppercase text-muted mb-2">
                                    <i class="fas fa-key text-danger mr-1"></i>Kode Keluar Pengawas (Buka Kunci HP Siswa)
                                </div>
                                <div class="d-flex flex-wrap align-items-center mb-2">
                                    <span class="text-sm mr-2">Kode Aktif:</span>
                                    <span class="badge badge-danger px-2 py-1 mr-1" style="font-size: 0.95rem;" id="exambro-daily-code"><?= htmlspecialchars($active_exit) ?></span>
                                    <button type="button" class="btn btn-xs btn-outline-danger btn-copy-code mr-2" id="btn-copy-active-exit" data-code="<?= htmlspecialchars($active_exit) ?>" title="Salin Kode Keluar Aktif">
                                        <i class="far fa-copy"></i> Salin
                                    </button>
                                </div>
                                <div class="text-xs text-muted">
                                    PIN Darurat Offline: <code class="font-weight-bold text-dark">992811</code>
                                    &nbsp;|&nbsp; Master: <code class="font-weight-bold text-dark">SADUCI-EMERGENCY-2026</code>
                                </div>
                                <div class="text-xs text-info mt-1">
                                    <i class="fas fa-info-circle mr-1"></i>Menu pengawas di HP: <b>Tap 🔒 5x</b> / <b>Back</b> — atau klik tombol <b>Remote HP</b> di tabel siswa.
                                </div>
                            </div>
                        </div>

                        <!-- Statistik & Filter Cepat Exambro -->
                        <div class="col-12 col-lg-7">
                            <div class="row">
                                <div class="col-6 col-sm-3 mb-2 mb-sm-0">
                                    <div class="p-2 rounded border border-success bg-white text-center h-100">
                                        <span class="text-xs font-weight-bold text-success text-uppercase d-block">Exambro</span>
                                        <h4 class="font-weight-bold text-success m-0" id="stat-exambro-ok">0</h4>
                                        <small class="text-muted">Resmi</small>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3 mb-2 mb-sm-0">
                                    <div class="p-2 rounded border border-info bg-white text-center h-100">
                                        <span class="text-xs font-weight-bold text-info text-uppercase d-block">Belum Pin</span>
                                        <h4 class="font-weight-bold text-info m-0" id="stat-exambro-unpinned">0</h4>
                                        <small class="text-muted">Home bebas</small>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="p-2 rounded border border-warning bg-white text-center h-100">
                                        <span class="text-xs font-weight-bold text-warning text-uppercase d-block">Non-App</span>
                                        <h4 class="font-weight-bold text-warning m-0" id="stat-exambro-warn">0</h4>
                                        <small class="text-muted">Browser lain</small>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="p-2 rounded border border-danger bg-white text-center h-100">
                                        <span class="text-xs font-weight-bold text-danger text-uppercase d-block">Pelanggaran</span>
                                        <h4 class="font-weight-bold text-danger m-0" id="stat-exambro-viol">0</h4>
                                        <small class="text-muted">Pindah layar</small>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-2 d-flex flex-wrap align-items-center justify-content-between">
                                <div class="btn-group btn-group-xs" role="group">
                                    <button type="button" class="btn btn-xs btn-secondary btn-exambro-filter active" data-filter="all">Semua</button>
                                    <button type="button" class="btn btn-xs btn-outline-info btn-exambro-filter" data-filter="unpinned">Belum Pin Home</button>
                                    <button type="button" class="btn btn-xs btn-outline-warning btn-exambro-filter" data-filter="non_exambro">Bukan Exambro</button>
                                    <button type="button" class="btn btn-xs btn-outline-danger btn-exambro-filter" data-filter="violations">Ada Pelanggaran</button>
                                </div>
                                <small class="text-muted mt-1 mt-sm-0">
                                    <i class="fas fa-camera text-primary mr-1"></i>Klik tombol <b>Atur Kontrol</b> untuk ubah kebijakan &amp; kode keluar
                                </small>
                            </div>
                        </div>
                    </div>

                    <!-- Panel Pengaturan Exambro (Collapsible) -->
                    <div class="collapse mt-3 pt-3 border-top" id="collapse-exambro-settings">
                        <form id="form-exambro-setting">
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="chk-require-exambro" name="require_exambro" value="1" <?= !empty($ex_set->require_exambro) ? 'checked' : '' ?>>
                                        <label class="custom-control-label font-weight-bold text-sm" for="chk-require-exambro">Wajib Pakai Exambro</label>
                                    </div>
                                    <small class="text-muted d-block">Blokir Chrome/browser biasa masuk halaman soal.</small>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="chk-alarm-enabled" name="alarm_enabled" value="1" <?= !empty($ex_set->alarm_enabled) ? 'checked' : '' ?>>
                                        <label class="custom-control-label font-weight-bold text-sm" for="chk-alarm-enabled">Alarm Pelanggaran HP</label>
                                    </div>
                                    <small class="text-muted d-block">Bunyikan sirine beep saat siswa keluar layar.</small>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="chk-snapshot-enabled" name="snapshot_enabled" value="1" <?= !empty($ex_set->snapshot_enabled) ? 'checked' : '' ?>>
                                        <label class="custom-control-label font-weight-bold text-sm" for="chk-snapshot-enabled">Auto-Snapshot Kamera Depan</label>
                                    </div>
                                    <small class="text-muted d-block">Foto ringan ~20KB berkala &amp; saat pelanggaran.</small>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="chk-wa-alert" name="wa_alert_enabled" value="1" <?= !empty($ex_set->wa_alert_enabled) ? 'checked' : '' ?>>
                                        <label class="custom-control-label font-weight-bold text-sm" for="chk-wa-alert">Notif WA Pelanggaran &amp; VPS</label>
                                    </div>
                                    <small class="text-muted d-block">Kirim WA otomatis (Fonnte) jika pelanggaran 3x / server padat.</small>
                                </div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-md-3 mb-2">
                                    <label class="text-xs font-weight-bold text-muted mb-1">Kode Keluar Kustom (Opsional)</label>
                                    <input type="text" class="form-control form-control-sm" name="custom_exit_code" id="inp-custom-exit" value="<?= htmlspecialchars($ex_set->custom_exit_code ?? '') ?>" placeholder="Kosong = <?= htmlspecialchars(($ex_set->daily_code_prefix ?? 'SDC') . date('dm')) ?>">
                                </div>
                                <div class="col-md-2 mb-2">
                                    <label class="text-xs font-weight-bold text-muted mb-1">Interval Foto (Menit)</label>
                                    <input type="number" min="1" max="30" class="form-control form-control-sm" name="snapshot_interval_min" value="<?= intval($ex_set->snapshot_interval_min ?? 3) ?>">
                                </div>
                                <div class="col-md-2 mb-2">
                                    <label class="text-xs font-weight-bold text-muted mb-1">Batas WA CPU/RAM (%)</label>
                                    <input type="number" min="50" max="99" class="form-control form-control-sm" name="wa_cpu_threshold" value="<?= intval($ex_set->wa_cpu_threshold ?? 85) ?>">
                                </div>
                                <div class="col-md-2 mb-2">
                                    <label class="text-xs font-weight-bold text-muted mb-1">Versi Min. APK</label>
                                    <input type="text" class="form-control form-control-sm" name="min_version" value="<?= htmlspecialchars($ex_set->min_version ?? '1.0.0') ?>" placeholder="1.0.0">
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="text-xs font-weight-bold text-muted mb-1">Link Unduh APK Terbaru</label>
                                    <input type="url" class="form-control form-control-sm" name="apk_download_url" value="<?= htmlspecialchars($ex_set->apk_download_url ?? '') ?>" placeholder="https://...">
                                </div>
                            </div>
                            <div class="row mt-1 pt-2 border-top">
                                <div class="col-md-3 mb-2">
                                    <label class="text-xs font-weight-bold text-muted mb-1">Kode Master Darurat Offline</label>
                                    <input type="text" class="form-control form-control-sm text-uppercase" name="offline_master_code" value="<?= htmlspecialchars(!empty($ex_set->offline_master_code) ? $ex_set->offline_master_code : 'SADUCI-EMERGENCY-2026') ?>" placeholder="SADUCI-EMERGENCY-2026">
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="text-xs font-weight-bold text-muted mb-1">PIN Cepat Offline</label>
                                    <input type="text" class="form-control form-control-sm" name="offline_quick_pin" value="<?= htmlspecialchars(!empty($ex_set->offline_quick_pin) ? $ex_set->offline_quick_pin : '992811') ?>" placeholder="992811">
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="text-xs font-weight-bold text-muted mb-1">Kode Cadangan Offline</label>
                                    <input type="text" class="form-control form-control-sm text-uppercase" name="offline_secondary_code" value="<?= htmlspecialchars(!empty($ex_set->offline_secondary_code) ? $ex_set->offline_secondary_code : 'PASSOFFLINE99') ?>" placeholder="PASSOFFLINE99">
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="text-xs font-weight-bold text-muted mb-1">Prefix Kode Harian</label>
                                    <input type="text" class="form-control form-control-sm text-uppercase" name="daily_code_prefix" value="<?= htmlspecialchars(!empty($ex_set->daily_code_prefix) ? $ex_set->daily_code_prefix : 'SDC') ?>" placeholder="SDC">
                                </div>
                                <div class="col-12">
                                    <small class="text-info"><i class="fas fa-sync-alt mr-1"></i>Semua kode di atas otomatis tersinkron ke memori offline HP siswa saat terhubung ke server, sehingga tetap bisa dipakai walau HP siswa sedang offline.</small>
                                </div>
                            </div>
                            <div class="text-right mt-2">
                                <button type="submit" class="btn btn-sm btn-primary" id="btn-save-exambro-setting">
                                    <i class="fas fa-save mr-1"></i>Simpan Pengaturan Exambro
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ===================================================================
                 WIDGET 2: FILTER JADWAL HARI INI & PILIH KELAS
                 =================================================================== -->
            <div class="card card-default my-shadow mb-4">
                <div class="card-body p-3">
                    <div class="row align-items-center">
                        <!-- Dropdown Jadwal -->
                        <div class="col-12 col-md-5 mb-2 mb-md-0">
                            <label class="mb-1 font-weight-bold text-xs text-uppercase text-muted">
                                <i class="far fa-calendar-alt mr-1 text-primary"></i>Pilih Jadwal Ujian
                            </label>
                            <select id="select-jadwal" class="form-control select2" style="width: 100%;">
                                <option value="">-- Pilih Jadwal Ujian --</option>
                                <?php if (!empty($today_jadwals)): ?>
                                    <optgroup label="🌟 JADWAL HARI INI (<?= date('d/m/Y') ?>)">
                                        <?php foreach ($today_jadwals as $tj): ?>
                                            <option value="<?= $tj->id_jadwal ?>" data-bank="<?= $tj->bank_kode ?>" data-mapel="<?= $tj->nama_mapel ?>" selected>
                                                [HARI INI] <?= $tj->nama_mapel ?> (<?= $tj->bank_kode ?>) - <?= $tj->kode_jenis ?? 'Ujian' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endif; ?>

                                <?php if (!empty($other_jadwals)): ?>
                                    <optgroup label="📅 SEMUA JADWAL AKTIF LAINNYA">
                                        <?php foreach ($other_jadwals as $oj): ?>
                                            <option value="<?= $oj->id_jadwal ?>" data-bank="<?= $oj->bank_kode ?>" data-mapel="<?= $oj->nama_mapel ?>">
                                                <?= $oj->nama_mapel ?> (<?= $oj->bank_kode ?>) - Tgl: <?= date('d/m', strtotime($oj->tgl_mulai)) ?> s/d <?= date('d/m', strtotime($oj->tgl_selesai)) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endif; ?>
                            </select>
                        </div>

                        <!-- Dropdown Kelas -->
                        <div class="col-12 col-md-4 mb-2 mb-md-0">
                            <label class="mb-1 font-weight-bold text-xs text-uppercase text-muted">
                                <i class="fas fa-school mr-1 text-primary"></i>Pilih Kelas
                            </label>
                            <select id="select-kelas" class="form-control select2" style="width: 100%;">
                                <option value="">-- Pilih Kelas --</option>
                                <?php foreach ($kelases as $kls_id => $kls_nama): ?>
                                    <option value="<?= $kls_id ?>"><?= $kls_nama ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Auto-Refresh & Tombol Muat -->
                        <div class="col-12 col-md-3 text-md-right mt-2 mt-md-0">
                            <label class="mb-1 font-weight-bold text-xs text-uppercase text-muted d-block">
                                <i class="fas fa-sync mr-1 text-primary"></i>Auto-Refresh
                            </label>
                            <div class="input-group">
                                <select id="select-interval" class="form-control form-control-sm">
                                    <option value="5000" selected>⚡ Tiap 5 Detik</option>
                                    <option value="10000">Tiap 10 Detik</option>
                                    <option value="30000">Tiap 30 Detik</option>
                                    <option value="0">Manual (Mati)</option>
                                </select>
                                <div class="input-group-append">
                                    <button id="btn-manual-refresh" class="btn btn-sm btn-primary" title="Refresh Sekarang">
                                        <i class="fas fa-redo-alt" id="icon-refresh"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===================================================================
                 WIDGET 3: INFO JADWAL & DATA PENGAWAS RUANG/SESI
                 =================================================================== -->
            <div id="section-info-jadwal" class="card card-default my-shadow mb-4 d-none">
                <div class="card-body p-3">
                    <div class="row align-items-center">
                        <!-- Info Ringkas Jadwal -->
                        <div class="col-12 col-lg-7 border-right-lg mb-3 mb-lg-0">
                            <div class="d-flex align-items-center mb-2">
                                <span class="badge badge-primary px-2 py-1 mr-2" id="info-mapel-badge">Mata Pelajaran</span>
                                <h5 class="font-weight-bold m-0 text-dark" id="info-nama-mapel">-</h5>
                            </div>
                            <div class="row text-sm text-muted">
                                <div class="col-sm-4 mb-1">
                                    <i class="fas fa-barcode mr-1"></i>Bank: <b class="text-dark" id="info-bank-kode">-</b>
                                </div>
                                <div class="col-sm-4 mb-1">
                                    <i class="far fa-clock mr-1"></i>Durasi: <b class="text-dark" id="info-durasi">-</b>
                                </div>
                                <div class="col-sm-4 mb-1">
                                    <i class="fas fa-key mr-1 text-warning"></i>Token: 
                                    <span class="badge badge-warning font-weight-bold px-2 py-1" id="info-token">-</span>
                                    <button class="btn btn-xs btn-outline-secondary ml-1" id="btn-copy-token" title="Salin Token">
                                        <i class="far fa-copy"></i>
                                    </button>
                                </div>
                                <div class="col-12 mt-2 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between">
                                    <div>
                                        <span class="text-xs text-muted mr-2"><i class="fas fa-lock mr-1 text-danger"></i><b>Kode Keluar Exambro Pengawas:</b></span>
                                        <span class="badge badge-danger font-weight-bold px-2 py-1" id="info-exambro-exit"><?= htmlspecialchars($active_exit) ?></span>
                                        <small class="text-muted ml-2">(Master Darurat: <code class="text-dark font-weight-bold">992811</code> / <code>SADUCI-EMERGENCY-2026</code>)</small>
                                    </div>
                                    <a href="#" id="btn-download-mapel-snapshots" class="btn btn-xs btn-outline-primary mt-1 mt-md-0" target="_blank" title="Unduh semua bukti foto siswa pada mapel ini (ZIP terkelompok per siswa)">
                                        <i class="fas fa-file-archive mr-1"></i>Unduh Bukti Foto Mapel (ZIP)
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Data Pengawas -->
                        <div class="col-12 col-lg-5">
                            <h6 class="font-weight-bold text-xs text-uppercase text-muted mb-2">
                                <i class="fas fa-user-shield mr-1 text-info"></i>Data Pengawas Ujian
                            </h6>
                            <div id="container-pengawas">
                                <span class="text-muted text-sm"><i class="fa fa-spinner fa-spin mr-1"></i>Memuat pengawas...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===================================================================
                 WIDGET 4: STATISTIK RINGKAS KELAS (SUMMARY CARDS)
                 =================================================================== -->
            <div id="section-summary-cards" class="row mb-3 d-none">
                <div class="col-6 col-md-2 mb-2">
                    <div class="card bg-white border my-shadow mb-0 text-center py-2 px-1">
                        <span class="text-xs font-weight-bold text-muted text-uppercase">Total Siswa</span>
                        <h4 class="font-weight-bold text-dark m-0" id="stat-total">0</h4>
                    </div>
                </div>
                <div class="col-6 col-md-2 mb-2">
                    <div class="card bg-white border border-success my-shadow mb-0 text-center py-2 px-1">
                        <span class="text-xs font-weight-bold text-success text-uppercase">
                            <span class="pulse-online mr-1"></span>Mengerjakan
                        </span>
                        <h4 class="font-weight-bold text-success m-0" id="stat-mengerjakan">0</h4>
                    </div>
                </div>
                <div class="col-6 col-md-2 mb-2">
                    <div class="card bg-white border border-primary my-shadow mb-0 text-center py-2 px-1">
                        <span class="text-xs font-weight-bold text-primary text-uppercase">Selesai</span>
                        <h4 class="font-weight-bold text-primary m-0" id="stat-selesai">0</h4>
                    </div>
                </div>
                <div class="col-6 col-md-2 mb-2">
                    <div class="card bg-white border my-shadow mb-0 text-center py-2 px-1">
                        <span class="text-xs font-weight-bold text-muted text-uppercase">Belum Mulai</span>
                        <h4 class="font-weight-bold text-secondary m-0" id="stat-belum">0</h4>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2">
                    <div class="card bg-white border border-danger my-shadow mb-0 text-center py-2 px-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="text-left">
                                <span class="text-xs font-weight-bold text-danger text-uppercase">
                                    <span class="pulse-danger mr-1"></span>Perlu Reset Login
                                </span>
                                <h4 class="font-weight-bold text-danger m-0" id="stat-reset">0</h4>
                            </div>
                            <button id="btn-quick-reset-all" class="btn btn-sm btn-outline-danger">
                                <i class="fas fa-unlock-alt mr-1"></i>Reset Semua Terkunci
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===================================================================
                 WIDGET 5: TABEL LIVE MONITOR SISWA
                 =================================================================== -->
            <div class="card card-default my-shadow mb-5">
                <div class="card-header py-3 bg-white border-bottom">
                    <div class="row align-items-center">
                        <div class="col-12 col-md-5 mb-2 mb-md-0">
                            <h5 class="card-title font-weight-bold m-0 text-dark">
                                <i class="fas fa-users mr-2 text-primary"></i>Daftar Siswa & Aktivitas Real-Time
                            </h5>
                        </div>
                        <div class="col-12 col-md-7 text-md-right d-flex flex-wrap justify-content-md-end align-items-center">
                            <!-- Quick Filter Search -->
                            <div class="input-group input-group-sm mr-2 mb-1" style="max-width: 220px;">
                                <input type="text" id="filter-search-siswa" class="form-control" placeholder="Cari nama / nomor...">
                                <div class="input-group-append">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                </div>
                            </div>

                            <!-- Bulk Action Buttons -->
                            <button id="btn-bulk-reset" class="btn btn-sm btn-warning mr-2 mb-1" disabled>
                                <i class="fas fa-unlock mr-1"></i>Reset Login (<span class="selected-count">0</span>)
                            </button>
                            <button id="btn-bulk-finish" class="btn btn-sm btn-danger mb-1" disabled>
                                <i class="fas fa-check-double mr-1"></i>Paksa Selesai (<span class="selected-count">0</span>)
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <!-- Loading Overlay Indicator -->
                    <div id="table-loading" class="text-center py-5 d-none">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Memuat data...</span>
                        </div>
                        <p class="text-muted mt-2 mb-0">Sedang mengambil status siswa terbaru...</p>
                    </div>

                    <!-- Placeholder Belum Memilih Kelas -->
                    <div id="table-placeholder" class="text-center py-5 text-muted">
                        <i class="fas fa-chalkboard-teacher fa-3x mb-3 text-black-50"></i>
                        <p class="mb-1 font-weight-bold">Silakan pilih Jadwal Ujian dan Kelas di atas untuk memulai monitoring.</p>
                        <small>Data live siswa, progres soal, dan sisa waktu akan otomatis dimuat dan diperbarui secara berkala.</small>
                    </div>

                    <!-- Responsive Table -->
                    <div class="table-responsive" id="table-wrapper">
                        <table class="table table-hover table-striped mb-0 text-sm align-middle" id="table-live-siswa">
                            <thead class="bg-light text-dark">
                                <tr>
                                    <th width="35" class="text-center align-middle">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="check-all-siswa">
                                            <label class="custom-control-label" for="check-all-siswa"></label>
                                        </div>
                                    </th>
                                    <th width="45" class="text-center align-middle">No.</th>
                                    <th width="110" class="text-center align-middle">No. Peserta</th>
                                    <th class="align-middle">Nama Siswa</th>
                                    <th width="110" class="text-center align-middle">Ruang / Sesi</th>
                                    <th width="130" class="text-center align-middle">Status Ujian</th>
                                    <th width="160" class="align-middle">Progres Soal</th>
                                    <th width="120" class="text-center align-middle">Mulai / Sisa</th>
                                    <th width="130" class="text-center align-middle">IP / Device</th>
                                    <th width="150" class="text-center align-middle">Aksi Cepat</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-siswa">
                                <!-- Populated dynamically by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ===================================================================
                 WIDGET 6: LOG RIWAYAT AKTIVITAS PENGAWAS (AUDIT TRAIL)
                 =================================================================== -->
            <div class="collapse mb-5" id="card-proctor-audit">
                <div class="card card-outline card-secondary my-shadow">
                    <div class="card-header py-2 bg-white">
                        <div class="d-flex flex-wrap justify-content-between align-items-center">
                            <h6 class="card-title font-weight-bold m-0 text-dark">
                                <i class="fas fa-user-secret text-secondary mr-2"></i>Riwayat Aktivitas Pengawas &amp; Admin (Audit Trail)
                            </h6>
                            <div class="d-flex align-items-center mt-1 mt-md-0">
                                <select id="filter-audit-action" class="form-control form-control-sm mr-2" style="width:auto;">
                                    <option value="all">Semua Aktivitas</option>
                                    <option value="RESET_LOGIN">Reset Login</option>
                                    <option value="FORCE_FINISH">Paksa Selesai</option>
                                    <option value="BULK_RESET">Bulk Reset</option>
                                    <option value="BULK_FINISH">Bulk Paksa Selesai</option>
                                    <option value="REMOTE">Remote HP Exambro</option>
                                    <option value="UPDATE_EXAMBRO_SETTING">Ubah Pengaturan Exambro</option>
                                    <option value="DELETE_SNAPSHOT_ARCHIVE">Hapus Arsip Foto</option>
                                </select>
                                <button type="button" id="btn-refresh-audit" class="btn btn-xs btn-primary">
                                    <i class="fas fa-sync-alt mr-1"></i>Refresh
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                            <table class="table table-sm table-striped table-hover mb-0 text-xs">
                                <thead class="bg-light">
                                    <tr>
                                        <th width="135">Waktu</th>
                                        <th width="150">Pengawas / Admin</th>
                                        <th width="140">Aksi</th>
                                        <th width="180">Target</th>
                                        <th>Keterangan</th>
                                        <th width="110">IP</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-audit-logs">
                                    <tr><td colspan="6" class="text-center py-3 text-muted">Klik Refresh untuk memuat log aktivitas pengawas.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>

<!-- ===================================================================
     STYLES KHUSUS LIVE MONITOR
     =================================================================== -->
<style>
.sys-metric-card {
    transition: all 0.2s ease;
    border-radius: 8px !important;
    background: #ffffff;
    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
}
.sys-metric-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}
.pulse-online {
    display: inline-block;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #28a745;
    box-shadow: 0 0 0 rgba(40, 167, 69, 0.7);
    animation: pulse-green 1.8s infinite;
}
@keyframes pulse-green {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 7px rgba(40, 167, 69, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); }
}
.pulse-danger {
    display: inline-block;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #dc3545;
    box-shadow: 0 0 0 rgba(220, 53, 69, 0.7);
    animation: pulse-red 1.4s infinite;
}
@keyframes pulse-red {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 7px rgba(220, 53, 69, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
}
.progress-bar-animated-custom {
    transition: width 0.4s ease;
}
@media (min-width: 992px) {
    .border-right-lg {
        border-right: 1px solid #dee2e6;
    }
}
</style>

<!-- ===================================================================
     JAVASCRIPT LIVE MONITOR
     =================================================================== -->
<script>
$(document).ready(function () {
    if (typeof ajaxcsrf === 'function') {
        ajaxcsrf();
    }
    let liveTimer = null;
    let systemTimer = null;
    let isFetchingLive = false;
    let currentRawData = null;

    // Inisialisasi Select2
    $('#select-jadwal').select2({ theme: 'bootstrap4' });
    $('#select-kelas').select2({ theme: 'bootstrap4' });

    // Salin Token
    $('#btn-copy-token').on('click', function () {
        const token = $('#info-token').text();
        if (token && token !== '-') {
            navigator.clipboard.writeText(token).then(function() {
                toastr.success('Token ' + token + ' disalin ke clipboard');
            });
        }
    });

    // 1. Monitor System Stats Real-time (Setiap 4 detik)
    function fetchSystemStats() {
        $.ajax({
            url: base_url + 'cbtlive/get_system_stats',
            type: 'GET',
            dataType: 'json',
            success: function (res) {
                if (res && res.status) {
                    $('#sys-server-time').html('<i class="far fa-clock mr-1"></i>' + res.server_time);
                    
                    // CPU
                    $('#sys-cpu-val').text(res.cpu.percent + '%');
                    $('#sys-cpu-avg').text('avg: ' + res.cpu.load[0]);
                    $('#sys-cpu-cores').text(res.cpu.cores + ' Core');
                    $('#sys-cpu-bar').css('width', res.cpu.percent + '%');
                    if (res.cpu.percent > 85) {
                        $('#sys-cpu-bar').removeClass('bg-info bg-warning').addClass('bg-danger');
                    } else if (res.cpu.percent > 65) {
                        $('#sys-cpu-bar').removeClass('bg-info bg-danger').addClass('bg-warning');
                    } else {
                        $('#sys-cpu-bar').removeClass('bg-warning bg-danger').addClass('bg-info');
                    }

                    // RAM
                    $('#sys-ram-used').text(res.ram.used + ' GB');
                    $('#sys-ram-total').text('/ ' + res.ram.total + ' GB');
                    $('#sys-ram-percent').text(res.ram.percent + '%');
                    $('#sys-ram-bar').css('width', res.ram.percent + '%');

                    // Database & Siswa Online
                    $('#sys-live-students').text(res.live_students);
                    $('#sys-db-threads').text('DB Threads: ' + res.database.threads);

                    // Disk
                    $('#sys-disk-free').text(res.disk.free_gb + ' GB');
                    $('#sys-disk-total').text('free of ' + res.disk.total_gb + ' GB');
                    $('#sys-disk-percent').text(res.disk.percent + '%');
                    $('#sys-disk-bar').css('width', res.disk.percent + '%');
                }
            }
        });
    }

    // Jalankan awal dan interval system stats
    fetchSystemStats();
    systemTimer = setInterval(fetchSystemStats, 4000);

    // 2. Event Perubahan Jadwal -> Update Dropdown Kelas
    $('#select-jadwal').on('change', function () {
        const idJadwal = $(this).val();
        if (!idJadwal) {
            resetView();
            return;
        }

        // Ambil kelas yang terhubung dengan jadwal ini
        $.ajax({
            url: base_url + 'cbtlive/get_kelas_by_jadwal?id_jadwal=' + idJadwal,
            type: 'GET',
            dataType: 'json',
            success: function (classes) {
                let options = '<option value="">-- Pilih Kelas --</option>';
                if (classes && classes.length > 0) {
                    classes.forEach(function (c) {
                        options += `<option value="${c.id_kelas}">${c.nama_kelas}</option>`;
                    });
                    $('#select-kelas').html(options);
                    // Jika ada kelas, otomatis pilih yang pertama
                    if (classes.length === 1) {
                        $('#select-kelas').val(classes[0].id_kelas).trigger('change');
                    }
                } else {
                    $('#select-kelas').html(options);
                }
            }
        });
    });

    // Otomatis trigger jika jadwal hari ini sudah terpilih secara default
    if ($('#select-jadwal').val()) {
        $('#select-jadwal').trigger('change');
    }

    // 3. Event Perubahan Kelas -> Muat Data Ujian
    $('#select-kelas').on('change', function () {
        const idKelas = $(this).val();
        const idJadwal = $('#select-jadwal').val();

        if (idJadwal && idKelas) {
            startLiveMonitoring();
        } else {
            resetView();
        }
    });

    // 4. Pengaturan Interval Auto-Refresh
    $('#select-interval').on('change', function () {
        restartTimer();
    });

    $('#btn-manual-refresh').on('click', function () {
        $('#icon-refresh').addClass('fa-spin');
        fetchLiveData(function () {
            $('#icon-refresh').removeClass('fa-spin');
        });
    });

    function restartTimer() {
        if (liveTimer) clearInterval(liveTimer);
        const interval = parseInt($('#select-interval').val());
        if (interval > 0 && $('#select-jadwal').val() && $('#select-kelas').val()) {
            liveTimer = setInterval(function () {
                fetchLiveData();
            }, interval);
        }
    }

    function startLiveMonitoring() {
        $('#table-placeholder').addClass('d-none');
        $('#table-loading').removeClass('d-none');
        fetchLiveData(function () {
            $('#table-loading').addClass('d-none');
        });
        restartTimer();
    }

    function resetView() {
        if (liveTimer) clearInterval(liveTimer);
        $('#section-info-jadwal').addClass('d-none');
        $('#section-summary-cards').addClass('d-none');
        $('#tbody-siswa').html('');
        $('#table-placeholder').removeClass('d-none');
        $('#table-loading').addClass('d-none');
    }

    // 5. Fetch Live Data Ujian Siswa
    function fetchLiveData(callback) {
        const idJadwal = $('#select-jadwal').val();
        const idKelas = $('#select-kelas').val();

        if (!idJadwal || !idKelas || isFetchingLive) {
            if (callback) callback();
            return;
        }

        isFetchingLive = true;
        $.ajax({
            url: base_url + 'cbtlive/get_live_data?id_jadwal=' + idJadwal + '&id_kelas=' + idKelas,
            type: 'GET',
            dataType: 'json',
            success: function (res) {
                isFetchingLive = false;
                if (res && res.status) {
                    currentRawData = res;
                    renderInfoJadwal(res.info_jadwal);
                    renderPengawas(res.pengawas);
                    renderSummary(res.summary);
                    renderTableSiswa(res.students);
                }
                if (callback) callback();
            },
            error: function () {
                isFetchingLive = false;
                if (callback) callback();
            }
        });
    }

    // Render Info Jadwal
    function renderInfoJadwal(info) {
        $('#info-nama-mapel').text(info.nama_mapel);
        $('#info-bank-kode').text(info.bank_kode);
        $('#info-durasi').text(info.durasi);
        $('#info-token').text(info.token || 'TIDAK PAKAI');
        $('#section-info-jadwal').removeClass('d-none');
    }

    // Render Pengawas
    function renderPengawas(pengawas) {
        let html = '';
        if (pengawas && pengawas.length > 0) {
            pengawas.forEach(function (p) {
                if (p.gurus && p.gurus.length > 0) {
                    p.gurus.forEach(function (g) {
                        html += `
                            <div class="d-flex align-items-center mb-1">
                                <span class="badge badge-light border mr-2"><i class="fas fa-door-open mr-1"></i>${p.ruang} / ${p.sesi}</span>
                                <span class="font-weight-bold text-dark text-sm mr-2">${g.nama}</span>
                                <small class="text-muted">(NIP: ${g.nip})</small>
                            </div>
                        `;
                    });
                } else {
                    html += `
                        <div class="d-flex align-items-center mb-1">
                            <span class="badge badge-light border mr-2">${p.ruang} / ${p.sesi}</span>
                            <span class="text-muted text-sm font-italic">Belum ada pengawas ditugaskan</span>
                        </div>
                    `;
                }
            });
        } else {
            html = `
                <div class="alert alert-light border border-warning text-warning py-1 px-2 mb-0 text-sm">
                    <i class="fas fa-exclamation-triangle mr-1"></i>Pengawas belum diatur untuk jadwal ini.
                    <a href="${base_url}cbtpengawas" class="text-primary font-weight-bold ml-1">Atur Pengawas</a>
                </div>
            `;
        }
        $('#container-pengawas').html(html);
    }

    // Render Summary Counters
    function renderSummary(sum) {
        $('#stat-total').text(sum.total);
        $('#stat-mengerjakan').text(sum.mengerjakan);
        $('#stat-selesai').text(sum.selesai);
        $('#stat-belum').text(sum.belum_mulai);
        $('#stat-reset').text(sum.perlu_reset);
        $('#stat-exambro-ok').text(sum.using_exambro || 0);
        $('#stat-exambro-unpinned').text(sum.unpinned_exambro || 0);
        $('#stat-exambro-warn').text(sum.non_exambro || 0);
        $('#stat-exambro-viol').text(sum.total_violations || 0);
        $('#section-summary-cards').removeClass('d-none');
    }

    let currentExambroFilter = 'all';

    // Render Tabel Siswa
    function renderTableSiswa(students) {
        const filterKeyword = $('#filter-search-siswa').val().toLowerCase().trim();
        let rows = '';

        if (!students || students.length === 0) {
            rows = `<tr><td colspan="10" class="text-center py-4 text-muted">Tidak ada siswa yang terdaftar di kelas ini.</td></tr>`;
            $('#tbody-siswa').html(rows);
            return;
        }

        let filteredCount = 0;
        students.forEach(function (s, idx) {
            // Filter cepat Exambro / Pin Home / Pelanggaran
            if (currentExambroFilter === 'non_exambro') {
                if (s.user_agent === '-' || s.is_exambro) return;
            } else if (currentExambroFilter === 'unpinned') {
                if (!s.is_exambro || s.is_screen_pinned !== false) return;
            } else if (currentExambroFilter === 'violations') {
                if (!s.tab_switch_count || s.tab_switch_count <= 0) return;
            }

            // Filter pencarian client-side
            if (filterKeyword !== '') {
                const matchName = s.nama.toLowerCase().includes(filterKeyword);
                const matchNomor = s.nomor_peserta.toLowerCase().includes(filterKeyword);
                if (!matchName && !matchNomor) return;
            }
            filteredCount++;

            // Status Badge & Icon
            let statusBadge = '';
            if (s.status_code === 1) {
                statusBadge = `<span class="badge badge-success px-2 py-1"><span class="pulse-online mr-1"></span>Mengerjakan</span>`;
            } else if (s.status_code === 2) {
                statusBadge = `<span class="badge badge-primary px-2 py-1"><i class="fas fa-check-circle mr-1"></i>Selesai</span>`;
            } else if (s.status_code === 3) {
                statusBadge = `<span class="badge badge-danger px-2 py-1"><span class="pulse-danger mr-1"></span>Perlu Reset</span>`;
            } else {
                statusBadge = `<span class="badge badge-secondary px-2 py-1">Belum Mulai</span>`;
            }

            // Progress Bar Soal
            const prog = s.progress;
            let progressHtml = `
                <div class="d-flex justify-content-between text-xs mb-1">
                    <span>${prog.terjawab} dari ${prog.total} Soal</span>
                    <span class="font-weight-bold">${prog.persen}%</span>
                </div>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar ${prog.persen === 100 ? 'bg-success' : 'bg-primary'}" style="width: ${prog.persen}%"></div>
                </div>
            `;

            // Tombol Aksi + Remote Exambro
            let actionButtons = `
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-warning btn-act-reset" data-id="${s.id_siswa}" data-nama="${s.nama}" title="Reset Login Siswa">
                        <i class="fas fa-unlock"></i>
                    </button>
                    <button class="btn btn-outline-danger btn-act-finish" data-id="${s.id_siswa}" data-nama="${s.nama}" ${s.status_code === 1 ? '' : 'disabled'} title="Paksa Selesai">
                        <i class="fas fa-check-double"></i>
                    </button>
                    <a href="${base_url}cbtstatus/detail?siswa=${s.id_siswa}&jadwal=${$('#select-jadwal').val()}" target="_blank" class="btn btn-outline-info" title="Lihat Lembar Jawaban">
                        <i class="fas fa-eye"></i>
                    </a>
                    ${s.is_exambro ? `
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-dark dropdown-toggle" data-toggle="dropdown" title="Kontrol Jarak Jauh HP Siswa">
                            <i class="fas fa-mobile-alt"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item btn-remote-cmd" href="#" data-cmd="WARN" data-id="${s.id_siswa}" data-nama="${s.nama}"><i class="fas fa-bullhorn text-warning mr-2"></i>Kirim Peringatan</a>
                            <a class="dropdown-item btn-remote-cmd" href="#" data-cmd="SNAPSHOT" data-id="${s.id_siswa}" data-nama="${s.nama}"><i class="fas fa-camera text-primary mr-2"></i>Ambil Foto Sekarang</a>
                            <a class="dropdown-item btn-remote-cmd" href="#" data-cmd="RELOAD" data-id="${s.id_siswa}" data-nama="${s.nama}"><i class="fas fa-sync text-info mr-2"></i>Reload Halaman HP</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item btn-remote-cmd text-danger" href="#" data-cmd="UNLOCK" data-id="${s.id_siswa}" data-nama="${s.nama}"><i class="fas fa-unlock-alt mr-2"></i>Buka Kunci Exambro</a>
                        </div>
                    </div>` : ''}
                </div>
            `;

            rows += `
                <tr data-id="${s.id_siswa}" class="${s.status_code === 3 ? 'table-danger' : ''}">
                    <td class="text-center align-middle">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input check-item-siswa" id="chk-${s.id_siswa}" value="${s.id_siswa}">
                            <label class="custom-control-label" for="chk-${s.id_siswa}"></label>
                        </div>
                    </td>
                    <td class="text-center align-middle text-muted">${idx + 1}</td>
                    <td class="text-center align-middle font-weight-bold">${s.nomor_peserta}</td>
                    <td class="align-middle">
                        <div class="font-weight-bold text-dark">${s.nama}</div>
                        <small class="text-muted">NIS: ${s.nis}</small>
                        ${s.tab_switch_count > 0 ? `<span class="badge badge-warning text-xs ml-1" title="Terdeteksi pindah tab"><i class="fas fa-exclamation-circle mr-1"></i>${s.tab_switch_count}x Pindah Tab</span>` : ''}
                    </td>
                    <td class="text-center align-middle">
                        <span class="badge badge-light border">${s.kode_ruang} / ${s.kode_sesi}</span>
                    </td>
                    <td class="text-center align-middle">${statusBadge}</td>
                    <td class="align-middle">${progressHtml}</td>
                    <td class="text-center align-middle">
                        <div class="text-xs font-weight-bold text-dark">Mulai: ${s.waktu_mulai}</div>
                        <div class="text-xs text-muted">Sisa: <b class="text-primary">${s.sisa_waktu}</b></div>
                    </td>
                    <td class="text-center align-middle text-xs">
                        ${s.is_exambro
                            ? `<div class="mb-1">
                                 <span class="badge badge-success px-2 py-1 d-inline-block"><i class="fas fa-shield-alt mr-1"></i>Saduci Exambro</span>
                                 ${s.is_screen_pinned === true
                                     ? `<span class="badge badge-info px-1 py-1 ml-1" title="Tombol Home terkunci (Screen Pinning Aktif)">📌 Pin</span>`
                                     : s.is_screen_pinned === false
                                     ? `<span class="badge badge-danger px-1 py-1 ml-1" title="Tombol Home belum dikunci">🔓 No Pin</span>`
                                     : ''}
                               </div>`
                            : s.user_agent !== '-'
                            ? `<span class="badge badge-warning px-2 py-1 mb-1 d-inline-block" title="Bukan Exambro resmi!"><i class="fas fa-exclamation-triangle mr-1"></i>Bukan Exambro</span>`
                            : ''}
                        ${s.exambro_device_name
                            ? `<div class="font-weight-bold text-dark mb-1" title="${s.exambro_device_name} ${s.exambro_os ? '(' + s.exambro_os + ')' : ''}">
                                 <i class="fas fa-mobile-alt text-info mr-1"></i>${s.exambro_device_name}
                                 ${s.exambro_os ? `<small class="text-muted d-block font-weight-normal">${s.exambro_os}</small>` : ''}
                               </div>`
                            : `<div class="text-truncate text-muted" style="max-width: 150px;" title="${s.user_agent}">${s.user_agent}</div>`}
                        ${s.exambro_battery !== null && s.exambro_battery !== undefined
                            ? `<div class="mb-1">
                                 <span class="badge ${s.exambro_battery <= 20 && !s.exambro_charging ? 'badge-danger' : 'badge-light border'} mr-1">
                                   ${s.exambro_charging ? '⚡' : '🔋'} ${s.exambro_battery}%
                                 </span>
                                 <span class="badge badge-light border">${s.exambro_network || '-'}</span>
                               </div>`
                            : ''}
                        ${s.snapshot && s.snapshot.exists
                            ? `<div class="mb-1">
                                 <button type="button" class="btn btn-xs ${s.snapshot.violation_photos > 0 ? 'btn-outline-danger' : 'btn-outline-primary'} btn-view-snapshot" data-id="${s.id_siswa}" data-url="${s.snapshot.url}" data-nama="${s.nama}" data-time="${s.snapshot.updated_at}" data-device="${s.exambro_device_name || ''}" title="Lihat semua bukti foto siswa untuk mapel ini">
                                   <i class="fas fa-images mr-1"></i>${s.snapshot.count || 1} Foto (${s.snapshot.updated_at})
                                 </button>
                               </div>`
                            : ''}
                        <small class="text-muted d-block">${s.ip_address}</small>
                    </td>
                    <td class="text-center align-middle">${actionButtons}</td>
                </tr>
            `;
        });

        if (filteredCount === 0) {
            rows = `<tr><td colspan="10" class="text-center py-4 text-muted">Tidak ada siswa yang cocok dengan pencarian "<b>${filterKeyword}</b>".</td></tr>`;
        }

        $('#tbody-siswa').html(rows);
        updateCheckboxState();
    }

    // Filter pencarian live pada tabel
    $('#filter-search-siswa').on('input', function () {
        if (currentRawData && currentRawData.students) {
            renderTableSiswa(currentRawData.students);
        }
    });

    // Filter cepat Exambro / Pelanggaran
    $(document).on('click', '.btn-exambro-filter', function () {
        $('.btn-exambro-filter').removeClass('active btn-secondary').addClass('btn-outline-secondary');
        $(this).removeClass('btn-outline-secondary btn-outline-warning btn-outline-danger').addClass('active btn-secondary');
        currentExambroFilter = $(this).data('filter') || 'all';
        if (currentRawData && currentRawData.students) {
            renderTableSiswa(currentRawData.students);
        }
    });

    // Salin kode keluar pengawas 1-klik
    $(document).on('click', '.btn-copy-code', function () {
        const code = $(this).data('code');
        if (navigator.clipboard && code) {
            navigator.clipboard.writeText(String(code)).then(() => {
                if (typeof showSuccessToast === 'function') {
                    showSuccessToast('Kode keluar disalin: ' + code);
                } else {
                    alert('Kode keluar disalin: ' + code);
                }
            });
        }
    });

    // Checkbox All & Item
    $('#check-all-siswa').on('change', function () {
        const isChecked = $(this).is(':checked');
        $('.check-item-siswa').prop('checked', isChecked);
        updateCheckboxState();
    });

    $(document).on('change', '.check-item-siswa', function () {
        updateCheckboxState();
    });

    function updateCheckboxState() {
        const total = $('.check-item-siswa').length;
        const checked = $('.check-item-siswa:checked').length;
        $('.selected-count').text(checked);

        if (checked > 0) {
            $('#btn-bulk-reset').prop('disabled', false);
            $('#btn-bulk-finish').prop('disabled', false);
        } else {
            $('#btn-bulk-reset').prop('disabled', true);
            $('#btn-bulk-finish').prop('disabled', true);
        }

        if (total > 0 && total === checked) {
            $('#check-all-siswa').prop('checked', true);
        } else {
            $('#check-all-siswa').prop('checked', false);
        }
    }

    // ===================================================================
    // AKSI 1-CLICK: RESET LOGIN SISWA
    // ===================================================================
    $(document).on('click', '.btn-act-reset', function () {
        const idSiswa = $(this).data('id');
        const namaSiswa = $(this).data('nama');
        const idJadwal = $('#select-jadwal').val();

        Swal.fire({
            title: 'Reset Login Siswa?',
            text: 'Apakah Anda yakin ingin me-reset status login ' + namaSiswa + '? Siswa akan diizinkan login kembali pada perangkat.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ffc107',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Reset Login',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: base_url + 'cbtlive/reset_login',
                    type: 'POST',
                    data: { id_siswa: idSiswa, id_jadwal: idJadwal },
                    dataType: 'json',
                    success: function (res) {
                        if (res && res.status) {
                            toastr.success(res.message);
                            fetchLiveData();
                        } else {
                            toastr.error(res.message || 'Gagal me-reset login');
                        }
                    }
                });
            }
        });
    });

    // ===================================================================
    // AKSI 1-CLICK: PAKSA SELESAI SISWA
    // ===================================================================
    $(document).on('click', '.btn-act-finish', function () {
        const idSiswa = $(this).data('id');
        const namaSiswa = $(this).data('nama');
        const idJadwal = $('#select-jadwal').val();

        Swal.fire({
            title: 'Paksa Selesai Ujian?',
            text: 'Ujian siswa ' + namaSiswa + ' akan dihentikan dan jawaban saat ini akan disimpan sebagai nilai akhir!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Paksa Selesai',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: base_url + 'cbtlive/force_finish',
                    type: 'POST',
                    data: { id_siswa: idSiswa, id_jadwal: idJadwal },
                    dataType: 'json',
                    success: function (res) {
                        if (res && res.status) {
                            toastr.success(res.message);
                            fetchLiveData();
                        } else {
                            toastr.error(res.message || 'Gagal menyelesaikan ujian');
                        }
                    }
                });
            }
        });
    });

    // ===================================================================
    // BULK ACTION: RESET LOGIN TERPILIH
    // ===================================================================
    $('#btn-bulk-reset').on('click', function () {
        const selected = [];
        $('.check-item-siswa:checked').each(function () {
            selected.push($(this).val());
        });
        const idJadwal = $('#select-jadwal').val();

        if (selected.length === 0) return;

        Swal.fire({
            title: 'Reset Login ' + selected.length + ' Siswa?',
            text: 'Semua siswa yang dipilih akan diizinkan login kembali pada perangkatnya.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#ffc107',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Reset Terpilih',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: base_url + 'cbtlive/bulk_action',
                    type: 'POST',
                    data: { action: 'reset', ids: selected, id_jadwal: idJadwal },
                    dataType: 'json',
                    success: function (res) {
                        if (res && res.status) {
                            toastr.success(res.message);
                            fetchLiveData();
                        } else {
                            toastr.error(res.message || 'Gagal memproses bulk reset');
                        }
                    }
                });
            }
        });
    });

    // ===================================================================
    // BULK ACTION: PAKSA SELESAI TERPILIH
    // ===================================================================
    $('#btn-bulk-finish').on('click', function () {
        const selected = [];
        $('.check-item-siswa:checked').each(function () {
            selected.push($(this).val());
        });
        const idJadwal = $('#select-jadwal').val();

        if (selected.length === 0) return;

        Swal.fire({
            title: 'Paksa Selesai ' + selected.length + ' Siswa?',
            text: 'Semua siswa terpilih akan diselesaikan ujiannya dan nilai mereka akan langsung diproses.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Selesaikan Terpilih',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: base_url + 'cbtlive/bulk_action',
                    type: 'POST',
                    data: { action: 'finish', ids: selected, id_jadwal: idJadwal },
                    dataType: 'json',
                    success: function (res) {
                        if (res && res.status) {
                            toastr.success(res.message);
                            fetchLiveData();
                        } else {
                            toastr.error(res.message || 'Gagal memproses paksa selesai');
                        }
                    }
                });
            }
        });
    });

    // ===================================================================
    // QUICK RESET SEMUA SISWA TERKUNCI (STATUS = 3)
    // ===================================================================
    $('#btn-quick-reset-all').on('click', function () {
        if (!currentRawData || !currentRawData.students) return;
        const lockedIds = [];
        currentRawData.students.forEach(function (s) {
            if (s.status_code === 3) {
                lockedIds.push(s.id_siswa);
            }
        });

        if (lockedIds.length === 0) {
            toastr.info('Tidak ada siswa yang sedang berstatus terkunci / perlu reset saat ini.');
            return;
        }

        const idJadwal = $('#select-jadwal').val();
        Swal.fire({
            title: 'Reset ' + lockedIds.length + ' Siswa Terkunci?',
            text: 'Semua siswa yang terkunci atau minta izin reset login akan langsung dibuka kuncinya.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ffc107',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Buka Kunci Semua',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: base_url + 'cbtlive/bulk_action',
                    type: 'POST',
                    data: { action: 'reset', ids: lockedIds, id_jadwal: idJadwal },
                    dataType: 'json',
                    success: function (res) {
                        if (res && res.status) {
                            toastr.success(res.message);
                            fetchLiveData();
                        }
                    }
                });
            }
        });
    });
    // ===================================================================
    // SIMPAN PENGATURAN KONTROL EXAMBRO
    // ===================================================================
    $('#form-exambro-setting').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#btn-save-exambro-setting');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Menyimpan...');

        $.ajax({
            url: base_url + 'exambro/save_setting',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (res) {
                btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Simpan Pengaturan Exambro');
                if (res && res.status) {
                    toastr.success(res.message);
                    if (res.active_exit_code) {
                        $('#exambro-daily-code').text(res.active_exit_code);
                        $('#info-exambro-exit').text(res.active_exit_code);
                        $('#btn-copy-active-exit').data('code', res.active_exit_code);
                    }
                    const reqOn = $('#chk-require-exambro').is(':checked');
                    $('#badge-wajib-exambro')
                        .toggleClass('badge-success', reqOn)
                        .toggleClass('badge-secondary', !reqOn)
                        .text(reqOn ? '🔒 Wajib Exambro: ON' : '🔓 Wajib Exambro: OFF');
                    const snapOn = $('#chk-snapshot-enabled').is(':checked');
                    $('#badge-snapshot-status')
                        .toggleClass('badge-primary', snapOn)
                        .toggleClass('badge-light border', !snapOn)
                        .text(snapOn ? '📸 Snapshot: ON' : '📸 Snapshot: OFF');
                } else {
                    toastr.error(res?.message || 'Gagal menyimpan pengaturan Exambro');
                }
            },
            error: function () {
                btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Simpan Pengaturan Exambro');
                toastr.error('Terjadi kesalahan koneksi saat menyimpan pengaturan.');
            }
        });
    });

    // ===================================================================
    // REMOTE COMMAND PENGAWAS KE HP SISWA (WARN / SNAPSHOT / RELOAD / UNLOCK)
    // ===================================================================
    $(document).on('click', '.btn-remote-cmd', function (e) {
        e.preventDefault();
        const cmd = $(this).data('cmd');
        const idSiswa = $(this).data('id');
        const nama = $(this).data('nama');
        const idJadwal = $('#select-jadwal').val();

        const sendCmd = function (msg) {
            $.ajax({
                url: base_url + 'exambro/send_command',
                type: 'POST',
                data: { id_siswa: idSiswa, id_jadwal: idJadwal, command: cmd, message: msg || '' },
                dataType: 'json',
                success: function (res) {
                    if (res && res.status) {
                        toastr.success(res.message);
                    } else {
                        toastr.error(res?.message || 'Gagal mengirim perintah');
                    }
                },
                error: function () {
                    toastr.error('Gagal menghubungi server.');
                }
            });
        };

        if (cmd === 'WARN') {
            Swal.fire({
                title: '📢 Kirim Peringatan ke ' + nama,
                input: 'text',
                inputValue: 'Mohon tetap fokus pada layar ujian dan jangan menengok!',
                showCancelButton: true,
                confirmButtonText: 'Kirim Peringatan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) sendCmd(result.value);
            });
        } else if (cmd === 'UNLOCK') {
            Swal.fire({
                title: '🔓 Buka Kunci HP ' + nama + '?',
                text: 'Kunci Kiosk & Pin Home di HP siswa akan dilepas dari jarak jauh pada heartbeat berikutnya.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Ya, Buka Kunci',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) sendCmd('Kunci dibuka oleh pengawas dari jarak jauh.');
            });
        } else {
            sendCmd('');
        }
    });

    // ===================================================================
    // GALERI BUKTI FOTO KAMERA DEPAN SISWA (PER MAPEL -> PER SISWA)
    // ===================================================================
    $('#btn-download-mapel-snapshots').on('click', function (e) {
        const idJadwal = $('#select-jadwal').val();
        if (!idJadwal) {
            e.preventDefault();
            toastr.warning('Pilih jadwal ujian terlebih dahulu.');
            return;
        }
        $(this).attr('href', base_url + 'exambro/download_snapshots_zip?id_jadwal=' + encodeURIComponent(idJadwal));
    });

    $(document).on('click', '.btn-view-snapshot', function () {
        const idSiswa = $(this).data('id');
        const idJadwal = $('#select-jadwal').val();
        const nama = $(this).data('nama');
        const device = $(this).data('device');

        if (!idSiswa || !idJadwal) return;

        Swal.fire({
            title: 'Memuat Galeri Bukti Foto...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        $.getJSON(base_url + 'exambro/get_student_gallery', { id_jadwal: idJadwal, id_siswa: idSiswa }, function (res) {
            if (!res || !res.status || !res.photos || res.photos.length === 0) {
                Swal.fire('Info', 'Belum ada bukti foto tersimpan untuk siswa ini.', 'info');
                return;
            }

            const reasonBadge = {
                violation: '<span class="badge badge-danger">🚨 Pelanggaran</span>',
                exam_start: '<span class="badge badge-success">Mulai Ujian</span>',
                proctor_request: '<span class="badge badge-info">Diminta Pengawas</span>',
                periodic: '<span class="badge badge-secondary">Berkala</span>'
            };

            let gridHtml = '<div class="text-left mb-2 d-flex justify-content-between align-items-center">'
                + '<small class="text-muted">' + (device ? '📱 ' + device + ' • ' : '') + 'Total <b>' + res.total + ' foto</b> tersimpan</small>'
                + '<a href="' + base_url + 'exambro/download_snapshots_zip?id_jadwal=' + encodeURIComponent(idJadwal) + '&id_siswa=' + encodeURIComponent(idSiswa) + '" target="_blank" class="btn btn-xs btn-primary"><i class="fas fa-download mr-1"></i>Unduh ZIP Siswa</a>'
                + '</div>'
                + '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(135px,1fr));gap:10px;max-height:420px;overflow-y:auto;padding:4px;">';

            res.photos.forEach(function (p) {
                gridHtml += '<div style="border:1px solid #dee2e6;border-radius:8px;overflow:hidden;background:#f8f9fa;text-align:center;">'
                    + '<a href="' + p.url + '" target="_blank" title="Klik untuk perbesar">'
                    + '<img src="' + p.url + '" style="width:100%;height:110px;object-fit:cover;display:block;" loading="lazy" />'
                    + '</a>'
                    + '<div style="padding:5px;font-size:11px;">'
                    + (reasonBadge[p.reason] || reasonBadge.periodic)
                    + '<div class="text-muted mt-1">' + p.time + ' (' + p.size_kb + ' KB)</div>'
                    + '</div></div>';
            });
            gridHtml += '</div>';

            Swal.fire({
                title: '📸 Bukti Foto: ' + nama,
                html: gridHtml,
                width: 720,
                confirmButtonText: 'Tutup'
            });
        }).fail(function () {
            Swal.fire('Gagal', 'Tidak dapat memuat galeri bukti foto siswa.', 'error');
        });
    });

    // ===================================================================
    // WIDGET 5: CEK KESIAPAN UJIAN (PRE-FLIGHT CHECK)
    // ===================================================================
    $('#btn-run-preflight').on('click', function () {
        Swal.fire({
            title: 'Memeriksa Kesiapan Ujian...',
            text: 'Mengecek jadwal, bank soal, ruang/sesi, nomor peserta, disk, & WA Bot',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        $.getJSON(base_url + 'cbtlive/preflight_check', function (res) {
            if (!res || !res.status) {
                Swal.fire('Gagal', 'Tidak dapat menjalankan pemeriksaan kesiapan.', 'error');
                return;
            }

            let html = '<div class="text-left mb-3 d-flex justify-content-between align-items-center">'
                + '<span class="badge ' + (res.error_count > 0 ? 'badge-danger' : 'badge-success') + ' px-2 py-1">'
                + (res.error_count > 0 ? '⚠️ Ada ' + res.error_count + ' Masalah Kritis' : '✅ ' + res.ok_count + '/' + res.total_checks + ' Siap')
                + '</span>'
                + '<small class="text-muted">Dicek: ' + res.checked_at + '</small>'
                + '</div><div style="max-height:420px;overflow-y:auto;">';

            res.checks.forEach(function (c) {
                const icon = c.status === 'ok' ? '✅' : (c.status === 'error' ? '❌' : '⚠️');
                const border = c.status === 'ok' ? '#28a745' : (c.status === 'error' ? '#dc3545' : '#ffc107');
                const actionBtn = c.action_url && c.action_url.startsWith('#')
                    ? '<button type="button" class="btn btn-xs btn-outline-primary" onclick="Swal.close(); $(\'' + c.action_url + '\').collapse(\'show\');">' + c.action_label + '</button>'
                    : (c.action_url ? '<a href="' + c.action_url + '" class="btn btn-xs btn-outline-primary">' + c.action_label + '</a>' : '');

                html += '<div style="border-left:4px solid ' + border + ';background:#f8f9fa;border-radius:6px;padding:10px 12px;margin-bottom:8px;text-align:left;">'
                    + '<div class="d-flex justify-content-between align-items-center">'
                    + '<strong style="font-size:13px;">' + icon + ' ' + c.title + '</strong>'
                    + actionBtn
                    + '</div>'
                    + '<div style="font-size:12px;color:#212529;margin-top:3px;">' + c.summary + '</div>'
                    + '<div style="font-size:11px;color:#6c757d;margin-top:2px;">' + c.details + '</div>'
                    + '</div>';
            });
            html += '</div>';

            Swal.fire({
                title: '🩺 Hasil Cek Kesiapan Ujian',
                html: html,
                width: 680,
                confirmButtonText: 'Tutup'
            });
        }).fail(function () {
            Swal.fire('Error', 'Gagal menghubungi server untuk Pre-Flight Check.', 'error');
        });
    });

    // ===================================================================
    // WIDGET 6: LOG AKTIVITAS PENGAWAS (AUDIT TRAIL)
    // ===================================================================
    const auditBadgeMap = {
        RESET_LOGIN: 'badge-warning',
        BULK_RESET: 'badge-warning',
        FORCE_FINISH: 'badge-danger',
        BULK_FINISH: 'badge-danger',
        REMOTE_WARN: 'badge-info',
        REMOTE_SNAPSHOT: 'badge-primary',
        REMOTE_RELOAD: 'badge-secondary',
        REMOTE_UNLOCK: 'badge-danger',
        UPDATE_EXAMBRO_SETTING: 'badge-dark',
        DELETE_SNAPSHOT_ARCHIVE: 'badge-danger'
    };

    function loadAuditLogs() {
        const act = $('#filter-audit-action').val() || 'all';
        $('#tbody-audit-logs').html('<tr><td colspan="6" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Memuat riwayat aktivitas...</td></tr>');
        $.getJSON(base_url + 'cbtlive/get_audit_logs', { action: act, limit: 60 }, function (res) {
            if (!res || !res.status || !res.logs || res.logs.length === 0) {
                $('#tbody-audit-logs').html('<tr><td colspan="6" class="text-center py-3 text-muted">Belum ada catatan aktivitas pengawas untuk filter ini.</td></tr>');
                return;
            }
            let rows = '';
            res.logs.forEach(function (lg) {
                const badgeCls = auditBadgeMap[lg.action] || 'badge-secondary';
                rows += '<tr>'
                    + '<td class="text-nowrap">' + lg.created_at + '</td>'
                    + '<td><b>' + lg.actor_name + '</b> <span class="badge badge-light border">' + lg.actor_role + '</span></td>'
                    + '<td><span class="badge ' + badgeCls + '">' + lg.action + '</span></td>'
                    + '<td>' + (lg.target_label || '-') + '</td>'
                    + '<td>' + (lg.detail || '-') + '</td>'
                    + '<td class="text-muted">' + (lg.ip_address || '-') + '</td>'
                    + '</tr>';
            });
            $('#tbody-audit-logs').html(rows);
        }).fail(function () {
            $('#tbody-audit-logs').html('<tr><td colspan="6" class="text-center py-3 text-danger">Gagal memuat log aktivitas.</td></tr>');
        });
    }

    $('#card-proctor-audit').on('shown.bs.collapse', loadAuditLogs);
    $('#btn-refresh-audit').on('click', loadAuditLogs);
    $('#filter-audit-action').on('change', loadAuditLogs);
});
</script>

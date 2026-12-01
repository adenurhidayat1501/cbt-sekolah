<?php
defined('BASEPATH') or exit('No direct script access allowed');
?>
<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-7">
                    <h1 class="m-0 font-weight-bold">
                        <i class="fas fa-shield-alt text-danger mr-2"></i><?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8') ?>
                    </h1>
                    <small class="text-muted"><?= htmlspecialchars($subjudul, ENT_QUOTES, 'UTF-8') ?></small>
                </div>
                <div class="col-sm-5 text-sm-right mt-2 mt-sm-0 d-flex flex-wrap justify-content-sm-end align-items-center">
                    <div class="btn-group mr-2 mb-1 mb-sm-0">
                        <button type="button" id="btn-force-logout-dropdown" class="btn btn-danger btn-sm dropdown-toggle font-weight-bold shadow-sm" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-sign-out-alt mr-1"></i> Logout Semua
                        </button>
                        <div class="dropdown-menu dropdown-menu-right shadow">
                            <a class="dropdown-item font-weight-bold text-warning" href="#" onclick="triggerForceLogout('siswa'); return false;">
                                <i class="fas fa-user-graduate mr-1"></i> Logout Semua Siswa
                            </a>
                            <a class="dropdown-item font-weight-bold text-danger" href="#" onclick="triggerForceLogout('all'); return false;">
                                <i class="fas fa-users-slash mr-1"></i> Logout Semua User (Kecuali Saya)
                            </a>
                        </div>
                    </div>
                    <span class="badge badge-light border px-3 py-2">
                        <i class="fas fa-network-wired text-primary mr-1"></i> IP Anda: <b><?= htmlspecialchars($my_ip, ENT_QUOTES, 'UTF-8') ?></b>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- 4 KPI Cards -->
            <div class="row">
                <div class="col-6 col-lg-3 mb-3">
                    <div class="small-box bg-danger shadow-sm mb-0">
                        <div class="inner">
                            <h3 id="stat-hack-today"><?= (int) ($stats['hack_today'] ?? 0) ?></h3>
                            <p class="mb-0">Percobaan Retas Hari Ini</p>
                            <small class="text-white-50">Total: <span id="stat-hack-total"><?= (int) ($stats['hack_total'] ?? 0) ?></span></small>
                        </div>
                        <div class="icon"><i class="fas fa-user-secret"></i></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-3">
                    <div class="small-box bg-warning shadow-sm mb-0">
                        <div class="inner">
                            <h3 id="stat-cheat-today"><?= (int) ($stats['cheat_today'] ?? 0) ?></h3>
                            <p class="mb-0">Pelanggaran Anti-Cheat Hari Ini</p>
                            <small class="text-dark">Total: <span id="stat-cheat-total"><?= (int) ($stats['cheat_total'] ?? 0) ?></span></small>
                        </div>
                        <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-3">
                    <div class="small-box bg-dark shadow-sm mb-0">
                        <div class="inner">
                            <h3 id="stat-blocked-active"><?= (int) ($stats['blocked_active'] ?? 0) ?></h3>
                            <p class="mb-0">IP Diblokir Aktif</p>
                            <small class="text-white-50">Auto-WAF &amp; Manual</small>
                        </div>
                        <div class="icon"><i class="fas fa-ban"></i></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-3">
                    <div class="small-box bg-info shadow-sm mb-0">
                        <div class="inner">
                            <h3 id="stat-unread-alerts"><?= (int) ($stats['unread_alerts'] ?? 0) ?></h3>
                            <p class="mb-0">Alert Belum Dibaca</p>
                            <small class="text-white-50">Severity High &amp; Critical</small>
                        </div>
                        <div class="icon"><i class="fas fa-bell"></i></div>
                    </div>
                </div>
            </div>

            <!-- Main Card Tabs -->
            <div class="card card-outline card-primary my-shadow">
                <div class="card-header p-0 border-bottom-0">
                    <ul class="nav nav-tabs" id="sec-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active font-weight-bold" id="tab-logs-link" data-toggle="pill" href="#tab-logs" role="tab">
                                <i class="fas fa-list-alt mr-1"></i> Log Keamanan &amp; Aktivitas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-firewall-link" data-toggle="pill" href="#tab-firewall" role="tab">
                                <i class="fas fa-fire-alt mr-1 text-danger"></i> Firewall / IP Diblokir
                                <span class="badge badge-danger ml-1" id="badge-blocked-count"><?= count($blocked_ips) ?></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-shield-link" data-toggle="pill" href="#tab-shield" role="tab">
                                <i class="fas fa-shield-virus mr-1 text-success"></i> Status Anti-Hack &amp; Anti-Cheat
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content">
                        <!-- TAB 1: LOG FILTER -->
                        <div class="tab-pane fade show active" id="tab-logs" role="tabpanel">
                            <?= form_open('', ['id' => 'form-sec-filter', 'class' => 'mb-3']) ?>
                            <div class="row">
                                <div class="col-md-2 col-6 mb-2">
                                    <label class="small font-weight-bold mb-1">Kategori</label>
                                    <select id="flt-category" name="category" class="form-control form-control-sm">
                                        <option value="ALL">Semua Kategori</option>
                                        <option value="HACK">HACK (Serangan)</option>
                                        <option value="CHEAT">CHEAT (Kecurangan)</option>
                                        <option value="AUTH">AUTH (Login)</option>
                                        <option value="SYSTEM">SYSTEM</option>
                                    </select>
                                </div>
                                <div class="col-md-2 col-6 mb-2">
                                    <label class="small font-weight-bold mb-1">Tingkat (Severity)</label>
                                    <select id="flt-severity" name="severity" class="form-control form-control-sm">
                                        <option value="all">Semua Tingkat</option>
                                        <option value="critical">Critical</option>
                                        <option value="high">High</option>
                                        <option value="medium">Medium</option>
                                        <option value="low">Low</option>
                                    </select>
                                </div>
                                <div class="col-md-2 col-6 mb-2">
                                    <label class="small font-weight-bold mb-1">Jenis Event</label>
                                    <select id="flt-event" name="event_type" class="form-control form-control-sm">
                                        <option value="ALL">Semua Event</option>
                                        <?php if (!empty($stats['event_types'])) : ?>
                                            <?php foreach ($stats['event_types'] as $ev) : ?>
                                                <option value="<?= htmlspecialchars($ev, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($ev, ENT_QUOTES, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="col-md-2 col-6 mb-2">
                                    <label class="small font-weight-bold mb-1">Dari Tanggal</label>
                                    <input type="date" id="flt-date-from" name="date_from" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-2 col-6 mb-2">
                                    <label class="small font-weight-bold mb-1">Sampai Tanggal</label>
                                    <input type="date" id="flt-date-to" name="date_to" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-2 col-6 mb-2">
                                    <label class="small font-weight-bold mb-1">Baris/Halaman</label>
                                    <select id="flt-limit" name="limit" class="form-control form-control-sm">
                                        <option value="25">25</option>
                                        <option value="50" selected>50</option>
                                        <option value="100">100</option>
                                        <option value="200">200</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row align-items-end">
                                <div class="col-md-5 mb-2">
                                    <label class="small font-weight-bold mb-1">Cari User / IP / Endpoint / Detail</label>
                                    <input type="text" id="flt-search" name="search" class="form-control form-control-sm" placeholder="Ketik username, nama siswa, IP address, atau isi detail...">
                                </div>
                                <div class="col-md-7 mb-2 d-flex flex-wrap gap-1 justify-content-md-end">
                                    <button type="submit" class="btn btn-primary btn-sm mr-1 mb-1">
                                        <i class="fas fa-filter mr-1"></i> Terapkan Filter
                                    </button>
                                    <button type="button" id="btn-reset-filter" class="btn btn-default btn-sm mr-1 mb-1">
                                        <i class="fas fa-undo mr-1"></i> Reset
                                    </button>
                                    <button type="button" id="btn-export-csv" class="btn btn-success btn-sm mr-1 mb-1">
                                        <i class="fas fa-file-csv mr-1"></i> Export CSV
                                    </button>
                                    <button type="button" id="btn-mark-all-read" class="btn btn-info btn-sm mr-1 mb-1">
                                        <i class="fas fa-check-double mr-1"></i> Tandai Semua Dibaca
                                    </button>
                                    <div class="btn-group mb-1">
                                        <button type="button" class="btn btn-outline-danger btn-sm dropdown-toggle" data-toggle="dropdown">
                                            <i class="fas fa-trash-alt mr-1"></i> Bersihkan
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-right">
                                            <a class="dropdown-item" href="#" onclick="clearSecurityLogs('30days'); return false;">Hapus Log &gt; 30 Hari</a>
                                            <a class="dropdown-item text-danger" href="#" onclick="clearSecurityLogs('all'); return false;">Kosongkan Semua Log</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?= form_close() ?>

                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-hover mb-2" id="tbl-security-logs">
                                    <thead class="thead-light">
                                    <tr>
                                        <th width="13%">Waktu</th>
                                        <th width="14%">Kategori / Event</th>
                                        <th width="9%" class="text-center">Severity</th>
                                        <th width="17%">Akun / Pelaku</th>
                                        <th width="13%">IP Address</th>
                                        <th>Detail &amp; Endpoint</th>
                                        <th width="10%" class="text-center">Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody id="tbody-security-logs">
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">Memuat log keamanan...</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center mt-2">
                                <small class="text-muted" id="sec-log-info">Menampilkan 0 data</small>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-default" id="btn-prev-page" disabled>&laquo; Sebelumnya</button>
                                    <span class="btn btn-default disabled" id="sec-page-label">Hal 1</span>
                                    <button type="button" class="btn btn-default" id="btn-next-page" disabled>Berikutnya &raquo;</button>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: FIREWALL / BLOCKED IP -->
                        <div class="tab-pane fade" id="tab-firewall" role="tabpanel">
                            <div class="row">
                                <div class="col-lg-4 mb-3">
                                    <div class="card border">
                                        <div class="card-header bg-light font-weight-bold">
                                            <i class="fas fa-ban text-danger mr-1"></i> Blokir IP Manual
                                        </div>
                                        <div class="card-body">
                                            <?= form_open('', ['id' => 'form-block-ip']) ?>
                                            <div class="form-group mb-2">
                                                <label class="small font-weight-bold mb-1">Alamat IP</label>
                                                <input type="text" id="block-ip-input" name="ip_address" class="form-control form-control-sm" placeholder="Contoh: 103.120.xxx.xxx" required>
                                            </div>
                                            <div class="form-group mb-2">
                                                <label class="small font-weight-bold mb-1">Durasi Blokir</label>
                                                <select name="duration_minutes" class="form-control form-control-sm">
                                                    <option value="30">30 Menit</option>
                                                    <option value="60" selected>1 Jam</option>
                                                    <option value="1440">24 Jam</option>
                                                    <option value="0">Permanen (Sampai Dibuka)</option>
                                                </select>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label class="small font-weight-bold mb-1">Alasan</label>
                                                <input type="text" name="reason" class="form-control form-control-sm" placeholder="Misal: Percobaan SQL Injection">
                                            </div>
                                            <button type="submit" class="btn btn-danger btn-sm btn-block">
                                                <i class="fas fa-shield-alt mr-1"></i> Blokir IP Sekarang
                                            </button>
                                            <?= form_close() ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-8">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered table-hover">
                                            <thead class="thead-light">
                                            <tr>
                                                <th>IP Address</th>
                                                <th>Alasan</th>
                                                <th>Oleh</th>
                                                <th>Waktu Blokir</th>
                                                <th>Kedaluwarsa</th>
                                                <th class="text-center">Aksi</th>
                                            </tr>
                                            </thead>
                                            <tbody id="tbody-blocked-ips">
                                            <?php if (!empty($blocked_ips)) : ?>
                                                <?php foreach ($blocked_ips as $bip) : ?>
                                                    <tr>
                                                        <td><code><?= htmlspecialchars($bip->ip_address, ENT_QUOTES, 'UTF-8') ?></code></td>
                                                        <td class="text-sm"><?= htmlspecialchars($bip->reason, ENT_QUOTES, 'UTF-8') ?></td>
                                                        <td class="text-sm"><?= htmlspecialchars($bip->blocked_by, ENT_QUOTES, 'UTF-8') ?></td>
                                                        <td class="text-sm"><?= htmlspecialchars($bip->blocked_at, ENT_QUOTES, 'UTF-8') ?></td>
                                                        <td class="text-sm"><?= !empty($bip->expires_at) ? htmlspecialchars($bip->expires_at, ENT_QUOTES, 'UTF-8') : '<span class="badge badge-danger">Permanen</span>' ?></td>
                                                        <td class="text-center">
                                                            <button type="button" class="btn btn-success btn-xs" onclick="unblockIpAddress('<?= htmlspecialchars($bip->ip_address, ENT_QUOTES, 'UTF-8') ?>')">
                                                                <i class="fas fa-unlock mr-1"></i> Buka Blokir
                                                            </button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else : ?>
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted py-3">Tidak ada IP yang sedang diblokir.</td>
                                                </tr>
                                            <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 3: PROTECTION STATUS & TEST -->
                        <div class="tab-pane fade" id="tab-shield" role="tabpanel">
                            <div class="row">
                                <div class="col-md-7 mb-3">
                                    <h6 class="font-weight-bold mb-2">Layer Proteksi Aktif SADUCI CBT</h6>
                                    <ul class="list-group list-group-sm">
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><b>WAF Anti-Hack Hook</b> (Deteksi SQLi, XSS, Path Traversal, Scanner Bot)</span>
                                            <span class="badge badge-success">AKTIF (Zero-DB Idle)</span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><b>Auto-Block Firewall</b> (Blokir otomatis PERMANEN langsung pada serangan pertama sampai dibuka manual oleh Admin)</span>
                                            <span class="badge badge-success">AKTIF</span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><b>Brute-Force Login Guard</b> (Deteksi gagal login beruntun &amp; auto-blokir 30 menit)</span>
                                            <span class="badge badge-success">AKTIF</span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><b>Anti-Tampering Jawaban</b> (Validasi kecocokan ID siswa saat simpan jawaban)</span>
                                            <span class="badge badge-success">AKTIF</span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><b>Anti-Cheat Layar Ujian</b> (Pindah Tab, Copy/Cut/Paste, Klik Kanan, DevTools, Split-Screen)</span>
                                            <span class="badge badge-success">AKTIF</span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><b>Bel Notifikasi Admin Real-Time</b> (Via file statis ringan <code>sec_alert_ver.txt</code>)</span>
                                            <span class="badge badge-success">AKTIF</span>
                                        </li>
                                    </ul>
                                </div>

                                <div class="col-md-5 mb-3">
                                    <div class="card border h-100">
                                        <div class="card-header bg-light font-weight-bold">
                                            <i class="fab fa-whatsapp text-success mr-1"></i> Notifikasi WhatsApp Admin
                                        </div>
                                        <div class="card-body">
                                            <?php
                                            $waActive = !empty($wa_setting) && !empty($wa_setting->status) && !empty($wa_setting->api_token);
                                            $waTarget = !empty($wa_setting->target_admin) ? $wa_setting->target_admin : ($wa_setting->target_group ?? '');
                                            ?>
                                            <p class="mb-2">
                                                Status Bot WA:
                                                <?php if ($waActive && $waTarget !== '') : ?>
                                                    <span class="badge badge-success">Terhubung</span>
                                                <?php else : ?>
                                                    <span class="badge badge-warning">Belum Aktif / Token Kosong</span>
                                                <?php endif; ?>
                                            </p>
                                            <p class="small text-muted mb-3">
                                                Tujuan Alert: <code><?= $waTarget !== '' ? htmlspecialchars($waTarget, ENT_QUOTES, 'UTF-8') : '-' ?></code><br>
                                                Setiap percobaan retas (<code>HACK</code>), brute-force login, manipulasi jawaban, DevTools, atau split-screen akan otomatis mengirim notifikasi ke bel web &amp; WhatsApp Admin (cooldown 3 menit agar tidak spam).
                                            </p>
                                            <button type="button" id="btn-test-sec-alert" class="btn btn-primary btn-sm mb-2">
                                                <i class="fas fa-bell mr-1"></i> Kirim Tes Notifikasi Admin
                                            </button>
                                            <a href="<?= base_url('cbtwa') ?>" class="btn btn-outline-success btn-sm mb-2">
                                                <i class="fab fa-whatsapp mr-1"></i> Atur WhatsApp Bot
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    var currentSecPage = 1;
    var lastSecTotal = 0;
    var lastSecLimit = 50;

    function getSecCsrfData() {
        var data = {};
        var $csrf = $('#form-sec-filter').find('input[type="hidden"]').first();
        if ($csrf.length && $csrf.attr('name')) {
            data[$csrf.attr('name')] = $csrf.val();
        }
        return data;
    }

    function escSec(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getFilterPayload(page) {
        var data = getSecCsrfData();
        data.category = $('#flt-category').val();
        data.severity = $('#flt-severity').val();
        data.event_type = $('#flt-event').val();
        data.date_from = $('#flt-date-from').val();
        data.date_to = $('#flt-date-to').val();
        data.search = $('#flt-search').val();
        data.limit = $('#flt-limit').val();
        data.page = page || 1;
        return data;
    }

    function renderSecStats(stats) {
        if (!stats) return;
        $('#stat-hack-today').text(stats.hack_today || 0);
        $('#stat-hack-total').text(stats.hack_total || 0);
        $('#stat-cheat-today').text(stats.cheat_today || 0);
        $('#stat-cheat-total').text(stats.cheat_total || 0);
        $('#stat-blocked-active').text(stats.blocked_active || 0);
        $('#stat-unread-alerts').text(stats.unread_alerts || 0);
        $('#badge-blocked-count').text(stats.blocked_active || 0);

        if (Array.isArray(stats.event_types)) {
            var currentEv = $('#flt-event').val();
            var opts = '<option value="ALL">Semua Event</option>';
            stats.event_types.forEach(function (ev) {
                var sel = (ev === currentEv) ? ' selected' : '';
                opts += '<option value="' + escSec(ev) + '"' + sel + '>' + escSec(ev) + '</option>';
            });
            $('#flt-event').html(opts);
        }
    }

    function loadSecurityLogs(page) {
        currentSecPage = page || 1;
        $('#tbody-security-logs').html('<tr><td colspan="7" class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat data log...</td></tr>');

        $.ajax({
            url: base_url + 'cbtsecurity/get_logs',
            type: 'POST',
            dataType: 'JSON',
            data: getFilterPayload(currentSecPage),
            success: function (res) {
                if (!res || !res.status) {
                    $('#tbody-security-logs').html('<tr><td colspan="7" class="text-center text-danger py-4">Gagal memuat log keamanan.</td></tr>');
                    return;
                }
                renderSecStats(res.stats);
                lastSecTotal = parseInt(res.total || 0, 10);
                lastSecLimit = parseInt(res.limit || 50, 10);

                var rows = res.rows || [];
                if (rows.length === 0) {
                    $('#tbody-security-logs').html('<tr><td colspan="7" class="text-center text-muted py-4">Tidak ada log yang sesuai dengan filter.</td></tr>');
                } else {
                    var html = '';
                    rows.forEach(function (r) {
                        var catCls = 'badge-secondary';
                        if (r.category === 'HACK') catCls = 'badge-danger';
                        else if (r.category === 'CHEAT') catCls = 'badge-warning';
                        else if (r.category === 'AUTH') catCls = 'badge-info';

                        var sevCls = 'badge-light border';
                        if (r.severity === 'critical') sevCls = 'badge-danger';
                        else if (r.severity === 'high') sevCls = 'badge-warning';
                        else if (r.severity === 'medium') sevCls = 'badge-primary';

                        var rowCls = (Number(r.is_read) === 0 && (r.severity === 'high' || r.severity === 'critical')) ? 'table-danger' : '';
                        var actor = r.actor_name ? (escSec(r.actor_name) + (r.username ? '<br><small class="text-muted">' + escSec(r.username) + ' &bull; ' + escSec(r.actor_role) + '</small>' : '')) : ('<span class="text-muted">' + escSec(r.username || r.actor_role || 'Guest') + '</span>');

                        var canBlock = r.ip_address && r.ip_address !== '127.0.0.1' && r.ip_address !== '::1' && r.category !== 'SYSTEM' && r.actor_role !== 'Admin';
                        var blockBtn = canBlock
                            ? '<button type="button" class="btn btn-outline-danger btn-xs" onclick="quickBlockIp(\'' + escSec(r.ip_address) + '\', \'' + escSec(r.event_type) + '\')"><i class="fas fa-ban"></i> Blokir</button>'
                            : '<span class="text-muted small">-</span>';

                        html += '<tr class="' + rowCls + '">' +
                            '<td class="text-nowrap small">' + escSec(r.created_at) + '</td>' +
                            '<td><span class="badge ' + catCls + '">' + escSec(r.category) + '</span><br><code class="small">' + escSec(r.event_type) + '</code></td>' +
                            '<td class="text-center"><span class="badge ' + sevCls + ' text-uppercase">' + escSec(r.severity) + '</span></td>' +
                            '<td class="small">' + actor + '</td>' +
                            '<td><code class="small">' + escSec(r.ip_address || '-') + '</code></td>' +
                            '<td class="small"><div class="text-dark">' + escSec(r.detail) + '</div>' + (r.request_uri ? '<div class="text-muted text-truncate" style="max-width:340px;" title="' + escSec(r.request_uri) + '">' + escSec(r.request_uri) + '</div>' : '') + '</td>' +
                            '<td class="text-center">' + blockBtn + '</td>' +
                            '</tr>';
                    });
                    $('#tbody-security-logs').html(html);
                }

                var startIdx = lastSecTotal === 0 ? 0 : ((currentSecPage - 1) * lastSecLimit) + 1;
                var endIdx = Math.min(currentSecPage * lastSecLimit, lastSecTotal);
                var totalPages = Math.max(1, Math.ceil(lastSecTotal / lastSecLimit));
                $('#sec-log-info').text('Menampilkan ' + startIdx + ' - ' + endIdx + ' dari ' + lastSecTotal + ' log');
                $('#sec-page-label').text('Hal ' + currentSecPage + ' / ' + totalPages);
                $('#btn-prev-page').prop('disabled', currentSecPage <= 1);
                $('#btn-next-page').prop('disabled', currentSecPage >= totalPages);
            },
            error: function () {
                $('#tbody-security-logs').html('<tr><td colspan="7" class="text-center text-danger py-4">Terjadi kesalahan koneksi saat memuat log.</td></tr>');
            }
        });
    }

    function renderBlockedIpsTable(items) {
        if (!Array.isArray(items) || items.length === 0) {
            $('#tbody-blocked-ips').html('<tr><td colspan="6" class="text-center text-muted py-3">Tidak ada IP yang sedang diblokir.</td></tr>');
            $('#stat-blocked-active').text('0');
            $('#badge-blocked-count').text('0');
            return;
        }
        var html = '';
        items.forEach(function (bip) {
            html += '<tr>' +
                '<td><code>' + escSec(bip.ip_address) + '</code></td>' +
                '<td class="text-sm">' + escSec(bip.reason) + '</td>' +
                '<td class="text-sm">' + escSec(bip.blocked_by) + '</td>' +
                '<td class="text-sm">' + escSec(bip.blocked_at) + '</td>' +
                '<td class="text-sm">' + (bip.expires_at ? escSec(bip.expires_at) : '<span class="badge badge-danger">Permanen</span>') + '</td>' +
                '<td class="text-center"><button type="button" class="btn btn-success btn-xs" onclick="unblockIpAddress(\'' + escSec(bip.ip_address) + '\')"><i class="fas fa-unlock mr-1"></i> Buka Blokir</button></td>' +
                '</tr>';
        });
        $('#tbody-blocked-ips').html(html);
        $('#stat-blocked-active').text(items.length);
        $('#badge-blocked-count').text(items.length);
    }

    function quickBlockIp(ip, reason) {
        swal.fire({
            title: 'Blokir IP ' + ip + '?',
            text: 'IP ini akan diblokir selama 60 menit (' + reason + ').',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Blokir!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.value) return;
            var data = getSecCsrfData();
            data.ip_address = ip;
            data.reason = 'Blokir dari Log: ' + reason;
            data.duration_minutes = 60;
            $.ajax({
                url: base_url + 'cbtsecurity/block_ip',
                type: 'POST',
                dataType: 'JSON',
                data: data,
                success: function (res) {
                    if (res && res.status) {
                        showSuccessToast(res.message);
                        renderBlockedIpsTable(res.blocked_ips);
                        loadSecurityLogs(currentSecPage);
                    } else {
                        showDangerToast((res && res.message) ? res.message : 'Gagal memblokir IP');
                    }
                }
            });
        });
    }

    function unblockIpAddress(ip) {
        var data = getSecCsrfData();
        data.ip_address = ip;
        $.ajax({
            url: base_url + 'cbtsecurity/unblock_ip',
            type: 'POST',
            dataType: 'JSON',
            data: data,
            success: function (res) {
                if (res && res.status) {
                    showSuccessToast(res.message);
                    renderBlockedIpsTable(res.blocked_ips);
                } else {
                    showDangerToast((res && res.message) ? res.message : 'Gagal membuka blokir IP');
                }
            }
        });
    }

    function triggerForceLogout(scope) {
        var isSiswaOnly = scope === 'siswa';
        var titleTxt = isSiswaOnly ? 'Logout Semua Siswa?' : 'Logout Semua User?';
        var descTxt = isSiswaOnly
            ? 'Semua siswa yang sedang login akan otomatis dikeluarkan pada request berikutnya dan wajib login ulang. Guru & Admin tetap aktif.'
            : 'Seluruh Siswa, Guru, dan Admin lain akan langsung dikeluarkan (hanya sesi Anda saat ini yang tetap login).';

        swal.fire({
            title: titleTxt,
            text: descTxt,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Logout Semua!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.value) return;
            var data = getSecCsrfData();
            data.scope = scope;
            swal.fire({
                text: 'Memproses logout massal...',
                allowOutsideClick: false,
                onOpen: function () { swal.showLoading(); }
            });
            $.ajax({
                url: base_url + 'cbtsecurity/force_logout_all',
                type: 'POST',
                dataType: 'JSON',
                data: data,
                success: function (res) {
                    if (res && res.status) {
                        swal.fire('Berhasil', res.message, 'success');
                        loadSecurityLogs(1);
                    } else {
                        swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menjalankan logout semua.', 'error');
                    }
                },
                error: function () {
                    swal.fire('Error', 'Terjadi kesalahan koneksi ke server.', 'error');
                }
            });
        });
    }

    function clearSecurityLogs(mode) {
        var msg = mode === '30days' ? 'Hapus log keamanan yang lebih lama dari 30 hari?' : 'Kosongkan SELURUH riwayat log keamanan?';
        swal.fire({
            title: 'Konfirmasi',
            text: msg,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.value) return;
            var data = getSecCsrfData();
            data.mode = mode;
            $.ajax({
                url: base_url + 'cbtsecurity/clear_logs',
                type: 'POST',
                dataType: 'JSON',
                data: data,
                success: function (res) {
                    if (res && res.status) {
                        showSuccessToast(res.message);
                        loadSecurityLogs(1);
                    } else {
                        showDangerToast((res && res.message) ? res.message : 'Gagal menghapus log');
                    }
                }
            });
        });
    }

    $(document).ready(function () {
        loadSecurityLogs(1);

        $('#form-sec-filter').on('submit', function (e) {
            e.preventDefault();
            loadSecurityLogs(1);
        });

        $('#flt-category, #flt-severity, #flt-event, #flt-limit').on('change', function () {
            loadSecurityLogs(1);
        });

        $('#btn-reset-filter').on('click', function () {
            $('#form-sec-filter')[0].reset();
            $('#flt-category').val('ALL');
            $('#flt-severity').val('all');
            $('#flt-event').val('ALL');
            $('#flt-limit').val('50');
            loadSecurityLogs(1);
        });

        $('#btn-prev-page').on('click', function () {
            if (currentSecPage > 1) loadSecurityLogs(currentSecPage - 1);
        });

        $('#btn-next-page').on('click', function () {
            loadSecurityLogs(currentSecPage + 1);
        });

        $('#btn-export-csv').on('click', function () {
            var params = $.param({
                category: $('#flt-category').val(),
                severity: $('#flt-severity').val(),
                event_type: $('#flt-event').val(),
                date_from: $('#flt-date-from').val(),
                date_to: $('#flt-date-to').val(),
                search: $('#flt-search').val()
            });
            window.location.href = base_url + 'cbtsecurity/export_csv?' + params;
        });

        $('#btn-mark-all-read').on('click', function () {
            $.ajax({
                url: base_url + 'cbtsecurity/mark_read',
                type: 'POST',
                dataType: 'JSON',
                data: getSecCsrfData(),
                success: function (res) {
                    if (res && res.status) {
                        showSuccessToast('Semua alert ditandai sudah dibaca.');
                        $('#sec-alert-badge').addClass('d-none').text('0');
                        loadSecurityLogs(currentSecPage);
                    }
                }
            });
        });

        $('#form-block-ip').on('submit', function (e) {
            e.preventDefault();
            $.ajax({
                url: base_url + 'cbtsecurity/block_ip',
                type: 'POST',
                dataType: 'JSON',
                data: $(this).serialize(),
                success: function (res) {
                    if (res && res.status) {
                        showSuccessToast(res.message);
                        $('#block-ip-input').val('');
                        renderBlockedIpsTable(res.blocked_ips);
                        loadSecurityLogs(1);
                    } else {
                        swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal memblokir IP', 'error');
                    }
                }
            });
        });

        $('#btn-test-sec-alert').on('click', function () {
            var $btn = $(this);
            $btn.prop('disabled', true);
            $.ajax({
                url: base_url + 'cbtsecurity/test_alert',
                type: 'POST',
                dataType: 'JSON',
                data: getSecCsrfData(),
                success: function (res) {
                    $btn.prop('disabled', false);
                    if (res && res.status) {
                        swal.fire('Tes Alert Terkirim', res.message, 'success');
                        loadSecurityLogs(1);
                        if (typeof checkSecurityBellAlerts === 'function') {
                            checkSecurityBellAlerts(true);
                        }
                    } else {
                        swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal mengirim tes alert.', 'error');
                    }
                },
                error: function () {
                    $btn.prop('disabled', false);
                    showDangerToast('Gagal menghubungi server.');
                }
            });
        });
    });
</script>

<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller Cbtsecurity
 * Pusat Keamanan & Log (Filterable Log, Anti-Hack WAF, Anti-Cheat, Firewall Blokir IP, & Notifikasi Admin).
 * Khusus Administrator.
 */
class Cbtsecurity extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            if ($this->input->is_ajax_request()) {
                $this->output->set_status_header(401);
                $this->output_json(['status' => false, 'message' => 'Sesi berakhir. Silakan login kembali.']);
                exit();
            }
            redirect('auth');
        } elseif (!$this->ion_auth->is_admin()) {
            if ($this->input->is_ajax_request()) {
                $this->output->set_status_header(403);
                $this->output_json(['status' => false, 'message' => 'Hanya Administrator yang berhak mengakses Pusat Keamanan.']);
                exit();
            }
            show_error('Hanya Administrator yang diberi hak untuk mengakses halaman ini, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
        }

        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Security_model', 'security_log');
    }

    public function output_json($data, $encode = true) {
        if ($encode) {
            $data = json_encode($data);
        }
        $this->output->set_content_type('application/json')->set_output($data);
    }

    public function index() {
        $user = $this->ion_auth->user()->row();
        $this->load->model('Wa_model', 'wa');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();

        $data = [
            'user' => $user,
            'profile' => $this->dashboard->getProfileAdmin($user->id),
            'judul' => 'Keamanan & Log',
            'subjudul' => 'Log Aktivitas, Anti-Hack WAF & Anti-Cheat',
            'setting' => $this->dashboard->getSetting(),
            'tp' => $this->dashboard->getTahun(),
            'tp_active' => $tp,
            'smt' => $this->dashboard->getSemester(),
            'smt_active' => $smt,
            'stats' => $this->security_log->getSummaryStats(),
            'blocked_ips' => $this->security_log->getBlockedIps(),
            'wa_setting' => $this->wa->getSetting(),
            'my_ip' => $this->input->ip_address(),
        ];

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt/security/data');
        $this->load->view('_templates/dashboard/_footer');
    }

    private function extractFilters($source = 'post') {
        $fn = $source === 'get' ? 'get' : 'post';
        $page = max(1, (int) ($this->input->$fn('page') ?: 1));
        $limit = max(10, min(200, (int) ($this->input->$fn('limit') ?: 50)));
        return [
            'category' => trim((string) $this->input->$fn('category', true)),
            'severity' => trim((string) $this->input->$fn('severity', true)),
            'event_type' => trim((string) $this->input->$fn('event_type', true)),
            'date_from' => trim((string) $this->input->$fn('date_from', true)),
            'date_to' => trim((string) $this->input->$fn('date_to', true)),
            'search' => trim((string) $this->input->$fn('search', true)),
            'limit' => $limit,
            'offset' => ($page - 1) * $limit,
            'page' => $page,
        ];
    }

    public function get_logs() {
        $source = $this->input->method() === 'post' ? 'post' : 'get';
        $filters = $this->extractFilters($source);
        $res = $this->security_log->getFilteredLogs($filters);
        $stats = $this->security_log->getSummaryStats();

        $this->output_json([
            'status' => true,
            'rows' => $res['rows'],
            'total' => $res['total'],
            'page' => $filters['page'],
            'limit' => $filters['limit'],
            'stats' => $stats,
        ]);
    }

    public function export_csv() {
        $filters = $this->extractFilters('get');
        $filters['limit'] = 500;
        $filters['offset'] = 0;
        $res = $this->security_log->getFilteredLogs($filters);

        $filename = 'saduci_security_log_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Waktu', 'Kategori', 'Event', 'Severity', 'Username', 'Nama', 'Role', 'IP Address', 'Endpoint', 'Detail']);

        foreach ($res['rows'] as $row) {
            fputcsv($out, [
                $row->id_log,
                $row->created_at,
                $row->category,
                $row->event_type,
                $row->severity,
                $row->username,
                $row->actor_name,
                $row->actor_role,
                $row->ip_address,
                $row->request_uri,
                $row->detail,
            ]);
        }
        fclose($out);
    }

    public function unread_alerts() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        $alerts = $this->security_log->getUnreadAlerts(8);
        $ver = $this->security_log->syncAlertVersionFile();
        $parts = explode(':', $ver);
        $unreadCount = isset($parts[0]) ? (int) $parts[0] : count($alerts);

        $this->output_json([
            'status' => true,
            'unread_count' => $unreadCount,
            'ver' => $ver,
            'alerts' => $alerts,
        ]);
    }

    public function mark_read() {
        $idLog = (int) $this->input->post('id_log');
        if ($idLog > 0) {
            $ok = $this->security_log->markRead($idLog);
        } else {
            $ok = $this->security_log->markAllRead();
        }
        $this->output_json(['status' => (bool) $ok]);
    }

    public function block_ip() {
        $ip = trim((string) $this->input->post('ip_address', true));
        $reason = trim((string) $this->input->post('reason', true));
        $durationMin = (int) $this->input->post('duration_minutes');
        if ($durationMin < 0) {
            $durationMin = 0;
        }

        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            $this->output_json(['status' => false, 'message' => 'Format alamat IP tidak valid.']);
            return;
        }

        $myIp = (string) $this->input->ip_address();
        if ($ip === '127.0.0.1' || $ip === '::1' || ($myIp !== '' && $ip === $myIp)) {
            $this->output_json(['status' => false, 'message' => 'Tidak dapat memblokir IP localhost atau IP Anda sendiri (' . $ip . ').']);
            return;
        }

        $user = $this->ion_auth->user()->row();
        $actor = $user ? $user->username : 'Admin';
        $ok = $this->security_log->blockIp($ip, $reason ?: 'Diblokir manual oleh Admin', $actor, $durationMin);
        if ($ok) {
            $durText = $durationMin > 0 ? "{$durationMin} menit" : 'Permanen';
            $this->security_log->logEvent('SYSTEM', 'IP_BLOCKED', 'medium', "Admin memblokir IP {$ip} ({$durText}). Alasan: " . ($reason ?: '-'), [], false);
        }

        $this->output_json([
            'status' => (bool) $ok,
            'message' => $ok ? "IP {$ip} berhasil diblokir." : 'Gagal memblokir IP.',
            'blocked_ips' => $this->security_log->getBlockedIps(),
        ]);
    }

    public function unblock_ip() {
        $ip = trim((string) $this->input->post('ip_address', true));
        if ($ip === '') {
            $this->output_json(['status' => false, 'message' => 'IP kosong.']);
            return;
        }

        $ok = $this->security_log->unblockIp($ip);
        if ($ok) {
            $this->security_log->logEvent('SYSTEM', 'IP_UNBLOCKED', 'low', "Admin membuka blokir IP {$ip}.", [], false);
        }
        $this->output_json([
            'status' => (bool) $ok,
            'message' => $ok ? "Blokir IP {$ip} berhasil dibuka." : 'Gagal membuka blokir IP.',
            'blocked_ips' => $this->security_log->getBlockedIps(),
        ]);
    }

    public function clear_logs() {
        $mode = trim((string) $this->input->post('mode', true));
        $daysOld = $mode === '30days' ? 30 : 0;
        $ok = $this->security_log->clearLogs($daysOld);
        $this->output_json([
            'status' => (bool) $ok,
            'message' => $ok
                ? ($daysOld > 0 ? 'Log lebih dari 30 hari berhasil dihapus.' : 'Seluruh log keamanan berhasil dibersihkan.')
                : 'Gagal membersihkan log.',
        ]);
    }

    public function test_alert() {
        $idLog = $this->security_log->logEvent(
            'SYSTEM',
            'TEST_SECURITY_ALERT',
            'high',
            'Simulasi notifikasi peringatan keamanan Admin (Web Bell + WhatsApp Admin).',
            [],
            true
        );

        $this->output_json([
            'status' => (bool) $idLog,
            'message' => $idLog
                ? 'Tes notifikasi berhasil dibuat! Periksa ikon bel di navbar atas & WhatsApp Admin (jika aktif).'
                : 'Gagal membuat tes notifikasi.',
        ]);
    }

    public function force_logout_all() {
        $scope = ($this->input->post('scope', true) === 'siswa') ? 'siswa' : 'all';
        $user = $this->ion_auth->user()->row();
        $adminId = $user ? (int) $user->id : 0;
        $currentSessId = function_exists('session_id') ? (string) session_id() : '';

        $res = $this->security_log->forceLogout($scope, $adminId, $currentSessId);

        // Pastikan sesi Admin yang menekan tombol tetap aktif dan tidak ikut ter-logout
        $this->session->set_userdata([
            'login_epoch' => ((int) $res['epoch']) + 1,
            'login_role' => 'admin',
        ]);

        $scopeLabel = $scope === 'siswa' ? 'Seluruh Siswa' : 'Seluruh User (Siswa, Guru & Admin lain)';
        $this->security_log->logEvent(
            'SYSTEM',
            'FORCE_LOGOUT_ALL',
            'medium',
            "Admin melakukan Logout Semua untuk target: {$scopeLabel}.",
            [],
            false
        );

        $this->output_json([
            'status' => true,
            'message' => $scope === 'siswa'
                ? 'Berhasil! Seluruh siswa dipaksa logout & harus login ulang pada permintaan berikutnya.'
                : 'Berhasil! Seluruh user (kecuali sesi Anda saat ini) telah dipaksa logout.',
            'detail' => $res,
        ]);
    }
}

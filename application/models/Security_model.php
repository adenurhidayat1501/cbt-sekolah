<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Model Security_model
 * Manajemen Log Keamanan (Anti-Hack & Anti-Cheat), Firewall Blokir IP,
 * serta notifikasi real-time ke Admin (Bel Navbar Web + WhatsApp).
 */
class Security_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->initTables();
    }

    private function initTables() {
        $flagFile = APPPATH . 'cache/.security_schema_v1.ok';
        if (is_file($flagFile)) {
            return;
        }

        if (!$this->db->table_exists('cbt_security_log')) {
            $sql = "CREATE TABLE IF NOT EXISTS `cbt_security_log` (
                `id_log` int(11) NOT NULL AUTO_INCREMENT,
                `created_at` datetime NOT NULL,
                `category` varchar(30) NOT NULL DEFAULT 'SYSTEM',
                `event_type` varchar(50) NOT NULL DEFAULT '',
                `severity` varchar(20) NOT NULL DEFAULT 'low',
                `username` varchar(100) NOT NULL DEFAULT '',
                `actor_name` varchar(150) NOT NULL DEFAULT '',
                `actor_role` varchar(30) NOT NULL DEFAULT 'Guest',
                `ip_address` varchar(45) NOT NULL DEFAULT '',
                `request_uri` varchar(500) NOT NULL DEFAULT '',
                `user_agent` varchar(300) NOT NULL DEFAULT '',
                `detail` text NULL,
                `is_read` tinyint(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id_log`),
                KEY `idx_sec_created` (`created_at`),
                KEY `idx_sec_cat_sev` (`category`, `severity`),
                KEY `idx_sec_ip` (`ip_address`),
                KEY `idx_sec_unread` (`is_read`, `severity`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            $this->db->query($sql);
        }

        if (!$this->db->table_exists('cbt_blocked_ip')) {
            $sqlBlock = "CREATE TABLE IF NOT EXISTS `cbt_blocked_ip` (
                `id_block` int(11) NOT NULL AUTO_INCREMENT,
                `ip_address` varchar(45) NOT NULL,
                `reason` varchar(255) NOT NULL DEFAULT '',
                `blocked_by` varchar(100) NOT NULL DEFAULT 'Admin',
                `blocked_at` datetime NOT NULL,
                `expires_at` datetime NULL DEFAULT NULL,
                PRIMARY KEY (`id_block`),
                UNIQUE KEY `uq_blocked_ip` (`ip_address`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            $this->db->query($sqlBlock);
        }

        @file_put_contents($flagFile, date('Y-m-d H:i:s'));
        $this->syncBlockedIpsCache();
        $this->syncAlertVersionFile();
    }

    public function syncBlockedIpsCache() {
        $now = date('Y-m-d H:i:s');
        $this->db->where('expires_at IS NOT NULL', null, false)
            ->where('expires_at <=', $now)
            ->delete('cbt_blocked_ip');

        $rows = $this->db->get('cbt_blocked_ip')->result();
        $map = [];
        foreach ($rows as $row) {
            $expiresTs = !empty($row->expires_at) ? (int) strtotime($row->expires_at) : 0;
            if ($expiresTs === 0 || $expiresTs > time()) {
                $map[$row->ip_address] = [
                    'expires' => $expiresTs,
                    'reason' => (string) $row->reason,
                ];
            }
        }

        if (!is_dir(APPPATH . 'cache')) {
            @mkdir(APPPATH . 'cache', 0775, true);
        }
        @file_put_contents(APPPATH . 'cache/blocked_ips.json', json_encode($map), LOCK_EX);
        return $map;
    }

    public function syncAlertVersionFile() {
        $row = $this->db->select('COUNT(*) AS unread_cnt, MAX(id_log) AS max_id', false)
            ->from('cbt_security_log')
            ->where('is_read', 0)
            ->where_in('severity', ['high', 'critical'])
            ->get()
            ->row();

        $cnt = $row ? (int) ($row->unread_cnt ?? 0) : 0;
        $maxId = $row ? (int) ($row->max_id ?? 0) : 0;
        $ver = $cnt . ':' . $maxId;

        $dir = FCPATH . 'uploads/temp/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . 'sec_alert_ver.txt', $ver, LOCK_EX);
        return $ver;
    }

    public function logEvent($category, $eventType, $severity = 'low', $detail = '', $actor = [], $notifyAdmin = false) {
        try {
            $category = strtoupper(trim((string) $category));
            if (!in_array($category, ['HACK', 'CHEAT', 'AUTH', 'SYSTEM'], true)) {
                $category = 'SYSTEM';
            }

            $eventType = strtoupper(substr(trim((string) $eventType), 0, 50));
            $severity = strtolower(trim((string) $severity));
            if (!in_array($severity, ['low', 'medium', 'high', 'critical'], true)) {
                $severity = 'low';
            }

            $ip = (string) ($actor['ip_address'] ?? $this->input->ip_address());
            $uri = (string) ($actor['request_uri'] ?? ($_SERVER['REQUEST_URI'] ?? ''));
            $ua = substr((string) ($actor['user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 290);

            $username = isset($actor['username']) ? (string) $actor['username'] : '';
            $actorName = isset($actor['actor_name']) ? (string) $actor['actor_name'] : '';
            $actorRole = isset($actor['actor_role']) ? (string) $actor['actor_role'] : '';

            $CI = &get_instance();
            if ($username === '' && $CI && isset($CI->ion_auth) && $CI->ion_auth->logged_in()) {
                $u = $CI->ion_auth->user()->row();
                if ($u) {
                    $username = (string) ($u->username ?? '');
                    if ($actorName === '') {
                        $fullName = trim((string) ($u->first_name ?? '') . ' ' . (string) ($u->last_name ?? ''));
                        $actorName = $fullName !== '' ? $fullName : $username;
                    }
                }
                if ($actorRole === '') {
                    if ($CI->ion_auth->is_admin()) {
                        $actorRole = 'Admin';
                    } elseif ($CI->ion_auth->in_group('guru')) {
                        $actorRole = 'Guru';
                    } elseif ($CI->ion_auth->in_group('siswa')) {
                        $actorRole = 'Siswa';
                    }
                }
            }

            if ($actorRole === '') {
                $actorRole = 'Guest';
            }

            $isHighAlert = in_array($severity, ['high', 'critical'], true);
            $insert = [
                'created_at' => date('Y-m-d H:i:s'),
                'category' => $category,
                'event_type' => $eventType,
                'severity' => $severity,
                'username' => substr($username, 0, 100),
                'actor_name' => substr($actorName, 0, 150),
                'actor_role' => substr($actorRole, 0, 30),
                'ip_address' => substr($ip, 0, 45),
                'request_uri' => substr($uri, 0, 500),
                'user_agent' => $ua,
                'detail' => trim((string) $detail),
                'is_read' => $isHighAlert ? 0 : 1,
            ];

            $this->db->insert('cbt_security_log', $insert);
            $idLog = (int) $this->db->insert_id();

            if ($isHighAlert) {
                $this->syncAlertVersionFile();
            }

            if ($notifyAdmin || ($category === 'HACK' && $isHighAlert)) {
                $actorLabel = $actorName !== ''
                    ? ($actorName . ($username !== '' && $username !== $actorName ? " ({$username})" : ''))
                    : ($username !== '' ? $username : $actorRole);
                $this->sendAdminWaAlert($category, $eventType, $severity, $ip, $actorLabel, $uri, $detail);
            }

            return $idLog;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function sendAdminWaAlert($category, $eventType, $severity, $ip, $actorLabel, $uri, $detail) {
        try {
            $cooldownFile = APPPATH . 'cache/sec_wa_cd_' . md5($ip . '|' . $eventType) . '.txt';
            if (is_file($cooldownFile)) {
                $lastSent = (int) @file_get_contents($cooldownFile);
                if ($lastSent > 0 && (time() - $lastSent) < 180) {
                    return false;
                }
            }

            $this->load->model('Wa_model', 'wa');
            $waSetting = $this->wa->getSetting();
            if (!$waSetting || empty($waSetting->status) || empty($waSetting->api_token)) {
                return false;
            }

            $target = !empty($waSetting->target_admin) ? $waSetting->target_admin : $waSetting->target_group;
            if (empty($target)) {
                return false;
            }

            @file_put_contents($cooldownFile, (string) time(), LOCK_EX);

            $icon = $category === 'HACK' ? '🚨' : ($category === 'CHEAT' ? '⚠️' : '🛡️');
            $sevUpper = strtoupper($severity);
            $shortUri = strlen($uri) > 120 ? (substr($uri, 0, 120) . '...') : $uri;
            $shortDetail = strlen((string) $detail) > 220 ? (substr((string) $detail, 0, 220) . '...') : (string) $detail;

            $msg = "{$icon} *PERINGATAN KEAMANAN SADUCI CBT*\n"
                 . "Kategori: *{$category}* (`{$eventType}`)\n"
                 . "Tingkat: *{$sevUpper}*\n"
                 . "Pelaku/Akun: " . ($actorLabel ?: 'Guest') . "\n"
                 . "IP Address: `{$ip}`\n"
                 . ($shortUri !== '' ? "Endpoint: `{$shortUri}`\n" : '')
                 . "Detail: {$shortDetail}\n"
                 . "Waktu: " . date('d/m/Y H:i:s') . " WIB\n\n"
                 . "_Cek detail & blokir IP melalui menu Keamanan & Log (/cbtsecurity)._";

            $this->wa->sendFonnte($target, $msg);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function recordStrikeAndMaybeBlock($ip, $reason, $maxStrikes = 5, $windowSec = 900, $blockMinutes = 60) {
        $ip = trim((string) $ip);
        if ($ip === '' || $ip === '127.0.0.1' || $ip === '::1') {
            return false;
        }

        $strikeFile = APPPATH . 'cache/sec_strikes_' . md5($ip) . '.json';
        $strikes = [];
        if (is_file($strikeFile)) {
            $decoded = json_decode((string) @file_get_contents($strikeFile), true);
            if (is_array($decoded)) {
                $strikes = $decoded;
            }
        }

        $cutoff = time() - (int) $windowSec;
        $strikes = array_values(array_filter($strikes, function ($ts) use ($cutoff) {
            return (int) $ts >= $cutoff;
        }));
        $strikes[] = time();

        if (count($strikes) >= (int) $maxStrikes) {
            @unlink($strikeFile);
            $this->blockIp($ip, $reason, 'Auto-WAF', (int) $blockMinutes);
            return true;
        }

        @file_put_contents($strikeFile, json_encode($strikes), LOCK_EX);
        return false;
    }

    public function blockIp($ip, $reason = 'Diblokir oleh Admin', $blockedBy = 'Admin', $durationMinutes = 0) {
        $ip = trim((string) $ip);
        if ($ip === '' || $ip === '127.0.0.1' || $ip === '::1') {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $expiresAt = ((int) $durationMinutes > 0)
            ? date('Y-m-d H:i:s', time() + ((int) $durationMinutes * 60))
            : null;

        $existing = $this->db->where('ip_address', $ip)->get('cbt_blocked_ip')->row();
        $payload = [
            'ip_address' => substr($ip, 0, 45),
            'reason' => substr(trim((string) $reason) ?: 'Aktivitas mencurigakan', 0, 255),
            'blocked_by' => substr(trim((string) $blockedBy) ?: 'Admin', 0, 100),
            'blocked_at' => $now,
            'expires_at' => $expiresAt,
        ];

        if ($existing) {
            $ok = $this->db->where('ip_address', $ip)->update('cbt_blocked_ip', $payload);
        } else {
            $ok = $this->db->insert('cbt_blocked_ip', $payload);
        }

        $this->syncBlockedIpsCache();
        return (bool) $ok;
    }

    public function unblockIp($ip) {
        $ip = trim((string) $ip);
        if ($ip === '') {
            return false;
        }
        $ok = $this->db->where('ip_address', $ip)->delete('cbt_blocked_ip');
        $this->syncBlockedIpsCache();
        return (bool) $ok;
    }

    public function getBlockedIps() {
        $this->syncBlockedIpsCache();
        return $this->db->order_by('blocked_at', 'DESC')
            ->get('cbt_blocked_ip')
            ->result();
    }

    private function applyLogFilters($filters) {
        $category = strtoupper(trim((string) ($filters['category'] ?? '')));
        if ($category !== '' && $category !== 'ALL') {
            $this->db->where('category', $category);
        }

        $severity = strtolower(trim((string) ($filters['severity'] ?? '')));
        if ($severity !== '' && $severity !== 'all') {
            $this->db->where('severity', $severity);
        }

        $eventType = strtoupper(trim((string) ($filters['event_type'] ?? '')));
        if ($eventType !== '' && $eventType !== 'ALL') {
            $this->db->where('event_type', $eventType);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $this->db->where('created_at >=', $dateFrom . ' 00:00:00');
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $this->db->where('created_at <=', $dateTo . ' 23:59:59');
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $this->db->group_start()
                ->like('username', $search)
                ->or_like('actor_name', $search)
                ->or_like('ip_address', $search)
                ->or_like('request_uri', $search)
                ->or_like('detail', $search)
                ->or_like('event_type', $search)
                ->group_end();
        }
    }

    public function getFilteredLogs($filters = []) {
        $limit = isset($filters['limit']) ? (int) $filters['limit'] : 100;
        $limit = max(1, min(500, $limit));
        $offset = isset($filters['offset']) ? max(0, (int) $filters['offset']) : 0;

        $this->db->from('cbt_security_log');
        $this->applyLogFilters($filters);
        $total = (int) $this->db->count_all_results();

        $this->db->from('cbt_security_log');
        $this->applyLogFilters($filters);
        $this->db->order_by('id_log', 'DESC');
        $this->db->limit($limit, $offset);
        $rows = $this->db->get()->result();

        return [
            'rows' => $rows,
            'total' => $total,
        ];
    }

    public function getSummaryStats() {
        $todayStart = date('Y-m-d 00:00:00');
        $now = date('Y-m-d H:i:s');

        $hackToday = (int) $this->db->where('category', 'HACK')->where('created_at >=', $todayStart)->count_all_results('cbt_security_log');
        $hackTotal = (int) $this->db->where('category', 'HACK')->count_all_results('cbt_security_log');
        $cheatToday = (int) $this->db->where('category', 'CHEAT')->where('created_at >=', $todayStart)->count_all_results('cbt_security_log');
        $cheatTotal = (int) $this->db->where('category', 'CHEAT')->count_all_results('cbt_security_log');

        $blockedActive = (int) $this->db
            ->group_start()
                ->where('expires_at IS NULL', null, false)
                ->or_where('expires_at >', $now)
            ->group_end()
            ->count_all_results('cbt_blocked_ip');

        $unreadAlerts = (int) $this->db->where('is_read', 0)->where_in('severity', ['high', 'critical'])->count_all_results('cbt_security_log');

        $evRows = $this->db->select('DISTINCT(event_type) AS event_type', false)
            ->order_by('event_type', 'ASC')
            ->get('cbt_security_log')
            ->result();
        $eventTypes = [];
        foreach ($evRows as $r) {
            if (!empty($r->event_type)) {
                $eventTypes[] = $r->event_type;
            }
        }

        return [
            'hack_today' => $hackToday,
            'hack_total' => $hackTotal,
            'cheat_today' => $cheatToday,
            'cheat_total' => $cheatTotal,
            'blocked_active' => $blockedActive,
            'unread_alerts' => $unreadAlerts,
            'event_types' => $eventTypes,
        ];
    }

    public function getUnreadAlerts($limit = 8) {
        return $this->db->from('cbt_security_log')
            ->where('is_read', 0)
            ->where_in('severity', ['high', 'critical'])
            ->order_by('id_log', 'DESC')
            ->limit(max(1, min(30, (int) $limit)))
            ->get()
            ->result();
    }

    public function markRead($id_log) {
        $ok = $this->db->where('id_log', (int) $id_log)->update('cbt_security_log', ['is_read' => 1]);
        $this->syncAlertVersionFile();
        return (bool) $ok;
    }

    public function markAllRead() {
        $ok = $this->db->where('is_read', 0)->update('cbt_security_log', ['is_read' => 1]);
        $this->syncAlertVersionFile();
        return (bool) $ok;
    }

    public function clearLogs($daysOld = 0) {
        $daysOld = (int) $daysOld;
        if ($daysOld > 0) {
            $cutoff = date('Y-m-d H:i:s', time() - ($daysOld * 86400));
            $ok = $this->db->where('created_at <', $cutoff)->delete('cbt_security_log');
        } else {
            $ok = $this->db->empty_table('cbt_security_log');
        }
        $this->syncAlertVersionFile();
        return (bool) $ok;
    }

    public function forceLogout($scope = 'all', $excludeUserId = 0, $excludeSessionId = '') {
        $scope = ($scope === 'siswa') ? 'siswa' : 'all';
        $excludeUserId = (int) $excludeUserId;
        $now = time();

        if (!is_dir(APPPATH . 'cache')) {
            @mkdir(APPPATH . 'cache', 0775, true);
        }

        $epochFile = APPPATH . 'cache/force_logout_epoch.json';
        $epochs = ['all' => 0, 'siswa' => 0];
        if (is_file($epochFile)) {
            $decoded = json_decode((string) @file_get_contents($epochFile), true);
            if (is_array($decoded)) {
                $epochs['all'] = (int) ($decoded['all'] ?? 0);
                $epochs['siswa'] = (int) ($decoded['siswa'] ?? 0);
            }
        }

        $epochs['siswa'] = $now;
        if ($scope === 'all') {
            $epochs['all'] = $now;
        }
        @file_put_contents($epochFile, json_encode($epochs), LOCK_EX);

        // Hapus token remember-me Ion Auth agar auto-login via cookie ikut mati
        if ($scope === 'siswa') {
            $siswaRows = $this->db->select('ug.user_id')
                ->from('users_groups ug')
                ->join('groups g', 'g.id = ug.group_id', 'inner')
                ->where('g.name', 'siswa')
                ->get()
                ->result();
            $ids = array_values(array_unique(array_map(function ($r) {
                return (int) $r->user_id;
            }, $siswaRows)));
            if (!empty($ids)) {
                foreach (array_chunk($ids, 500) as $chunk) {
                    $this->db->where_in('id', $chunk)
                        ->update('users', ['remember_selector' => null, 'remember_code' => null]);
                }
            }
        } else {
            if ($excludeUserId > 0) {
                $this->db->where('id !=', $excludeUserId);
            }
            $this->db->update('users', ['remember_selector' => null, 'remember_code' => null]);
        }

        // Bersihkan file sesi fisik jika scope=all dan sess_driver=files
        $removedFiles = 0;
        if ($scope === 'all' && config_item('sess_driver') === 'files') {
            $savePath = (string) (config_item('sess_save_path') ?: session_save_path() ?: sys_get_temp_dir());
            if (strpos($savePath, ';') !== false) {
                $parts = explode(';', $savePath);
                $savePath = trim((string) end($parts));
            }
            $prefix = (string) (config_item('sess_cookie_name') ?: 'ci_session');
            if ($savePath !== '' && is_dir($savePath) && is_readable($savePath)) {
                $files = @glob(rtrim($savePath, '/\\') . DIRECTORY_SEPARATOR . $prefix . '*');
                if (is_array($files)) {
                    foreach ($files as $file) {
                        if (!is_file($file)) {
                            continue;
                        }
                        if ($excludeSessionId !== '' && strpos(basename($file), $excludeSessionId) !== false) {
                            continue;
                        }
                        if (@unlink($file)) {
                            $removedFiles++;
                        }
                    }
                }
            }
        }

        return [
            'epoch' => $now,
            'scope' => $scope,
            'removed_session_files' => $removedFiles,
        ];
    }
}

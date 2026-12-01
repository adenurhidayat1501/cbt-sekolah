<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Hook Security_guard (WAF Ringan Anti-Hack Zero-DB pada Request Normal)
 * Memeriksa blokir IP dari file cache JSON serta mendeteksi pola serangan
 * (Scanner Bot, Path Traversal, SQL Injection, XSS) tanpa membebani database.
 */
class Security_guard {

    public function inspect() {
        if (is_cli()) {
            return;
        }

        $CI = &get_instance();
        if (!$CI) {
            return;
        }

        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($ip === '' && isset($CI->input)) {
            $ip = (string) $CI->input->ip_address();
        }

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false);

        // 1. Cek IP Terblokir (Zero-DB, langsung baca file cache JSON)
        if ($ip !== '' && $ip !== '127.0.0.1' && $ip !== '::1') {
            $cacheFile = APPPATH . 'cache/blocked_ips.json';
            if (is_file($cacheFile)) {
                $raw = @file_get_contents($cacheFile);
                $blockedMap = $raw ? json_decode($raw, true) : null;
                if (is_array($blockedMap) && isset($blockedMap[$ip])) {
                    $entry = $blockedMap[$ip];
                    $exp = (int) ($entry['expires'] ?? 0);
                    if ($exp === 0 || $exp > time()) {
                        $reason = (string) ($entry['reason'] ?? 'Aktivitas mencurigakan');
                        $this->sendBlockResponse(
                            'IP Anda diblokir sementara oleh sistem keamanan SADUCI CBT. Alasan: ' . $reason,
                            $isAjax
                        );
                    }
                }
            }
        }

        $controller = isset($CI->router) ? strtolower((string) $CI->router->class) : '';

        // 1b. Cek Paksa Logout Massal (Zero-DB Fast Path via force_logout_epoch.json)
        if ($controller !== 'auth' && isset($CI->ion_auth) && isset($CI->session) && $CI->ion_auth->logged_in()) {
            $epochFile = APPPATH . 'cache/force_logout_epoch.json';
            if (is_file($epochFile)) {
                $epochs = json_decode((string) @file_get_contents($epochFile), true);
                if (is_array($epochs)) {
                    $allEpoch = (int) ($epochs['all'] ?? 0);
                    $siswaEpoch = (int) ($epochs['siswa'] ?? 0);
                    $maxEpoch = max($allEpoch, $siswaEpoch);
                    $userEpoch = (int) $CI->session->userdata('login_epoch');

                    if ($maxEpoch > 0 && $userEpoch < $maxEpoch) {
                        $mustLogout = ($allEpoch > 0 && $userEpoch < $allEpoch);
                        if (!$mustLogout && $siswaEpoch > 0 && $userEpoch < $siswaEpoch) {
                            $role = (string) $CI->session->userdata('login_role');
                            if ($role === 'siswa') {
                                $mustLogout = true;
                            } elseif ($role === '') {
                                if ($CI->ion_auth->in_group('siswa') && !$CI->ion_auth->is_admin()) {
                                    $mustLogout = true;
                                } else {
                                    $CI->session->set_userdata([
                                        'login_epoch' => $siswaEpoch,
                                        'login_role' => $CI->ion_auth->is_admin() ? 'admin' : 'guru',
                                    ]);
                                }
                            } else {
                                $CI->session->set_userdata('login_epoch', $siswaEpoch);
                            }
                        }

                        if ($mustLogout) {
                            $CI->ion_auth->logout();
                            if ($isAjax) {
                                if (!headers_sent()) {
                                    header('HTTP/1.1 401 Unauthorized');
                                    header('Content-Type: application/json; charset=utf-8');
                                }
                                echo json_encode([
                                    'status' => false,
                                    'force_logout' => true,
                                    'message' => 'Sesi Anda telah diakhiri oleh Administrator. Silakan login kembali.',
                                ]);
                                exit();
                            }
                            header('Location: ' . base_url('auth?forced_logout=1'));
                            exit();
                        }
                    }
                }
            }
        }

        if ($controller === 'cbtsecurity') {
            return;
        }

        // 2. Deteksi User-Agent Scanner Otomatis
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($ua !== '' && preg_match('/\b(sqlmap|nikto|acunetix|nessus|nmap|masscan|dirbuster|gobuster|wpscan|burpsuite|havij|zgrab|nuclei|ffuf|hydra)\b/i', $ua, $m)) {
            $this->handleAttackDetected($CI, $ip, 'SCANNER_BOT', 'User-Agent scanner terdeteksi: ' . $m[0], $isAjax);
            return;
        }

        $uriRaw = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $uriDecoded = rawurldecode($uriRaw);

        $isTrustedEditor = false;
        if (in_array($controller, ['cbtbanksoal', 'pengumuman', 'kelasmateri', 'kelastugas', 'settings', 'cbtwa', 'cbtjadwal', 'datasiswa', 'dataguru'], true)) {
            if (isset($CI->ion_auth) && $CI->ion_auth->logged_in() && ($CI->ion_auth->is_admin() || $CI->ion_auth->in_group('guru'))) {
                $isTrustedEditor = true;
            }
        }

        $inputs = ['URI' => $uriDecoded];
        if (!empty($_GET)) {
            $this->flattenValues($_GET, 'GET', $inputs);
        }

        $postStartKeys = [];
        if (!$isTrustedEditor && !empty($_POST)) {
            $this->flattenValues($_POST, 'POST', $inputs);
        }

        $patternTraversal = '/(\.\.\/|\.\.\\\\|\/etc\/passwd|\/etc\/shadow|wp-login\.php|wp-admin|xmlrpc\.php|phpmyadmin|\.git\/config|\.env\b|eval-stdin\.php|c99\.php|r57\.php|shell\.php)/i';
        $patternSqli = '/(\bunion\s+(all\s+)?select\b|\bsleep\s*\(\s*\d|\bbenchmark\s*\(|\binformation_schema\b|\bload_file\s*\(|\binto\s+(out|dump)file\b|\bwaitfor\s+delay\b|\bpg_sleep\s*\(|\bextractvalue\s*\(|\bupdatexml\s*\(|\'\s*or\s*[\'"]?\d+[\'"]?\s*=\s*[\'"]?\d+)/i';
        $patternXss = '/(<\s*script\b|javascript\s*:|on(error|load|mouseover|focus)\s*=|\bdocument\s*\.\s*cookie\b|<\s*iframe\b)/i';

        foreach ($inputs as $source => $val) {
            if ($val === '' || strlen($val) < 3) {
                continue;
            }
            if (preg_match($patternTraversal, $val, $m)) {
                $this->handleAttackDetected($CI, $ip, 'PATH_TRAVERSAL', "Indikasi akses file sensitif pada {$source}: " . substr($val, 0, 180), $isAjax);
                return;
            }
            if (preg_match($patternSqli, $val, $m)) {
                $this->handleAttackDetected($CI, $ip, 'SQLI_ATTEMPT', "Indikasi SQL Injection pada {$source} (cocok: {$m[0]}): " . substr($val, 0, 180), $isAjax);
                return;
            }
            if (!$isTrustedEditor && preg_match($patternXss, $val, $m)) {
                $this->handleAttackDetected($CI, $ip, 'XSS_ATTEMPT', "Indikasi XSS Injection pada {$source}: " . substr($val, 0, 180), $isAjax);
                return;
            }
        }
    }

    private function flattenValues($arr, $prefix, &$out, $depth = 0) {
        if ($depth > 4 || count($out) > 80) {
            return;
        }
        foreach ($arr as $k => $v) {
            $key = $prefix . '[' . substr((string) $k, 0, 40) . ']';
            if (is_array($v)) {
                $this->flattenValues($v, $key, $out, $depth + 1);
            } elseif (is_scalar($v)) {
                $str = (string) $v;
                if ($str !== '') {
                    $out[$key] = substr($str, 0, 2000);
                }
            }
            if (count($out) > 80) {
                break;
            }
        }
    }

    private function handleAttackDetected($CI, $ip, $eventType, $detail, $isAjax) {
        try {
            $isAdmin = isset($CI->ion_auth) && $CI->ion_auth->logged_in() && $CI->ion_auth->is_admin();
            if (isset($CI->load)) {
                $CI->load->model('Security_model', 'security_log');
                if (!$isAdmin && $ip !== '' && $ip !== '127.0.0.1' && $ip !== '::1') {
                    $CI->security_log->blockIp($ip, 'Auto-block permanen: ' . $eventType, 'Auto-WAF', 0);
                    $detail .= ' [IP OTOMATIS DIBLOKIR PERMANEN]';
                }
                $CI->security_log->logEvent('HACK', $eventType, 'critical', $detail, [], true);
            }
        } catch (Throwable $e) {
            // Tetap blokir meskipun logging gagal
        }

        $this->sendBlockResponse(
            'Permintaan diblokir dan IP Anda diblokir permanen oleh sistem keamanan SADUCI CBT (' . $eventType . ').',
            $isAjax
        );
    }

    private function sendBlockResponse($message, $isAjax) {
        if (!headers_sent()) {
            header('HTTP/1.1 403 Forbidden');
        }
        if ($isAjax) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'status' => false,
                'blocked' => true,
                'message' => $message,
            ]);
            exit();
        }

        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
           . '<title>403 - Akses Diblokir</title></head>'
           . '<body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0f172a;font-family:system-ui,-apple-system,sans-serif;padding:20px;color:#f8fafc;">'
           . '<div style="max-width:480px;width:100%;background:#1e293b;border:1px solid #ef4444;border-radius:14px;padding:28px;text-align:center;">'
           . '<div style="font-size:44px;margin-bottom:8px;">🛡️</div>'
           . '<h2 style="margin:0 0 10px;color:#f87171;">Akses Ditolak (403)</h2>'
           . '<p style="margin:0;color:#cbd5e1;font-size:14px;line-height:1.6;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
           . '</div></body></html>';
        exit();
    }
}

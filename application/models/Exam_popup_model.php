<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Model Exam_popup_model
 * Pengelolaan pop-up pengumuman real-time saat siswa melaksanakan ujian CBT.
 * Mendukung target ke seluruh kelas, kelas tertentu, atau siswa tertentu.
 */
class Exam_popup_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->initTables();
    }

    private function initTables() {
        $flagFile = APPPATH . 'cache/.exam_popup_schema_v1.ok';
        if (is_file($flagFile)) {
            return;
        }

        if (!$this->db->table_exists('cbt_exam_popup')) {
            $sql = "CREATE TABLE IF NOT EXISTS `cbt_exam_popup` (
                `id_popup` int(11) NOT NULL AUTO_INCREMENT,
                `judul` varchar(150) NOT NULL DEFAULT 'Pengumuman Ujian',
                `pesan` text NOT NULL,
                `tipe` varchar(20) NOT NULL DEFAULT 'info',
                `target_type` varchar(20) NOT NULL DEFAULT 'all',
                `target_ids` text NULL,
                `target_label` varchar(500) NULL DEFAULT '',
                `created_by` varchar(100) NOT NULL DEFAULT 'Admin',
                `created_by_id` int(11) NOT NULL DEFAULT 0,
                `is_active` tinyint(1) NOT NULL DEFAULT 1,
                `created_at` datetime NOT NULL,
                PRIMARY KEY (`id_popup`),
                KEY `idx_popup_active_time` (`is_active`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            $this->db->query($sql);
        }

        if (!$this->db->table_exists('cbt_exam_popup_read')) {
            $sqlRead = "CREATE TABLE IF NOT EXISTS `cbt_exam_popup_read` (
                `id_read` int(11) NOT NULL AUTO_INCREMENT,
                `id_popup` int(11) NOT NULL,
                `id_siswa` int(11) NOT NULL,
                `read_at` datetime NOT NULL,
                PRIMARY KEY (`id_read`),
                UNIQUE KEY `uq_popup_siswa` (`id_popup`, `id_siswa`),
                KEY `idx_popup_read_siswa` (`id_siswa`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            $this->db->query($sqlRead);
        }

        @file_put_contents($flagFile, date('Y-m-d H:i:s'));
        $this->syncVersionFile();
    }

    public function syncVersionFile() {
        $since = date('Y-m-d H:i:s', time() - 86400);
        $row = $this->db->select('MAX(id_popup) AS max_id, COUNT(*) AS active_cnt', false)
            ->from('cbt_exam_popup')
            ->where('is_active', 1)
            ->where('created_at >=', $since)
            ->get()
            ->row();

        $ver = ($row && (int) ($row->active_cnt ?? 0) > 0 && (int) ($row->max_id ?? 0) > 0)
            ? ((int) $row->max_id . ':' . time())
            : '0';

        $dir = FCPATH . 'uploads/temp/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . 'exam_popup_ver.txt', $ver, LOCK_EX);
        return $ver;
    }

    public function createPopup($data) {
        $insert = [
            'judul' => isset($data['judul']) && trim($data['judul']) !== '' ? trim($data['judul']) : 'Pengumuman Ujian',
            'pesan' => isset($data['pesan']) ? trim($data['pesan']) : '',
            'tipe' => isset($data['tipe']) && in_array($data['tipe'], ['info', 'warning', 'danger'], true) ? $data['tipe'] : 'info',
            'target_type' => isset($data['target_type']) && in_array($data['target_type'], ['all', 'kelas', 'siswa'], true) ? $data['target_type'] : 'all',
            'target_ids' => isset($data['target_ids']) ? $data['target_ids'] : null,
            'target_label' => isset($data['target_label']) ? $data['target_label'] : 'Seluruh Kelas',
            'created_by' => isset($data['created_by']) ? $data['created_by'] : 'Admin',
            'created_by_id' => isset($data['created_by_id']) ? (int) $data['created_by_id'] : 0,
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $this->db->insert('cbt_exam_popup', $insert);
        $id = (int) $this->db->insert_id();
        if ($id > 0) {
            $this->syncVersionFile();
        }
        return $id;
    }

    public function getAllPopups($limit = 30, $created_by_id = null) {
        $this->db->select('p.*, (SELECT COUNT(*) FROM cbt_exam_popup_read r WHERE r.id_popup = p.id_popup) AS read_count', false);
        $this->db->from('cbt_exam_popup p');
        if ($created_by_id !== null) {
            $this->db->where('p.created_by_id', (int) $created_by_id);
        }
        $this->db->order_by('p.id_popup', 'DESC');
        $this->db->limit((int) $limit);
        return $this->db->get()->result();
    }

    public function getPopupById($id_popup) {
        return $this->db->where('id_popup', (int) $id_popup)
            ->get('cbt_exam_popup')
            ->row();
    }

    public function toggleActive($id_popup) {
        $row = $this->getPopupById($id_popup);
        if (!$row) {
            return false;
        }
        $newState = ((int) $row->is_active === 1) ? 0 : 1;
        $this->db->where('id_popup', (int) $id_popup)
            ->update('cbt_exam_popup', ['is_active' => $newState]);
        $this->syncVersionFile();
        return $newState;
    }

    public function deletePopup($id_popup) {
        $id_popup = (int) $id_popup;
        $this->db->trans_start();
        $this->db->where('id_popup', $id_popup)->delete('cbt_exam_popup_read');
        $this->db->where('id_popup', $id_popup)->delete('cbt_exam_popup');
        $this->db->trans_complete();
        $ok = $this->db->trans_status();
        if ($ok) {
            $this->syncVersionFile();
        }
        return $ok;
    }

    public function getActiveSiswaList($id_tp, $id_smt) {
        $this->db->select('s.id_siswa, s.nis, s.nama, ks.id_kelas, k.nama_kelas');
        $this->db->from('kelas_siswa ks');
        $this->db->join('master_siswa s', 's.id_siswa = ks.id_siswa', 'inner');
        $this->db->join('master_kelas k', 'k.id_kelas = ks.id_kelas', 'left');
        $this->db->where('ks.id_tp', (int) $id_tp);
        $this->db->where('ks.id_smt', (int) $id_smt);
        $this->db->order_by('k.level_id', 'ASC');
        $this->db->order_by('k.nama_kelas', 'ASC');
        $this->db->order_by('s.nama', 'ASC');
        return $this->db->get()->result();
    }

    public function getPendingForSiswa($id_siswa, $id_kelas) {
        $id_siswa = (int) $id_siswa;
        $id_kelas = (int) $id_kelas;
        if ($id_siswa <= 0) {
            return [];
        }

        $since = date('Y-m-d H:i:s', time() - 86400);

        $this->db->select('p.id_popup, p.judul, p.pesan, p.tipe, p.target_type, p.target_ids, p.created_by, p.created_at');
        $this->db->from('cbt_exam_popup p');
        $this->db->join('cbt_exam_popup_read r', 'r.id_popup = p.id_popup AND r.id_siswa = ' . $id_siswa, 'left');
        $this->db->where('p.is_active', 1);
        $this->db->where('r.id_read IS NULL', null, false);
        $this->db->where('p.created_at >=', $since);
        $this->db->order_by('p.id_popup', 'ASC');
        $rows = $this->db->get()->result();

        $result = [];
        foreach ($rows as $row) {
            $match = false;
            if ($row->target_type === 'all') {
                $match = true;
            } elseif ($row->target_type === 'kelas') {
                $ids = json_decode($row->target_ids ?: '[]', true);
                if (is_array($ids) && $id_kelas > 0) {
                    $intIds = array_map('intval', $ids);
                    $match = in_array($id_kelas, $intIds, true);
                }
            } elseif ($row->target_type === 'siswa') {
                $ids = json_decode($row->target_ids ?: '[]', true);
                if (is_array($ids)) {
                    $intIds = array_map('intval', $ids);
                    $match = in_array($id_siswa, $intIds, true);
                }
            }

            if ($match) {
                $result[] = [
                    'id_popup' => (int) $row->id_popup,
                    'judul' => $row->judul,
                    'pesan' => $row->pesan,
                    'tipe' => $row->tipe,
                    'created_by' => $row->created_by,
                    'created_at' => $row->created_at,
                ];
            }
        }

        return $result;
    }

    public function markRead($id_popup, $id_siswa) {
        $id_popup = (int) $id_popup;
        $id_siswa = (int) $id_siswa;
        if ($id_popup <= 0 || $id_siswa <= 0) {
            return false;
        }
        $sql = "INSERT IGNORE INTO `cbt_exam_popup_read` (`id_popup`, `id_siswa`, `read_at`) VALUES (?, ?, ?)";
        return $this->db->query($sql, [$id_popup, $id_siswa, date('Y-m-d H:i:s')]);
    }
}

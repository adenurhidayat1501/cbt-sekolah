<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Settings_model extends CI_Model {

    public function not_admin()
    {
        $this->db->select('a.id');
        $this->db->from('users a');
        $this->db->join('users_groups b', 'a.id=b.user_id');
        $this->db->where_not_in('b.group_id', ['1']);
        return $this->db->get()->result();
    }

    public function truncate($table)
    {
        $this->load->helper('file');
        $protected = [
            'users', 'groups', 'users_groups', 'users_profile', 'login_attempts',
            'setting', 'api_setting', 'bulan', 'hari', 'level_guru', 'level_kelas',
            'master_tp', 'master_smt', 'cbt_wa_setting', 'cbt_wa_config', 'cbt_wa_template',
            'cbt_exambro_setting', 'cbt_exambro_session', 'cbt_proctor_audit',
            'cbt_jenis', 'cbt_ruang', 'cbt_sesi', 'cbt_token'
        ];
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        
        foreach ($table as $tb) {
            if (in_array($tb, $protected, true)) {
                continue;
            }
            $this->db->truncate($tb);
        }

        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
        delete_files('./uploads/bank_soal/');
        
        $users = $this->not_admin();
        foreach ($users as $user) {
            $this->db->delete('users_groups', array('user_id' => $user->id));
            $this->db->delete('users', array('id' => $user->id));
        }

        return;
    }

	public function getSetting() {
		return $this->db->get('setting')->row();
	}

    function toJSON($table){
        $query = $this->db->get($table);
        return json_encode($query->result(), JSON_PRETTY_PRINT);
    }

    function rowSize($table){
        $query = $this->db->get($table);
        return $query->num_rows();
    }
}

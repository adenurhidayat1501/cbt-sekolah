<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Userguru extends CI_Controller {

	public function __construct(){
		parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
        } else if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            show_error('Hanya Administrator yang diberi hak untuk mengakses halaman ini, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
        }
		$this->load->library(['datatables', 'form_validation']);// Load Library Ignited-Datatables
		$this->load->model('Users_model', 'users');
		$this->load->model('Master_model', 'master');
        $this->load->model('Dashboard_model', 'dashboard');
		$this->form_validation->set_error_delimiters('','');
	}

	public function output_json($data, $encode = true) {
        if($encode) $data = json_encode($data);
        $this->output->set_content_type('application/json')->set_output($data);
	}

    public function data(){
        if (!$this->ion_auth->is_admin()) {
            show_error('Hanya Administrator yang diberi hak untuk mengakses data ini.', 403, 'Akses Terlarang');
        }
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $this->output_json($this->users->getUserGuru($tp->id_tp, $smt->id_smt), false);
    }

    public function index() {
		$user = $this->ion_auth->user()->row();
		$group = $this->ion_auth->get_users_groups($user->id)->row()->name;

		$data = [
			'user' => $user,
			'judul'	=> 'User Management',
			'subjudul'=> 'Data User Guru',
            'profile'		=> $this->dashboard->getProfileAdmin($user->id),
            'setting'		=> $this->dashboard->getSetting()
        ];

		if ($group === 'admin') {
			$data['tp'] = $this->dashboard->getTahun();
			$data['tp_active'] = $this->dashboard->getTahunActive();
			$data['smt'] = $this->dashboard->getSemester();
			$data['smt_active'] = $this->dashboard->getSemesterActive();

			$this->load->view('_templates/dashboard/_header', $data);
			$this->load->view('users/guru/data');
			$this->load->view('_templates/dashboard/_footer');
		} else {
			$id = $this->users->getGuruByUsername($user->username);
			$this->edit($id->id_guru);
		}
	}

	public function activate($id) {
		if (!$this->ion_auth->is_admin()) {
			$this->output_json(['status' => false, 'msg' => 'Hanya Administrator yang berhak mengaktifkan akun guru.']);
			return;
		}
		$guru = $this->users->getDataGuru((int)$id);
		if (!$guru) {
			$this->output_json(['status' => false, 'msg' => 'Data guru tidak ditemukan.']);
			return;
		}
		$nama = explode(' ', $guru->nama_guru ?? '');

		$first_name = $nama[0];
		$last_name = count($nama)>2 ? $nama[1] : end($nama);
		$username = trim($guru->username ?? '');
		$password = trim($guru->password ?? '');
		$email = strtolower($guru->username ?? '').'@guru.com';
		$additional_data = [
			'first_name'	=> $first_name,
			'last_name'		=> $last_name
		];
		$group = array('2');

		if ($this->ion_auth->username_check($username)) {
			$data = [
				'status' => false,
				'msg'	 => 'Username '.$username.' tidak tersedia (sudah digunakan).'
			];
		} else if ($this->ion_auth->email_check($email)) {
			$data = [
				'status' => false,
				'msg'	 => 'Username '.$email.' tidak tersedia (sudah digunakan).'
			];
		} else {
			$id_user = $this->ion_auth->register($username, $password, $email, $additional_data, $group);
			$data = [
				'status'	=> true,
				'msg'	 => 'Akun '.$guru->nama_guru.' diaktifkan.'
			];

			$this->db->set('id_user', $id_user);
			$this->db->where('id_guru', (int)$id);
			$this->db->update('master_guru');
		}

		$this->output_json($data);
	}

	public function deactivate($id = NULL) {
		if (!$this->ion_auth->logged_in() || !$this->ion_auth->is_admin()) {
			$data = [
				'status'	=> false,
				'msg'		=> 'You must be an administrator to view this page.'
			];
		} else {
			$id = (int)$id;
			if ($this->ion_auth->logged_in() && $this->ion_auth->is_admin()) {
				$deleted = $this->ion_auth->delete_user($id);

				$data = [
					'status'	=> $deleted,
					'msg'	 => 'telah dinonaktifkan.'
				];
			} else {
				$data = [
					'status'	=> false,
					'msg'	 => 'Anda bukan admin.'
				];
			}
		}

		$this->output_json($data);
	}

    public function aktifkanSemua() {
        if (!$this->ion_auth->is_admin()) {
            $this->output_json(['status' => false, 'msg' => 'Hanya Administrator yang berhak.']);
            return;
        }
        $guruAktif = $this->users->getGuruAktif();
        $jum = 0;
        foreach ($guruAktif as $guru) {
            if ($guru->aktif > 0) {
                continue;
            } else {
                $this->activate($guru->id_guru);
            }
            $jum +=1;
        }

        $data = [
            'status' => true,
            'jumlah' => $jum,
            'msg'	 => $jum . ' Guru diaktifkan.'
        ];
        $this->output_json($data);
    }

    public function nonaktifkanSemua() {
        if (!$this->ion_auth->is_admin()) {
            $this->output_json(['status' => false, 'msg' => 'Hanya Administrator yang berhak.']);
            return;
        }
        $guruAktif = $this->users->getGuruAktif();
        $jum = 0;
        foreach ($guruAktif as $guru) {
            if ($guru->aktif > 0) {
                $this->ion_auth->delete_user((int)$guru->id);
            } else {
                continue;
            }
            $jum +=1;
        }
        $data = [
            'status' => true,
            'jumlah' => $jum,
            'msg'	 => $jum.' Guru dinonaktifkan.'
        ];
        $this->output_json($data);
    }

    public function edit($id) {
        $id = (int) $id;
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
		$user = $this->ion_auth->user()->row();
        if (!$this->ion_auth->is_admin()) {
            $own = $this->users->getGuruByUsername($user->username);
            if (!$own || (int)$own->id_guru !== $id) {
                show_error('Anda hanya dapat mengakses akun Anda sendiri.', 403, 'Akses Terlarang');
            }
        }
		$guru = $this->users->getDetailGuru($id);
        if (!$guru) {
            show_404();
        }
		$users = $this->users->getUsers($guru->username);
		$data = [
			'user' 		=> $user,
			'judul'		=> 'User Management',
			'subjudul'	=> 'Edit Data User',
            'setting'		=> $this->dashboard->getSetting()
		];
		$data['users'] = $users;
		$data['guru'] = $guru;
        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;


        $group = $this->ion_auth->get_users_groups($user->id)->row()->name;
		if ($group === 'admin') {
            $data['profile'] = $this->dashboard->getProfileAdmin($user->id);
			$data['groups'] = $this->ion_auth->groups()->result();

			$data['kelass'] = $this->users->getKelas($tp->id_tp, $smt->id_smt);
			$data['mapels'] = $this->users->getMapel();
			$data['levels'] = $this->users->getLevelGuru();

			$this->load->view('_templates/dashboard/_header', $data);
			$this->load->view('users/guru/edit');
			$this->load->view('_templates/dashboard/_footer');
		} else {
			$this->load->view('members/guru/templates/header', $data);
			$this->load->view('users/guru/edit');
			$this->load->view('members/guru/templates/footer');
		}
	}

	public function editLogin() {
        $id_guru 	= (int) $this->input->post('id_guru', true);
        $username 	= trim((string) ($this->input->post('username', true) ?? ''));
        $old        = (string) ($this->input->post('old', false) ?? '');
        $pass 	    = trim((string) ($this->input->post('new', true) ?? ''));
        $user       = $this->ion_auth->user()->row();

        if (!$this->ion_auth->is_admin()) {
            $own = $this->users->getGuruByUsername($user->username);
            if (!$own || (int)$own->id_guru !== $id_guru) {
                $this->output_json(['status' => false, 'text' => 'Akses ditolak: Anda hanya dapat mengubah akun sendiri.']);
                return;
            }
            if (!$this->ion_auth->hash_password_db($user->id, $old)) {
                $this->output_json(['status' => false, 'errors' => ['old' => 'Password lama tidak cocok']]);
                return;
            }
        }

        $guru_lain = $this->master->getUserIdGuruByUsername($username);

		$this->form_validation->set_rules('old', $this->lang->line('change_password_validation_old_password_label'), 'required');
		$this->form_validation->set_rules('new', $this->lang->line('change_password_validation_new_password_label'), 'required|min_length[' . $this->config->item('min_password_length', 'ion_auth') . ']|matches[new_confirm]');
		$this->form_validation->set_rules('new_confirm', $this->lang->line('change_password_validation_new_password_confirm_label'), 'required');

        if ($guru_lain && (int)$guru_lain->id_guru !== $id_guru) {
            $data = [
                'status' => false,
                'errors' => ['username' => 'Username sudah digunakan']
            ];

        } elseif ($this->form_validation->run() === FALSE){
			$data = [
				'status' => false,
				'errors' => [
					'old' => form_error('old'),
					'new' => form_error('new'),
					'new_confirm' => form_error('new_confirm')
				]
			];
		} else {
            $guru = $this->db->get_where('master_guru', ['id_guru' => $id_guru])->row();
            if (!$guru) {
                $this->output_json(['status' => false, 'text' => 'Data guru tidak ditemukan']);
                return;
            }
            $nama = explode(' ', $guru->nama_guru ?? '');
            $first_name = $nama[0];
            $last_name = end($nama);
            $password = $pass;
            $email = strtolower($username).'@guru.com';
            $additional_data = [
                'first_name'	=> $first_name,
                'last_name'		=> $last_name
            ];
            $group = array('2');
            $user_guru = !empty($guru->id_user)
                ? $this->db->get_where('users', ['id' => (int)$guru->id_user])->row()
                : $this->db->get_where('users', ['username' => $guru->username])->row();
            $deleted = true;
            if ($user_guru != null) {
                $deleted = $this->ion_auth->delete_user((int)$user_guru->id);
            }
            if ($deleted) {
                $id_user = $this->ion_auth->register($username, $password, $email, $additional_data, $group);
                if ($id_user) {
                    $this->db->set('username', $username);
                    $this->db->set('password', $password);
                    $this->db->set('id_user', $id_user);
                    $this->db->where('id_guru', $id_guru);
                    $status = $this->db->update('master_guru');
                    $msg	 = $status ? 'Update berhasil' : 'Gagal mengganti username/password';
                } else {
                    $status = false;
                    $msg = 'Username atau email sudah digunakan oleh akun lain';
                }
            } else {
                $status = false;
                $msg	 = 'Gagal mengganti username/password';
            }

            $data['status'] = $status;
            $data['text'] = $msg;
        }
		$this->output_json($data);
	}

	private function buangspasi($teks){
		$teks = trim((string) ($teks ?? ''));
		return str_replace(["'", ".", " "], '', $teks);
	}

    private function registerGuru($username, $password, $email, $additional_data, $group) {
        $reg = $this->ion_auth->register($username, $password, $email, $additional_data, $group);
        $data['status'] = true;
        $data['id'] = $reg;
        if ($reg == false) {
            $data['status'] = false;
        }
        return $data;
    }

    public function reset_login() {
        $username 	= $this->input->get('username', true);
        if (!$this->ion_auth->logged_in() || !$this->ion_auth->is_admin()) {
            $data = [
                'status'	=> false,
                'msg'		=> 'You must be an administrator to view this page.'
            ];
        } else {
            $this->db->where('login', $username);
            if ($this->db->delete('login_attempts')) {
                $data = [
                    'status'	=> true,
                    'msg'		=> ' berhasil direset'
                ];
            } else {
                $data = [
                    'status'	=> false,
                    'msg'		=> ' gagal direset'
                ];
            }
        }

        $this->output_json($data, true);
    }
}

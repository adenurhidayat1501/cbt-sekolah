<?php
/**
 * Created by IntelliJ IDEA.
 * User: AbangAzmi
 * Date: 02/06/2020
 * Time: 01.13
 */

defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends CI_Controller {

    //public $user;
    //public $tp;
    //public $smt;

    public function __construct(){
        parent::__construct();
        if (!$this->ion_auth->logged_in()){
            redirect('auth');
        }
		$this->load->model('Master_model', 'master');
        $this->load->model('Dashboard_model', 'dashboard');
		$this->load->model('Log_model', 'logging');
        $this->load->model('Dropdown_model', 'dropdown');
        $this->load->model('Cbt_model', 'cbt');

        //$this->user = $this->ion_auth->user()->row();
		//$this->tp = $this->dashboard->getTahunActive();
		//$this->smt = $this->dashboard->getSemesterActive();

	}

    public function admin_box($setting, $tp, $smt) {
        $where = '';
        if ($setting->jenjang == "1") {
            $where = 'jenjang=0 OR jenjang=1';
        } elseif ($setting->jenjang == "2") {
            $where = 'jenjang=2 OR jenjang=1';
        }

        $box = [
            [
                'box' 		=> 'blue',
                'total' 	=> $this->dashboard->total('master_siswa'),
                'title'		=> 'Siswa',
                'url'		=> 'datasiswa',
                'icon'		=> 'users'
            ],
            [
                'box' 		=> 'cyan',
                'total' 	=> $this->dashboard->total('master_kelas', 'id_tp='.$tp.' AND id_smt='.$smt),
                'title'		=> 'Rombel',
                'url'		=> 'datakelas',
                'icon'		=> 'bell'
            ],
            [
                'box' 		=> 'teal',
                'total' 	=> $this->dashboard->total('master_guru'),
                'title'		=> 'Guru',
                'url'		=> 'dataguru',
                'icon'		=> 'user'
            ],
			[
				'box' 		=> 'fuchsia',
				'total' 	=> $this->dashboard->totalWaliKelas($tp, $smt),
				'title'		=> 'Wali Kelas',
                'url'		=> 'dataguru',
				'icon'		=> 'user'
			],
			[
				'box' 		=> 'success',
				'total' 	=> $this->dashboard->total('master_mapel', $where),
				'title'		=> 'Mapel',
                'url'		=> 'datamapel',
				'icon'		=> 'book'
			],
            [
                'box' 		=> 'yellow',
                'total' 	=> $this->dashboard->total('master_ekstra'),
                'title'		=> 'Ekstrakurikuler',
                'url'		=> 'dataekstra',
                'icon'		=> 'book'
            ],
        ];
        $info_box = json_decode(json_encode($box), FALSE);
        return $info_box;
    }

	public function guru_box($setting) {
        $where = '';
        if ($setting->jenjang == "1") {
            $where = 'jenjang=0 OR jenjang=1';
        } elseif ($setting->jenjang == "2") {
            $where = 'jenjang=2 OR jenjang=1';
        }
		$box = [
			[
				'box' 		=> 'teal',
				'total' 	=> $this->dashboard->total('master_kelas'),
				'title'		=> 'Rombel',
				'icon'		=> 'user'
			],
			[
				'box' 		=> 'blue',
				'total' 	=> $this->dashboard->total('master_siswa'),
				'title'		=> 'Siswa',
				'icon'		=> 'users'
			],
			[
				'box' 		=> 'fuchsia',
				'total' 	=> $this->dashboard->total('master_guru'),
				'title'		=> 'Guru',
				'icon'		=> 'user'
			],
			[
				'box' 		=> 'success',
				'total' 	=> $this->dashboard->total('master_mapel', $where),
				'title'		=> 'Mapel',
				'icon'		=> 'book'
			],
		];
		$info_box = json_decode(json_encode($box), FALSE);
		return $info_box;
	}

	public function ujian_box() {
		$box = [
			[
				'box' 		=> 'indigo',
				'total' 	=> $this->dashboard->total('cbt_ruang'),
				'title'		=> 'Ruang Ujian',
                'url'		=> 'cbtruang',
				'icon'		=> 'school'
			],
			[
				'box' 		=> 'maroon',
				'total' 	=> $this->dashboard->total('cbt_sesi'),
				'title'		=> 'Sesi',
                'url'		=> 'cbtsesi',
				'icon'		=> 'clock'
			],
			[
				'box' 		=> 'green',
				'total' 	=> $this->dashboard->total('cbt_bank_soal'),
				'title'		=> 'Bank Soal',
                'url'		=> 'cbtbanksoal',
				'icon'		=> 'folder'
			],
            /*
			[
				'box' 		=> 'teal',
				'total' 	=> $this->dashboard->totalPengawas(),
				'title'		=> 'Pengawas',
                'url'		=> 'cbtpengawas',
				'icon'		=> 'user'
			],*/
            [
                'box' 		=> 'teal',
                'total' 	=> $this->dashboard->totalJadwal(),
                'title'		=> 'Jadwal',
                'url'		=> 'cbtjadwal',
                'icon'		=> 'clock'
            ],
		];
		$info_box = json_decode(json_encode($box), FALSE);
		return $info_box;
	}

	public function menu_siswa_box() {
		$box = [
			[
				'title'		=> 'Jadwal Pelajaran',
				'icon'		=> 'ic_online.png',
				'link'		=> 'siswa/jadwalpelajaran'
			],
			[
				'title'		=> 'Materi',
				'icon'		=> 'ic_elearning.png',
				'link'		=> 'siswa/materi'
			],
			[
				'title'		=> 'Tugas',
				'icon'		=> 'ic_questions.png',
				'link'		=> 'siswa/tugas'
			],
			[
				'title'		=> 'Ujian / Ulangan',
				'icon'		=> 'ic_question.png',
				'link'		=> 'siswa/cbt'
			],
            [
                'title'		=> 'Nilai Hasil',
                'icon'		=> 'ic_exam.png',
                'link'		=> 'siswa/hasil'
            ],
            [
                'title'		=> 'Absensi',
                'icon'		=> 'ic_clipboard.png',
                'link'		=> 'siswa/kehadiran'
            ],
            /*
            [
                'title'		=> 'Prestasi',
                'icon'		=> 'ic_trophy.png',
                'link'		=> 'siswa/prestasi'
            ],
            */
            [
                'title'		=> 'Catatan Guru',
                'icon'		=> 'ic_student.png',
                'link'		=> 'siswa/catatan'
            ],
            /*
            [
                'title'		=> 'Pengumuman',
                'icon'		=> 'ic_innovation.png',
                'link'		=> 'siswa/pengumuman'
            ],
            /*
			[
				'title'		=> 'Perpustakaan',
				'icon'		=> 'ic_online_library.png',
				'link'		=> 'siswa/pustaka'
			],
            */
		];
		$info_box = json_decode(json_encode($box), FALSE);
		return $info_box;
	}

	public function index() {
        $setting = $this->dashboard->getSetting();
        $user = $this->ion_auth->user()->row();
        $data = [
            'user' 			=> $user,
            'judul'			=> 'Beranda',
            'subjudul'		=> 'Halaman Utama',
			'setting'		=> $setting
        ];

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();

		$data['tp'] = $this->dashboard->getTahun();
		$data['tp_active'] = $tp;
		$data['smt'] = $this->dashboard->getSemester();
		$data['smt_active'] = $smt;
        $kelass = [];
        if ($tp != null) {
            $kelass = $this->dropdown->getAllKelas($tp->id_tp, $smt->id_smt);
        }
        $data['kelases'] = $kelass;
        $day = date('N', strtotime(date('Y-m-d')));
        $jadwal = $this->dashboard->loadJadwalHariIni($tp->id_tp, $smt->id_smt, null, $day);
        //$data['q_jadwal'] = $this->db->last_query();

        $kbms = $this->dashboard->getJadwalKbm($tp->id_tp, $smt->id_smt);
        //$data['q_kbm'] = $this->db->last_query();
        foreach ($kbms as $kbm) {
            $kbm->istirahat = unserialize($kbm->istirahat);
        }

        $arrJadwalKelas = [];
        foreach ($jadwal as $key => $item) {
            $arrJadwalKelas[$item->id_kelas][$item->jam_ke] = $item;
        }

        $arrKbm = [];
        foreach ($kbms as $key => $item) {
            $arrKbm[$item->id_kelas] = $item;
        }

        if ($this->ion_auth->in_group('siswa')) {
            $siswa = $this->dashboard->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);
            if ($siswa == null) {
                $this->load->view('disable_login', $data);
            } else {
                $data['login'] = $siswa;
                $data['siswa'] = $siswa;
                $data['menu'] = $this->menu_siswa_box();
                $data['kbms'] = $arrKbm[$siswa->id_kelas] ?? null;
                $data['jadwals'] = $arrJadwalKelas[$siswa->id_kelas] ?? [];
                $data['running_text'] = $this->dashboard->getRunningText();
                $this->load->view('members/siswa/templates/header', $data);
                $this->load->view('members/siswa/dashboard');
                $this->load->view('members/siswa/templates/footer');
            }
        } else {
            $token = $this->cbt->getToken();
            //$data['q_token'] = $this->db->last_query();
            $tkn['token'] = '';
            $tkn['auto'] = '0';
            $tkn['jarak'] = '1';
            $tkn['elapsed'] = '00:00:00';
            $data['token'] = $token != null ? $token : json_decode(json_encode($tkn));

            $data['ada_ujian'] = $this->cbt->getDataJadwalByTgl(date('Y-m-d'));
            //$data['q_cek_ujian'] = $this->db->last_query();
            $data['jadwals'] = $arrJadwalKelas;
            $data['kbms'] = $arrKbm;
            $data['mapels'] = $this->master->getAllMapel();

            $tglJadwals = $this->cbt->getAllJadwalByJenis(null, $tp->id_tp, $smt->id_smt);
            //$data['q_jadwal_hr'] = $this->db->last_query();
            foreach ($tglJadwals as $tgl=>$jadwalss) {
                foreach ($jadwalss as $mpl=>$jadwals) {
                    foreach ($jadwals as $jadwal) {
                        $jadwal->bank_kelas = unserialize($jadwal->bank_kelas);
                        foreach ($jadwal->bank_kelas as $kb) {
                            if ($kb['kelas_id'] != "" ) {
                                $p = $this->cbt->getKelasUjian($kb['kelas_id']);
                                $jadwal->peserta[] = $p;
                            }
                        }
                    }
                }
            }
            $data['jadwals_ujian'] = $tglJadwals;
            $data['pengawas'] = $this->cbt->getAllPengawas($tp->id_tp, $smt->id_smt, null, null);
            $data['ruangs'] = $this->cbt->getDistinctRuang($tp->id_tp, $smt->id_smt, []);
            $data['gurus'] = $this->dropdown->getAllGuru();

            if ( $this->ion_auth->is_admin() ) {
                $data['info_box'] = $this->admin_box($setting, $tp->id_tp, $smt->id_smt);
                $data['ujian_box'] = $this->ujian_box();
                $data['profile'] = $this->dashboard->getProfileAdmin($user->id);

                $this->load->view('_templates/dashboard/_header', $data);
                $this->load->view('dashboard');
                $this->load->view('_templates/dashboard/_footer');
            } elseif ($this->ion_auth->in_group('guru')) {
                $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);
                if ($guru == null) {
                    $this->load->view('disable_login', $data);
                } else {
                    $data['info_box'] = $this->admin_box($setting, $tp->id_tp, $smt->id_smt);//$this->guru_box();
                    $data['ujian_box'] = $this->ujian_box();
                    $data['guru'] = $guru;

                    $this->load->view('members/guru/templates/header', $data);
                    $this->load->view('members/guru/dashboard');
                    $this->load->view('members/guru/templates/footer');
                }
            }
        }
    }

    public function checkTokenJadwal() {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            $this->output->set_status_header(403);
            $this->output_json(['status' => false, 'message' => 'Akses ditolak']);
            return;
        }
        $ada = $this->cbt->getDataJadwalByTgl(date('Y-m-d'));
        $data['ada_ujian'] = $ada;
        $data['ada_jadwal'] = $ada;
        $token = $this->cbt->getToken();
        if ($token) {
            $token->now = date('d-m-Y H:i:s');
        }
        $data['token'] = $token;
        $this->output_json($data);
    }

	/**
	 * @param $data
	 * @param bool $encode
	 */
	public function output_json($data, $encode = true)
    {
        if ($encode) $data = json_encode($data);
        $this->output->set_content_type('application/json')->set_output($data);
    }

    public function gantiTahun() {
        if (!$this->ion_auth->is_admin()) {
            $this->output->set_status_header(403);
            $this->output_json(['status' => false, 'msg' => 'Hanya Administrator yang berhak mengubah tahun pelajaran.']);
            return;
        }
        $aktif = $this->input->post('active', true);
        if (!empty($aktif)) {
            $exists = $this->db->get_where('master_tp', ['id_tp' => $aktif])->row();
            if (!$exists) {
                $this->output_json(['status' => false, 'msg' => 'Tahun pelajaran tidak ditemukan']);
                return;
            }
            $this->db->trans_start();
            $this->db->update('master_tp', ['active' => 0]);
            $this->db->where('id_tp', $aktif)->update('master_tp', ['active' => 1]);
            $this->db->trans_complete();
            $this->logging->saveLog(4, 'mengganti tahun ajaran aktif');
            $this->output_json(['status' => true, 'msg' => 'Berhasil mengganti tahun pelajaran aktif']);
            return;
        }

        $tahuns = $this->input->post('tahun', true);
        $update = [];

        if (is_array($tahuns)) {
            $rows = count($tahuns);
            $start = isset($tahuns[0]) ? 0 : 1;
            $end = isset($tahuns[0]) ? $rows : ($rows + 1);
            for ($i = $start; $i < $end; $i++) {
                $id_tp = $this->input->post('id_tp[' . $i . ']', true);
                $tahun = $this->input->post('tahun[' . $i . ']', true);

                if ($id_tp !== null && $id_tp !== '') {
                    $active = ($id_tp == $aktif) ? 1 : 0;
                    $update[] = array(
                        'id_tp'     => $id_tp,
                        'tahun' 	=> $tahun,
                        'active'    => $active
                    );
                }
            }
        }

        if (count($update) > 0) {
            $this->dashboard->update('master_tp', $update, 'id_tp', null, true);
        }
        $data['update'] = $update;
        $data['status'] = true;
		$this->logging->saveLog(4, 'mengganti tahun ajaran aktif');
        $this->output_json($data);
    }

    public function gantiSemester() {
        if (!$this->ion_auth->is_admin()) {
            $this->output->set_status_header(403);
            $this->output_json(['status' => false, 'msg' => 'Hanya Administrator yang berhak mengubah semester.']);
            return;
        }
        $aktif = $this->input->post('active', true);
        if (!empty($aktif)) {
            $exists = $this->db->get_where('master_smt', ['id_smt' => $aktif])->row();
            if (!$exists) {
                $this->output_json(['status' => false, 'msg' => 'Semester tidak ditemukan']);
                return;
            }
            $this->db->trans_start();
            $this->db->update('master_smt', ['active' => 0]);
            $this->db->where('id_smt', $aktif)->update('master_smt', ['active' => 1]);
            $this->db->trans_complete();
            $this->logging->saveLog(4, 'mengganti semester aktif');
            $this->output_json(['status' => true, 'msg' => 'Berhasil mengganti semester aktif']);
            return;
        }

        $smts = $this->input->post('smt', true);
        $update = [];

        if (is_array($smts)) {
            $rows = count($smts);
            // Form can be 0-indexed or 1-indexed, handle both
            $start = isset($smts[0]) ? 0 : 1;
            $end = isset($smts[0]) ? $rows : ($rows + 1);
            for ($i = $start; $i < $end; $i++) {
                $id_smt = $this->input->post('id_smt[' . $i . ']', true);
                $smt = $this->input->post('smt[' . $i . ']', true);

                if ($id_smt !== null && $id_smt !== '') {
                    $active = ($id_smt == $aktif) ? 1 : 0;
                    $update[] = array(
                        'id_smt'    => $id_smt,
                        'smt'       => $smt,
                        'active'    => $active
                    );
                }
            }
        }

        if (count($update) > 0) {
            $this->dashboard->update('master_smt', $update, 'id_smt', null, true);
        }
        $data['update'] = $update;
        $data['status'] = true;
        $this->logging->saveLog(4, 'mengganti semester aktif');
        $this->output_json($data);
    }

    public function getNotifikasi() {

	}

	public function getLog($limit) {
		if (!$this->ion_auth->is_admin()) {
			$this->output->set_status_header(403);
			$this->output_json([]);
			return;
		}
		$this->output_json($this->logging->loadAktifitas((int)$limit));
	}

    public function hapusLog() {
        if (!$this->ion_auth->is_admin()) {
            $this->output->set_status_header(403);
            $this->output_json(['status' => false, 'message' => 'Hanya Administrator yang berhak menghapus log']);
            return;
        }
        $this->db->trans_start();
        if ($this->db->empty_table('log')) {
            $deleted = ['status' => true, 'message' => 'berhasil' ];
        } else {
            $deleted = ['status' => false, 'message' => 'gagal' ];
        }
        $this->db->trans_complete();
        $this->output_json($deleted);
    }

	public function getLogSiswa($limit) {
		if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
			$this->output->set_status_header(403);
			$this->output_json([]);
			return;
		}
		$this->output_json($this->logging->loadAktifitasSiswa((int)$limit));
	}

	public function getPengumuman($for) {
		$this->output_json($this->dashboard->loadPengumuman($for));
	}

	public function getJadwalHariIni($id_kelas, $id_hari) {
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
		$this->output_json($this->dashboard->loadJadwalHariIni($tp->id_tp, $smt->id_smt, $id_kelas, $id_hari));
	}

	public function getJadwalKbm($id_kelas) {
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
		$jadwal = $this->dashboard->getJadwalKbm($tp->id_tp, $smt->id_smt, $id_kelas);
		$istirahat = unserialize($jadwal->istirahat);

		$this->output_json(array('jadwal' => $jadwal, 'istirahat' => $istirahat));
	}
}

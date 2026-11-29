<?php
/**
 * Created by IntelliJ IDEA.
 * User: multazam
 * Date: 07/07/20
 * Time: 14:24
 */

class Cbtcetak extends CI_Controller {

	public function __construct() {
		parent::__construct();
		if (!$this->ion_auth->logged_in()) {
			redirect('auth');
        } else if ( !$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')){
			show_error('Hanya Administrator yang diberi hak untuk mengakses halaman ini, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
		}
		$this->load->library(['datatables', 'form_validation']); // Load Library Ignited-Datatables
		$this->load->library('upload');
		$this->form_validation->set_error_delimiters('', '');
	}

	public function output_json($data, $encode = true) {
		if ($encode) $data = json_encode($data);
		$this->output->set_content_type('application/json')->set_output($data);
	}

	public function index() {
        $this->load->model('Master_model', 'master');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');

		$user = $this->ion_auth->user()->row();
		$data = [
			'user' 			=> $user,
			'judul' => 'Cetak Data Penilaian',
			'subjudul' => 'Cetak',
			'profile'		=> $this->dashboard->getProfileAdmin($user->id),
			'setting'		=> $this->dashboard->getSetting()
		];

        $tp = $this->master->getTahunActive();
        $smt = $this->master->getSemesterActive();
		$data['tp'] = $this->dashboard->getTahun();
		$data['tp_active'] = $tp;
		$data['smt'] = $this->dashboard->getSemester();
		$data['smt_active'] = $smt;
        $data['kop'] = $this->cbt->getSettingKopAbsensi();

        if($this->ion_auth->is_admin()){
            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('cbt/cetak/data');
            $this->load->view('_templates/dashboard/_footer');
        }else{
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);
            $pengawas = $this->cbt->getPengawasHariIni(date('Y-m-d'));
            $data['pengawas'] = $pengawas;
            $ids_pengawas = [];
            foreach ($pengawas as $pws) {
                $ids = explode(',', $pws->id_guru ?? '');
                foreach ($ids as $id) {
                    if (!in_array($id, $ids_pengawas) && $id != '') {
                        $ids_pengawas[] = $id;
                    }
                }
            }
            $data['ids_pengawas'] = $ids_pengawas;
            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('cbt/cetak/data');
            $this->load->view('members/guru/templates/footer');
        }
	}

	public function kartuPeserta() {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');
        $this->load->model('Dropdown_model', 'dropdown');
        $this->load->model('Rapor_model', 'rapor');

		$user = $this->ion_auth->user()->row();
		$data = [
			'user' 			=> $user,
			'judul' => 'Cetak Kartu Peserta',
			'subjudul' => 'Cetak',
			'profile'		=> $this->dashboard->getProfileAdmin($user->id),
			'setting'		=> $this->dashboard->getSetting()
		];

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
		$data['tp'] = $this->dashboard->getTahun();
		$data['tp_active'] = $tp;
		$data['smt'] = $this->dashboard->getSemester();
		$data['smt_active'] = $smt;
		$data['kartu'] = $this->cbt->getSettingKartu();
		$data['kelas'] = $this->dropdown->getAllKelas($tp->id_tp, $smt->id_smt);
		$data['ruang'] = $this->dropdown->getAllRuang();
        $data['setting_rapor'] = $this->rapor->getRaporSetting($tp->id_tp, $smt->id_smt);

        if ($this->ion_auth->is_admin()) {
            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('cbt/cetak/kartu');
            $this->load->view('_templates/dashboard/_footer');
        } else {
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);

            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('cbt/cetak/kartu');
            $this->load->view('members/guru/templates/footer');
        }
	}

	function uploadFile($logo){
		if (!$this->ion_auth->is_admin()) {
			$this->output->set_status_header(403);
			$this->output_json(['status' => false, 'src' => 'Hanya Administrator yang berhak mengunggah file pengaturan.']);
			return;
		}
		$logo = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $logo);
		if(isset($_FILES["logo"]["name"])){
			//$newName = $_FILES["logo"]["name"].".".$_FILES['logo']['type'];

			$config['upload_path'] = './uploads/settings/';
			$config['allowed_types'] = 'gif|jpg|png|jpeg|JPEG|JPG|PNG|GIF';
			$config['overwrite'] = true;
			$config['file_name'] = $logo;

			$this->upload->initialize($config);
			if(!$this->upload->do_upload('logo')){
				$data['status'] = false;
				$data['src'] = $this->upload->display_errors();
			}else{
				$result = $this->upload->data();
				$data['src'] = base_url().'uploads/settings/'.$result['file_name'];
				$data['filename'] = pathinfo($result['file_name'], PATHINFO_FILENAME);
				$data['status'] = true;
			}
			$data['type'] = $_FILES['logo']['type'];
			$data['size'] = $_FILES['logo']['size'];
		} else {
			$data['src'] = '';
		}
		$this->output_json($data);
	}

	function deleteFile() {
		if (!$this->ion_auth->is_admin()) {
			$this->output->set_status_header(403);
			echo 'Akses ditolak';
			return;
		}
		$src = $this->input->post('src', true);
		if (!empty($src)) {
			$filename = basename($src);
			$target = FCPATH . 'uploads/settings/' . $filename;
			if (is_file($target) && file_exists($target)) {
				if (@unlink($target)) {
					echo 'File Delete Successfully';
					return;
				}
			}
		}
		echo 'Gagal';
	}

	public function saveKartu() {
		if (!$this->ion_auth->is_admin()) {
			$this->output->set_status_header(403);
			$this->output_json(false);
			return;
		}
		$header_1 = $this->input->post('header_1', true);
		$header_2 = $this->input->post('header_2', true);
		$header_3 = $this->input->post('header_3', true);
		$header_4 = $this->input->post('header_4', true);
		$tanggal = $this->input->post('tanggal', true);

		$insert = [
			'id_set_kartu' => 123456,
			'header_1' => $header_1,
			'header_2' => $header_2,
			'header_3' => $header_3,
			'header_4' => $header_4,
			'tanggal' => $tanggal,
		];

		$update = $this->db->replace('cbt_kop_kartu', $insert);
		$this->output_json($update);
	}

	public function getSiswaKelas() {
        $this->load->model('Master_model', 'master');
        $this->load->model('Kelas_model', 'kelas');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');

		$sesi = $this->input->get('sesi');
		$jadwal = $this->input->get('jadwal');
		$tp = $this->dashboard->getTahunActive();
		$smt = $this->dashboard->getSemesterActive();

        $kelas = $this->input->get('kelas');
        if ($kelas == 'all') {
            $ikelas = $this->kelas->getIdKelas($tp->id_tp, $smt->id_smt);
            $kelas = $ikelas;
            //echo $ikelas;
        } else {
            $ikelas = $this->master->getKelasById($kelas);
        }

        $s = !$sesi ? null : $sesi;
        $isesi = null;
        if ($s!=null) {
            $isesi = $this->cbt->getSesiById($s);
        }

        $ijadwal = null;
        if ($jadwal != null && $jadwal != 'null') {
            $ijadwal = $this->cbt->getJadwalById($jadwal, $s);
        }

        $pengawass = $this->cbt->getPengawasByJadwal($tp->id_tp, $smt->id_smt, $jadwal, $sesi);
        $pengawas = [];
        foreach ($pengawass as $p) {
            if (count(explode(",", $p->id_guru ?? '')) > 0) {
                $pengawas = $this->master->getGuruByArrId(explode(",", $p->id_guru ?? ''));
            }
        }

        $data['siswa'] = [];
        $siswas = $this->cbt->getRuangSiswaByKelas($tp->id_tp, $smt->id_smt, $kelas, $s);
        foreach ($siswas as $siswa) {
            array_push($data['siswa'], $siswa);
        }

        $data['info'] = ['kelas'=>$ikelas, 'sesi'=>$isesi, 'jadwal'=>$ijadwal, 'pengawas'=> $pengawas];

		$this->output_json($data);
	}

	public function getSiswaRuang() {
        $this->load->model('Master_model', 'master');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');

		$ruang = $this->input->get('ruang');
		$sesi = $this->input->get('sesi');
		$jadwal = $this->input->get('jadwal');
		$tp = $this->dashboard->getTahunActive();
		$smt = $this->dashboard->getSemesterActive();

        $iruang = $this->cbt->getRuangById($ruang);

		$s = $sesi == "null" ? null : $sesi;
        $isesi = null;
        if ($s!=null) {
            $isesi = $this->cbt->getSesiById($s);
        }

        $ijadwal = null;
		if ($jadwal != null && $jadwal != 'null') {
            $ijadwal = $this->cbt->getJadwalById($jadwal, $s);
		}

        $pengawass = $this->cbt->getPengawas($tp->id_tp.$smt->id_smt.$jadwal.$ruang.$sesi);
        $pengawas = [];
        if ($pengawass != null && count(explode(",", $pengawass->id_guru ?? '')) > 0) {
            $pengawas = $this->master->getGuruByArrId(explode(",", $pengawass->id_guru ?? ''));
        }

        $data['siswa'] = $this->cbt->getSiswaByRuang($tp->id_tp, $smt->id_smt, $ruang, $s);
        $data['info'] = ['ruang'=>$iruang, 'sesi'=>$isesi, 'jadwal'=>$ijadwal, 'pengawas'=>$pengawas];
		$this->output_json($data);
	}

	public function saveKop() {
		if (!$this->ion_auth->is_admin()) {
			$this->output_json(['status' => false, 'message' => 'Hanya Administrator yang diizinkan mengubah kop absensi.']);
			return;
		}
		$header_1 = $this->input->post('header_1', true);
		$header_2 = $this->input->post('header_2', true);
		$header_3 = $this->input->post('header_3', true);
		$header_4 = $this->input->post('header_4', true);
		$proktor = $this->input->post('proktor', true);
		$pengawas_1 = $this->input->post('pengawas_1', true);
		$pengawas_2 = $this->input->post('pengawas_2', true);

		$insert = [
			'id_kop' => 123456,
			'header_1' => $header_1,
			'header_2' => $header_2,
			'header_3' => $header_3,
			'header_4' => $header_4,
			'proktor' => $proktor,
			'pengawas_1' => $pengawas_1,
			'pengawas_2' => $pengawas_2,
		];

		$update = $this->db->replace('cbt_kop_absensi', $insert);
		$this->output_json($update);
	}

	public function absenPeserta() {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');
        $this->load->model('Dropdown_model', 'dropdown');

		$user = $this->ion_auth->user()->row();
		$data = [
			'user' 			=> $user,
			'judul' => 'Cetak Daftar Kehadiran',
			'subjudul' => 'Cetak',
			'profile'		=> $this->dashboard->getProfileAdmin($user->id),
			'setting'		=> $this->dashboard->getSetting()
		];

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;

        $data['jadwal'] = $this->dropdown->getAllJadwal($tp->id_tp, $smt->id_smt);
        $data['mapel'] = $this->dropdown->getAllJadwalMapel($tp->id_tp, $smt->id_smt);
		$data['kelas'] = $this->dropdown->getAllKelas($tp->id_tp, $smt->id_smt);
		$data['ruang'] = $this->dropdown->getAllRuang();
		$data['sesi'] = $this->dropdown->getAllSesi();
		$data['kop'] = $this->cbt->getSettingKopAbsensi();

        if ($this->ion_auth->is_admin()) {
            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('cbt/cetak/absen');
            $this->load->view('_templates/dashboard/_footer');
        } else {
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);

            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('cbt/cetak/absen');
            $this->load->view('members/guru/templates/footer');
        }
	}

	public function beritaAcara() {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');
        $this->load->model('Dropdown_model', 'dropdown');

		$user = $this->ion_auth->user()->row();
		$data = [
			'user' 			=> $user,
			'judul' => 'Cetak Berita Acara',
			'subjudul' => 'Cetak',
			'profile'		=> $this->dashboard->getProfileAdmin($user->id),
			'setting'		=> $this->dashboard->getSetting()
		];

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;

        $data['jadwal'] = $this->dropdown->getAllJadwal($tp->id_tp, $smt->id_smt);
        $data['mapel'] = $this->dropdown->getAllJadwalMapel($tp->id_tp, $smt->id_smt);
		$data['kelas'] = $this->dropdown->getAllKelas($tp->id_tp, $smt->id_smt);
		$data['ruang'] = $this->dropdown->getAllRuang();
		$data['sesi'] = $this->dropdown->getAllSesi();
		$data['kop'] = $this->cbt->getSettingKopBeritaAcara();

        if ($this->ion_auth->is_admin()) {
            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('cbt/cetak/beritaacara');
            $this->load->view('_templates/dashboard/_footer');
        } else {
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);

            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('cbt/cetak/beritaacara');
            $this->load->view('members/guru/templates/footer');
        }
	}

	public function saveKopBerita() {
		if (!$this->ion_auth->is_admin()) {
			$this->output_json(['status' => false, 'message' => 'Hanya Administrator yang diizinkan mengubah kop berita acara.']);
			return;
		}
		$header_1 = $this->input->post('header_1', true);
		$header_2 = $this->input->post('header_2', true);
		$header_3 = $this->input->post('header_3', true);
		$header_4 = $this->input->post('header_4', true);

		$insert = [
			'id_kop' => 123456,
			'header_1' => $header_1,
			'header_2' => $header_2,
			'header_3' => $header_3,
			'header_4' => $header_4,
		];

		$update = $this->db->replace('cbt_kop_berita', $insert);
		$this->output_json($update);
	}

	public function pesertaUjian($mode = null) {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');
        $this->load->model('Dropdown_model', 'dropdown');

		$user = $this->ion_auth->user()->row();
		$data = [
			'user' 			=> $user,
			'judul' => 'Cetak Daftar Peserta',
			'subjudul' => 'Cetak',
			'profile'		=> $this->dashboard->getProfileAdmin($user->id),
			'setting'		=> $this->dashboard->getSetting()
		];

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
		$data['tp'] = $this->dashboard->getTahun();
		$data['tp_active'] = $tp;
		$data['smt'] = $this->dashboard->getSemester();
		$data['smt_active'] = $smt;
		$data['kelass'] = $this->dropdown->getAllKelas($tp->id_tp, $smt->id_smt);
		$data['ruangs'] = $this->dropdown->getAllRuang();
		$data['sesis'] = $this->cbt->getAllKodeSesi();
		$data['kop'] = $this->dashboard->getSetting();
		$data['ujian'] = $this->dropdown->getAllJenisUjian();

		$data['mode'] = $mode;
		if ($mode == '1' || $mode == null) {
            $data['siswa'] = $this->cbt->getAllPesertaByRuang($tp->id_tp, $smt->id_smt);
        } else {
            $data['siswa'] = $this->cbt->getAllPesertaByKelas($tp->id_tp, $smt->id_smt);
        }

        if ($this->ion_auth->is_admin()) {
            $this->load->view('_templates/dashboard/_header', $data);
            //$this->load->view('cbt/cetak/peserta');
            $this->load->view('cbt/cetak/pesertaujian');
            $this->load->view('_templates/dashboard/_footer');
        } else {
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);

            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('cbt/cetak/pesertaujian');
            $this->load->view('members/guru/templates/footer');
        }
	}

    public function pengawas() {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');
        $this->load->model('Dropdown_model', 'dropdown');

        $user = $this->ion_auth->user()->row();
        $setting = $this->dashboard->getSetting();
        $jenis_selected = $this->input->get('jenis', true);
        $jenis_ujian = $this->cbt->getJenisById($jenis_selected);
        $data = [
            'user' => $user,
            'judul'	=> 'Jadwal Pengawas',
            'subjudul'=> 'Cetak Jadwal Pengawas',
            'setting'		=> $setting
        ];

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;

        $id_jenis = $this->cbt->getDistinctJenisJadwal($tp->id_tp, $smt->id_smt);
        $ids = [];
        if (count($id_jenis)>0) {
            foreach ($id_jenis as $jenis) {
                array_push($ids, $jenis->id_jenis);
            }
        }

        if (count($ids)>0) {
            $data['jenis'] = $this->cbt->getAllJenisUjianByArrJenis($ids);
        } else {
            $data['jenis'] = [''=>'belum ada jadwal ujian'];
        }

        //$level_selected = $this->input->get('level', true);
        $filter_selected = $this->input->get('filter', true);
        $dari_selected = $this->input->get('dari', true);
        $sampai_selected = $this->input->get('sampai', true);

        $data['filter'] = ['0'=>'Semua', '1'=>'Tanggal'];
        $data['jenis_selected'] = $jenis_selected;
        $data['jenis_ujian'] = $jenis_ujian;
        $data['filter_selected'] = $filter_selected;
        $data['dari_selected'] = $dari_selected;
        $data['sampai_selected'] = $sampai_selected;

        $pengawas = [];
        if ($jenis_selected != null) {
            $pengawas = $this->cbt->getAllPengawas($tp->id_tp, $smt->id_smt);
        }
        $data['pengawas'] = $pengawas;
        $gurus = $this->dropdown->getAllGuru();

        $jadwals = [];
        if ($jenis_selected!=null) {
            $jadwals = $this->cbt->getJadwalByJenis($jenis_selected, '0', $dari_selected, $sampai_selected);
        }

        $arrLevel = [];
        foreach ($jadwals as $jadwal) {
            if (!in_array($jadwal->bank_level, $arrLevel)) array_push($arrLevel, $jadwal->bank_level);
        }

        $kelas_level = [];
        if (count($arrLevel)>0) {
            $kelas_level = $this->cbt->getDistinctKelasLevel($tp->id_tp, $smt->id_smt, $arrLevel);
            $data['kelas_level'] = $kelas_level;
        }

        $arrKls = [];
        foreach ($kelas_level as $kl) {
            array_push($arrKls, $kl->id_kelas);
        }
        //$siswas = $this->cbt->getSiswaByKelasArray($tp->id_tp, $smt->id_smt, $arrKls);

        $jadwal_pengawas = [];
        if (count($arrKls)>0) {
            $ruangs = $this->cbt->getDistinctRuang($tp->id_tp, $smt->id_smt, $arrKls);
            $data['ruang'] = $ruangs;

            foreach ($ruangs as $id_ruang=>$ruang) {
                foreach ($ruang as $id_sesi=>$sesi) {
                    foreach ($kelas_level as $kl) {
                        foreach ($jadwals as $jadwal) {
                            if ($jadwal->bank_level == $kl->level_id) {
                                $jadwal_pengawas[$jadwal->tgl_mulai][$id_ruang][$id_sesi][$jadwal->kode] = $jadwal;
                            }
                        }
                    }
                }
            }
        }

        $perRuang = [];
        $result = [];
        foreach ($jadwal_pengawas as $jadwal_pengawa) { //tgl
            foreach ($jadwal_pengawa as $r=>$jp) { //ruang
                foreach ($jp as $s=>$j) { //sesi
                    foreach ($j as $m=>$km) { // mapel
                        $nr = $ruangs[$r][$s]->nama_ruang;
                        $ns = $ruangs[$r][$s]->nama_sesi;
                        $ir = $ruangs[$r][$s]->ruang_id;
                        $is = $ruangs[$r][$s]->sesi_id;

                        $sel = isset($pengawas[$km->id_jadwal]) &&
                        isset($pengawas[$km->id_jadwal][$ir]) &&
                        isset($pengawas[$km->id_jadwal][$ir][$is])
                            ? explode(',', $pengawas[$km->id_jadwal][$ir][$is]->id_guru ?? '') : [];

                        $jp = 0;
                        $jpp = count($sel);
                        $pw = '';
                        foreach ($sel as $p) {
                            if (isset($gurus[$p])) {
                                $pw .= $gurus[$p];
                                $jp += 1;
                                if ($jp < $jpp) $pw .= '<br>';
                            }
                        }
                        $siswas = $this->cbt->getSiswaByRuang($tp->id_tp, $smt->id_smt, $ir, $is);

                        $forAdd = json_decode(json_encode([
                            'jml_siswa' => count($siswas),
                            'tanggal' => $km->tgl_mulai,
                            'ruang' => $nr,
                            'sesi' => $ns,
                            'mapel' => $km->nama_mapel,
                            'waktu' => $km->jam_ke,
                            'pengawas' => $pw
                        ]));
                        array_push($result, $forAdd);

                        if (isset($perRuang[$forAdd->ruang])) {
                            array_push($perRuang[$forAdd->ruang], $forAdd);
                        } else {
                            $perRuang[$forAdd->ruang] = [];
                            array_push($perRuang[$forAdd->ruang], $forAdd);
                        }
                    }
                }
            }
        }

        $data['jadwals'] = $result;
        $data['jadwals_ruang'] = $perRuang;
        $data['profile'] = $this->dashboard->getProfileAdmin($user->id);
        $data['ruang_sesi'] = $this->cbt->getRuangSesi($tp->id_tp, $smt->id_smt);

        $data['sesi'] = $this->dropdown->getAllSesi();


        if ($this->ion_auth->is_admin()) {
            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('cbt/cetak/pengawas');
            $this->load->view('_templates/dashboard/_footer');
        } else {
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);

            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('cbt/cetak/pengawas');
            $this->load->view('members/guru/templates/footer');
        }
    }

    public function qrSiswa() {
        if (!$this->ion_auth->is_admin()) {
            show_error('Hanya Administrator yang diberi hak untuk mencetak QR Code Login Siswa.', 403, 'Akses Terlarang');
        }
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');
        $this->load->model('Dropdown_model', 'dropdown');

        $user = $this->ion_auth->user()->row();
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();

        $data = [
            'user' => $user,
            'judul' => 'Cetak QR Code Siswa',
            'subjudul' => 'Cetak QR Code Login Siswa (Ukuran Besar)',
            'profile' => $this->dashboard->getProfileAdmin($user->id),
            'setting' => $this->dashboard->getSetting(),
            'tp' => $this->dashboard->getTahun(),
            'tp_active' => $tp,
            'smt' => $this->dashboard->getSemester(),
            'smt_active' => $smt,
            'kartu' => $this->cbt->getSettingKartu(),
            'kelas' => $this->dropdown->getAllKelas($tp->id_tp, $smt->id_smt),
            'ruang' => $this->dropdown->getAllRuang(),
            'sesi' => $this->dropdown->getAllSesi(),
        ];

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('cbt/cetak/qrsiswa');
        $this->load->view('_templates/dashboard/_footer');
    }

    public function getQrSiswa() {
        if (!$this->ion_auth->is_admin()) {
            $this->output->set_status_header(403);
            $this->output_json(['status' => false, 'siswa' => [], 'message' => 'Hanya Administrator yang diizinkan mengakses data QR siswa.']);
            return;
        }
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();

        $mode = $this->input->get('mode', true) ?: 'kelas';
        $kelas = $this->input->get('kelas', true);
        $ruang = $this->input->get('ruang', true);
        $sesi = $this->input->get('sesi', true);

        if ($mode === 'ruang') {
            $s = ($sesi === null || $sesi === '' || $sesi === 'all' || $sesi === 'null') ? null : $sesi;
            $r = ($ruang === null || $ruang === '' || $ruang === 'all' || $ruang === 'null') ? 'all' : $ruang;
            $siswas = $this->cbt->getSiswaByRuang($tp->id_tp, $smt->id_smt, $r, $s);
        } else {
            $k = ($kelas === null || $kelas === '' || $kelas === 'all') ? 'all' : $kelas;
            $siswas = $this->cbt->getQrSiswaByKelas($tp->id_tp, $smt->id_smt, $k);
        }

        $this->output_json([
            'status' => true,
            'siswa' => $siswas,
            'mode' => $mode
        ]);
    }

    public function absenPengawas() {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');
        $this->load->model('Dropdown_model', 'dropdown');
        $this->load->model('Rapor_model', 'rapor');

        $user = $this->ion_auth->user()->row();
        $setting = $this->dashboard->getSetting();
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();

        $id_jenis = $this->cbt->getDistinctJenisJadwal($tp->id_tp, $smt->id_smt);
        $ids = [];
        if (is_array($id_jenis) && count($id_jenis) > 0) {
            foreach ($id_jenis as $j) {
                $ids[] = $j->id_jenis;
            }
        }
        $jenis_list = count($ids) > 0
            ? $this->cbt->getAllJenisUjianByArrJenis($ids)
            : ['' => 'Belum ada jadwal ujian'];

        $jenis_selected = $this->input->get('jenis', true);
        if (($jenis_selected === null || $jenis_selected === '') && count($ids) > 0) {
            $jenis_selected = $ids[0];
        }
        $jenis_ujian = !empty($jenis_selected) ? $this->cbt->getJenisById($jenis_selected) : null;

        $filter_selected = $this->input->get('filter', true);
        if ($filter_selected === null || $filter_selected === '') $filter_selected = '0';
        $dari_selected = $filter_selected === '1' ? $this->input->get('dari', true) : null;
        $sampai_selected = $filter_selected === '1' ? $this->input->get('sampai', true) : null;

        $ruang_selected = $this->input->get('ruang', true);
        if ($ruang_selected === null || $ruang_selected === '') $ruang_selected = 'all';

        $group_selected = $this->input->get('group', true);
        if (!in_array($group_selected, ['tanggal', 'all', 'ruang'], true)) {
            $group_selected = 'tanggal';
        }

        $rows = [];
        if (!empty($jenis_selected)) {
            $rows = $this->cbt->getAbsenPengawasData($tp->id_tp, $smt->id_smt, $jenis_selected, $dari_selected, $sampai_selected, $ruang_selected);
        }

        $absen_groups = [];
        if (!empty($rows)) {
            if ($group_selected === 'ruang') {
                foreach ($rows as $row) {
                    $key = $row->ruang ?: 'Tanpa Ruang';
                    $absen_groups[$key][] = $row;
                }
            } elseif ($group_selected === 'all') {
                $absen_groups['Semua Jadwal & Ruang'] = $rows;
            } else {
                foreach ($rows as $row) {
                    $key = $row->tanggal ?: '-';
                    $absen_groups[$key][] = $row;
                }
            }
        }

        $ruang_opts = ['all' => 'Semua Ruang'];
        $all_ruangs = $this->dropdown->getAllRuang();
        if (is_array($all_ruangs)) {
            foreach ($all_ruangs as $rk => $rv) {
                $ruang_opts[$rk] = $rv;
            }
        }

        $data = [
            'user' => $user,
            'judul' => 'Cetak Absen Pengawas',
            'subjudul' => 'Daftar Hadir Pengawas Ujian',
            'setting' => $setting,
            'kop' => $this->cbt->getSettingKopAbsensi(),
            'setting_rapor' => $this->rapor->getRaporSetting($tp->id_tp, $smt->id_smt),
            'profile' => $this->dashboard->getProfileAdmin($user->id),
            'tp' => $this->dashboard->getTahun(),
            'tp_active' => $tp,
            'smt' => $this->dashboard->getSemester(),
            'smt_active' => $smt,
            'jenis' => $jenis_list,
            'jenis_selected' => $jenis_selected,
            'jenis_ujian' => $jenis_ujian,
            'filter' => ['0' => 'Semua Tanggal', '1' => 'Rentang Tanggal'],
            'filter_selected' => $filter_selected,
            'dari_selected' => $dari_selected,
            'sampai_selected' => $sampai_selected,
            'ruang_opts' => $ruang_opts,
            'ruang_selected' => $ruang_selected,
            'group_opts' => ['tanggal' => 'Pisah Per Tanggal', 'all' => 'Gabungkan Semua', 'ruang' => 'Pisah Per Ruang'],
            'group_selected' => $group_selected,
            'absen_groups' => $absen_groups,
        ];

        if ($this->ion_auth->is_admin()) {
            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('cbt/cetak/absenpengawas');
            $this->load->view('_templates/dashboard/_footer');
        } else {
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);

            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('cbt/cetak/absenpengawas');
            $this->load->view('members/guru/templates/footer');
        }
    }
}

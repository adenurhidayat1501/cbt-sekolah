<?php
/**
 * Created by IntelliJ IDEA.
 * User: multazam
 * Date: 07/07/20
 * Time: 14:10
 *
 * @property CI_User_agent $agent
 * @property Exambro_model $exambro
 */

class Siswa extends CI_Controller
{

    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
        }
        $this->load->library('upload');
        $this->load->library(['datatables', 'form_validation']); // Load Library Ignited-Datatables
        $this->load->library('user_agent');
        $this->form_validation->set_error_delimiters('', '');
    }

    public function output_json($data, $encode = true)
    {
        if ($encode) $data = json_encode($data);
        $this->output->set_content_type('application/json')->set_output($data);
    }

    public function index()
    {
    }

    public function getPost()
    {
        $this->load->model('Post_model', 'post');
        $kode = $this->input->get('kelas', true);
        //$this->input->get()->getPostForUser("'%siswa%'")
        $post = $this->post->getPostForUser("'%siswa%'", "'%" . $kode . "%'");
        $this->output_json($post);
    }

    public function getComment($id_post, $page)
    {
        $perPage = 5;
        $offset = $page * $perPage;
        $this->db->query('SET SQL_BIG_SELECTS=1');
        $this->db->select('a.*, b.nama_guru, b.foto, c.nama as nama_siswa, c.foto as foto_siswa, (SELECT COUNT(post_reply.id_reply) FROM post_reply WHERE a.id_comment = post_reply.id_comment) AS jml');
        $this->db->from('post_comments a');
        $this->db->join('master_guru b', 'a.dari=b.id_guru', 'left');
        $this->db->join('master_siswa c', 'a.dari=c.id_siswa', 'left');
        $this->db->order_by('a.tanggal', 'desc');
        $this->db->where('a.id_post', $id_post);
        $this->db->limit($perPage, $offset);
        $comment = $this->db->get()->result();

        $this->output_json($comment);
    }

    public function getReplies($id_comment, $page)
    {
        $perPage = 5;
        $offset = $page * $perPage;
        $this->db->query('SET SQL_BIG_SELECTS=1');
        $this->db->select('a.*, b.nama_guru, b.foto, c.nama as nama_siswa, c.foto as foto_siswa');
        $this->db->from('post_reply a');
        $this->db->join('master_guru b', 'a.dari=b.id_guru', 'left');
        $this->db->join('master_siswa c', 'a.dari=c.id_siswa', 'left');
        $this->db->order_by('a.tanggal', 'desc');
        $this->db->where('a.id_comment', $id_comment);
        $this->db->limit($perPage, $offset);
        $replies = $this->db->get()->result();

        $this->output_json($replies);
    }

    public function saveKomentar()
    {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $siswa = $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);
        $dari = $siswa->id_siswa;
        $dari_group = 3;
        $data = [
            'type' => '1',
            'id_post' => $this->input->post('id_post'),
            'dari' => $dari,
            'dari_group' => $dari_group,
            'text' => $this->input->post('text'),
        ];

        $insert = $this->db->replace('post_comments', $data);

        $id = $this->db->insert_id();
        $this->db->query('SET SQL_BIG_SELECTS=1');
        $this->db->select('a.*, b.nama_guru, b.foto, c.nama as nama_siswa, c.foto as foto_siswa, (SELECT COUNT(post_reply.id_reply) FROM post_reply WHERE a.id_comment = post_reply.id_comment) AS jml');
        $this->db->from('post_comments a');
        $this->db->join('master_guru b', 'a.dari=b.id_guru', 'left');
        $this->db->join('master_siswa c', 'a.dari=c.id_siswa', 'left');
        $this->db->order_by('a.tanggal', 'desc');
        $this->db->where('a.id_comment', $id);
        $comment = $this->db->get()->result();

        $this->output_json($comment);
    }

    public function saveBalasan()
    {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');
        $this->load->model('Post_model', 'post');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $siswa = $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);
        $dari = $siswa->id_siswa;
        $dari_group = 3;
        $data = [
            'id_comment' => $this->input->post('id_comment'),
            'dari' => $dari,
            'dari_group' => $dari_group,
            'text' => $this->input->post('text'),
        ];

        $insert = $this->db->replace('post_reply', $data);

        $id = $this->db->insert_id();
        $this->db->query('SET SQL_BIG_SELECTS=1');
        $this->db->select('a.*, b.nama_guru, b.foto, c.nama as nama_siswa, c.foto as foto_siswa');
        $this->db->from('post_reply a');
        $this->db->join('master_guru b', 'a.dari=b.id_guru', 'left');
        $this->db->join('master_siswa c', 'a.dari=c.id_siswa', 'left');
        $this->db->order_by('a.tanggal', 'desc');
        $this->db->where('a.id_reply', $id);
        $replies = $this->db->get()->result();

        $this->output_json($replies);
    }

    public function jadwalPelajaran()
    {
        $this->load->model('Master_model', 'master');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Kelas_model', 'kelas');
        $this->load->model('Cbt_model', 'cbt');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $siswa = $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);
        $setting = $this->dashboard->getSetting();
        $data = [
            'user' => $user,
            'siswa' => $siswa,
            'judul' => 'Jadwal Pelajaran',
            'subjudul' => 'Set Jadwal Pelajaran',
            'setting' => $this->dashboard->getSetting()
        ];

        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;

        $jadk = $this->kelas->getJadwalKbm($tp->id_tp, $smt->id_smt, $siswa->id_kelas);
        if ($jadk == null) {
            $data['jadwal_kbm'] = json_decode(json_encode([
                'id_tp' => $tp->tahun,
                'id_smt' => $smt->smt,
                'id_kelas' => $siswa->id_kelas,
                'kbm_jam_pel' => '',
                'kbm_jam_mulai' => '',
                'kbm_jml_mapel_hari' => '',
                'istirahat' => serialize([]),
                'ada' => false
            ]));
        } else {
            $data['jadwal_kbm'] = $jadk;
        }

        $data['id_kelas'] = $siswa->id_kelas;
        $jadm = $this->kelas->getJadwalMapelGroupJam($tp->id_tp, $smt->id_smt, $siswa->id_kelas);
        $jml_mapel = $jadk == null ? 1 : $jadk->kbm_jml_mapel_hari;
        $jadwal_mapel = [];
        if ($jadm == null) {
            for ($i = 0; $i < $jml_mapel; $i++) {
                $jadwal_mapel[] = [
                    'jadwal' => $this->kelas->getDummyJadwalMapel($tp->id_tp, $smt->id_smt, $i + 1, $siswa->id_kelas)
                ];
            }
            $data['method'] = 'add';
        } else {
            foreach ($jadm as $j) {
                $jadwal_mapel[] = [
                    'jadwal' => $this->kelas->getJadwalMapelByHari($tp->id_tp, $smt->id_smt, $j->jam_ke, $siswa->id_kelas)
                ];
            }
            $data['method'] = 'edit';
        }

        $data['jadwal_mapel'] = $jadwal_mapel;
        $data['mapels'] = $this->master->getAllMapel();
        $data['running_text'] = $this->dashboard->getRunningText();

        $this->load->view('members/siswa/templates/header', $data);
        $this->load->view('members/siswa/jadwal/data');
        $this->load->view('members/siswa/templates/footer');
    }

    public function kehadiran()
    {
        $this->load->model('Master_model', 'master');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Kelas_model', 'kelas');
        $this->load->model('Cbt_model', 'cbt');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $siswa = $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);
        $data = [
            'user' => $user,
            'siswa' => $siswa,
            'judul' => 'Absensi',
            'subjudul' => 'Kehadiran Siswa',
            'setting' => $this->dashboard->getSetting()
        ];
        $today = date('Y-m-d');
        $day = date('N', strtotime($today));
        //$day = date('N', strtotime('friday'));
        $kbm = $this->dashboard->getJadwalKbm($tp->id_tp, $smt->id_smt, $siswa->id_kelas);
        $result = $this->dashboard->loadJadwalHariIni($tp->id_tp, $smt->id_smt, $siswa->id_kelas, null);
        $jadwals = [];
        foreach ($result as $row) {
            $jadwals[$row->id_hari][$row->jam_ke] = $row;
        }
        $mapels = $this->master->getAllMapel();
        $arrIdMapel = [];
        foreach ($mapels as $mpl) {
            array_push($arrIdMapel, $mpl->id_mapel);
        }

        if ($kbm != null) {
            $bulan = date('m');
            $tahun = date('Y');
            //$b = ($i + 1) < 10 ? '0' . ($i + 1) : $i + 1;
            $tgl = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);

            $materi_sebulan = [];
            for ($i = 0; $i < $tgl; $i++) {
                $t = ($i + 1) < 10 ? '0' . ($i + 1) : $i + 1;
                $materi_sebulan[$t] = $this->kelas->getAllMateriByTgl($siswa->id_kelas, $tahun.'-'.$bulan.'-'.$t, $arrIdMapel);
            }

            $kbm->istirahat = unserialize($kbm->istirahat ?? '');
            $logs = $this->kelas->getRekapBulananSiswa(null, $siswa->id_kelas, $tahun, $bulan);
            /*
            $mapel_bulan_ini = [];
            $infos = $this->kelas->getJadwalMapelByMapel($siswa->id_kelas, null, $tp->id_tp, $smt->id_smt);
            foreach ($infos as $info) {
                $dates = $this->total_hari($info->id_hari, $bulan, $tahun);
                foreach ($dates as $date) {
                    $d = explode('-', $date);
                    $mapel_bulan_ini[$info->id_mapel][$d[2]][$info->jam_ke] = $date;
                    $res = $this->kelas->getAllMateriByTgl($siswa->id_kelas, $date, $arrIdMapel);
                    $materi_sebulan[$date] = $res;
                }
            }
            */

            $data['sebulan'] = [
                "log"=> isset($logs[$siswa->id_siswa]) ? $logs[$siswa->id_siswa] : [],
                "materis"=>$materi_sebulan,
            ];
        } else {
            $data['sebulan'] = [
                "log"=> [],
                "materis"=> [],
            ];
        }

        $data['kbm'] = $kbm;
        $data['mapels'] = $mapels;
        $data['jadwals'] = $jadwals;
        $data['jadwal'] = isset($jadwals[$day]) && $day != 7 ? $jadwals[$day] : [];
        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;
        $data['running_text'] = $this->dashboard->getRunningText();

        $this->load->view('members/siswa/templates/header', $data);
        $this->load->view('members/siswa/absensi/data');
        $this->load->view('members/siswa/templates/footer');
    }

    public function materi()
    {
        $this->getTugasMateri('1');
    }

    public function tugas()
    {
        $this->getTugasMateri('2');
    }

    private function getTugasMateri($jenis) {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Dropdown_model', 'dropdown');
        $this->load->model('Kelas_model', 'kelas');
        $this->load->model('Cbt_model', 'cbt');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $siswa = $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);
        $setting = $this->dashboard->getSetting();
        $data = [
            'user' => $user,
            'siswa' => $siswa,
            'judul' => $jenis == '1' ? 'Materi' : 'Tugas',
            'subjudul' => $jenis == '1' ? 'materi' : 'tugas',
            'setting' => $setting
        ];

        //$numday = date('N', strtotime(date("Y-m-d")));
        $jenis == null ? '1' : '2';
        $today = date("Y-m-d");
        $jadwal_seminggu = $this->kelas->loadJadwalSiswaSeminggu($tp->id_tp, $smt->id_smt, $siswa->id_kelas);
        $materi_seminggu = $this->kelas->getMateriSiswaSeminggu($tp->id_tp, $smt->id_smt, $siswa->id_kelas, $jenis);
        $mapels = $this->dropdown->getAllMapel();

        $last_week = [
            date("Y-m-d", strtotime('-7 days')),
            date("Y-m-d", strtotime('-6 days')),
            date("Y-m-d", strtotime('-5 days')),
            date("Y-m-d", strtotime('-4 days')),
            date("Y-m-d", strtotime('-3 days')),
            date("Y-m-d", strtotime('-2 days')),
            date("Y-m-d", strtotime('-1 days')),
            date("Y-m-d")
        ];

        /*
        $week = [
            date("Y-m-d", strtotime('monday this week', strtotime($today))),
            date("Y-m-d", strtotime('tuesday this week', strtotime($today))),
            date("Y-m-d", strtotime('wednesday this week', strtotime($today))),
            date("Y-m-d", strtotime('thursday this week', strtotime($today))),
            date("Y-m-d", strtotime('friday this week', strtotime($today))),
            date("Y-m-d", strtotime('saturday this week', strtotime($today)))
        ];
        */

        $materis = [];
        $logs = [];
        foreach ($last_week as $day) {
            $idhari = date('N', strtotime($day));
            $materis[$day] = [];
            if (isset($jadwal_seminggu[$idhari])) {
                foreach ($jadwal_seminggu[$idhari] as $kjam => $val) {
                    $dummy = new stdClass();
                    $dummy->id_mapel = $val->id_mapel;
                    $dummy->id_jadwal = $val->id_jadwal;
                    $dummy->nama_mapel = isset($mapels[$val->id_mapel]) ? $mapels[$val->id_mapel] : "";

                    $materis[$day][$kjam] = isset($materi_seminggu[$day]) && isset($materi_seminggu[$day][$kjam])
                        ? $materi_seminggu[$day][$kjam]
                        : $dummy;
                }

                $arrIdKjms = [];
                foreach ($materis[$day] as $mtr) {
                    if (isset($mtr->id_kjm)) array_push($arrIdKjms, $mtr->id_kjm);
                }

                $log = [];
                if (count($arrIdKjms) > 0) $log = $this->kelas->getStatusMateriSiswaByJadwal($siswa->id_siswa, $arrIdKjms);
                $logs[$day] = $log;
            }
        }

        $data['week'] = $last_week;
        $data['jadwals'] = $jadwal_seminggu;
        $data['materis'] = $materis;
        $data['logs'] = $logs;
        $data['jenis'] = $jenis;

        $data['kbm'] = $this->kelas->getJadwalKbm($tp->id_tp, $smt->id_smt, $siswa->id_kelas);
        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;
        $data['jurusan'] = $this->dropdown->getAllJurusan();
        $data['level'] = $this->dropdown->getAllLevel($setting->jenjang);
        $data['kelas'] = $this->dropdown->getAllKelas($tp->id_tp, $smt->id_smt);
        $data['running_text'] = $this->dashboard->getRunningText();

        $this->load->view('members/siswa/templates/header', $data);
        $this->load->view('members/siswa/materi/data');
        $this->load->view('members/siswa/templates/footer');
    }

    public function seminggu()
    {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Dropdown_model', 'dropdown');
        $this->load->model('Kelas_model', 'kelas');

        $id_siswa = $this->input->get('id_siswa', true);
        $id_kelas = $this->input->get('id_kelas', true);
        $tgl = $this->input->get('tgl', true);
        $jenis = $this->input->get('jenis', true);

        $mapels = $this->dropdown->getAllMapel();
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $today = date($tgl);
        $numday = date('N', strtotime($tgl));
        $jadwal = $this->kelas->loadJadwalSiswaHariIni($tp->id_tp, $smt->id_smt, $id_kelas, $numday);

        $materi_hari_ini = $this->kelas->getMateriSiswa($id_kelas, $today, $jenis);
        $materi = [];
        foreach ($jadwal as $key => $value) {
            $materi['materi'][$key] = isset($materi_hari_ini[$key]) ? $materi_hari_ini[$key] :
                [
                    'id_mapel' => $value->id_mapel,
                    'id_jadwal' => $value->id_jadwal,
                    'nama_mapel' => isset($mapels[$value->id_mapel]) ? $mapels[$value->id_mapel] : ""
                ];
        };

        $arrIdKjm = [];
        foreach ($materi['materi'] as $mtr) {
            if (isset($mtr->id_kjm)) array_push($arrIdKjm, $mtr->id_kjm);
        }

        if (count($arrIdKjm) > 0)
            $materi['logs'] = (array)$this->kelas->getStatusMateriSiswaByJadwal($id_siswa, $arrIdKjm);

        $materi['jadwal'] = $jadwal;

        $jadk = $this->kelas->getJadwalKbm($tp->id_tp, $smt->id_smt, $id_kelas);
        $jadk->istirahat = unserialize($jadk->istirahat ?? '');
        $materi['kbm'] = $jadk;
        $materi['seminggu'] = $this->kelas->loadJadwalSiswaSeminggu($tp->id_tp, $smt->id_smt, $id_kelas);

        $this->output_json($materi);
    }

    public function bukaMateri($id_kjm, $jamke)
    {
        $this->bukaTugasMateri($id_kjm, $jamke, '1');
    }

    public function bukaTugas($id_kjm, $jamke)
    {
        $this->bukaTugasMateri($id_kjm, $jamke, '2');
    }

    private function bukaTugasMateri($id_kjm, $jamke, $jenis) {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Kelas_model', 'kelas');
        $this->load->model('Cbt_model', 'cbt');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $siswa = $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);
        $data = [
            'user' => $user,
            'siswa' => $siswa,
            'judul' => $jenis == '1' ? 'Materi' : 'Tugas',
            'subjudul' => 'Kerjakan',
            'setting' => $this->dashboard->getSetting()
        ];

        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;
        $data['jamke'] = $jamke;
        $data['materi'] = $this->kelas->getMateriKelasSiswa($id_kjm, $jenis);
        $logs = $this->kelas->getStatusMateriSiswa($id_kjm);
        if (isset($logs[$siswa->id_siswa])) {
            $logs[$siswa->id_siswa]->file = unserialize($logs[$siswa->id_siswa]->file ?? '');
        }

        $data['kjm'] = $id_kjm;
        $data['logs'] = isset($logs[$siswa->id_siswa]) ? $logs[$siswa->id_siswa] : null;
        $data['running_text'] = $this->dashboard->getRunningText();

        $this->load->view('members/siswa/templates/header', $data);
        $this->load->view('members/siswa/materi/view');
        $this->load->view('members/siswa/templates/footer');
    }

    public function saveLogMateri()
    {
        $this->load->model('Kelas_model', 'kelas');
        $id_siswa = $this->input->get('id_siswa', true);
        $id_kjm = $this->input->get('id_kjm', true);
        $jamke = $this->input->get('jamke', true);
        $mapel = $this->input->get('mapel', true);

        $this->output_json($this->kelas->saveLog('log_materi', $id_siswa, $id_kjm, $jamke, $mapel, 'Membuka materi'));
    }

    public function saveLogTugas()
    {
        $this->load->model('Kelas_model', 'kelas');
        $id_siswa = $this->input->get('id_siswa', true);
        $id_kjm = $this->input->get('id_kjm', true);
        $jamke = $this->input->get('jamke', true);
        $mapel = $this->input->get('mapel', true);

        $this->output_json($this->kelas->saveLog('log_materi', $id_siswa, $id_kjm, $jamke, $mapel, 'Membuka tugas'));
        //$data['log_mulai'] = $id_siswa.$id_kjm.$jamke.(1);
        //$this->output_json($data);
    }

    public function saveFileMateriSelesai()
    {
        $id_siswa = $this->input->post('id_siswa', true);
        $id_kjm = $this->input->post('id_kjm', true);
        $isi_materi = $this->input->post('isi_materi', true);
        $jamke = $this->input->post('jamke', true);
        $attach = json_decode($this->input->post('attach', true));

        $src_file = [];
        foreach ($attach as $at) {
            if ($at->name != null) {
                $src_file[] = [
                    'src' => $at->src,
                    'size' => $at->size,
                    'type' => $at->type,
                    'name' => $at->name
                ];
            }
        }

        $id_log = $id_siswa . $id_kjm;
        $insert = [
            'id_siswa' => $id_siswa,
            'id_materi' => $id_kjm,
            'finish_time' => date('Y-m-d H:i:s'),
            'jam_ke' => $jamke,
            'log_desc' => 'Menyelesaikan materi',
            'text' => $isi_materi,
            'file' => serialize($src_file)
        ];

        $this->db->where('id_log', $id_log);
        $q = $this->db->get('log_materi');

        if ($q->num_rows() > 0) {
            $this->db->where('id_log', $id_log);
            $update = $this->db->update('log_materi', $insert);
        } else {
            $this->db->set('id_log', $id_log);
            $update = $this->db->insert('log_materi', $insert);
        }

        $data['status'] = $update;
        $this->output_json($data);
    }

    public function saveFileTugasSelesai()
    {
        $id_siswa = $this->input->post('id_siswa', true);
        $id_kjm = $this->input->post('id_kjm', true);
        $isi_tugas = $this->input->post('isi_tugas', true);
        $jamke = $this->input->post('jamke', true);
        $attach = json_decode($this->input->post('attach', true));

        $src_file = [];
        foreach ($attach as $at) {
            if ($at->name != null) {
                $src_file[] = [
                    'src' => $at->src,
                    'size' => $at->size,
                    'type' => $at->type,
                    'name' => $at->name
                ];
            }
        }

        $id_log = $id_siswa . $id_kjm;
        $insert = [
            'id_siswa' => $id_siswa,
            'id_materi' => $id_kjm,
            'jam_ke' => $jamke,
            'log_desc' => 'Menyelesaikan tugas',
            'text' => $isi_tugas,
            'file' => serialize($src_file),
        ];

        $this->db->where('id_log', $id_log);
        $q = $this->db->get('log_tugas');

        if ($q->num_rows() > 0) {
            $this->db->where('id_log', $id_log);
            $update = $this->db->update('log_tugas', $insert);
        } else {
            $this->db->set('id_log', $id_log);
            $update = $this->db->insert('log_tugas', $insert);
        }

        $data['status'] = $update;
        $this->output_json($data);
    }

    function uploadFile()
    {
        $data = ['status' => false];
        $max_size = $this->input->post('max-size', true);
        if (isset($_FILES["file_uploads"]["name"])) {
            $config['upload_path'] = './uploads/file_siswa/';
            $config['allowed_types'] = 'jpg|jpeg|png|gif|mpeg|mpg|mpeg3|mp3|wav|wave|mp4|avi|doc|docx|xls|xlsx|ppt|pptx|csv|pdf|rtf|txt';
            //$config['encrypt_name'] = TRUE;
            $config['max_size'] = $max_size;
            $config['overwrite'] = FALSE;

            $this->upload->initialize($config);
            if (!$this->upload->do_upload('file_uploads')) {
                $data['status'] = false;
                $data['src'] = $this->upload->display_errors();
            } else {
                $result = $this->upload->data();
                $data['src'] = 'uploads/file_siswa/' . $result['file_name'];
                $data['filename'] = pathinfo($result['file_name'], PATHINFO_FILENAME);
                $data['status'] = true;
            }

            $data['type'] = $_FILES['file_uploads']['type'];
            $data['size'] = $_FILES['file_uploads']['size'];
        }
        $this->output_json($data);
    }

    function deleteFile()
    {
        $src = $this->input->post('src', true);
        if (!empty($src)) {
            $filename = basename($src);
            $target = FCPATH . 'uploads/file_siswa/' . $filename;
            if (is_file($target) && file_exists($target)) {
                if (@unlink($target)) {
                    echo 'File Delete Successfully';
                    return;
                }
            }
        }
        echo 'Gagal menghapus file';
    }

    public function leavecbt($id_jadwal, $id_siswa) {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');
        $user = $this->ion_auth->user()->row();
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $siswa = ($user && $tp && $smt) ? $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt) : null;
        if ($siswa && $siswa->id_siswa == $id_siswa) {
            $this->db->set('agent', 'illegal agent');
            $this->db->set('device', 'illegal device');
            $this->db->where('id_log', $id_siswa .'0'. $id_jadwal . '1');
            $this->db->update('log_ujian');
        }
        redirect('logout', 'refresh');
    }

    public function cbt(){
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Dropdown_model', 'dropdown');
        $this->load->model('Kelas_model', 'kelas');
        $this->load->model('Cbt_model', 'cbt');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $siswa = $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);
        $data = [
            'user' => $user,
            'siswa' => $siswa,
            'judul' => 'Penilaian',
            'setting' => $this->dashboard->getSetting()
        ];

        //$numday = date('N', strtotime(date("Y-m-d")));
        $today = strtotime(date('Y-m-d'));
        $cbt_info = $this->cbt->getSiswaCbtInfo($siswa->id_siswa, $tp->id_tp, $smt->id_smt);
        if ($cbt_info != null) {
            $cbt_info->no_peserta = $this->cbt->getNomorPeserta($siswa->id_siswa);
        }

        $cbt_jadwal = $this->cbt->getJadwalCbt($tp->id_tp, $smt->id_smt, $siswa->level_id);
        $jadwal_ujian_aktif = [];
        $timer = [];
        foreach ($cbt_jadwal as $key => $jadwal) {
            $kk = unserialize($jadwal->bank_kelas ?? '');
            $arrKelasCbt = [];
            foreach ($kk as $k) {
                array_push($arrKelasCbt, $k['kelas_id']);
            }

            if ($cbt_info != null && in_array($cbt_info->id_kelas, $arrKelasCbt) && $jadwal->status === '1') {
                $mulai = strtotime($jadwal->tgl_mulai);
                $selesai = strtotime($jadwal->tgl_selesai);
                if ($today >= $mulai && $today <= $selesai) {
                    if ($jadwal->soal_agama == '-' || $jadwal->soal_agama == '0' || $jadwal->soal_agama == $siswa->agama) {
                        if (isset($jadwal_ujian_aktif[$jadwal->tgl_mulai])) {
                            array_push($jadwal_ujian_aktif[$jadwal->tgl_mulai], $jadwal);
                        } else {
                            $jadwal_ujian_aktif[$jadwal->tgl_mulai] = [];
                            array_push($jadwal_ujian_aktif[$jadwal->tgl_mulai], $jadwal);
                        }
                    }
                }
            }
            $timer[$jadwal->id_jadwal] = $this->cbt->getElapsed($siswa->id_siswa .'0'. $jadwal->id_jadwal);
        }

        //$data['cbt_test'] = $cbt_jadwal;
        $data['cbt_info'] = $cbt_info;
        $data['cbt_jadwal'] = $jadwal_ujian_aktif;
        $data['guru'] = $this->cbt->getDataGuru();
        //$data['kbm'] = $this->kelas->getJadwalKbm($tp->id_tp, $smt->id_smt, $siswa->id_kelas);
        $data['sesi'] = $this->dropdown->getAllWaktuSesi();
        $data['elapsed'] = $timer;
        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;
        $data['running_text'] = $this->dashboard->getRunningText();

        $this->load->view('members/siswa/templates/header', $data);
        $this->load->view('members/siswa/cbt/data');
        $this->load->view('members/siswa/templates/footer');
    }

    private function enforce_exambro_if_required($json_mode = false) {
        $this->load->model('Exambro_model', 'exambro');
        $ex = $this->exambro->getSetting();
        if (empty($ex->require_exambro)) {
            return;
        }
        if ($this->exambro->isExambroUserAgent()) {
            return;
        }

        if ($json_mode) {
            $this->output_json([
                'token' => false,
                'token_msg' => 'Ujian wajib diakses menggunakan aplikasi resmi Saduci Exambro Android.',
                'support' => false,
                'izinkan' => false,
            ]);
            exit();
        }

        $dlUrl = trim($ex->apk_download_url ?? '');
        $dlBtn = $dlUrl !== ''
            ? '<a href="' . htmlspecialchars($dlUrl, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;margin-top:16px;padding:12px 22px;background:#0284c7;color:#fff;text-decoration:none;border-radius:10px;font-weight:700;">⬇️ Unduh Aplikasi Saduci Exambro</a>'
            : '';

        header('HTTP/1.1 403 Forbidden');
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
           . '<title>Wajib Saduci Exambro</title></head>'
           . '<body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0f172a;font-family:system-ui,-apple-system,sans-serif;padding:20px;color:#f8fafc;">'
           . '<div style="max-width:440px;width:100%;background:#1e293b;border:1px solid #334155;border-radius:16px;padding:28px;text-align:center;">'
           . '<div style="font-size:48px;margin-bottom:8px;">🛡️</div>'
           . '<h2 style="margin:0 0 10px;color:#38bdf8;">Wajib Aplikasi Saduci Exambro</h2>'
           . '<p style="margin:0;color:#cbd5e1;font-size:14px;line-height:1.6;">Mode keamanan ujian aktif. Halaman ujian tidak dapat dibuka melalui browser biasa (Chrome/Safari/dll). Silakan tutup browser ini dan masuk melalui aplikasi resmi <b>Saduci Exambro</b>.</p>'
           . $dlBtn
           . '<div style="margin-top:18px;"><a href="' . base_url('siswa/cbt') . '" style="color:#94a3b8;font-size:13px;">← Kembali ke Daftar Ujian</a></div>'
           . '</div></body></html>';
        exit();
    }

    /**
     * Ambil siswa yang sedang login dari session (mencegah IDOR parameter POST/URL)
     */
    private function getLoggedInSiswa($tp, $smt) {
        $user = $this->ion_auth->user()->row();
        if (!$user || !$tp || !$smt) {
            return null;
        }
        return $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);
    }

    /**
     * Validasi kelayakan siswa mengakses jadwal ujian tertentu:
     * - Jadwal ada, aktif (status=1), TP/SMT aktif
     * - Tanggal hari ini dalam rentang tgl_mulai..tgl_selesai
     * - Kelas siswa terdaftar di bank_kelas & agama cocok (jika soal khusus agama)
     * - Opsional: jam saat ini berada di dalam rentang sesi ujian siswa
     */
    private function validateExamEligibility($siswa, $info, $tp, $smt, $checkSessionWindow = false) {
        if (!$siswa || !$info || !$tp || !$smt) {
            return ['ok' => false, 'msg' => 'Jadwal ujian tidak ditemukan atau data siswa tidak valid.'];
        }
        if ((string) $info->status !== '1') {
            return ['ok' => false, 'msg' => 'Jadwal ujian sedang tidak aktif.'];
        }
        if ((string) $info->id_tp !== (string) $tp->id_tp || (string) $info->id_smt !== (string) $smt->id_smt) {
            return ['ok' => false, 'msg' => 'Jadwal ujian bukan untuk Tahun Pelajaran / Semester aktif.'];
        }

        $today = strtotime(date('Y-m-d'));
        $mulaiTgl = strtotime(substr((string) ($info->tgl_mulai ?? ''), 0, 10));
        $selesaiTgl = strtotime(substr((string) ($info->tgl_selesai ?? ''), 0, 10));
        if (!$mulaiTgl || !$selesaiTgl || $today < $mulaiTgl || $today > $selesaiTgl) {
            return ['ok' => false, 'msg' => 'Ujian tidak dapat diakses di luar jadwal tanggal pelaksanaan.'];
        }

        $bankKelas = @unserialize($info->bank_kelas ?? '');
        $kelasIds = [];
        if (is_array($bankKelas)) {
            foreach ($bankKelas as $bk) {
                if (isset($bk['kelas_id']) && $bk['kelas_id'] !== '' && $bk['kelas_id'] !== null) {
                    $kelasIds[] = (string) $bk['kelas_id'];
                }
            }
        }
        if (empty($siswa->id_kelas) || !in_array((string) $siswa->id_kelas, $kelasIds, true)) {
            return ['ok' => false, 'msg' => 'Jadwal ujian ini bukan untuk kelas Anda.'];
        }

        // Cek agama jika bank soal khusus agama tertentu
        $bankRow = $this->db->select('status, status_soal, soal_agama')->where('id_bank', $info->id_bank)->get('cbt_bank_soal')->row();
        if ($bankRow) {
            if ((string) $bankRow->status !== '1' || (string) $bankRow->status_soal !== '1') {
                return ['ok' => false, 'msg' => 'Bank soal ujian ini sedang tidak aktif.'];
            }
            $soalAgama = trim((string) ($bankRow->soal_agama ?? ''));
            if ($soalAgama !== '' && $soalAgama !== '-' && $soalAgama !== '0' && strcasecmp($soalAgama, (string) ($siswa->agama ?? '')) !== 0) {
                return ['ok' => false, 'msg' => 'Jadwal ujian ini tidak sesuai dengan mata pelajaran agama Anda.'];
            }
        }

        // Cek jam sesi ujian siswa saat masuk/mulai ujian
        if ($checkSessionWindow) {
            $cbtInfo = $this->cbt->getSiswaCbtInfo($siswa->id_siswa, $tp->id_tp, $smt->id_smt);
            if ($cbtInfo && !empty($cbtInfo->waktu_mulai) && !empty($cbtInfo->waktu_akhir)) {
                $nowTime = date('H:i:s');
                if ($nowTime < $cbtInfo->waktu_mulai || $nowTime > $cbtInfo->waktu_akhir) {
                    return ['ok' => false, 'msg' => 'Ujian hanya dapat diakses pada jam sesi Anda (' . substr($cbtInfo->waktu_mulai, 0, 5) . ' - ' . substr($cbtInfo->waktu_akhir, 0, 5) . ').'];
                }
            }
        }

        return ['ok' => true, 'msg' => ''];
    }

    /**
     * Format durasi detik server-side ke HH:MM:SS (aman untuk durasi > 24 jam)
     */
    private function formatElapsedSeconds($seconds) {
        $sec = max(0, intval($seconds));
        $h = floor($sec / 3600);
        $m = floor(($sec % 3600) / 60);
        $s = $sec % 60;
        return sprintf('%02d:%02d:%02d', $h, $m, $s);
    }

    public function konfirmasi($id_jadwal){
        $this->enforce_exambro_if_required(false);
        $this->load->model('Master_model', 'master');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $siswa = $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);

        $info = $this->cbt->getJadwalById($id_jadwal);
        $elig = $this->validateExamEligibility($siswa, $info, $tp, $smt, true);
        if (!$elig['ok']) {
            redirect('siswa/cbt');
            return;
        }
        $existingDurasi = $this->cbt->getElapsed($siswa->id_siswa . '0' . $id_jadwal);
        if ($existingDurasi != null && ((int) $existingDurasi->status === 2 || !empty($existingDurasi->selesai))) {
            redirect('siswa/cbt');
            return;
        }

        $data = [
            'user' => $user,
            'siswa' => $siswa,
            'judul' => 'Penilaian',
            'setting' => $this->dashboard->getSetting()
        ];

        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;
        $data['running_text'] = $this->dashboard->getRunningText();

        $curr_address = $this->input->ip_address();
        if ($this->agent->is_browser()){
            $curr_agent = $this->agent->browser().' '.$this->agent->version();
        }elseif ($this->agent->is_mobile()){
            $curr_agent = $this->agent->mobile();
        }else{
            $curr_agent = 'unknown';
        }
        $curr_device = $this->agent->platform();
        $data['support'] = $curr_agent != 'unknown';

        if ($info->reset_login == '1') {
            //jika jadwal menggunakan reset izin
            $log = $this->db->where('id_log', $siswa->id_siswa.'0'.$id_jadwal.'1')->get('log_ujian')->row();
            if ($log != null) {
                //jika siswa sudah login ujian
                if ($log->reset == 1) {
                    //jika sudah direset izin
                    $this->db->set('address', $curr_address);
                    $this->db->set('agent', $curr_agent);
                    $this->db->set('device', $curr_device);
                    $this->db->set('reset', 0);
                    $this->db->where('id_log', $siswa->id_siswa .'0'. $id_jadwal . '1');
                    if ($this->db->update('log_ujian')) {
                        $log = $this->db->where('id_log', $siswa->id_siswa.'0'.$id_jadwal.'1')->get('log_ujian')->row();
                    }
                }
                $valid = $log->address == $curr_address && $log->agent == $curr_agent && $log->device == $curr_device;
            } else {
                $valid = true;
            }
        } else {
            $valid = true;
        }

        //$data['log'] = $log;
        $data['valid'] = $valid;
        if ($valid) {
            $bank = $this->cbt->getCbt($id_jadwal);
            $data['kelas'] = $this->cbt->getKelas($tp->id_tp, $smt->id_smt);
            $guru = $this->cbt->getDataGuru();

            $cbt_info = $this->cbt->getSiswaCbtInfo($siswa->id_siswa, $tp->id_tp, $smt->id_smt);
            $pengawass = $cbt_info ? $this->cbt->getPengawas($tp->id_tp.$smt->id_smt.$id_jadwal.$cbt_info->id_ruang.$cbt_info->id_sesi) : null;
            $pengawas = [];
            if ($pengawass != null && trim((string) ($pengawass->id_guru ?? '')) !== '') {
                $pengawas = $this->master->getGuruByArrId(array_filter(explode(",", $pengawass->id_guru)));
            }

            $data['bank'] = $bank;
            $data['guru'] = $guru;
            $data['pengawas'] = $pengawas;
            //$data['elapsed'] = $this->cbt->getElapsed($siswa->id_siswa .'0'. $id_jadwal);
        }

        $this->load->view('members/siswa/templates/header', $data);
        $this->load->view('members/siswa/cbt/konfirmasi');
        $this->load->view('members/siswa/templates/footer');
    }

    public function validasiSiswa() {
        $this->enforce_exambro_if_required(true);
        $this->load->model('Cbt_model', 'cbt');
        $this->load->model('Dashboard_model', 'dashboard');

        $id_jadwal = (int) $this->input->post('jadwal', true);
        $token_siswa = trim((string) ($this->input->post('token', true) ?? ''));

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $siswa = $this->getLoggedInSiswa($tp, $smt);
        $info = $this->cbt->getJadwalById($id_jadwal);

        $elig = $this->validateExamEligibility($siswa, $info, $tp, $smt, true);
        if (!$elig['ok']) {
            $this->output_json([
                'token' => false,
                'token_msg' => $elig['msg'],
                'support' => false,
                'izinkan' => false,
                'ada_waktu' => false,
            ]);
            return;
        }

        // Gunakan id_siswa dari session & id_bank dari database (anti manipulasi POST)
        $id_siswa = $siswa->id_siswa;
        $id_bank = $info->id_bank;

        $this->db->trans_start();

        $token_valid = true;
        // cek token
        if ($info->token == '1') {
            $token = $this->cbt->getToken();
            if ($token == null) {
                $token_valid = false;
                $data['token_msg'] = 'Token tidak ada';
            } else {
                $token_valid = hash_equals(strtoupper(trim((string) $token->token)), strtoupper($token_siswa));
                $data['token_msg'] = $token_valid ? '' : 'Token salah';
            }
        }
        $data['token'] = $token_valid;

        if ($token_valid) {
            $curr_address = $this->input->ip_address();
            if ($this->agent->is_browser()){
                $curr_agent = $this->agent->browser().' '.$this->agent->version();
            }elseif ($this->agent->is_mobile()){
                $curr_agent = $this->agent->mobile();
            }else{
                $curr_agent = 'unknown';
            }
            $curr_device = $this->agent->platform();
            $support = $curr_agent != 'unknown';
            $data['support'] = $support;

            if ($support) {
                // cek log_ujian
                $mulai_baru = false;
                $cek_reset_waktu = false;
                $log = $this->db->where('id_log', $id_siswa.'0'.$id_jadwal.'1')->get('log_ujian')->row();
                if ($log == null) { // tidak ada log = mulai baru
                    $inserted = $this->cbt->saveLog($id_siswa, $id_jadwal, 1, 'Memulai Ujian');
                    if ($inserted) { // berhasil memulai
                        $log = $this->db->where('id_log', $id_siswa.'0'.$id_jadwal.'1')->get('log_ujian')->row();
                        $izinkan = true;
                        $mulai_baru = true;
                    } else { // tidak berhasil memulai
                        $izinkan = false;
                        $mulai_baru = false;
                    }
                } else { // ada log ujian
                    // cek reset izin
                    if ($info->reset_login == '1') { // jadwal ceklis reset izin
                        if ($log->address == $curr_address
                            && $log->agent == $curr_agent
                            && $log->device == $curr_device) { // tidak pindah komputer
                            $izinkan = true;
                            $mulai_baru = false;
                        } else { // pindah komputer, harus ada izin admin
                            if ($log->reset == '0') { // belum diizinkan
                                $izinkan = false;
                            } else { // sudah diizinkan ($log->reset == '1')
                                $this->db->set('address', $curr_address);
                                $this->db->set('agent', $curr_agent);
                                $this->db->set('device', $curr_device);
                                $this->db->set('reset', 0);
                                $this->db->where('id_log', $id_siswa .'0'. $id_jadwal . '1');
                                if ($this->db->update('log_ujian')) {
                                    $log = $this->db->where('id_log', $id_siswa.'0'.$id_jadwal.'1')->get('log_ujian')->row();
                                    $izinkan = true;
                                    $mulai_baru = false;
                                } else {
                                    $izinkan = false;
                                    $mulai_baru = false;
                                }
                                // cek apakah kehabisan waktu?
                                $cek_reset_waktu = true;
                            }
                        }
                    } else { // jadwal tidak ceklist reset izin
                        $izinkan = true;
                        $mulai_baru = false;
                    }
                }
                $data['izinkan'] = $izinkan;
                $data['log'] = $log;

                $mulai_baru_d = false;
                $ada_waktu = false;
                if ($izinkan || $cek_reset_waktu) {
                    // cek durasi ujian dan durasi siswa
                    $elapsed = $this->cbt->getElapsed($id_siswa .'0'. $id_jadwal);
                    if ($elapsed == null) {
                        $ada_waktu = true;
                        $mulai_baru_d = true;
                        $insert = [
                            'id_durasi' => $id_siswa .'0'. $id_jadwal,
                            'id_siswa' => $id_siswa,
                            'id_jadwal' => $id_jadwal,
                            'status' => 1,
                            'mulai' => date('Y-m-d H:i:s'),
                            'lama_ujian' => '00:00:00',
                            'reset' => 0,
                        ];
                        $this->db->insert('cbt_durasi_siswa', $insert);
                    } elseif ((int) $elapsed->status === 2 || !empty($elapsed->selesai)) {
                        // Ujian sudah selesai: jangan izinkan reset atau masuk ulang
                        $ada_waktu = false;
                        $data['warn'] = [
                            'status' => 1,
                            'msg' => 'Anda sudah menyelesaikan ujian ini.'
                        ];
                    } else {
                        $mulai_baru_d = $elapsed->reset == '3';
                        // cek reset waktu
                        // 0=tidak, 1=reset dari 0, 2=reset dari sisa waktu, 3=ulangi jadwal
                        if ($elapsed->reset == '1') {
                            $ada_waktu = true;
                            $this->db->set('lama_ujian', '00:00:00');
                            $this->db->set('mulai', date('Y-m-d H:i:s'));
                            $this->db->set('reset', 0);
                            $this->db->where('id_durasi', $id_siswa .'0'. $id_jadwal);
                            $data['update_reset'] = $this->db->update('cbt_durasi_siswa');
                        } elseif ($elapsed->reset == '2') {
                            $ada_waktu = true;
                            $dt = explode(':', $elapsed->lama_ujian ?? '00:00:00');
                            $h = isset($dt[0]) ? max(0, (int)$dt[0]) : 0;
                            $m = isset($dt[1]) ? max(0, (int)$dt[1]) : 0;
                            $s = isset($dt[2]) ? max(0, (int)$dt[2]) : 0;
                            $time = new DateTime();
                            $time->sub(new DateInterval('PT'.$h .'H'. $m .'M'.$s.'S'));

                            $this->db->set('mulai', $time->format('Y-m-d H:i:s'));
                            $this->db->set('reset', 0);
                            $this->db->where('id_durasi', $id_siswa .'0'. $id_jadwal);
                            $data['update_reset'] = $this->db->update('cbt_durasi_siswa');
                        } elseif ($elapsed->reset == '3') {
                            $ada_waktu = true;
                            $this->db->set('lama_ujian', '00:00:00');
                            $this->db->set('mulai', date('Y-m-d H:i:s'));
                            $this->db->set('reset', 0);
                            $this->db->where('id_durasi', $id_siswa .'0'. $id_jadwal);
                            $data['update_reset'] = $this->db->update('cbt_durasi_siswa');
                        } else {
                            // reset waktu = 0 (belum reset)
                            $mulai = new DateTime($elapsed->mulai);
                            $interval = $mulai->diff(new DateTime());
                            $minutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;

                            $data['interval'] = [
                                'days'  => $interval->days,
                                'hari'  => $interval->d,
                                'jam'   => $interval->h,
                                'menit' => $interval->i,
                                'detik' => $interval->s,
                                'total' => $minutes
                            ];

                            // status
                            // 0 = ada waktu, 1 = habis waktu
                            $ada_waktu = $minutes < $info->durasi_ujian;
                            $data['warn'] = [
                                'durasi_ujian'  => $info->durasi_ujian,
                                'siswa_mulai'   => $elapsed->mulai,
                                'durasi_siswa'  => $elapsed->lama_ujian,
                                'timer_elapsed' => $minutes,
                                'terlampaui'    => $minutes - $info->durasi_ujian,
                                'status'        => $ada_waktu ? 0 : 1,
                                'msg'           => $ada_waktu ? '' : 'Waktu ujian sudah habis'
                            ];
                        }
                    }
                }
                $data['ada_waktu'] = $ada_waktu;
                $data['elapsed'] = $this->cbt->getElapsed($id_siswa .'0'. $id_jadwal);

                if ($ada_waktu) {
                    // cek soal siswa
                    $soal = $this->cbt->getJumlahSoalSiswa($id_bank, $id_siswa);
                    if ($soal > 0) {
                        if ($mulai_baru && $mulai_baru_d) {
                            $this->db->delete('cbt_soal_siswa', array('id_jadwal' => $id_jadwal, 'id_siswa' => $id_siswa, 'id_bank' => $id_bank));
                            $nomor_soal = $this->createQueueNumber($id_siswa, $id_bank, $id_jadwal);
                            if (count($nomor_soal) > 0) $this->db->insert_batch('cbt_soal_siswa', $nomor_soal);
                        }
                    } else {
                        $nomor_soal = $this->createQueueNumber($id_siswa, $id_bank, $id_jadwal);
                        if (count($nomor_soal) > 0) $this->db->insert_batch('cbt_soal_siswa', $nomor_soal);
                    }
                    $data['jml_soal'] = $this->cbt->getJumlahSoalSiswa($id_bank, $id_siswa);
                }
            }
        }
        $this->db->trans_complete();
        if ($this->db->trans_status() === FALSE) {
            $data['izinkan'] = false;
            $data['ada_waktu'] = false;
            $data['jml_soal'] = 0;
            $data['token_msg'] = 'Server sibuk saat memulai ujian. Silakan klik MULAI kembali.';
        }
        $this->output_json($data);
    }

    private function createQueueNumber($id_siswa, $id_bank, $id_jadwal) {
        $this->load->model('Cbt_model', 'cbt');

        $cek_soal = $this->cbt->getAllIdSoal($id_bank);
        $jadwal = $this->cbt->getInfoJadwal($id_bank);

        $num1 = isset($cek_soal['1']) ? count($cek_soal['1']) : 0;
        $num2 = isset($cek_soal['2']) ? count($cek_soal['2']) : 0;
        $num3 = isset($cek_soal['3']) ? count($cek_soal['3']) : 0;
        $num4 = isset($cek_soal['4']) ? count($cek_soal['4']) : 0;
        $num5 = isset($cek_soal['5']) ? count($cek_soal['5']) : 0;
        $total = $num1 + $num2 + $num3 + $num4 + $num5;

        $ada1 = $num1 == (int) $jadwal->tampil_pg;
        $ada2 = $num2 == (int) $jadwal->tampil_kompleks;
        $ada3 = $num3 == (int) $jadwal->tampil_jodohkan;
        $ada4 = $num4 == (int) $jadwal->tampil_isian;
        $ada5 = $num5 == (int) $jadwal->tampil_esai;

        if ($ada1 && $ada2 && $ada3 && $ada4 && $ada5) {
            $opsis = $jadwal->opsi;
            if ($opsis == '2') {
                $arrOpsi = ['A', 'B'];
            } elseif ($opsis == '3') {
                $arrOpsi = ['A', 'B', 'C'];
            } elseif ($opsis == '4') {
                $arrOpsi = ['A', 'B', 'C', 'D'];
            } else {
                $arrOpsi = ['A', 'B', 'C', 'D', 'E'];
            }

            $arrNum = range(1, $total);
            if ($jadwal->acak_soal == '1') shuffle($arrNum);

            $items = [];
            $j = 0;
            foreach ($cek_soal as $jenis=>$soals) {
                foreach ($soals as $soal) {
                    if ($jenis == '1') {
                        if ($jadwal->acak_opsi == '1') shuffle($arrOpsi);
                    }

                    $item_soal['id_soal_siswa'] = $id_siswa .'0'. $id_jadwal . $id_bank . $arrNum[$j];
                    $item_soal["id_bank"] = $id_bank;
                    $item_soal["id_jadwal"] = $id_jadwal;
                    $item_soal["id_soal"] = $soal->id_soal;
                    $item_soal["id_siswa"] = $id_siswa;
                    $item_soal["jenis_soal"] = $jenis;
                    $item_soal["no_soal_alias"] = $arrNum[$j];

                    if ($jenis == '1') {
                        $item_soal["opsi_alias_a"] = $arrOpsi[0];
                        $item_soal["opsi_alias_b"] = $arrOpsi[1];
                        $item_soal["opsi_alias_c"] = isset($arrOpsi[2]) ? $arrOpsi[2] : '';
                        $item_soal["opsi_alias_d"] = isset($arrOpsi[3]) ? $arrOpsi[3] : '';
                        $item_soal["opsi_alias_e"] = isset($arrOpsi[4]) ? $arrOpsi[4] : '';
                        $item_soal["point_soal"] = $jadwal->bobot_pg > 0 ? round($jadwal->bobot_pg / $jadwal->tampil_pg, 2) : 0;
                    } elseif ($jenis == '2') {
                        $item_soal["opsi_alias_a"] = 'A';
                        $item_soal["opsi_alias_b"] = '';
                        $item_soal["opsi_alias_c"] = '';
                        $item_soal["opsi_alias_d"] = '';
                        $item_soal["opsi_alias_e"] = '';
                        $item_soal["point_soal"] = $jadwal->bobot_kompleks > 0 ? round($jadwal->bobot_kompleks / $jadwal->tampil_kompleks, 2) : 0;
                    } elseif ($jenis == '3') {
                        $item_soal["point_soal"] = $jadwal->bobot_jodohkan > 0 ? round($jadwal->bobot_jodohkan / $jadwal->tampil_jodohkan, 2) : 0;
                    } elseif ($jenis == '4') {
                        $item_soal["point_soal"] = $jadwal->bobot_isian > 0 ? round($jadwal->bobot_isian / $jadwal->tampil_isian, 2) : 0;
                    } elseif ($jenis == '5') {
                        $item_soal["point_soal"] = $jadwal->bobot_esai > 0 ? round($jadwal->bobot_esai / $jadwal->tampil_esai, 2) : 0;
                    }

                    $item_soal["jawaban_benar"] = $soal->jawaban;
                    $item_soal["soal_end"] = $j + 1 === count($arrNum) ? '1' : '0';
                    array_push($items, $item_soal);

                    $j ++;
                }
            }

            usort($items, function ($a, $b) {
                return $a['no_soal_alias'] <=> $b['no_soal_alias'];
            });

            return $items;
        } else {
            return [];
        }
    }

    public function penilaian($id_jadwal) {
        $this->enforce_exambro_if_required(false);
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $siswa = $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);

        $data = [
            'user' => $user,
            'siswa' => $siswa,
            'judul' => 'Penilaian',
            'setting' => $this->dashboard->getSetting()
        ];

        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;
        $data['running_text'] = $this->dashboard->getRunningText();
        $data['jadwal'] = $this->cbt->getCbt($id_jadwal);

        $id_durasi = $siswa->id_siswa .'0'. $id_jadwal;
        $durasi = $this->cbt->getElapsed($id_durasi);
        $info = $this->cbt->getJadwalById($id_jadwal);
        $elig = $this->validateExamEligibility($siswa, $info, $tp, $smt, false);
        if (!$elig['ok'] || $durasi == null || (int) $durasi->status === 2 || $durasi->selesai != null) {
            redirect('siswa/cbt');
            return;
        }
        $mulai = new DateTime($durasi->mulai);
        $diff = $mulai->diff(new DateTime());
        $elapsedSec = max(0, time() - strtotime($durasi->mulai));
        $durasi->diff = [
            'days' => $diff->days,
            'hari' => $diff->d,
            'jam' => $diff->h,
            'menit' => $diff->i,
            'detik' => $diff->s,
            'format' => $this->formatElapsedSeconds($elapsedSec)
        ];
        $data['elapsed'] = $durasi;

        if (!is_file(FCPATH . 'uploads/temp/exam_popup_ver.txt')) {
            $this->load->model('Exam_popup_model', 'exam_popup');
            $this->exam_popup->syncVersionFile();
        }

        $this->load->view('members/siswa/templates/header', $data);
        $this->load->view('members/siswa/cbt/ujian');
        $this->load->view('members/siswa/templates/footer');
    }

    private function checkTimer($id_siswa, $id_jadwal) {
        $this->load->model('Cbt_model', 'cbt');
        $id_durasi = $id_siswa .'0'. $id_jadwal;
        $durasi = $this->cbt->getElapsed($id_durasi);
        if ($durasi != null) {
            if ((int) $durasi->status === 2 || !empty($durasi->selesai)) {
                return false;
            }
            $elapsedSec = max(0, time() - strtotime($durasi->mulai));
            $elapsed = $this->formatElapsedSeconds($elapsedSec);
            if ($durasi->reset == '0') {
                // tidak ada reset
                $this->db->set('lama_ujian', $elapsed);
                $this->db->where('id_durasi', $id_durasi);
                $this->db->update('cbt_durasi_siswa');
                $durasi = $this->cbt->getElapsed($id_durasi);
            } elseif ($durasi->reset == '1') {
                // reset menit ke 00:00:00 dan perbarui timestamp mulai
                $this->db->set('lama_ujian', '00:00:00');
                $this->db->set('mulai', date('Y-m-d H:i:s'));
                $this->db->set('reset', 0);
                $this->db->where('id_durasi', $id_durasi);
                $this->db->update('cbt_durasi_siswa');
                $durasi = $this->cbt->getElapsed($id_durasi);
            } elseif ($durasi->reset == '3') {
                // ulangi siswa
                $durasi = false;
            } else {
                // reset == 2: lanjutkan dari sisa lama_ujian dengan memperbarui timestamp mulai
                $dt = explode(':', $durasi->lama_ujian ?? '00:00:00');
                $h = isset($dt[0]) ? max(0, (int) $dt[0]) : 0;
                $m = isset($dt[1]) ? max(0, (int) $dt[1]) : 0;
                $s = isset($dt[2]) ? max(0, (int) $dt[2]) : 0;
                $time = new DateTime();
                $time->sub(new DateInterval('PT' . $h . 'H' . $m . 'M' . $s . 'S'));
                $this->db->set('mulai', $time->format('Y-m-d H:i:s'));
                $this->db->set('reset', 0);
                $this->db->where('id_durasi', $id_durasi);
                $this->db->update('cbt_durasi_siswa');
                $durasi = $this->cbt->getElapsed($id_durasi);
            }
        } else {
            $durasi = false;
        }
        return $durasi;
    }

    public function loadNomorSoal() {
        $this->enforce_exambro_if_required(true);
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Cbt_model', 'cbt');

        $id_jadwal = (int) $this->input->post('jadwal', true);
        $nomor = (int) $this->input->post('nomor', true);
        $timer = $this->input->post('timer', true);

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $siswa = $this->getLoggedInSiswa($tp, $smt);
        $info = $this->cbt->getJadwalById($id_jadwal);
        $elig = $this->validateExamEligibility($siswa, $info, $tp, $smt, false);
        if (!$elig['ok']) {
            $this->output_json(['durasi' => false, 'status' => false, 'message' => $elig['msg']]);
            return;
        }

        $id_siswa = $siswa->id_siswa;
        $id_bank = $info->id_bank;

        $durasi = $this->checkTimer($id_siswa, $id_jadwal);
        if ($durasi === false || $durasi == null) {
            $this->output_json(['durasi' => false, 'status' => false, 'message' => 'Sesi ujian sudah berakhir atau belum dimulai.']);
            return;
        }

        $soals = $this->cbt->getALLSoalSiswa($id_bank, $siswa->id_siswa);
        for ($s=0;$s<count($soals); $s++) {
            if ($soals[$s]->jenis_soal == '3') {
                $soals[$s]->jawaban = @unserialize($soals[$s]->jawaban ?? '');
                $ada_jawab = $soals[$s]->jawaban_siswa != null;
                if ($ada_jawab) {
                    $soals[$s]->jawaban_siswa = @unserialize($soals[$s]->jawaban_siswa ?? '');
                }
            }
        }
        $id_soal_siswa = $siswa->id_siswa .'0'. $id_jadwal . $id_bank . $nomor;
        $ind_soal = array_search($id_soal_siswa, array_column($soals, 'id_soal_siswa'));
        if ($ind_soal === false || !isset($soals[$ind_soal])) {
            $this->output_json(['durasi' => $durasi, 'status' => false, 'message' => 'Soal tidak ditemukan.']);
            return;
        }
        $item_soal = $soals[$ind_soal];
        $max_jawaban = [];
        if ($item_soal->jenis_soal == '1') {
            $jwbSiswa = $item_soal->jawaban_siswa != null ? strtoupper($item_soal->jawaban_siswa) : '';
            $opsis = [
                [
                    'valAlias' => $item_soal->opsi_alias_a,
                    'opsi' => $item_soal->opsi_a,
                    'value' => 'A',
                    'checked' => 'A' === $jwbSiswa ? 'checked' : ''
                ],
                [
                    'valAlias' => $item_soal->opsi_alias_b,
                    'opsi' => $item_soal->opsi_b,
                    'value' => 'B',
                    'checked' => 'B' === $jwbSiswa ? 'checked' : ''
                ],
                [
                    'valAlias' => $item_soal->opsi_alias_c,
                    'opsi' => $item_soal->opsi_c,
                    'value' => 'C',
                    'checked' => 'C' === $jwbSiswa ? 'checked' : ''
                ],
                [
                    'valAlias' => $item_soal->opsi_alias_d,
                    'opsi' => $item_soal->opsi_d,
                    'value' => 'D',
                    'checked' => 'D' === $jwbSiswa ? 'checked' : ''
                ],
                [
                    'valAlias' => $item_soal->opsi_alias_e,
                    'opsi' => $item_soal->opsi_e,
                    'value' => 'E',
                    'checked' => 'E' === $jwbSiswa ? 'checked' : ''
                ],
            ];

            usort($opsis, function ($a, $b) {
                return $a['valAlias'] <=> $b['valAlias'];
            });
        } elseif ($item_soal->jenis_soal == '2') {
            $max_jawaban = [count(array_filter((unserialize($item_soal->jawaban ?? ''))))];
            $item_soal->opsi_a = unserialize($item_soal->opsi_a ?? '');
            $unserialized_jwb = @unserialize($item_soal->jawaban_siswa ?? '');
            $item_soal->jawaban_siswa = is_array($unserialized_jwb) ? $unserialized_jwb : [];
            $jwbSiswa = $item_soal->jawaban_siswa;
            $opsis = [];
            foreach ($item_soal->opsi_a as $key=>$opsi) {
                $item = [
                    'opsi' => $opsi,
                    'value' => $key,
                    'checked' => in_array(strtoupper($key),  $jwbSiswa) ? 'checked="true"' : ''
                ];
                array_push($opsis, $item);
            }

            usort($opsis, function ($a, $b) {
                return $a['value'] <=> $b['value'];
            });
        } elseif ($item_soal->jenis_soal == '3') {
            //$jwbs = unserialize($item_soal->jawaban);
            $jwbs = $item_soal->jawaban;
            if(isset($jwbs['jawaban'])) {
                foreach ($jwbs['jawaban'] as $jwb) {
                    $max_jawaban[$jwb[0]] = 0;
                    for ($i=1;$i<count($jwb);$i++) {
                        if ($jwb[$i] == '1') {
                            $max_jawaban[$jwb[0]] += 1;
                        }
                    }
                }
            }
            $ada_jawab = $item_soal->jawaban_siswa != null;

            $jawaban_siswa = $ada_jawab ? $item_soal->jawaban_siswa : json_decode(json_encode($item_soal->jawaban));

            $theader = [];
            $tbody = [];

            if (isset($jawaban_siswa->jawaban)) {
                foreach ($jawaban_siswa->jawaban as $key=>$jawaban) {
                    if ($key === 0) {
                        $theader = $jawaban;
                    } else {
                        if ($ada_jawab) {
                            array_push($tbody, $jawaban);
                        } else {
                            $tbody[$key] = [];
                            foreach ($jawaban as $index=>$nbaris) {
                                if ($index === 0) {
                                    array_push($tbody[$key], $nbaris);
                                } else {
                                    array_push($tbody[$key], '');
                                }
                            }
                        }
                    }
                }
            }
            $clean_tabel = [];
            if (isset($jwbs['jawaban']) && is_array($jwbs['jawaban'])) {
                foreach ($jwbs['jawaban'] as $rk => $row) {
                    if ($rk === 0) {
                        $clean_tabel[] = $row;
                    } else {
                        $clean_row = [];
                        foreach ($row as $ck => $cell) {
                            $clean_row[] = ($ck === 0) ? $cell : '';
                        }
                        $clean_tabel[] = $clean_row;
                    }
                }
            }

            $opsis = [
                'tabel' => $clean_tabel,
                'thead' => $theader,
                'tbody' => $tbody,
                'model'  => isset($item_soal->jawaban['model']) ? $item_soal->jawaban['model'] : '2',
                'type'  => $item_soal->jawaban['type']
            ];
        } else {
            $opsis = [];
        }

        $data['durasi'] = $durasi;
        $data['timer'] = $timer;
        $data['soal_id'] = $item_soal->id_soal;
        $data['soal_siswa_id'] = $item_soal->id_soal_siswa;
        $data['soal_nomor'] = $item_soal->no_soal_alias;
        $data['soal_nomor_asli'] = $item_soal->nomor_soal;
        $data['soal_jenis'] = $item_soal->jenis_soal;
        $data['soal_soal'] = $item_soal->soal;
        $data['soal_opsi'] = json_decode(json_encode($opsis));
        $data['soal_jawaban_siswa'] = $item_soal->jawaban_siswa;
        $data['max_jawaban'] = $max_jawaban;

        $arrJawaban = [];
        $modal = '<div class="d-flex flex-wrap justify-content-center grid-nomor-pg">';
        foreach ($soals as $key=>$soal) {
            if ($soal->jawaban_siswa != null) {
                if ($soal->jenis_soal === '3') {
                    //$ada_jawaban3 = [];
                    //$tes_jawaban = [];
                    $arrJawaban3 = [];
                    if (isset($soal->jawaban_siswa->jawaban)) {
                        foreach ($soal->jawaban_siswa->jawaban as $keyi=>$jwbn_siswa) {
                            if ($keyi > 0) {
                                //$tes_jawaban[$jwbn_siswa[0]] = 0;
                                foreach ($jwbn_siswa as $keyj=>$jwbn) {
                                    if ($keyj > 0) {
                                        $arrJawaban3[] = $jwbn;
                                        //if ($jwbn !== '0') $tes_jawaban[$jwbn_siswa[0]] += 1;
                                    }
                                }
                            }
                        }
                        /*
                        $max_jawaban = [];
                        $jwbs = $soal->jawaban;
                        if(isset($jwbs['jawaban'])) {
                            foreach ($jwbs['jawaban'] as $jwb) {
                                $max_jawaban[$jwb[0]] = 0;
                                for ($i=1;$i<count($jwb);$i++) {
                                    if ($jwb[$i] == '1') {
                                        $max_jawaban[$jwb[0]] += 1;
                                    }
                                }
                            }
                        }

                        $arrKeys = array_keys($max_jawaban);
                        foreach ($arrKeys as $kkey=>$akey) {
                            if ($kkey > 0) {
                                if (isset($max_jawaban[$akey]) && isset($tes_jawaban[$akey])) {
                                    $ada_jawaban3[] = $max_jawaban[$akey] > 0 && $tes_jawaban[$akey] > 0 ? '1' : '0';
                                } else {
                                    $ada_jawaban3[] = '0';
                                }
                            }
                        }
                        $terjawab = in_array('1', $ada_jawaban3);
                        */
                        //$data['cek'][$key] = $arrJawaban3;
                        $terjawab = in_array('1', $arrJawaban3);
                    } else {
                        $terjawab = false;
                    }
                } else {
                    $terjawab = $soal->jawaban_siswa != "";
                }
            } else {
                $terjawab = false;
            }

            $color = !$terjawab ? 'outline-secondary' : 'primary';
            $selected = $nomor == $soal->no_soal_alias ? 'active' : "";
            $modal .= '<div class="mb-4">'.
                '<div id="box'. $soal->no_soal_alias .'" class="d-flex flex-column" style="width: 70px; height: 60px;">'.
                '<button id="btn'. $soal->no_soal_alias .'" class="btn btn-'. $color .' border border-dark '.$selected.'" '.
                'data-pos="'. ($key) .'" data-nomorsoal="'. $soal->no_soal_alias .'" '.
                'data-idsoal="'. $soal->id_soal. '" data-jenis="'.$soal->jenis_soal.'" '.
                'onclick="loadSoal(this)" '.
                'style="width: 50px; height: 50px;">'.
                '<span style="font-size: 14pt"><b>'. $soal->no_soal_alias .'</b></span>'.
                '</button>';

            if ($terjawab) {
                $txt_badge = $soal->jenis_soal == '1' ? $soal->jawaban_alias : '&check;';
                array_push($arrJawaban, $soal->jawaban_alias);
                $modal .= '<div id="badge'. $soal->no_soal_alias .'" class="badge badge-pill badge-success border border-dark"'.
                    ' style="font-size:12pt; width: 30px; height: 30px; margin-top: -60px; margin-left: 30px;">'.
                    $txt_badge .'</div>';
            }
            $modal .= '</div></div>';
        }
        $modal .= '</div>';
        $data['soal_modal'] = $modal;
        $data['soal_total'] = count($soals);
        $data['soal_terjawab'] = count($arrJawaban);
        $data['soal_akhir'] = $modal;

        $this->output_json($data);
    }

    public function saveSoalSiswa()
    {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            $this->output_json(['status' => false, 'message' => 'Akses ditolak']);
            return;
        }
        $this->load->model('Master_model', 'master');
        $this->load->model('Cbt_model', 'cbt');

        $shuffle = json_decode($this->input->post('shuffle', false));
        if (!is_array($shuffle) || empty($shuffle)) {
            $this->output_json(['status' => false, 'message' => 'Data soal tidak valid']);
            return;
        }

        foreach ($shuffle as $s) {
            $id_siswa = $s->id_siswa;
            $id_jadwal = $s->id_jadwal;
            $id_bank = $s->id_bank;
            $jenis = $s->jenis;
            $nomor = $s->nomor_soal;
            $soal = $this->cbt->getSoalByNomor($id_bank, $nomor, $jenis);
            if (!$soal) continue;
            $id_soal = $soal->id_soal;

            $this->db->where('id_soal_siswa', $id_siswa .'0'. $id_jadwal . $id_bank . $jenis . $nomor);
            $jml = $this->db->get('cbt_soal_siswa')->num_rows();
            if ($jml > 0) {
                $insert = [
                    'id_bank' => $id_bank,
                    'id_jadwal' => $id_jadwal,
                    'id_soal' => $id_soal,
                    'id_siswa' => $id_siswa,
                    'jenis_soal' => $jenis,
                    'no_soal_alias' => $s->no_soal_alias,
                    'opsi_alias_a' => isset($s->opsi_alias_a) ? $s->opsi_alias_a : null,
                    'opsi_alias_b' => isset($s->opsi_alias_b) ? $s->opsi_alias_b : null,
                    'opsi_alias_c' => isset($s->opsi_alias_c) ? $s->opsi_alias_c : null,
                    'opsi_alias_d' => isset($s->opsi_alias_d) ? $s->opsi_alias_d : null,
                    'opsi_alias_e' => isset($s->opsi_alias_e) ? $s->opsi_alias_e : null,
                    'jawaban_benar' => $soal->jawaban,
                    'soal_end' => $s->soal_end
                ];
                $this->master->update('cbt_soal_siswa', $insert, 'id_soal_siswa', $id_siswa .'0'. $id_jadwal . $id_bank . $jenis . $nomor);
            } else {
                $insert = [
                    'id_soal_siswa' => $id_siswa .'0'. $id_jadwal . $id_bank . $jenis . $nomor,
                    'id_bank' => $id_bank,
                    'id_jadwal' => $id_jadwal,
                    'id_soal' => $id_soal,
                    'id_siswa' => $id_siswa,
                    'jenis_soal' => $jenis,
                    'no_soal_alias' => $s->no_soal_alias,
                    'opsi_alias_a' => isset($s->opsi_alias_a) ? $s->opsi_alias_a : null,
                    'opsi_alias_b' => isset($s->opsi_alias_b) ? $s->opsi_alias_b : null,
                    'opsi_alias_c' => isset($s->opsi_alias_c) ? $s->opsi_alias_c : null,
                    'opsi_alias_d' => isset($s->opsi_alias_d) ? $s->opsi_alias_d : null,
                    'opsi_alias_e' => isset($s->opsi_alias_e) ? $s->opsi_alias_e : null,
                    'jawaban_benar' => $soal->jawaban,
                    'soal_end' => $s->soal_end
                ];
                $this->master->create('cbt_soal_siswa', $insert, false);
            }
        }

        $id_siswa = $shuffle[0]->id_siswa;
        $id_bank = $shuffle[0]->id_bank;
        $data['soals'] = $this->cbt->getSoalSiswa($id_bank, $id_siswa);
        $this->output_json($data);
    }

    public function saveLogUjian($id_siswa, $id_jadwal)
    {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            $this->output_json(['status' => false, 'message' => 'Akses ditolak']);
            return;
        }
        $this->load->model('Cbt_model', 'cbt');
        $this->output_json($this->cbt->saveLog((int)$id_siswa, (int)$id_jadwal, 1, 'Memulai Ujian'));
    }

    public function saveJawaban(){
        $this->enforce_exambro_if_required(true);
        $this->load->model('Cbt_model', 'cbt');
        $this->load->model('Dashboard_model', 'dashboard');
        $timer = $this->input->post('waktu', true);
        $id_jadwal = (int) $this->input->post('jadwal', true);

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $cur_siswa = $this->getLoggedInSiswa($tp, $smt);
        $isStaff = $this->ion_auth->is_admin() || $this->ion_auth->in_group('guru');

        if ($isStaff) {
            $id_siswa = (int) $this->input->post('siswa', true);
        } else {
            if (!$cur_siswa) {
                $this->output_json(['status' => false, 'message' => 'Akses ditolak: sesi siswa tidak valid']);
                return;
            }
            $postedSiswa = (int) $this->input->post('siswa', true);
            if ($postedSiswa > 0 && $postedSiswa !== (int) $cur_siswa->id_siswa) {
                $this->load->model('Security_model', 'security_log');
                $this->security_log->logEvent(
                    'HACK',
                    'TAMPER_ANSWER',
                    'critical',
                    "Manipulasi ID siswa saat simpan jawaban (akun {$cur_siswa->id_siswa}/{$cur_siswa->nama} mencoba mengirim ID siswa {$postedSiswa}, jadwal {$id_jadwal}).",
                    [
                        'username' => $cur_siswa->nis ?? $cur_siswa->username ?? '',
                        'actor_name' => $cur_siswa->nama ?? '',
                        'actor_role' => 'Siswa',
                    ],
                    true
                );
                $this->output_json(['status' => false, 'message' => 'Aksi manipulasi data terdeteksi dan dilaporkan ke Administrator!']);
                return;
            }
            $id_siswa = $cur_siswa->id_siswa;
        }

        $info = $this->cbt->getJadwalById($id_jadwal);
        if (!$info) {
            $this->output_json(['status' => false, 'message' => 'Jadwal ujian tidak ditemukan']);
            return;
        }
        if (!$isStaff) {
            $elig = $this->validateExamEligibility($cur_siswa, $info, $tp, $smt, false);
            if (!$elig['ok']) {
                $this->output_json(['status' => false, 'message' => $elig['msg']]);
                return;
            }
        }
        $id_bank = $info->id_bank;

        $id_durasi = $id_siswa .'0'. $id_jadwal;
        $durasi = $this->cbt->getElapsed($id_durasi);
        if (!$durasi || (int) $durasi->status === 2 || !empty($durasi->selesai)) {
            $this->output_json(['status' => false, 'locked' => true, 'message' => 'Ujian sudah selesai, jawaban tidak dapat diubah lagi.']);
            return;
        }

        // Hitung waktu berjalan di server (tidak mempercayai input elapsed dari browser)
        $elapsedSec = max(0, time() - strtotime($durasi->mulai));
        $maxSec = ((int) $info->durasi_ujian * 60) + 60; // toleransi 60 detik khusus auto-submit akhir
        if (!$isStaff && $info->durasi_ujian > 0 && $elapsedSec > $maxSec) {
            // Auto-kunci ujian jika melewati batas waktu server
            $this->finalizeExamAtomic($id_siswa, $id_jadwal);
            $this->output_json(['status' => false, 'expired' => true, 'message' => 'Waktu ujian telah habis.']);
            return;
        }

        $this->db->set('lama_ujian', $this->formatElapsedSeconds($elapsedSec));
        $this->db->where('id_durasi', $id_durasi);
        $this->db->where('status', 1);
        $this->db->update('cbt_durasi_siswa');

        $update = false;
        $jawab = json_decode($this->input->post('data', false));
        if ($jawab != null && isset($jawab->jenis) && !empty($jawab->id_soal_siswa)) {
            if ($jawab->jenis == 1) {
                $this->db->set('jawaban_alias', $jawab->jawaban_alias ?? '');
                $this->db->set('jawaban_siswa', $jawab->jawaban_siswa ?? '');
            } elseif ($jawab->jenis == 2) {
                // Deduplikasi jawaban PG Kompleks agar tidak bisa inflasi nilai dengan duplikat
                $jwbArr = is_array($jawab->jawaban_siswa) ? array_values(array_unique(array_map('strtoupper', array_filter($jawab->jawaban_siswa, 'strlen')))) : [];
                $this->db->set('jawaban_alias', '');
                $this->db->set('jawaban_siswa', serialize($jwbArr));
            } elseif ($jawab->jenis == 3) {
                $this->db->set('jawaban_alias', '');
                $this->db->set('jawaban_siswa', serialize($jawab->jawaban_siswa));
            } else {
                $jawab_essai = $this->input->post('jawaban', false);
                if ($jawab_essai === null && isset($jawab->jawaban_siswa)) {
                    $jawab_essai = $jawab->jawaban_siswa;
                }
                $this->db->set('jawaban_alias', '');
                $this->db->set('jawaban_siswa', $jawab_essai ?? '');
            }
            $this->db->where('id_soal_siswa', $jawab->id_soal_siswa);
            $this->db->where('id_siswa', $id_siswa);
            $this->db->where('id_jadwal', $id_jadwal);
            $update = $this->db->update('cbt_soal_siswa');
        } elseif ($timer != null) {
            // Waktu habis tanpa perubahan jawaban baru pada soal terakhir
            $update = true;
        }
        $data['status'] = $update;

        if ($update && $id_bank != null) {
            $arrJawaban = [];
            $terjawab = $this->cbt->getJumlahJawaban($id_bank, $id_siswa);
            foreach ($terjawab as $tj) {
                if ($tj->jawaban_siswa != null && $tj->jawaban_siswa != "" && $tj->jawaban_siswa !== 'a:0:{}') {
                    array_push($arrJawaban, $tj);
                }
            }
            $data['soal_terjawab'] = count($arrJawaban);
        }

        if ($update && $timer != null) {
            $fin = $this->finalizeExamAtomic($id_siswa, $id_jadwal);
            $data['status_nilai'] = $fin['status_nilai'];
        }

        $this->output_json($data);
    }

    /**
     * Penyelesaian ujian atomik & idempoten:
     * hanya mengeksekusi olahNilai() sekali ketika status berubah dari 1 -> 2,
     * sehingga submit ulang tidak akan menimpa nilai koreksi guru.
     */
    private function finalizeExamAtomic($id_siswa, $id_jadwal) {
        $id_durasi = $id_siswa . '0' . $id_jadwal;
        $durasi = $this->cbt->getElapsed($id_durasi);
        if (!$durasi) {
            return ['status' => false, 'status_nilai' => false, 'already_finished' => false];
        }
        if ((int) $durasi->status === 2 || !empty($durasi->selesai)) {
            return ['status' => true, 'status_nilai' => true, 'already_finished' => true];
        }

        $elapsedSec = max(0, time() - strtotime($durasi->mulai));
        $this->db->set('selesai', date('Y-m-d H:i:s'));
        $this->db->set('lama_ujian', $this->formatElapsedSeconds($elapsedSec));
        $this->db->set('status', 2);
        $this->db->where('id_durasi', $id_durasi);
        $this->db->where('status', 1);
        $this->db->where('selesai IS NULL', null, false);
        $this->db->update('cbt_durasi_siswa');

        if ($this->db->affected_rows() > 0) {
            $status_nilai = $this->olahNilai($id_siswa, $id_jadwal);
            $this->cbt->saveLog($id_siswa, $id_jadwal, 2, 'Menyelesaikan Ujian');
            return ['status' => true, 'status_nilai' => $status_nilai, 'already_finished' => false];
        }

        return ['status' => true, 'status_nilai' => true, 'already_finished' => true];
    }

    public function selesaiUjian(){
        $this->enforce_exambro_if_required(true);
        $this->load->model('Cbt_model', 'cbt');
        $this->load->model('Dashboard_model', 'dashboard');
        $id_jadwal = (int) $this->input->post('jadwal', true);

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $cur_siswa = $this->getLoggedInSiswa($tp, $smt);
        $isStaff = $this->ion_auth->is_admin() || $this->ion_auth->in_group('guru');

        if ($isStaff) {
            $id_siswa = (int) $this->input->post('siswa', true);
        } else {
            if (!$cur_siswa) {
                $this->output_json(['status' => false, 'message' => 'Akses ditolak: sesi siswa tidak valid']);
                return;
            }
            $postedSiswa = (int) $this->input->post('siswa', true);
            if ($postedSiswa > 0 && $postedSiswa !== (int) $cur_siswa->id_siswa) {
                $this->load->model('Security_model', 'security_log');
                $this->security_log->logEvent(
                    'HACK',
                    'TAMPER_ANSWER',
                    'critical',
                    "Manipulasi ID siswa saat simpan jawaban (akun {$cur_siswa->id_siswa}/{$cur_siswa->nama} mencoba mengirim ID siswa {$postedSiswa}, jadwal {$id_jadwal}).",
                    [
                        'username' => $cur_siswa->nis ?? $cur_siswa->username ?? '',
                        'actor_name' => $cur_siswa->nama ?? '',
                        'actor_role' => 'Siswa',
                    ],
                    true
                );
                $this->output_json(['status' => false, 'message' => 'Aksi manipulasi data terdeteksi dan dilaporkan ke Administrator!']);
                return;
            }
            $id_siswa = $cur_siswa->id_siswa;
        }

        $res = $this->finalizeExamAtomic($id_siswa, $id_jadwal);
        $this->output_json($res);
    }

    public function resetTimer()
    {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            $this->output_json(['status' => false, 'message' => 'Hanya guru atau admin yang berhak mereset timer']);
            return;
        }

        $id_durasi = $this->input->post('id_durasi', true);
        $reset = $this->input->post('reset', true);
        if ($reset == '1') {
            $this->db->set('lama_ujian', '00:00:00');
        }
        $this->db->set('reset', $reset);
        $this->db->where('id_durasi', $id_durasi);
        $update = $this->db->update('cbt_durasi_siswa');

        $data['status'] = $update;
        $this->output_json($data);
    }

    public function ulangiUjian($id_durasi, $id_bank){
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            $this->output_json(['status' => false, 'message' => 'Hanya guru atau admin yang berhak mereset ujian siswa']);
            return;
        }

        $this->load->model('Master_model', 'master');
        $this->load->model('Cbt_model', 'cbt');

        //$id_durasi = $this->input->post('id', true);
        //$id_bank = $this->input->post('id_bank', true);
        $soals = $this->cbt->getAllSoalByBank($id_bank);
        if ($this->master->delete('cbt_durasi_siswa', $id_durasi, 'id_durasi')) {
            for ($i = 0; $i < 2; $i++) {
                foreach ($soals as $soal) {
                    $this->db->where('id_soal_siswa', $id_durasi . $id_bank . ($i + 1) . $soal->nomor_soal);
                    $this->db->delete('cbt_soal_siswa');
                    //$this->master->delete('cbt_soal_siswa', $id_durasi . $id_bank . ($i+1) . $soal->nomor_soal, 'id_soal_siswa');
                }
            }
            $data['status'] = true;
        } else {
            $data['status'] = false;
        }
        $this->output_json($data);
    }

    public function applyAction() {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            $this->output_json(['status' => false, 'message' => 'Hanya guru atau admin yang berhak melakukan aksi ini']);
            return;
        }

        $this->load->model('Cbt_model', 'cbt');
        $json = json_decode($this->input->post('aksi', true));
        $id_jadwal = $this->input->post('jadwal', true);

        $this->db->trans_start();
        // reset izin
        $data['update_reset'] = true;
        if (count($json->reset) > 0) {
            $data['reset'] = true;
            $this->db->set('reset', 1);
            $this->db->where_in('id_log', $json->reset);
            $this->db->update('log_ujian');
        }

        // selesai
        $data['update_selesai'] = true;
        if (count($json->force)>0) {
            $data['selesai'] = true;
            foreach ($json->log as $ids) {
                $data['status_nilai'] = $this->olahNilai($ids, $id_jadwal);
                $this->cbt->saveLog($ids, $id_jadwal, 2, 'Menyelesaikan Ujian');
            }

            $this->db->set('selesai', date('Y-m-d H:i:s'));
            $this->db->set('status', 2);
            $this->db->set('reset', 3);
            $this->db->where_in('id_durasi', $json->force);
            $data['update_selesai'] = $this->db->update('cbt_durasi_siswa');
        }

        // ulang
        $data['update_ulangi'] = true;
        if (count($json->ulang) > 0) {
            $data['ulangi'] = true;
            $this->db->where_in('id_durasi', $json->hapus);
            if ($this->db->delete('cbt_durasi_siswa')) {
                $this->db->where('id_jadwal', $id_jadwal);
                $this->db->where_in('id_siswa', $json->ulang);
                if ($this->db->delete('log_ujian')) {
                    $this->db->where('id_jadwal', $id_jadwal);
                    $this->db->where_in('id_siswa', $json->ulang);
                    if ($this->db->delete('cbt_nilai')) {
                        $this->db->where('id_jadwal', $id_jadwal);
                        $this->db->where_in('id_siswa', $json->ulang);
                        $data['update_ulangi'] = $this->db->delete('cbt_soal_siswa');
                    }
                }
            }
        }

        $this->db->trans_complete();
        $this->output_json($data);
    }

    private function olahNilai($id_siswa, $id_jadwal){
        $this->load->model('Cbt_model', 'cbt');
        $info = $this->cbt->getJadwalById($id_jadwal);
        if (!$info) return false;
        $jawabans = $this->cbt->getJawabanByBank($info->id_bank, $id_siswa);
        $jawabans_siswa = [];
        foreach ($jawabans as $jawaban_siswa) {
            if ($jawaban_siswa->jenis_soal == '2') {
                $opsiA = @unserialize($jawaban_siswa->opsi_a ?? '');
                $jwbSiswa = @unserialize($jawaban_siswa->jawaban_siswa ?? '');
                $jwbBenar = @unserialize($jawaban_siswa->jawaban_benar ?? '');
                $jawaban_siswa->opsi_a = is_array($opsiA) ? $opsiA : [];
                $jawaban_siswa->jawaban_siswa = is_array($jwbSiswa) ? array_values(array_unique(array_map('strtoupper', array_filter($jwbSiswa, 'strlen')))) : [];
                $jawaban_siswa->jawaban_benar = is_array($jwbBenar) ? array_values(array_filter(array_map('strtoupper', $jwbBenar), 'strlen')) : [];
            }

            if ($jawaban_siswa->jenis_soal == '3') {
                $jwbSiswa = @unserialize($jawaban_siswa->jawaban_siswa ?? '');
                $jwbBenar = @unserialize($jawaban_siswa->jawaban_benar ?? '');
                $jawaban_siswa->jawaban_siswa = json_decode(json_encode($jwbSiswa ?: []));
                $jawaban_siswa->jawaban_benar = json_decode(json_encode($jwbBenar ?: []));
            }

            $jawabans_siswa[$jawaban_siswa->jenis_soal][] = $jawaban_siswa;
        }

        $ada_jawaban_isian = isset($jawabans_siswa['4']);
        $ada_jawaban_essai = isset($jawabans_siswa['5']);

        $bagi_pg = $info->tampil_pg / 100;
        $bobot_pg = $info->bobot_pg / 100;
        $bagi_pg2 = $info->tampil_kompleks / 100;
        $bobot_pg2 = $info->bobot_kompleks / 100;
        $bagi_jodoh = $info->tampil_jodohkan / 100;
        $bobot_jodoh = $info->bobot_jodohkan / 100;
        $bagi_isian = $info->tampil_isian / 100;
        $bobot_isian = $info->bobot_isian / 100;
        $bagi_essai = $info->tampil_esai / 100;
        $bobot_essai = $info->bobot_esai / 100;

        // PG
        $jawaban_pg = isset($jawabans_siswa['1']) ? $jawabans_siswa['1'] : [];
        $benar_pg = 0;
        $salah_pg = 0;
        if ($info->tampil_pg > 0) {
            if (count($jawaban_pg)>0) {
                foreach ($jawaban_pg as $jwb_pg) {
                    if ($jwb_pg != null && $jwb_pg->jawaban_siswa != null) {
                        if (strtoupper($jwb_pg->jawaban_siswa) == strtoupper($jwb_pg->jawaban_benar)) {
                            $benar_pg += 1;
                        } else {
                            $salah_pg += 1;
                        }
                    }
                }
            }
        }
        $skor_pg = $bagi_pg == 0 ? 0 : ($benar_pg / $bagi_pg) * $bobot_pg;

        $jawaban_pg2 = isset($jawabans_siswa['2']) ? $jawabans_siswa['2'] : [];
        $benar_pg2 = 0;
        $skor_koreksi_pg2 = 0.0;
        $otomatis_pg2 = 0;
        if ($info->tampil_kompleks > 0) {
            if (count($jawaban_pg2)>0) {
                foreach ($jawaban_pg2 as $num=>$jawab_pg2) {
                    $otomatis_pg2 = $jawab_pg2->nilai_otomatis;
                    $skor_koreksi_pg2 += $jawab_pg2->nilai_koreksi;
                    $arr_benar = [];
                    $jml_salah_pg2 = 0;
                    if (is_array($jawab_pg2->jawaban_siswa)) {
                        foreach (array_unique($jawab_pg2->jawaban_siswa) as $js) {
                            if (in_array(strtoupper((string)$js), $jawab_pg2->jawaban_benar, true)) {
                                array_push($arr_benar, true);
                            } else {
                                $jml_salah_pg2++;
                            }
                        }
                    }
                    $jml_kunci_pg2 = count($jawab_pg2->jawaban_benar);
                    if ($jml_kunci_pg2 > 0) {
                        $net_pg2 = max(0, count($arr_benar) - $jml_salah_pg2);
                        $benar_pg2 += min(1, (1 / $jml_kunci_pg2) * $net_pg2);
                    }
                }
            }
        }
        $s_pg2 = $bagi_pg2 == 0 ? 0 : ($benar_pg2 / $bagi_pg2) * $bobot_pg2;
        $skor_pg2 = $otomatis_pg2 == 0 ? $s_pg2 : $skor_koreksi_pg2;

        $jawaban_jodoh = isset($jawabans_siswa['3']) ? $jawabans_siswa['3'] : [];
        $benar_jod = 0;
        $skor_koreksi_jod = 0.0;
        $otomatis_jod = 0;
        if ($info->tampil_jodohkan > 0) {
            if (count($jawaban_jodoh)>0) {
                foreach ($jawaban_jodoh as $num=>$jawab_jod) {
                    $skor_koreksi_jod += $jawab_jod->nilai_koreksi;
                    $arrSoal = $jawab_jod->jawaban_benar->jawaban ?? [];

                    $headSoal = array_shift($arrSoal);
                    $arrJwbSoal = [];
                    $items = 0;
                    foreach ($arrSoal as $kolSoal) {
                        $jwb = new stdClass();
                        foreach ($kolSoal as $pos => $kol) {
                            if ($kol == '1') {
                                $jwb->subtitle[] = $headSoal[$pos];
                                $items ++;
                            }
                        }
                        $jwb->title = array_shift($kolSoal);
                        array_push($arrJwbSoal, $jwb);
                    }


                    $arrJawab = $jawab_jod->jawaban_siswa->jawaban ?? [];
                    $headJawab = array_shift($arrJawab);
                    $arrJwbJawab = [];
                    foreach ($arrJawab as $kolJawab) {
                        $jwbs = new stdClass();
                        foreach ($kolJawab as $po => $kol) {
                            if ($kol == '1') {
                                $sub = $headJawab[$po];
                                $jwbs->subtitle[] = $sub;
                            }
                        }
                        array_push($arrJwbJawab, $jwbs);
                    }

                    $item_benar = 0;
                    $item_salah = 0;
                    foreach ($arrJwbJawab as $p=>$ajjs) {
                        if (isset($ajjs->subtitle) && is_array($ajjs->subtitle)) {
                            $rowKeys = (isset($arrJwbSoal[$p]->subtitle) && is_array($arrJwbSoal[$p]->subtitle)) ? $arrJwbSoal[$p]->subtitle : [];
                            foreach (array_unique($ajjs->subtitle) as $pp=>$ajs) {
                                if (in_array($ajs, $rowKeys, true)) {
                                    $item_benar ++;
                                } else {
                                    $item_salah ++;
                                }
                            }
                        }
                    }

                    $net_jod = max(0, $item_benar - $item_salah);
                    $benar_jod += $items == 0 ? 0 : min(1, (1 / $items) * $net_jod);
                    $otomatis_jod = $jawab_jod->nilai_otomatis;
                }
            }
        }
        $s_jod = $bagi_jodoh == 0 ? 0 : ($benar_jod / $bagi_jodoh) * $bobot_jodoh;
        $skor_jod = $otomatis_jod == 0 ? $s_jod : $skor_koreksi_jod;

        $jawaban_is = $ada_jawaban_isian ? $jawabans_siswa['4'] : [];
        $benar_is = 0;
        $skor_koreksi_is = 0.0;
        $otomatis_is = 0;
        if ($info->tampil_isian > 0) {
            if (count($jawaban_is)>0) {
                foreach ($jawaban_is as $num=>$jawab_is) {
                    $skor_koreksi_is += $jawab_is->nilai_koreksi;
                    $benar = $jawab_is != null && strtolower($jawab_is->jawaban_siswa) == strtolower($jawab_is->jawaban_benar);
                    if ($benar) {
                        $benar_is ++;
                    }
                    $otomatis_is = $jawab_is->nilai_otomatis;
                }
            }
        }
        $s_is = $bagi_isian == 0 ? 0 : ($benar_is / $bagi_isian) * $bobot_isian;
        $skor_is = $otomatis_is == 0 ? $s_is : $skor_koreksi_is;

        $jawaban_es = $ada_jawaban_essai ? $jawabans_siswa['5'] : [];
        $benar_es = 0;
        $skor_koreksi_es = 0.0;
        $otomatis_es = 0;
        if ($info->tampil_esai > 0) {
            if (count($jawaban_es)>0) {
                foreach ($jawaban_es as $num=>$jawab_es) {
                    $skor_koreksi_es += $jawab_es->nilai_koreksi;
                    $benar = $jawab_es != null && strtolower($jawab_es->jawaban_siswa) == strtolower($jawab_es->jawaban_benar);
                    if ($benar) {
                        $benar_es ++;
                    }
                    $otomatis_es = $jawab_es->nilai_otomatis;
                }
            }
        }
        $s_es = $bagi_essai == 0 ? 0 : ($benar_es / $bagi_essai) * $bobot_essai;
        $skor_es = $otomatis_es == 0 ? $s_es : $skor_koreksi_es;

        $total = $skor_pg + $skor_pg2 + $skor_jod + $skor_is + $skor_es;

        $insert = [
            'id_nilai' => $id_siswa .'0'. $id_jadwal,
            'id_siswa' => $id_siswa,
            'id_jadwal' => $id_jadwal,
            'pg_benar' => $benar_pg,
            'pg_nilai' => round($skor_pg, 2),
            'kompleks_nilai' => round($skor_pg2, 2),
            'jodohkan_nilai' => round($skor_jod, 2),
            'isian_nilai' => round($skor_is, 2),
            'essai_nilai' => round($skor_es, 2)
        ];
        return $this->db->replace('cbt_nilai', $insert);
        //return $info;
    }

    public function hasil()
    {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Kelas_model', 'kelas');
        $this->load->model('Cbt_model', 'cbt');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $siswa = $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);
        $data = [
            'user' => $user,
            'siswa' => $siswa,
            'judul' => 'Nilai',
            'subjudul' => 'Nilai Hasil Belajar',
            'setting' => $this->dashboard->getSetting()
        ];

        $logs = $this->kelas->getNilaiMateriSiswa($siswa->id_siswa);
        $data['nilai_materi'] = isset($logs[1]) ? $logs[1] : [];
        $data['nilai_tugas'] = isset($logs[2]) ? $logs[2] : [];

        $this->db->trans_start();
        $jadwals = $this->cbt->getJadwalByKelas($tp->id_tp, $smt->id_smt, $siswa->id_kelas);
        $skors = [];
        $durasies = [];
        $jawabans = [];
        $kelass_unset = [];
        foreach ($jadwals as $kj=>$jadwal) {
            $kelass = unserialize($jadwal->bank_kelas ?? '');
            $arr_kls_jadwal = [];
            foreach ($kelass as $kll) {
                foreach ($kll as $kl) {
                    if ($kl != null) $arr_kls_jadwal[] = $kl;
                }
            }

            if (!in_array($siswa->id_kelas, $arr_kls_jadwal)) {
                unset($jadwals[$kj]);
                $kelass_unset[] = $kj;
            } else {
                $jadwal->bank_kelas = @unserialize($jadwal->bank_kelas ?? '');
                $dur_list = $this->cbt->getDurasiSiswaByJadwal($jadwal->id_jadwal, $siswa->id_siswa);
                $durasies[$jadwal->id_jadwal] = $dur_list;
                $dur_row = (!empty($dur_list) && isset($dur_list[0])) ? $dur_list[0] : null;
                $is_finished = ($dur_row != null && ((int) $dur_row->status === 2 || !empty($dur_row->selesai)));
                $nilai_input = $this->cbt->getNilaiSiswaByJadwal($jadwal->id_jadwal, $siswa->id_siswa);

                // Jangan hitung / bocorkan skor saat ujian masih berlangsung atau hasil_tampil = 0
                if (!$is_finished || (string) $jadwal->hasil_tampil !== '1') {
                    $skors[$jadwal->id_jadwal] = (object)[
                        'dikoreksi' => ($nilai_input != null ? $nilai_input->dikoreksi : 0),
                        'skor_pg' => '**',
                        'benar_pg' => '**',
                        'skor_kompleks' => '**',
                        'benar_kompleks' => '**',
                        'skor_jodohkan' => '**',
                        'benar_jodohkan' => '**',
                        'skor_isian' => '**',
                        'benar_isian' => '**',
                        'skor_essai' => '**',
                        'benar_esai' => '**',
                        'skor_total' => $is_finished ? '**' : '-',
                    ];
                    continue;
                }

                $info = $jadwal;
                $bagi_pg = $info->tampil_pg / 100;
                $bobot_pg = $info->bobot_pg / 100;
                $bagi_pg2 = $info->tampil_kompleks / 100;
                $bobot_pg2 = $info->bobot_kompleks / 100;
                $bagi_jodoh = $info->tampil_jodohkan / 100;
                $bobot_jodoh = $info->bobot_jodohkan / 100;
                $bagi_isian = $info->tampil_isian / 100;
                $bobot_isian = $info->bobot_isian / 100;
                $bagi_essai = $info->tampil_esai / 100;
                $bobot_essai = $info->bobot_esai / 100;

                $jawabans = $this->cbt->getJawabanSiswaByJadwal($jadwal->id_jadwal, $siswa->id_siswa);
                $jawabans_siswa = [];
                foreach ($jawabans as $jawaban_siswa) {
                    if ($jawaban_siswa->jenis_soal == '2') {
                        $opsiA = @unserialize($jawaban_siswa->opsi_a ?? '');
                        $jwbSiswa = @unserialize($jawaban_siswa->jawaban_siswa ?? '');
                        $jwbBenar = @unserialize($jawaban_siswa->jawaban_benar ?? '');
                        $jwbLive = @unserialize($jawaban_siswa->jawaban ?? '');
                        $jawaban_siswa->opsi_a = is_array($opsiA) ? $opsiA : [];
                        $jawaban_siswa->jawaban_siswa = is_array($jwbSiswa) ? array_values(array_unique(array_map('strtoupper', array_filter($jwbSiswa, 'strlen')))) : [];
                        $jawaban_siswa->jawaban_benar = is_array($jwbBenar) ? array_values(array_filter(array_map('strtoupper', $jwbBenar), 'strlen')) : [];
                        $jawaban_siswa->jawaban = is_array($jwbLive) ? array_values(array_filter(array_map('strtoupper', $jwbLive), 'strlen')) : [];
                    }

                    if ($jawaban_siswa->jenis_soal == '3') {
                        $jwbSiswa = @unserialize($jawaban_siswa->jawaban_siswa ?? '');
                        $jwbBenar = @unserialize($jawaban_siswa->jawaban_benar ?? '');
                        $jwbLive = @unserialize($jawaban_siswa->jawaban ?? '');
                        $jawaban_siswa->jawaban_siswa = json_decode(json_encode($jwbSiswa ?: []));
                        $jawaban_siswa->jawaban_benar = json_decode(json_encode($jwbBenar ?: []));
                        $jawaban_siswa->jawaban = json_decode(json_encode($jwbLive ?: []));
                    }
                    $jawabans_siswa[$jawaban_siswa->id_siswa][$jawaban_siswa->jenis_soal][] = $jawaban_siswa;
                }

                $ada_jawaban = isset($jawabans_siswa[$siswa->id_siswa]);
                $ada_jawaban_pg = $ada_jawaban && isset($jawabans_siswa[$siswa->id_siswa]['1']);
                $ada_jawaban_pg2 = $ada_jawaban && isset($jawabans_siswa[$siswa->id_siswa]['2']);
                $ada_jawaban_jodoh = $ada_jawaban && isset($jawabans_siswa[$siswa->id_siswa]['3']);
                $ada_jawaban_isian = $ada_jawaban && isset($jawabans_siswa[$siswa->id_siswa]['4']);
                $ada_jawaban_essai = $ada_jawaban && isset($jawabans_siswa[$siswa->id_siswa]['5']);

                $skor = new stdClass();
                if ($nilai_input != null) {
                    $skor->dikoreksi = $nilai_input->dikoreksi;
                }

                // PG
                $jawaban_pg = $ada_jawaban_pg ? $jawabans_siswa[$siswa->id_siswa]['1'] : [];
                $benar_pg = 0;
                $salah_pg = 0;
                if ($info->tampil_pg > 0) {
                    if (count($jawaban_pg) > 0) {
                        foreach ($jawaban_pg as $num => $jwb_pg) {
                            $benar = false;
                            if ($jwb_pg != null && $jwb_pg->jawaban_siswa != null) {
                                if (strtoupper($jwb_pg->jawaban_siswa) == strtoupper($jwb_pg->jawaban)) {
                                    $benar_pg += 1;
                                    $benar = true;
                                } else {
                                    $salah_pg += 1;
                                    $benar = false;
                                }
                            }
                        }
                    }
                }
                $skor->skor_pg = $skor_pg = $bagi_pg == 0 ? 0 : round(($benar_pg / $bagi_pg) * $bobot_pg, 2);
                $skor->benar_pg = $benar_pg;

                // PG2
                $jawaban_pg2 = $ada_jawaban_pg2 ? $jawabans_siswa[$siswa->id_siswa]['2'] : [];
                $benar_pg2 = 0;
                $skor_koreksi_pg2 = 0.0;
                $otomatis_pg2 = 0;
                if ($info->tampil_kompleks > 0) {
                    if (count($jawaban_pg2) > 0) {
                        foreach ($jawaban_pg2 as $num => $jawab_pg2) {
                            $skor_koreksi_pg2 += $jawab_pg2->nilai_koreksi;
                            $arr_benar = [];
                            $jml_salah_pg2 = 0;
                            if (is_array($jawab_pg2->jawaban_siswa)) {
                                foreach (array_unique($jawab_pg2->jawaban_siswa) as $js) {
                                    if (in_array(strtoupper((string)$js), $jawab_pg2->jawaban, true)) {
                                        array_push($arr_benar, true);
                                    } else {
                                        $jml_salah_pg2++;
                                    }
                                }
                            }
                            if (count($jawab_pg2->jawaban) > 0) {
                                $net_pg2 = max(0, count($arr_benar) - $jml_salah_pg2);
                                $benar_pg2 += min(1, (1 / count($jawab_pg2->jawaban)) * $net_pg2);
                            }

                            $point_benar = $info->bobot_kompleks > 0 ? round($info->bobot_kompleks / $info->tampil_kompleks, 2) : 0;
                            $point_item = count($jawab_pg2->jawaban) > 0 ? $point_benar / count($jawab_pg2->jawaban) : 0;
                            $pk = $point_item * count($arr_benar);

                            $jml_benar = count($arr_benar);
                            $otomatis_pg2 = $jawab_pg2->nilai_otomatis;
                        }
                    }
                }
                $s_pg2 = $bagi_pg2 == 0 ? 0 : ($benar_pg2 / $bagi_pg2) * $bobot_pg2;
                $input_pg2 = 0;
                if ($nilai_input != null && $nilai_input->kompleks_nilai != null) {
                    $input_pg2 = $nilai_input->kompleks_nilai;
                }
                $skor_pg2 = $input_pg2 != 0 ? $input_pg2 : ($otomatis_pg2 == 0 ? $s_pg2 : $skor_koreksi_pg2);
                $skor->skor_kompleks = round($skor_pg2, 2);
                $skor->benar_kompleks = round($benar_pg2, 2);

                // JODOHKAN
                $jawaban_jodoh = $ada_jawaban_jodoh ? $jawabans_siswa[$siswa->id_siswa]['3'] : [];
                $benar_jod = 0;
                $skor_koreksi_jod = 0.0;
                $otomatis_jod = 0;
                if ($info->tampil_jodohkan > 0) {
                    if (count($jawaban_jodoh) > 0) {
                        foreach ($jawaban_jodoh as $num => $jawab_jod) {
                            $skor_koreksi_jod += $jawab_jod->nilai_koreksi;
                            $typeSoal = $jawab_jod->jawaban->type;
                            $arrSoal = $jawab_jod->jawaban->jawaban;
                            $headSoal = array_shift($arrSoal);
                            $arrJwbSoal = [];
                            $items = 0;
                            foreach ($arrSoal as $kolSoal) {
                                $jwb = new stdClass();
                                foreach ($kolSoal as $pos => $kol) {
                                    if ($kol == '1') {
                                        $jwb->subtitle[] = $headSoal[$pos];
                                        $items++;
                                    }
                                }
                                $jwb->title = array_shift($kolSoal);
                                array_push($arrJwbSoal, $jwb);
                            }
                            //$ks = array_search($jawab_jod->nomor_soal, array_column($soal[3], 'nomor_soal'));
                            //$soal[3][$ks]->type_soal = $typeSoal;
                            //$soal[3][$ks]->tabel_soal = $arrJwbSoal;

                            $arrJawab = [];
                            $headJawab = [];
                            if (isset($jawab_jod->jawaban_siswa->jawaban)) {
                                $arrJawab = $jawab_jod->jawaban_siswa->jawaban;
                                $headJawab = array_shift($arrJawab);
                            }
                            $arrJwbJawab = [];
                            foreach ($arrJawab as $kolJawab) {
                                $jwbs = new stdClass();
                                foreach ($kolJawab as $po => $kol) {
                                    if ($kol == '1') {
                                        $sub = $headJawab[$po];
                                        $jwbs->subtitle[] = $sub;
                                    }
                                }
                                $jwbs->title = array_shift($kolJawab);
                                array_push($arrJwbJawab, $jwbs);
                            }
                            //$soal[3][$ks]->tabel_jawab = $arrJwbJawab;

                            $arrBenar = [];
                            $item_benar = 0;
                            $item_salah = 0;
                            $item_lebih = 0;
                            foreach ($arrJwbJawab as $p => $ajjs) {
                                $ll = 0;
                                $bb = 0;
                                $ss = 0;
                                $arrBenar[$p] = new stdClass();
                                if (isset($ajjs->subtitle)) {
                                    foreach ($ajjs->subtitle as $pp => $ajs) {
                                        if (isset($arrJwbSoal[$p]) && !isset($arrJwbSoal[$p]->subtitle[$pp])) {
                                            $ll++;
                                            $arrBenar[$p]->lebih = $ll;
                                            $item_lebih++;
                                        }
                                        if (isset($arrJwbSoal[$p]) && isset($arrJwbSoal[$p]->subtitle)) {
                                            if (in_array($ajs, $arrJwbSoal[$p]->subtitle)) {
                                                $bb++;
                                                $arrBenar[$p]->benar = $bb;
                                                $item_benar++;
                                            } else {
                                                $ss++;
                                                $arrBenar[$p]->salah = $ss;
                                                $item_salah++;
                                            }
                                        }
                                    }
                                }
                            }

                            $net_jod = max(0, $item_benar - $item_salah);
                            $benar_jod += $items > 0 ? min(1, (1 / $items) * $net_jod) : 0;
                            $point_benar = $info->bobot_jodohkan > 0 && $info->tampil_jodohkan > 0 ? round($info->bobot_jodohkan / $info->tampil_jodohkan, 2) : 0;
                            $point_item = count($arrSoal) > 0 ? $point_benar / count($arrSoal) : 0;
                            $item_kurang = 0;
                            $point_soal = 0;
                            foreach ($arrJwbSoal as $ps => $ajj) {
                                if (isset($ajj->subtitle) && count((array)$ajj->subtitle) > 0) {
                                    $point_subitem = $point_item / count((array)$ajj->subtitle);
                                    if (isset($arrBenar[$ps]->benar)) $point_soal += $point_subitem * $arrBenar[$ps]->benar;
                                    $kk = 0;
                                    foreach ($ajj->subtitle as $pps => $aj) {
                                        if (isset($arrJwbJawab[$ps]) && !isset($arrJwbJawab[$ps]->subtitle[$pps])) {
                                            $kk++;
                                            $arrBenar[$ps]->kurang = $kk;
                                            $item_kurang++;
                                        }
                                    }
                                }
                            }

                            /*
                            $soal[3][$ks]->tabel_benar = $arrBenar;
                            $soal[3][$ks]->point_soal = $point_soal;

                            $point = round($point_soal, 2);
                            if ($jawab_jod->nilai_otomatis == '0') {
                                $soal[3][$ks]->point = $point;
                            } else {
                                $soal[3][$ks]->point = $jawab_jod->nilai_koreksi;
                            }
                            $soal[3][$ks]->point_koreksi = $jawab_jod->nilai_koreksi;
                            $soal[3][$ks]->point_otomatis = $point;

                            if ($item_benar == $items && $item_salah == 0 && $item_lebih == 0 && $item_kurang == 0) {
                                $analisa = '<i class="fa fa-check-circle text-green text-lg"></i>';
                            } elseif ($item_benar == 0) {
                                $analisa = '<i class="fa fa-times-circle text-red text-lg"></i>';
                            } else {
                                $analisa = '<i class="fa fa-times-circle text-yellow text-lg"></i>';
                            }
                            $soal[3][$ks]->analisa = $analisa;
                            */
                            $otomatis_jod = $jawab_jod->nilai_otomatis;
                        }
                    }
                }
                $s_jod = $bagi_jodoh == 0 ? 0 : ($benar_jod / $bagi_jodoh) * $bobot_jodoh;
                $input_jod = 0;
                if ($nilai_input != null && $nilai_input->jodohkan_nilai != null) {
                    $input_jod = $nilai_input->jodohkan_nilai;
                }
                $skor_jod = $input_jod != 0 ? $input_jod : ($otomatis_jod == 0 ? $s_jod : $skor_koreksi_jod);
                $skor->skor_jodohkan = round($skor_jod, 2);
                $skor->benar_jodohkan = round($benar_jod, 2);

                // ISIAN
                $jawaban_is = $ada_jawaban_isian ? $jawabans_siswa[$siswa->id_siswa]['4'] : [];
                $benar_is = 0;
                $skor_koreksi_is = 0.0;
                $otomatis_is = 0;
                if ($info->tampil_isian > 0) {
                    if (count($jawaban_is) > 0) {
                        foreach ($jawaban_is as $num => $jawab_is) {
                            $skor_koreksi_is += $jawab_is->nilai_koreksi;
                            $benar = $jawab_is != null && strtolower($jawab_is->jawaban_siswa) == strtolower($jawab_is->jawaban);
                            if ($benar) {
                                $benar_is++;
                            }
                            $otomatis_is = $jawab_is->nilai_otomatis;
                        }
                    }
                }
                $s_is = $bagi_isian == 0 ? 0 : ($benar_is / $bagi_isian) * $bobot_isian;
                $input_is = 0;
                if ($nilai_input != null && $nilai_input->isian_nilai != null) {
                    $input_is = $nilai_input->isian_nilai;
                }
                $skor_is = $input_is != 0 ? $input_is : ($otomatis_is == 0 ? $s_is : $skor_koreksi_is);
                $skor->skor_isian = round($skor_is, 2);
                $skor->benar_isian = $benar_is;

                // ESSAI
                $jawaban_es = $ada_jawaban_essai ? $jawabans_siswa[$siswa->id_siswa]['5'] : [];
                $benar_es = 0;
                $skor_koreksi_es = 0.0;
                $otomatis_es = 0;
                if ($info->tampil_esai > 0) {
                    if (count($jawaban_es) > 0) {
                        foreach ($jawaban_es as $num => $jawab_es) {
                            $skor_koreksi_es += $jawab_es->nilai_koreksi;
                            $benar = $jawab_es != null && strtolower($jawab_es->jawaban_siswa) == strtolower($jawab_es->jawaban);
                            if ($benar) {
                                $benar_es++;
                            }
                            $otomatis_es = $jawab_es->nilai_otomatis;
                        }
                    }
                }
                $s_es = $bagi_essai == 0 ? 0 : ($benar_es / $bagi_essai) * $bobot_essai;
                $input_es = 0;
                if ($nilai_input != null && $nilai_input->essai_nilai != null) {
                    $input_es = $nilai_input->essai_nilai;
                }
                $skor_es = $input_es != 0 ? $input_es : ($otomatis_es == 0 ? $s_es : $skor_koreksi_es);
                $skor->skor_essai = round($skor_es, 2);
                $skor->benar_esai = $benar_es;

                $total = $skor_pg + $skor_pg2 + $skor_jod + $skor_is + $skor_es;
                $skor->skor_total = round($total, 2);

                $skors[$jadwal->id_jadwal] = $skor;
            }
        }

        $this->db->trans_complete();

        $data['skor'] = $skors;
        $data['durasi'] = $durasies;

        $data['jadwal'] = $jadwals;
        $data['jawaban'] = [];
        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;
        $data['running_text'] = $this->dashboard->getRunningText();
        $data['kelass'] = $kelass_unset;

        $this->load->view('members/siswa/templates/header', $data);
        $this->load->view('members/siswa/nilai/data');
        $this->load->view('members/siswa/templates/footer');
    }

    public function catatan()
    {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Kelas_model', 'kelas');
        $this->load->model('Cbt_model', 'cbt');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $siswa = $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);
        $data = [
            'user' => $user,
            'siswa' => $siswa,
            'judul' => 'Catatan',
            'subjudul' => 'Catatan Dari Guru',
            'setting' => $this->dashboard->getSetting()
        ];

        $catatan_mapel = $this->kelas->getCatatanMapelBySiswa($siswa->id_kelas, $tp->id_tp, $smt->id_smt);
        $catatan = [];
        foreach ($catatan_mapel as $cat) {
            if (($cat->type === '2' && $cat->id_siswa === $siswa->id_siswa) || $cat->type === '1' && $cat->id_kelas === $siswa->id_kelas) {
                $catatan[] = [
                    'id_catatan' => $cat->id_catatan,
                    'nama_guru' => $cat->nama_guru,
                    'foto_guru' => $cat->foto && file_exists($cat->foto) ? $cat->foto : 'uploads/profiles/'.$cat->nip. (file_exists('uploads/profiles/'.$cat->nip.'.jpg') ? '.jpg':'.png'),
                    'id_siswa' => $siswa->id_siswa,
                    'tgl' => $cat->tgl,
                    'table' => 'mapel',
                    'level' => $cat->level,
                    'type' => $cat->type,
                    'readed' => $cat->readed,
                    'reading' => unserialize($cat->reading ?? '')
                ];
            }
        }

        $catatan_siswa = $this->kelas->getCatatanSiswaBySiswa($siswa->id_kelas, $tp->id_tp, $smt->id_smt);
        foreach ($catatan_siswa as $cat) {
            if (($cat->type === '2' && $cat->id_siswa === $siswa->id_siswa) || $cat->type === '1' && $cat->id_kelas === $siswa->id_kelas) {
                $catatan[] = [
                    'id_catatan' => $cat->id_catatan,
                    'nama_guru' => $cat->nama_guru,
                    'foto_guru' => $cat->foto && file_exists($cat->foto) ? $cat->foto : 'uploads/profiles/'.$cat->nip. (file_exists('uploads/profiles/'.$cat->nip.'.jpg') ? '.jpg':'.png'),
                    'id_siswa' => $siswa->id_siswa,
                    'tgl' => $cat->tgl,
                    'table' => 'wali',
                    'level' => $cat->level,
                    'readed' => $cat->readed,
                    'type' => $cat->type,
                    'reading' => unserialize($cat->reading ?? '')
                ];
            }
        }

        rsort($catatan);
        $data['catatan'] = (array)json_decode(json_encode($catatan));
        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;
        $data['running_text'] = $this->dashboard->getRunningText();

        $this->load->view('members/siswa/templates/header', $data);
        $this->load->view('members/siswa/catatan/data');
        $this->load->view('members/siswa/templates/footer');
    }

    public function detailCatatan($table, $id_catatan)
    {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Kelas_model', 'kelas');
        $this->load->model('Cbt_model', 'cbt');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $siswa = $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);
        if ($siswa && $table == 'mapel') {
            $detail = $this->kelas->getCatatanMapelSiswaDetail($id_catatan);
        } else {
            $detail = $this->kelas->getCatatanKelasSiswaDetail($id_catatan);
        }
        $reading = [];
        if ($detail) {
            $detail->id_siswa = $siswa->id_siswa;
            $reading = $detail->reading != null ? unserialize($detail->reading ?? '') : [];
        }
        $this->output_json(['reading' => $reading, 'detail' => $detail]);
    }

    public function readed($table, $id_catatan)
    {
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Kelas_model', 'kelas');
        $this->load->model('Cbt_model', 'cbt');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $siswa = $this->cbt->getDataSiswa($user->username, $tp->id_tp, $smt->id_smt);

        if ($table == 'mapel') {
            $tbl = 'kelas_catatan_mapel';
        } else {
            $tbl = 'kelas_catatan_wali';
        }
        $cat = $this->kelas->getReading($tbl, $id_catatan);
        $readed = $cat->readed == '0' ? date('Y-m-d H:i:s') : '0';
        if ($cat->type == '1') {
            $reading = unserialize($cat->reading ?? '');
            if (!in_array($siswa->id_siswa, $reading)) {
                array_push($reading, $siswa->id_siswa);
            }
            $this->db->set('reading', serialize($reading));
        } else {
            $this->db->set('readed', $readed);
        }
        $this->db->where('id_catatan', $id_catatan);
        $update = $this->db->update($tbl);

        $this->output_json($update);
    }

    public function getTimer($id_siswa, $id_jadwal)
    {
        $this->load->model('Cbt_model', 'cbt');
        $this->load->model('Dashboard_model', 'dashboard');
        $id_siswa = (int) $id_siswa;
        $id_jadwal = (int) $id_jadwal;
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            $tp = $this->dashboard->getTahunActive();
            $smt = $this->dashboard->getSemesterActive();
            $cur = $this->getLoggedInSiswa($tp, $smt);
            if (!$cur || (int) $cur->id_siswa !== $id_siswa) {
                $this->output_json(['durasi' => null]);
                return;
            }
        }
        $data['durasi'] = $this->cbt->getDurasiSiswa($id_siswa .'0'. $id_jadwal);
        $this->output_json($data);
    }

    function total_hari($id_day, $bulan, $taun) {
        $days = 0;
        $dates = [];
        $total_days = cal_days_in_month(CAL_GREGORIAN, $bulan, $taun);
        $idday = $id_day == '7' ? 0 : $id_day;
        for($i=1;$i<$total_days;$i++) {
            if (date('N', strtotime($taun.'-'.$bulan.'-'.$i)) == $idday) {
                $days ++;
                array_push($dates, date('Y-m-d', strtotime($taun.'-'.$bulan.'-'.$i)));
            }
        }
        return $dates;//array('days' =>$days, 'dates'=>$dates);
    }

    public function cek_popup_ujian()
    {
        if (!$this->ion_auth->logged_in() || !$this->ion_auth->in_group('siswa')) {
            $this->output_json(['status' => false, 'popups' => []]);
            return;
        }

        $user = $this->ion_auth->user()->row();
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        if (!$user) {
            $this->output_json(['status' => false, 'popups' => []]);
            return;
        }

        $siswa = $this->db->select('s.id_siswa, ks.id_kelas')
            ->from('master_siswa s')
            ->join('master_tp tp', 'tp.active = 1', 'left')
            ->join('master_smt smt', 'smt.active = 1', 'left')
            ->join('kelas_siswa ks', 'ks.id_siswa = s.id_siswa AND ks.id_tp = tp.id_tp AND ks.id_smt = smt.id_smt', 'left')
            ->where('s.username', $user->username)
            ->limit(1)
            ->get()
            ->row();
        if (!$siswa) {
            $this->output_json(['status' => false, 'popups' => []]);
            return;
        }

        $this->load->model('Exam_popup_model', 'exam_popup');
        $popups = $this->exam_popup->getPendingForSiswa((int) $siswa->id_siswa, (int) ($siswa->id_kelas ?? 0));
        $this->output_json([
            'status' => true,
            'popups' => $popups,
        ]);
    }

    public function baca_popup_ujian()
    {
        if (!$this->ion_auth->logged_in() || !$this->ion_auth->in_group('siswa')) {
            $this->output_json(['status' => false]);
            return;
        }

        $idPopup = (int) $this->input->post('id_popup');
        $user = $this->ion_auth->user()->row();
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        if ($idPopup <= 0 || !$user) {
            $this->output_json(['status' => false]);
            return;
        }

        $siswa = $this->db->select('id_siswa')
            ->where('username', $user->username)
            ->get('master_siswa')
            ->row();
        if (!$siswa) {
            $this->output_json(['status' => false]);
            return;
        }

        $this->load->model('Exam_popup_model', 'exam_popup');
        $this->exam_popup->markRead($idPopup, (int) $siswa->id_siswa);
        $this->output_json(['status' => true]);
    }

    public function report_cheat()
    {
        if (!$this->ion_auth->logged_in() || !$this->ion_auth->in_group('siswa')) {
            $this->output_json(['status' => false]);
            return;
        }

        $user = $this->ion_auth->user()->row();
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        if (!$user) {
            $this->output_json(['status' => false]);
            return;
        }

        $eventType = strtoupper(trim((string) $this->input->post('event_type', true)));
        $allowedEvents = ['TAB_SWITCH', 'TAB_SWITCH_LOCK', 'DEVTOOLS_OPEN', 'COPY_PASTE', 'SHORTCUT_BLOCKED', 'SPLIT_SCREEN', 'RIGHT_CLICK'];
        if (!in_array($eventType, $allowedEvents, true)) {
            $this->output_json(['status' => false]);
            return;
        }

        // Rate limit 5 detik per siswa + event agar DB tetap ringan
        $rlFile = APPPATH . 'cache/sec_cheat_rl_' . md5($user->username . '|' . $eventType) . '.txt';
        if (is_file($rlFile)) {
            $last = (int) @file_get_contents($rlFile);
            if ($last > 0 && (time() - $last) < 5) {
                $this->output_json(['status' => true, 'throttled' => true]);
                return;
            }
        }
        @file_put_contents($rlFile, (string) time(), LOCK_EX);

        $detail = trim((string) $this->input->post('detail', true));
        $idJadwal = (int) $this->input->post('id_jadwal', true);

        $siswa = $this->db->select('id_siswa, nis, nama')
            ->where('username', $user->username)
            ->get('master_siswa')
            ->row();

        $severityMap = [
            'TAB_SWITCH_LOCK' => 'critical',
            'DEVTOOLS_OPEN'   => 'critical',
            'SPLIT_SCREEN'    => 'high',
            'TAB_SWITCH'      => 'medium',
            'COPY_PASTE'      => 'medium',
            'SHORTCUT_BLOCKED'=> 'low',
            'RIGHT_CLICK'     => 'low',
        ];
        $severity = $severityMap[$eventType] ?? 'medium';
        $notifyAdmin = in_array($severity, ['high', 'critical'], true);

        $actorLabel = $siswa ? ($siswa->nama . ' (NIS: ' . $siswa->nis . ')') : $user->username;
        $fullDetail = ($detail !== '' ? $detail : $eventType) . ($idJadwal > 0 ? " [Jadwal #{$idJadwal}]" : '') . " - {$actorLabel}";

        $this->load->model('Security_model', 'security_log');
        $this->security_log->logEvent(
            'CHEAT',
            $eventType,
            $severity,
            $fullDetail,
            [
                'username' => $user->username,
                'actor_name' => $siswa ? $siswa->nama : $user->username,
                'actor_role' => 'Siswa',
            ],
            $notifyAdmin
        );

        $this->output_json(['status' => true]);
    }
}

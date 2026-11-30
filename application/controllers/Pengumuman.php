<?php
/**
 * Created by IntelliJ IDEA.
 * User: multazam
 * Date: 07/07/20
 * Time: 14:10
 */

class Pengumuman extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
        } else if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            show_error('Hanya Administrator dan guru yang diberi hak untuk mengakses halaman ini, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
        }
        $this->load->library(['datatables', 'form_validation']);// Load Library Ignited-Datatables
        $this->load->model('Master_model', 'master');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Kelas_model', 'kelas');
        $this->load->model('Dropdown_model', 'dropdown');
        $this->load->model('Post_model', 'post');
        $this->load->model('Exam_popup_model', 'exam_popup');
        $this->form_validation->set_error_delimiters('', '');
    }

    public function output_json($data, $encode = true) {
        if ($encode) $data = json_encode($data);
        $this->output->set_content_type('application/json')->set_output($data);
    }

    public function index() {
        $user = $this->ion_auth->user()->row();
        $data = [
            'user' => $user,
            'judul' => 'Pengumuman',
            'setting' => $this->dashboard->getSetting()
        ];

        $tp = $this->master->getTahunActive();
        $smt = $this->master->getSemesterActive();

        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;
        $data['gurus'] = $this->dropdown->getAllGuru();
        $kelas = $this->dropdown->getAllKeyKodeKelas($tp->id_tp, $smt->id_smt);
        $data['kelas'] = $kelas;
        $data['kelas_by_id'] = $this->dropdown->getAllKelas($tp->id_tp, $smt->id_smt);
        $data['siswas'] = $this->exam_popup->getActiveSiswaList($tp->id_tp, $smt->id_smt);
        $data['running_text'] = $this->dashboard->getRunningText();

        if($this->ion_auth->is_admin()){
            $data['subjudul'] = 'Semua Pengumuman';
            $data['profile'] = $this->dashboard->getProfileAdmin($user->id);
            $data['pengumumans'] = $this->post->getPostUser(0);
            $data['exam_popups'] = $this->exam_popup->getAllPopups(30, null);

            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('pengumuman/data');
            $this->load->view('_templates/dashboard/_footer');
        }else{
            $data['subjudul'] = 'Pengumuman Anda';
            $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);
            $data['guru'] = $guru;
            $data['pengumumans'] = $this->post->getPostUser($guru->id_guru);
            $data['exam_popups'] = $this->exam_popup->getAllPopups(30, $guru ? (int) $guru->id_guru : -1);
            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('pengumuman/data');
            $this->load->view('members/guru/templates/footer');
        }
    }

    public function kepada($kepada, $id_kepada=null) {
        $user = $this->ion_auth->user()->row();
        $data = [
            'user' => $user,
            'judul' => 'Pengumuman',
            'subjudul' => 'Semua Pengumuman',
            'setting' => $this->dashboard->getSetting()
        ];

        $tp = $this->master->getTahunActive();
        $smt = $this->master->getSemesterActive();

        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $tp;
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $smt;
        $data['gurus'] = $this->dropdown->getAllGuru();
        $kelas = $this->dropdown->getAllKelas($tp->id_tp, $smt->id_smt);
        $data['kelas'] = $kelas;

        $this->db->select('a.*, b.nama_guru, b.foto');
        $this->db->from('post a');
        $this->db->join('master_guru b', 'a.dari=b.id_guru', 'left');
        $this->db->order_by('a.tanggal', 'desc');
        $pengumumans = $this->db->get()->result();

        $comments = [];
        $balasan = [];
        foreach ($pengumumans as $pengumuman) {
            $this->db->select('a.*, b.nama_guru, b.foto');
            $this->db->from('post_comments a');
            $this->db->join('master_guru b', 'a.dari=b.id_guru', 'left');
            $this->db->order_by('a.tanggal', 'desc');
            $this->db->where('a.id_post', $pengumuman->id_post);
            $comment = $this->db->get()->result();

            foreach ($comment as $comm) {
                $this->db->select('a.*, b.nama_guru, b.foto');
                $this->db->from('post_reply a');
                $this->db->join('master_guru b', 'a.dari=b.id_guru', 'left');
                $this->db->order_by('a.tanggal', 'desc');
                $this->db->where('a.id_comment', $comm->id_comment);
                $balasan[$pengumuman->id_post][$comm->id_comment] = $this->db->get()->result();
            }

            $comments[$pengumuman->id_post] = $comment;
        }

        $data['pengumumans'] = $pengumumans;
        $data['comments'] = $comments;
        $data['balasans'] = $balasan;

        if ($kepada==='semua_guru') {
            $data['kepada'] = 'Semua Guru';
        } elseif ($kepada==='semua_siswa') {
            $data['kepada'] = 'Semua Siswa';
        } else {
            $data['kepada'] = urldecode($kepada);
        }

        if($this->ion_auth->is_admin()){
            $data['profile'] = $this->dashboard->getProfileAdmin($user->id);

            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('pengumuman/data');
            $this->load->view('_templates/dashboard/_footer');
        }else{
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);
            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('pengumuman/data');
            $this->load->view('members/guru/templates/footer');
        }
    }

    public function getPost() {
        $post = $this->post->getPostForUser(null);
        $this->output_json($post);
    }

    public function getComment($id_post, $page) {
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

    public function getReplies($id_comment, $page) {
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

    public function save(){
        $kepada = json_decode(json_encode($this->input->post('kepada[]', true)));
        $dari = $this->input->post('dari');
        $data = [
            'kepada'=> serialize($kepada),
            'dari' => $dari,
            'dari_group' => $dari == '0' ? '1' : '2',
            'text' => $this->input->post('text'),
            'tanggal' => date('Y-m-d H:i:s'),
            'updated' => date('Y-m-d H:i:s'),
        ];

        $insert = $this->db->replace('post', $data);
        $this->output_json($insert);
    }

    public function saveKomentar(){
        $dari = '0';
        $dari_group = 1;
        if(!$this->ion_auth->is_admin()){
            $user = $this->ion_auth->user()->row();
            $tp = $this->master->getTahunActive();
            $smt = $this->master->getSemesterActive();
            $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);
            $dari = $guru->id_guru;
            $dari_group = 2;
        }
        $data = [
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

    public function saveBalasan(){
        $dari = '0';
        $dari_group = 1;
        if(!$this->ion_auth->is_admin()){
            $user = $this->ion_auth->user()->row();
            $tp = $this->master->getTahunActive();
            $smt = $this->master->getSemesterActive();
            $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);
            $dari = $guru->id_guru;
            $dari_group = 2;
        }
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

    public function hapusPost($id_post) {
        $this->db->trans_start();
        $comments = $this->post->getIdComments($id_post);

        foreach ($comments as $comment) {
            $this->db->where('id_comment', $comment->id_comment);
            $deleted['balasan'] = $this->db->delete('post_reply');
        }

        $this->db->where('id_post', $id_post);
        if ($this->db->delete('post_comments')) {
            $this->db->where('id_post', $id_post);
            $deleted = $this->db->delete('post');
        }

        $this->db->trans_complete();

        $this->output_json($deleted);
    }

    public function hapusKomentar($id_comment){
        $this->db->trans_start();

        $this->db->where('id_comment', $id_comment);
        $deleted['komentar'] = $this->db->delete('post_comments');

        $this->db->where('id_comment', $id_comment);
        $deleted['balasan'] = $this->db->delete('post_reply');

        $this->db->trans_complete();

        $this->output_json($deleted);
    }

    public function hapusBalasan($id_reply){
        $this->db->trans_start();

        $this->db->where('id_reply', $id_reply);
        $deleted['balasan'] = $this->db->delete('post_reply');

        $this->db->trans_complete();

        $this->output_json($deleted);
    }

    public function getRunningText() {
        $data['running_text'] = $this->dashboard->getRunningText();
        $this->output_json($data);
    }

    public function saveRunningText() {
        /*
        $text = $this->input->post('text', true);
        $insert = $this->master->create('running_text', ['text' => $text], false);
        $this->output_json($insert);
        */
        $input = json_decode($this->input->post('text', true));
        $updates = [];
        foreach ($input as $d) {
            $data = [
                'id_text' => $d->id_text,
                'text' => $d->text,
                ];
            $update = $this->db->replace('running_text', $data);
            array_push($updates, $update);
        }
        $data['status'] = $updates;
        $this->output_json($data);

    }

    public function hapusRunningText($id) {
        $this->db->where('id_text', $id);
        $deleted = $this->db->delete('running_text');
        $this->output_json($deleted);
    }

    public function save_popup_ujian() {
        $pesan = trim((string) $this->input->post('pesan', true));
        if ($pesan === '') {
            $this->output_json(['status' => false, 'message' => 'Isi pesan pop-up tidak boleh kosong.']);
            return;
        }

        $judul = trim((string) $this->input->post('judul', true));
        if ($judul === '') {
            $judul = 'Pengumuman Ujian';
        }

        $tipe = (string) $this->input->post('tipe', true);
        if (!in_array($tipe, ['info', 'warning', 'danger'], true)) {
            $tipe = 'info';
        }

        $targetType = (string) $this->input->post('target_type', true);
        if (!in_array($targetType, ['all', 'kelas', 'siswa'], true)) {
            $targetType = 'all';
        }

        $tp = $this->master->getTahunActive();
        $smt = $this->master->getSemesterActive();

        $createdBy = 'Admin';
        $createdById = 0;
        if (!$this->ion_auth->is_admin()) {
            $user = $this->ion_auth->user()->row();
            $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);
            if ($guru) {
                $createdBy = $guru->nama_guru;
                $createdById = (int) $guru->id_guru;
            }
        }

        $targetIds = null;
        $targetLabel = 'Seluruh Kelas';

        if ($targetType === 'kelas') {
            $rawKelas = $this->input->post('target_kelas');
            $kelasIds = is_array($rawKelas) ? array_values(array_unique(array_filter(array_map('intval', $rawKelas), function ($v) {
                return $v > 0;
            }))) : [];
            if (empty($kelasIds)) {
                $this->output_json(['status' => false, 'message' => 'Pilih minimal satu kelas.']);
                return;
            }
            $allKelas = $this->dropdown->getAllKelas($tp->id_tp, $smt->id_smt);
            $names = [];
            foreach ($kelasIds as $kid) {
                $names[] = isset($allKelas[$kid]) ? $allKelas[$kid] : ('Kelas #' . $kid);
            }
            $targetIds = json_encode($kelasIds);
            $targetLabel = 'Kelas: ' . implode(', ', $names);
        } elseif ($targetType === 'siswa') {
            $rawSiswa = $this->input->post('target_siswa');
            $siswaIds = is_array($rawSiswa) ? array_values(array_unique(array_filter(array_map('intval', $rawSiswa), function ($v) {
                return $v > 0;
            }))) : [];
            if (empty($siswaIds)) {
                $this->output_json(['status' => false, 'message' => 'Pilih minimal satu siswa.']);
                return;
            }
            $allSiswa = $this->exam_popup->getActiveSiswaList($tp->id_tp, $smt->id_smt);
            $siswaMap = [];
            foreach ($allSiswa as $s) {
                $siswaMap[(int) $s->id_siswa] = $s->nama . ($s->nama_kelas ? ' (' . $s->nama_kelas . ')' : '');
            }
            $names = [];
            foreach (array_slice($siswaIds, 0, 5) as $sid) {
                $names[] = isset($siswaMap[$sid]) ? $siswaMap[$sid] : ('Siswa #' . $sid);
            }
            $extra = count($siswaIds) > 5 ? ' ... (+' . (count($siswaIds) - 5) . ' lainnya)' : '';
            $targetIds = json_encode($siswaIds);
            $targetLabel = count($siswaIds) . ' Siswa: ' . implode(', ', $names) . $extra;
        }

        $idPopup = $this->exam_popup->createPopup([
            'judul' => $judul,
            'pesan' => $pesan,
            'tipe' => $tipe,
            'target_type' => $targetType,
            'target_ids' => $targetIds,
            'target_label' => $targetLabel,
            'created_by' => $createdBy,
            'created_by_id' => $createdById,
        ]);

        if ($idPopup > 0) {
            $this->output_json([
                'status' => true,
                'message' => 'Pop-up pesan ujian berhasil dikirim ke siswa!',
                'id_popup' => $idPopup,
            ]);
        } else {
            $this->output_json(['status' => false, 'message' => 'Gagal menyimpan pop-up pesan ujian.']);
        }
    }

    public function toggle_popup_ujian() {
        $idPopup = (int) $this->input->post('id_popup');
        $popup = $this->exam_popup->getPopupById($idPopup);
        if (!$popup) {
            $this->output_json(['status' => false, 'message' => 'Pop-up tidak ditemukan.']);
            return;
        }

        if (!$this->ion_auth->is_admin()) {
            $user = $this->ion_auth->user()->row();
            $tp = $this->master->getTahunActive();
            $smt = $this->master->getSemesterActive();
            $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);
            if (!$guru || (int) $popup->created_by_id !== (int) $guru->id_guru) {
                $this->output_json(['status' => false, 'message' => 'Tidak memiliki izin mengubah pop-up ini.']);
                return;
            }
        }

        $newState = $this->exam_popup->toggleActive($idPopup);
        $this->output_json([
            'status' => $newState !== false,
            'is_active' => $newState,
        ]);
    }

    public function hapus_popup_ujian() {
        $idPopup = (int) $this->input->post('id_popup');
        $popup = $this->exam_popup->getPopupById($idPopup);
        if (!$popup) {
            $this->output_json(['status' => false, 'message' => 'Pop-up tidak ditemukan.']);
            return;
        }

        if (!$this->ion_auth->is_admin()) {
            $user = $this->ion_auth->user()->row();
            $tp = $this->master->getTahunActive();
            $smt = $this->master->getSemesterActive();
            $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);
            if (!$guru || (int) $popup->created_by_id !== (int) $guru->id_guru) {
                $this->output_json(['status' => false, 'message' => 'Tidak memiliki izin menghapus pop-up ini.']);
                return;
            }
        }

        $ok = $this->exam_popup->deletePopup($idPopup);
        $this->output_json(['status' => (bool) $ok]);
    }
}

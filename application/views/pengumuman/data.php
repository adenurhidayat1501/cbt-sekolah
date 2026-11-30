<?php
/**
 * Created by IntelliJ IDEA.
 * User: multazam
 * Date: 07/07/20
 * Time: 17:20
 */
?>

<div class="content-wrapper bg-white pt-4">
    <!--
	<section class="content-header">
		<div class="container-fluid">
			<div class="row mb-2">
				<div class="col-sm-6">
					<h1><?= $judul ?></h1>
				</div>
			</div>
		</div>
	</section>
	-->
    <section class="content">
        <div class="container">
            <div class="row">
                <?php
                $col = '';
                if ($this->ion_auth->is_admin()) :
                    $col = 'col-md-7';
                    ?>
                    <div class="col-12 col-md-5 mb-4">
                        <div class="card my-shadow border">
                            <div class="card-header">
                                Running Text
                            </div>
                            <div class="card-body">
                                <div class="alert alert-default-info align-content-center" role="alert">
                                    RUNNING TEXT akan muncul di bagian bawah layar siswa.
                                </div>

                                <table id="tb-text" class="table mb-2 table-bordered">
                                    <?php
                                    for ($i = 0; $i < 5; $i++) :
                                        $text = isset($running_text[$i]) ? $running_text[$i]->text : '';
                                        ?>
                                        <tr>
                                            <td width="30" class="text-sm text-center"><?= $i + 1 ?></td>
                                            <td class="text-sm editable"><?= $text ?></td>
                                        </tr>
                                    <?php endfor; ?>
                                </table>
                                <?= form_open('', array('id' => 'formrunningtext')) ?>
                                <button type="submit" class="btn btn-primary float-right">
                                    <i class="fa fa-save"></i> Simpan
                                </button>
                                <?= form_close(); ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="col-12 <?= $col ?> mb-4">
                    <div class="card my-shadow border">
                        <?= form_open('', array('id' => 'formpengumuman')) ?>
                        <div class="card-header">
                            Tulis Info/Pengumuman
                        </div>
                        <div class="card-body">
                            <div class="row mb-2">
                                <div class="col-2">
                                    <p>Kepada:</p>
                                </div>
                                <div class="col-10">
                                    <select id="opsi-kepada" name="kepada[]" class="select2 form-control"
                                            multiple="multiple">
                                        <option value='guru'>Semua Guru</option>
                                        <option value='siswa'>Semua Siswa</option>
                                        <?php foreach ($kelas as $key => $value) : ?>
                                            <option class="opsi-kelas" value="<?= $key ?>"><?= $value ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <textarea class="w-100" id="text-pengumuman" name="text" required></textarea>

                            <?php if ($this->ion_auth->is_admin()): ?>
                                <input type="hidden" name="dari" value="0">
                            <?php else: ?>
                                <input type="hidden" name="dari" value="<?= $guru->id_guru ?>">
                            <?php endif; ?>

                            <button type="submit" class="btn btn-primary float-right">
                                <i class="fa fa-save"></i> Simpan
                            </button>
                        </div>
                        <?= form_close(); ?>
                    </div>
                </div>
                <!--
                <div class="col-md-4">
                    <div class="card my-shadow border">
                        <div class="card-header">
                            <h3 class="card-title">Pengumuman anda</h3>
                        </div>
                        <div class="card-body p-0" style="display: block;">
                            <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent" data-widget="treeview">
                                <li class="nav-item">
                                    <a href="<?= base_url('pengumuman') ?>" class="nav-link">
                                        <i class="nav-icon fas fa-users-cog"></i>
                                        <p>Ke Guru & Siswa<span class="right badge badge-danger">10</span></p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('pengumuman/kepada/semua_guru') ?>" class="nav-link">
                                        <i class="nav-icon fas fa-user"></i>
                                        <p>Ke Semua Guru<span class="right badge badge-danger">10</span></p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('pengumuman/kepada/semua_siswa') ?>" class="nav-link">
                                        <i class="nav-icon fa fa-users"></i>
                                        <p>Ke Semua Siswa<span class="right badge badge-danger">10</span></p>
                                    </a>
                                </li>
                                <li class="nav-item has-treeview">
                                    <a href="#" class="nav-link">
                                        <i class="nav-icon fas fa-building"></i>
                                        <p>Ke Kelas<i class="fas fa-angle-left right"></i></p>
                                    </a>
                                    <ul class="nav nav-treeview">
                                        <?php foreach ($kelas as $key => $value) : ?>
                                            <li class="nav-item">
                                                <a href="<?= base_url('pengumuman/kepada/' . $key) ?>" class="nav-link">
                                                    <i class="fa fa-users nav-icon"></i>
                                                    <p><?= $value ?><span class="right badge badge-danger">10</span></p>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                -->
                <div class="col-12 mb-4">
                    <div class="card my-shadow border border-primary">
                        <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center">
                            <div class="card-title font-weight-bold mb-0">
                                <i class="fas fa-bullhorn text-primary mr-2"></i>Pop-up Pesan Ujian (Live ke Layar Siswa)
                            </div>
                            <span class="badge badge-primary">Real-time saat Ujian</span>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-5 mb-3 mb-lg-0">
                                    <?= form_open('', ['id' => 'form-popup-ujian']) ?>
                                    <div class="form-group mb-2">
                                        <label class="font-weight-bold mb-1">Target Penerima</label>
                                        <div class="btn-group btn-group-toggle d-flex" data-toggle="buttons">
                                            <label class="btn btn-outline-primary btn-sm active flex-fill">
                                                <input type="radio" name="target_type" value="all" checked> Seluruh Kelas
                                            </label>
                                            <label class="btn btn-outline-primary btn-sm flex-fill">
                                                <input type="radio" name="target_type" value="kelas"> Pilih Kelas
                                            </label>
                                            <label class="btn btn-outline-primary btn-sm flex-fill">
                                                <input type="radio" name="target_type" value="siswa"> Pilih Siswa
                                            </label>
                                        </div>
                                    </div>

                                    <div class="form-group mb-2 d-none" id="wrap-popup-kelas">
                                        <label class="font-weight-bold mb-1" for="popup-target-kelas">Pilih Kelas</label>
                                        <select id="popup-target-kelas" name="target_kelas[]" class="form-control select2-popup" multiple="multiple" data-placeholder="Pilih satu atau beberapa kelas..." style="width: 100%;">
                                            <?php if (!empty($kelas_by_id)) : ?>
                                                <?php foreach ($kelas_by_id as $idKelas => $namaKelas) : ?>
                                                    <option value="<?= (int) $idKelas ?>"><?= htmlspecialchars($namaKelas, ENT_QUOTES, 'UTF-8') ?></option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                    </div>

                                    <div class="form-group mb-2 d-none" id="wrap-popup-siswa">
                                        <label class="font-weight-bold mb-1" for="popup-target-siswa">Pilih Siswa</label>
                                        <select id="popup-target-siswa" name="target_siswa[]" class="form-control select2-popup" multiple="multiple" data-placeholder="Cari nama / NIS / kelas siswa..." style="width: 100%;">
                                            <?php if (!empty($siswas)) : ?>
                                                <?php foreach ($siswas as $s) : ?>
                                                    <option value="<?= (int) $s->id_siswa ?>">
                                                        <?= htmlspecialchars($s->nama, ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($s->nama_kelas ?: '-', ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($s->nis, ENT_QUOTES, 'UTF-8') ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                    </div>

                                    <div class="form-row">
                                        <div class="form-group col-md-7 mb-2">
                                            <label class="font-weight-bold mb-1" for="popup-judul">Judul Pop-up</label>
                                            <input type="text" id="popup-judul" name="judul" class="form-control form-control-sm" maxlength="150" placeholder="Pengumuman Ujian">
                                        </div>
                                        <div class="form-group col-md-5 mb-2">
                                            <label class="font-weight-bold mb-1" for="popup-tipe">Tipe Alert</label>
                                            <select id="popup-tipe" name="tipe" class="form-control form-control-sm">
                                                <option value="info">Info (Biru)</option>
                                                <option value="warning">Peringatan (Kuning)</option>
                                                <option value="danger">Penting (Merah)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label class="font-weight-bold mb-1" for="popup-pesan">Isi Pesan <span class="text-danger">*</span></label>
                                        <textarea id="popup-pesan" name="pesan" class="form-control" rows="3" placeholder="Tulis pesan yang akan muncul langsung sebagai pop-up di layar siswa saat ujian..." required></textarea>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-sm float-right">
                                        <i class="fas fa-paper-plane mr-1"></i> Kirim Pop-up ke Siswa
                                    </button>
                                    <?= form_close(); ?>
                                </div>

                                <div class="col-lg-7">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="font-weight-bold">Riwayat Pop-up Ujian</span>
                                        <small class="text-muted">Otomatis muncul maks. 10 detik di layar siswa (masa aktif 24 jam)</small>
                                    </div>
                                    <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                                        <table class="table table-sm table-bordered table-hover mb-0">
                                            <thead class="thead-light">
                                            <tr>
                                                <th>Pesan</th>
                                                <th width="28%">Target</th>
                                                <th width="16%" class="text-center">Status</th>
                                                <th width="14%" class="text-center">Aksi</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php if (!empty($exam_popups)) : ?>
                                                <?php foreach ($exam_popups as $ep) :
                                                    $tipeBadge = 'badge-info';
                                                    if ($ep->tipe === 'warning') $tipeBadge = 'badge-warning';
                                                    elseif ($ep->tipe === 'danger') $tipeBadge = 'badge-danger';

                                                    $targetBadge = 'badge-primary';
                                                    $targetText = 'Seluruh Kelas';
                                                    if ($ep->target_type === 'kelas') {
                                                        $targetBadge = 'badge-success';
                                                        $targetText = 'Per Kelas';
                                                    } elseif ($ep->target_type === 'siswa') {
                                                        $targetBadge = 'badge-secondary';
                                                        $targetText = 'Per Siswa';
                                                    }
                                                    ?>
                                                    <tr>
                                                        <td class="align-middle">
                                                            <div class="d-flex align-items-center mb-1">
                                                                <span class="badge <?= $tipeBadge ?> mr-1 text-uppercase"><?= htmlspecialchars($ep->tipe, ENT_QUOTES, 'UTF-8') ?></span>
                                                                <strong class="text-sm"><?= htmlspecialchars($ep->judul, ENT_QUOTES, 'UTF-8') ?></strong>
                                                            </div>
                                                            <div class="text-sm text-dark" style="white-space: pre-line;"><?= htmlspecialchars($ep->pesan, ENT_QUOTES, 'UTF-8') ?></div>
                                                            <small class="text-muted">
                                                                Oleh <?= htmlspecialchars($ep->created_by, ENT_QUOTES, 'UTF-8') ?> &bull; <?= date('d/m H:i', strtotime($ep->created_at)) ?>
                                                            </small>
                                                        </td>
                                                        <td class="align-middle text-sm">
                                                            <span class="badge <?= $targetBadge ?>"><?= $targetText ?></span>
                                                            <div class="text-muted small mt-1"><?= htmlspecialchars($ep->target_label, ENT_QUOTES, 'UTF-8') ?></div>
                                                        </td>
                                                        <td class="align-middle text-center">
                                                            <?php if ((int) $ep->is_active === 1) : ?>
                                                                <span class="badge badge-success">Aktif</span>
                                                            <?php else : ?>
                                                                <span class="badge badge-secondary">Nonaktif</span>
                                                            <?php endif; ?>
                                                            <div class="small text-muted mt-1"><?= (int) $ep->read_count ?> dibaca</div>
                                                        </td>
                                                        <td class="align-middle text-center">
                                                            <div class="btn-group btn-group-sm">
                                                                <button type="button"
                                                                        class="btn <?= (int) $ep->is_active === 1 ? 'btn-warning' : 'btn-success' ?>"
                                                                        title="<?= (int) $ep->is_active === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>"
                                                                        onclick="togglePopupUjian(<?= (int) $ep->id_popup ?>)">
                                                                    <i class="fas <?= (int) $ep->is_active === 1 ? 'fa-pause' : 'fa-play' ?>"></i>
                                                                </button>
                                                                <button type="button"
                                                                        class="btn btn-danger"
                                                                        title="Hapus"
                                                                        onclick="hapusPopupUjian(<?= (int) $ep->id_popup ?>)">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else : ?>
                                                <tr>
                                                    <td colspan="4" class="text-center text-muted py-3">Belum ada pop-up pesan ujian yang dikirim.</td>
                                                </tr>
                                            <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="card my-shadow">
                        <div class="card-header">
                            <div class="card-title">
                                <?= $subjudul ?>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php
                            //echo '<pre>';
                            //var_dump($posts);
                            //echo '</pre>';
                            foreach ($pengumumans as $pengumuman) : ?>
                                <div class="card">
                                    <div class="card-body" id="parent<?= $pengumuman->id_post ?>">
                                        <div class="media">
                                            <?php if ($pengumuman->dari == '0') : ?>
                                                <span class="btn-circle btn-success media-left pt-1">A</span>
                                                <div class="media-body ml-3">
                                                    <span class="font-weight-bold">Admin</b></span>
                                                    <br/>
                                                    <span class="text-gray"><?= buat_tanggal(date('D, d M Y H:i', strtotime($pengumuman->tanggal))) ?>
                                            </span>
                                                </div>
                                            <?php else: ?>
                                                <img class="img-circle media-left"
                                                     src="<?= $pengumuman->foto != null ? base_url() . $pengumuman->foto : base_url('assets/img/siswa.png') ?>"
                                                     width="50" height="50"/>
                                                <div class="media-body ml-3">
                                                    <span class="font-weight-bold"><?= $pengumuman->nama_guru ?></span>
                                                    <br/>
                                                    <span class="text-gray"> <?= $pengumuman->tanggal ?> </span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="mt-2">
                                            <?= $pengumuman->text ?>
                                        </div>
                                        <div class="text-muted">
                                            <button type="button" class="btn btn-default btn-sm mr-2 btn-toggle"
                                                    data-id="<?= $pengumuman->id_post ?>" data-toggle="modal"
                                                    data-target="#komentarModal"><i class="fas fa-reply mr-1"></i> Tulis
                                                komentar
                                            </button>
                                            <button type="button" id="trigger<?= $pengumuman->id_post ?>"
                                                    class="btn btn-default btn-sm mr-2 action-collapse"
                                                    data-toggle="collapse" aria-expanded="true"
                                                    aria-controls="collapse-<?= $pengumuman->id_post ?>"
                                                    href="#collapse-<?= $pengumuman->id_post ?>">
                                                <i class="fa fa-commenting-o mr-1"></i><?= $pengumuman->jml ?> komentar
                                            </button>
                                            <button type="button" class="btn btn-default btn-sm"
                                                    onclick="hapusPost(<?= $pengumuman->id_post ?>)"
                                                    data-id="<?= $pengumuman->id_post ?>">
                                                <i class="fa fa-trash mr-1"></i> Hapus
                                            </button>

                                        </div>
                                    </div>
                                    <div id="collapse-<?= $pengumuman->id_post ?>" class="p-2 collapse toggle-comment"
                                         data-id="<?= $pengumuman->id_post ?>"
                                         data-parent="#parent<?= $pengumuman->id_post ?>">
                                        <hr class="m-0">
                                        <div id="konten<?= $pengumuman->id_post ?>" class="p-4">
                                        </div>
                                        <div id="loading<?= $pengumuman->id_post ?>" class="text-center d-none">
                                            <div class="spinner-grow"></div>
                                        </div>
                                        <?php if ($pengumuman->jml == '0') : ?>
                                            <div class="text-center">Tidak ada komentar</div>
                                        <?php else: ?>
                                            <div id="loadmore<?= $pengumuman->id_post ?>"
                                                 onclick="getComments(<?= $pengumuman->id_post ?>)"
                                                 class="text-center mt-4 loadmore">
                                                <div class="btn btn-default">Muat komentar lainnya ...</div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="modal fade" id="komentarModal" tabindex="-1" role="dialog" aria-labelledby="komentarLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="komentarLabel">Tulis Komentar</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <img class="img-fluid img-circle img-sm" src="<?= base_url('assets/img/siswa.png') ?>" alt="Alt Text">
                <div class="img-push">
                    <?= form_open('create', array('id' => 'komentar')) ?>
                    <input type="hidden" id="id-post" name="id_post" value="">
                    <div class="input-group">
                        <input type="text" name="text" placeholder="Tulis komentar ..."
                               class="form-control form-control-sm" required>
                        <span class="input-group-append">
                                <button type="submit" class="btn btn-success btn-sm">Komentari</button>
                            </span>
                    </div>
                    <?= form_close() ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="balasanModal" tabindex="-1" role="dialog" aria-labelledby="balasanLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="balasanLabel">Tulis Balasan</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <img class="img-fluid img-circle img-sm" src="<?= base_url('assets/img/siswa.png') ?>" alt="Alt Text">
                <div class="img-push">
                    <?= form_open('create', array('id' => 'balasan')) ?>
                    <input type="hidden" id="id-comment" name="id_comment" value="">
                    <div class="input-group">
                        <input type="text" name="text" placeholder="Tulis balasan ...."
                               class="form-control form-control-sm" required>
                        <span class="input-group-append">
                                <button type="submit" class="btn btn-success btn-sm">Balas</button>
                            </span>
                    </div>
                    <?= form_close() ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            </div>
        </div>
    </div>
</div>

<script>
    var guru = '<?=isset($guru) ? $guru->id_guru : ""?>';

    function createTime(d) {
        var date = new Date(d);

        var jam = date.getHours();
        var menit = date.getMinutes();
        var sJam;
        var sMenit;

        if (jam < 10) sJam = '0' + jam;
        else sJam = '' + jam;

        if (menit < 10) sMenit = '0' + menit;
        else sMenit = '' + menit;

        var hari = daysdifference(d);
        var time;

        if (hari === 0) {
            time = sJam + ':' + sMenit;
        } else if (hari === 1) {
            time = 'kemarin ' + sJam + ':' + sMenit;
        } else {
            time = jQuery.timeago(d) + ', ' + sJam + ':' + sMenit;
        }
        return time;
    }

    function daysdifference(last) {
        var startDay = new Date(last);
        var endDay = new Date();

        var millisBetween = startDay.getTime() - endDay.getTime();
        var days = millisBetween / (1000 * 3600 * 24);

        return Math.round(Math.abs(days));
    }

    function addComments(id, comments, append) {
        var comm = '';
        $.each(comments, function (i, v) {
            var dari = v.dari_group === '1' ? 'Admin' : (v.dari_group === '2' ? v.nama_guru : v.nama_siswa);
            var foto = v.dari_group === '2' ? (v.foto != null ? base_url + v.foto : base_url + 'assets/img/siswa.png') :
                (v.foto_siswa != null ? base_url + v.foto_siswa : base_url + 'assets/img/siswa.png');
            var avatar = v.dari == '0' ? '<div class="btn-circle-sm btn-success media-left pt-1" style="width: 43px; height: 40px">A</div>' : '<img class="img-circle border" src="' + foto + '" alt="Img" width="40px" height="40px">';
            comm += '<div class="media mt-1" id="parent-reply' + v.id_comment + '">'
                + avatar +
                '    <div class="w-100 ml-2">' +
                '        <div class="media-body border pl-3 bg-light" style="border-radius: 20px">' +
                '            <span class="text-xs text-muted"><b>' + dari + '</b></span>' +
                '            <div class="comment-text pb-1">' + v.text + '</div>' +
                '        </div>' +
                '        <div class="ml-2">' +
                '            <span class="btn-sm mr-2 text-muted">' + createTime(v.tanggal) + '</span>' +
                '            <span id="trigger-reply' + v.id_comment + '" class="btn btn-sm mr-2 text-muted action-collapse" data-toggle="collapse" aria-expanded="true"' +
                '                              aria-controls="collapse-reply' + v.id_comment + '"' +
                '                              href="#collapse-reply' + v.id_comment + '"><b>' + v.jml + ' balasan</b></span>' +
                '            <span class="btn btn-sm mr-2 text-muted btn-toggle-reply"' +
                '                  data-id="' + v.id_comment + '" data-toggle="modal" data-target="#balasanModal">' +
                '                <i class="fas fa-reply"></i> <b>Balas</b></span>' +
                '<span class="btn btn-sm text-muted" onclick="hapusKomentar(' + v.id_comment + ')" data-id="' + v.id_comment + '"><i class="fa fa-trash mr-1"></i> Hapus</span>' +
                '</div>' +
                '<div id="collapse-reply' + v.id_comment + '" class="p-2 collapse toggle-reply" data-id="' + v.id_comment + '" data-parent="#parent-reply' + v.id_comment + '">';
            if (v.jml != '0') {
                comm += '<div id="konten-reply' + v.id_comment + '"></div>' +
                    '<div id="loadmore-reply' + v.id_comment + '" onclick="getReplies(' + v.id_comment + ')" class="text-center mb-3 loadmore-reply">' +
                    '       <div class="btn btn-default">Muat balasan lainnya ...</div>' +
                    '</div>';
            }
            comm += '    <div id="loading-reply' + v.id_comment + '" class="text-center d-none">' +
                '        <div class="spinner-grow"></div>' +
                '    </div>' +
                '</div>' +
                '    </div>' +
                '</div>';
        });

        if (append) {
            $(`#konten${id}`).append(comm);
        } else {
            $(`#konten${id}`).prepend(comm);
        }

        $('.toggle-reply').on('shown.bs.collapse', function (e) {
            var konten = $(this);
            var id = konten.data('id');
            var list = $(this).find('.media').length;
            if (list === 0) $(`#loadmore-reply${id}`).click();
        });
    }

    function addReplies(id, replies, append) {
        console.log('replies', replies);
        var repl = '';
        $.each(replies, function (i, v) {
            var sudahAda = $(`.media${v.id_reply}`).length;
            if (!sudahAda) {
                var dari = v.dari_group == '1' ? 'Admin' : (v.dari_group == '2' ? v.nama_guru : v.nama_siswa);
                var foto = v.dari_group == '2' ? (v.foto != null ? base_url + v.foto : base_url + 'assets/img/siswa.png') :
                    (v.foto_siswa != null ? base_url + v.foto_siswa : base_url + 'assets/img/siswa.png');
                var avatar = v.dari == '0' ? '<div class="btn-circle-sm btn-success media-left pt-1 mr-2" style="width: 37px">A</div>' : '<img class="img-circle mr-2 border" src="' + foto + '" alt="Img" width="35px" height="35px">';
                repl +=
                    '<div class="media mt-1 media' + v.id_reply + '">'
                    + avatar +
                    '    <div class="w-100">' +
                    '        <div class="media-body border pl-3" style="border-radius: 17px; background-color: #dee2e6">' +
                    '            <span class="text-xs text-muted"><b>' + dari + '</b></span>' +
                    '            <div class="comment-text">' + v.text +
                    '            </div>' +
                    '        </div>' +
                    '        <div class="ml-2">' +
                    '            <small class="btn-sm mr-2 text-muted">' + createTime(v.tanggal) + '</small>' +
                    '            <span class="btn btn-sm text-muted" onclick="hapusReply(' + v.id_reply + ')" data-id="' + v.id_reply + '">' +
                    '                <i class="fa fa-trash mr-1"></i> Hapus' +
                    '            </span>' +
                    '        </div>' +
                    '    </div>' +
                    '</div>';
            }
        });

        if (append) {
            $(`#konten-reply${id}`).append(repl);
        } else {
            $(`#konten-reply${id}`).prepend(repl);
        }
        console.log('added', 'reply' + id);
    }

    function getComments(id) {
        //console.log("url", base_url + "pengumuman/getcomment/" + id + "/" + page);
        $(`#loading${id}`).removeClass('d-none');
        $(`#loadmore${id}`).addClass('d-none');
        var $count = $(`#loadmore${id}`), page = $count.data('count');
        if (!page) page = 0;

        setTimeout(function () {
            $.ajax({
                url: base_url + "pengumuman/getcomment/" + id + "/" + page,
                type: "GET",
                success: function (response) {
                    //console.log('page', page);
                    console.log("result", response);
                    page += 1;
                    currentPage = page;
                    $count.data('count', page);

                    if (response.length === 5) {
                        $(`#loadmore${id}`).removeClass('d-none');
                    }
                    $(`#loading${id}`).addClass('d-none');
                    addComments(id, response, true)
                }, error: function (xhr, status, error) {
                    console.log("error", xhr.responseText);
                }
            });
        }, 500);
    }

    function getReplies(id) {
        $(`#loading-reply${id}`).removeClass('d-none');
        $(`#loadmore-reply${id}`).addClass('d-none');
        var $count = $(`#loadmore-reply${id}`), page = $count.data('count');
        if (!page) page = 0;

        setTimeout(function () {
            $.ajax({
                url: base_url + "pengumuman/getreplies/" + id + "/" + page,
                type: "GET",
                success: function (response) {
                    //console.log('page', page);
                    console.log("result", response);
                    page += 1;
                    currentPage = page;
                    $count.data('count', page);

                    //n >= start && n <= end
                    if (response.length === 5) {
                        $(`#loadmore-reply${id}`).removeClass('d-none');
                    }
                    $(`#loading-reply${id}`).addClass('d-none');
                    addReplies(id, response, true)
                }, error: function (xhr, status, error) {
                    console.log("error", xhr.responseText);
                }
            });
        }, 500);
    }

    function hapusPost(idPost) {
        swal.fire({
            title: "Hapus Pengumuman",
            text: "Pengumuman ini akan dihapus",
            icon: "info",
            showCancelButton: true,
            confirmButtonText: "HAPUS"
        }).then(result => {
            if (result.value) {
                swal.fire({
                    text: "Silahkan tunggu....",
                    button: false,
                    closeOnClickOutside: false,
                    closeOnEsc: false,
                    allowEscapeKey: false,
                    allowOutsideClick: false,
                    onOpen: () => {
                        swal.showLoading();
                    }
                });
                $.ajax({
                    url: base_url + "pengumuman/hapuspost/" + idPost,
                    type: "GET",
                    success: function (data) {
                        console.log("result", data);
                        if (data) {
                            swal.fire({
                                title: "Sukses",
                                text: "Pengumuman dihapus",
                                icon: "success",
                                showCancelButton: false,
                            }).then(result => {
                                if (result.value) {
                                    window.location.reload();
                                }
                            });
                        } else {
                            swal.fire({
                                title: "ERROR",
                                text: "Pengumuman tidak dihapus",
                                icon: "error",
                                showCancelButton: false,
                            });
                        }
                    }, error: function (xhr, status, error) {
                        console.log("error", xhr.responseText);
                        const err = JSON.parse(xhr.responseText)
                        swal.fire({
                            title: "Error",
                            text: err.Message,
                            icon: "error"
                        });
                    }
                });
            }
        });
    }

    function hapusKomentar(idKomentar) {
        swal.fire({
            title: "Hapus Komentar",
            text: "Komentar ini akan dihapus",
            icon: "info",
            showCancelButton: true,
            confirmButtonText: "HAPUS"
        }).then(result => {
            if (result.value) {
                swal.fire({
                    text: "Silahkan tunggu....",
                    button: false,
                    closeOnClickOutside: false,
                    closeOnEsc: false,
                    allowEscapeKey: false,
                    allowOutsideClick: false,
                    onOpen: () => {
                        swal.showLoading();
                    }
                });
                $.ajax({
                    url: base_url + "pengumuman/hapuskomentar/" + idKomentar,
                    type: "GET",
                    success: function (data) {
                        console.log("result", data);
                        if (data) {
                            swal.fire({
                                title: "Sukses",
                                text: "Komentar dihapus",
                                icon: "success",
                                showCancelButton: false,
                            }).then(result => {
                                if (result.value) {
                                }
                            });
                        } else {
                            swal.fire({
                                title: "ERROR",
                                text: "Komentar tidak dihapus",
                                icon: "error",
                                showCancelButton: false,
                            });
                        }
                    }, error: function (xhr, status, error) {
                        console.log("error", xhr.responseText);
                        const err = JSON.parse(xhr.responseText)
                        swal.fire({
                            title: "Error",
                            text: err.Message,
                            icon: "error"
                        });
                    }
                });
            }
        });
    }

    function hapusReply(idReply) {
        swal.fire({
            title: "Hapus Balasan",
            text: "Balasan ini akan dihapus",
            icon: "info",
            showCancelButton: true,
            confirmButtonText: "HAPUS"
        }).then(result => {
            if (result.value) {
                swal.fire({
                    text: "Silahkan tunggu....",
                    button: false,
                    closeOnClickOutside: false,
                    closeOnEsc: false,
                    allowEscapeKey: false,
                    allowOutsideClick: false,
                    onOpen: () => {
                        swal.showLoading();
                    }
                });
                $.ajax({
                    url: base_url + "pengumuman/hapusbalasan/" + idReply,
                    type: "GET",
                    success: function (data) {
                        console.log("result", data);
                        if (data) {
                            swal.fire({
                                title: "Sukses",
                                text: "Balasan dihapus",
                                icon: "success",
                                showCancelButton: false,
                            }).then(result => {
                                if (result.value) {
                                }
                            });
                        } else {
                            swal.fire({
                                title: "ERROR",
                                text: "Balasan tidak dihapus",
                                icon: "error",
                                showCancelButton: false,
                            });
                        }
                    }, error: function (xhr, status, error) {
                        console.log("error", xhr.responseText);
                        const err = JSON.parse(xhr.responseText)
                        swal.fire({
                            title: "Error",
                            text: err.Message,
                            icon: "error"
                        });
                    }
                });
            }
        });
    }

    /*
    function loadListText() {
        $.ajax({
            url: base_url + "pengumuman/getrunningtext",
            type: "GET",
            success: function (response) {
                console.log('page', response);
                createListText(response);
            }, error: function (xhr, status, error) {
                console.log("error", xhr.responseText);
            }
        });
    }
    */

    function createListText(data) {
        var html = '<table class="table w-100">';
        if (data.running_text.length > 0) {
            $.each(data.running_text, function (i, v) {
                html += '<tr> ' +
                    '<td>' + v.text + '</td>' +
                    '<td>' +
                    '<button class="btn btn-default btn-circle-micro" data-id="' + v.id_text + '" onclick="edit(this)"><i class="fa fa-pencil"></i></button>' +
                    '<button class="btn btn-default btn-circle-micro" data-id="' + v.id_text + '" onclick="hapusText(this)"><i class="fa fa-trash"></i></button>' +
                    '</td> ' +
                    '</tr>';
            });
        }
        html += '</table>';
        $('#list-text').html(html);
    }

    function hapusText(e) {
        var id = $(e).data('id');
        console.log(id);

        $.ajax({
            url: base_url + "pengumuman/hapusrunningtext/" + id,
            type: "GET",
            success: function (response) {
                console.log('page', response);
                if (!response) {
                    showDangerToast('Tidak bisa menghapus')
                } else {
                    loadListText()
                }
            }, error: function (xhr, status, error) {
                console.log("error", xhr.responseText);
                showDangerToast('Tidak bisa menghapus')
            }
        });
    }

    function getPopupCsrfData() {
        var data = {};
        var $csrf = $('#form-popup-ujian').find('input[type="hidden"]').first();
        if ($csrf.length && $csrf.attr('name')) {
            data[$csrf.attr('name')] = $csrf.val();
        }
        return data;
    }

    function togglePopupUjian(id) {
        var payload = getPopupCsrfData();
        payload.id_popup = id;
        $.ajax({
            url: base_url + "pengumuman/toggle_popup_ujian",
            type: "POST",
            dataType: "JSON",
            data: payload,
            success: function (res) {
                if (res && res.status) {
                    window.location.reload();
                } else {
                    showDangerToast((res && res.message) ? res.message : 'Gagal mengubah status pop-up');
                }
            },
            error: function () {
                showDangerToast('Gagal menghubungi server');
            }
        });
    }

    function hapusPopupUjian(id) {
        swal.fire({
            title: "Hapus Pop-up Ujian?",
            text: "Riwayat pop-up pesan ujian ini akan dihapus.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            confirmButtonText: "Hapus",
            cancelButtonText: "Batal"
        }).then(function (result) {
            if (!result.value) return;
            var payload = getPopupCsrfData();
            payload.id_popup = id;
            $.ajax({
                url: base_url + "pengumuman/hapus_popup_ujian",
                type: "POST",
                dataType: "JSON",
                data: payload,
                success: function (res) {
                    if (res && res.status) {
                        window.location.reload();
                    } else {
                        showDangerToast((res && res.message) ? res.message : 'Gagal menghapus pop-up');
                    }
                },
                error: function () {
                    showDangerToast('Gagal menghubungi server');
                }
            });
        });
    }

    $(document).ready(function () {
        $('.editable').attr('contentEditable', true);
        console.log('guru', guru);
        $('.select2').select2();
        $('.select2-popup').select2({
            width: '100%'
        });

        $('input[name="target_type"]').on('change', function () {
            var val = $(this).val();
            if (val === 'kelas') {
                $('#wrap-popup-kelas').removeClass('d-none');
                $('#wrap-popup-siswa').addClass('d-none');
            } else if (val === 'siswa') {
                $('#wrap-popup-kelas').addClass('d-none');
                $('#wrap-popup-siswa').removeClass('d-none');
            } else {
                $('#wrap-popup-kelas').addClass('d-none');
                $('#wrap-popup-siswa').addClass('d-none');
            }
        });

        $('#form-popup-ujian').on('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            swal.fire({
                text: "Mengirim pop-up pesan ujian...",
                button: false,
                closeOnClickOutside: false,
                closeOnEsc: false,
                allowEscapeKey: false,
                allowOutsideClick: false,
                onOpen: () => {
                    swal.showLoading();
                }
            });

            $.ajax({
                url: base_url + "pengumuman/save_popup_ujian",
                type: "POST",
                dataType: "JSON",
                data: $(this).serialize(),
                success: function (res) {
                    if (res && res.status) {
                        swal.fire({
                            title: "Terkirim!",
                            text: res.message || "Pop-up pesan ujian berhasil dikirim.",
                            icon: "success"
                        }).then(function () {
                            window.location.reload();
                        });
                    } else {
                        swal.fire({
                            title: "Gagal",
                            text: (res && res.message) ? res.message : "Pop-up gagal dikirim.",
                            icon: "error"
                        });
                    }
                },
                error: function (xhr) {
                    swal.fire({
                        title: "Error",
                        text: "Terjadi kesalahan saat mengirim pop-up: " + xhr.status,
                        icon: "error"
                    });
                }
            });
        });

        $('#text-pengumuman').summernote({
            placeholder: 'Tulis Pengumuman',
            tabsize: 2,
            minHeight: 100,
        });

        $('.toggle-comment').on('shown.bs.collapse', function (e) {
            var konten = $(this);
            var id = konten.data('id');
            var list = $(this).find('.media').length;
            if (list === 0) $(`#loadmore${id}`).click();
        });

        $('#formpengumuman').submit('click', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            console.log("data:", $(this).serialize());

            swal.fire({
                text: "Silahkan tunggu....",
                button: false,
                closeOnClickOutside: false,
                closeOnEsc: false,
                allowEscapeKey: false,
                allowOutsideClick: false,
                onOpen: () => {
                    swal.showLoading();
                }
            });
            $.ajax({
                url: base_url + "pengumuman/save",
                type: "POST",
                dataType: "JSON",
                data: $(this).serialize(),
                success: function (data) {
                    console.log("result", data);
                    if (data) {
                        swal.fire({
                            title: "Sukses",
                            text: "Pengumuman berhasil disimpan",
                            icon: "success",
                            showCancelButton: false,
                        }).then(result => {
                            if (result.value) {
                                window.location.href = base_url + 'pengumuman';
                            }
                        });
                    } else {
                        swal.fire({
                            title: "ERROR",
                            text: "Pengumuman Tidak Tersimpan",
                            icon: "error",
                            showCancelButton: false,
                        });
                    }
                }, error: function (xhr, status, error) {
                    console.log("error", xhr.responseText);
                    const err = JSON.parse(xhr.responseText)
                    swal.fire({
                        title: "Error",
                        text: err.Message,
                        icon: "error"
                    });
                }
            });
        });

        $('#komentarModal').on('show.bs.modal', function (e) {
            var id = $(e.relatedTarget).data('id');
            $("#id-post").val(id);

            var isVisible = $(`#collapse-${id}`).hasClass('show');
            if (!isVisible) {
                $(`#trigger${id}`).click();
            }
        });

        $('#balasanModal').on('show.bs.modal', function (e) {
            var id = $(e.relatedTarget).data('id');
            $("#id-comment").val(id);

            var isVisible = $(`#collapse-reply${id}`).hasClass('show');
            if (!isVisible) {
                $(`#trigger-reply${id}`).click();
            }
        });

        $('#komentar').on('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            console.log("data", $(this).serialize());
            var id = $(this).find('input[name=id_post]').val();

            $.ajax({
                url: base_url + "pengumuman/savekomentar",
                data: $(this).serialize(),
                method: 'POST',
                dataType: "JSON",
                success: function (response) {
                    console.log("result", response);
                    $('#komentarModal').modal('hide').data('bs.modal', null);
                    $('#komentarModal').on('hidden', function () {
                        $(this).data('modal', null);
                    });
                    addComments(id, response, false)
                    //window.location.href = base_url + 'pengumuman';
                },
                error: function (xhr, status, error) {
                    $('#komentarModal').modal('hide').data('bs.modal', null);
                    $('#komentarModal').on('hidden', function () {
                        $(this).data('modal', null);
                    });
                    showDangerToast('Error, komentar tidak terkirim');
                }
            });
        });

        $('#balasan').on('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            console.log("data", $(this).serialize());
            var id = $(this).find('input[name=id_comment]').val();

            $.ajax({
                url: base_url + "pengumuman/savebalasan",
                data: $(this).serialize(),
                method: 'POST',
                dataType: "JSON",
                success: function (response) {
                    console.log("result", response);
                    $('#balasanModal').modal('hide').data('bs.modal', null);
                    $('#balasanModal').on('hidden', function () {
                        $(this).data('modal', null);
                    });
                    //window.location.href = base_url + 'pengumuman';
                    addReplies(id, response, false)
                },
                error: function (xhr, status, error) {
                    $('#balasanModal').modal('hide').data('bs.modal', null);
                    $('#balasanModal').on('hidden', function () {
                        $(this).data('modal', null);
                    });
                    showDangerToast('Error, balasan tidak terkirim');
                }
            });
        });

        $('#formrunningtext').on('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            var no = 1;
            var jsonObj = [];
            const $rows = $('#tb-text').find('tr');
            $rows.each((i, row) => {
                var id_text = no;
                const text = $(row).find('.editable').text();

                let item = {};
                item ["id_text"] = no;
                item ["text"] = text;
                jsonObj.push(item);
                no++;
            });

            var dataPost = $(this).serialize() + "&text=" + JSON.stringify(jsonObj);
            console.log(dataPost);

            $.ajax({
                url: base_url + "pengumuman/saverunningtext",
                type: "POST",
                data: dataPost,
                success: function (response) {
                    console.log('updates', response);
                    if (response.status[0]) {
                        window.location.reload();
                        //loadListText();
                        //$('#textarea-running').val('');
                    } else {
                        showDangerToast('Tidak bisa menyimpan')
                    }
                }, error: function (xhr, status, error) {
                    console.log("error", xhr.responseText);
                    showDangerToast('Error, Tidak bisa menyimpan')
                }
            });
        });

    })
</script>

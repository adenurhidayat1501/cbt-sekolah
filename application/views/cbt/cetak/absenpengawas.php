<?php
$hariMap = [
    'Sun' => 'Minggu', 'Mon' => 'Senin', 'Tue' => 'Selasa',
    'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => "Jum'at", 'Sat' => 'Sabtu'
];
$bulanMap = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$formatTanggalIndo = function ($tgl, $withDay = true) use ($hariMap, $bulanMap) {
    if (empty($tgl) || $tgl === '-') return '-';
    $ts = strtotime($tgl);
    if (!$ts) return htmlspecialchars((string) $tgl, ENT_QUOTES, 'UTF-8');
    $dayName = $hariMap[date('D', $ts)] ?? date('D', $ts);
    $d = (int) date('j', $ts);
    $m = $bulanMap[(int) date('n', $ts)] ?? date('F', $ts);
    $y = date('Y', $ts);
    return $withDay ? ($dayName . ', ' . $d . ' ' . $m . ' ' . $y) : ($d . ' ' . $m . ' ' . $y);
};

$defaultTglCetak = $formatTanggalIndo(date('Y-m-d'), false);
$satuanLabel = (isset($setting->satuan_pendidikan) && $setting->satuan_pendidikan == '2') ? 'Madrasah' : 'Sekolah';
$kepsekNama = !empty($setting->kepsek) ? $setting->kepsek : '........................................';
$kepsekNip = !empty($setting->nip) ? $setting->nip : '-';
$showNip = ($setting_rapor == null || !isset($setting_rapor->nip_kepsek) || $setting_rapor->nip_kepsek == '1') ? $kepsekNip : '-';
$kecamatanTtd = !empty($setting->kecamatan) ? $setting->kecamatan : 'Cipatujah';
$hasTtdImg = !empty($setting->tanda_tangan);
$namaJenisUjian = $jenis_ujian ? strtoupper(($jenis_ujian->nama_jenis ?? '') . (!empty($jenis_ujian->kode_jenis) ? ' (' . $jenis_ujian->kode_jenis . ')' : '')) : '';
?>
<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><?= $judul ?></h1>
                </div>
                <div class="col-6">
                    <a href="<?= base_url('cbtcetak') ?>" type="button" class="btn btn-sm btn-danger float-right">
                        <i class="fas fa-arrow-circle-left"></i><span class="d-none d-sm-inline-block ml-1">Kembali</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card my-shadow mb-4">
                <div class="card-header">
                    <h3 class="card-title"><b><?= $subjudul ?></b></h3>
                    <div class="card-tools">
                        <div class="btn-group">
                            <button type="button" class="btn btn-sm btn-success" data-toggle="tooltip" title="Print / PDF" onclick="printAbsen()">
                                <i class="fas fa-print"></i><span class="d-none d-sm-inline-block ml-1"> Print / PDF</span>
                            </button>
                            <button type="button" class="btn btn-sm btn-default" data-toggle="tooltip" title="Export Word" onclick="exportWord()">
                                <i class="fa fa-file-word"></i><span class="d-none d-sm-inline-block ml-1"> Word</span>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-md-3 col-6">
                            <div class="form-group">
                                <label for="jenis">Jenis Ujian</label>
                                <?= form_dropdown('jenis', $jenis, $jenis_selected, 'id="jenis" class="form-control"') ?>
                            </div>
                        </div>
                        <div class="col-md-2 col-6">
                            <div class="form-group">
                                <label for="ruang">Ruang</label>
                                <?= form_dropdown('ruang', $ruang_opts, $ruang_selected, 'id="ruang" class="form-control"') ?>
                            </div>
                        </div>
                        <div class="col-md-2 col-6">
                            <div class="form-group">
                                <label for="group">Pengelompokan</label>
                                <?= form_dropdown('group', $group_opts, $group_selected, 'id="group" class="form-control"') ?>
                            </div>
                        </div>
                        <div class="col-md-2 col-6">
                            <div class="form-group">
                                <label for="filter">Filter Tanggal</label>
                                <?= form_dropdown('filter', $filter, $filter_selected, 'id="filter" class="form-control"') ?>
                            </div>
                        </div>
                        <div class="col-md-2 col-6">
                            <div class="form-group">
                                <label for="tempat-ttd">Tempat TTD (Kecamatan)</label>
                                <input type="text" id="tempat-ttd" class="form-control" value="<?= htmlspecialchars($kecamatanTtd, ENT_QUOTES, 'UTF-8') ?>" placeholder="Cipatujah">
                            </div>
                        </div>
                        <div class="col-md-2 col-6">
                            <div class="form-group">
                                <label for="tgl-ttd">Tanggal TTD Kepala</label>
                                <input type="text" id="tgl-ttd" class="form-control" value="<?= htmlspecialchars($defaultTglCetak, ENT_QUOTES, 'UTF-8') ?>" placeholder="Misal: 30 November 2026">
                            </div>
                        </div>
                        <div class="col-md-3 col-12 d-flex align-items-center mb-3">
                            <div class="custom-control custom-switch mt-2">
                                <input type="checkbox" class="custom-control-input" id="toggle-ttd-img" <?= $hasTtdImg ? 'checked' : 'disabled' ?>>
                                <label class="custom-control-label" for="toggle-ttd-img">
                                    Gambar TTD Kepala <?= $hasTtdImg ? '' : '<small class="text-muted">(belum diunggah)</small>' ?>
                                </label>
                            </div>
                        </div>
                        <?php $dnone = $filter_selected == '0' ? 'd-none' : ''; ?>
                        <div class="col-md-3 col-6 <?= $dnone ?>" id="tgl-dari">
                            <div class="form-group">
                                <label for="dari">Dari Tanggal</label>
                                <input type="text" id="dari" name="dari" value="<?= htmlspecialchars((string) ($dari_selected ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="tgl form-control" autocomplete="off"/>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 <?= $dnone ?>" id="tgl-sampai">
                            <div class="form-group">
                                <label for="sampai">Sampai Tanggal</label>
                                <input type="text" id="sampai" name="sampai" value="<?= htmlspecialchars((string) ($sampai_selected ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="tgl form-control" autocomplete="off"/>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-center bg-gray-light">
                        <div id="print-preview" class="w-100" style="max-width: 220mm;">
                            <?php if (!empty($absen_groups)): ?>
                                <?php
                                $groupKeys = array_keys($absen_groups);
                                $totalGroups = count($groupKeys);
                                foreach ($groupKeys as $gIdx => $gKey):
                                    $items = $absen_groups[$gKey];
                                    $subHeading = '';
                                    if ($group_selected === 'tanggal') {
                                        $subHeading = 'Hari / Tanggal: <b>' . $formatTanggalIndo($gKey, true) . '</b>';
                                    } elseif ($group_selected === 'ruang') {
                                        $subHeading = 'Ruang Ujian: <b>' . htmlspecialchars((string) $gKey, ENT_QUOTES, 'UTF-8') . '</b>';
                                    } else {
                                        $subHeading = 'Daftar Seluruh Jadwal &amp; Pengawas Ujian';
                                    }
                                ?>
                                <div style="background: white; width: 210mm; min-height: 296mm; padding: 12mm 14mm; margin: 12px auto; box-sizing: border-box;" class="border my-shadow">
                                    <table style="width: 100%; border: 0;">
                                        <tr>
                                            <td style="width: 14%; text-align: left; vertical-align: middle;">
                                                <?php if (!empty($setting->logo_kiri)): ?>
                                                    <img alt="logo kiri" width="75" height="75"
                                                         src="<?= base_url() . $setting->logo_kiri ?>"
                                                         style="width:75px; height:75px; object-fit: contain;">
                                                <?php endif; ?>
                                            </td>
                                            <td style="width: 72%; text-align: center; font-family: 'Times New Roman', serif;">
                                                <?php if (!empty($kop->header_1)): ?>
                                                    <div style="line-height: 1.15; font-size: 12pt;"><?= htmlspecialchars($kop->header_1, ENT_QUOTES, 'UTF-8') ?></div>
                                                <?php endif; ?>
                                                <div style="line-height: 1.15; font-size: 14pt; font-weight: bold;">
                                                    <?= htmlspecialchars(!empty($setting->sekolah) ? strtoupper($setting->sekolah) : ($kop->header_2 ?? 'DAFTAR HADIR PENGAWAS UJIAN'), ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                                <div style="line-height: 1.2; font-size: 13pt; font-weight: bold; margin-top: 2px;">
                                                    DAFTAR HADIR PENGAWAS UJIAN
                                                </div>
                                                <?php if (!empty($namaJenisUjian)): ?>
                                                    <div style="line-height: 1.2; font-size: 11.5pt;"><?= htmlspecialchars($namaJenisUjian, ENT_QUOTES, 'UTF-8') ?></div>
                                                <?php endif; ?>
                                                <div style="line-height: 1.2; font-size: 10.5pt;">
                                                    Tahun Pelajaran <?= htmlspecialchars($tp_active->tahun ?? '', ENT_QUOTES, 'UTF-8') ?> &bull; Semester <?= htmlspecialchars($smt_active->nama_smt ?? '', ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            </td>
                                            <td style="width: 14%; text-align: right; vertical-align: middle;">
                                                <?php if (!empty($setting->logo_kanan)): ?>
                                                    <img alt="logo kanan" width="75" height="75"
                                                         src="<?= base_url() . $setting->logo_kanan ?>"
                                                         style="width:75px; height:75px; object-fit: contain;">
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    </table>
                                    <hr style="border: 1.5px solid #000; margin: 6px 0 10px 0;">

                                    <div style="font-family: 'Times New Roman', serif; font-size: 11pt; margin-bottom: 8px; display: flex; justify-content: space-between;">
                                        <div><?= $subHeading ?></div>
                                        <?php if ($ruang_selected !== 'all' && $group_selected !== 'ruang' && !empty($ruang_opts[$ruang_selected])): ?>
                                            <div>Ruang: <b><?= htmlspecialchars((string) $ruang_opts[$ruang_selected], ENT_QUOTES, 'UTF-8') ?></b></div>
                                        <?php endif; ?>
                                    </div>

                                    <table style="width: 100%; border-collapse: collapse; font-family: 'Times New Roman', serif; font-size: 10.5pt;">
                                        <thead>
                                        <tr style="background-color: #f2f2f2;">
                                            <th style="border: 1px solid #000; padding: 6px 4px; width: 32px; text-align: center;">No.</th>
                                            <?php if ($group_selected !== 'tanggal'): ?>
                                                <th style="border: 1px solid #000; padding: 6px 6px; width: 110px; text-align: center;">Hari / Tanggal</th>
                                            <?php endif; ?>
                                            <th style="border: 1px solid #000; padding: 6px 6px; width: 95px; text-align: center;">Sesi / Waktu</th>
                                            <?php if ($group_selected !== 'ruang'): ?>
                                                <th style="border: 1px solid #000; padding: 6px 6px; width: 78px; text-align: center;">Ruang</th>
                                            <?php endif; ?>
                                            <th style="border: 1px solid #000; padding: 6px 6px; text-align: center;">Mata Pelajaran</th>
                                            <th style="border: 1px solid #000; padding: 6px 8px; width: 220px; text-align: center;">Nama Pengawas &amp; Pengganti</th>
                                            <th style="border: 1px solid #000; padding: 6px 6px; width: 120px; text-align: center;">Tanda Tangan</th>
                                            <th style="border: 1px solid #000; padding: 6px 4px; width: 52px; text-align: center;">Ket.</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php
                                        $no = 1;
                                        foreach ($items as $row):
                                            $waktuInfo = !empty($row->waktu_sesi) ? $row->waktu_sesi : ((int) $row->jam_ke > 0 ? 'Jam ke-' . $row->jam_ke : '-');
                                        ?>
                                            <tr style="page-break-inside: avoid;">
                                                <td style="border: 1px solid #000; padding: 6px 4px; text-align: center; vertical-align: middle;"><?= $no ?></td>
                                                <?php if ($group_selected !== 'tanggal'): ?>
                                                    <td style="border: 1px solid #000; padding: 6px 6px; text-align: center; vertical-align: middle;">
                                                        <?= $formatTanggalIndo($row->tanggal, true) ?>
                                                    </td>
                                                <?php endif; ?>
                                                <td style="border: 1px solid #000; padding: 6px 6px; text-align: center; vertical-align: middle;">
                                                    <div><b><?= htmlspecialchars($row->sesi, ENT_QUOTES, 'UTF-8') ?></b></div>
                                                    <div style="font-size: 9pt;"><?= htmlspecialchars($waktuInfo, ENT_QUOTES, 'UTF-8') ?></div>
                                                </td>
                                                <?php if ($group_selected !== 'ruang'): ?>
                                                    <td style="border: 1px solid #000; padding: 6px 6px; text-align: center; vertical-align: middle;">
                                                        <?= htmlspecialchars($row->ruang, ENT_QUOTES, 'UTF-8') ?>
                                                    </td>
                                                <?php endif; ?>
                                                <td style="border: 1px solid #000; padding: 6px 8px; vertical-align: middle;">
                                                    <?= htmlspecialchars($row->mapel, ENT_QUOTES, 'UTF-8') ?>
                                                </td>
                                                <td style="border: 1px solid #000; padding: 7px 8px; vertical-align: top;">
                                                    <div style="font-weight: bold; line-height: 1.25;">
                                                        <?= htmlspecialchars($row->nama_guru, ENT_QUOTES, 'UTF-8') ?>
                                                    </div>
                                                    <?php if (!empty($row->nip)): ?>
                                                        <div style="font-size: 8.5pt; color: #333; margin-bottom: 4px;">NIP: <?= htmlspecialchars($row->nip, ENT_QUOTES, 'UTF-8') ?></div>
                                                    <?php endif; ?>
                                                    <div style="margin-top: 6px; font-size: 9.5pt; color: #111; white-space: nowrap;">
                                                        Pengganti : .....................................................
                                                    </div>
                                                </td>
                                                <td style="border: 1px solid #000; padding: 8px 6px; height: 54px; vertical-align: <?= ($no % 2 === 1) ? 'top' : 'bottom' ?>; text-align: <?= ($no % 2 === 1) ? 'left' : 'right' ?>; font-size: 9.5pt;">
                                                    <?= $no ?>. ....................
                                                </td>
                                                <td style="border: 1px solid #000; padding: 6px 4px; text-align: center; vertical-align: middle;">&nbsp;</td>
                                            </tr>
                                        <?php
                                            $no++;
                                        endforeach;
                                        ?>
                                        </tbody>
                                    </table>

                                    <div style="margin-top: 18px; page-break-inside: avoid; font-family: 'Times New Roman', serif; font-size: 10.5pt;">
                                        <table style="width: 100%; border: none;">
                                            <tr>
                                                <td style="width: 58%; vertical-align: top; font-size: 9.5pt;">
                                                    <div><i>Catatan:</i></div>
                                                    <div>- Kolom <b>Pengganti</b> diisi apabila pengawas utama berhalangan hadir.</div>
                                                    <div>- Kolom <b>Ket.</b> dapat diisi H (Hadir) / I (Izin) / G (Diganti).</div>
                                                </td>
                                                <td style="width: 42%; text-align: left; vertical-align: top; padding-left: 15px;">
                                                    <div><span class="ttd-tempat-val"><?= htmlspecialchars($kecamatanTtd, ENT_QUOTES, 'UTF-8') ?></span>, <span class="ttd-tgl-val"><?= htmlspecialchars($defaultTglCetak, ENT_QUOTES, 'UTF-8') ?></span></div>
                                                    <div>Mengetahui,</div>
                                                    <div>Kepala <?= $satuanLabel ?></div>
                                                    <div style="height: 62px; display: flex; align-items: center;">
                                                        <?php if ($hasTtdImg): ?>
                                                            <img class="ttd-img-kepala" src="<?= base_url() . $setting->tanda_tangan ?>" alt="TTD Kepala" style="max-height: 60px; max-width: 150px; object-fit: contain; display: inline-block;">
                                                        <?php endif; ?>
                                                    </div>
                                                    <div><b><u><?= htmlspecialchars($kepsekNama, ENT_QUOTES, 'UTF-8') ?></u></b></div>
                                                    <div>NIP. <?= htmlspecialchars($showNip, ENT_QUOTES, 'UTF-8') ?></div>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                                <?php if ($gIdx < $totalGroups - 1): ?>
                                    <div style="page-break-after: always;"></div>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="alert alert-warning m-4 text-center">
                                    Belum ada data jadwal &amp; pengawas pada filter yang dipilih. Pastikan pengawas sudah diatur di menu <b>Atur Pengawas</b>.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="overlay d-none" id="loading">
                    <div class="spinner-grow"></div>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="<?= base_url() ?>/assets/app/js/print-area.js"></script>
<script type="text/javascript" src="<?= base_url() ?>/assets/app/js/html-docx.js"></script>
<script src="<?= base_url() ?>/assets/app/js/convert-area.js"></script>
<script type="text/javascript" src="<?= base_url() ?>/assets/app/js/FileSaver.min.js"></script>
<script>
    var docTitle = <?= json_encode($judul . ($jenis_selected && isset($jenis[$jenis_selected]) ? ' ' . $jenis[$jenis_selected] : '')) ?>;

    function applyFilterRedirect() {
        var jenis = $('#jenis').val() || '';
        var filter = $('#filter').val() || '0';
        var dari = $('#dari').val() || '';
        var sampai = $('#sampai').val() || '';
        var ruang = $('#ruang').val() || 'all';
        var group = $('#group').val() || 'tanggal';

        if (filter === '1' && (dari === '' || sampai === '')) {
            return;
        }
        $('#loading').removeClass('d-none');
        var url = base_url + 'cbtcetak/absenpengawas'
            + '?jenis=' + encodeURIComponent(jenis)
            + '&filter=' + encodeURIComponent(filter)
            + '&dari=' + encodeURIComponent(dari)
            + '&sampai=' + encodeURIComponent(sampai)
            + '&ruang=' + encodeURIComponent(ruang)
            + '&group=' + encodeURIComponent(group);
        window.location.href = url;
    }

    function printAbsen() {
        var title = document.title;
        document.title = docTitle;
        $('#print-preview').print(docTitle);
        document.title = title;
    }

    function exportWord() {
        var showImg = $('#toggle-ttd-img').is(':checked');
        var $imgs = $('.ttd-img-kepala');
        var placeholders = [];
        if (!showImg && $imgs.length > 0) {
            $imgs.each(function (idx, el) {
                var $ph = $('<span class="ttd-img-ph"></span>');
                $(el).before($ph).detach();
                placeholders.push({el: el, ph: $ph});
            });
        }

        var contentDocument = $('#print-preview').convertToHtmlFile(docTitle, '');

        if (placeholders.length > 0) {
            for (var i = 0; i < placeholders.length; i++) {
                placeholders[i].ph.replaceWith(placeholders[i].el);
            }
        }

        var content = '<!DOCTYPE html>' + contentDocument.documentElement.outerHTML;
        var converted = htmlDocx.asBlob(content, {
            size: 'A4',
            margins: {top: 700, bottom: 700, left: 900, right: 900}
        });
        saveAs(converted, docTitle + '.docx');
    }

    $(document).ready(function () {
        ajaxcsrf();
        $('#jenis, #ruang').select2({theme: 'bootstrap4'});

        $('.tgl').datetimepicker({
            icons: {
                next: 'fa fa-angle-right',
                previous: 'fa fa-angle-left'
            },
            timepicker: false,
            scrollInput: false,
            scrollMonth: false,
            format: 'Y-m-d',
            formatDate: 'Y-m-d'
        });

        $('#tempat-ttd').on('input keyup change', function () {
            $('.ttd-tempat-val').text($(this).val());
        });

        $('#tgl-ttd').on('input keyup change', function () {
            $('.ttd-tgl-val').text($(this).val());
        });

        $('#toggle-ttd-img').on('change', function () {
            var show = $(this).is(':checked');
            $('.ttd-img-kepala').css('display', show ? 'inline-block' : 'none');
        });

        $('#filter').on('change', function () {
            if ($(this).val() === '1') {
                $('#tgl-dari, #tgl-sampai').removeClass('d-none');
            } else {
                $('#tgl-dari, #tgl-sampai').addClass('d-none');
                applyFilterRedirect();
            }
        });

        $('#jenis, #ruang, #group').on('change', function () {
            applyFilterRedirect();
        });

        $('#dari, #sampai').on('change', function () {
            if ($('#filter').val() === '1') {
                applyFilterRedirect();
            }
        });
    });
</script>

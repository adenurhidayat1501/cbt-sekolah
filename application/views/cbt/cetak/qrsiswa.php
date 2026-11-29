<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-6">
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
            <div class="card my-shadow">
                <div class="card-header">
                    <div class="card-title">
                        <h6><?= $subjudul ?></h6>
                    </div>
                    <div id="selector" class="card-tools btn-group">
                        <button type="button" class="btn active btn-primary" data-mode="kelas">By Kelas</button>
                        <button type="button" class="btn btn-outline-primary" data-mode="ruang">By Ruang</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row align-items-end">
                        <div class="col-md-4 col-sm-6 mb-3" id="by-kelas">
                            <label for="kelas">Pilih Kelas</label>
                            <?php echo form_dropdown('kelas', $kelas, null, 'id="kelas" class="form-control"'); ?>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3 d-none" id="by-ruang">
                            <label for="ruang">Pilih Ruang</label>
                            <?php echo form_dropdown('ruang', $ruang, null, 'id="ruang" class="form-control"'); ?>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3 d-none" id="by-sesi">
                            <label for="sesi">Sesi</label>
                            <?php echo form_dropdown('sesi', $sesi, null, 'id="sesi" class="form-control"'); ?>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <label for="qr-size">Ukuran QR</label>
                            <select id="qr-size" class="form-control">
                                <option value="6" selected>Besar (6 siswa / halaman — 4,8 cm)</option>
                                <option value="4">Ekstra Besar (4 siswa / halaman — 6,4 cm)</option>
                            </select>
                        </div>
                        <div class="col-md-2 col-sm-6 mb-3">
                            <button class="btn bg-success text-white w-100" id="btn-print" type="button">
                                <i class="fa fa-print"></i><span class="ml-1">Cetak</span>
                            </button>
                        </div>
                    </div>
                    <div class="alert alert-info py-2 mb-3">
                        <i class="fas fa-info-circle mr-1"></i>
                        QR Code dicetak berukuran besar agar mudah dipindai kamera HP/Exambro, dikelompokkan per kelas atau per ruang (tidak per mata pelajaran).
                    </div>
                    <div class="d-flex justify-content-center bg-gray-light" style="min-height: 297mm">
                        <div id="print-preview" class="m-3">
                            <div class="text-center text-muted p-5">Silakan pilih Kelas atau Ruang untuk menampilkan QR Code siswa.</div>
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

<script src="<?= base_url() ?>/assets/plugins/qrcode/qrcode.min.js"></script>
<script src="<?= base_url() ?>/assets/app/js/print-area.js"></script>
<script>
    var schoolName = <?= json_encode($setting->sekolah ?? '') ?>;
    var tpTahun = <?= json_encode($tp_active->tahun ?? '') ?>;
    var smtNama = <?= json_encode($smt_active->nama_smt ?? '') ?>;
    var printMode = 'kelas';
    var cachedSiswa = [];

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function generateQrDataUri(qrText, size) {
        var tempDiv = document.createElement("div");
        new QRCode(tempDiv, {
            text: qrText,
            width: size,
            height: size,
            colorDark: "#000000",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.M
        });
        var canvas = tempDiv.querySelector("canvas");
        if (canvas) {
            return canvas.toDataURL("image/png");
        }
        var img = tempDiv.querySelector("img");
        return (img && img.src) ? img.src : "";
    }

    function renderQrCard(item, qrPx, isFourPerPage) {
        var qrPayload = "CBTQR:" + btoa(unescape(encodeURIComponent(JSON.stringify({
            u: item.username,
            p: item.password,
            nisn: item.nisn,
            id: item.id_siswa
        }))));
        var qrImgUri = generateQrDataUri(qrPayload, qrPx);
        var ruangLbl = item.kode_ruang || item.nama_ruang || '-';
        var sesiLbl = item.kode_sesi || item.nama_sesi || '-';
        var cardHeight = isFourPerPage ? '122mm' : '82mm';
        var nameSize = isFourPerPage ? '12pt' : '10.5pt';
        var metaSize = isFourPerPage ? '9.5pt' : '8.5pt';

        return '<div style="border: 1.5px solid #222; border-radius: 6px; padding: 8px 10px; height: ' + cardHeight + '; display: flex; flex-direction: column; justify-content: space-between; text-align: center; background: #fff; box-sizing: border-box;">' +
            '<div style="border-bottom: 1px dashed #999; padding-bottom: 4px; font-family: \'Times New Roman\', serif;">' +
            '<div style="font-size: 8.5pt; color: #333; font-weight: bold;">' + escapeHtml(schoolName) + '</div>' +
            '<div style="font-size: ' + metaSize + '; font-weight: bold; color: #000;">NO. PESERTA: ' + escapeHtml(item.nomor_peserta || '-') + '</div>' +
            '</div>' +
            '<div style="display: flex; justify-content: center; align-items: center; padding: 4px 0;">' +
            '<div style="display: inline-block; padding: 6px; background: #fff; border: 1px solid #bbb; border-radius: 4px;">' +
            '<img src="' + qrImgUri + '" style="width: ' + qrPx + 'px; height: ' + qrPx + 'px; display: block;" alt="QR Login">' +
            '</div>' +
            '</div>' +
            '<div style="border-top: 1px dashed #999; padding-top: 4px; font-family: \'Times New Roman\', serif; line-height: 1.25;">' +
            '<div style="font-size: ' + nameSize + '; font-weight: bold; color: #000; text-transform: uppercase;">' + escapeHtml(item.nama) + '</div>' +
            '<div style="font-size: ' + metaSize + '; color: #222;">Kelas: <b>' + escapeHtml(item.nama_kelas || item.kode_kelas || '-') + '</b> &bull; Ruang: <b>' + escapeHtml(ruangLbl) + '</b> / Sesi: <b>' + escapeHtml(sesiLbl) + '</b></div>' +
            '<div style="font-size: 8pt; color: #555;">NIS/NISN: ' + escapeHtml(item.nis || '-') + ' / ' + escapeHtml(item.nisn || '-') + ' &bull; User: ' + escapeHtml(item.username || '-') + '</div>' +
            '</div>' +
            '</div>';
    }

    function buildGroupHeading(groupTitle, totalCount) {
        return '<div style="text-align: center; border-bottom: 2px solid #000; padding-bottom: 4px; margin-bottom: 8px; font-family: \'Times New Roman\', serif;">' +
            '<div style="font-size: 12pt; font-weight: bold; text-transform: uppercase;">QR CODE LOGIN PESERTA UJIAN — ' + escapeHtml(groupTitle) + '</div>' +
            '<div style="font-size: 9.5pt;">' + escapeHtml(schoolName) + ' &bull; TP ' + escapeHtml(tpTahun) + ' Semester ' + escapeHtml(smtNama) + ' (' + totalCount + ' Siswa)</div>' +
            '</div>';
    }

    function createQrPrintPreview(siswaList) {
        cachedSiswa = Array.isArray(siswaList) ? siswaList : [];
        if (cachedSiswa.length === 0) {
            $('#print-preview').html('<div class="alert alert-warning m-4">Tidak ada data siswa ditemukan pada filter ini.</div>');
            return;
        }

        var perPage = parseInt($('#qr-size').val(), 10) === 4 ? 4 : 6;
        var isFourPerPage = perPage === 4;
        var qrPx = isFourPerPage ? 245 : 178;

        // Kelompokkan agar tiap kelas atau tiap ruang+sesi mulai di halaman bersih
        var groups = {};
        for (var i = 0; i < cachedSiswa.length; i++) {
            var it = cachedSiswa[i];
            var key = printMode === 'ruang'
                ? ('Ruang ' + (it.nama_ruang || it.kode_ruang || '-') + ' / ' + (it.nama_sesi || it.kode_sesi || 'Semua Sesi'))
                : ('Kelas ' + (it.nama_kelas || it.kode_kelas || '-'));
            if (!groups[key]) groups[key] = [];
            groups[key].push(it);
        }

        var groupKeys = Object.keys(groups);
        var html = '';
        for (var g = 0; g < groupKeys.length; g++) {
            var gName = groupKeys[g];
            var gItems = groups[gName];
            var totalPages = Math.ceil(gItems.length / perPage);

            for (var p = 0; p < totalPages; p++) {
                var start = p * perPage;
                var end = Math.min(start + perPage, gItems.length);
                var isLastOverall = (g === groupKeys.length - 1) && (p === totalPages - 1);

                html += '<div class="border my-shadow mb-3 bg-white" style="width: 210mm; min-height: 296mm; padding: 8mm 10mm; box-sizing: border-box;">';
                html += buildGroupHeading(gName + (totalPages > 1 ? ' (Hal. ' + (p + 1) + '/' + totalPages + ')' : ''), gItems.length);
                html += '<table style="width: 100%; border-collapse: separate; border-spacing: 6px;">';
                for (var idx = start; idx < end; idx += 2) {
                    html += '<tr>';
                    html += '<td style="width: 50%; vertical-align: top;">' + renderQrCard(gItems[idx], qrPx, isFourPerPage) + '</td>';
                    if (idx + 1 < end) {
                        html += '<td style="width: 50%; vertical-align: top;">' + renderQrCard(gItems[idx + 1], qrPx, isFourPerPage) + '</td>';
                    } else {
                        html += '<td style="width: 50%;"></td>';
                    }
                    html += '</tr>';
                }
                html += '</table>';
                html += '</div>';
                if (!isLastOverall) {
                    html += '<div style="page-break-after: always;"></div>';
                }
            }
        }

        $('#print-preview').html(html);
    }

    function loadQrSiswa() {
        var params = {mode: printMode};
        if (printMode === 'kelas') {
            var kls = $('#kelas').val();
            if (!kls) return;
            params.kelas = kls;
        } else {
            var rng = $('#ruang').val();
            if (!rng) return;
            params.ruang = rng;
            params.sesi = $('#sesi').val() || 'all';
        }

        $('#loading').removeClass('d-none');
        $.ajax({
            type: "GET",
            url: base_url + "cbtcetak/getqrsiswa",
            data: params,
            success: function (res) {
                $('#loading').addClass('d-none');
                createQrPrintPreview(res && res.siswa ? res.siswa : []);
            },
            error: function (xhr) {
                $('#loading').addClass('d-none');
                $('#print-preview').html('<div class="alert alert-danger m-4">Gagal memuat data siswa (' + xhr.status + ').</div>');
            }
        });
    }

    $(document).ready(function () {
        ajaxcsrf();

        $("#kelas").prepend("<option value='all'>Semua Kelas</option>");
        $("#kelas").prepend("<option value='' selected='selected' disabled>-- Pilih Kelas --</option>");
        $("#ruang").prepend("<option value='all'>Semua Ruang</option>");
        $("#ruang").prepend("<option value='' selected='selected' disabled>-- Pilih Ruang --</option>");
        $("#sesi").prepend("<option value='all' selected='selected'>Semua Sesi</option>");

        $("#kelas").select2({theme: 'bootstrap4'});

        $('#selector button').click(function () {
            var mode = $(this).data('mode');
            if (mode === printMode) return;
            printMode = mode;

            $(this).addClass('active btn-primary').removeClass('btn-outline-primary')
                .siblings().addClass('btn-outline-primary').removeClass('active btn-primary');

            if (mode === 'ruang') {
                $('#by-kelas').addClass('d-none');
                $('#by-ruang, #by-sesi').removeClass('d-none');
                if ($('#ruang').val()) {
                    loadQrSiswa();
                } else {
                    cachedSiswa = [];
                    $('#print-preview').html('<div class="text-center text-muted p-5">Silakan pilih Ruang untuk menampilkan QR Code siswa.</div>');
                }
            } else {
                $('#by-ruang, #by-sesi').addClass('d-none');
                $('#by-kelas').removeClass('d-none');
                if ($('#kelas').val()) {
                    loadQrSiswa();
                } else {
                    cachedSiswa = [];
                    $('#print-preview').html('<div class="text-center text-muted p-5">Silakan pilih Kelas untuk menampilkan QR Code siswa.</div>');
                }
            }
        });

        $('#kelas, #ruang, #sesi').on('change', function () {
            loadQrSiswa();
        });

        $('#qr-size').on('change', function () {
            if (cachedSiswa.length > 0) {
                createQrPrintPreview(cachedSiswa);
            }
        });

        $('#btn-print').on('click', function () {
            if (cachedSiswa.length === 0) {
                Swal.fire({
                    title: "Perhatian",
                    text: "Pilih Kelas atau Ruang yang memiliki siswa terlebih dahulu.",
                    icon: "warning"
                });
                return;
            }
            var title = document.title;
            document.title = 'QR Code Login Siswa';
            $('#print-preview').print('QR Code Login Siswa');
            document.title = title;
        });
    });
</script>

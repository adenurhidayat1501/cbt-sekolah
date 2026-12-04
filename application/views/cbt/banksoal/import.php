<div class="content-wrapper bg-white">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-9">
                    <h1><?= $subjudul ?></h1>
                </div>
                <div class="col-3">
                    <button onclick="window.history.back();" type="button" class="btn btn-sm btn-danger float-right">
                        <i class="fas fa-arrow-circle-left"></i><span
                                class="d-none d-sm-inline-block ml-1">Kembali</span>
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="col-lg-12 p-0">
                <div class="alert alert-danger shadow align-content-center" role="alert">
                    <strong>Catatan!</strong> untuk import data dari file excel/word, silahkan download templatenya
                    terlebih dahulu. Rumus matematika dari <b>Insert &rarr; Equation</b> di Microsoft Word (<code>.docx</code>) kini otomatis dikonversi dan dipertahankan.
                </div>
            </div>

            <div class="card my-shadow mb-4">
                <div class="card-header">
                    <h6 class="card-title"><b>Upload Soal <?= $bank->nama_mapel . " kelas " . $bank->bank_level ?></b>
                    </h6>
                    <input type="hidden" name="bank_id" id="formInput" class="form-control">
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <a href="<?= base_url('uploads/import/format/format_soal_akm.docx') ?>"
                               class="btn-success btn mb-1 w-100"
                               download="Template Soal <?= $bank->nama_mapel ?> <?= $bank->bank_kode ?>">
                                <i class="fas fa-download"></i><span class="ml-2">Download Template</span>
                            </a>
                        </div>
                        <div class="col-md-8 mb-3">
                            <div class="row">
                                <div class="col-8">
                                    <?= form_open_multipart('', array('id' => 'formPreviewWord')); ?>
                                    <div class="custom-file">
                                        <input type="file" name="upload_file" class="custom-file-input input-sm"
                                               id="upload-word" accept=".doc, .docx">
                                        <label class="custom-file-label" for="upload-word">Upload Soal</label>
                                    </div>
                                    <?= form_close(); ?>
                                </div>
                                <div class="col-4">
                                    <button type="button" class="btn btn-primary w-100" onclick="getData()">
                                        <i class="fas fa-cloud-upload-alt mr-2"></i>Upload
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="file-preview" class="table-responsive"
                         data-id="<?= $this->security->get_csrf_hash() ?>"
                         data-name="<?= $this->security->get_csrf_token_name() ?>">
                        <div class="alert alert-default-info align-content-center" role="alert">
                            Sebelum upload, pastikan anda telah mengisi format yang telah disediakan.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<?= form_open('create', array('id' => 'grouping')) ?>
<div id="input-soal-word" class="d-none"></div>
<?= form_close() ?>

<script type="text/javascript"
        src="<?= base_url() ?>/assets/plugins/jquery-table2json/src/tabletojson-cell.js"></script>
<script type="text/javascript" src="<?= base_url() ?>/assets/plugins/jquery-table2json/src/tabletojson-row.js"></script>
<script type="text/javascript" src="<?= base_url() ?>/assets/plugins/jquery-table2json/src/tabletojson.js"></script>
<script src="<?= base_url() ?>/assets/plugins/jszip/jszip.min.js"></script>
<script src="<?= base_url() ?>/assets/app/js/docx-omml-mathml.js"></script>
<script src="<?= base_url() ?>/assets/app/js/mammoth.browser.min.js"></script>
<script>
    var bank_id = '<?= $bank->id_bank ?>';
    const jenjang = '<?= $setting->jenjang ?>';
    $(function () {
        bsCustomFileInput.init();
    });

    var pg;
    var essai;
    var filename = '';
    $(document).ready(function () {
        ajaxcsrf();

        $('#upload-word').on('change', function (e) {
            var form = new FormData($("#formPreviewWord")[0]);
            filename = $("#formPreviewWord").text();
            //preview(base_url + 'cbtbanksoal/previewword/'+bank_id, form, filename);
            parseWordDocxFile(e.target.files, '#file-preview');
        });
    });

    function parseWordDocxFile(inputElement, showDiv) {
        var files = inputElement || [];
        if (!files.length) return;

        swal.fire({
            title: "Mempersiapkan upload",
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

        var file = files[0];
        filename = file.name || 'upload.docx';
        var reader = new FileReader();

        var options = {
            styleMap: ["u => u", "strike => del"]
        };
        reader.onerror = function () {
            swal.fire({
                title: "Error",
                text: "Gagal membaca file dokumen Word.",
                icon: "error"
            });
        };
        reader.onloadend = async function (event) {
            var arrayBuffer = reader.result;
            var prep = {arrayBuffer: arrayBuffer, mathMap: {}, count: 0};
            if (window.DocxOmmlMathML && typeof window.DocxOmmlMathML.preprocessDocxArrayBuffer === 'function') {
                try {
                    prep = await window.DocxOmmlMathML.preprocessDocxArrayBuffer(arrayBuffer);
                } catch (e) {
                    console.warn('Preprocess Word Equation dilewati:', e);
                    prep = {arrayBuffer: arrayBuffer, mathMap: {}, count: 0};
                }
            }

            mammoth.convertToHtml({arrayBuffer: prep.arrayBuffer}, options).then(function (resultObject) {
                var htmlVal = resultObject.value;
                if (prep.count > 0 && window.DocxOmmlMathML) {
                    htmlVal = window.DocxOmmlMathML.restoreMathHtml(htmlVal, prep.mathMap);
                }
                $(showDiv).html(htmlVal);
                setTimeout(function () {
                    $('#file-preview').children().not("table").remove();
                    $('#file-preview').children('table').each(function () {
                        $(this).addClass('table table-bordered w-100 table-soal');

                        const $trs = $(this).find('tr');
                        $trs.splice(0, 1); // header rows

                        var indexTr = 0;
                        let hide = false;
                        $trs.each(function (index, tr) {
                            var cekTbl = $(tr).parent().closest('td');
                            if (cekTbl.length === 0) {
                                $(this).addClass('tr-soal');
                                var $tds = $(this).find('td');
                                $tds.each(function () {
                                    var tdlength = $(this).closest('tr').hasClass('tr-soal');
                                    if (tdlength) $(this).addClass('td-soal');
                                    $(this).find('table').addClass('table table-bordered table-inner');
                                });

                                var rows = $(this).find("td:eq(0)").attr('rowspan');
                                var soal = $(this).find("td:eq(1)").text().trim();
                                var jenis = $(this).find("td:eq(2)").text().trim();
                                if (rows != null) {
                                    const imgSoal = $(this).find("td:eq(1)").find('img, math').length;
                                    indexTr = 1;
                                    if (jenis === '1' || jenis === '2') {
                                        const noSoal = soal === '' && imgSoal === 0;
                                        var jawaban = $(this).find("td:eq(4)").text().trim();
                                        hide = jawaban === '' && noSoal;
                                        if (hide) {
                                            $(this).remove();
                                        }
                                    } else if (jenis === '3') {
                                        const imgBaris = $(this).find("td:eq(4)").find('img, math').length;
                                        const imgkolom = $(this).find("td:eq(6)").find('img, math').length;

                                        var baris = $(this).find("td:eq(4)").text().trim();
                                        var kolom = $(this).find("td:eq(6)").text().trim();

                                        const noSoal = soal === '' && imgSoal === 0;
                                        const noBaris = baris === '' && imgBaris === 0;
                                        const noKolom = kolom === '' && imgkolom === 0;

                                        hide = noBaris && noKolom && noSoal;
                                        if (hide) {
                                            $(this).remove();
                                        }
                                    }
                                } else {
                                    indexTr += 1;
                                    if (jenis === '4' || jenis === '5') {
                                        const imgSoal = $(this).find("td:eq(1)").find('img, math').length;
                                        var jawab = $(this).find("td:eq(3)").text().trim();
                                        const noSoal = soal === '' && imgSoal === 0;
                                        hide = jawab === '' && noSoal;
                                        if (hide) {
                                            $(this).remove();
                                        }
                                    }
                                }
                                if (indexTr > 1 && hide) {
                                    $(this).remove();
                                }
                            }
                        });

                        // Hapus tabel kosong (misal bagian II-V yang tidak diisi soal)
                        var hasValidQuestion = false;
                        $(this).find('.tr-soal').each(function () {
                            var j = $(this).find('td:eq(2)').text().trim();
                            if (/^[1-5]$/.test(j)) {
                                var qCell = $(this).find('td:eq(1)');
                                if (qCell.text().trim() !== '' || qCell.find('img, math').length > 0) {
                                    hasValidQuestion = true;
                                    return false;
                                }
                            }
                        });
                        if (!hasValidQuestion) {
                            $(this).remove();
                            return;
                        }

                        $(this).find('p').each(function () {
                            var arabic = /[\u0600-\u06FF]/;
                            var string = $(this).text();
                            if (arabic.test(string)) {
                                $(this).css({
                                    'font-size': '16pt',
                                    'font-family': 'Calibri',
                                    'direction': 'rtl',
                                    'text-align': 'justify'
                                });
                            }
                        });
                    });

                    var attrId = document.getElementById("formInput");
                    attrId.setAttribute("value", bank_id);
                    swal.close();

                }, 50);
            }).catch(function (err) {
                swal.fire({
                    title: "Error",
                    text: "Gagal memproses file Word: " + (err && err.message ? err.message : "Format file tidak didukung"),
                    icon: "error"
                });
            });
        };
        reader.readAsArrayBuffer(file);
    }

    function cellText(html) {
        return $('<div>').html(html || '').text().trim();
    }

    function cellHasImg(html) {
        return $('<div>').html(html || '').find('img, math').length > 0;
    }

    function dataUrlToBlob(dataUrl) {
        var parts = dataUrl.split(',');
        if (parts.length !== 2) return null;
        var mimeMatch = parts[0].match(/data:([^;]+);base64/i);
        var mime = mimeMatch ? mimeMatch[1].toLowerCase() : 'image/png';
        var ext = 'png';
        if (mime.indexOf('jpeg') !== -1 || mime.indexOf('jpg') !== -1) ext = 'jpg';
        else if (mime.indexOf('gif') !== -1) ext = 'gif';
        else if (mime.indexOf('webp') !== -1) ext = 'webp';

        var byteString = atob(parts[1]);
        var ab = new ArrayBuffer(byteString.length);
        var ia = new Uint8Array(ab);
        for (var i = 0; i < byteString.length; i++) {
            ia[i] = byteString.charCodeAt(i);
        }
        return {
            blob: new Blob([ab], {type: mime}),
            ext: ext
        };
    }

    async function uploadPreviewImages() {
        var imgs = $('#file-preview .table-soal img').filter(function () {
            var src = $(this).attr('src') || '';
            return src.indexOf('data:image/') === 0;
        }).get();

        var totalImgs = imgs.length;
        for (var idx = 0; idx < totalImgs; idx++) {
            var imgEl = imgs[idx];
            var dataUrl = $(imgEl).attr('src');
            var converted = dataUrlToBlob(dataUrl);
            if (!converted) continue;

            var statusEl = document.getElementById('swal2-content');
            if (statusEl) {
                statusEl.textContent = 'Mengunggah gambar ' + (idx + 1) + ' dari ' + totalImgs + '...';
            }

            var imgForm = new FormData($('#grouping')[0]);
            imgForm.append('file', converted.blob, 'img_' + (idx + 1) + '.' + converted.ext);

            var res = await $.ajax({
                url: base_url + "cbtbanksoal/uploadsoalimage",
                method: "POST",
                processData: false,
                contentType: false,
                timeout: 60000,
                data: imgForm
            });

            if (!res || !res.status || !res.src) {
                throw new Error((res && res.message) ? res.message : ('Gagal mengunggah gambar ke-' + (idx + 1)));
            }
            $(imgEl).attr('src', base_url + res.src);
        }
    }

    async function getData() {
        if (filename === '') {
            showDangerToast('Pilih File dulu');
            return;
        }
        swal.fire({
            title: "Import soal ke database",
            text: "Memproses dokumen dan gambar...",
            button: false,
            closeOnClickOutside: false,
            closeOnEsc: false,
            allowEscapeKey: false,
            allowOutsideClick: false,
            onOpen: () => {
                swal.showLoading();
            }
        });

        try {
            await uploadPreviewImages();

            var statusEl = document.getElementById('swal2-content');
            if (statusEl) {
                statusEl.textContent = 'Menyimpan soal ke database...';
            }

            var soalPayload = {};
            var $tables = $('.table-soal');

            $.each($tables, function () {
                var tbl = $(this).find('.tr-soal').get().map(function (row) {
                    return $(row).find('.td-soal').get().map(function (cell) {
                        return $(cell).html();
                    });
                });
                if (!tbl || tbl.length === 0) return;

                var tempJenis = "0";
                var rowSoal = 0;
                for (var r = 0; r < Math.min(3, tbl.length); r++) {
                    if (tbl[r] && tbl[r].length > 2) {
                        var cand = cellText(tbl[r][2]);
                        if (/^[1-5]$/.test(cand)) {
                            tempJenis = cand;
                            rowSoal = r;
                            break;
                        }
                    }
                }
                if (tempJenis === "0") return;

                if (!soalPayload[tempJenis]) soalPayload[tempJenis] = {};

                var no1 = '';
                var no3 = '';
                for (let j = rowSoal; j < tbl.length; j++) {
                    var items = tbl[j];
                    if (!items || !items.length) continue;

                    if (tempJenis === "1" || tempJenis === "2") {
                        if (items.length === 6) {
                            var no = cellText(items[0]);
                            const imgCheck = cellHasImg(items[1]);
                            var soalCek = cellText(items[1]);
                            var ops = cellText(items[3]);
                            var knc = cellText(items[5]);

                            if (no !== '' && (soalCek !== "" || imgCheck)) {
                                no1 = no;
                                if (!soalPayload[tempJenis][no]) {
                                    soalPayload[tempJenis][no] = {
                                        soal: removeUrl(items[1]),
                                        opsi: {},
                                        kunci: []
                                    };
                                } else {
                                    soalPayload[tempJenis][no].soal = removeUrl(items[1]);
                                }
                                if (ops !== '') {
                                    soalPayload[tempJenis][no].opsi[ops] = removeUrl(items[4]);
                                    if (knc.toUpperCase() === "V") {
                                        soalPayload[tempJenis][no].kunci.push(ops);
                                    }
                                }
                            } else {
                                no1 = '';
                            }
                        } else if (items.length === 3 && no1 !== '' && soalPayload[tempJenis][no1]) {
                            var ops1 = cellText(items[0]);
                            var knc1 = cellText(items[2]);
                            if (ops1 !== '') {
                                soalPayload[tempJenis][no1].opsi[ops1] = removeUrl(items[1]);
                                if (knc1.toUpperCase() === "V") {
                                    soalPayload[tempJenis][no1].kunci.push(ops1);
                                }
                            }
                        }
                    } else if (tempJenis === '3') {
                        if (items.length === 9) {
                            var candNo3 = cellText(items[0]);
                            const imgSoal3 = cellHasImg(items[1]);
                            var soalCek3 = cellText(items[1]);

                            if (candNo3 !== '' && (soalCek3 !== "" || imgSoal3)) {
                                no3 = candNo3;
                                soalPayload[tempJenis][no3] = {
                                    soal: removeUrl(items[1]),
                                    baris: {},
                                    kolom: {},
                                    kunci: {}
                                };

                                var kd_baris = cellText(items[3]).toUpperCase();
                                var kd_kolom = cellText(items[5]).toUpperCase();
                                var kd_kunci = cellText(items[7]).toUpperCase();

                                if (cellText(items[4]) !== "" || cellHasImg(items[4])) {
                                    soalPayload[tempJenis][no3].baris[kd_baris] = removeUrl(items[4]);
                                }
                                if (cellText(items[6]) !== "" || cellHasImg(items[6])) {
                                    soalPayload[tempJenis][no3].kolom[kd_kolom] = removeUrl(items[6]);
                                }
                                var kncs = cellText(items[8]).toUpperCase();
                                if (kncs !== "") {
                                    soalPayload[tempJenis][no3].kunci[kd_kunci] = kncs;
                                }
                            } else {
                                no3 = '';
                            }
                        } else if (items.length === 6 && no3 !== '' && soalPayload[tempJenis][no3]) {
                            var kd_baris1 = cellText(items[0]).toUpperCase();
                            var kd_kolom1 = cellText(items[2]).toUpperCase();
                            var kd_kunci1 = cellText(items[4]).toUpperCase();

                            if (cellText(items[1]) !== "" || cellHasImg(items[1])) {
                                soalPayload[tempJenis][no3].baris[kd_baris1] = removeUrl(items[1]);
                            }
                            if (cellText(items[3]) !== "" || cellHasImg(items[3])) {
                                soalPayload[tempJenis][no3].kolom[kd_kolom1] = removeUrl(items[3]);
                            }
                            var kncs1 = cellText(items[5]).toUpperCase();
                            if (kncs1 !== "") {
                                soalPayload[tempJenis][no3].kunci[kd_kunci1] = kncs1;
                            }
                        }
                    } else if (items.length >= 4) {
                        var no4 = cellText(items[0]);
                        var soalCek4 = cellText(items[1]);
                        if (no4 !== '' && (soalCek4 !== '' || cellHasImg(items[1]))) {
                            soalPayload[tempJenis][no4] = {
                                soal: removeUrl(items[1]),
                                kunci: tempJenis === '4' ? cellText(items[3]) : removeUrl(items[3])
                            };
                        }
                    }
                }
            });

            let formData = new FormData($('#grouping')[0]);
            formData.append("id_bank", bank_id);
            formData.append("soal_json", JSON.stringify(soalPayload));
            sendData(formData);
        } catch (err) {
            var errMsg = "Gagal memproses dokumen soal.";
            if (err && err.responseText) {
                try {
                    var parsed = JSON.parse(err.responseText);
                    errMsg = parsed.message || parsed.Message || errMsg;
                } catch (e) {
                    errMsg = "Server mengembalikan error (" + (err.status || "HTTP") + ") saat mengunggah gambar.";
                }
            } else if (err && err.message) {
                errMsg = err.message;
            } else if (err && err.statusText) {
                errMsg = "Gagal upload gambar: " + err.statusText;
            }
            swal.fire({
                title: "Error",
                text: errMsg,
                icon: "error"
            });
        }
    }

    function sendData(datapost) {
        $.ajax({
            url: base_url + "cbtbanksoal/uploadsoal",
            method: "POST",
            processData: false,
            contentType: false,
            timeout: 120000,
            data: datapost,
            success: function (result) {
                if (!result || result.status === false) {
                    swal.fire({
                        title: "Gagal",
                        text: (result && result.message) ? result.message : "Gagal mengimpor soal.",
                        icon: "error"
                    });
                    return;
                }
                swal.fire({
                    title: "Sukses",
                    html: "Total isi soal: <b>" + result.total + "</b><br>Total soal diimport: <b>" + result.insert + "</b>",
                    icon: "success",
                    showCancelButton: false,
                    confirmButtonColor: "#3085d6",
                }).then(res => {
                    if (res.value) {
                        window.location.href = base_url + 'cbtbanksoal';
                    }
                });
            },
            error: function (xhr, status, error) {
                var errMsg = "Terjadi kesalahan saat mengimpor soal (" + (xhr.status || status || 'network') + ").";
                if (status === 'timeout') {
                    errMsg = "Waktu koneksi habis saat menyimpan soal ke server. Coba lagi atau perkecil ukuran file.";
                } else if (xhr && xhr.responseText) {
                    try {
                        const err = JSON.parse(xhr.responseText);
                        errMsg = err.message || err.Message || errMsg;
                    } catch (e) {
                        if (xhr.status === 403) {
                            errMsg = "Sesi / Token CSRF habis. Silakan refresh halaman lalu coba upload lagi.";
                        } else if (xhr.status === 413) {
                            errMsg = "Ukuran data melebihi batas server (413 Payload Too Large).";
                        }
                    }
                }
                swal.fire({
                    title: "Error",
                    text: errMsg,
                    icon: "error"
                });
            }
        });
    }

    function appendFileAndSubmit(id, imageURL, fileName) {
        var datapost = $('#grouping').serialize() + "&src=" + imageURL.replace(/\+/g, "%2B") + "&name=" + fileName;
        $.ajax({
            url: base_url + "cbtbanksoal/uploadsoalimage",
            data: datapost,
            type: "POST",
            error: function (err) {
                console.error(err);
            },
            success: function (data) {
                $(id).attr('src', base_url + data.src);
                //$(id).attr('data-imgsrc', data.src);
                //console.log(data);
            },
            complete: function () {
                //console.log("Request finished.");
            }
        });
    }

    function removeUrl(str) {
        return str.replace(base_url, '');
    }

</script>

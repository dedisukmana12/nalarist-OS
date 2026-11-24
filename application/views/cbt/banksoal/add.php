<?php
/**
 * Created by IntelliJ IDEA.
 * User: multazam
 * Date: 14/07/20
 * Time: 17:46
 */

$kelasSelected = json_encode(unserialize($bank->bank_kelas ?? ''));
?>

<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-6">
                    <h1><?= $judul ?></h1>
                </div>
                <div class="col-6">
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
            <?= form_open('create', array('id' => 'create')) ?>
            <div class="card my-shadow">
                <div class="card-header">
                    <div class="card-title">
                        <h6><?= $subjudul . ' - ' . $bank->bank_kode ?></h6>
                    </div>
                    <div class="card-tools">
                        <button type="button" class="btn btn-success btn-sm mr-1" data-toggle="modal" data-target="#modalAiSoal">
                            <i class="fas fa-magic mr-1"></i>Generate Soal AI
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus mr-1"></i>Simpan
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php
                        echo form_hidden('id_bank', $bank->id_bank) ?>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="">Kode Bank Soal</label>
                                <input type="text" class="form-control form-control-sm" name="kode" maxlength="20"
                                       placeholder="Masukan Kode Bank Soal" value="<?= $bank->bank_kode ?>" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Mata Pelajaran</label>
                                <?php echo form_dropdown('mapel', $mapel, $bank->bank_mapel_id, 'id="select-mapel" class="select2 form-control form-control-sm" required'); ?>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Guru Pengampu</label>
                                <?php echo form_dropdown('guru', $gurus, $bank->bank_guru_id, 'id="select-guru" class="select2 form-control form-control-sm" required'); ?>
                            </div>
                        </div>
                        <div class="col-md-1 col-3">
                            <div class="form-group">
                                <label>Level</label><br>
                                <?php
                                if ($setting->jenjang == "1") {
                                    for ($i = 1; $i < 7; $i++) {
                                        $arrLevel[$i] = $i;
                                    }
                                } else if ($setting->jenjang == "2") {
                                    for ($j = 7; $j < 10; $j++) {
                                        $arrLevel[$j] = $j;
                                    }
                                } else {
                                    for ($k = 10; $k < 13; $k++) {
                                        $arrLevel[$k] = $k;
                                    }
                                }

                                echo form_dropdown('level', $arrLevel, $bank->bank_level, 'id="select-level" class="form-control form-control-sm" data-placeholder="Pilih Level Kelas" required'); ?>
                            </div>
                        </div>
                        <div class="col-md-3 col-9">
                            <div class="form-group">
                                <label>Pilih Kelas</label><br>
                                <select name="kelas[]" id="select-kelas"
                                        class="select2 form-control form-control-sm" multiple="multiple"
                                        required=""></select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-7">
                            <div class="card alert-default-primary">
                                <div class="card-body p-2">
                                    <span><b>Soal Pilihan Ganda</b></span>
                                    <div class="row">
                                        <div class="col-4">
                                            <div class="form-group">
                                                <label>Jml. Soal</label>
                                                <input id="jml-pg" type='number' name='tampil_pg'
                                                       class='form-control form-control-sm'
                                                       value="<?= $bank->tampil_pg ?>" required/>
                                            </div>
                                        </div>
                                        <div class="col-3">
                                            <div class="form-group">
                                                <label>Bobot %</label>
                                                <input id="bobot-pg" type='number' name='bobot_pg'
                                                       class='form-control form-control-sm'
                                                       value="<?= $bank->bobot_pg ?>"
                                                       required/>
                                            </div>
                                        </div>
                                        <div class="col-5">
                                            <div class="form-group">
                                                <label>Opsi Jawaban</label>
                                                <?php
                                                $opsis [''] = 'Pilih Jml Opsi :';
                                                $opsis ['3'] = '3 (A, B, C)';
                                                $opsis ['4'] = '4 (A, B, C, D)';
                                                $opsis ['5'] = '5 (A, B, C, D, E)';

                                                echo form_dropdown('opsi', $opsis, $bank->opsi, 'class="form-control form-control-sm" required'); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-5">
                            <div class="card alert-default-warning">
                                <div class="card-body p-2">
                                    <span><b>Soal Ganda Kompleks</b></span>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>Jml. Soal</label>
                                                <input id="jml-pg2" type='number' name='tampil_kompleks'
                                                       class='form-control form-control-sm'
                                                       value="<?= $bank->tampil_kompleks ?>" required/>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>Bobot %</label>
                                                <input id="bobot-pg2" type='number' name='bobot_kompleks'
                                                       class='form-control form-control-sm'
                                                       value="<?= $bank->bobot_kompleks ?>"
                                                       required/>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-4">
                            <div class="card alert-default-danger">
                                <div class="card-body p-2">
                                    <span><b>Soal Menjodohkan</b></span>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>Jml. Soal</label>
                                                <input id="jml-jodohkan" type='number' name='tampil_jodohkan'
                                                       class='form-control form-control-sm'
                                                       value="<?= $bank->tampil_jodohkan ?>" required/>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>Bobot %</label>
                                                <input id="bobot-jodohkan" type='number' name='bobot_jodohkan'
                                                       class='form-control form-control-sm'
                                                       value="<?= $bank->bobot_jodohkan ?>" required/>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="card alert-default-success">
                                <div class="card-body p-2">
                                    <span><b>Soal Isian Singkat</b></span>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>Jml. Soal</label>
                                                <input id="jml-isian" type='number' name='tampil_isian'
                                                       class='form-control form-control-sm'
                                                       value="<?= $bank->tampil_isian ?>" required/>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>Bobot %</label>
                                                <input id="bobot-isian" type='number' name='bobot_isian'
                                                       class='form-control form-control-sm'
                                                       value="<?= $bank->bobot_isian ?>" required/>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="card alert-default-secondary">
                                <div class="card-body p-2">
                                    <span><b>Soal Uraian/Essai</b></span>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>Jml. Soal</label>
                                                <input id="jml-essai" type='number' name='tampil_esai'
                                                       class='form-control form-control-sm'
                                                       value="<?= $bank->tampil_esai ?>" required/>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>Bobot %</label>
                                                <input id="bobot-essai" type='number' name='bobot_esai'
                                                       class='form-control form-control-sm'
                                                       value="<?= $bank->bobot_esai ?>" required/>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 col-6">
                            <div class="card">
                                <div class="card-body">
                                    <table class="w-100">
                                        <tr class="text-center">
                                            <th>Total Soal</th>
                                            <th>Total Bobot</th>
                                        </tr>
                                        <tr class="text-center text-bold text-lg">
                                            <td id="total-soal">0</td>
                                            <td id="total-bobot">0</td>
                                        </tr>
                                    </table>
                                    <small></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-6">
                            <div class="form-group">
                                <label>Mapel Agama</label>
                                <?php
                                echo form_dropdown('soal_agama', $mapel_agama, $bank->soal_agama, 'class="form-control form-control-sm" required'); ?>
                            </div>
                        </div>
                        <div class="col-md-4 col-6">
                            <div class="form-group">
                                <label>Status Bank Soal</label>
                                <?php
                                $aktifs [''] = 'Pilih Status :';
                                $aktifs ['1'] = 'Aktif';
                                $aktifs ['0'] = 'Non Aktif';

                                echo form_dropdown('status', $aktifs, $bank->status, 'class="form-control form-control-sm" required'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?= form_close() ?>

            <!-- Modal AI Generator Soal (.docx) -->
            <div class="modal fade" id="modalAiSoal" tabindex="-1" role="dialog" aria-labelledby="modalAiSoalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg" role="document">
                    <div class="modal-content">
                        <div class="modal-header bg-success text-white">
                            <h5 class="modal-title font-weight-bold" id="modalAiSoalLabel">
                                <i class="fas fa-magic mr-2"></i>AI Question Generator (.docx)
                            </h5>
                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-info">
                                <i class="fas fa-bolt mr-1"></i> Pilih <b>Generate &amp; Masuk Bank Soal</b> agar seluruh soal (termasuk gambar/grafik, tabel, dan teks Arab) langsung tersimpan ke database tanpa perlu download/upload manual, atau pilih <b>Unduh .docx</b> untuk arsip Word.
                            </div>

                            <div class="card card-outline card-success mb-3">
                                <div class="card-header p-2">
                                    <h6 class="card-title font-weight-bold mb-0"><i class="fas fa-list-alt mr-1"></i> Ringkasan Komposisi Soal</h6>
                                </div>
                                <div class="card-body p-2" id="aiSummaryInfo">
                                    <!-- Diisi otomatis melalui JS -->
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="ai_topik" class="font-weight-bold">Topik / Materi Soal <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="ai_topik" rows="3" placeholder="Contoh: Ekosistem dan Rantai Makanan / Dinamika Kependudukan / Hukum Nun Sukun dan Tanwin" required></textarea>
                                <small class="form-text text-muted">Tuliskan materi, kompetensi dasar, atau pokok bahasan yang ingin dibuatkan butir soalnya.</small>
                            </div>

                            <div class="form-group">
                                <label for="ai_catatan" class="font-weight-bold">Tingkat Kesulitan & Catatan Instruksi Tambahan</label>
                                <textarea class="form-control" id="ai_catatan" rows="2">Campuran C2-C4 (HOTS), bahasa baku, opsi pengecoh logis</textarea>
                                <small class="form-text text-muted">Instruksi khusus seperti level kognitif (C1-C6/HOTS), karakteristik opsi pengecoh, atau sudut pandang soal.</small>
                            </div>

                            <div class="card bg-light border mb-0">
                                <div class="card-body p-2">
                                    <div class="custom-control custom-checkbox mb-1">
                                        <input type="checkbox" class="custom-control-input" id="ai_include_media" checked>
                                        <label class="custom-control-label font-weight-bold" for="ai_include_media">
                                            <i class="fas fa-chart-area text-success mr-1"></i>Sertakan kombinasi Gambar/Grafik/Diagram &amp; Tabel Stimulus
                                        </label>
                                        <small class="d-block text-muted ml-1">Contoh: grafik Kartesius (Matematika), diagram anatomi/organ (Biologi), penampang lapisan tanah (Geografi), tabel data.</small>
                                    </div>
                                    <div class="custom-control custom-checkbox mt-2">
                                        <input type="checkbox" class="custom-control-input" id="ai_include_arabic">
                                        <label class="custom-control-label font-weight-bold" for="ai_include_arabic">
                                            <i class="fas fa-book-open text-primary mr-1"></i>Sertakan tulisan Arab berharakat (Ayat Al-Qur'an / Hadits)
                                        </label>
                                        <small class="d-block text-muted ml-1">Otomatis aktif untuk mapel keagamaan, diformat rata kanan (RTL) agar rapi di Word &amp; layar CBT siswa.</small>
                                    </div>
                                    <?php if (!empty($bank->id_bank)): ?>
                                    <hr class="my-2">
                                    <div class="form-group mb-0">
                                        <label for="ai_mode_simpan" class="font-weight-bold mb-1" style="font-size: 0.85rem;">Mode Simpan ke Bank Soal:</label>
                                        <select id="ai_mode_simpan" class="form-control form-control-sm">
                                            <option value="replace" selected>Ganti seluruh soal lama di Bank Soal ini</option>
                                            <option value="append">Tambahkan di belakang soal yang sudah ada</option>
                                        </select>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                                <i class="fas fa-times mr-1"></i>Batal
                            </button>
                            <div>
                                <button type="button" class="btn btn-outline-primary btn-sm mr-1" id="btnGenerateAiDocx">
                                    <i class="fas fa-file-word mr-1"></i>Unduh .docx
                                </button>
                                <button type="button" class="btn btn-success btn-sm" id="btnGenerateAiDirect">
                                    <i class="fas fa-bolt mr-1"></i>Generate &amp; Masuk Bank Soal
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    var isAdmin = '<?= $this->ion_auth->is_admin() ?>';
    let kelasSelect = JSON.parse('<?= $kelasSelected ?>');
    var idGuru = '<?=$id_guru?>';
    var idMapel = '<?=$bank->bank_mapel_id?>';

    $(document).ready(function () {
        ajaxcsrf();
        var selLevel = $('#select-level');
        var selKelas = $('#select-kelas');
        var selMapel = $('#select-mapel');
        var selGuru = $('#select-guru');

        selMapel.select2();
        selKelas.select2();
        selGuru.select2();

        var as = [];
        for (let i = 0; i < kelasSelect.length; i++) {
            as.push(kelasSelect[i].kelas_id);
        }

        getGuruMapel(selMapel.val());
        getKelasLevel(selLevel.val(), selMapel.val());

        $('#create').submit('click', function (e) {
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
                url: base_url + "cbtbanksoal/saveBank",
                type: "POST",
                dataType: "JSON",
                data: $(this).serialize(),
                success: function (data) {
                    swal.fire({
                        title: "Sukses",
                        html: 'Bank soal berhasil disimpan',
                        icon: "success",
                        showCancelButton: false,
                        confirmButtonColor: "#3085d6",
                        confirmButtonText: "OK"
                    }).then(result => {
                        if (result.value) {
                            window.history.back();
                        }
                    });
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

        function getGuruMapel(mapel) {
            if (isAdmin) {
                $.ajax({
                    url: base_url + "cbtbanksoal/getgurumapel?id_mapel=" + mapel,
                    type: "GET",
                    success: function (data) {
                        console.log('guru', data);
                        var opts = '';
                        selGuru.html(opts);
                        $.each(data, function (k, v) {
                            var selected = idGuru == k ? 'selected=selected' : '';
                            opts += '<option value="' + k + '" ' + selected + '>' + v + '</option>';
                        });
                        selGuru.html(opts);
                        idGuru = selGuru.val();
                        getKelasLevel(selLevel.val(), selMapel.val());
                    }, error: function (xhr, status, error) {
                        console.log("error", xhr.responseText);
                    }
                });
            }
        }

        function getKelasLevel(level, mapel) {
            console.log('id_guru', idGuru);
            console.log('id_level', level);
            console.log('id_mapel', mapel);
            if (idGuru === '' || mapel == null) {
                console.log('id_guru', 'empty');
            } else {
                $.ajax({
                    url: base_url + "cbtbanksoal/getkelaslevel?level=" + level + "&id_guru=" + idGuru + '&mapel=' + mapel,
                    type: "GET",
                    success: function (data) {
                        console.log('kelas', data);
                        selKelas.html('').select2({data: null}).trigger('change');
                        var kelas = data.kelas;
                        for (let i = 0; i < kelas.length; i++) {
                            var selected = jQuery.inArray(kelas[i].id_kelas, as) > -1;
                            selKelas.append(new Option(kelas[i].kode_kelas, kelas[i].id_kelas, false, selected));
                        }
                        selKelas.trigger('change');
                    }, error: function (xhr, status, error) {
                        console.log("error", xhr.responseText);
                    }
                });
            }
        }

        selGuru.on('change', function () {
            idGuru = $(this).val();
            console.log('id_guru_change', idGuru);
            getKelasLevel(selLevel.val(), selMapel.val());
        });

        selLevel.on('change', function () {
            getKelasLevel($(this).val(), selMapel.val());
        });

        selMapel.on('change', function () {
            getGuruMapel($(this).val());
        });

        var valBobotPg = $('#bobot-pg');
        var valBobotPg2 = $('#bobot-pg2');
        var valBobotJodohkan = $('#bobot-jodohkan');
        var valBobotIsian = $('#bobot-isian');
        var valBobotEssai = $('#bobot-essai');
        var totalBobot = $('#total-bobot');
        onChangeValueBobot();

        var valSoalPg = $('#jml-pg');
        var valSoalPg2 = $('#jml-pg2');
        var valSoalJodohkan = $('#jml-jodohkan');
        var valSoalIsian = $('#jml-isian');
        var valSoalEssai = $('#jml-essai');
        var totalSoal = $('#total-soal');
        onChangeValueJumlah();

        function onChangeValueBobot() {
            const bobotpg = valBobotPg.val() === "" ? 0 : parseInt(valBobotPg.val());
            const bobotpp2 = valBobotPg2.val() === "" ? 0 : parseInt(valBobotPg2.val());
            const bobotjodohkan = valBobotJodohkan.val() === "" ? 0 : parseInt(valBobotJodohkan.val());
            const bobotisian = valBobotIsian.val() === "" ? 0 : parseInt(valBobotIsian.val());
            const bobotessai = valBobotEssai.val() === "" ? 0 : parseInt(valBobotEssai.val());

            totalBobot.text((bobotpg + bobotpp2 + bobotjodohkan + bobotisian + bobotessai) + '');
        }

        function onChangeValueJumlah() {
            const jmlpg = valSoalPg.val() === "" ? 0 : parseInt(valSoalPg.val());
            const jmlpp2 = valSoalPg2.val() === "" ? 0 : parseInt(valSoalPg2.val());
            const jmljodohkan = valSoalJodohkan.val() === "" ? 0 : parseInt(valSoalJodohkan.val());
            const jmlisian = valSoalIsian.val() === "" ? 0 : parseInt(valSoalIsian.val());
            const jmlessai = valSoalEssai.val() === "" ? 0 : parseInt(valSoalEssai.val());

            totalSoal.text((jmlpg + jmlpp2 + jmljodohkan + jmlisian + jmlessai) + '');
        }

        valBobotPg.on('change keyup', function () {
            onChangeValueBobot();
        });
        valBobotPg2.on('change keyup', function () {
            onChangeValueBobot();
        });
        valBobotJodohkan.on('change keyup', function () {
            onChangeValueBobot();
        });
        valBobotIsian.on('change keyup', function () {
            onChangeValueBobot();
        });
        valBobotEssai.on('change keyup', function () {
            onChangeValueBobot();
        });

        valSoalPg.on('change keyup', function () {
            onChangeValueJumlah();
        });
        valSoalPg2.on('change keyup', function () {
            onChangeValueJumlah();
        });
        valSoalJodohkan.on('change keyup', function () {
            onChangeValueJumlah();
        });
        valSoalIsian.on('change keyup', function () {
            onChangeValueJumlah();
        });
        valSoalEssai.on('change keyup', function () {
            onChangeValueJumlah();
        });

        // ==========================================
        // FITUR AI QUESTION GENERATOR (.DOCX)
        // ==========================================
        $('#modalAiSoal').on('show.bs.modal', function () {
            var mapelText = $('#select-mapel option:selected').text().trim() || '-';
            var levelVal  = $('#select-level').val() || '-';
            var agamaText = $('select[name="soal_agama"] option:selected').text().trim() || '-';
            var jmlPg     = parseInt($('#jml-pg').val()) || 0;
            var opsiPg    = $('select[name="opsi"]').val() || '5';
            var jmlPg2    = parseInt($('#jml-pg2').val()) || 0;
            var jmlJodoh  = parseInt($('#jml-jodohkan').val()) || 0;
            var jmlIsian  = parseInt($('#jml-isian').val()) || 0;
            var jmlEssai  = parseInt($('#jml-essai').val()) || 0;
            var total     = jmlPg + jmlPg2 + jmlJodoh + jmlIsian + jmlEssai;

            var summaryHtml = '<div class="row align-items-center">' +
                '<div class="col-md-5 col-12 mb-2 text-left" style="font-size: 0.9rem;">' +
                    '<div><b>Mapel:</b> ' + mapelText + '</div>' +
                    '<div><b>Tingkat/Kelas:</b> Level ' + levelVal + '</div>' +
                    '<div><b>Mapel Agama:</b> ' + agamaText + '</div>' +
                '</div>' +
                '<div class="col-md-7 col-12">' +
                    '<div class="row no-gutters">' +
                        '<div class="col-4 p-1"><span class="badge badge-primary w-100 p-2">PG (' + opsiPg + ' opsi): ' + jmlPg + '</span></div>' +
                        '<div class="col-4 p-1"><span class="badge badge-warning w-100 p-2">Kompleks: ' + jmlPg2 + '</span></div>' +
                        '<div class="col-4 p-1"><span class="badge badge-danger w-100 p-2">Menjodohkan: ' + jmlJodoh + '</span></div>' +
                        '<div class="col-4 p-1"><span class="badge badge-success w-100 p-2">Isian: ' + jmlIsian + '</span></div>' +
                        '<div class="col-4 p-1"><span class="badge badge-secondary w-100 p-2">Uraian: ' + jmlEssai + '</span></div>' +
                        '<div class="col-4 p-1"><span class="badge badge-dark w-100 p-2">Total: ' + total + '</span></div>' +
                    '</div>' +
                '</div>' +
            '</div>';

            $('#aiSummaryInfo').html(summaryHtml);

            // Otomatis centang teks Arab bila mapel agama / keagamaan
            var isAgamaAuto = (agamaText && agamaText.toLowerCase().indexOf('bukan') === -1)
                || /quran|qur'an|hadis|hadits|fiqih|fikih|arab|pai|islam|akidah|akhlaq|ski|tajwid/i.test(mapelText);
            $('#ai_include_arabic').prop('checked', isAgamaAuto);
        });

        // ==========================================
        // 1. GENERATE LANGSUNG MASUK KE BANK SOAL (INSTAN, TANPA UPLOAD)
        // ==========================================
        $('#btnGenerateAiDirect').on('click', function () {
            var topik   = $('#ai_topik').val().trim();
            var catatan = $('#ai_catatan').val().trim();
            var kode    = $('input[name="kode"]').val().trim();
            var mapelId = $('#select-mapel').val();
            var kelasVal = $('#select-kelas').val();
            var statusVal = $('select[name="status"]').val();

            var jmlPg    = parseInt($('#jml-pg').val()) || 0;
            var jmlPg2   = parseInt($('#jml-pg2').val()) || 0;
            var jmlJodoh = parseInt($('#jml-jodohkan').val()) || 0;
            var jmlIsian = parseInt($('#jml-isian').val()) || 0;
            var jmlEssai = parseInt($('#jml-essai').val()) || 0;
            var total    = jmlPg + jmlPg2 + jmlJodoh + jmlIsian + jmlEssai;

            if (kode === '' || !mapelId || !kelasVal || kelasVal.length === 0 || statusVal === '') {
                swal.fire({
                    title: "Lengkapi Data Bank Soal",
                    text: "Pastikan Kode Bank Soal, Mata Pelajaran, Kelas, dan Status Bank Soal sudah diisi terlebih dahulu sebelum menyimpan langsung ke Bank Soal.",
                    icon: "warning"
                });
                return;
            }
            if (total <= 0) {
                swal.fire({
                    title: "Jumlah Soal Kosong",
                    text: "Silakan isi minimal salah satu jumlah soal pada formulir bank soal terlebih dahulu.",
                    icon: "warning"
                });
                return;
            }
            if (topik === '') {
                swal.fire({
                    title: "Topik Wajib Diisi",
                    text: "Silakan masukkan topik materi soal terlebih dahulu.",
                    icon: "warning"
                });
                $('#ai_topik').focus();
                return;
            }

            var includeMedia  = $('#ai_include_media').is(':checked') ? '1' : '0';
            var includeArabic = $('#ai_include_arabic').is(':checked') ? '1' : '0';
            var modeSimpan    = $('#ai_mode_simpan').length ? $('#ai_mode_simpan').val() : 'replace';

            // Gabungkan seluruh field form #create agar Bank Soal tersimpan/diperbarui sekaligus
            var postData = $('#create').serialize()
                + '&save_bank=1'
                + '&mode_simpan=' + encodeURIComponent(modeSimpan)
                + '&mapel_nama=' + encodeURIComponent($('#select-mapel option:selected').text().trim())
                + '&jml_pg=' + jmlPg
                + '&opsi_pg=' + encodeURIComponent($('select[name="opsi"]').val() || '5')
                + '&jml_kompleks=' + jmlPg2
                + '&jml_jodoh=' + jmlJodoh
                + '&jml_isian=' + jmlIsian
                + '&jml_uraian=' + jmlEssai
                + '&topik=' + encodeURIComponent(topik)
                + '&catatan=' + encodeURIComponent(catatan)
                + '&include_media=' + includeMedia
                + '&include_arabic=' + includeArabic;

            var aiTimerDirect = null;
            var aiSecDirect = 0;
            var estSecDirect = Math.max(10, Math.round(total * (includeMedia === '1' ? 2.2 : 1.4)));

            swal.fire({
                title: "AI sedang membuat & menyimpan soal...",
                html: "Menyusun <b>" + total + " butir soal</b> langsung ke database Bank Soal <b>" + $('<div>').text(kode).html() + "</b>."
                    + "<br><span class='badge badge-success mt-2 p-2' id='aiDirectElapsed'>Waktu berjalan: 0 detik (estimasi &plusmn;" + estSecDirect + " detik)</span>"
                    + "<br><small class='text-muted d-block mt-1'>Tanpa perlu upload ulang — mohon tunggu hingga selesai.</small>",
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                onOpen: () => {
                    swal.showLoading();
                    aiTimerDirect = setInterval(function () {
                        aiSecDirect++;
                        var el = document.getElementById('aiDirectElapsed');
                        if (el) {
                            el.textContent = "Waktu berjalan: " + aiSecDirect + " detik (estimasi ±" + estSecDirect + " detik)";
                        }
                    }, 1000);
                },
                onClose: () => {
                    if (aiTimerDirect) {
                        clearInterval(aiTimerDirect);
                        aiTimerDirect = null;
                    }
                }
            });

            $.ajax({
                url: base_url + "aigenerator/generate_to_bank",
                type: "POST",
                dataType: "json",
                data: postData,
                success: function (res) {
                    $('#modalAiSoal').modal('hide');
                    if (res && res.status) {
                        swal.fire({
                            title: "Soal Berhasil Masuk Bank Soal!",
                            html: "<b>" + res.message + "</b><br><small class='text-muted'>Klik tombol di bawah untuk langsung melihat &amp; memeriksa seluruh soal.</small>",
                            icon: "success",
                            confirmButtonText: "Lihat Detail Bank Soal",
                            showCancelButton: true,
                            cancelButtonText: "Tetap di Sini"
                        }).then(function (choice) {
                            if (choice.value && res.detail_url) {
                                window.location.href = res.detail_url;
                            } else if (res.id_bank) {
                                $('input[name="id_bank"]').val(res.id_bank);
                            }
                        });
                    } else {
                        swal.fire("Gagal Generate Soal", (res && res.message) ? res.message : "Gagal menyimpan soal.", "error");
                    }
                },
                error: function (xhr) {
                    var errMsg = "Gagal membuat & menyimpan soal ke Bank Soal.";
                    try {
                        var j = JSON.parse(xhr.responseText);
                        if (j && j.message) errMsg = j.message;
                    } catch (e) {
                        if (xhr.statusText) errMsg = xhr.statusText + " (HTTP " + xhr.status + ")";
                    }
                    swal.fire("Gagal Generate Soal", errMsg, "error");
                }
            });
        });

        // ==========================================
        // 2. GENERATE & UNDUH SEBAGAI FILE .DOCX
        // ==========================================
        $('#btnGenerateAiDocx').on('click', function () {
            var topik   = $('#ai_topik').val().trim();
            var catatan = $('#ai_catatan').val().trim();

            var jmlPg    = parseInt($('#jml-pg').val()) || 0;
            var jmlPg2   = parseInt($('#jml-pg2').val()) || 0;
            var jmlJodoh = parseInt($('#jml-jodohkan').val()) || 0;
            var jmlIsian = parseInt($('#jml-isian').val()) || 0;
            var jmlEssai = parseInt($('#jml-essai').val()) || 0;
            var total    = jmlPg + jmlPg2 + jmlJodoh + jmlIsian + jmlEssai;

            if (total <= 0) {
                swal.fire({
                    title: "Jumlah Soal Kosong",
                    text: "Silakan isi minimal salah satu jumlah soal (PG, Kompleks, Menjodohkan, Isian, atau Uraian) pada formulir bank soal terlebih dahulu.",
                    icon: "warning"
                });
                return;
            }

            if (topik === '') {
                swal.fire({
                    title: "Topik Wajib Diisi",
                    text: "Silakan masukkan topik materi soal terlebih dahulu.",
                    icon: "warning"
                });
                $('#ai_topik').focus();
                return;
            }

            var includeMedia = $('#ai_include_media').is(':checked') ? '1' : '0';
            var includeArabic = $('#ai_include_arabic').is(':checked') ? '1' : '0';

            var payload = {
                kode: $('input[name="kode"]').val().trim(),
                mapel: $('#select-mapel option:selected').text().trim(),
                level: $('#select-level').val(),
                mapel_agama: $('select[name="soal_agama"] option:selected').text().trim(),
                jml_pg: jmlPg,
                opsi_pg: $('select[name="opsi"]').val(),
                jml_kompleks: jmlPg2,
                jml_jodoh: jmlJodoh,
                jml_isian: jmlIsian,
                jml_uraian: jmlEssai,
                topik: topik,
                catatan: catatan,
                include_media: includeMedia,
                include_arabic: includeArabic
            };

            var aiTimerInterval = null;
            var aiElapsedSec = 0;
            var estSec = Math.max(10, Math.round(total * (includeMedia === '1' ? 2.2 : 1.4)));

            swal.fire({
                title: "AI sedang membuat soal...",
                html: "Sedang menyusun <b>" + total + " butir soal</b>" + (includeMedia === '1' ? " beserta gambar/grafik &amp; tabel" : "") + " sesuai format GarudaCBT."
                    + "<br><span class='badge badge-info mt-2 p-2' id='aiElapsedBadge'>Waktu berjalan: 0 detik (estimasi &plusmn;" + estSec + " detik)</span>"
                    + "<br><small class='text-muted d-block mt-1'>Mohon menunggu dan <b>jangan menutup halaman ini</b>.</small>",
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                onOpen: () => {
                    swal.showLoading();
                    aiTimerInterval = setInterval(function () {
                        aiElapsedSec++;
                        var el = document.getElementById('aiElapsedBadge');
                        if (el) {
                            el.textContent = "Waktu berjalan: " + aiElapsedSec + " detik (estimasi ±" + estSec + " detik)";
                        }
                    }, 1000);
                },
                onClose: () => {
                    if (aiTimerInterval) {
                        clearInterval(aiTimerInterval);
                        aiTimerInterval = null;
                    }
                }
            });

            var nativeXhr = null;

            $.ajax({
                url: base_url + "aigenerator/download_docx",
                type: "POST",
                data: payload,
                xhr: function () {
                    nativeXhr = new window.XMLHttpRequest();
                    return nativeXhr;
                },
                xhrFields: {
                    responseType: 'blob'
                },
                success: function (data, status, xhr) {
                    var filename = "Soal_AI_" + (payload.kode || 'BANK') + ".docx";
                    var disposition = xhr.getResponseHeader('Content-Disposition');
                    if (disposition && disposition.indexOf('filename=') !== -1) {
                        var matches = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/.exec(disposition);
                        if (matches != null && matches[1]) {
                            filename = matches[1].replace(/['"]/g, '');
                        }
                    }

                    var blob = new Blob([data], { type: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' });
                    var downloadUrl = URL.createObjectURL(blob);
                    var a = document.createElement("a");
                    a.href = downloadUrl;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(downloadUrl);

                    $('#modalAiSoal').modal('hide');

                    swal.fire({
                        title: "Soal Berhasil Dibuat!",
                        html: "File dokumen <b>" + filename + "</b> telah diunduh.<br>Anda dapat langsung mengunggahnya pada menu <b>Import Soal</b>.",
                        icon: "success",
                        confirmButtonText: "Selesai"
                    });
                },
                error: function (xhr) {
                    function showErr(rawText) {
                        var errMsg = "Gagal membuat soal. Terjadi kendala koneksi atau server.";
                        if (rawText) {
                            try {
                                var jsonRes = JSON.parse(rawText);
                                if (jsonRes && jsonRes.message) {
                                    errMsg = jsonRes.message;
                                } else {
                                    errMsg = rawText.substring(0, 300);
                                }
                            } catch (e) {
                                errMsg = rawText.substring(0, 300);
                            }
                        } else if (xhr.statusText) {
                            errMsg = xhr.statusText + " (HTTP " + xhr.status + ")";
                        }
                        swal.fire({
                            title: "Gagal Generate Soal",
                            text: errMsg,
                            icon: "error"
                        });
                    }

                    var blobResp = (nativeXhr && nativeXhr.response instanceof Blob)
                        ? nativeXhr.response
                        : (xhr.response instanceof Blob ? xhr.response : null);

                    if (blobResp) {
                        var reader = new FileReader();
                        reader.onload = function () {
                            showErr(reader.result);
                        };
                        reader.onerror = function () {
                            showErr(null);
                        };
                        reader.readAsText(blobResp);
                    } else if (xhr.responseText) {
                        showErr(xhr.responseText);
                    } else {
                        showErr(null);
                    }
                }
            });
        });
    });

</script>

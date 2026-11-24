<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><?= $judul ?></h1>
                </div>
                <div class="col-sm-6 text-right">
                    <span id="badgeAiStatus" class="badge <?= $ai_has_key || $ai_provider === 'custom' ? 'badge-success' : 'badge-danger' ?> p-2">
                        <i class="fas <?= $ai_has_key || $ai_provider === 'custom' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> mr-1"></i>
                        <?= $ai_has_key ? 'API Key Aktif (' . html_escape($ai_masked_key) . ')' : ($ai_provider === 'custom' ? 'Mode Custom / Local LLM' : 'API Key Belum Diatur') ?>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if (!$config_writable): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle mr-1"></i>
                    File <code>application/config/ai_config.php</code> tidak memiliki izin tulis (writable) oleh server web. Pastikan permission file/folder <code>application/config/</code> dapat ditulis oleh user PHP/web server.
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-8 col-12">
                    <div class="card my-shadow">
                        <div class="card-header">
                            <div class="card-title">
                                <h6 class="mb-0"><i class="fas fa-robot mr-2 text-success"></i>Konfigurasi Provider AI</h6>
                            </div>
                            <div class="card-tools">
                                <button type="button" class="btn btn-outline-info btn-sm mr-1" id="btnTestAi">
                                    <i class="fas fa-plug mr-1"></i>Tes Koneksi
                                </button>
                                <button type="button" class="btn btn-primary btn-sm" id="btnSaveAi">
                                    <i class="fas fa-save mr-1"></i>Simpan Pengaturan
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <?= form_open('', ['id' => 'formAiSettings']) ?>
                            <div class="form-group">
                                <label for="ai_provider">Provider AI <span class="text-danger">*</span></label>
                                <select id="ai_provider" name="ai_provider" class="form-control">
                                    <?php foreach ($presets as $key => $preset): ?>
                                        <option value="<?= html_escape($key) ?>" <?= $ai_provider === $key ? 'selected' : '' ?>>
                                            <?= html_escape($preset['label']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small id="providerNote" class="form-text text-muted"></small>
                            </div>

                            <div class="form-group">
                                <label for="ai_api_url">URL Endpoint API (OpenAI Chat Completions Compatible) <span class="text-danger">*</span></label>
                                <input type="url" id="ai_api_url" name="ai_api_url" class="form-control"
                                       value="<?= html_escape($ai_api_url) ?>"
                                       placeholder="https://api.mantahost.com/api/v1/ai/v1/chat/completions" required>
                                <small class="form-text text-muted">Otomatis terisi sesuai Provider yang dipilih, atau ubah manual jika menggunakan proxy/endpoint khusus.</small>
                            </div>

                            <div class="form-group">
                                <label for="ai_model">Nama Model AI <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="text" id="ai_model" name="ai_model" class="form-control"
                                           value="<?= html_escape($ai_model) ?>"
                                           placeholder="gpt-5-6-terra" required>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-success" id="btnFetchModels" title="Ambil daftar model resmi dari endpoint /models provider">
                                            <i class="fas fa-sync-alt mr-1"></i>Muat Model dari API
                                        </button>
                                    </div>
                                </div>
                                <div class="mt-2" id="modelSuggestions"></div>
                                <div class="mt-2 d-none" id="fetchedModelsBox">
                                    <small class="text-muted d-block mb-1" id="fetchedModelsLabel"></small>
                                    <div id="fetchedModelsList" style="max-height: 150px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 4px; padding: 6px;"></div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="ai_api_key">
                                    API Key
                                    <span id="apiKeyReqMark" class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="password" id="ai_api_key" name="ai_api_key" class="form-control"
                                           autocomplete="new-password"
                                           placeholder="<?= $ai_has_key ? 'Tersimpan (' . html_escape($ai_masked_key) . ') — kosongkan jika tidak ingin mengubah' : 'Masukkan API Key provider Anda' ?>">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" id="btnToggleKey" title="Tampilkan / Sembunyikan">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <small class="form-text text-muted">
                                    Demi keamanan, API Key tersimpan di server dan tidak pernah ditampilkan utuh di browser.
                                </small>
                                <?php if ($ai_has_key): ?>
                                    <div class="custom-control custom-checkbox mt-2">
                                        <input type="checkbox" class="custom-control-input" id="clear_api_key" name="clear_api_key" value="1">
                                        <label class="custom-control-label text-danger" for="clear_api_key">Hapus API Key tersimpan (khusus mode Custom/Local LLM tanpa key)</label>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group mb-0">
                                <label for="ai_timeout">Batas Waktu Tunggu / Timeout (Detik)</label>
                                <input type="number" id="ai_timeout" name="ai_timeout" class="form-control"
                                       min="30" max="600" value="<?= (int)$ai_timeout ?>">
                                <small class="form-text text-muted">Disarankan <b>180 detik</b> agar pembuatan paket soal berjumlah banyak (20–50 soal) tidak terputus.</small>
                            </div>
                            <?= form_close() ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-12">
                    <div class="card card-outline card-success my-shadow">
                        <div class="card-header">
                            <h6 class="card-title mb-0"><i class="fas fa-info-circle mr-1"></i> Dukungan Multi-Provider</h6>
                        </div>
                        <div class="card-body" style="font-size: 0.92rem;">
                            <p class="mb-2">Fitur <b>AI Question Generator (.docx)</b> mendukung semua provider AI yang menggunakan protokol <b>OpenAI Chat Completions</b>:</p>
                            <ul class="pl-3 mb-3">
                                <li><b>MantaHost AI</b> (Default — <code>gpt-5-6-terra</code>)</li>
                                <li><b>OpenAI</b> (<code>gpt-4o-mini</code>, <code>gpt-4o</code>, <code>gpt-4.1</code>)</li>
                                <li><b>Google Gemini</b> (<code>gemini-2.5-flash</code>, <code>gemini-2.5-pro</code>)</li>
                                <li><b>OpenRouter</b> (Multi-model dalam 1 API key)</li>
                                <li><b>Groq</b> &amp; <b>DeepSeek</b></li>
                                <li><b>Local / Self-Hosted LLM</b> (Ollama, LM Studio, vLLM)</li>
                            </ul>
                            <hr>
                            <p class="mb-1"><b>Cara Penggunaan oleh Guru:</b></p>
                            <ol class="pl-3 mb-0">
                                <li>Admin menyimpan API Key &amp; Provider di halaman ini.</li>
                                <li>Guru membuka <b>Bank Soal &rarr; Tambah / Edit Bank Soal</b>.</li>
                                <li>Klik tombol hijau <b>Generate Soal AI (.docx)</b>, masukkan topik materi, lalu unduh dan unggah di menu <b>Import Soal</b>.</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    const aiPresets = <?= json_encode($presets) ?>;
    let aiHasKey = <?= $ai_has_key ? 'true' : 'false' ?>;
    let aiMaskedKey = <?= json_encode($ai_masked_key) ?>;

    $(document).ready(function () {
        ajaxcsrf();

        function renderProviderUI(providerKey, applyPresetValues) {
            const p = aiPresets[providerKey] || aiPresets['custom'];
            $('#providerNote').text(p.notes || '');

            if (p.requires_api_key) {
                $('#apiKeyReqMark').show();
            } else {
                $('#apiKeyReqMark').hide();
            }

            if (applyPresetValues) {
                $('#ai_api_url').val(p.url);
                $('#ai_model').val(p.default_model);
            }

            if (!aiHasKey) {
                $('#ai_api_key').attr('placeholder', p.key_placeholder || 'Masukkan API Key');
            }

            let pillsHtml = '<small class="text-muted mr-1">Saran model:</small>';
            (p.models || []).forEach(function (m) {
                pillsHtml += '<button type="button" class="btn btn-xs btn-outline-success mr-1 mb-1 btn-pick-model" data-model="' + m + '">' + m + '</button>';
            });
            $('#modelSuggestions').html(pillsHtml);
        }

        // Render awal tanpa menimpa nilai tersimpan
        renderProviderUI($('#ai_provider').val(), false);

        // Saat admin mengganti dropdown provider, otomatis isi URL & default model preset
        $('#ai_provider').on('change', function () {
            renderProviderUI($(this).val(), true);
        });

        // Klik pill saran model
        $(document).on('click', '.btn-pick-model', function () {
            $('#ai_model').val($(this).data('model'));
        });

        // Muat daftar model resmi dari endpoint /models provider
        $('#btnFetchModels').on('click', function () {
            const btn = $(this);
            const origHtml = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Memuat...');

            $.ajax({
                url: base_url + 'aigenerator/fetch_models',
                type: 'POST',
                dataType: 'json',
                data: $('#formAiSettings').serialize(),
                success: function (res) {
                    if (res && res.status && Array.isArray(res.models) && res.models.length > 0) {
                        $('#fetchedModelsLabel').text('Daftar model tersedia dari API (' + res.models.length + ' model — klik untuk memilih):');
                        let html = '';
                        res.models.forEach(function (m) {
                            const safe = $('<div>').text(m).html();
                            html += '<button type="button" class="btn btn-xs btn-outline-primary mr-1 mb-1 btn-pick-model" data-model="' + safe + '">' + safe + '</button>';
                        });
                        $('#fetchedModelsList').html(html);
                        $('#fetchedModelsBox').removeClass('d-none');
                    } else {
                        swal.fire('Info', (res && res.message) ? res.message : 'Daftar model kosong.', 'info');
                    }
                },
                error: function (xhr) {
                    let msg = 'Gagal mengambil daftar model dari API.';
                    try {
                        const j = JSON.parse(xhr.responseText);
                        if (j && j.message) msg = j.message;
                    } catch (e) {}
                    swal.fire('Tidak Dapat Memuat Model', msg, 'warning');
                },
                complete: function () {
                    btn.prop('disabled', false).html(origHtml);
                }
            });
        });

        // Toggle show/hide API Key
        $('#btnToggleKey').on('click', function () {
            const input = $('#ai_api_key');
            const icon = $(this).find('i');
            if (input.attr('type') === 'password') {
                input.attr('type', 'text');
                icon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                input.attr('type', 'password');
                icon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });

        // Simpan pengaturan AI
        $('#btnSaveAi').on('click', function () {
            swal.fire({
                title: 'Menyimpan pengaturan...',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                onOpen: () => { swal.showLoading(); }
            });

            $.ajax({
                url: base_url + 'aigenerator/save_settings',
                type: 'POST',
                dataType: 'json',
                data: $('#formAiSettings').serialize(),
                success: function (res) {
                    if (res && res.status) {
                        aiHasKey = !!res.has_key;
                        aiMaskedKey = res.masked_key || '';
                        $('#ai_api_key').val('');
                        if (aiHasKey) {
                            $('#ai_api_key').attr('placeholder', 'Tersimpan (' + aiMaskedKey + ') — kosongkan jika tidak ingin mengubah');
                            $('#badgeAiStatus')
                                .removeClass('badge-danger').addClass('badge-success')
                                .html('<i class="fas fa-check-circle mr-1"></i>API Key Aktif (' + aiMaskedKey + ')');
                        } else if (res.provider === 'custom') {
                            $('#badgeAiStatus')
                                .removeClass('badge-danger').addClass('badge-success')
                                .html('<i class="fas fa-check-circle mr-1"></i>Mode Custom / Local LLM');
                        } else {
                            $('#badgeAiStatus')
                                .removeClass('badge-success').addClass('badge-danger')
                                .html('<i class="fas fa-exclamation-triangle mr-1"></i>API Key Belum Diatur');
                        }
                        $('#clear_api_key').prop('checked', false);

                        swal.fire({
                            title: 'Berhasil',
                            text: res.message || 'Pengaturan AI berhasil disimpan.',
                            icon: 'success'
                        });
                    } else {
                        swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan pengaturan.', 'error');
                    }
                },
                error: function (xhr) {
                    let msg = 'Gagal menyimpan pengaturan AI.';
                    try {
                        const j = JSON.parse(xhr.responseText);
                        if (j && j.message) msg = j.message;
                    } catch (e) {}
                    swal.fire('Gagal', msg, 'error');
                }
            });
        });

        // Tes koneksi ke provider AI
        $('#btnTestAi').on('click', function () {
            swal.fire({
                title: 'Menguji koneksi AI...',
                text: 'Menghubungi endpoint provider AI yang dipilih...',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                onOpen: () => { swal.showLoading(); }
            });

            $.ajax({
                url: base_url + 'aigenerator/test_connection',
                type: 'POST',
                dataType: 'json',
                data: $('#formAiSettings').serialize(),
                success: function (res) {
                    swal.fire({
                        title: 'Koneksi Berhasil!',
                        html: res.message + '<br><small class="text-muted">Jangan lupa klik <b>Simpan Pengaturan</b> agar perubahan model/provider aktif saat membuat soal.</small>',
                        icon: 'success',
                        showCancelButton: true,
                        confirmButtonText: 'Simpan Pengaturan Sekarang',
                        cancelButtonText: 'Tutup Saja'
                    }).then(function (choice) {
                        if (choice.value) {
                            $('#btnSaveAi').trigger('click');
                        }
                    });
                },
                error: function (xhr) {
                    let msg = 'Tidak dapat terhubung ke server AI.';
                    try {
                        const j = JSON.parse(xhr.responseText);
                        if (j && j.message) msg = j.message;
                    } catch (e) {}
                    swal.fire('Koneksi Gagal', msg, 'error');
                }
            });
        });
    });
</script>

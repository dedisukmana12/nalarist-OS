<?php
$logo_app    = !empty($setting->logo_kanan) ? base_url($setting->logo_kanan) : (!empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : base_url('assets/img/brand-mark.svg'));
$app_name    = !empty($setting->nama_aplikasi) ? $setting->nama_aplikasi : 'NOS';
$school_name = !empty($setting->sekolah) ? $setting->sekolah : $app_name;
$school_addr = !empty($setting->alamat) ? $setting->alamat : '';
$csrf_name   = $this->security->get_csrf_token_name();
$csrf_hash   = $this->security->get_csrf_hash();
?>
<div class="nos-auth-layout">
    <!-- Left Institutional Showcase (Desktop) -->
    <aside class="nos-auth-showcase">
        <div class="nos-auth-brand-row">
            <div class="nos-auth-logo-box">
                <img src="<?= $logo_app ?>" alt="Logo <?= html_escape($school_name) ?>" onerror="this.src='<?= base_url('assets/img/brand-mark.svg') ?>'">
            </div>
            <div>
                <div style="font-size: 1.05rem; font-weight: 700; line-height: 1.2;"><?= html_escape($app_name) ?></div>
                <div style="font-size: 0.78rem; color: rgba(236,253,245,0.85);"><?= html_escape($school_name) ?></div>
            </div>
        </div>

        <div class="nos-auth-hero">
            <div class="nos-auth-kicker">
                <?= nos_icon('sparkles', 13) ?>
                <span>Portal Akademik &amp; Asesmen Digital</span>
            </div>
            <h1>Belajar, Mengajar, dan Evaluasi Lebih Tertata.</h1>
            <p><?= $school_addr !== '' ? html_escape($school_addr) : 'Platform pembelajaran dan ujian berbasis komputer yang cepat, responsif, dan siap digunakan oleh seluruh warga sekolah.' ?></p>
            <div class="nos-auth-pills">
                <span class="nos-auth-pill"><?= nos_icon('graduation', 15) ?> Ujian CBT Stabil</span>
                <span class="nos-auth-pill"><?= nos_icon('book-open', 15) ?> E-Learning &amp; Tugas</span>
                <span class="nos-auth-pill"><?= nos_icon('chart', 15) ?> Rapor &amp; Analisis</span>
            </div>
        </div>

        <div style="font-size: 0.78rem; color: rgba(236, 253, 245, 0.78);">
            &copy; <?= date('Y') ?> <?= html_escape($school_name) ?>
        </div>
    </aside>

    <!-- Right Form Pane -->
    <main class="nos-auth-form-pane">
        <!-- Compact Brand Header (Mobile/Tablet) -->
        <div class="nos-auth-mobile-brand">
            <div class="nos-auth-logo-box mb-2" style="border: 1px solid var(--nos-border); box-shadow: var(--nos-shadow-sm);">
                <img src="<?= $logo_app ?>" alt="Logo <?= html_escape($school_name) ?>" onerror="this.src='<?= base_url('assets/img/brand-mark.svg') ?>'">
            </div>
            <h2 style="font-size: 1.2rem; font-weight: 700; margin: 0 0 2px;"><?= html_escape($app_name) ?></h2>
            <p class="text-muted mb-0" style="font-size: 0.8rem;"><?= html_escape($school_name) ?></p>
        </div>

        <div class="nos-auth-card">
            <!-- Panel 1: Standard Multi-Identifier Login -->
            <div id="login-pane">
                <div class="mb-4">
                    <h2 style="font-size: 1.35rem; font-weight: 700; margin: 0 0 4px;">Selamat Datang</h2>
                    <p class="text-muted mb-0" style="font-size: 0.85rem;">Masuk dengan Username, Email, atau No. HP Anda.</p>
                </div>

                <div id="infoMessage" class="nos-auth-status<?= !empty($message) ? ' is-visible is-info' : '' ?>"><?= $message ?></div>

                <?= form_open("auth/cek_login", array('id' => 'login')); ?>

                <div class="nos-auth-field">
                    <label for="identity">Username / Email / No. HP</label>
                    <div class="nos-auth-input-wrap">
                        <span class="nos-auth-input-icon"><?= nos_icon('user', 17) ?></span>
                        <?= form_input($identity, '', 'required autocomplete="username"'); ?>
                    </div>
                    <div class="help-block text-danger small mt-1"></div>
                </div>

                <div class="nos-auth-field">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="password" class="mb-0">Kata Sandi</label>
                        <a href="#" id="open-forgot-btn" style="font-size: 0.78rem; font-weight: 600; color: var(--nos-primary);">Lupa kata sandi?</a>
                    </div>
                    <div class="nos-auth-input-wrap">
                        <span class="nos-auth-input-icon"><?= nos_icon('key', 17) ?></span>
                        <?= form_input($password, '', 'required autocomplete="current-password"'); ?>
                        <button type="button" id="toggle-password-btn" class="nos-auth-eye" aria-label="Tampilkan Password">
                            <span id="toggle-password" class="fas fa-eye-slash"></span>
                        </button>
                    </div>
                    <div class="help-block text-danger small mt-1"></div>
                </div>

                <label class="nos-switch-row" for="cbt-only">
                    <div>
                        <div style="font-size: 0.84rem; font-weight: 600; color: var(--nos-text);">Mode Login CBT</div>
                        <div style="font-size: 0.72rem; color: var(--nos-text-muted);">Langsung fokus ke menu Ujian / Penilaian</div>
                    </div>
                    <span class="nos-switch">
                        <input type="checkbox" id="cbt-only" name="cbt-only" value="1" checked="checked"/>
                        <span class="nos-switch-slider"></span>
                    </span>
                </label>

                <?= form_submit('submit', lang('login_submit_btn'), array('id' => 'submit', 'class' => 'btn btn-primary nos-auth-submit')); ?>

                <?= form_close(); ?>

                <div class="text-center mt-3 pt-3" style="border-top: 1px solid var(--nos-divider); font-size: 0.82rem;">
                    <span class="text-muted">Orang Tua / Wali Siswa?</span>
                    <a href="<?= base_url('orangtua/aktivasi') ?>" class="font-weight-bold ml-1" style="color: var(--nos-primary);">
                        Aktivasi Akun via No. HP &rarr;
                    </a>
                </div>
            </div>

            <!-- Panel 2: Forgot Password (WhatsApp OTP / Email OTP) -->
            <div id="forgot-pane" style="display: none;">
                <div class="mb-3">
                    <h2 style="font-size: 1.25rem; font-weight: 700; margin: 0 0 4px;">Reset Kata Sandi</h2>
                    <p class="text-muted mb-0" style="font-size: 0.82rem;">Pulihkan akun Anda melalui OTP WhatsApp atau Email terdaftar.</p>
                </div>

                <div id="forgotMessage" class="nos-auth-status"></div>

                <!-- Step 1: Lookup -->
                <div id="forgot-step-1">
                    <div class="nos-auth-field">
                        <label for="forgot-identity">Username / Email / No. HP</label>
                        <div class="nos-auth-input-wrap">
                            <span class="nos-auth-input-icon"><?= nos_icon('user', 17) ?></span>
                            <input type="text" id="forgot-identity" class="form-control" placeholder="Masukkan Username, Email, atau No. HP">
                        </div>
                    </div>
                    <button type="button" id="forgot-lookup-btn" class="btn btn-primary nos-auth-submit">Cari Akun</button>
                </div>

                <!-- Step 2: Choose channel -->
                <div id="forgot-step-2" style="display: none;">
                    <div class="mb-2" style="font-size: 0.82rem; color: var(--nos-text-muted);">
                        Pilih metode pengiriman kode verifikasi untuk <strong id="forgot-display-name"></strong>:
                    </div>
                    <div id="forgot-channels" class="mb-3"></div>
                    <button type="button" id="forgot-back-1" class="btn btn-outline-secondary btn-sm btn-block">Ganti Akun</button>
                </div>

                <!-- Step 3: Verify OTP + New Password -->
                <div id="forgot-step-3" style="display: none;">
                    <div class="nos-auth-field">
                        <label for="forgot-code">Kode Verifikasi (6 Digit)</label>
                        <input type="text" id="forgot-code" class="form-control text-center font-weight-bold" maxlength="6" inputmode="numeric" placeholder="000000" style="letter-spacing: 0.35em; font-size: 1.1rem;">
                    </div>
                    <div class="nos-auth-field">
                        <label for="forgot-new-password">Kata Sandi Baru</label>
                        <input type="password" id="forgot-new-password" class="form-control" minlength="6" placeholder="Minimal 6 karakter" autocomplete="new-password">
                    </div>
                    <div class="nos-auth-field">
                        <label for="forgot-confirm-password">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" id="forgot-confirm-password" class="form-control" minlength="6" placeholder="Ulangi kata sandi baru" autocomplete="new-password">
                    </div>
                    <button type="button" id="forgot-verify-btn" class="btn btn-primary nos-auth-submit">Simpan Kata Sandi Baru</button>
                    <button type="button" id="forgot-back-2" class="btn btn-outline-secondary btn-sm btn-block mt-2">Kirim Ulang / Ganti Metode</button>
                </div>

                <div class="text-center mt-3 pt-3" style="border-top: 1px solid var(--nos-divider); font-size: 0.82rem;">
                    <a href="#" id="close-forgot-btn" class="font-weight-bold" style="color: var(--nos-primary);">&larr; Kembali ke Halaman Masuk</a>
                </div>
            </div>
        </div>

        <div class="text-center text-muted mt-3 d-lg-none" style="font-size: 0.78rem;">
            &copy; <?= date('Y') ?> <strong><?= html_escape($school_name) ?></strong>
        </div>
    </main>
</div>

<script type="text/javascript">
    let base_url = '<?= base_url(); ?>';
    let csrfName = '<?= html_escape($csrf_name) ?>';
    let csrfToken = '<?= html_escape($csrf_hash) ?>';

    $(document).ready(function () {
        function syncCsrf(data) {
            if (data && data.csrf_token) {
                csrfToken = data.csrf_token;
                if (data.csrf_name) csrfName = data.csrf_name;
                $('form#login input[name="' + csrfName + '"]').val(csrfToken);
            }
        }

        function setStatus(selector, type, text) {
            var box = $(selector);
            box.removeClass('is-visible is-info is-success is-danger').text('');
            if (text) {
                box.addClass('is-visible is-' + type).text(text);
            }
        }

        function showForgotPane(show) {
            if (show) {
                $('#login-pane').hide();
                $('#forgot-pane').show();
                $('#forgot-step-1').show();
                $('#forgot-step-2, #forgot-step-3').hide();
                setStatus('#forgotMessage', '', '');
                var typed = $('#identity').val();
                if (typed && !$('#forgot-identity').val()) $('#forgot-identity').val(typed);
                $('#forgot-identity').focus();
            } else {
                $('#forgot-pane').hide();
                $('#login-pane').show();
                $('#identity').focus();
            }
        }

        <?php if (!empty($open_forgot)): ?>
        showForgotPane(true);
        <?php endif; ?>

        $('#open-forgot-btn').on('click', function (e) { e.preventDefault(); showForgotPane(true); });
        $('#close-forgot-btn').on('click', function (e) { e.preventDefault(); showForgotPane(false); });
        $('#forgot-back-1').on('click', function () { $('#forgot-step-2, #forgot-step-3').hide(); $('#forgot-step-1').show(); setStatus('#forgotMessage', '', ''); });
        $('#forgot-back-2').on('click', function () { $('#forgot-step-3').hide(); $('#forgot-step-2').show(); setStatus('#forgotMessage', '', ''); });

        $('form#login input').on('input change', function () {
            $(this).closest('.nos-auth-field').find('.help-block').text('');
        });

        $('form#login').on('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            setStatus('#infoMessage', 'info', 'Memeriksa akun Anda...');
            var btnsubmit = $('#submit');
            btnsubmit.attr('disabled', 'disabled').val('Mohon tunggu...');

            const arrForm = $(this).serializeArray();
            const cbtOnly = arrForm.find(function (obj) { return obj.name === 'cbt-only'; });
            localStorage.setItem('nos.cbtMode', cbtOnly !== undefined ? '1' : '0');

            $.ajax({
                url: $(this).attr('action'),
                type: 'POST',
                data: $(this).serialize(),
                success: function (data) {
                    syncCsrf(data);
                    setStatus('#infoMessage', '', '');
                    btnsubmit.removeAttr('disabled').val('<?= html_escape(lang('login_submit_btn')) ?>');
                    if (data.status) {
                        setStatus('#infoMessage', 'success', 'Login berhasil, mengalihkan...');
                        const isLogin = localStorage.getItem('nos.cbtMode');
                        const isCbtMode = isLogin ? isLogin === '1' : false;
                        let go = base_url + data.url;
                        if (data.role === 'orangtua') {
                            go = base_url + 'orangtua';
                        } else if (isCbtMode && data.role === 'siswa') {
                            go = base_url + 'siswa/cbt';
                        }
                        window.location.href = go;
                    } else {
                        if (data.invalid) {
                            $.each(data.invalid, function (key, val) {
                                $('[name="' + key + '"]').closest('.nos-auth-field').find('.help-block').text(val || '');
                            });
                        }
                        if (data.failed) {
                            setStatus('#infoMessage', 'danger', data.failed);
                        }
                    }
                },
                error: function (xhr) {
                    if (xhr.responseJSON) syncCsrf(xhr.responseJSON);
                    btnsubmit.removeAttr('disabled').val('<?= html_escape(lang('login_submit_btn')) ?>');
                    setStatus('#infoMessage', 'danger', (xhr.responseJSON && xhr.responseJSON.failed) || 'Gagal terhubung ke server. Coba muat ulang halaman.');
                }
            });
        });

        $('#forgot-lookup-btn').on('click', function () {
            var identity = $.trim($('#forgot-identity').val());
            if (!identity) { setStatus('#forgotMessage', 'danger', 'Masukkan Username, Email, atau No. HP Anda.'); return; }
            var btn = $(this).attr('disabled', 'disabled').text('Mencari...');
            setStatus('#forgotMessage', 'info', 'Memeriksa saluran pemulihan akun...');
            var payload = { identity: identity };
            payload[csrfName] = csrfToken;

            $.ajax({
                url: base_url + 'auth/forgot_lookup',
                type: 'POST',
                data: payload,
                success: function (data) {
                    syncCsrf(data);
                    btn.removeAttr('disabled').text('Cari Akun');
                    if (!data.ok) {
                        setStatus('#forgotMessage', 'danger', data.message || 'Akun tidak ditemukan.');
                        return;
                    }
                    setStatus('#forgotMessage', '', '');
                    $('#forgot-display-name').text(data.display_name || identity);
                    var wrap = $('#forgot-channels').empty();
                    $.each(data.channels || [], function (_, ch) {
                        var b = $('<button type="button" class="btn btn-outline-primary btn-block text-left mb-2 d-flex justify-content-between align-items-center"></button>');
                        b.append($('<span></span>').text(ch.label));
                        b.append($('<small class="font-weight-bold"></small>').text(ch.masked));
                        b.on('click', function () { requestOtp(identity, ch.channel, b); });
                        wrap.append(b);
                    });
                    $('#forgot-step-1').hide();
                    $('#forgot-step-2').show();
                },
                error: function (xhr) {
                    if (xhr.responseJSON) syncCsrf(xhr.responseJSON);
                    btn.removeAttr('disabled').text('Cari Akun');
                    setStatus('#forgotMessage', 'danger', (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal mencari akun.');
                }
            });
        });

        function requestOtp(identity, channel, btnEl) {
            btnEl.attr('disabled', 'disabled');
            setStatus('#forgotMessage', 'info', 'Mengirim kode verifikasi...');
            var payload = { identity: identity, channel: channel };
            payload[csrfName] = csrfToken;

            $.ajax({
                url: base_url + 'auth/forgot_request',
                type: 'POST',
                data: payload,
                success: function (data) {
                    syncCsrf(data);
                    btnEl.removeAttr('disabled');
                    if (!data.ok) {
                        setStatus('#forgotMessage', 'danger', data.message || 'Gagal mengirim kode.');
                        return;
                    }
                    setStatus('#forgotMessage', 'success', data.message);
                    $('#forgot-code, #forgot-new-password, #forgot-confirm-password').val('');
                    $('#forgot-step-2').hide();
                    $('#forgot-step-3').show();
                    $('#forgot-code').focus();
                },
                error: function (xhr) {
                    if (xhr.responseJSON) syncCsrf(xhr.responseJSON);
                    btnEl.removeAttr('disabled');
                    setStatus('#forgotMessage', 'danger', (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal mengirim kode verifikasi.');
                }
            });
        }

        $('#forgot-verify-btn').on('click', function () {
            var identity = $.trim($('#forgot-identity').val());
            var code = $.trim($('#forgot-code').val());
            var newPassword = $('#forgot-new-password').val();
            var confirmPassword = $('#forgot-confirm-password').val();
            if (code.length !== 6) { setStatus('#forgotMessage', 'danger', 'Masukkan 6 digit kode verifikasi.'); return; }
            if (newPassword.length < 6) { setStatus('#forgotMessage', 'danger', 'Kata sandi baru minimal 6 karakter.'); return; }
            if (newPassword !== confirmPassword) { setStatus('#forgotMessage', 'danger', 'Konfirmasi kata sandi tidak cocok.'); return; }

            var btn = $(this).attr('disabled', 'disabled').text('Memverifikasi...');
            setStatus('#forgotMessage', 'info', 'Memverifikasi kode dan memperbarui kata sandi...');
            var payload = { identity: identity, code: code, new_password: newPassword, confirm_password: confirmPassword };
            payload[csrfName] = csrfToken;

            $.ajax({
                url: base_url + 'auth/forgot_verify',
                type: 'POST',
                data: payload,
                success: function (data) {
                    syncCsrf(data);
                    btn.removeAttr('disabled').text('Simpan Kata Sandi Baru');
                    if (!data.ok) {
                        setStatus('#forgotMessage', 'danger', data.message || 'Verifikasi gagal.');
                        return;
                    }
                    showForgotPane(false);
                    $('#identity').val(identity);
                    $('#password').val('').focus();
                    setStatus('#infoMessage', 'success', data.message);
                },
                error: function (xhr) {
                    if (xhr.responseJSON) syncCsrf(xhr.responseJSON);
                    btn.removeAttr('disabled').text('Simpan Kata Sandi Baru');
                    setStatus('#forgotMessage', 'danger', (xhr.responseJSON && xhr.responseJSON.message) || 'Verifikasi gagal.');
                }
            });
        });

        $('#toggle-password-btn').on('click', function () {
            const type = $('#password').attr('type') === 'password' ? 'text' : 'password';
            $('#password').attr('type', type);
            $('#toggle-password').toggleClass('fa-eye-slash fa-eye');
        });
    });
</script>

<?php
$logo_app    = !empty($setting->logo_kanan) ? base_url($setting->logo_kanan) : (!empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : base_url('assets/img/brand-mark.svg'));
$app_name    = !empty($setting->nama_aplikasi) ? $setting->nama_aplikasi : 'NOS';
$school_name = !empty($setting->sekolah) ? $setting->sekolah : $app_name;
$school_addr = !empty($setting->alamat) ? $setting->alamat : '';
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
            <div class="mb-4">
                <h2 style="font-size: 1.35rem; font-weight: 700; margin: 0 0 4px;">Selamat Datang</h2>
                <p class="text-muted mb-0" style="font-size: 0.85rem;">Masuk dengan username dan password akun Anda.</p>
            </div>

            <div id="infoMessage" class="nos-auth-status<?= !empty($message) ? ' is-visible is-info' : '' ?>"><?= $message ?></div>

            <?= form_open("auth/cek_login", array('id' => 'login')); ?>

            <div class="nos-auth-field">
                <label for="identity">Username / NIS / No. HP</label>
                <div class="nos-auth-input-wrap">
                    <span class="nos-auth-input-icon"><?= nos_icon('user', 17) ?></span>
                    <?= form_input($identity, '', 'required autocomplete="username"'); ?>
                </div>
                <div class="help-block text-danger small mt-1"></div>
            </div>

            <div class="nos-auth-field">
                <label for="password">Password</label>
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

        <div class="text-center text-muted mt-3 d-lg-none" style="font-size: 0.78rem;">
            &copy; <?= date('Y') ?> <strong><?= html_escape($school_name) ?></strong>
        </div>
    </main>
</div>

<script type="text/javascript">
    let base_url = '<?= base_url(); ?>';

    $(document).ready(function () {
        function setStatus(type, text) {
            var box = $('#infoMessage');
            box.removeClass('is-visible is-info is-success is-danger').text('');
            if (text) {
                box.addClass('is-visible is-' + type).text(text);
            }
        }

        $('form#login input').on('input change', function () {
            $(this).closest('.nos-auth-field').find('.help-block').text('');
        });

        $('form#login').on('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            setStatus('info', 'Memeriksa akun Anda...');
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
                    setStatus('', '');
                    btnsubmit.removeAttr('disabled').val('<?= html_escape(lang('login_submit_btn')) ?>');
                    if (data.status) {
                        setStatus('success', 'Login berhasil, mengalihkan...');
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
                            setStatus('danger', data.failed);
                        }
                    }
                },
                error: function () {
                    btnsubmit.removeAttr('disabled').val('<?= html_escape(lang('login_submit_btn')) ?>');
                    setStatus('danger', 'Gagal terhubung ke server. Coba muat ulang halaman.');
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

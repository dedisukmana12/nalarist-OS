<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$logo_app    = !empty($setting->logo_kanan) ? base_url($setting->logo_kanan) : (!empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : base_url('assets/img/brand-mark.svg'));
$app_name    = !empty($setting->nama_aplikasi) ? $setting->nama_aplikasi : 'NOS';
$school_name = !empty($setting->sekolah) ? $setting->sekolah : $app_name;
?>
<div class="nos-auth-layout">
    <aside class="nos-auth-showcase">
        <div class="nos-auth-brand-row">
            <div class="nos-auth-logo-box">
                <img src="<?= $logo_app ?>" alt="Logo <?= html_escape($school_name) ?>" onerror="this.src='<?= base_url('assets/img/brand-mark.svg') ?>'">
            </div>
            <div>
                <div style="font-size: 1.05rem; font-weight: 700; line-height: 1.2;"><?= html_escape($app_name) ?> Parent</div>
                <div style="font-size: 0.78rem; color: rgba(236,253,245,0.85);"><?= html_escape($school_name) ?></div>
            </div>
        </div>

        <div class="nos-auth-hero">
            <div class="nos-auth-kicker">
                <?= nos_icon('sparkles', 13) ?>
                <span>Portal Pemantauan Orang Tua / Wali</span>
            </div>
            <h1>Pantau Perkembangan Belajar Anak dengan Mudah.</h1>
            <p>Aktifkan akun menggunakan Nomor HP yang terdaftar di data sekolah dan NIS/NISN ananda untuk memantau jadwal, kehadiran, tugas, ujian, dan pengumuman sekolah.</p>
            <div class="nos-auth-pills">
                <span class="nos-auth-pill"><?= nos_icon('user-check', 15) ?> Verifikasi No. HP</span>
                <span class="nos-auth-pill"><?= nos_icon('users', 15) ?> Multi-Anak</span>
                <span class="nos-auth-pill"><?= nos_icon('shield', 15) ?> Aman &amp; Terisolasi</span>
            </div>
        </div>

        <div style="font-size: 0.78rem; color: rgba(236, 253, 245, 0.78);">
            &copy; <?= date('Y') ?> <?= html_escape($school_name) ?>
        </div>
    </aside>

    <main class="nos-auth-form-pane">
        <div class="nos-auth-mobile-brand">
            <div class="nos-auth-logo-box mb-2" style="border: 1px solid var(--nos-border); box-shadow: var(--nos-shadow-sm);">
                <img src="<?= $logo_app ?>" alt="Logo <?= html_escape($school_name) ?>" onerror="this.src='<?= base_url('assets/img/brand-mark.svg') ?>'">
            </div>
            <h2 style="font-size: 1.2rem; font-weight: 700; margin: 0 0 2px;"><?= html_escape($app_name) ?> Parent</h2>
            <p class="text-muted mb-0" style="font-size: 0.8rem;"><?= html_escape($school_name) ?></p>
        </div>

        <div class="nos-auth-card">
            <div class="mb-3">
                <h2 style="font-size: 1.3rem; font-weight: 700; margin: 0 0 4px;">Aktivasi Akun Orang Tua</h2>
                <p class="text-muted mb-0" style="font-size: 0.83rem;">Masukkan Nomor HP orang tua/wali yang tercatat di sekolah dan NIS/NISN anak.</p>
            </div>

            <div id="aktivasiMsg" class="nos-auth-status"></div>

            <?= form_open('orangtua/proses_aktivasi', ['id' => 'formAktivasiOrtu']) ?>
                <div class="nos-auth-field">
                    <label for="phone">Nomor HP Orang Tua / Wali</label>
                    <div class="nos-auth-input-wrap">
                        <span class="nos-auth-input-icon"><?= nos_icon('user', 17) ?></span>
                        <input type="tel" class="form-control" id="phone" name="phone" placeholder="Contoh: 081234567890" required autocomplete="tel">
                    </div>
                </div>

                <div class="nos-auth-field">
                    <label for="nis_nisn">NIS atau NISN Anak</label>
                    <div class="nos-auth-input-wrap">
                        <span class="nos-auth-input-icon"><?= nos_icon('id-card', 17) ?></span>
                        <input type="text" class="form-control" id="nis_nisn" name="nis_nisn" placeholder="Masukkan NIS atau NISN anak" required>
                    </div>
                </div>

                <div class="nos-auth-field">
                    <label for="tanggal_lahir">Tanggal Lahir Anak <span class="text-muted font-weight-normal">(jika terdata di sekolah)</span></label>
                    <div class="nos-auth-input-wrap">
                        <span class="nos-auth-input-icon"><?= nos_icon('calendar', 17) ?></span>
                        <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir">
                    </div>
                </div>

                <div class="nos-auth-field">
                    <label for="password">Buat Password Baru</label>
                    <div class="nos-auth-input-wrap">
                        <span class="nos-auth-input-icon"><?= nos_icon('key', 17) ?></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Minimal 6 karakter" required minlength="6" autocomplete="new-password">
                    </div>
                </div>

                <div class="nos-auth-field">
                    <label for="password_confirm">Konfirmasi Password</label>
                    <div class="nos-auth-input-wrap">
                        <span class="nos-auth-input-icon"><?= nos_icon('key', 17) ?></span>
                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" placeholder="Ulangi password" required minlength="6" autocomplete="new-password">
                    </div>
                </div>

                <button type="submit" id="btnAktivasi" class="btn btn-primary nos-auth-submit">
                    Aktifkan Akun Orang Tua
                </button>
            <?= form_close() ?>

            <div class="text-center mt-3" style="font-size: 0.83rem;">
                Sudah punya akun? <a href="<?= base_url('auth') ?>" class="font-weight-bold" style="color: var(--nos-primary);">Kembali ke Login</a>
            </div>
        </div>
    </main>
</div>

<script>
$(function () {
    function showMsg(type, text) {
        var box = $('#aktivasiMsg');
        box.removeClass('is-visible is-info is-success is-danger').text('');
        if (text) box.addClass('is-visible is-' + type).text(text);
    }

    $('#formAktivasiOrtu').on('submit', function (e) {
        e.preventDefault();
        var $btn = $('#btnAktivasi');
        $btn.prop('disabled', true).text('Memverifikasi data...');
        showMsg('info', 'Mencocokkan nomor HP dengan data siswa...');

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize(),
            success: function (res) {
                $btn.prop('disabled', false).text('Aktifkan Akun Orang Tua');
                if (res && res.status) {
                    showMsg('success', res.message || 'Aktivasi berhasil!');
                    setTimeout(function () {
                        window.location.href = res.redirect || '<?= base_url('auth') ?>';
                    }, 1500);
                } else {
                    showMsg('danger', (res && res.message) ? res.message : 'Aktivasi gagal.');
                }
            },
            error: function () {
                $btn.prop('disabled', false).text('Aktifkan Akun Orang Tua');
                showMsg('danger', 'Gagal terhubung ke server. Silakan coba lagi.');
            }
        });
    });
});
</script>

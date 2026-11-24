<div class="ej-login-wrapper">
    <div class="ej-login-school">
        <?php
        $logo_app = $setting->logo_kanan == null ? base_url() . 'assets/img/favicon.png' : base_url() . $setting->logo_kanan;
        ?>
        <div class="ej-login-logo-ring">
            <img src="<?= $logo_app ?>" alt="Logo <?= html_escape($setting->sekolah ?? $setting->nama_aplikasi) ?>">
        </div>
        <h1><?= html_escape($setting->nama_aplikasi) ?></h1>
        <p><?= html_escape($setting->alamat) ?></p>
    </div>

    <div class="card ej-login-card">
        <div class="card-body">
            <div class="ej-login-title">Selamat Datang</div>
            <div class="ej-login-subtitle">Silakan masuk menggunakan akun Anda</div>
            <div id="infoMessage"><?php echo $message; ?></div>

            <?= form_open("auth/cek_login", array('id' => 'login')); ?>
            <div class="input-group has-feedback">
                <div class="input-group-prepend">
                    <div class="input-group-text">
                        <span class="fas fa-user"></span>
                    </div>
                </div>
                <?= form_input($identity, '', 'required autocomplete="username"'); ?>
                <div class="help-block"></div>
            </div>
            <div class="input-group has-feedback has-append">
                <div class="input-group-prepend">
                    <div class="input-group-text">
                        <span class="fas fa-lock"></span>
                    </div>
                </div>
                <?= form_input($password, '', 'required autocomplete="current-password"'); ?>
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span id="toggle-password" class="fas fa-eye-slash" style="cursor: pointer"></span>
                    </div>
                </div>
                <div class="help-block"></div>
            </div>
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="icheck-emerald icheck-success">
                    <input type='checkbox' id="cbt-only" name='cbt-only'
                           value='1' checked="checked"/>
                    <label for="cbt-only">Mode Login CBT</label>
                </div>
            </div>
            <div>
                <?= form_submit('submit', lang('login_submit_btn'), array('id' => 'submit', 'class' => 'btn btn-primary btn-block ej-login-btn')); ?>
            </div>
            <?= form_close(); ?>
        </div>
    </div>

    <div class="ej-login-footer">
        <strong><?= !empty($setting->sekolah) ? html_escape($setting->sekolah) : html_escape($setting->nama_aplikasi) ?></strong>
    </div>
</div>

<script type="text/javascript">
    let base_url = '<?=base_url();?>';

    $(document).ready(function(){
        $('form#login input').on('change', function(){
            $(this).parent().removeClass('has-error');
            $(this).next().next().text('');
        });

        $('form#login').on('submit', function(e){
            e.preventDefault();
            e.stopImmediatePropagation();

            var infobox = $('#infoMessage');
            infobox.addClass('info-box align-items-center justify-content-center bg-gradient-info').text('Memeriksa akun...');

            var btnsubmit = $('#submit');
            btnsubmit.attr('disabled', 'disabled').val('Mohon tunggu...');

            const arrForm = $(this).serializeArray()
            const cbtOnly = arrForm.find(function (obj) {
                return obj.name === 'cbt-only'
            })
            localStorage.setItem('garudaCBT.login', cbtOnly !== undefined ? '1' : '0')

            $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: $(this).serialize(),
            success: function(data){
                infobox.removeAttr('class').text('');
                btnsubmit.removeAttr('disabled').val('Login');
                if(data.status){
                    infobox.addClass('info-box align-items-center justify-content-center bg-gradient-success').text('Login Sukses');

                    const isLogin = localStorage.getItem('garudaCBT.login')
                    const isCbtMode = isLogin ? isLogin === '1' : false
                    let go = base_url + data.url;
                    if (isCbtMode && data.role === 'siswa') {
                        go = 'siswa/cbt'
                    }
                    window.location.href = go;
                }else{
                    if(data.invalid){
                        $.each(data.invalid, function(key, val){
                        $('[name="'+key+'"]').parent().addClass('has-error');
                        $('[name="'+key+'"]').next().next().text(val);
                        if(val == ''){
                            $('[name="'+key+'"]').parent().removeClass('has-error');
                            $('[name="'+key+'"]').next().next().text('');
                        }
                        });
                    }
                        if(data.failed){
                            infobox.addClass('info-box align-items-center justify-content-center bg-gradient-danger').text(data.failed);
                        }
                    }
                }
            });
        });

        $('#toggle-password').on('click', function (e) {
            const type = $('#password').attr('type') === 'password' ? 'text' : 'password';
            $('#password').attr('type', type);
            $(this).toggleClass('fa-eye-slash fa-eye');
        });
    });
</script>

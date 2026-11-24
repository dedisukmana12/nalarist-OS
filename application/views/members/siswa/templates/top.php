<div class="info-box bg-transparent shadow-none siswa-profile-bar align-items-center">
    <img class="avatar" src="<?= base_url($siswa->foto) ?>" width="68" height="68" alt="Foto Siswa">
    <div class="info-box-content ml-2">
        <h5 class="info-box-text text-white text-wrap mb-0"><b><?= html_escape($siswa->nama) ?></b></h5>
        <span class="info-box-text text-white" style="font-size: 0.85rem; opacity: 0.92;"><?= html_escape($siswa->nis) ?> &bull; <?= html_escape($siswa->nama_kelas) ?></span>
    </div>
</div>

<script>
    $(`.avatar`).each(function () {
        $(this).on("error", function () {
            var src = $(this).attr('src').replace('profiles', 'foto_siswa');
            $(this).attr("src", src);
            $(this).on("error", function () {
                $(this).attr("src", base_url + 'assets/img/siswa.png');
            });

        });
    });
</script>

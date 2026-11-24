<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<main class="nos-parent-body">
    <div class="container">
        <div class="mb-3">
            <h2 class="font-weight-bold mb-0" style="font-size: 1.2rem;">Pengumuman Sekolah</h2>
            <p class="text-muted small mb-0">Informasi resmi terbaru dari sekolah untuk orang tua dan siswa.</p>
        </div>

        <?php if (empty($announcements)): ?>
            <div class="card">
                <div class="card-body text-center py-5 text-muted">
                    <div class="mb-2"><?= nos_icon('megaphone', 32) ?></div>
                    Belum ada pengumuman sekolah saat ini.
                </div>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column" style="gap: 0.85rem;">
                <?php foreach ($announcements as $ann): ?>
                    <div class="card mb-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 0.4rem;">
                                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                                    <span class="nos-kpi-icon tone-emerald" style="width: 32px; height: 32px;">
                                        <?= nos_icon('megaphone', 15) ?>
                                    </span>
                                    <span class="font-weight-bold" style="font-size: 0.9rem;">
                                        <?= html_escape(trim(($ann->first_name ?? '') . ' ' . ($ann->last_name ?? '')) ?: 'Sekolah') ?>
                                    </span>
                                </div>
                                <span class="badge badge-primary"><?= html_escape($ann->tanggal ?? '') ?></span>
                            </div>
                            <div style="font-size: 0.9rem; line-height: 1.65; color: var(--nos-text);">
                                <?= nl2br(html_escape(strip_tags((string)$ann->text))) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php if (!empty($has_more)): ?>
<div class="text-center my-3">
    <button type="button"
        class="btn btn-outline-primary"
        data-load-more
        data-url="<?= html_escape($load_more_url); ?>"
        data-container="<?= html_escape($load_more_container ?? '#loadMoreRows'); ?>"
        data-loading="<?= html_escape($load_more_loading ?? '#loadMoreLoading'); ?>"
        data-end="<?= html_escape($load_more_end ?? '#loadMoreEnd'); ?>"
        data-offset="<?= (int) ($next_offset ?? 10); ?>"
        data-limit="<?= (int) ($load_more_limit ?? 10); ?>"
        data-date="<?= html_escape($filter_tanggal ?? ''); ?>">
        <i class="fas fa-plus mr-1"></i> Muat Data Berikutnya
    </button>
    <div id="loadMoreLoading" class="text-muted small mt-2" style="display:none;">
        <i class="fas fa-spinner fa-spin mr-1"></i> Memuat data...
    </div>
    <div id="loadMoreEnd" class="text-muted small mt-2" style="display:none;">
        Semua data telah ditampilkan.
    </div>
</div>
<?php else: ?>
<div id="loadMoreEnd" class="text-muted small text-center my-3">
    Semua data telah ditampilkan.
</div>
<?php endif; ?>

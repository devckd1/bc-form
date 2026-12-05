<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$total_rows = (int) ($total_rows ?? 0);
$per_page = max(1, (int) ($per_page ?? 10));
$current_page = max(1, (int) ($current_page ?? 1));
$total_pages = max(1, (int) ($total_pages ?? ceil($total_rows / $per_page)));

if ($total_rows > 0):
    $query_params = $_GET;
    unset($query_params['page'], $query_params['per_page']);

    $make_page_url = function ($page) use ($query_params) {
        $params = $query_params;
        $params['page'] = $page;
        return current_url() . '?' . http_build_query($params);
    };

    $start_page = max(2, $current_page - 1);
    $end_page = min($total_pages - 1, $current_page + 1);

    if ($current_page <= 2) {
        $end_page = min($total_pages - 1, 3);
    }
    if ($current_page >= $total_pages - 1) {
        $start_page = max(2, $total_pages - 2);
    }
?>
<div class="d-flex justify-content-between align-items-center flex-wrap mt-3">
    <small class="text-muted mb-2">
        Menampilkan <?= (($current_page - 1) * $per_page) + 1; ?>
        sampai <?= min($current_page * $per_page, $total_rows); ?>
        dari <?= $total_rows; ?> data
    </small>

    <nav class="bc-server-pagination" aria-label="Pagination data">
        <ul class="pagination pagination-sm mb-2">
            <li class="page-item <?= $current_page <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="<?= $make_page_url(max(1, $current_page - 1)); ?>">Sebelumnya</a>
            </li>

            <li class="page-item <?= $current_page === 1 ? 'active' : ''; ?>">
                <a class="page-link" href="<?= $make_page_url(1); ?>">1</a>
            </li>

            <?php if ($start_page > 2): ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
            <?php endif; ?>

            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <li class="page-item <?= $i === $current_page ? 'active' : ''; ?>">
                    <a class="page-link" href="<?= $make_page_url($i); ?>"><?= $i; ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($end_page < $total_pages - 1): ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
            <?php endif; ?>

            <?php if ($total_pages > 1): ?>
                <li class="page-item <?= $current_page === $total_pages ? 'active' : ''; ?>">
                    <a class="page-link" href="<?= $make_page_url($total_pages); ?>"><?= $total_pages; ?></a>
                </li>
            <?php endif; ?>

            <li class="page-item <?= $current_page >= $total_pages ? 'disabled' : ''; ?>">
                <a class="page-link" href="<?= $make_page_url(min($total_pages, $current_page + 1)); ?>">Selanjutnya</a>
            </li>
        </ul>
    </nav>
</div>

<div id="bcPaginationLoading" class="bc-pagination-loading">
    <div class="bc-pagination-loading-content">
        <div class="spinner-border text-primary" role="status">
            <span class="sr-only">Loading...</span>
        </div>
        <div class="mt-2">Memuat data...</div>
    </div>
</div>

<style>
.bc-pagination-loading {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9999;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,.75);
}
.bc-pagination-loading.show { display: flex; }
.bc-pagination-loading-content {
    padding: 24px 32px;
    border-radius: 10px;
    background: #fff;
    box-shadow: 0 2px 15px rgba(0,0,0,.15);
    text-align: center;
}
.bc-pagination-loading .spinner-border { width: 2.5rem; height: 2.5rem; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const overlay = document.getElementById('bcPaginationLoading');
    if (!overlay) return;

    document.querySelectorAll('.bc-server-pagination .page-link').forEach(function (link) {
        link.addEventListener('click', function (event) {
            const item = this.closest('.page-item');
            if (item && (item.classList.contains('disabled') || item.classList.contains('active'))) {
                event.preventDefault();
                return;
            }
            overlay.classList.add('show');
        });
    });
});
</script>
<?php endif; ?>

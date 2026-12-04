<div class="container-fluid">
	<div class="d-sm-flex align-items-center justify-content-between mb-4">
		<h1 class="h3 mb-2 text-gray-800">Retain Sample Report</h1>
	</div>

	<?php if ($this->session->flashdata('success_msg')): ?>
		<div class="alert alert-success text-center">
			<i class="fas fa-check"></i>
			<?= $this->session->flashdata('success_msg') ?>
		</div>
		<br>
	<?php endif ?>

	<?php if ($this->session->flashdata('error_msg')): ?>
		<div class="alert alert-danger text-center">
			<i class="fas fa-check"></i>
			<?= $this->session->flashdata('error_msg') ?>
		</div>
		<br>
	<?php endif ?>

	<?php
	$tipe_user = $this->session->userdata('tipe_user');
	?>

	<div class="card shadow mb-4">
		<div class="card-body">
			<div class="d-flex justify-content-between align-items-center flex-wrap mb-3">

				<!-- Filter tanggal dan verifikasi massal -->
				<?php if (in_array($tipe_user, [0, 1, 2, 9])): ?>

					<div class="d-flex align-items-center flex-wrap mb-2">

						<form id="formVerifikasiMassal"
							action="<?= base_url('retain/verifikasi_massal'); ?>"
							method="post"
							class="d-flex align-items-center flex-wrap">

							<input type="date"
								id="filter_tanggal"
								name="tanggal"
								class="form-control mr-2 mb-2"
								style="width: 170px;"
								value="<?= htmlspecialchars($filter_tanggal ?? '', ENT_QUOTES, 'UTF-8'); ?>"
								required>

							<button type="submit"
								id="btnVerifikasiMassal"
								class="btn btn-primary mb-2">

								<i class="fas fa-check-double mr-1"></i>
								Verifikasi Massal

							</button>

						</form>

						<a href="<?= base_url('retain'); ?>"
							class="btn btn-secondary ml-2 mb-2">

							<i class="fas fa-sync-alt mr-1"></i>
							Reset

						</a>

					</div>

				<?php endif; ?>


				<!-- Tambah dan Mode Audit -->
				<div class="text-right mb-2 ml-auto">
					<?php if (in_array($tipe_user, [0, 1, 2, 4, 9])): ?>
						<a href="<?= base_url('retain/tambah') ?>"
							class="btn btn-md btn-primary shadow-sm">
							<i class="fas fa-plus fa-sm text-white-50"></i>
							Tambah
						</a>
					<?php endif; ?>

					<?php if (in_array($tipe_user, [0, 1, 2, 9])): ?>

						<a href="<?= base_url('retain/audit'); ?>"
							class="btn shadow-sm"
							style="background-color: #5a3298; color: #fff;">

							<i class="fas fa-clipboard-check mr-1"></i>
							Mode Audit

						</a>

					<?php endif; ?>

				</div>

			</div>

			<?php if (in_array($tipe_user, [0, 1, 2, 9])): ?>

				<small class="text-muted d-block mb-2">

					<i class="fas fa-info-circle mr-1"></i>

					Verifikasi massal akan memproses data Retain QC
					dengan status Created atau Revision pada tanggal terpilih.

				</small>

			<?php endif; ?>
			<hr>

			<div class="table-responsive">
				<form action="<?= base_url('retain/cetak') ?>" method="post" id="form_cetak_pdf">
					<div id="retainLoading" class="retain-loading">
						<div class="retain-loading-content">
							<div class="spinner-border text-primary" role="status">
								<span class="visually-hidden">Loading...</span>
							</div>
							<div class="mt-2">Memuat data Retain...</div>
						</div>
					</div>
					<table class="table table-bordered" id="tableRetain" width="100%" cellspacing="0">
						<thead>
							<tr>
								<th width="30px" class="text-center">
									<i class="fas fa-print fa-lg"></i>
								</th>
								<th width="20px" class="text-center">No</th>
								<th>Tanggal</th>
								<th>Plant</th>
								<th>Sample Type</th>
								<!-- <th>Nama Produk</th>
                            <th>Kode Produksi / Best Before</th> -->
								<th class="text-center">Status</th>
								<th class="text-center">Action</th>
							</tr>
						</thead>
						<tbody id="loadMoreRows">
							<?php foreach ($retain as $index => $val): ?>
								<?php $this->load->view('form/retain/_row', [
									'val' => $val,
									'no' => (($current_page - 1) * $per_page) + $index + 1,
									'tipe_user' => (int) $tipe_user
								]); ?>
							<?php endforeach; ?>
						</tbody>
					</table>
					<input type="hidden" name="checkbox[]" id="selected_items">
				</form>
			</div>

			<?php if ($total_rows > 0): ?>
				<div class="d-flex justify-content-between align-items-center flex-wrap mt-3">

					<small class="text-muted mb-2">
						Menampilkan
						<?= (($current_page - 1) * $per_page) + 1; ?>
						sampai
						<?= min($current_page * $per_page, $total_rows); ?>
						dari <?= $total_rows; ?> data
					</small>

					<nav aria-label="Pagination Retain">
						<ul class="pagination pagination-sm mb-2">

							<!-- Sebelumnya -->
							<li class="page-item <?= $current_page <= 1 ? 'disabled' : ''; ?>">
								<a class="page-link" href="<?= site_url('retain') . '?' . http_build_query([
																'page' => max(1, $current_page - 1),
																'tanggal' => $filter_tanggal
															]); ?>">
									Sebelumnya
								</a>
							</li>

							<?php
							// Tampilkan halaman pertama, sekitar halaman aktif, dan halaman terakhir.
							$start_page = max(2, $current_page - 1);
							$end_page = min($total_pages - 1, $current_page + 1);

							if ($current_page <= 2) {
								$end_page = min($total_pages - 1, 3);
							}

							if ($current_page >= $total_pages - 1) {
								$start_page = max(2, $total_pages - 2);
							}
							?>

							<!-- Halaman pertama -->
							<li class="page-item <?= $current_page == 1 ? 'active' : ''; ?>">
								<a class="page-link" href="<?= site_url('retain') . '?' . http_build_query([
																'page' => 1,
																'tanggal' => $filter_tanggal
															]); ?>">
									1
								</a>
							</li>

							<!-- Titik-titik sebelum halaman aktif -->
							<?php if ($start_page > 2): ?>
								<li class="page-item disabled">
									<span class="page-link">...</span>
								</li>
							<?php endif; ?>

							<!-- Halaman sekitar halaman aktif -->
							<?php for ($i = $start_page; $i <= $end_page; $i++): ?>
								<li class="page-item <?= $i == $current_page ? 'active' : ''; ?>">
									<a class="page-link" href="<?= site_url('retain') . '?' . http_build_query([
																	'page' => $i,
																	'tanggal' => $filter_tanggal
																]); ?>">
										<?= $i; ?>
									</a>
								</li>
							<?php endfor; ?>

							<!-- Titik-titik setelah halaman aktif -->
							<?php if ($end_page < $total_pages - 1): ?>
								<li class="page-item disabled">
									<span class="page-link">...</span>
								</li>
							<?php endif; ?>

							<!-- Halaman terakhir -->
							<?php if ($total_pages > 1): ?>
								<li class="page-item <?= $current_page == $total_pages ? 'active' : ''; ?>">
									<a class="page-link" href="<?= site_url('retain') . '?' . http_build_query([
																	'page' => $total_pages,
																	'tanggal' => $filter_tanggal
																]); ?>">
										<?= $total_pages; ?>
									</a>
								</li>
							<?php endif; ?>

							<!-- Selanjutnya -->
							<li class="page-item <?= $current_page >= $total_pages ? 'disabled' : ''; ?>">
								<a class="page-link" href="<?= site_url('retain') . '?' . http_build_query([
																'page' => min($total_pages, $current_page + 1),
																'tanggal' => $filter_tanggal
															]); ?>">
									Selanjutnya
								</a>
							</li>

						</ul>
					</nav>

				</div>
			<?php endif; ?>

			<?php if (in_array($tipe_user, [0, 1, 2, 9])): ?>
				<br>
				<hr>
				<div class="form-group">
					<label>Pilih Data yang akan dicetak:</label>
					<br>
					<button type="submit" form="form_cetak_pdf" class="btn btn-success">
						<i class="fas fa-print fa-sm text-white-50"></i> Cetak PDF
					</button>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>
</div>
<div class="modal fade" id="modalDetailRetain" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Detail Retain Sample</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="modal-body" id="contentDetailRetain">
				<div class="text-center py-5">
					<i class="fas fa-spinner fa-spin fa-2x"></i>
					<p class="mt-2">Memuat detail...</p>
				</div>
			</div>
		</div>
	</div>
</div>
<style>
	th {
		background-color: #f8f9fc;
	}

	.retain-loading {
		display: none;
		position: fixed;
		inset: 0;
		background: rgba(255, 255, 255, 0.75);
		z-index: 9999;
		align-items: center;
		justify-content: center;
	}

	.retain-loading.show {
		display: flex;
	}

	.retain-loading-content {
		text-align: center;
		background: #fff;
		padding: 25px 35px;
		border-radius: 10px;
		box-shadow: 0 4px 20px rgba(0, 0, 0, 0.12);
		font-size: 14px;
		color: #555;
	}

	.retain-loading .spinner-border {
		width: 2.5rem;
		height: 2.5rem;
	}
</style>
<script>
	$(document).ready(function() {

		let cacheDetailRetain = {};

		$(document).on('click', '.btn-detail-retain', function(e) {
			e.preventDefault();

			let url = $(this).data('url');
			let content = $('#contentDetailRetain');

			$('#modalDetailRetain').modal('show');

			if (cacheDetailRetain[url]) {
				content.html(cacheDetailRetain[url]);
				return;
			}

			content.html(`
                <div class="text-center py-5">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p class="mt-2">Memuat detail...</p>
                </div>
            `);

			$.ajax({
				url: url,
				type: 'GET',
				dataType: 'html',

				success: function(response) {
					cacheDetailRetain[url] = response;
					content.html(response);
				},

				error: function() {
					content.html(`
                        <div class="alert alert-danger text-center">
                            Gagal memuat detail Retain.
                        </div>
                    `);
				}
			});
		});

	});
</script>
<script>
	var selectAll = document.getElementById('select_all');
	if (selectAll) {
		selectAll.addEventListener('change', function() {
			var checked = this.checked;
			document.querySelectorAll('.select_row').forEach(function(checkbox) {
				checkbox.checked = checked;
			});
		});
	}

	document.getElementById('form_cetak_pdf').addEventListener('submit', function(event) {
		var selectedCheckboxes = document.querySelectorAll('.select_row:checked');
		var selectedItems = [];

		selectedCheckboxes.forEach(function(checkbox) {
			selectedItems.push(checkbox.value);
		});
		if (selectedItems.length === 0) {
			event.preventDefault();
			alert("Silakan pilih data yang ingin dicetak.");
			return;
		}
		document.getElementById('selected_items').value = selectedItems.join(',');
	});
</script>
<script>
	$(document).ready(function() {

		// Filter tanggal otomatis
		$('#filter_tanggal').on('change', function() {

			var tanggal = $(this).val();

			if (tanggal) {
				window.location.href =
					"<?= base_url('retain'); ?>?tanggal=" + tanggal;
			}

		});


		// Verifikasi massal SPV
		$('#formVerifikasiMassal').on('submit', function(e) {

			e.preventDefault();

			var form = $(this);
			var tombol = $('#btnVerifikasiMassal');

			if (!form.find('[name="tanggal"]').val()) {

				Swal.fire(
					'Perhatian',
					'Silakan pilih tanggal terlebih dahulu.',
					'warning'
				);

				return;
			}

			Swal.fire({

				title: 'Verifikasi Massal?',

				text: 'Data Retain QC dengan status Created atau Revision pada tanggal tersebut akan diverifikasi.',

				icon: 'question',

				showCancelButton: true,

				confirmButtonText: 'Ya, Verifikasi',

				cancelButtonText: 'Batal'

			}).then(function(result) {

				if (!result.isConfirmed) {
					return;
				}

				tombol.prop('disabled', true);

				tombol.html(
					'<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...'
				);

				$.ajax({

					url: form.attr('action'),

					type: 'POST',

					data: form.serialize(),

					dataType: 'json',

					success: function(response) {

						if (response.success) {

							Swal.fire({

								title: 'Berhasil',

								text: response.message +
									' Jumlah data: ' +
									response.updated,

								icon: 'success'

							}).then(function() {

								window.location.reload();

							});

						} else {

							Swal.fire(
								'Informasi',
								response.message,
								'info'
							);

							tombol.prop('disabled', false);

							tombol.html(
								'<i class="fas fa-check-double mr-1"></i> Verifikasi Massal'
							);

						}

					},

					error: function(xhr) {

						Swal.fire(
							'Error',
							'Terjadi kesalahan saat memproses verifikasi massal.',
							'error'
						);

						tombol.prop('disabled', false);

						tombol.html(
							'<i class="fas fa-check-double mr-1"></i> Verifikasi Massal'
						);

					}

				});

			});

		});

	});
</script>
<script>
	document.addEventListener('DOMContentLoaded', function() {

		const loading = document.getElementById('retainLoading');

		if (!loading) return;

		document.querySelectorAll('.pagination .page-link').forEach(function(link) {

			link.addEventListener('click', function(e) {

				const parent = this.closest('.page-item');

				// Abaikan tombol disabled
				if (parent && parent.classList.contains('disabled')) {
					e.preventDefault();
					return;
				}

				// Tampilkan animasi loading
				loading.classList.add('show');

			});

		});

	});
</script>

<div class="container-fluid">
	<div class="d-sm-flex align-items-center justify-content-between mb-4">
		<h1 class="h3 mb-2 text-gray-800">Verifikasi Magnet Trap</h1>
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
			<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">

				<form method="get"
					action="<?= base_url('verifikasimagnet'); ?>"
					class="form-inline mb-2">

					<label class="mr-2 font-weight-bold">Filter Tanggal:</label>

					<input type="date"
						name="tanggal"
						class="form-control mr-2 mb-2"
						value="<?= htmlspecialchars($filter_tanggal ?? '', ENT_QUOTES, 'UTF-8'); ?>">

					<button type="submit" class="btn btn-primary btn-sm mr-2 mb-2">
						<i class="fas fa-filter"></i> Filter
					</button>

					<a href="<?= base_url('verifikasimagnet'); ?>"
						class="btn btn-secondary btn-sm mr-2 mb-2">
						<i class="fas fa-sync"></i> Reset
					</a>

					<?php if (in_array($tipe_user, [0, 1, 2, 9])): ?>
						<button type="button"
							class="btn btn-success btn-sm mb-2"
							id="btnVerifikasiMassal">
							<i class="fas fa-check-double"></i>
							Verifikasi Massal
						</button>
					<?php endif; ?>

				</form>

				<div class="mb-2">
					<a href="<?= base_url('verifikasimagnet/tambah'); ?>"
						class="btn btn-md btn-primary shadow-sm">
						<i class="fas fa-plus fa-sm text-white-50"></i> Tambah
					</a>

					<?php if (in_array($tipe_user, [0, 1, 2, 9])): ?>
						<a href="<?= base_url('verifikasimagnet/audit'); ?>"
							class="btn shadow-sm"
							style="background-color: #5a3298; color: #fff;">
							<i class="fas fa-clipboard-check mr-1"></i>
							Mode Audit
						</a>
					<?php endif; ?>
				</div>

			</div>
			<hr>
			<div class="table-responsive">
				<table class="table table-bordered" id="dataTable_verifikasimagnet" width="100%" cellspacing="0">
					<thead>
						<tr>
							<th width="20px" class="text-center">No</th>
							<th>Tanggal</th>
							<th>Shift</th>
							<th>Nama Produk</th>
							<th>Kode Produksi</th>
							<th>Jumlah Temuan</th>
							<th>Bukti Temuan</th>
							<th class="text-center">Supervisor</th>
							<th class="text-center">Action</th>
						</tr>
					</thead>
					<tbody>
						<?php
						$no = (int) ($start ?? 0) + 1;
						foreach ($verifikasimagnet as $val) {
							$datetime = new datetime($val->date);
							$datetime = $datetime->format('d-m-Y');
						?>
							<tr>
								<td class="text-center"><?= $no; ?></td>
								<td><?= $datetime; ?></td>
								<td><?= $val->shift; ?></td>
								<td><?= $val->nama_produk; ?></td>
								<td><?= $val->kode_produksi; ?></td>
								<td><?= $val->jumlah_temuan; ?></td>
								<td class="text-center">
									<?php if (!empty($val->bukti_temuan)): ?>
										<a href="<?= base_url('uploads/bukti_temuan/' . $val->bukti_temuan) ?>"
											target="_blank"
											class="btn btn-sm btn-outline-primary">
											<i class="fa fa-image"></i> Lihat
										</a>
									<?php else: ?>
										<span class="text-muted">-</span>
									<?php endif; ?>
								</td>
								<td class="text-center">
									<?php
									if ($val->status_spv == 0) {
										echo '<span style="color: #99a3a4; font-weight: bold;">Created</span>';
									} elseif ($val->status_spv == 1) {
										echo '<span style="color: #28b463; font-weight: bold;">Verified</span>';
									} elseif ($val->status_spv == 2) {
										echo '<span style="color: red; font-weight: bold;">Revision</span>';
									}
									?>
								</td>
								<td class="text-center">
									<a href="<?= base_url('verifikasimagnet/edit/' . $val->uuid); ?>" class="btn btn-warning btn-icon-split">
										<span class="text">Edit</span>
									</a>
									<a href="<?= base_url('verifikasimagnet/detail/' . $val->uuid); ?>" class="btn btn-success btn-icon-split">
										<span class="text">Detail</span>
									</a>
									<?php if (in_array($tipe_user, [0, 1, 2, 9])): ?>
										<a href="<?= base_url('verifikasimagnet/status/' . $val->uuid); ?>" class="btn btn-info btn-icon-split">
											<span class="text">Verifikasi</span>
										</a>
									<?php endif; ?>
									<!-- <a href="<?= base_url('verifikasimagnet/delete/' . $val->uuid); ?>" class="btn btn-danger btn-icon-split" onclick="return confirm('Yakin ingin menghapus data ini?')">
                                    <span class="text">Delete</span>
                                </a> -->
								</td>
							</tr>
						<?php
							$no++;
						}
						?>
					</tbody>
				</table>
			</div>

			<?php $this->load->view('form/partials/server_pagination', compact('current_page', 'per_page', 'total_rows', 'total_pages')); ?>


			<?php if (in_array($tipe_user, [0, 1, 2, 9])): ?>
				<br>
				<hr>
				<div class="form-group">
					<form action="<?= base_url('verifikasimagnet/cetak') ?>" method="post" class="form-inline">
						<label for="tanggal" class="mr-2 font-weight-bold">Pilih Tanggal:</label>
						<input type="date" name="tanggal" class="form-control mr-2" required>
						<button type="submit" class="btn btn-success">
							<i class="fas fa-print fa-sm text-white-50"></i> Cetak PDF
						</button>
					</form>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>
</div>
<style>
	th {
		background-color: #f8f9fc;
	}
</style>
<?php if (in_array($tipe_user, [0, 1, 2, 9])): ?>
	<script>
		$(document).ready(function() {

			$('#btnVerifikasiMassal').on('click', function() {

				let tanggal = $('input[name="tanggal"]').val();

				if (!tanggal) {
					Swal.fire({
						icon: 'warning',
						title: 'Pilih Tanggal',
						text: 'Silakan pilih tanggal terlebih dahulu.'
					});
					return;
				}

				Swal.fire({
					title: 'Verifikasi Massal?',
					text: 'Semua data Verifikasi Magnet berstatus Created dan Revision pada tanggal ' + tanggal + ' akan diverifikasi.',
					icon: 'question',
					showCancelButton: true,
					confirmButtonColor: '#28a745',
					cancelButtonColor: '#6c757d',
					confirmButtonText: 'Ya, Verifikasi',
					cancelButtonText: 'Batal'
				}).then((result) => {

					if (result.isConfirmed) {

						$.ajax({
							url: "<?= base_url('verifikasimagnet/verifikasi_massal'); ?>",
							type: "POST",
							dataType: "json",
							data: {
								tanggal: tanggal
							},
							beforeSend: function() {
								Swal.fire({
									title: 'Memproses...',
									text: 'Sedang melakukan verifikasi data.',
									allowOutsideClick: false,
									didOpen: () => {
										Swal.showLoading();
									}
								});
							},
							success: function(response) {

								if (response.status) {
									Swal.fire({
										icon: 'success',
										title: 'Berhasil',
										text: response.message
									}).then(() => {
										window.location.href =
											"<?= base_url('verifikasimagnet'); ?>?tanggal=" + tanggal;
									});
								} else {
									Swal.fire({
										icon: 'info',
										title: 'Informasi',
										text: response.message
									});
								}
							},
							error: function() {
								Swal.fire({
									icon: 'error',
									title: 'Gagal',
									text: 'Terjadi kesalahan saat memproses verifikasi massal.'
								});
							}
						});

					}

				});

			});

		});
	</script>
<?php endif; ?>

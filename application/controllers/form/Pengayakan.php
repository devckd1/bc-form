<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Pengayakan extends MY_Controller
{

	public function __construct()
	{
		parent::__construct();

		$this->load->library('form_validation');
		$this->load->model('auth_model');
		$this->load->model('pengayakan_model');
		$this->load->model('pegawai_model');
		if (!$this->auth_model->current_user()) {
			redirect('login');
		}
	}

	public function index()
	{
		$this->load->library('pagination');

		$tanggal = trim($this->input->get('tanggal', TRUE) ?? '');
		$shift = trim($this->input->get('shift', TRUE) ?? '');

		$config['base_url'] = base_url('pengayakan/index');
		$config['total_rows'] = $this->pengayakan_model
			->count_pengayakan_by_plant($tanggal, $shift);

		$config['per_page'] = 10;
		$config['uri_segment'] = 3;
		$config['reuse_query_string'] = TRUE;
		$config['use_page_numbers'] = FALSE;

		$per_page = (int) $config['per_page'];
		$total_rows = (int) $config['total_rows'];
		$page = max(1, (int) $this->input->get('page'));
		$total_pages = max(1, (int) ceil($total_rows / $per_page));
		$page = min($page, $total_pages);
		$start = ($page - 1) * $per_page;

		$start = ($page - 1) * $per_page;

		$data = [
			'pengayakan' => $this->pengayakan_model
				->get_data_by_plant(
					$config['per_page'],
					$start,
					$tanggal,
					$shift
				),
			'current_page' => $page,
			'per_page' => $per_page,
			'total_rows' => $total_rows,
			'total_pages' => $total_pages,
			'start' => $start,
			'filter_tanggal' => $tanggal,
			'filter_shift' => $shift
		];

		$this->active_nav = 'pengayakan';
		$this->render('form/pengayakan/pengayakan', $data);
	}

	public function detail($uuid)
	{
		$pengayakan = $this->pengayakan_model->get_by_uuid($uuid);

		if (!$pengayakan) {
			show_404();
			return;
		}

		$data = array(
			'pengayakan' => $pengayakan,
			'is_popup' => $this->input->get('popup') == '1'
		);

		$this->active_nav = 'pengayakan';

		if ($data['is_popup']) {
			$this->load->view('form/pengayakan/pengayakan-detail', $data);
		} else {
			$this->render('form/pengayakan/pengayakan-detail', $data);
		}
	}

	public function tambah()
	{

		$rules = $this->pengayakan_model->rules();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {
			$insert = $this->pengayakan_model->insert();
			if ($insert) {
				$this->session->set_flashdata('success_msg', 'Data Pengayakan berhasil di simpan');
				redirect('pengayakan');
			} else {
				$this->session->set_flashdata('error_msg', 'Data Pengayakan gagal di simpan');
				redirect('pengayakan');
			}
		}

		$this->active_nav = 'pengayakan';
		$this->render('form/pengayakan/pengayakan-tambah');
	}

	public function edit($uuid)
	{
		$rules = $this->pengayakan_model->rules();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {

			$update = $this->pengayakan_model->update($uuid);
			if ($update) {
				$this->session->set_flashdata('success_msg', 'Data Pengayakan berhasil di Update');
				redirect('pengayakan');
			} else {
				$this->session->set_flashdata('error_msg', 'Data Pengayakan gagal di Update');
				redirect('pengayakan');
			}
		}

		$data = array(
			'pengayakan' => $this->pengayakan_model->get_by_uuid($uuid),
		);

		$this->active_nav = 'pengayakan';
		$this->render('form/pengayakan/pengayakan-edit', $data);
	}

	public function delete($uuid)
	{
		if (!$uuid) {
			$this->session->set_flashdata('error_msg', 'ID tidak ditemukan.');
			redirect('pengayakan');
		}

		$deleted = $this->pengayakan_model->delete_by_uuid($uuid);

		if ($deleted) {
			$this->session->set_flashdata('success_msg', 'Data berhasil dihapus.');
		} else {
			$this->session->set_flashdata('error_msg', 'Gagal menghapus data.');
		}

		redirect('pengayakan');
	}

	public function verifikasi()
	{
		$data = array(
			'pengayakan' => $this->pengayakan_model->get_data_by_plant()
		);

		$this->active_nav = 'pengayakan';
		$this->render('form/pengayakan/pengayakan', $data);
	}

	public function verifikasi_produksi($uuid)
	{
		if ((int) $this->session->userdata('tipe_user') !== 3) {
			show_error('Anda tidak memiliki akses untuk verifikasi Produksi.', 403);
			return;
		}

		$hasil = $this->pengayakan_model->verifikasi_produksi($uuid);

		if ($hasil) {
			$this->session->set_flashdata(
				'success_msg',
				'Data Pengayakan berhasil di-approve Produksi.'
			);
		} else {
			$this->session->set_flashdata(
				'error_msg',
				'Data gagal diverifikasi atau sudah diverifikasi sebelumnya.'
			);
		}

		redirect('pengayakan/verifikasi');
	}

	public function verifikasi_massal()
	{
		if ($this->input->method(TRUE) !== 'POST') {
			show_404();
			return;
		}

		$tipe_user = (int) $this->session->userdata('tipe_user');

		$tanggal = trim(
			$this->input->post('tanggal', TRUE) ?? ''
		);

		$shift = trim(
			$this->input->post('shift', TRUE) ?? ''
		);

		$jenis_verifikasi = trim(
			$this->input->post('jenis_verifikasi', TRUE) ?? 'spv'
		);

		// Validasi role
		if ($jenis_verifikasi === 'spv') {

			if (!in_array($tipe_user, [0, 1, 2, 9])) {
				return $this->output
					->set_status_header(403)
					->set_content_type('application/json')
					->set_output(json_encode([
						'success' => false,
						'message' => 'Anda tidak memiliki akses verifikasi SPV.'
					]));
			}
		} elseif ($jenis_verifikasi === 'produksi') {

			if (!in_array($tipe_user, [0, 1, 3, 9])) {
				return $this->output
					->set_status_header(403)
					->set_content_type('application/json')
					->set_output(json_encode([
						'success' => false,
						'message' => 'Anda tidak memiliki akses verifikasi Produksi.'
					]));
			}
		} else {

			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode([
					'success' => false,
					'message' => 'Jenis verifikasi tidak valid.'
				]));
		}

		// Validasi tanggal
		$tanggal_obj = DateTime::createFromFormat('Y-m-d', $tanggal);

		if (
			!$tanggal_obj ||
			$tanggal_obj->format('Y-m-d') !== $tanggal
		) {
			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode([
					'success' => false,
					'message' => 'Tanggal tidak valid.'
				]));
		}

		// Validasi shift
		if (!in_array($shift, ['', 'semua', '1', '2', '3'], true)) {
			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode([
					'success' => false,
					'message' => 'Shift tidak valid.'
				]));
		}

		$updated = $this->pengayakan_model->verifikasi_massal(
			$tanggal,
			$shift,
			$jenis_verifikasi
		);

		$nama_jenis = ($jenis_verifikasi === 'spv')
			? 'SPV'
			: 'Produksi';

		if ($updated === false) {

			$response = [
				'success' => false,
				'message' => 'Verifikasi massal Pengayakan ' .
					$nama_jenis . ' gagal diproses.'
			];
		} elseif ($updated > 0) {

			$response = [
				'success' => true,
				'updated' => $updated,
				'message' => 'Verifikasi massal Pengayakan ' .
					$nama_jenis . ' berhasil.'
			];
		} else {

			$response = [
				'success' => false,
				'updated' => 0,
				'message' => 'Tidak ada data Pengayakan yang memenuhi ' .
					'syarat verifikasi ' . $nama_jenis .
					' pada tanggal dan shift tersebut.'
			];
		}

		return $this->output
			->set_content_type('application/json')
			->set_output(json_encode($response));
	}

	public function status($uuid)
	{
		$rules = $this->pengayakan_model->rules_verifikasi();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {

			$update = $this->pengayakan_model->verifikasi_update($uuid);
			if ($update) {
				$this->session->set_flashdata('success_msg', 'Status Pengayakan berhasil di Update');
				redirect('pengayakan/verifikasi');
			} else {
				$this->session->set_flashdata('error_msg', 'Status Pengayakan gagal di Update');
				redirect('pengayakan/verifikasi');
			}
		}

		$data = array(
			'pengayakan' => $this->pengayakan_model->get_by_uuid($uuid),
		);

		$this->active_nav = 'pengayakan';
		$this->render('form/pengayakan/pengayakan-status', $data);
	}

	public function audit()
	{
		$data = array(
			'pengayakan' => $this->pengayakan_model->get_audit_by_plant()
		);

		$this->active_nav = 'pengayakan';

		$this->render(
			'form/pengayakan/pengayakan-audit',
			$data
		);
	}

	public function edit_audit($uuid)
	{
		$rules = $this->pengayakan_model->rules();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {

			$update = $this->pengayakan_model->update_audit($uuid);

			if ($update) {
				$this->session->set_flashdata(
					'success_msg',
					'Data Audit Pengayakan berhasil diupdate'
				);
			} else {
				$this->session->set_flashdata(
					'error_msg',
					'Data Audit Pengayakan gagal diupdate'
				);
			}

			redirect('pengayakan/audit');
		}

		$pengayakan = $this->pengayakan_model->get_audit_by_uuid($uuid);

		if (!$pengayakan) {
			$this->session->set_flashdata(
				'error_msg',
				'Data Audit Pengayakan tidak ditemukan.'
			);

			redirect('pengayakan/audit');
		}

		$data = [
			'pengayakan' => $pengayakan
		];

		$this->active_nav = 'pengayakan';

		$this->render(
			'form/pengayakan/pengayakan-edit-audit',
			$data
		);
	}


	public function detail_audit($uuid)
	{
		$pengayakan = $this->pengayakan_model->get_audit_by_uuid($uuid);

		if (!$pengayakan) {
			$this->session->set_flashdata(
				'error_msg',
				'Data Audit Pengayakan tidak ditemukan.'
			);

			redirect('pengayakan/audit');
		}

		$data = [
			'pengayakan' => $pengayakan
		];

		$this->active_nav = 'pengayakan';

		$this->render(
			'form/pengayakan/pengayakan-detail-audit',
			$data
		);
	}

	// public function diketahui()
	// {
	// 	$data = array(
	// 		'pengayakan' => $this->pengayakan_model->get_data_by_plant(),
	// 		'active_nav' => 'diketahui-pengayakan', 
	// 	);

	// 	$this->load->view('partials/head', $data);
	// 	$this->load->view('form/pengayakan/pengayakan-diketahui', $data);
	// 	$this->load->view('partials/footer');
	// }


	// public function statusprod($uuid)
	// {
	// 	$rules = $this->pengayakan_model->rules_diketahui();
	// 	$this->form_validation->set_rules($rules);

	// 	if ($this->form_validation->run() == TRUE) {

	// 		$update = $this->pengayakan_model->diketahui_update($uuid);
	// 		if ($update) {
	// 			$this->session->set_flashdata('success_msg', 'Status Pengayakan berhasil di Update');
	// 			redirect('pengayakan/diketahui');
	// 		}else {
	// 			$this->session->set_flashdata('error_msg', 'Status Pengayakan gagal di Update');
	// 			redirect('pengayakan/diketahui');
	// 		}
	// 	}

	// 	$data = array(
	// 		'pengayakan' => $this->pengayakan_model->get_by_uuid($uuid),
	// 		'active_nav' => 'diketahui-pengayakan');

	// 	$this->load->view('partials/head', $data);
	// 	$this->load->view('form/pengayakan/pengayakan-statusprod', $data);
	// 	$this->load->view('partials/footer');
	// }

	public function cetak()
	{
		$tanggal = $this->input->post('tanggal');

		log_message('debug', 'Tanggal yang dipilih: ' . print_r($tanggal, true));

		if (empty($tanggal)) {
			show_error('Tidak ada tanggal yang dipilih', 404);
		}

		$plant = $this->session->userdata('plant');

		$pengayakan_data = $this->pengayakan_model->get_by_date($tanggal, $plant);
		$pengayakan_data_verif = $this->pengayakan_model->get_last_verif_by_date($tanggal, $plant);

		if (!$pengayakan_data || !$pengayakan_data_verif) {
			show_error('Data tidak ditemukan, Pilih tanggal yang ingin dicetak', 404);
		}

		$data['pengayakan'] = $pengayakan_data_verif;
		// Ambil nama lengkap hanya sekali
		$data['pengayakan']->nama_lengkap_qc = $this->pegawai_model->get_nama_lengkap($data['pengayakan']->username);
		$data['pengayakan']->nama_lengkap_spv = $this->pegawai_model->get_nama_lengkap($data['pengayakan']->nama_spv);
		$data['pengayakan']->nama_lengkap_produksi = $data['pengayakan']->nama_produksi;

		require_once APPPATH . 'third_party/tcpdf/tcpdf.php';
		$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, 'LEGAL', true, 'UTF-8', false);
		$pdf->setPrintHeader(false);
		$pdf->SetMargins(10, 9.5, 10);
		$pdf->AddPage();
		$pdf->SetFont('times', 'B', 10);

		$logo_path = FCPATH . 'assets/img/logo.jpg';
		if (file_exists($logo_path)) {
			$pdf->Image($logo_path, 10, 10, 35);
		}

		$pdf->Write(9, "\n");
		$pdf->MultiCell(0, 5, 'PEMERIKSAAN PENGAYAKAN', 0, 'C');
		$pdf->Ln(3);

		$pdf->SetFont('times', '', 8);
		$pdf->Cell(15, 8, 'Tanggal', 1, 0, 'C');
		$pdf->Cell(8, 8, 'Shift', 1, 0, 'C');
		$pdf->Cell(24, 8, 'Nama Barang', 1, 0, 'C');
		$pdf->Cell(18, 8, 'Kode Produksi', 1, 0, 'C');
		$pdf->Cell(15, 8, 'Exp. Date', 1, 0, 'C');
		$pdf->Cell(16, 8, 'Jum.Barang', 1, 0, 'C');
		$pdf->Cell(34, 4, 'Kontaminasi Benda Asing', 1, 0, 'C');
		$pdf->Cell(24, 4, 'Paraf', 1, 0, 'C');
		$pdf->Cell(36, 8, 'Kondisi Screen Ayakan', 1, 0, 'C');
		$pdf->Cell(25, 4, '', 0, 1, 'C');

		$pdf->Cell(96, 0, '', 0, 0, 'L');
		$pdf->Cell(12, 4, 'Sc. Mess', 1, 0, 'C');
		$pdf->Cell(11, 4, 'Kerikil', 1, 0, 'C');
		$pdf->Cell(11, 4, 'Benang', 1, 0, 'C');
		$pdf->Cell(12, 4, 'Produksi', 1, 0, 'C');
		$pdf->Cell(12, 4, 'QC', 1, 0, 'C');
		$pdf->Cell(36, 0, '', 0, 0, 'C');
		$pdf->Cell(25, 4, '', 0, 1, 'C');

		$pdf->SetFont('times', '', 7);
		foreach ($pengayakan_data as $pengayakan) {
			$created_date = (new DateTime($pengayakan->date))->format('d-m-Y');
			$ex_date = (new DateTime($pengayakan->expired_date))->format('d-m-Y');
			$nama_qc = $this->pegawai_model->get_nama_lengkap($pengayakan->username);
			$nama_prod = $this->pegawai_model->get_nama_lengkap($pengayakan->nama_produksi);

			$pdf->Cell(15, 5, $created_date, 1, 0, 'C');
			$pdf->Cell(8, 5, $pengayakan->shift, 1, 0, 'C');
			$pdf->Cell(24, 5, $pengayakan->nama_barang, 1, 0, 'L');
			$pdf->Cell(18, 5, $pengayakan->kode_produksi, 1, 0, 'C');
			$pdf->Cell(15, 5, $ex_date, 1, 0, 'C');
			$pdf->Cell(16, 5, $pengayakan->jumlah_barang, 1, 0, 'C');
			$pdf->Cell(12, 5, $pengayakan->kba_screenmess, 1, 0, 'C');
			$pdf->Cell(11, 5, $pengayakan->kba_kerikil, 1, 0, 'C');
			$pdf->Cell(11, 5, $pengayakan->kba_benang, 1, 0, 'C');
			$pdf->Cell(12, 5, $pengayakan->nama_produksi, 1, 0, 'C');
			$pdf->Cell(12, 5, $nama_qc, 1, 0, 'C');
			$pdf->Cell(36, 5, $pengayakan->kondisi, 1, 0, 'C');
			$pdf->Ln();
		}

		$pdf->SetFont('times', 'I', 7);
		$pdf->Cell(190, 5, 'QB 21/00', 0, 1, 'R');

		// =======================
		// Catatan & Tanda Tangan
		// =======================
		$pdf->SetY($pdf->GetY() + 2);
		$pdf->SetFont('times', '', 8);
		$pdf->Cell(5, 3, 'Catatan : ', 0, 1, 'L');
		foreach ($pengayakan_data as $item) {
			if (!empty($item->catatan)) {
				$pdf->Cell(13, 0, '', 0, 0, 'L');
				$pdf->Cell(13, 0, ' - ' . $item->catatan, 0, 1, 'L');
			}
		}

		$y_after_keterangan = $pdf->GetY() + 2;
		$status_verifikasi = true;
		foreach ($pengayakan_data as $item) {
			if ($item->status_spv != '1') {
				$status_verifikasi = false;
				break;
			}
		}

		$pdf->SetFont('times', '', 8);
		$pdf->SetTextColor(0, 0, 0);

		// if ($status_verifikasi) {
		// 	$y_verifikasi = $y_after_keterangan;

		// // Dibuat oleh (QC)
		// 	$pdf->SetXY(25, $y_verifikasi + 5);
		// 	$pdf->Cell(35, 5, 'Dibuat Oleh,', 0, 0, 'C');
		// 	$pdf->SetXY(25, $y_verifikasi + 10);
		// 	$pdf->SetFont('times', 'U', 8); // underline
		// 	$pdf->Cell(35, 5, $data['pengayakan']->nama_lengkap_qc, 0, 1, 'C');
		// 	$pdf->SetFont('times', '', 8); 
		// 	$pdf->Cell(65, 5, 'QC Inspector', 0, 0, 'C');

		// // // Diketahui oleh (Produksi)
		// // 	$pdf->SetXY(90, $y_verifikasi + 5);
		// // 	$pdf->Cell(35, 5, 'Diketahui Oleh,', 0, 0, 'C');
		// // 	if ($data['pengayakan']->status_produksi == 1 && !empty($data['pengayakan']->nama_produksi)) {
		// // 		$update_tanggal_prod = (new DateTime($data['pengayakan']->tgl_update_prod))->format('d-m-Y | H:i');
		// // 		$qr_text_produksi = "Diketahui secara digital oleh,\n" . $data['pengayakan']->nama_lengkap_produksi . "\nForeman/Forelady Produksi\n" . $update_tanggal_prod;
		// // 		$pdf->write2DBarcode($qr_text_produksi, 'QRCODE,L', 100, $y_verifikasi + 10, 15, 15, null, 'N');
		// // 		$pdf->SetXY(90, $y_verifikasi + 24);
		// // 		$pdf->Cell(35, 5, 'Foreman/Forelady Produksi', 0, 0, 'C');
		// // 	} else {
		// // 		$pdf->SetXY(90, $y_verifikasi + 10);
		// // 		$pdf->Cell(35, 5, 'Belum Diverifikasi', 0, 0, 'C');
		// // 	}

		// 	// Diketahui oleh (Produksi) - tanpa barcode
		// 	$pdf->SetXY(90, $y_verifikasi + 5);
		// 	$pdf->Cell(35, 5, 'Diketahui Oleh,', 0, 0, 'C');

		// 	if ($data['pengayakan']->status_produksi == 1 && !empty($data['pengayakan']->nama_produksi)) {
		// 		$update_tanggal_prod = (new DateTime($data['pengayakan']->tgl_update_prod))->format('d-m-Y | H:i');

		// 		$pdf->SetFont('times', 'U', 8);
		// 		$pdf->SetXY(90, $y_verifikasi + 10);
		// 		$pdf->Cell(35, 5, $data['pengayakan']->nama_produksi, 0, 1, 'C');

		// 		$pdf->SetFont('times', '', 8);
		// 		$pdf->SetXY(90, $y_verifikasi + 15);
		// 		$pdf->Cell(35, 5, 'Foreman/Forelady Produksi', 0, 1, 'C');

		// 		// $pdf->SetXY(90, $y_verifikasi + 20);
		// 		// $pdf->Cell(35, 5, $update_tanggal_prod, 0, 0, 'C');
		// 	} else {
		// 		$pdf->SetFont('times', '', 8);
		// 		$pdf->SetXY(90, $y_verifikasi + 10);
		// 		$pdf->Cell(35, 5, 'Belum Diverifikasi', 0, 0, 'C');
		// 	}


		// // Disetujui oleh (SPV)
		// 	$pdf->SetXY(150, $y_verifikasi + 5);
		// 	$pdf->Cell(49, 5, 'Disetujui Oleh,', 0, 0, 'C');
		// 	$update_tanggal = (new DateTime($data['pengayakan']->tgl_update))->format('d-m-Y | H:i');
		// 	$qr_text = "Diverifikasi secara digital oleh,\n" . $data['pengayakan']->nama_lengkap_spv . "\nSPV QC Bread Crumb\n" . $update_tanggal;
		// 	$pdf->write2DBarcode($qr_text, 'QRCODE,L', 167, $y_verifikasi + 10, 15, 15, null, 'N');
		// 	$pdf->SetXY(150, $y_verifikasi + 24);
		// 	$pdf->Cell(49, 5, 'Supervisor QC', 0, 0, 'C');
		// } else {
		// 	$pdf->SetTextColor(255, 0, 0); 
		// 	$pdf->SetFont('times', '', 8);
		// 	$pdf->SetXY(100, $y_after_keterangan);
		// 	$pdf->Cell(80, 5, 'Data Belum Diverifikasi', 0, 0, 'C');
		// }

		$y_ttd   = $pdf->GetY() + 6;
		$qr_size = 15;

		$qc_usernames  = [];
		$qc_created_at = null;

		foreach ($pengayakan_data as $item) {
			if (!empty($item->username)) {
				$qc_usernames[] = $item->username;
			}

			if (!$qc_created_at && !empty($item->created_at)) {
				$qc_created_at = $item->created_at;
			}
		}

		$qc_usernames = array_unique($qc_usernames);

		$qc_nama_lengkap = [];
		foreach ($qc_usernames as $username) {
			$nama = $this->pegawai_model->get_nama_lengkap($username);
			if (!empty($nama)) {
				$qc_nama_lengkap[] = $nama;
			}
		}

		$qc_nama_text = !empty($qc_nama_lengkap)
			? implode(', ', array_unique($qc_nama_lengkap))
			: '-';

		$qc_tanggal = $qc_created_at
			? (new DateTime($qc_created_at))->format('d-m-Y | H:i')
			: '-';

		$qr_qc_text = "Dibuat secara digital oleh,\n"
			. $qc_nama_text . "\n"
			. "QC Inspector\n"
			. $qc_tanggal;

		$qr_produksi_text = null;

		if ((string) $data['pengayakan']->status_produksi === '1') {

			$prod_tanggal = '-';

			if (!empty($data['pengayakan']->tgl_update_prod)) {
				$prod_tanggal = (new DateTime(
					$data['pengayakan']->tgl_update_prod
				))->format('d-m-Y | H:i');
			} elseif (!empty($data['pengayakan']->tgl_update_produksi)) {
				$prod_tanggal = (new DateTime(
					$data['pengayakan']->tgl_update_produksi
				))->format('d-m-Y | H:i');
			}

			$qr_produksi_text = "Diketahui secara digital oleh,\n"
				. "Foreman/Forelady Produksi\n"
				. $prod_tanggal;
		}

		$spv_tanggal = !empty($data['pengayakan']->tgl_update)
			? (new DateTime($data['pengayakan']->tgl_update))->format('d-m-Y | H:i')
			: '-';

		$qr_spv_text = "Disetujui secara digital oleh,\n"
			. $data['pengayakan']->nama_lengkap_spv . "\n"
			. "Supervisor QC Bread Crumb\n"
			. $spv_tanggal;

		if ($status_verifikasi) {
			$pdf->SetFont('times', '', 8);
			$pdf->SetXY(20, $y_ttd);
			$pdf->Cell(45, 5, 'Dibuat Oleh,', 0, 0, 'C');
			$pdf->SetXY(85, $y_ttd);
			$pdf->Cell(45, 5, 'Diketahui Oleh,', 0, 0, 'C');
			$pdf->SetXY(150, $y_ttd);
			$pdf->Cell(45, 5, 'Disetujui Oleh,', 0, 1, 'C');
			$pdf->write2DBarcode($qr_qc_text, 'QRCODE,L', 35, $y_ttd + 5, $qr_size, $qr_size, null, 'N');
			if ($qr_produksi_text) {
				$pdf->write2DBarcode($qr_produksi_text, 'QRCODE,L', 100, $y_ttd + 5, $qr_size, $qr_size, null, 'N');
			}
			$pdf->write2DBarcode($qr_spv_text, 'QRCODE,L', 165, $y_ttd + 5, $qr_size, $qr_size, null, 'N');
			$pdf->SetXY(20, $y_ttd + 20);
			$pdf->Cell(45, 5, 'QC Inspector', 0, 0, 'C');
			$pdf->SetXY(85, $y_ttd + 20);
			$pdf->Cell(45, 5, 'Foreman/Forelady Produksi', 0, 0, 'C');
			$pdf->SetXY(150, $y_ttd + 20);
			$pdf->Cell(45, 5, 'Supervisor QC', 0, 1, 'C');
		} else {
			$pdf->SetFont('times', '', 8);
			$pdf->SetTextColor(255, 0, 0);
			$pdf->SetXY(80, $y_ttd);
			$pdf->Cell(80, 6, 'Data Belum Diverifikasi', 0, 1, 'C');
			$pdf->SetTextColor(0, 0, 0);
		}

		$pdf->setPrintFooter(false);
		$currentDate = date('d-m-Y');
		$filename = "Pengayakan_{$currentDate}.pdf";
		$pdf->Output($filename, 'I');
	}

	public function cetak_audit()
	{
		$tanggal = $this->input->post('tanggal');

		log_message('debug', 'Tanggal yang dipilih: ' . print_r($tanggal, true));

		if (empty($tanggal)) {
			show_error('Tidak ada tanggal yang dipilih', 404);
		}

		$plant = $this->session->userdata('plant');

		$pengayakan_data = $this->pengayakan_model->get_audit_by_date($tanggal, $plant);
		$pengayakan_data_verif = $this->pengayakan_model->get_last_verif_by_date($tanggal, $plant);

		if (!$pengayakan_data || !$pengayakan_data_verif) {
			show_error('Data tidak ditemukan, Pilih tanggal yang ingin dicetak', 404);
		}

		$data['pengayakan'] = $pengayakan_data_verif;
		// Ambil nama lengkap hanya sekali
		$data['pengayakan']->nama_lengkap_qc = $this->pegawai_model->get_nama_lengkap($data['pengayakan']->username);
		$data['pengayakan']->nama_lengkap_spv = $this->pegawai_model->get_nama_lengkap($data['pengayakan']->nama_spv);
		$data['pengayakan']->nama_lengkap_produksi = $data['pengayakan']->nama_produksi;

		require_once APPPATH . 'third_party/tcpdf/tcpdf.php';
		$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, 'LEGAL', true, 'UTF-8', false);
		$pdf->setPrintHeader(false);
		$pdf->SetMargins(10, 9.5, 10);
		$pdf->AddPage();
		$pdf->SetFont('times', 'B', 10);

		$logo_path = FCPATH . 'assets/img/logo.jpg';
		if (file_exists($logo_path)) {
			$pdf->Image($logo_path, 10, 10, 35);
		}

		$pdf->Write(9, "\n");
		$pdf->MultiCell(0, 5, 'PEMERIKSAAN PENGAYAKAN', 0, 'C');
		$pdf->Ln(3);

		$pdf->SetFont('times', '', 8);
		$pdf->Cell(15, 8, 'Tanggal', 1, 0, 'C');
		$pdf->Cell(8, 8, 'Shift', 1, 0, 'C');
		$pdf->Cell(24, 8, 'Nama Barang', 1, 0, 'C');
		$pdf->Cell(18, 8, 'Kode Produksi', 1, 0, 'C');
		$pdf->Cell(15, 8, 'Exp. Date', 1, 0, 'C');
		$pdf->Cell(16, 8, 'Jum.Barang', 1, 0, 'C');
		$pdf->Cell(34, 4, 'Kontaminasi Benda Asing', 1, 0, 'C');
		$pdf->Cell(24, 4, 'Paraf', 1, 0, 'C');
		$pdf->Cell(36, 8, 'Kondisi Screen Ayakan', 1, 0, 'C');
		$pdf->Cell(25, 4, '', 0, 1, 'C');

		$pdf->Cell(96, 0, '', 0, 0, 'L');
		$pdf->Cell(12, 4, 'Sc. Mess', 1, 0, 'C');
		$pdf->Cell(11, 4, 'Kerikil', 1, 0, 'C');
		$pdf->Cell(11, 4, 'Benang', 1, 0, 'C');
		$pdf->Cell(12, 4, 'Produksi', 1, 0, 'C');
		$pdf->Cell(12, 4, 'QC', 1, 0, 'C');
		$pdf->Cell(36, 0, '', 0, 0, 'C');
		$pdf->Cell(25, 4, '', 0, 1, 'C');

		$pdf->SetFont('times', '', 7);
		foreach ($pengayakan_data as $pengayakan) {
			$created_date = (new DateTime($pengayakan->date))->format('d-m-Y');
			$ex_date = (new DateTime($pengayakan->expired_date))->format('d-m-Y');
			$nama_qc = $this->pegawai_model->get_nama_lengkap($pengayakan->username);
			$nama_prod = $this->pegawai_model->get_nama_lengkap($pengayakan->nama_produksi);

			$pdf->Cell(15, 5, $created_date, 1, 0, 'C');
			$pdf->Cell(8, 5, $pengayakan->shift, 1, 0, 'C');
			$pdf->Cell(24, 5, $pengayakan->nama_barang, 1, 0, 'L');
			$pdf->Cell(18, 5, $pengayakan->kode_produksi, 1, 0, 'C');
			$pdf->Cell(15, 5, $ex_date, 1, 0, 'C');
			$pdf->Cell(16, 5, $pengayakan->jumlah_barang, 1, 0, 'C');
			$pdf->Cell(12, 5, $pengayakan->kba_screenmess, 1, 0, 'C');
			$pdf->Cell(11, 5, $pengayakan->kba_kerikil, 1, 0, 'C');
			$pdf->Cell(11, 5, $pengayakan->kba_benang, 1, 0, 'C');
			$pdf->Cell(12, 5, $pengayakan->nama_produksi, 1, 0, 'C');
			$pdf->Cell(12, 5, $nama_qc, 1, 0, 'C');
			$pdf->Cell(36, 5, $pengayakan->kondisi, 1, 0, 'C');
			$pdf->Ln();
		}

		$pdf->SetFont('times', 'I', 7);
		$pdf->Cell(190, 5, 'QB 21/00', 0, 1, 'R');

		// =======================
		// Catatan & Tanda Tangan
		// =======================
		$pdf->SetY($pdf->GetY() + 2);
		$pdf->SetFont('times', '', 8);
		$pdf->Cell(5, 3, 'Catatan : ', 0, 1, 'L');
		foreach ($pengayakan_data as $item) {
			if (!empty($item->catatan)) {
				$pdf->Cell(13, 0, '', 0, 0, 'L');
				$pdf->Cell(13, 0, ' - ' . $item->catatan, 0, 1, 'L');
			}
		}

		$y_after_keterangan = $pdf->GetY() + 2;
		$status_verifikasi = true;
		foreach ($pengayakan_data as $item) {
			if ($item->status_spv != '1') {
				$status_verifikasi = false;
				break;
			}
		}

		$pdf->SetFont('times', '', 8);
		$pdf->SetTextColor(0, 0, 0);

		// if ($status_verifikasi) {
		// 	$y_verifikasi = $y_after_keterangan;

		// // Dibuat oleh (QC)
		// 	$pdf->SetXY(25, $y_verifikasi + 5);
		// 	$pdf->Cell(35, 5, 'Dibuat Oleh,', 0, 0, 'C');
		// 	$pdf->SetXY(25, $y_verifikasi + 10);
		// 	$pdf->SetFont('times', 'U', 8); // underline
		// 	$pdf->Cell(35, 5, $data['pengayakan']->nama_lengkap_qc, 0, 1, 'C');
		// 	$pdf->SetFont('times', '', 8); 
		// 	$pdf->Cell(65, 5, 'QC Inspector', 0, 0, 'C');

		// // // Diketahui oleh (Produksi)
		// // 	$pdf->SetXY(90, $y_verifikasi + 5);
		// // 	$pdf->Cell(35, 5, 'Diketahui Oleh,', 0, 0, 'C');
		// // 	if ($data['pengayakan']->status_produksi == 1 && !empty($data['pengayakan']->nama_produksi)) {
		// // 		$update_tanggal_prod = (new DateTime($data['pengayakan']->tgl_update_prod))->format('d-m-Y | H:i');
		// // 		$qr_text_produksi = "Diketahui secara digital oleh,\n" . $data['pengayakan']->nama_lengkap_produksi . "\nForeman/Forelady Produksi\n" . $update_tanggal_prod;
		// // 		$pdf->write2DBarcode($qr_text_produksi, 'QRCODE,L', 100, $y_verifikasi + 10, 15, 15, null, 'N');
		// // 		$pdf->SetXY(90, $y_verifikasi + 24);
		// // 		$pdf->Cell(35, 5, 'Foreman/Forelady Produksi', 0, 0, 'C');
		// // 	} else {
		// // 		$pdf->SetXY(90, $y_verifikasi + 10);
		// // 		$pdf->Cell(35, 5, 'Belum Diverifikasi', 0, 0, 'C');
		// // 	}

		// 	// Diketahui oleh (Produksi) - tanpa barcode
		// 	$pdf->SetXY(90, $y_verifikasi + 5);
		// 	$pdf->Cell(35, 5, 'Diketahui Oleh,', 0, 0, 'C');

		// 	if ($data['pengayakan']->status_produksi == 1 && !empty($data['pengayakan']->nama_produksi)) {
		// 		$update_tanggal_prod = (new DateTime($data['pengayakan']->tgl_update_prod))->format('d-m-Y | H:i');

		// 		$pdf->SetFont('times', 'U', 8);
		// 		$pdf->SetXY(90, $y_verifikasi + 10);
		// 		$pdf->Cell(35, 5, $data['pengayakan']->nama_produksi, 0, 1, 'C');

		// 		$pdf->SetFont('times', '', 8);
		// 		$pdf->SetXY(90, $y_verifikasi + 15);
		// 		$pdf->Cell(35, 5, 'Foreman/Forelady Produksi', 0, 1, 'C');

		// 		// $pdf->SetXY(90, $y_verifikasi + 20);
		// 		// $pdf->Cell(35, 5, $update_tanggal_prod, 0, 0, 'C');
		// 	} else {
		// 		$pdf->SetFont('times', '', 8);
		// 		$pdf->SetXY(90, $y_verifikasi + 10);
		// 		$pdf->Cell(35, 5, 'Belum Diverifikasi', 0, 0, 'C');
		// 	}


		// // Disetujui oleh (SPV)
		// 	$pdf->SetXY(150, $y_verifikasi + 5);
		// 	$pdf->Cell(49, 5, 'Disetujui Oleh,', 0, 0, 'C');
		// 	$update_tanggal = (new DateTime($data['pengayakan']->tgl_update))->format('d-m-Y | H:i');
		// 	$qr_text = "Diverifikasi secara digital oleh,\n" . $data['pengayakan']->nama_lengkap_spv . "\nSPV QC Bread Crumb\n" . $update_tanggal;
		// 	$pdf->write2DBarcode($qr_text, 'QRCODE,L', 167, $y_verifikasi + 10, 15, 15, null, 'N');
		// 	$pdf->SetXY(150, $y_verifikasi + 24);
		// 	$pdf->Cell(49, 5, 'Supervisor QC', 0, 0, 'C');
		// } else {
		// 	$pdf->SetTextColor(255, 0, 0); 
		// 	$pdf->SetFont('times', '', 8);
		// 	$pdf->SetXY(100, $y_after_keterangan);
		// 	$pdf->Cell(80, 5, 'Data Belum Diverifikasi', 0, 0, 'C');
		// }

		$y_ttd   = $pdf->GetY() + 6;
		$qr_size = 15;

		$qc_usernames  = [];
		$qc_created_at = null;

		foreach ($pengayakan_data as $item) {
			if (!empty($item->username)) {
				$qc_usernames[] = $item->username;
			}

			if (!$qc_created_at && !empty($item->created_at)) {
				$qc_created_at = $item->created_at;
			}
		}

		$qc_usernames = array_unique($qc_usernames);

		$qc_nama_lengkap = [];
		foreach ($qc_usernames as $username) {
			$nama = $this->pegawai_model->get_nama_lengkap($username);
			if (!empty($nama)) {
				$qc_nama_lengkap[] = $nama;
			}
		}

		$qc_nama_text = !empty($qc_nama_lengkap)
			? implode(', ', array_unique($qc_nama_lengkap))
			: '-';

		$qc_tanggal = $qc_created_at
			? (new DateTime($qc_created_at))->format('d-m-Y | H:i')
			: '-';

		$qr_qc_text = "Dibuat secara digital oleh,\n"
			. $qc_nama_text . "\n"
			. "QC Inspector\n"
			. $qc_tanggal;

		$qr_produksi_text = null;

		if (!empty($data['pengayakan']->nama_lengkap_produksi) && !empty($data['pengayakan']->tgl_update_prod)) {
			$prod_tanggal = (new DateTime($data['pengayakan']->tgl_update_prod ?? $data['pengayakan']->tgl_update_prod))
				->format('d-m-Y | H:i');

			$qr_produksi_text = "Diketahui secara digital oleh,\n"
				. $data['pengayakan']->nama_lengkap_produksi . "\n"
				. "Foreman/Forelady Produksi\n"
				. $prod_tanggal;
		}

		$spv_tanggal = !empty($data['pengayakan']->tgl_update)
			? (new DateTime($data['pengayakan']->tgl_update))->format('d-m-Y | H:i')
			: '-';

		$qr_spv_text = "Disetujui secara digital oleh,\n"
			. $data['pengayakan']->nama_lengkap_spv . "\n"
			. "Supervisor QC Bread Crumb\n"
			. $spv_tanggal;

		if ($status_verifikasi) {
			$pdf->SetFont('times', '', 8);
			$pdf->SetXY(20, $y_ttd);
			$pdf->Cell(45, 5, 'Dibuat Oleh,', 0, 0, 'C');
			$pdf->SetXY(85, $y_ttd);
			$pdf->Cell(45, 5, 'Diketahui Oleh,', 0, 0, 'C');
			$pdf->SetXY(150, $y_ttd);
			$pdf->Cell(45, 5, 'Disetujui Oleh,', 0, 1, 'C');
			$pdf->write2DBarcode($qr_qc_text, 'QRCODE,L', 35, $y_ttd + 5, $qr_size, $qr_size, null, 'N');
			if ($qr_produksi_text) {
				$pdf->write2DBarcode($qr_produksi_text, 'QRCODE,L', 100, $y_ttd + 5, $qr_size, $qr_size, null, 'N');
			}
			$pdf->write2DBarcode($qr_spv_text, 'QRCODE,L', 165, $y_ttd + 5, $qr_size, $qr_size, null, 'N');
			$pdf->SetXY(20, $y_ttd + 20);
			$pdf->Cell(45, 5, 'QC Inspector', 0, 0, 'C');
			$pdf->SetXY(85, $y_ttd + 20);
			$pdf->Cell(45, 5, 'Foreman/Forelady Produksi', 0, 0, 'C');
			$pdf->SetXY(150, $y_ttd + 20);
			$pdf->Cell(45, 5, 'Supervisor QC', 0, 1, 'C');
		} else {
			$pdf->SetFont('times', '', 8);
			$pdf->SetTextColor(255, 0, 0);
			$pdf->SetXY(80, $y_ttd);
			$pdf->Cell(80, 6, 'Data Belum Diverifikasi', 0, 1, 'C');
			$pdf->SetTextColor(0, 0, 0);
		}

		$pdf->setPrintFooter(false);
		$currentDate = date('d-m-Y');
		$filename = "Pengayakan_{$currentDate}.pdf";
		$pdf->Output($filename, 'I');
	}
}

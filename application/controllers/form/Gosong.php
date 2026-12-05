<?php

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

defined('BASEPATH') or exit('No direct script access allowed');

class Gosong extends MY_Controller
{

	public function __construct()
	{
		parent::__construct();

		$this->load->library('form_validation');
		$this->load->model('auth_model');
		$this->load->model('gosong_model');
		$this->load->model('pegawai_model');
		if (!$this->auth_model->current_user()) {
			redirect('login');
		}
	}

	public function index()
	{
		$this->load->library('pagination');

		$tanggal = trim($this->input->get('tanggal', TRUE) ?? '');
		$shift   = trim($this->input->get('shift', TRUE) ?? '');

		$config['base_url'] = base_url('gosong/index');
		$config['total_rows'] = $this->gosong_model->count_gosong_by_plant(
			$tanggal,
			$shift
		);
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
			'gosong' => $this->gosong_model->get_data_by_plant(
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

		$this->active_nav = 'gosong';
		$this->render('form/gosong/gosong', $data);
	}

	public function detail($uuid)
	{
		$gosong = $this->gosong_model->get_by_uuid($uuid);

		if (!$gosong) {
			show_404();
			return;
		}

		$is_popup = $this->input->get('popup') == '1';

		$data = [
			'gosong'   => $gosong,
			'is_popup' => $is_popup
		];

		$this->active_nav = 'gosong';

		if ($is_popup) {
			$this->load->view('form/gosong/gosong-detail', $data);
		} else {
			$this->render('form/gosong/gosong-detail', $data);
		}
	}

	public function tambah()
	{

		$rules = $this->gosong_model->rules();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {
			$insert = $this->gosong_model->insert();
			if ($insert) {
				$this->session->set_flashdata('success_msg', 'Data Roti Gosong berhasil di simpan');
				redirect('gosong');
			} else {
				$this->session->set_flashdata('error_msg', 'Data Roti Gosong di simpan');
				redirect('gosong');
			}
		}

		$this->active_nav = 'gosong';
		$this->render('form/gosong/gosong-tambah');
	}

	public function edit($uuid)
	{
		$rules = $this->gosong_model->rules();
		$this->form_validation->set_rules($rules);

		$gosong = $this->gosong_model->get_by_uuid($uuid);

		if (!$gosong) {
			$this->session->set_flashdata('error_msg', 'Data tidak ditemukan.');
			redirect('gosong');
		}

		$shift_number = substr($gosong->shift, 0, 1);
		$shift_group  = substr($gosong->shift, 1, 1);

		if ($this->form_validation->run() == TRUE) {
			$update = $this->gosong_model->update($uuid);
			if ($update) {
				$this->session->set_flashdata('success_msg', 'Data Roti Gosong berhasil di Update');
				redirect('gosong');
			} else {
				$this->session->set_flashdata('error_msg', 'Data Roti Gosong gagal di Update');
				redirect('gosong');
			}
		}

		$data = array(
			'gosong' => $gosong,
			'shift_number' => $shift_number,
			'shift_group'  => $shift_group,
		);

		$this->active_nav = 'gosong';
		$this->render('form/gosong/gosong-edit', $data);
	}

	public function delete($uuid = null)
	{
		if (!$uuid) {
			$this->session->set_flashdata('error_msg', 'ID tidak ditemukan.');
			redirect('gosong');
		}

		$deleted = $this->gosong_model->delete_by_uuid($uuid);

		if ($deleted) {
			$this->session->set_flashdata('success_msg', 'Data Roti Gosong berhasil dihapus.');
		} else {
			$this->session->set_flashdata('error_msg', 'Gagal menghapus data.');
		}

		redirect('gosong');
	}


	public function verifikasi()
	{
		$data = array(
			'gosong' => $this->gosong_model->get_data_by_plant()
		);

		$this->active_nav = 'gosong';
		$this->render('form/gosong/gosong', $data);
	}

	public function verifikasi_produksi($uuid)
	{
		if ((int) $this->session->userdata('tipe_user') !== 3) {
			show_error('Anda tidak memiliki akses untuk melakukan approve produksi.', 403);
			return;
		}

		$update = $this->gosong_model->verifikasi_produksi($uuid);

		if ($update) {
			$this->session->set_flashdata(
				'success_msg',
				'Data Roti Gosong berhasil di-approve oleh Produksi.'
			);
		} else {
			$this->session->set_flashdata(
				'error_msg',
				'Data Roti Gosong gagal di-approve atau sudah diproses.'
			);
		}

		redirect('gosong');
	}

	public function verifikasi_massal()
	{
		if ($this->input->method(TRUE) !== 'POST') {
			show_error('Method tidak diizinkan.', 405);
			return;
		}

		$tipe_user = (int) $this->session->userdata('tipe_user');

		$tanggal = trim($this->input->post('tanggal', TRUE) ?? '');
		$shift = trim($this->input->post('shift', TRUE) ?? '');
		$jenis_verifikasi = trim($this->input->post('jenis_verifikasi', TRUE) ?? '');

		// Validasi hak akses
		if (
			!in_array($jenis_verifikasi, ['spv', 'produksi']) ||
			($jenis_verifikasi === 'spv' && !in_array($tipe_user, [0, 1, 2, 9])) ||
			($jenis_verifikasi === 'produksi' && !in_array($tipe_user, [0, 1, 3, 9]))
		) {
			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode([
					'success' => false,
					'message' => 'Anda tidak memiliki hak akses untuk verifikasi ini.'
				]));
		}

		// Validasi tanggal
		$tanggal_obj = DateTime::createFromFormat('!Y-m-d', $tanggal);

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

		// Validasi shift Gosong
		$daftar_shift = [
			'',
			'semua',
			'1A',
			'1B',
			'1C',
			'2A',
			'2B',
			'2C',
			'3A',
			'3B',
			'3C'
		];

		if (!in_array($shift, $daftar_shift)) {
			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode([
					'success' => false,
					'message' => 'Shift tidak valid.'
				]));
		}

		$updated = $this->gosong_model->verifikasi_massal(
			$tanggal,
			$shift,
			$jenis_verifikasi
		);

		if ($updated === false) {
			$response = [
				'success' => false,
				'message' => 'Verifikasi massal Gosong gagal diproses.'
			];
		} elseif ($updated > 0) {
			$nama_verifikasi = $jenis_verifikasi === 'spv'
				? 'SPV'
				: 'Produksi';

			$response = [
				'success' => true,
				'updated' => $updated,
				'message' => 'Verifikasi massal Gosong oleh ' .
					$nama_verifikasi . ' berhasil.'
			];
		} else {
			$response = [
				'success' => false,
				'updated' => 0,
				'message' => 'Tidak ada data Gosong yang memenuhi syarat verifikasi pada tanggal dan shift tersebut.'
			];
		}

		return $this->output
			->set_content_type('application/json')
			->set_output(json_encode($response));
	}

	public function status($uuid)
	{
		$rules = $this->gosong_model->rules_verifikasi();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {

			$update = $this->gosong_model->verifikasi_update($uuid);
			if ($update) {
				$this->session->set_flashdata('success_msg', 'Status Roti Gosong berhasil di Update');
				redirect('gosong/verifikasi');
			} else {
				$this->session->set_flashdata('error_msg', 'Status Roti Gosong gagal di Update');
				redirect('gosong/verifikasi');
			}
		}

		$data = array(
			'gosong' => $this->gosong_model->get_by_uuid($uuid),
		);

		$this->active_nav = 'gosong';
		$this->render('form/gosong/gosong-status', $data);
	}

	public function audit()
	{
		$data = array(
			'gosong' => $this->gosong_model->get_audit_by_plant()
		);

		$this->active_nav = 'gosong';

		$this->render(
			'form/gosong/gosong-audit',
			$data
		);
	}


	public function edit_audit($uuid)
	{
		$gosong = $this->gosong_model->get_audit_by_uuid($uuid);

		if (!$gosong) {
			$this->session->set_flashdata(
				'error_msg',
				'Data Audit Roti Gosong tidak ditemukan.'
			);
			redirect('gosong/audit');
			return;
		}

		$rules = $this->gosong_model->rules();
		$this->form_validation->set_rules($rules);

		$shift_number = substr($gosong->shift, 0, 1);
		$shift_group = substr($gosong->shift, 1, 1);

		if ($this->form_validation->run() == TRUE) {
			$update = $this->gosong_model->update_audit($uuid);

			if ($update) {
				$this->session->set_flashdata(
					'success_msg',
					'Data Audit Roti Gosong berhasil diupdate.'
				);
			} else {
				$this->session->set_flashdata(
					'error_msg',
					'Data Audit Roti Gosong gagal diupdate.'
				);
			}

			redirect('gosong/audit');
			return;
		}

		$data = [
			'gosong' => $gosong,
			'shift_number' => $shift_number,
			'shift_group' => $shift_group,
			'mode' => 'audit'
		];

		$this->active_nav = 'gosong';

		$this->render('form/gosong/gosong-edit', $data);
	}


	public function detail_audit($uuid)
	{
		$gosong = $this->gosong_model->get_audit_by_uuid($uuid);

		if (!$gosong) {
			$this->session->set_flashdata(
				'error_msg',
				'Data Audit Roti Gosong tidak ditemukan.'
			);
			redirect('gosong/audit');
			return;
		}

		$data = [
			'gosong' => $gosong,
			'mode' => 'audit'
		];

		$this->active_nav = 'gosong';

		$this->render('form/gosong/gosong-detail', $data);
	}


	public function cetak()
	{
		$tanggal = $this->input->post('tanggal');

		log_message('debug', 'Tanggal yang dipilih: ' . print_r($tanggal, true));

		if (empty($tanggal)) {
			show_error('Tidak ada tanggal yang dipilih', 404);
		}

		$plant = $this->session->userdata('plant');

		$gosong_data = $this->gosong_model->get_by_date($tanggal, $plant);
		$gosong_data_verif = $this->gosong_model->get_last_verif_by_date($tanggal, $plant);

		if (!$gosong_data || !$gosong_data_verif) {
			show_error('Data tidak ditemukan, Pilih tanggal yang ingin dicetak', 404);
		}

		$data['gosong'] = $gosong_data_verif;
		// Ambil nama lengkap hanya sekali
		$data['gosong']->nama_lengkap_qc = $this->pegawai_model->get_nama_lengkap($data['gosong']->username);
		$data['gosong']->nama_lengkap_spv = $this->pegawai_model->get_nama_lengkap($data['gosong']->nama_spv);
		$data['gosong']->nama_lengkap_produksi = $data['gosong']->nama_produksi;

		require_once APPPATH . 'third_party/tcpdf/tcpdf.php';
		$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, 'LEGAL', true, 'UTF-8', false);
		$pdf->setPrintHeader(false);
		$pdf->SetMargins(10, 9.5, 10);
		$pdf->AddPage();
		$pdf->SetFont('times', 'B', 12);

		$logo_path = FCPATH . 'assets/img/logo.jpg';
		if (file_exists($logo_path)) {
			$pdf->Image($logo_path, 10, 10, 35);
		}

		$pdf->Write(9, "\n");
		$pdf->MultiCell(0, 5, 'LAPORAN ROTI GOSONG', 0, 'C');
		$pdf->Ln(5);

		$pdf->SetFont('times', '', 9);
		$pdf->Cell(40, 8, 'Tanggal', 1, 0, 'C');
		$pdf->Cell(30, 8, 'Shift', 1, 0, 'C');
		$pdf->Cell(50, 8, 'Total Berat (Kg)', 1, 1, 'C');

		$pdf->SetFont('times', '', 8);
		foreach ($gosong_data as $gosong) {
			$created_date = (new DateTime($gosong->date))->format('d-m-Y');

			$pdf->Cell(40, 8, $created_date, 1, 0, 'C');
			$pdf->Cell(30, 8, $gosong->shift, 1, 0, 'C');
			$pdf->Cell(50, 8, $gosong->total_berat, 1, 0, 'L');
			$pdf->Ln();
		}

		$y_after_keterangan = $pdf->GetY() + 2;
		$status_verifikasi = true;
		foreach ($gosong_data as $item) {
			if ($item->status_spv != '1') {
				$status_verifikasi = false;
				break;
			}
		}

		$pdf->SetFont('times', '', 8);
		$pdf->SetTextColor(0, 0, 0);

		if ($status_verifikasi) {
			$y_verifikasi = $y_after_keterangan;

			$pdf->SetXY(25, $y_verifikasi + 5);
			$pdf->Cell(35, 5, 'Dibuat Oleh,', 0, 0, 'C');
			if (!empty($data['gosong']->nama_lengkap_qc)) {
				$update_tanggal_qc = !empty($data['gosong']->created_at)
					? (new DateTime($data['gosong']->created_at))->format('d-m-Y | H:i')
					: date('d-m-Y | H:i');

				$qr_text_qc = "Dibuat secara digital oleh,\n" .
					$data['gosong']->nama_lengkap_qc . "\nQC Inspector\n" . $update_tanggal_qc;
				$pdf->write2DBarcode($qr_text_qc, 'QRCODE,L', 35, $y_verifikasi + 10, 15, 15, null, 'N');
				$pdf->SetXY(25, $y_verifikasi + 24);
				$pdf->Cell(35, 5, 'QC Inspector', 0, 0, 'C');
			} else {
				$pdf->SetXY(25, $y_verifikasi + 10);
				$pdf->Cell(35, 5, 'Belum Diverifikasi', 0, 0, 'C');
			}

			$pdf->SetXY(90, $y_verifikasi + 5);
			$pdf->Cell(35, 5, 'Diketahui Oleh,', 0, 0, 'C');
			if ($data['gosong']->status_produksi == 1 && !empty($data['gosong']->nama_produksi)) {
				$update_tanggal_prod = (new DateTime($data['gosong']->tgl_update_produksi))
					->modify('+1 hour')
					->format('d-m-Y | H:i');

				$qr_text_produksi = "Diketahui secara digital oleh,\n" .
					$data['gosong']->nama_lengkap_produksi .
					"\nForeman/Forelady Produksi\n" . $update_tanggal_prod;

				$pdf->write2DBarcode($qr_text_produksi, 'QRCODE,L', 100, $y_verifikasi + 10, 15, 15, null, 'N');
				$pdf->SetXY(90, $y_verifikasi + 24);
				$pdf->Cell(35, 5, 'Foreman/Forelady Produksi', 0, 0, 'C');
			} else {
				$pdf->SetXY(90, $y_verifikasi + 10);
				$pdf->Cell(35, 5, 'Belum Diverifikasi', 0, 0, 'C');
			}

			// Disetujui oleh (SPV)
			$pdf->SetXY(150, $y_verifikasi + 5);
			$pdf->Cell(49, 5, 'Disetujui Oleh,', 0, 0, 'C');
			$update_tanggal = (new DateTime($data['gosong']->tgl_update_spv))->format('d-m-Y | H:i');
			$qr_text = "Diverifikasi secara digital oleh,\n" . $data['gosong']->nama_lengkap_spv . "\nSPV QC Bread Crumb\n" . $update_tanggal;
			$pdf->write2DBarcode($qr_text, 'QRCODE,L', 167, $y_verifikasi + 10, 15, 15, null, 'N');
			$pdf->SetXY(150, $y_verifikasi + 24);
			$pdf->Cell(49, 5, 'Supervisor QC', 0, 0, 'C');
		} else {
			$pdf->SetTextColor(255, 0, 0);
			$pdf->SetFont('times', '', 8);
			$pdf->SetXY(100, $y_after_keterangan);
			$pdf->Cell(80, 5, 'Data Belum Diverifikasi', 0, 0, 'C');
		}

		$pdf->setPrintFooter(false);
		$currentDate = date('d-m-Y');
		$filename = "gosong_{$currentDate}.pdf";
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

		$gosong_data = $this->gosong_model->get_audit_by_date($tanggal, $plant);
		$gosong_data_verif = $this->gosong_model->get_last_verif_by_date($tanggal, $plant);

		if (!$gosong_data || !$gosong_data_verif) {
			show_error('Data tidak ditemukan, Pilih tanggal yang ingin dicetak', 404);
		}

		$data['gosong'] = $gosong_data_verif;
		// Ambil nama lengkap hanya sekali
		$data['gosong']->nama_lengkap_qc = $this->pegawai_model->get_nama_lengkap($data['gosong']->username);
		$data['gosong']->nama_lengkap_spv = $this->pegawai_model->get_nama_lengkap($data['gosong']->nama_spv);
		$data['gosong']->nama_lengkap_produksi = $data['gosong']->nama_produksi;

		require_once APPPATH . 'third_party/tcpdf/tcpdf.php';
		$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, 'LEGAL', true, 'UTF-8', false);
		$pdf->setPrintHeader(false);
		$pdf->SetMargins(10, 9.5, 10);
		$pdf->AddPage();
		$pdf->SetFont('times', 'B', 12);

		$logo_path = FCPATH . 'assets/img/logo.jpg';
		if (file_exists($logo_path)) {
			$pdf->Image($logo_path, 10, 10, 35);
		}

		$pdf->Write(9, "\n");
		$pdf->MultiCell(0, 5, 'LAPORAN ROTI GOSONG', 0, 'C');
		$pdf->Ln(5);

		$pdf->SetFont('times', '', 9);
		$pdf->Cell(40, 8, 'Tanggal', 1, 0, 'C');
		$pdf->Cell(30, 8, 'Shift', 1, 0, 'C');
		$pdf->Cell(50, 8, 'Total Berat (Kg)', 1, 1, 'C');

		$pdf->SetFont('times', '', 8);
		foreach ($gosong_data as $gosong) {
			$created_date = (new DateTime($gosong->date))->format('d-m-Y');

			$pdf->Cell(40, 8, $created_date, 1, 0, 'C');
			$pdf->Cell(30, 8, $gosong->shift, 1, 0, 'C');
			$pdf->Cell(50, 8, $gosong->total_berat, 1, 0, 'L');
			$pdf->Ln();
		}

		$y_after_keterangan = $pdf->GetY() + 2;
		$status_verifikasi = true;
		foreach ($gosong_data as $item) {
			if ($item->status_spv != '1') {
				$status_verifikasi = false;
				break;
			}
		}

		$pdf->SetFont('times', '', 8);
		$pdf->SetTextColor(0, 0, 0);

		if ($status_verifikasi) {
			$y_verifikasi = $y_after_keterangan;

			$pdf->SetXY(25, $y_verifikasi + 5);
			$pdf->Cell(35, 5, 'Dibuat Oleh,', 0, 0, 'C');
			if (!empty($data['gosong']->nama_lengkap_qc)) {
				$update_tanggal_qc = !empty($data['gosong']->created_at)
					? (new DateTime($data['gosong']->created_at))->format('d-m-Y | H:i')
					: date('d-m-Y | H:i');

				$qr_text_qc = "Dibuat secara digital oleh,\n" .
					$data['gosong']->nama_lengkap_qc . "\nQC Inspector\n" . $update_tanggal_qc;
				$pdf->write2DBarcode($qr_text_qc, 'QRCODE,L', 35, $y_verifikasi + 10, 15, 15, null, 'N');
				$pdf->SetXY(25, $y_verifikasi + 24);
				$pdf->Cell(35, 5, 'QC Inspector', 0, 0, 'C');
			} else {
				$pdf->SetXY(25, $y_verifikasi + 10);
				$pdf->Cell(35, 5, 'Belum Diverifikasi', 0, 0, 'C');
			}

			$pdf->SetXY(90, $y_verifikasi + 5);
			$pdf->Cell(35, 5, 'Diketahui Oleh,', 0, 0, 'C');
			if ($data['gosong']->status_produksi == 1 && !empty($data['gosong']->nama_produksi)) {
				$update_tanggal_prod = (new DateTime($data['gosong']->tgl_update_produksi))
					->modify('+1 hour')
					->format('d-m-Y | H:i');

				$qr_text_produksi = "Diketahui secara digital oleh,\n" .
					$data['gosong']->nama_lengkap_produksi .
					"\nForeman/Forelady Produksi\n" . $update_tanggal_prod;

				$pdf->write2DBarcode($qr_text_produksi, 'QRCODE,L', 100, $y_verifikasi + 10, 15, 15, null, 'N');
				$pdf->SetXY(90, $y_verifikasi + 24);
				$pdf->Cell(35, 5, 'Foreman/Forelady Produksi', 0, 0, 'C');
			} else {
				$pdf->SetXY(90, $y_verifikasi + 10);
				$pdf->Cell(35, 5, 'Belum Diverifikasi', 0, 0, 'C');
			}

			// Disetujui oleh (SPV)
			$pdf->SetXY(150, $y_verifikasi + 5);
			$pdf->Cell(49, 5, 'Disetujui Oleh,', 0, 0, 'C');
			$update_tanggal = (new DateTime($data['gosong']->tgl_update_spv))->format('d-m-Y | H:i');
			$qr_text = "Diverifikasi secara digital oleh,\n" . $data['gosong']->nama_lengkap_spv . "\nSPV QC Bread Crumb\n" . $update_tanggal;
			$pdf->write2DBarcode($qr_text, 'QRCODE,L', 167, $y_verifikasi + 10, 15, 15, null, 'N');
			$pdf->SetXY(150, $y_verifikasi + 24);
			$pdf->Cell(49, 5, 'Supervisor QC', 0, 0, 'C');
		} else {
			$pdf->SetTextColor(255, 0, 0);
			$pdf->SetFont('times', '', 8);
			$pdf->SetXY(100, $y_after_keterangan);
			$pdf->Cell(80, 5, 'Data Belum Diverifikasi', 0, 0, 'C');
		}

		$pdf->setPrintFooter(false);
		$currentDate = date('d-m-Y');
		$filename = "gosong_{$currentDate}.pdf";
		$pdf->Output($filename, 'I');
	}

	public function export_excel()
	{
		$this->load->model('gosong_model');

		$bulan = $this->input->post('bulan');
		if (!$bulan) show_error('Bulan tidak dipilih', 404);

		[$tahun, $bulanAngka] = explode('-', $bulan);
		$plant = $this->session->userdata('plant');

		$dataGosong = $this->gosong_model->get_by_month($tahun, $bulanAngka, $plant);
		if (!$dataGosong) show_error('Data kosong', 404);

		$template = FCPATH . 'assets/excel/Roti Gosong Update.xlsx';
		if (!file_exists($template)) {
			show_error('Template Excel tidak ditemukan', 404);
		}

		$spreadsheet = IOFactory::load($template);
		$sheet = $spreadsheet->getActiveSheet();

		// ================== JUDUL BULAN ==================
		$namaBulan = [
			'01' => 'JANUARI',
			'02' => 'FEBRUARI',
			'03' => 'MARET',
			'04' => 'APRIL',
			'05' => 'MEI',
			'06' => 'JUNI',
			'07' => 'JULI',
			'08' => 'AGUSTUS',
			'09' => 'SEPTEMBER',
			'10' => 'OKTOBER',
			'11' => 'NOVEMBER',
			'12' => 'DESEMBER'
		];

		$judul = "{$namaBulan[$bulanAngka]} {$tahun}";
		// $sheet->mergeCells('A4:CN4');
		$sheet->setCellValue('A4', $judul);
		$sheet->getStyle('A4')->getFont()->setBold(true);
		$sheet->getStyle('A4')->getAlignment()
			->setHorizontal(Alignment::HORIZONTAL_CENTER)
			->setVertical(Alignment::VERTICAL_CENTER);

		// ================== TANGGAL UNIQUE ==================
		$tanggalList = [];
		foreach ($dataGosong as $d) {
			$tanggalList[$d->date] = true;
		}
		$tanggalList = array_keys($tanggalList);
		sort($tanggalList);

		// ================== HEADER TANGGAL ==================
		$startColIndex = 3; // kolom C

		foreach ($tanggalList as $tgl) {

			$colStart = Coordinate::stringFromColumnIndex($startColIndex);
			$colEnd   = Coordinate::stringFromColumnIndex($startColIndex + 2);

			// tanggal (HANYA ANGKA TANGGAL)
			$sheet->mergeCells("{$colStart}8:{$colEnd}8");
			$sheet->setCellValue("{$colStart}8", date('d', strtotime($tgl)));
			$sheet->getStyle("{$colStart}8")->getAlignment()
				->setHorizontal(Alignment::HORIZONTAL_CENTER);

			// shift huruf
			$sheet->setCellValue("{$colStart}9", 'A');
			$sheet->setCellValue(Coordinate::stringFromColumnIndex($startColIndex + 1) . '9', 'B');
			$sheet->setCellValue(Coordinate::stringFromColumnIndex($startColIndex + 2) . '9', 'C');

			$startColIndex += 3;
		}

		// ================== SHIFT ANGKA ==================
		for ($i = 1; $i <= 3; $i++) {
			$sheet->setCellValue('B' . (9 + $i), $i);
		}

		// ================== ISI DATA ==================
		foreach ($dataGosong as $d) {

			$shiftAngka = (int) substr($d->shift, 0, 1); // 1,2,3
			$shiftHuruf = substr($d->shift, 1, 1);      // A,B,C

			$row = 9 + $shiftAngka;

			$tglIndex = array_search($d->date, $tanggalList);
			if ($tglIndex === false) continue;

			$baseCol = 3 + ($tglIndex * 3);
			$offset  = ['A' => 0, 'B' => 1, 'C' => 2];

			if (!isset($offset[$shiftHuruf])) continue;

			$col = Coordinate::stringFromColumnIndex($baseCol + $offset[$shiftHuruf]);
			$sheet->setCellValue($col . $row, $d->total_berat);
		}

		// ================== OUTPUT ==================
		ob_end_clean();

		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header("Content-Disposition: attachment; filename=Roti_Gosong_{$bulan}.xlsx");
		header('Cache-Control: max-age=0');

		$writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
		$writer->save('php://output');
		exit;
	}
}

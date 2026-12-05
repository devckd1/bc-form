<?php 
date_default_timezone_set('Asia/Jakarta');
use Ramsey\Uuid\Uuid;


class Ketidaksesuaian_model extends CI_Model {
	
	public function rules()
	{
		return[
			[
				'field' => 'date',
				'label' => 'Date',
				'rules' => 'required'
			],
			[
				'field' => 'shift',
				'label' => 'Shift',
				'rules' => 'required'
			],
			[
				'field' => 'waktu',
				'label' => 'Time',
				'rules' => 'required'
			],
			[
				'field' => 'nama_produk',
				'label' => 'Name of Product',
				'rules' => 'required'
			],
			[
				'field' => 'jumlah',
				'label' => 'Amount of Product',
				'rules' => 'required'
			],
			[
				'field' => 'ketidaksesuaian',
				'label' => 'Nonconformity',
				'rules' => 'required'
			],
			[
				'field' => 'penyebab',
				'label' => 'Causes',
				// 'rules' => 'required'
			],
			[
				'field' => 'tindakan',
				'label' => 'Corrective Action',
				// 'rules' => 'required'
			],
			[
				'field' => 'verifikasi',
				'label' => 'Verification',
				// 'rules' => 'required'
			],
			[
				'field' => 'catatan',
				'label' => 'Notes',
				// 'rules' => 'required'
			]
		];
	}

	public function insert()
	{
		$produksi_data = $this->session->userdata('produksi_data');
		$nama_produksi = $produksi_data['nama_produksi'] ?? '';
		$uuid = Uuid::uuid4()->toString();
		$username = $this->session->userdata('username');
		$plant = $this->session->userdata('plant');
		$date = $this->input->post('date');
		$shift = $this->input->post('shift');
		$waktu = $this->input->post('waktu');
		$nama_produk = $this->input->post('nama_produk');
		$jumlah = $this->input->post('jumlah');
		$ketidaksesuaian = $this->input->post('ketidaksesuaian');
		$penyebab = $this->input->post('penyebab');
		$tindakan = $this->input->post('tindakan');
		$verifikasi = $this->input->post('verifikasi');
		$catatan = $this->input->post('catatan');
		$status_produksi = "1";
		$status_spv = "0";

		$data = array(
			'uuid' => $uuid,
			'username' => $username,
			'plant' => $plant,
			'date' => $date,
			'shift' => $shift,
			'waktu' => $waktu,
			'nama_produk' => $nama_produk,
			'jumlah' => $jumlah,
			'ketidaksesuaian' => $ketidaksesuaian,
			'penyebab' => $penyebab,
			'tindakan' => $tindakan,
			'verifikasi' => $verifikasi,
			'catatan' => $catatan,
			'status_produksi' => $status_produksi,
			'nama_produksi' => $nama_produksi,
			'status_spv' => $status_spv
		);

		$this->db->insert('ketidaksesuaian', $data);
		return($this->db->affected_rows() > 0) ? true :false;

	}

	public function update($uuid)
	{
		$username = $this->session->userdata('username');
		$date = $this->input->post('date');
		$shift = $this->input->post('shift');
		$waktu = $this->input->post('waktu');
		$nama_produk = $this->input->post('nama_produk');
		$jumlah = $this->input->post('jumlah');
		$ketidaksesuaian = $this->input->post('ketidaksesuaian');
		$penyebab = $this->input->post('penyebab');
		$tindakan = $this->input->post('tindakan');
		$verifikasi = $this->input->post('verifikasi');
		$catatan = $this->input->post('catatan');

		$old_data = $this->db->get_where('ketidaksesuaian', ['uuid'=>$uuid])->row_array();
		
		$data = array(
			'username' => $username,
			'date' => $date,
			'shift' => $shift,
			'waktu' => $waktu,
			'nama_produk' => $nama_produk,
			'jumlah' => $jumlah,
			'ketidaksesuaian' => $ketidaksesuaian,
			'penyebab' => $penyebab,
			'tindakan' => $tindakan,
			'verifikasi' => $verifikasi,
			'catatan' => $catatan,

			'modified_at' => date("Y-m-d H:i:s") 
		);

		
		$this->db->update('ketidaksesuaian', $data, ['uuid' => $uuid]);

        // ambil data baru setelah update
		$new_data = $this->db->get_where('ketidaksesuaian', ['uuid'=>$uuid])->row_array();

		if ($this->db->affected_rows() > 0) {
            // simpan log ke tabel khusus ketidaksesuaian_logs
			$this->activity_logger->log_activity(
				'update',
                'ketidaksesuaian_logs', // nama tabel log khusus ketidaksesuaian
                $uuid,
                $old_data,
                $new_data
            );
			return true;
		}
		return false;

	}

	public function rules_verifikasi()
	{
		return[
			[
				'field' => 'status_spv',
				'label' => 'Date',
				'rules' => 'required'
			],
			[
				'field' => 'catatan_spv',
				'label' => 'Notes'
			]
			
		];
	}

	public function verifikasi_update($uuid)
	{

		$nama_spv = $this->session->userdata('username');
		$status_spv = $this->input->post('status_spv');
		$catatan_spv = $this->input->post('catatan_spv');

		$data = array(
			'nama_spv' => $nama_spv,
			'status_spv' => $status_spv,
			'catatan_spv' => $catatan_spv,
			'tgl_update_spv' => date("Y-m-d H:i:s")
		);

		$this->db->update('ketidaksesuaian', $data, array('uuid' => $uuid));
		return($this->db->affected_rows() > 0) ? true :false;

	}

	public function rules_diketahui()
	{
		return[
			[
				'field' => 'status_produksi',
				'label' => 'Status',
				'rules' => 'required'
			],
			[
				'field' => 'catatan_produksi',
				'label' => 'Notes'
			]
			
		];
	}

	public function diketahui_update($uuid)
	{

		$nama_produksi = $this->session->userdata('username');
		$status_produksi = $this->input->post('status_produksi');
		$catatan_produksi = $this->input->post('catatan_produksi');

		$data = array(
			'nama_produksi' => $nama_produksi,
			'status_produksi' => $status_produksi,
			'catatan_produksi' => $catatan_produksi,
			'tgl_update_produksi' => date("Y-m-d H:i:s")
		);

		$this->db->update('ketidaksesuaian', $data, array('uuid' => $uuid));
		return($this->db->affected_rows() > 0) ? true :false;

	}

	public function get_all()
	{
		$this->db->order_by('created_at', 'DESC');
		$data = $this->db->get('ketidaksesuaian')->result();
		return $data;
	}

	public function get_by_uuid($uuid)
	{
		$data = $this->db->get_where('ketidaksesuaian', array('uuid' => $uuid))->row();
		return $data;
	}

	public function get_by_uuid_ketidaksesuaian($uuid_array)
	{
		if (empty($uuid_array)) {
			return false; 
		}
		log_message('debug', 'Array UUID yang diterima: ' . print_r($uuid_array, true));

		$this->db->where_in('uuid', $uuid_array);
		$query = $this->db->get('ketidaksesuaian');

		log_message('debug', 'Query yang dijalankan: ' . $this->db->last_query());

		if ($query->num_rows() > 0) {
			return $query->result(); 
		}	
		return false;  
	}

	public function get_by_uuid_ketidaksesuaian_verif($uuid_array)
	{
		$this->db->select('nama_spv, tgl_update_spv, username, date, shift, nama_produksi, status_produksi, tgl_update_produksi');
		$this->db->where_in('uuid', $uuid_array);
		$this->db->order_by('tgl_update_spv', 'DESC');   
		$this->db->limit(1);  
		$query = $this->db->get('ketidaksesuaian');

		$data_ketidaksesuaian = $query->row();  
		return $data_ketidaksesuaian; 
	}

	function get_data_by_plant($limit = null, $start = 0)
	{
		$this->db->from('ketidaksesuaian');
		$this->apply_plant_filter();

		$this->db->order_by('created_at', 'DESC');

		if ($limit !== null) {
			$this->db->limit((int) $limit, (int) $start);
		}

		return $this->db->get()->result();
	}

	public function count_data_by_plant()
	{
		$this->db->from('ketidaksesuaian');
		$this->apply_plant_filter();

		return (int) $this->db->count_all_results();
	}

	private function apply_plant_filter()
	{
		$plant = $this->session->userdata('plant');
		$type_user = $this->session->userdata('tipe_user');

		if ($type_user != 9 && $type_user != 1) {
			$this->db->where('plant', $plant);
		}
	}

	public function delete_by_uuid($uuid)
	{
		$this->db->where('uuid', $uuid);
		return $this->db->delete('ketidaksesuaian');
	}

	public function get_by_date($tanggal, $plant = null, $shift = null)
	{
		if (empty($tanggal)) {
			return false;
		}

		$this->db->where('DATE(date)', $tanggal);

		if (!empty($plant)) {
			$this->db->where('plant', $plant); 
		}

		if (!empty($shift)) {
			$this->db->where('shift', $shift);
		}

		$this->db->order_by('date', 'ASC');
		$query = $this->db->get('ketidaksesuaian');

		log_message('debug', 'Query get_by_date: ' . $this->db->last_query());

		if ($query->num_rows() > 0) {
			return $query->result();
		}

		return false;
	}
	
	public function get_last_verif_by_date($tanggal, $plant = null, $shift = null)
	{
		$this->db->select('nama_spv, tgl_update_spv, username, date, shift, nama_produksi, status_produksi, tgl_update_produksi');
		$this->db->where('DATE(date)', $tanggal);

		if (!empty($plant)) {
			$this->db->where('plant', $plant); 
		}

		if (!empty($shift)) {
			$this->db->where('shift', $shift);
		}

		$this->db->order_by('tgl_update_spv', 'DESC');
		$this->db->limit(1);
		$query = $this->db->get('ketidaksesuaian');

		return $query->row();
	}

}

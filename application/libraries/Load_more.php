<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Load_more
{
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    /**
     * Ambil parameter pagination dengan batas aman.
     */
    public function get_request($default_limit = 10, $max_limit = 50)
    {
        $limit = (int) $this->CI->input->get('limit', TRUE);
        $offset = (int) $this->CI->input->get('offset', TRUE);

        if ($limit <= 0) {
            $limit = $default_limit;
        }

        return [
            'limit'  => min($limit, $max_limit),
            'offset' => max(0, $offset)
        ];
    }

    /**
     * Standarkan respons JSON untuk seluruh endpoint Load More.
     */
    public function json($payload, $status_code = 200)
    {
        return $this->CI->output
            ->set_status_header($status_code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload));
    }
}

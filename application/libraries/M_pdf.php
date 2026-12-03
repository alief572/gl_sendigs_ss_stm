<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/**
 * mPDF 8 (Composer) wrapper.
 *
 * Controllers keep using `$this->m_pdf->load()`, `load_a4()`, `load_c()` and the
 * legacy global `new mPDF("c", "A4", "", "", 5, 5, 8, 0, 0, 0, "L")`. The latter
 * is served by the compatibility class declared below, which maps the old
 * positional arguments (mPDF 5.7) to the config array that mPDF 8 expects.
 */
require_once FCPATH . 'vendor/autoload.php';

if (!class_exists('mPDF', false)) {
    class mPDF extends \Mpdf\Mpdf
    {
        public function __construct(
            $mode = '',
            $format = 'A4',
            $default_font_size = 0,
            $default_font = '',
            $mgl = 15,
            $mgr = 15,
            $mgt = 16,
            $mgb = 16,
            $mgh = 9,
            $mgf = 9,
            $orientation = 'P'
        ) {
            // Already a config array (mPDF 8 style): pass through.
            if (is_array($mode)) {
                $config = $mode;
            } else {
                $config = [
                    'mode'          => (string) $mode,
                    'format'        => $format === '' ? 'A4' : $format,
                    'margin_left'   => (float) $mgl,
                    'margin_right'  => (float) $mgr,
                    'margin_top'    => (float) $mgt,
                    'margin_bottom' => (float) $mgb,
                    'margin_header' => (float) $mgh,
                    'margin_footer' => (float) $mgf,
                    'orientation'   => $orientation === '' ? 'P' : $orientation,
                ];
                if ((float) $default_font_size > 0) {
                    $config['default_font_size'] = (float) $default_font_size;
                }
                if ($default_font !== '') {
                    $config['default_font'] = $default_font;
                }
            }

            // mPDF 8 writes font cache files here; the default folder inside vendor/ is not writable.
            if (!isset($config['tempDir'])) {
                $tmp = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'mpdf';
                if (!is_dir($tmp)) {
                    @mkdir($tmp, 0775, true);
                }
                $config['tempDir'] = $tmp;
            }

            parent::__construct($config);
        }
    }
}

class M_pdf
{
    public function __construct()
    {
        log_message('debug', 'mPDF class is loaded.');
    }

    /**
     * Previous versions always overwrote $param with a quoted string
     * (the `$params == NULL` typo), which mPDF 5.7 effectively treated as an
     * unknown mode with default A4 format and default margins. Keep that result:
     * mode '' and A4. A caller may still pass a mode string or a config array.
     */
    public function load($param = null)
    {
        return new mPDF($this->mode($param));
    }

    public function load_a4($param = null)
    {
        return new mPDF($this->mode($param));
    }

    public function load_c($param = null) // load_c is the one used for print preview
    {
        return new mPDF($this->mode($param));
    }

    private function mode($param)
    {
        return $param === null ? '' : $param;
    }
}

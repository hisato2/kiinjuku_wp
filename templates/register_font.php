<?php
require_once get_template_directory() . '/lib/dompdf/vendor/autoload.php';
use Dompdf\FontMetrics;
use Dompdf\Dompdf;

$dompdf = new Dompdf();
$fontMetrics = new FontMetrics($dompdf->getCanvas(), $dompdf->getOptions());
$fontMetrics->registerFont(
  'ipaexg',
  get_template_directory() . '/lib/dompdf/lib/fonts/ipaexg.ttf'
);
echo "✅ フォント ipaexg を登録しました。";

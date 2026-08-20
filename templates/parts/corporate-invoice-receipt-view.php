<?php

global $wpdb;

/* 法人・団体コード */

$corporate_code = $_SESSION['corporate_code'];



/* =========================================
   請求書・領収書取得
========================================= */

$doc = $wpdb->get_row(
  $wpdb->prepare(
    "SELECT
      invoice_request, invoice_link, invoice_sent_date,
      receipt_request, receipt_link, receipt_sent_date,
      invoice_request2, invoice_link2, invoice_sent_date2,
      receipt_request2, receipt_link2, receipt_sent_date2
    FROM corporate_list
    WHERE corporate_code = %s",
    $corporate_code
  ),
  ARRAY_A
);

$first_invoice_link  = $doc['invoice_link'] ?? '';
$first_invoice_date  = $doc['invoice_sent_date'] ?? '';

$first_receipt_link  = $doc['receipt_link'] ?? '';
$first_receipt_date  = $doc['receipt_sent_date'] ?? '';

$second_invoice_link = $doc['invoice_link2'] ?? '';
$second_invoice_date = $doc['invoice_sent_date2'] ?? '';

$second_receipt_link = $doc['receipt_link2'] ?? '';
$second_receipt_date = $doc['receipt_sent_date2'] ?? '';


$has_invoice =
    !empty($first_invoice_link) ||
    !empty($first_receipt_link) ||
    !empty($second_invoice_link) ||
    !empty($second_receipt_link);


?>




<div class="kiin-invoice-grid <?php if(!$has_invoice) echo 'kiin-invoice-hidden'; ?>" id="kiinInvoiceGrid">

<div class="kiin-head">前期請求書</div>
<div class="kiin-head">前期領収書</div>
<div class="kiin-head">後期請求書</div>
<div class="kiin-head">後期領収書</div>


<div class="invoice-box">
<?php render_invoice($first_receipt_link,$first_receipt_date); ?>
</div>


<div class="invoice-box">
<?php render_invoice($first_invoice_link,$first_invoice_date); ?>
</div>



<div class="invoice-box">
<?php render_invoice($second_receipt_link,$second_receipt_date); ?>
</div>



<div class="invoice-box">
<?php render_invoice($second_invoice_link,$second_invoice_date); ?>
</div>



</div>





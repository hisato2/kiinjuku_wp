<?php
/**
 * templates/parts/db-logic.php
 * 関数を呼び出して変数 $logs を作成する
 */

// functions.php で定義済みの関数を呼び出す
// これにより、初回ページ読み込み時でも $logs が使用可能になります
$logs = get_payment_activity_logs(50);
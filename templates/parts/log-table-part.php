<?php
/**
 * templates/parts/log-table-part.php
 */
global $wpdb;
?>
<table class="log-table">
    <thead>
        <tr>
            <th class="col-date">更新日時</th>
            <th class="col-name">受講者名</th>
            <th class="col-info">内容 / 要望</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($logs)) : ?>
            <?php foreach ($logs as $log) : 
                // student_list テーブルからユーザー情報を取得（メール関数の作法に合わせる）
                $student = $wpdb->get_row(
                    $wpdb->prepare("SELECT last_name, first_name FROM student_list WHERE id = %d", $log['user_id']),
                    ARRAY_A
                );
                
                $full_name = $student ? ($student['last_name'] . ' ' . $student['first_name']) : '不明(ID:' . $log['user_id'] . ')';
                $date = date('Y/m/d', strtotime($log['updated_date']));
            ?>
                <tr>
                    <td><?php echo esc_html($date); ?></td>
                    <td><strong><?php echo esc_html($full_name); ?></strong></td>
                    <td><?php echo nl2br(esc_html($log['payment_info'])); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else : ?>
            <tr><td colspan="3" style="text-align:center; padding: 20px;">
                更新履歴は見つかりませんでした。<br>
                <small>(Table: user_payment_info)</small>
            </td></tr>
        <?php endif; ?>
    </tbody>
</table>
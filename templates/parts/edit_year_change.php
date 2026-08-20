<?php
// 1. 未定義の場合のデフォルト年度設定
?>
<div style="display: flex; align-items: center; justify-content: center; gap: 10px;">
    <span style="white-space: nowrap; line-height: 1;">
        編集年度の設定: <strong id="current-year"><?php echo esc_html($_SESSION['edit_year']); ?></strong> 年度
    </span>

    <select id="year-select" onchange="updateYear()" style="width:120px; padding: 4px 8px; margin: 0;">
        <?php
        $years = [2025, 2026, 2027, 2028, 2029, 2030, 2031, 2032];
        foreach ($years as $y) {
            $selected = ($y == $_SESSION['edit_year']) ? 'selected' : '';
            echo "<option value=\"$y\" $selected>{$y}年度</option>";
        }
        ?>
    </select>
</div>

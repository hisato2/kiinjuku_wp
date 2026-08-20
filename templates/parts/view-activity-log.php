<?php
/**
 * templates/parts/view-activity-log.php
 * 履歴表示のメインレイアウト
 */
?>

<style>
.admin-activity-log {
    margin-top: 20px;
    background: #fff;
    border: 1px solid #ccd0d4;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.log-title-bar {
    padding: 10px 15px;
    margin: 0;
    font-size: 14px;
    background: #f6f7f7;
    border-bottom: 1px solid #ccd0d4;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.log-scroll-area {
    max-height: 400px;
    overflow-y: auto;
    transition: opacity 0.2s;
}

.log-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

/* ヘッダー固定 */
.log-table th {
    position: sticky;
    top: 0;
    background: #f9f9f9;
    padding: 10px 12px;
    text-align: left;
    border-bottom: 2px solid #eee;
    z-index: 10;
}

.log-table td {
    padding: 10px 12px;
    border-bottom: 1px solid #eee;
    vertical-align: top;
    line-height: 1.4;
}

.col-date { width: 90px; color: #666; }
.col-name { width: 120px; color: #0073aa; }

</style>

<div class="admin-activity-log">
    <div class="log-title-bar">
        <strong>受講者からの要求・変更履歴 (最新50件)</strong>
        <button type="button" class="kiin-btn kiin-btn--secondary kiin-btn--sm" id="refresh-log-btn" onclick="refreshLog()">
            最新の情報に更新
        </button>
    </div>

    <div class="log-scroll-area" id="log-display-area">
        <?php 
        // 初回表示。パスは呼び出し元からの相対ではなく絶対パスで指定
        include get_template_directory() . '/templates/parts/log-table-part.php'; 
        ?>
    </div>
</div>

<script>
/**
 * 履歴をリロードなしで更新する関数
 */


function refreshLog() {
    const displayArea = document.getElementById('log-display-area');
    const formData = new FormData();
    formData.append('action', 'refresh_payment_log');

    fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('Status:', response.status); // 200以外なら異常
        return response.text();
    })
    .then(html => {
        console.log('Received HTML:', html); // ここで中身が届いているか確認
        if (!html || html === '0') {
            alert('PHP側でアクションが登録されていないか、0が返ってきました。');
        }
        displayArea.innerHTML = html;
    })
    .catch(error => {
        console.error('Fetch Error:', error);
    });
}
</script>
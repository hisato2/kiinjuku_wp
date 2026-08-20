document.addEventListener('DOMContentLoaded', function () {

    // 修了証発行ボタン取得
    const issueButtons = document.querySelectorAll('.kiin-issue-certificate-btn');

    // ボタンごとにイベント設定
    issueButtons.forEach(function(button) {

        button.addEventListener('click', function (e) {

            e.preventDefault();

            // participant_id取得
            const participantId = this.getAttribute('data-participant-id');

            if (!participantId) {

                alert('participant_id が取得できません');

                return;

            }

            // 確認ダイアログ
            const confirmed = confirm('修了証を発行しますか？');

            if (!confirmed) {
                return;
            }

            // ボタン無効化
            this.disabled = true;
            this.textContent = '処理中...';

            // Ajax送信用データ
            const formData = new FormData();

            formData.append('action', 'kiin_issue_certificate');
            formData.append('participant_id', participantId);

            // Ajax送信
            fetch(kiinCertificateIssue.ajaxurl, {
                method: 'POST',
                body: formData
            })
            .then(function(response) {

                return response.json();

            })
            .then(function(data) {

            if (data.success) {

            alert('修了証を発行しました');

            button.disabled = false;
            button.textContent = '発行済';

        } else {

            alert(data.data.message || '更新失敗');

            button.disabled = false;
            button.textContent = '科目修了判定結果発行';

}

            })
            .catch(function(error) {

                console.error(error);

                alert('通信エラー');

                button.disabled = false;
                button.textContent = '修了証発行';

            });

        });

    });

});



document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('.btn-delete-doc').forEach(button => {

        button.addEventListener('click', function () {

                const corpName = this.dataset.corpName || '不明';

                const typeLabel =
                    this.dataset.type === 'invoice'
                        ? '領収書'
                        : '請求書';

                const confirmUpload = confirm(
                    '以下の書類を削除します。\n\n' +
                    '法人名：' + corpName + '\n' +
                    '書類区分：' + typeLabel + '\n\n' +
                    'よろしいですか？'
                );

                if (!confirmUpload) {

                    console.log('削除中止');

                    return;

                }


            const formData = new FormData();

            formData.append('action', 'kiin_delete_corporate_doc');
            formData.append('corp_code', this.dataset.corpCode);
            formData.append('type', this.dataset.type);
            formData.append('slot', this.dataset.slot);


            fetch(kiinCorporateDeleteAjax.ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {

                if (data.success) {

                    location.reload();

                } else {

                    alert('削除に失敗しました');

                }

            })
            .catch(() => {

                alert('通信エラー');

            });

        });

    });

});



document.addEventListener('DOMContentLoaded', function () {

  document.querySelectorAll('.btn-upload-doc').forEach(button => {

    button.addEventListener('click', async function (e) {

     
      e.preventDefault();

      const corpCode = this.dataset.corpCode;
      const type     = this.dataset.type;
      const slot     = this.dataset.slot;
      const corpName = this.dataset.corpName;

      // 対象の file input を取得
      const input = document.getElementById(
        type + '-' + slot + '-' + corpCode
      );

      if (!input) {
        alert('inputが見つかりません');
        return;
      }

      const file = input.files[0];

      if (!file) {
        alert('ファイルが選択されていません');
        return;
      }

      const fileName = file.name;

      const confirmUpload = confirm(
        '以下の書類をアップロードします。\n\n' +
        '法人名：' + corpName + '\n' +
        'ファイル名：' + fileName + '\n\n' +
        'よろしいですか？'
      );

      if (!confirmUpload) {
        console.log('アップロード中止');
        return;
      }

      const formData = new FormData();
      formData.append('action', 'kiin_upload_corporate_document');
      formData.append('corp_code', corpCode);
      formData.append('document_type', type);
      formData.append('slot', slot);
      formData.append('file', file);

      try {

 

        const response = await fetch(kiinCorporateAjax.ajaxUrl, {
          method: 'POST',
          body: formData
        });

        if (!response.ok) {
          throw new Error('HTTPエラー: ' + response.status);
        }

        const data = await response.json();



        console.log('📦 AJAXレスポンス:', data);

        if (data.success) {

          alert('アップロードしました');

          location.reload();

        } else {

          alert(data.data?.message || 'アップロード失敗');

        }

      } catch (error) {

        console.error('❌ 通信エラー:', error);
        alert('通信エラーが発生しました');

      }

    });





  });



  
document.querySelectorAll('.upload-doc').forEach(input => {


  input.addEventListener('change', function () {


    const file = this.files[0];


    const container = this.parentElement;

    const fileNameArea = container.querySelector('.selected-file-name');

    if (!fileNameArea) {
      alert('selected-file-name が見つかりません');
      return;
    }
    fileNameArea.textContent = file
      ? file.name
      : '未選択';

  });

});
// ←ここまで追加

});






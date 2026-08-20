/**
 * 請求書・領収書アップロード専用 JS
 * ※ 他の Ajax と完全分離
 */
document.addEventListener('DOMContentLoaded', function () {


  console.log('🔥 user-document-upload.js 読み込み確認');


  // ▼ Ajax 変数チェック
      if (typeof kiinUserAjax === 'undefined') {
      console.error('❌ kiinUserAjax が未定義');
      return;
    }

      const ajaxUrl = kiinUserAjax.ajaxUrl;




  console.log('✅ ajaxUrl:', ajaxUrl);

  const setupDocumentUpload = (type, inputSelector, buttonSelector) => {
    document.querySelectorAll(buttonSelector).forEach(button => {

      console.log(`📌 button init (${type})`, button);

      

      button.addEventListener('click', async e => {
        


        e.preventDefault();
        e.stopPropagation();

        const td = button.closest('td');
        if (!td) return;

        const input = td.querySelector(inputSelector);
        const file = input?.files[0];
        const userId = input?.dataset.userId;

        if (!file || !userId) {
          alert('ファイルが選択されていません');
          return;
        }


        const userName = input?.dataset.userName || '';
        const fileName = file.name;
        const documentLabel = type === 'receipt' ? '領収書' : '請求書';

        const confirmUpload = confirm(
        documentLabel + 'をアップロードします。\n\n' +
        '受講者名：' + userName + '\n' +
        'ファイル名：' + fileName + '\n\n' +
        'よろしいですか？'
        );

        if (!confirmUpload) {
        return;
        }                

        const fd = new FormData();
        fd.append('action', 'kiin_upload_user_document');
        fd.append('file', file);
        fd.append('user_id', userId);
        fd.append('document_type', type);

        console.log('🔥 FETCH USING URL:', ajaxUrl);

        try {
          const res = await fetch(ajaxUrl, {
            method: 'POST',
            body: fd
          });

          const text = await res.text();
          console.log('📥 raw:', text);

          const data = JSON.parse(text);
          console.log('✅ parsed:', data);

          if (data.success) {
            alert('アップロード完了');


                        // ←←← ここを追加（DOM書き換え）
            const link     = data.data.link;       // 例: uploads/receipt_xxx.pdf
            const sentDate = data.data.sent_date;  // 例: 2024-02-01

            // td の中身を「表示リンク」に置き換える
 td.innerHTML = `
  <a href="${link}" target="_blank" class="btn_deposit2" style="display:inline-block; margin-top:0.2rem;">
    表示
  </a>

  <button
    type="button"
    class="kiin-btn kiin-btn--danger2 kiin-btn--sm btn-delete-document"
    data-user-id="${userId}"
    data-document-type="${type}"
  >
    削除
  </button>

  <br>

  <span>
    ${sentDate}
  </span>
`;
          } else {
            alert(data.data?.message || '失敗しました');
          }

        } catch (err) {
          console.error('❌ fetch error:', err);
          alert('通信エラーが発生しました');
        }
      });
    });
  };


  
  setupDocumentUpload('receipt', '.upload-receipt', '.btn-upload-receipt');
  setupDocumentUpload('invoice', '.upload-invoice', '.btn-upload-invoice');



  // ==============================
// ファイル名表示
// ==============================
document.querySelectorAll('.upload-receipt, .upload-invoice').forEach(input => {

  input.addEventListener('change', function () {

    const file = this.files[0];

    const container = this.parentElement;

    const fileNameArea = container.querySelector('.selected-file-name');


 
    
    if (!fileNameArea) {
      return;
    }

    fileNameArea.textContent = file
      ? file.name
      : '未選択';

  });

});



// ==============================
// 初期化処理（NEW）
// ==============================


// ==============================
// 個別削除
// ==============================
document.querySelectorAll('.btn-delete-document').forEach(btn => {

  console.log('📌 削除ボタン init', btn);

  btn.addEventListener('click', async () => {

    if (!confirm('この書類を削除しますか？')) {
      return;
    }

    const userId = btn.dataset.userId;
    const documentType = btn.dataset.documentType;

    const fd = new FormData();

    fd.append('action', 'kiin_reset_user_document');
    fd.append('user_id', userId);
    fd.append('mode', documentType);

    console.log('🔥 DELETE FETCH:', ajaxUrl);
    console.log('🔥 mode:', documentType);

    try {

      const res = await fetch(ajaxUrl, {
        method: 'POST',
        body: fd
      });

      const data = await res.json();

      console.log('✅ DELETE RESULT:', data);

      if (data.success) {

        alert('削除しました');

        location.reload();

      } else {

        alert(data.data?.message || '削除失敗');

      }

    } catch (e) {

      console.error('❌ delete error:', e);

      alert('通信エラー');

    }

  });

});





document.querySelectorAll('.btn-reset-document').forEach(btn => {

  console.log('📌 リセットボタン押した init', btn);

  btn.addEventListener('click', async () => {

    if (!confirm('書類を初期化しますか？')) return;

    const userId = btn.dataset.userId;

    const fd = new FormData();
    fd.append('action', 'kiin_reset_user_document');
    fd.append('user_id', userId);
    fd.append('mode', 'all');



    console.log('🔥 RESET FETCH:', ajaxUrl);

    try {
      const res = await fetch(ajaxUrl, {
        method: 'POST',
        body: fd
      });

      const data = await res.json();
      console.log('✅ RESET RESULT:', data);

      if (data.success) {
        alert('初期化しました');
        location.reload();

        
      } else {
        alert(data.data?.message || '失敗しました');
      }

    } catch (e) {
      console.error('❌ reset error:', e);
      alert('通信エラー');
    }

  });

});

});




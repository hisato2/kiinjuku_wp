console.log('send-mail.js loaded');




document.addEventListener('DOMContentLoaded', () => {
  const btn = document.getElementById('document-request-btn');
    
  if (!btn) {
    console.warn('document-request-btn not found');
    return;
  }

  btn.addEventListener('click', async () => {
    // ① 確認
    if (!confirm('選択した内容を事務局へ送信します。よろしいですか？')) {
      return;
    }

    // ② 書類チェック取得
    const receiptCheckbox = document.querySelector('input[name="receipt_request"]');
    const invoiceCheckbox = document.querySelector('input[name="invoice_request"]');



    const receipt_request = receiptCheckbox && receiptCheckbox.checked ? '要求' : 'なし';
    const invoice_request = invoiceCheckbox && invoiceCheckbox.checked ? '要求' : 'なし';




    // ③ 講座内訳取得（payment-ui.js が作ったDOMを読むだけ）
    const checkedCourses = Array.from(
      document.querySelectorAll('.course-checkbox:checked')
    ).map(cb => ({
      code: cb.value,                         // 講座コード or ENTRY_FEE
      fee: Number(cb.dataset.fee || 0)        // 金額
    }));




    // ④ FormData 作成
    const formData = new FormData();
    formData.append('action', 'kiin_request_documents');
    formData.append('receipt_request', receipt_request);
    formData.append('invoice_request', invoice_request);
    formData.append('courses', JSON.stringify(checkedCourses));


    // （デバッグ用）
    console.log('SEND DATA', {
      receipt_request,
      invoice_request,
      courses: checkedCourses
    });


    
    // ⑤ AJAX送信
    try {
      const res = await fetch(window.kiinAjax.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body: formData
      });

      const text = await res.text();
      console.log('RAW RESPONSE:', text);

      let json;
      try {
        json = JSON.parse(text);
      } catch (e) {
        alert('サーバー応答の解析に失敗しました。');
        return;
      }


      if (json && json.success === true) {
          alert(json.data?.message || '事務局へ送信しました。');
      } else {
          console.log('ERROR JSON:', json);
          alert('送信に失敗しました。');
      }

    } catch (err) {
      console.error(err);
      alert('通信エラーが発生しました。');
    }
  
  
  
  });
});

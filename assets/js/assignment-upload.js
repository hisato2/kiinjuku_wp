/**
 * 課題レポートアップロード専用 JS
 * ※ 請求書・領収書とは完全に無関係
 */
document.addEventListener('DOMContentLoaded', function () {

  const form = document.querySelector('form.assignment-upload-form');

  // console.log('form確認:', form);

  if (!form) return;

  form.addEventListener('submit', async function (e) {
    e.preventDefault();

    const msg = document.getElementById('upload-message');
    msg.textContent = 'アップロード開始…';

    // console.log('[ASSIGNMENT] ajaxUrl =', kiinAssignmentAjax.ajaxUrl);

    const formData = new FormData(form);
    formData.append('action', 'kiin_upload_assignment'); // ★ 課題専用 action

    try {
      const res = await fetch(kiinAssignmentAjax.ajaxUrl, {
        method: 'POST',
        body: formData
      });

      const raw = await res.text();

      // console.log('[ASSIGNMENT] RAW RESPONSE:', raw);

      let data;
      try {
        data = JSON.parse(raw);
      } catch {
        msg.textContent = '⚠️ サーバー応答が不正です';
        return;
      }

      if (data.success) {
        msg.textContent = '✅ ' + (data.data?.message ?? '提出完了');
      } else {
        msg.textContent = '⚠️ ' + (data.data?.message ?? '失敗しました');
      }

    } catch (err) {
      console.error('[ASSIGNMENT] fetch error:', err);
      msg.textContent = '通信エラーが発生しました';
    }
  });
});
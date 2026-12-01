// Đăng ký service worker + bật/tắt thông báo đẩy (trang "Thông báo & cài app").
(function () {
  if (!('serviceWorker' in navigator)) return;
  navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});

  const csrf = () => (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  const vapid = () => (document.querySelector('meta[name="vapid-public-key"]') || {}).content || '';
  const status = (t) => { const el = document.getElementById('push-status'); if (el) el.textContent = t; };
  const b64ToBytes = (s) => {
    const p = '='.repeat((4 - (s.length % 4)) % 4);
    const raw = atob((s + p).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
  };
  const send = (method, body) => fetch('/push/subscriptions', {
    method, credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
    body: JSON.stringify(body),
  });

  window.clinicPush = {
    async subscribe() {
      if (!('PushManager' in window)) return status('Trình duyệt không hỗ trợ thông báo đẩy (iPhone: cài app lên màn hình trước).');
      if (!vapid()) return status('Máy chủ chưa cấu hình VAPID.');
      const perm = await Notification.requestPermission();
      if (perm !== 'granted') return status('Chưa cho phép thông báo.');
      const reg = await navigator.serviceWorker.ready;
      const sub = (await reg.pushManager.getSubscription())
        || (await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64ToBytes(vapid()) }));
      const json = sub.toJSON();
      json.contentEncoding = (PushManager.supportedContentEncodings || ['aes128gcm'])[0];
      const r = await send('POST', json);
      status(r.ok ? 'Đã bật thông báo trên thiết bị này.' : 'Lỗi lưu đăng ký (' + r.status + ').');
    },
    async unsubscribe() {
      const reg = await navigator.serviceWorker.ready;
      const sub = await reg.pushManager.getSubscription();
      if (!sub) return status('Thiết bị này chưa bật thông báo.');
      await send('DELETE', { endpoint: sub.endpoint });
      await sub.unsubscribe();
      status('Đã tắt thông báo trên thiết bị này.');
    },
  };
})();

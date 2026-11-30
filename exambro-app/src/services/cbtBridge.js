import { APP_CONFIG } from '../config/constants';

export function generateInjectedJavaScript(deviceInfo = {}) {
  const safeDeviceInfo = JSON.stringify({
    isExambro: true,
    appName: APP_CONFIG.APP_NAME,
    version: APP_CONFIG.APP_VERSION,
    batteryLevel: deviceInfo.batteryLevel ?? 1,
    isCharging: Boolean(deviceInfo.isCharging),
    isOnline: deviceInfo.isOnline !== false,
    networkType: deviceInfo.networkType || 'UNKNOWN',
    deviceBrand: deviceInfo.deviceBrand || 'Android',
    deviceModel: deviceInfo.deviceModel || 'Android Device',
    deviceName: deviceInfo.deviceName || deviceInfo.deviceModel || 'Android Device',
    deviceDisplayName: deviceInfo.deviceDisplayName || deviceInfo.deviceModel || 'Android Device',
    osVersion: deviceInfo.osVersion || 'Android',
  });

  return `
    (function() {
      try {
        window.SADUCI_EXAMBRO = ${safeDeviceInfo};

        if (typeof window.reportViolationToNative !== 'function') {
          window.reportViolationToNative = function(count) {
            if (window.ReactNativeWebView) {
              window.ReactNativeWebView.postMessage(JSON.stringify({
                type: 'VIOLATION_OCCURRED',
                count: count
              }));
            }
          };
        }

        // Helper Auto-Snapshot Ringan (1 frame JPEG 320x240 lalu langsung matikan kamera)
        window.__saduciCaptureSnapshot = function(reason) {
          try {
            if (window.__saduciSnapBusy) return;
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) return;
            // Jangan jalankan saat scanner QR login sedang aktif
            if (document.getElementById('qr-camera-reader')) return;

            window.__saduciSnapBusy = true;
            navigator.mediaDevices.getUserMedia({
              video: { facingMode: 'user', width: { ideal: 320 }, height: { ideal: 240 } },
              audio: false
            }).then(function(stream) {
              var video = document.createElement('video');
              video.setAttribute('playsinline', 'true');
              video.muted = true;
              video.srcObject = stream;
              video.play().then(function() {
                setTimeout(function() {
                  try {
                    var w = 320;
                    var h = video.videoHeight && video.videoWidth
                      ? Math.round((video.videoHeight / video.videoWidth) * w)
                      : 240;
                    var canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    var ctx = canvas.getContext('2d');
                    ctx.drawImage(video, 0, 0, w, h);
                    var dataUrl = canvas.toDataURL('image/jpeg', 0.55);
                    if (window.ReactNativeWebView && dataUrl && dataUrl.length > 500) {
                      window.ReactNativeWebView.postMessage(JSON.stringify({
                        type: 'SNAPSHOT_CAPTURED',
                        image_base64: dataUrl,
                        reason: reason || 'periodic'
                      }));
                    }
                  } catch (e) {}
                  try {
                    stream.getTracks().forEach(function(t) { t.stop(); });
                  } catch (e) {}
                  window.__saduciSnapBusy = false;
                }, 400);
              }).catch(function() {
                try { stream.getTracks().forEach(function(t) { t.stop(); }); } catch (e) {}
                window.__saduciSnapBusy = false;
              });
            }).catch(function() {
              window.__saduciSnapBusy = false;
            });
          } catch (e) {
            window.__saduciSnapBusy = false;
          }
        };

        if (!document.getElementById('saduci-exambro-guard-style')) {
          var style = document.createElement('style');
          style.id = 'saduci-exambro-guard-style';
          style.innerHTML = [
            'body, body * { -webkit-user-select: none; user-select: none; -webkit-touch-callout: none; }',
            'input, textarea, select, [contenteditable="true"] { -webkit-user-select: text !important; user-select: text !important; }'
          ].join('\\n');
          (document.head || document.documentElement).appendChild(style);
        }

        if (!window.__saduciGuardBound) {
          window.__saduciGuardBound = true;

          document.addEventListener('contextmenu', function(e) {
            e.preventDefault();
            return false;
          }, true);

          ['copy', 'cut', 'paste'].forEach(function(evtName) {
            document.addEventListener(evtName, function(e) {
              var tag = (e.target && e.target.tagName || '').toLowerCase();
              if (tag !== 'input' && tag !== 'textarea') {
                e.preventDefault();
                return false;
              }
            }, true);
          });
        }

        if (window.ReactNativeWebView) {
          var isExamPage =
            window.location.href.toLowerCase().indexOf('ujian') !== -1 ||
            window.location.href.toLowerCase().indexOf('penilaian') !== -1 ||
            !!document.getElementById('konten-soal');

          window.ReactNativeWebView.postMessage(JSON.stringify({
            type: 'PAGE_LOADED',
            url: window.location.href,
            isExamPage: isExamPage
          }));
        }
      } catch (err) {
        // Ignore bridge injection errors
      }
    })();
    true;
  `;
}

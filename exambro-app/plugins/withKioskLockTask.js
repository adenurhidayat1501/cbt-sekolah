const fs = require('fs');
const path = require('path');
const {
  withDangerousMod,
  withMainApplication,
  withAndroidManifest,
} = require('@expo/config-plugins');

const MODULE_KT = (pkg) => `package ${pkg}

import android.app.ActivityManager
import android.content.Context
import android.content.Intent
import android.media.AudioManager
import android.media.ToneGenerator
import android.os.Build
import android.provider.Settings
import com.facebook.react.bridge.Promise
import com.facebook.react.bridge.ReactApplicationContext
import com.facebook.react.bridge.ReactContextBaseJavaModule
import com.facebook.react.bridge.ReactMethod

class KioskLockModule(reactContext: ReactApplicationContext) :
  ReactContextBaseJavaModule(reactContext) {

  override fun getName(): String = "KioskLockModule"

  @ReactMethod
  fun startLockTask(promise: Promise) {
    val activity = reactApplicationContext.currentActivity
    if (activity == null) {
      promise.resolve(false)
      return
    }
    activity.runOnUiThread {
      try {
        activity.startLockTask()
        promise.resolve(true)
      } catch (e: Exception) {
        promise.resolve(false)
      }
    }
  }

  @ReactMethod
  fun stopLockTask(promise: Promise) {
    val activity = reactApplicationContext.currentActivity
    if (activity == null) {
      promise.resolve(false)
      return
    }
    activity.runOnUiThread {
      try {
        activity.stopLockTask()
        promise.resolve(true)
      } catch (e: Exception) {
        promise.resolve(false)
      }
    }
  }

  @ReactMethod
  fun isInLockTaskMode(promise: Promise) {
    try {
      val am = reactApplicationContext.getSystemService(Context.ACTIVITY_SERVICE) as? ActivityManager
      val locked = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
        am != null && am.lockTaskModeState != ActivityManager.LOCK_TASK_MODE_NONE
      } else {
        @Suppress("DEPRECATION")
        am?.isInLockTaskMode == true
      }
      promise.resolve(locked)
    } catch (e: Exception) {
      promise.resolve(false)
    }
  }

  @ReactMethod
  fun playViolationAlarm(promise: Promise) {
    Thread {
      var toneGen: ToneGenerator? = null
      try {
        toneGen = ToneGenerator(AudioManager.STREAM_ALARM, 100)
        for (i in 0 until 3) {
          toneGen.startTone(ToneGenerator.TONE_CDMA_ALERT_CALL_GUARD, 260)
          Thread.sleep(360)
        }
        promise.resolve(true)
      } catch (e: Exception) {
        try {
          toneGen?.release()
          toneGen = ToneGenerator(AudioManager.STREAM_MUSIC, 100)
          toneGen.startTone(ToneGenerator.TONE_PROP_BEEP2, 400)
          Thread.sleep(450)
          promise.resolve(true)
        } catch (ex: Exception) {
          promise.resolve(false)
        }
      } finally {
        try {
          toneGen?.release()
        } catch (_: Exception) {}
      }
    }.start()
  }

  @ReactMethod
  fun openSecuritySettings(promise: Promise) {
    try {
      val intent = Intent(Settings.ACTION_SECURITY_SETTINGS).apply {
        addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
      }
      reactApplicationContext.startActivity(intent)
      promise.resolve(true)
    } catch (e: Exception) {
      promise.resolve(false)
    }
  }
}
`;

const PACKAGE_KT = (pkg) => `package ${pkg}

import com.facebook.react.ReactPackage
import com.facebook.react.bridge.NativeModule
import com.facebook.react.bridge.ReactApplicationContext
import com.facebook.react.uimanager.ViewManager

class KioskLockPackage : ReactPackage {
  @Suppress("DEPRECATION")
  override fun createNativeModules(reactContext: ReactApplicationContext): List<NativeModule> =
    listOf(KioskLockModule(reactContext))

  override fun createViewManagers(
    reactContext: ReactApplicationContext
  ): List<ViewManager<in Nothing, in Nothing>> = emptyList()
}
`;

function withKioskLockTask(config) {
  const pkg = config.android?.package || 'id.sch.saduci.cbt.exambro';

  // 1. Tulis file Kotlin KioskLockModule & KioskLockPackage
  config = withDangerousMod(config, [
    'android',
    async (modConfig) => {
      const pkgPath = path.join(
        modConfig.modRequest.platformProjectRoot,
        'app',
        'src',
        'main',
        'java',
        ...pkg.split('.')
      );
      fs.mkdirSync(pkgPath, { recursive: true });
      fs.writeFileSync(path.join(pkgPath, 'KioskLockModule.kt'), MODULE_KT(pkg), 'utf8');
      fs.writeFileSync(path.join(pkgPath, 'KioskLockPackage.kt'), PACKAGE_KT(pkg), 'utf8');
      return modConfig;
    },
  ]);

  // 2. Daftarkan KioskLockPackage() di MainApplication.kt
  config = withMainApplication(config, (modConfig) => {
    let contents = modConfig.modResults.contents;
    if (!contents.includes('KioskLockPackage()')) {
      contents = contents.replace(
        'PackageList(this).packages.apply {',
        'PackageList(this).packages.apply {\n          add(KioskLockPackage())'
      );
      modConfig.modResults.contents = contents;
    }
    return modConfig;
  });

  // 3. Hardening AndroidManifest.xml (Play Protect + Blokir Split-Screen / Floating Window)
  config = withAndroidManifest(config, (modConfig) => {
    const app = modConfig.modResults.manifest.application?.[0];
    if (app && app.$) {
      app.$['android:allowBackup'] = 'false';
      app.$['android:usesCleartextTraffic'] = 'false';
      app.$['android:resizeableActivity'] = 'false';

      const activities = app.activity || [];
      for (const act of activities) {
        if (act.$ && (act.$['android:name'] === '.MainActivity' || act.$['android:name']?.endsWith('.MainActivity'))) {
          act.$['android:resizeableActivity'] = 'false';
        }
      }
    }
    return modConfig;
  });

  return config;
}

module.exports = withKioskLockTask;

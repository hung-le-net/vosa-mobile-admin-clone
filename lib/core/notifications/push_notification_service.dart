import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:onesignal_flutter/onesignal_flutter.dart';

import '../config/app_env.dart';
import '../storage/prefs_service.dart';

typedef NotificationRouteCallback = void Function(String route);

abstract class PushNotificationService {
  Future<void> initialize({NotificationRouteCallback? onNavigate});
  Future<void> loginUser(String userId);
  Future<void> logoutUser();
  Future<void> syncAlertPreferences(AlertPreferencesState prefs);
}

class OneSignalPushService implements PushNotificationService {
  bool _initialized = false;

  bool get _canRunNative =>
      !kIsWeb &&
      (defaultTargetPlatform == TargetPlatform.android ||
          defaultTargetPlatform == TargetPlatform.iOS) &&
      AppEnv.oneSignalAppId.isNotEmpty &&
      AppEnv.apiMode != ApiMode.mock;

  @override
  Future<void> initialize({NotificationRouteCallback? onNavigate}) async {
    if (_initialized || !_canRunNative) return;
    try {
      OneSignal.Debug.setLogLevel(
        kDebugMode ? OSLogLevel.warn : OSLogLevel.none,
      );
      OneSignal.initialize(AppEnv.oneSignalAppId);
      await OneSignal.Notifications.requestPermission(true);

      OneSignal.Notifications.addForegroundWillDisplayListener((event) {
        event.notification.display();
      });

      OneSignal.Notifications.addClickListener((event) {
        final additional = event.notification.additionalData;
        final route = additional?['route']?.toString() ?? '/dashboard';
        onNavigate?.call(route);
      });

      _initialized = true;
    } catch (_) {
      // Never crash app if OneSignal native channel is unavailable
    }
  }

  @override
  Future<void> loginUser(String userId) async {
    if (!_canRunNative || !_initialized) return;
    try {
      await OneSignal.login(userId);
    } catch (_) {}
  }

  @override
  Future<void> logoutUser() async {
    if (!_canRunNative || !_initialized) return;
    try {
      await OneSignal.logout();
    } catch (_) {}
  }

  @override
  Future<void> syncAlertPreferences(AlertPreferencesState prefs) async {
    if (!_canRunNative || !_initialized) return;
    try {
      await OneSignal.User.addTags({
        'alert_overload': prefs.overloadAlert.toString(),
        'alert_plan_status': prefs.planStatusAlert.toString(),
        'alert_negative_stock': prefs.negativeStockAlert.toString(),
      });
    } catch (_) {}
  }
}

class NoopPushNotificationService implements PushNotificationService {
  @override
  Future<void> initialize({NotificationRouteCallback? onNavigate}) async {}

  @override
  Future<void> loginUser(String userId) async {}

  @override
  Future<void> logoutUser() async {}

  @override
  Future<void> syncAlertPreferences(AlertPreferencesState prefs) async {}
}

final pushNotificationServiceProvider = Provider<PushNotificationService>(
  (ref) => OneSignalPushService(),
);


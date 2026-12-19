import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';

/// Controls Android `FLAG_SECURE` per route so screenshots are allowed on
/// operational/report screens while blocked on sensitive auth/password screens.
class ScreenSecurityService {
  ScreenSecurityService._();

  static const MethodChannel _channel = MethodChannel('vosa/screen_security');
  static bool? _lastSecure;

  static const Set<String> _sensitiveRoutes = {
    '/splash',
    '/login',
    '/lock',
    '/account/change-password',
  };

  static bool isSensitiveRoute(String location) {
    final normalized = location.split('?').first;
    return _sensitiveRoutes.contains(normalized);
  }

  static Future<void> syncForLocation(String location) =>
      setSecure(isSensitiveRoute(location));

  static Future<void> setSecure(bool secure) async {
    if (_lastSecure == secure) return;
    _lastSecure = secure;
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return;
    try {
      await _channel.invokeMethod<void>('setSecure', {'secure': secure});
    } on MissingPluginException {
      // Safe no-op in widget tests or platforms without the native handler.
    } on PlatformException {
      // Ignore transient platform channel errors during lifecycle transitions.
    }
  }
}


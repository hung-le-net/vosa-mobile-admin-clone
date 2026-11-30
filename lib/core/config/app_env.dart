enum ApiMode {
  mock,
  legacy,
  spec;

  static ApiMode fromString(String value) {
    return switch (value.toLowerCase().trim()) {
      'legacy' => ApiMode.legacy,
      'spec' => ApiMode.spec,
      _ => ApiMode.mock,
    };
  }
}

/// Compile-time environment configuration supplied via `--dart-define`.
///
/// Supported keys:
/// - `API_MODE`: `legacy` (default, Laravel Docker/local), `mock` (offline demo), or `spec`
/// - `BASE_URL`: Override API base URL (e.g. `http://localhost:8000/api` or `http://10.0.2.2:8000/api`)
/// - `CHANNEL_HOOK`: Shared web handshake hook matching backend `APP_CHANNEL_HOOKS`
/// - `CHANNEL_IDENTIFIER`: Optional fixed `X-IDENTIFIER` value (auto-generated UUID when omitted)
/// - `HANDSHAKE_HASH`: Optional pre-computed raw bcrypt `$2y$...` hash
/// - `ONESIGNAL_APP_ID`: Optional OneSignal App ID for Android/iOS push notifications
/// - `CERT_SHA256_PINS`: Optional comma-separated SHA-256 leaf cert pins for HTTPS
class AppEnv {
  AppEnv._();

  static const String _rawMode = String.fromEnvironment(
    'API_MODE',
    defaultValue: 'legacy',
  );

  static ApiMode get apiMode => ApiMode.fromString(_rawMode);

  static const String _rawBaseUrl = String.fromEnvironment(
    'BASE_URL',
    defaultValue: '',
  );

  /// Active default base URL before any user runtime override in `PrefsService`.
  static String get baseUrl {
    if (_rawBaseUrl.isNotEmpty) return _rawBaseUrl;
    return switch (apiMode) {
      ApiMode.spec => 'https://api.vosa-qn.vn/mobile-admin/v1',
      ApiMode.legacy => 'https://api.vosa-qn.vn/api',
      ApiMode.mock => 'https://mock.vosa-qn.vn',
    };
  }

  /// Shared web handshake hook value from backend `APP_CHANNEL_HOOKS`, e.g. `web:xyz`.
  static const String channelHook = String.fromEnvironment(
    'CHANNEL_HOOK',
    defaultValue: 'web:xyz',
  );

  static const String channelIdentifier = String.fromEnvironment(
    'CHANNEL_IDENTIFIER',
    defaultValue: '',
  );

  /// Optional pre-computed bcrypt hash (raw `$2y$...` without `HSK ` prefix).
  /// Leave empty to auto-generate from `channelHook` + device `X-IDENTIFIER`.
  static const String handshakeHash = String.fromEnvironment(
    'HANDSHAKE_HASH',
    defaultValue: '',
  );

  static const String oneSignalAppId = String.fromEnvironment(
    'ONESIGNAL_APP_ID',
    defaultValue: '',
  );

  /// Comma-separated SHA-256 leaf cert fingerprints (lowercase hex, no colons) for SSL pinning.
  static const String certSha256PinsRaw = String.fromEnvironment(
    'CERT_SHA256_PINS',
    defaultValue: '',
  );

  static List<String> get certSha256Pins => certSha256PinsRaw
      .split(',')
      .map((e) => e.trim().toLowerCase().replaceAll(':', ''))
      .where((e) => e.isNotEmpty)
      .toList(growable: false);

  static const Duration idleTimeout = Duration(minutes: 15);
  static const int defaultReportDays = 30;
  static const int maxReportDays = 180;
  static const int defaultPageSize = 20;
}


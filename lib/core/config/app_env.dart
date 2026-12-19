/// Compile-time environment configuration supplied via `--dart-define`.
///
/// Supported keys:
/// - `BASE_URL`: Override API base URL (default: `https://backend.vosa.theappnow.net/api`)
/// - `CHANNEL_HOOK`: Shared web handshake hook matching backend `APP_CHANNEL_HOOKS`
/// - `CHANNEL_IDENTIFIER`: Optional fixed `X-IDENTIFIER` value (auto-generated UUID when omitted)
/// - `HANDSHAKE_HASH`: Optional pre-computed raw bcrypt `$2y$...` hash
/// - `CERT_SHA256_PINS`: Optional comma-separated SHA-256 leaf cert pins for HTTPS
class AppEnv {
  AppEnv._();

  static const String _rawBaseUrl = String.fromEnvironment(
    'BASE_URL',
    defaultValue: '',
  );

  static const String defaultProductionBaseUrl =
      'https://backend.vosa.theappnow.net/api';

  /// Active default base URL before any user runtime override in `PrefsService`.
  static String get baseUrl =>
      _rawBaseUrl.isNotEmpty ? _rawBaseUrl : defaultProductionBaseUrl;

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
  static const int defaultReportDays = 7;
  static const int maxReportDays = 31;
  static const int defaultPageSize = 20;
}

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:uuid/uuid.dart';

import '../config/app_env.dart';

abstract class SecureStorageService {
  Future<String?> readAccessToken();
  Future<void> writeAccessToken(String token);
  Future<String?> readRefreshToken();
  Future<void> writeRefreshToken(String token);
  Future<String> getOrCreateDeviceIdentifier();
  Future<String?> readHandshakeHash();
  Future<void> writeHandshakeHash(String hash);
  Future<bool> isBiometricEnabled();
  Future<void> setBiometricEnabled(bool enabled);
  Future<DateTime?> readLastLoginAt();
  Future<void> writeLastLoginAt(DateTime dt);
  Future<String?> readLastUsername();
  Future<void> writeLastUsername(String username);
  Future<bool> readRememberMe();
  Future<void> setRememberMe(bool remember);
  Future<({String username, String password})?> readBiometricCredentials();
  Future<void> writeBiometricCredentials({
    required String username,
    required String password,
  });
  Future<void> clearBiometricCredentials();
  Future<void> clearSessionTokens();
}

class KeystoreSecureStorageService implements SecureStorageService {
  KeystoreSecureStorageService([FlutterSecureStorage? storage])
      : _storage = storage ??
            const FlutterSecureStorage(
              aOptions: AndroidOptions(),
              iOptions: IOSOptions(
                accessibility: KeychainAccessibility.first_unlock_this_device,
              ),
            );

  final FlutterSecureStorage _storage;
  final Map<String, String?> _memoryCache = {};

  static const _kAccessToken = 'vosa_access_token';
  static const _kRefreshToken = 'vosa_refresh_token';
  static const _kDeviceIdentifier = 'vosa_device_identifier';
  static const _kHandshakeHash = 'vosa_handshake_hash';
  static const _kBiometricEnabled = 'vosa_biometric_enabled';
  static const _kLastLoginAt = 'vosa_last_login_at';
  static const _kLastUsername = 'vosa_last_username';
  static const _kRememberMe = 'vosa_remember_me';
  static const _kBioUsername = 'vosa_bio_username';
  static const _kBioPassword = 'vosa_bio_password';

  Future<String?> _safeRead(String key) async {
    if (_memoryCache.containsKey(key)) {
      return _memoryCache[key];
    }
    try {
      final val = await _storage.read(key: key);
      _memoryCache[key] = val;
      return val;
    } catch (_) {
      return _memoryCache[key];
    }
  }

  Future<void> _safeWrite(String key, String value) async {
    _memoryCache[key] = value;
    try {
      await _storage.write(key: key, value: value);
    } catch (_) {
      // Fallback to in-memory cache on desktop environments lacking Keychain/libsecret
    }
  }

  Future<void> _safeDelete(String key) async {
    _memoryCache[key] = null;
    try {
      await _storage.delete(key: key);
    } catch (_) {}
  }

  @override
  Future<String?> readAccessToken() => _safeRead(_kAccessToken);

  @override
  Future<void> writeAccessToken(String token) =>
      _safeWrite(_kAccessToken, token);

  @override
  Future<String?> readRefreshToken() => _safeRead(_kRefreshToken);

  @override
  Future<void> writeRefreshToken(String token) =>
      _safeWrite(_kRefreshToken, token);

  @override
  Future<String> getOrCreateDeviceIdentifier() async {
    if (AppEnv.channelIdentifier.isNotEmpty) {
      return AppEnv.channelIdentifier;
    }
    final existing = await _safeRead(_kDeviceIdentifier);
    if (existing != null && existing.isNotEmpty) {
      return existing;
    }
    final generated = 'vosa-mobile-${const Uuid().v4()}';
    await _safeWrite(_kDeviceIdentifier, generated);
    return generated;
  }

  @override
  Future<String?> readHandshakeHash() => _safeRead(_kHandshakeHash);

  @override
  Future<void> writeHandshakeHash(String hash) =>
      _safeWrite(_kHandshakeHash, hash);

  @override
  Future<bool> isBiometricEnabled() async {
    final val = await _safeRead(_kBiometricEnabled);
    return val == 'true';
  }

  @override
  Future<void> setBiometricEnabled(bool enabled) =>
      _safeWrite(_kBiometricEnabled, enabled.toString());

  @override
  Future<DateTime?> readLastLoginAt() async {
    final val = await _safeRead(_kLastLoginAt);
    if (val == null) return null;
    return DateTime.tryParse(val);
  }

  @override
  Future<void> writeLastLoginAt(DateTime dt) =>
      _safeWrite(_kLastLoginAt, dt.toIso8601String());

  @override
  Future<String?> readLastUsername() => _safeRead(_kLastUsername);

  @override
  Future<void> writeLastUsername(String username) =>
      _safeWrite(_kLastUsername, username);

  @override
  Future<bool> readRememberMe() async {
    final val = await _safeRead(_kRememberMe);
    return val == 'true';
  }

  @override
  Future<void> setRememberMe(bool remember) =>
      _safeWrite(_kRememberMe, remember.toString());

  @override
  Future<({String username, String password})?> readBiometricCredentials() async {
    final u = await _safeRead(_kBioUsername);
    final p = await _safeRead(_kBioPassword);
    if (u == null || u.isEmpty || p == null || p.isEmpty) return null;
    return (username: u, password: p);
  }

  @override
  Future<void> writeBiometricCredentials({
    required String username,
    required String password,
  }) async {
    await Future.wait([
      _safeWrite(_kBioUsername, username),
      _safeWrite(_kBioPassword, password),
    ]);
  }

  @override
  Future<void> clearBiometricCredentials() async {
    await Future.wait([
      _safeDelete(_kBioUsername),
      _safeDelete(_kBioPassword),
    ]);
  }

  @override
  Future<void> clearSessionTokens() async {
    await Future.wait([
      _safeDelete(_kAccessToken),
      _safeDelete(_kRefreshToken),
    ]);
  }
}

class InMemorySecureStorageService implements SecureStorageService {
  final Map<String, String> _map = {};

  @override
  Future<String?> readAccessToken() async => _map['access_token'];

  @override
  Future<void> writeAccessToken(String token) async =>
      _map['access_token'] = token;

  @override
  Future<String?> readRefreshToken() async => _map['refresh_token'];

  @override
  Future<void> writeRefreshToken(String token) async =>
      _map['refresh_token'] = token;

  @override
  Future<String> getOrCreateDeviceIdentifier() async {
    if (AppEnv.channelIdentifier.isNotEmpty) return AppEnv.channelIdentifier;
    return _map.putIfAbsent(
      'device_id',
      () => 'vosa-mobile-${const Uuid().v4()}',
    );
  }

  @override
  Future<String?> readHandshakeHash() async => _map['handshake_hash'];

  @override
  Future<void> writeHandshakeHash(String hash) async =>
      _map['handshake_hash'] = hash;

  @override
  Future<bool> isBiometricEnabled() async => _map['biometric'] == 'true';

  @override
  Future<void> setBiometricEnabled(bool enabled) async =>
      _map['biometric'] = enabled.toString();

  @override
  Future<DateTime?> readLastLoginAt() async =>
      _map['last_login'] == null ? null : DateTime.tryParse(_map['last_login']!);

  @override
  Future<void> writeLastLoginAt(DateTime dt) async =>
      _map['last_login'] = dt.toIso8601String();

  @override
  Future<String?> readLastUsername() async => _map['last_username'];

  @override
  Future<void> writeLastUsername(String username) async =>
      _map['last_username'] = username;

  @override
  Future<bool> readRememberMe() async => _map['remember_me'] == 'true';

  @override
  Future<void> setRememberMe(bool remember) async =>
      _map['remember_me'] = remember.toString();

  @override
  Future<({String username, String password})?> readBiometricCredentials() async {
    final u = _map['bio_username'];
    final p = _map['bio_password'];
    if (u == null || u.isEmpty || p == null || p.isEmpty) return null;
    return (username: u, password: p);
  }

  @override
  Future<void> writeBiometricCredentials({
    required String username,
    required String password,
  }) async {
    _map['bio_username'] = username;
    _map['bio_password'] = password;
  }

  @override
  Future<void> clearBiometricCredentials() async {
    _map.remove('bio_username');
    _map.remove('bio_password');
  }

  @override
  Future<void> clearSessionTokens() async {
    _map.remove('access_token');
    _map.remove('refresh_token');
  }
}

final secureStorageProvider = Provider<SecureStorageService>(
  (ref) => KeystoreSecureStorageService(),
);


import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_envelope.dart';
import '../../../core/network/dio_client.dart';
import '../../../core/storage/prefs_service.dart';
import '../../../core/storage/secure_storage_service.dart';
import '../domain/auth_models.dart';
import 'auth_remote_datasource.dart';
import 'legacy_auth_remote_datasource.dart';

class AuthRepository {
  AuthRepository({
    required this._remote,
    required this._storage,
    required this._prefsService,
  });

  final AuthRemoteDataSource _remote;
  final SecureStorageService _storage;
  final PrefsService _prefsService;

  Future<AuthUser> login({
    required String username,
    required String password,
  }) async {
    final (tokens, user) = await _remote.login(
      username: username,
      password: password,
    );
    await Future.wait([
      _storage.writeAccessToken(tokens.accessToken),
      if (tokens.refreshToken != null)
        _storage.writeRefreshToken(tokens.refreshToken!),
      _storage.writeLastUsername(user.username),
      _storage.writeLastLoginAt(DateTime.now()),
    ]);

    return user;
  }

  Future<void> prewarmHandshake() async {
    final remote = _remote;
    if (remote is LegacyAuthRemoteDataSource) {
      await remote.prewarmHandshake();
    }
  }

  Future<AuthUser?> restoreSession() async {
    final token = await _storage.readAccessToken();
    if (token == null || token.isEmpty) return null;
    try {
      final user = await _remote.fetchProfile();
      if (!user.isActive || !user.isSystemAdmin) {
        await _storage.clearSessionTokens();
        return null;
      }
      final lastLogin = await _storage.readLastLoginAt();
      return user.copyWith(lastLoginAt: lastLogin ?? user.lastLoginAt);
    } on ApiException {
      await _storage.clearSessionTokens();
      return null;
    } catch (_) {
      return null;
    }
  }

  Future<String?> refreshSession() async {
    final tokens = await _remote.refreshToken();
    await _storage.writeAccessToken(tokens.accessToken);
    if (tokens.refreshToken != null) {
      await _storage.writeRefreshToken(tokens.refreshToken!);
    }
    return tokens.accessToken;
  }

  Future<void> logout() async {
    await _remote.logout();
    await _storage.clearSessionTokens();
    await _prefsService.clearNonEssential();
  }

  Future<void> changeOwnPassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  }) => _remote.changeOwnPassword(
    currentPassword: currentPassword,
    newPassword: newPassword,
    confirmPassword: confirmPassword,
  );

  Future<AlertPreferencesState> fetchNotificationSettings() =>
      _remote.fetchNotificationSettings();

  Future<void> updateNotificationSettings(
    AlertPreferencesState settings,
  ) =>
      _remote.updateNotificationSettings(settings);
}

final authRemoteDataSourceProvider = Provider<AuthRemoteDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  final storage = ref.watch(secureStorageProvider);
  final prefs = ref.watch(prefsServiceProvider);
  return LegacyAuthRemoteDataSource(
    dio: dio,
    storage: storage,
    prefsService: prefs,
  );
});

final authRepositoryProvider = Provider<AuthRepository>((ref) {
  return AuthRepository(
    remote: ref.watch(authRemoteDataSourceProvider),
    storage: ref.watch(secureStorageProvider),
    prefsService: ref.watch(prefsServiceProvider),
  );
});


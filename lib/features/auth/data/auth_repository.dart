import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/config/app_env.dart';
import '../../../core/network/api_envelope.dart';
import '../../../core/network/dio_client.dart';
import '../../../core/notifications/push_notification_service.dart';
import '../../../core/storage/prefs_service.dart';
import '../../../core/storage/secure_storage_service.dart';
import '../domain/auth_models.dart';
import 'auth_remote_datasource.dart';
import 'legacy_auth_remote_datasource.dart';
import 'mock_auth_remote_datasource.dart';
import 'spec_auth_remote_datasource.dart';

class AuthRepository {
  AuthRepository({
    required this._remote,
    required this._storage,
    required this._prefsService,
    required this._pushService,
  });

  final AuthRemoteDataSource _remote;
  final SecureStorageService _storage;
  final PrefsService _prefsService;
  final PushNotificationService _pushService;

  Future<AuthUser> login({
    required String username,
    required String password,
  }) async {
    final (tokens, user) = await _remote.login(
      username: username,
      password: password,
    );
    await _storage.writeAccessToken(tokens.accessToken);
    if (tokens.refreshToken != null) {
      await _storage.writeRefreshToken(tokens.refreshToken!);
    }
    await _storage.writeLastUsername(user.username);
    await _storage.writeLastLoginAt(DateTime.now());

    await _pushService.loginUser(user.id.toString());
    final alertPrefs = await _prefsService.readAlertPreferences();
    await _pushService.syncAlertPreferences(alertPrefs);

    return user;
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
      await _pushService.loginUser(user.id.toString());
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
    await _pushService.logoutUser();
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
  ) async {
    await _remote.updateNotificationSettings(settings);
    await _pushService.syncAlertPreferences(settings);
  }
}

final authRemoteDataSourceProvider = Provider<AuthRemoteDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  final storage = ref.watch(secureStorageProvider);
  final prefs = ref.watch(prefsServiceProvider);
  return switch (AppEnv.apiMode) {
    ApiMode.mock => MockAuthRemoteDataSource(prefs),
    ApiMode.legacy => LegacyAuthRemoteDataSource(
      dio: dio,
      storage: storage,
      prefsService: prefs,
    ),
    ApiMode.spec => SpecAuthRemoteDataSource(
      dio: dio,
      storage: storage,
      prefsService: prefs,
    ),
  };
});

final authRepositoryProvider = Provider<AuthRepository>((ref) {
  return AuthRepository(
    remote: ref.watch(authRemoteDataSourceProvider),
    storage: ref.watch(secureStorageProvider),
    prefsService: ref.watch(prefsServiceProvider),
    pushService: ref.watch(pushNotificationServiceProvider),
  );
});


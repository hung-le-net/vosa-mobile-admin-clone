import '../../../core/storage/prefs_service.dart';
import '../domain/auth_models.dart';

abstract class AuthRemoteDataSource {
  Future<(AuthTokens, AuthUser)> login({
    required String username,
    required String password,
  });

  Future<AuthTokens> refreshToken({String? currentRefreshToken});

  Future<void> logout();

  Future<AuthUser> fetchProfile();

  Future<void> changeOwnPassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  });

  Future<AlertPreferencesState> fetchNotificationSettings();

  Future<void> updateNotificationSettings(AlertPreferencesState settings);
}


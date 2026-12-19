import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:vosa_admin/core/network/api_envelope.dart';
import 'package:vosa_admin/core/security/biometric_service.dart';
import 'package:vosa_admin/core/settings/app_settings_provider.dart';
import 'package:vosa_admin/core/storage/prefs_service.dart';
import 'package:vosa_admin/core/storage/secure_storage_service.dart';
import 'package:vosa_admin/features/auth/data/auth_repository.dart';
import 'package:vosa_admin/features/auth/domain/auth_models.dart';
import 'package:vosa_admin/features/auth/presentation/providers/auth_provider.dart';

class _FailingAuthRepository implements AuthRepository {
  @override
  Future<AuthUser?> restoreSession() async => null;

  @override
  Future<AuthUser> login({
    required String username,
    required String password,
  }) async {
    throw const ApiException(
      message: 'error code err_invalid_credentials',
      type: ApiErrorType.server,
      code: '4005',
    );
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

void main() {
  test('AuthController maps err_invalid_credentials to localized VI/EN messages', () async {
    final storage = InMemorySecureStorageService();
    final prefs = InMemoryPrefsService();
    final fakeRepo = _FailingAuthRepository();

    final container = ProviderContainer(
      overrides: [
        secureStorageProvider.overrideWithValue(storage),
        prefsServiceProvider.overrideWithValue(prefs),
        biometricServiceProvider.overrideWithValue(
          FakeBiometricService(supported: false),
        ),
        authRepositoryProvider.overrideWithValue(fakeRepo),
      ],
    );
    addTearDown(container.dispose);

    await container.read(authProvider.notifier).initialize();

    // Default Vietnamese
    final okVi = await container
        .read(authProvider.notifier)
        .login(username: 'wrong', password: 'wrong');
    expect(okVi, isFalse);
    expect(container.read(authProvider).errorMessage, 'Sai tên tài khoản/mật khẩu');

    // Switch to English
    await container
        .read(appSettingsProvider.notifier)
        .setLanguage(AppLanguage.en);
    final okEn = await container
        .read(authProvider.notifier)
        .login(username: 'wrong', password: 'wrong');
    expect(okEn, isFalse);
    expect(container.read(authProvider).errorMessage, 'Wrong username/password');
  });
}

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/network/api_envelope.dart';
import '../../../../core/network/dio_client.dart';
import '../../../../core/security/biometric_service.dart';
import '../../../../core/security/idle_timeout_controller.dart';
import '../../../../core/storage/secure_storage_service.dart';
import '../../data/auth_repository.dart';
import '../../domain/auth_models.dart';

class AuthController extends Notifier<AuthSessionState> {
  @override
  AuthSessionState build() {
    _attachInterceptorCallbacks();
    Future.microtask(initialize);
    return const AuthSessionState(status: AuthStatus.initializing);
  }

  void _attachInterceptorCallbacks() {
    final bundle = ref.read(dioBundleProvider);
    bundle.authInterceptor.attachCallbacks(
      onRefreshToken: () => ref.read(authRepositoryProvider).refreshSession(),
      onForceLogout: logout,
    );
  }

  Future<void> initialize() async {
    final storage = ref.read(secureStorageProvider);
    final bioService = ref.read(biometricServiceProvider);
    final repo = ref.read(authRepositoryProvider);

    final bioAvailable = await bioService.isSupported();
    final bioEnabled = await storage.isBiometricEnabled();
    final lastUsername = await storage.readLastUsername();

    final restoredUser = await repo.restoreSession();
    if (restoredUser != null) {
      final shouldLockOnLaunch = bioEnabled && bioAvailable;
      state = AuthSessionState(
        status: shouldLockOnLaunch
            ? AuthStatus.locked
            : AuthStatus.authenticated,
        user: restoredUser,
        biometricEnabled: bioEnabled,
        biometricAvailable: bioAvailable,
        lastUsername: lastUsername ?? restoredUser.username,
      );
      ref
          .read(idleTimeoutProvider.notifier)
          .setMonitoringEnabled(!shouldLockOnLaunch);
      return;
    }

    state = AuthSessionState(
      status: AuthStatus.unauthenticated,
      biometricEnabled: bioEnabled,
      biometricAvailable: bioAvailable,
      lastUsername: lastUsername,
    );
    ref.read(idleTimeoutProvider.notifier).setMonitoringEnabled(false);
  }

  Future<bool> login({
    required String username,
    required String password,
  }) async {
    state = state.copyWith(isLoading: true, errorMessage: null);
    try {
      final repo = ref.read(authRepositoryProvider);
      final user = await repo.login(username: username, password: password);
      final bioAvailable = await ref.read(biometricServiceProvider).isSupported();
      final bioEnabled = await ref.read(secureStorageProvider).isBiometricEnabled();
      state = AuthSessionState(
        status: AuthStatus.authenticated,
        user: user,
        biometricEnabled: bioEnabled,
        biometricAvailable: bioAvailable,
        lastUsername: user.username,
      );
      ref.read(idleTimeoutProvider.notifier).setMonitoringEnabled(true);
      return true;
    } on ApiException catch (e) {
      state = state.copyWith(isLoading: false, errorMessage: e.message);
      return false;
    } catch (_) {
      state = state.copyWith(
        isLoading: false,
        errorMessage: 'Đăng nhập thất bại. Vui lòng thử lại.',
      );
      return false;
    }
  }

  Future<bool> unlockWithBiometric() async {
    final bio = ref.read(biometricServiceProvider);
    final ok = await bio.authenticate(
      reason: 'Xác thực sinh trắc học để tiếp tục sử dụng VOSA Admin',
    );
    if (!ok) return false;
    ref.read(idleTimeoutProvider.notifier).unlock();
    if (state.user != null) {
      state = state.copyWith(
        status: AuthStatus.authenticated,
        errorMessage: null,
      );
      ref.read(idleTimeoutProvider.notifier).setMonitoringEnabled(true);
      return true;
    }
    final restored = await ref.read(authRepositoryProvider).restoreSession();
    if (restored != null) {
      state = state.copyWith(
        status: AuthStatus.authenticated,
        user: restored,
        errorMessage: null,
      );
      ref.read(idleTimeoutProvider.notifier).setMonitoringEnabled(true);
      return true;
    }
    state = state.copyWith(
      status: AuthStatus.unauthenticated,
      errorMessage: 'Phiên đăng nhập đã hết hạn, vui lòng đăng nhập lại.',
    );
    return false;
  }

  Future<bool> unlockWithPassword(String password) async {
    final username = state.user?.username ?? state.lastUsername;
    if (username == null || username.isEmpty) {
      state = state.copyWith(status: AuthStatus.unauthenticated);
      return false;
    }
    final ok = await login(username: username, password: password);
    if (ok) {
      ref.read(idleTimeoutProvider.notifier).unlock();
    }
    return ok;
  }

  Future<void> setBiometricEnabled(bool enabled) async {
    if (enabled) {
      final bio = ref.read(biometricServiceProvider);
      final ok = await bio.authenticate(
        reason: 'Xác nhận bật mở khóa nhanh bằng sinh trắc học',
      );
      if (!ok) return;
    }
    await ref.read(secureStorageProvider).setBiometricEnabled(enabled);
    state = state.copyWith(biometricEnabled: enabled);
  }

  void lockForIdleTimeout() {
    if (state.status == AuthStatus.authenticated) {
      state = state.copyWith(status: AuthStatus.locked, errorMessage: null);
    }
  }

  Future<void> logout() async {
    ref.read(idleTimeoutProvider.notifier).setMonitoringEnabled(false);
    await ref.read(authRepositoryProvider).logout();
    state = AuthSessionState(
      status: AuthStatus.unauthenticated,
      biometricAvailable: state.biometricAvailable,
      biometricEnabled: state.biometricEnabled,
      lastUsername: state.lastUsername,
    );
  }

  void clearError() {
    if (state.errorMessage != null) {
      state = state.copyWith(errorMessage: null);
    }
  }
}

final authProvider = NotifierProvider<AuthController, AuthSessionState>(
  AuthController.new,
);


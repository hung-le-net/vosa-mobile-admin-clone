import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/l10n/app_strings.dart';
import '../../../../core/network/api_envelope.dart';
import '../../../../core/network/dio_client.dart';
import '../../../../core/security/biometric_service.dart';
import '../../../../core/security/idle_timeout_controller.dart';
import '../../../../core/settings/app_settings_provider.dart';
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

    final bioFuture = bioService.isSupported();
    final bioEnabledFuture = storage.isBiometricEnabled();
    final rememberFuture = storage.readRememberMe();
    final bioCredsFuture = storage.readBiometricCredentials();
    final lastUserFuture = storage.readLastUsername();

    final bioAvailable = await bioFuture;
    final bioEnabled = await bioEnabledFuture;
    final rememberMe = await rememberFuture;
    final bioCreds = await bioCredsFuture;
    final hasBioCreds = bioAvailable && bioEnabled && bioCreds != null;
    final lastUsername = await lastUserFuture;

    if (rememberMe) {
      final restoredUser = await repo.restoreSession();
      if (restoredUser != null) {
        final shouldLockOnLaunch = bioEnabled && bioAvailable;
        state = AuthSessionState(
          status: shouldLockOnLaunch
              ? AuthStatus.locked
              : AuthStatus.authenticated,
          user: restoredUser,
          rememberMe: true,
          biometricEnabled: bioEnabled,
          biometricAvailable: bioAvailable,
          hasBiometricCredentials: hasBioCreds,
          lastUsername: lastUsername ?? restoredUser.username,
        );
        ref
            .read(idleTimeoutProvider.notifier)
            .setMonitoringEnabled(!shouldLockOnLaunch);
        return;
      }
    } else {
      await storage.clearSessionTokens();
    }

    state = AuthSessionState(
      status: AuthStatus.unauthenticated,
      rememberMe: rememberMe,
      biometricEnabled: bioEnabled,
      biometricAvailable: bioAvailable,
      hasBiometricCredentials: hasBioCreds,
      lastUsername: (rememberMe || hasBioCreds) ? lastUsername : null,
    );
    ref.read(idleTimeoutProvider.notifier).setMonitoringEnabled(false);
    unawaited(repo.prewarmHandshake());
  }

  Future<bool> login({
    required String username,
    required String password,
    bool? rememberMe,
    bool enableBiometric = false,
  }) async {
    final strings = AppStrings.of(ref.read(appSettingsProvider).language);
    state = state.copyWith(isLoading: true, errorMessage: null);
    try {
      final repo = ref.read(authRepositoryProvider);
      final storage = ref.read(secureStorageProvider);
      final bioService = ref.read(biometricServiceProvider);
      final bioFuture = bioService.isSupported();
      final bioEnabledFuture = storage.isBiometricEnabled();
      final user = await repo.login(username: username, password: password);

      final bioAvailable = await bioFuture;
      var bioEnabled = await bioEnabledFuture;
      final effectiveRemember = rememberMe ?? state.rememberMe;
      await storage.setRememberMe(effectiveRemember);

      if (enableBiometric && bioAvailable && !bioEnabled) {
        final ok = await bioService.authenticate(
          reason: strings.biometricEnableReason,
        );
        if (ok) {
          bioEnabled = true;
          await storage.setBiometricEnabled(true);
        }
      }

      var hasBioCreds = false;
      if (bioEnabled && bioAvailable) {
        await storage.writeBiometricCredentials(
          username: username.trim(),
          password: password,
        );
        hasBioCreds = true;
      }

      state = AuthSessionState(
        status: AuthStatus.authenticated,
        user: user,
        rememberMe: effectiveRemember,
        biometricEnabled: bioEnabled,
        biometricAvailable: bioAvailable,
        hasBiometricCredentials: hasBioCreds,
        lastUsername: user.username,
      );
      ref.read(idleTimeoutProvider.notifier).setMonitoringEnabled(true);
      return true;
    } on ApiException catch (e) {
      final isInvalidCredentials =
          e.message.toLowerCase().contains('err_invalid_credentials') ||
          e.code?.toUpperCase() == 'ERR_INVALID_CREDENTIALS' ||
          e.code == '4005';
      final message = isInvalidCredentials
          ? strings.invalidCredentialsMsg
          : e.message;
      state = state.copyWith(isLoading: false, errorMessage: message);
      return false;
    } catch (_) {
      state = state.copyWith(
        isLoading: false,
        errorMessage: 'Đăng nhập thất bại. Vui lòng thử lại.',
      );
      return false;
    }
  }

  Future<bool> loginWithBiometric({bool? rememberMe}) async {
    final strings = AppStrings.of(ref.read(appSettingsProvider).language);
    final bioService = ref.read(biometricServiceProvider);
    final storage = ref.read(secureStorageProvider);

    final supported = await bioService.isSupported();
    if (!supported) {
      state = state.copyWith(errorMessage: strings.biometricUnavailableSubtitle);
      return false;
    }

    final creds = await storage.readBiometricCredentials();
    if (creds == null) {
      state = state.copyWith(errorMessage: strings.biometricSetupPromptMsg);
      return false;
    }

    final ok = await bioService.authenticate(
      reason: strings.biometricLoginReason,
    );
    if (!ok) return false;

    final loggedIn = await login(
      username: creds.username,
      password: creds.password,
      rememberMe: rememberMe ?? state.rememberMe,
    );
    if (!loggedIn &&
        state.errorMessage == strings.invalidCredentialsMsg) {
      await storage.clearBiometricCredentials();
      state = state.copyWith(hasBiometricCredentials: false);
    }
    return loggedIn;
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
    final storage = ref.read(secureStorageProvider);
    if (enabled) {
      final bio = ref.read(biometricServiceProvider);
      final ok = await bio.authenticate(
        reason: 'Xác nhận bật mở khóa nhanh bằng sinh trắc học',
      );
      if (!ok) return;
      await storage.setBiometricEnabled(true);
      final creds = await storage.readBiometricCredentials();
      state = state.copyWith(
        biometricEnabled: true,
        hasBiometricCredentials: creds != null,
      );
      return;
    }
    await storage.setBiometricEnabled(false);
    await storage.clearBiometricCredentials();
    state = state.copyWith(
      biometricEnabled: false,
      hasBiometricCredentials: false,
    );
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
      rememberMe: state.rememberMe,
      biometricAvailable: state.biometricAvailable,
      biometricEnabled: state.biometricEnabled,
      hasBiometricCredentials: state.hasBiometricCredentials,
      lastUsername: (state.rememberMe || state.hasBiometricCredentials)
          ? state.lastUsername
          : null,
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


import 'package:freezed_annotation/freezed_annotation.dart';

part 'auth_models.freezed.dart';

@freezed
abstract class AuthUser with _$AuthUser {
  const AuthUser._();

  const factory AuthUser({
    required int id,
    required String username,
    required String firstName,
    required String lastName,
    String? email,
    String? senderEmail,
    String? phone,
    String? address,
    required String roleCode,
    required String roleName,
    @Default(<String>[]) List<String> permissions,
    @Default(true) bool isActive,
    DateTime? lastLoginAt,
  }) = _AuthUser;

  String get fullName {
    final full = '$firstName $lastName'.trim();
    return full.isEmpty ? username : full;
  }

  bool get isSystemAdmin {
    final code = roleCode.toLowerCase();
    return code == 'admin' || code == 'system_admin';
  }
}

@freezed
abstract class AuthTokens with _$AuthTokens {
  const factory AuthTokens({
    required String accessToken,
    String? refreshToken,
    int? expiresInSeconds,
  }) = _AuthTokens;
}

enum AuthStatus {
  initializing,
  unauthenticated,
  authenticated,
  locked,
}

@freezed
abstract class AuthSessionState with _$AuthSessionState {
  const factory AuthSessionState({
    @Default(AuthStatus.initializing) AuthStatus status,
    AuthUser? user,
    @Default(false) bool rememberMe,
    @Default(false) bool biometricEnabled,
    @Default(false) bool biometricAvailable,
    @Default(false) bool hasBiometricCredentials,
    String? lastUsername,
    String? errorMessage,
    @Default(false) bool isLoading,
  }) = _AuthSessionState;
}


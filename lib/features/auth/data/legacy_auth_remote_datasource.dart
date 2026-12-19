import 'dart:async';
import 'dart:isolate';

import 'package:bcrypt/bcrypt.dart';
import 'package:dio/dio.dart';

import '../../../core/config/app_env.dart';
import '../../../core/network/api_envelope.dart';
import '../../../core/network/dio_client.dart';
import '../../../core/storage/prefs_service.dart';
import '../../../core/storage/secure_storage_service.dart';
import '../domain/auth_models.dart';
import 'auth_remote_datasource.dart';

/// Adapter for the existing Laravel backend (`backend/app/Http/Controllers/Api/AuthenticationController.php`).
/// Implements Handshake (`HSK <bcrypt>`) -> MD5 Login -> Profile Role Check -> JWT Refresh.
class LegacyAuthRemoteDataSource implements AuthRemoteDataSource {
  LegacyAuthRemoteDataSource({
    required this._dio,
    required this._storage,
    required this._prefsService,
  });

  final Dio _dio;
  final SecureStorageService _storage;
  final PrefsService _prefsService;

  Future<String>? _handshakeHashFuture;

  /// Pre-computes and caches the device's bcrypt handshake hash off the UI
  /// isolate so the first login tap does not stall on key derivation.
  Future<void> prewarmHandshake() async {
    if (AppEnv.handshakeHash.isNotEmpty) return;
    final identifier = await _storage.getOrCreateDeviceIdentifier();
    await _getOrCreateHandshakeHash(identifier);
  }

  Future<String> _getOrCreateHandshakeHash(String identifier) {
    if (AppEnv.handshakeHash.isNotEmpty) {
      return Future.value(AppEnv.handshakeHash);
    }
    return _handshakeHashFuture ??= _computeOrVerifyHandshakeHash(identifier);
  }

  Future<String> _computeOrVerifyHandshakeHash(String identifier) async {
    final expectedInput = '${AppEnv.channelHook}$identifier';
    final cached = await _storage.readHandshakeHash();
    if (cached != null && cached.startsWith(r'$2y$')) {
      final isValid = await Isolate.run(
        () => BCrypt.checkpw(expectedInput, cached.replaceFirst(r'$2y$', r'$2a$')),
      );
      if (isValid) return cached;
    }
    // Laravel's BcryptHasher requires the `$2y$` prefix; Dart's bcrypt package emits `$2a$`.
    final generated = await Isolate.run(
      () => BCrypt.hashpw(
        expectedInput,
        BCrypt.gensalt(logRounds: 10),
      ).replaceFirst(r'$2a$', r'$2y$'),
    );
    await _storage.writeHandshakeHash(generated);
    return generated;
  }

  @override
  Future<(AuthTokens, AuthUser)> login({
    required String username,
    required String password,
  }) async {
    try {
      final identifier = await _storage.getOrCreateDeviceIdentifier();
      final hash = await _getOrCreateHandshakeHash(identifier);

      // Step 1: GET auth/handshake
      final handshakeRes = await _dio.get<dynamic>(
        '/auth/handshake',
        options: Options(
          headers: {
            'Authorization': 'HSK $hash',
            'X-IDENTIFIER': identifier,
          },
          extra: {'skipAuth': true, 'skipAuthRefresh': true},
        ),
      );

      final handshakeParsed = ApiEnvelopeParser.parse<Map<String, dynamic>>(
        handshakeRes.data,
        (payload) => Map<String, dynamic>.from(payload as Map),
      );
      final handshakeToken =
          handshakeParsed.data['access_token']?.toString() ?? '';
      if (handshakeToken.isEmpty) {
        throw const ApiException(
          message: 'Không nhận được handshake token từ máy chủ.',
          type: ApiErrorType.unauthorized,
        );
      }

      // Step 2: POST auth/login with MD5(password)
      final loginRes = await _dio.post<dynamic>(
        '/auth/login',
        data: {
          'username': username.trim(),
          'password': md5Hex(password),
        },
        options: Options(
          headers: {
            'Authorization': 'Bearer $handshakeToken',
            'X-IDENTIFIER': identifier,
          },
          extra: {'skipAuth': true, 'skipAuthRefresh': true},
        ),
      );

      final loginParsed = ApiEnvelopeParser.parse<Map<String, dynamic>>(
        loginRes.data,
        (payload) => Map<String, dynamic>.from(payload as Map),
      );
      final accessToken = loginParsed.data['access_token']?.toString() ?? '';
      if (accessToken.isEmpty) {
        throw const ApiException(
          message: 'Đăng nhập thất bại: không có access_token.',
          type: ApiErrorType.unauthorized,
        );
      }
      final expiresIn = (loginParsed.data['expires_in'] as num?)?.toInt();

      // Persist temporarily so fetchProfile can use it, clear if role check fails
      await _storage.writeAccessToken(accessToken);
      final user = await fetchProfile();
      if (!user.isActive) {
        await _storage.clearSessionTokens();
        throw const ApiException(
          message: 'Tài khoản đã bị khóa.',
          type: ApiErrorType.forbidden,
          statusCode: 403,
        );
      }
      if (!user.isSystemAdmin) {
        await _storage.clearSessionTokens();
        throw const ApiException(
          message:
              'Ứng dụng này chỉ dành cho Quản trị viên Hệ thống (admin).',
          type: ApiErrorType.forbidden,
          statusCode: 403,
        );
      }

      return (
        AuthTokens(accessToken: accessToken, expiresInSeconds: expiresIn),
        user,
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<AuthTokens> refreshToken({String? currentRefreshToken}) async {
    try {
      final token = await _storage.readAccessToken();
      if (token == null || token.isEmpty) {
        throw const ApiException(
          message: 'Không có phiên đăng nhập.',
          type: ApiErrorType.unauthorized,
          statusCode: 401,
        );
      }
      final res = await _dio.post<dynamic>(
        '/auth/refresh',
        options: Options(
          headers: {'Authorization': 'Bearer $token'},
          extra: {'skipAuthRefresh': true},
        ),
      );
      final parsed = ApiEnvelopeParser.parse<Map<String, dynamic>>(
        res.data,
        (payload) => Map<String, dynamic>.from(payload as Map),
      );
      final newToken = parsed.data['access_token']?.toString() ?? '';
      if (newToken.isEmpty) {
        throw const ApiException(
          message: 'Làm mới phiên thất bại.',
          type: ApiErrorType.unauthorized,
          statusCode: 401,
        );
      }
      await _storage.writeAccessToken(newToken);
      return AuthTokens(
        accessToken: newToken,
        expiresInSeconds: (parsed.data['expires_in'] as num?)?.toInt(),
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<void> logout() async {
    try {
      await _dio.get<dynamic>(
        '/auth/logout',
        options: Options(extra: {'skipAuthRefresh': true}),
      );
    } catch (_) {
      // Ignore network errors during logout; local cleanup still proceeds.
    }
  }

  @override
  Future<AuthUser> fetchProfile() async {
    try {
      final res = await _dio.get<dynamic>('/auth/profile');
      final parsed = ApiEnvelopeParser.parse<Map<String, dynamic>>(
        res.data,
        (payload) => Map<String, dynamic>.from(payload as Map),
      );
      return mapLegacyProfileToAuthUser(parsed.data);
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<void> changeOwnPassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  }) async {
    try {
      await _dio.put<dynamic>(
        '/auth/change-password',
        data: {
          'old_password': currentPassword,
          'new_password': newPassword,
          'new_password_confirmation': confirmPassword,
        },
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<AlertPreferencesState> fetchNotificationSettings() =>
      _prefsService.readAlertPreferences();

  @override
  Future<void> updateNotificationSettings(AlertPreferencesState settings) =>
      _prefsService.saveAlertPreferences(settings);

  static AuthUser mapLegacyProfileToAuthUser(Map<String, dynamic> json) {
    final staff = json['staff'] is Map<String, dynamic>
        ? json['staff'] as Map<String, dynamic>
        : null;
    final rolesList = json['roles'] is List ? json['roles'] as List : const [];
    String roleCode = '';
    String roleName = '';
    if (rolesList.isNotEmpty) {
      final firstRole = rolesList.first;
      if (firstRole is Map) {
        roleCode = firstRole['name']?.toString() ?? '';
        roleName = firstRole['name']?.toString() ?? '';
      } else {
        roleCode = firstRole.toString();
        roleName = roleCode;
      }
    }
    if (roleCode.isEmpty && json['role'] is Map) {
      final r = json['role'] as Map;
      roleCode = r['name']?.toString() ?? '';
      roleName = roleCode;
    }

    final permsRaw = json['permissions'] is List
        ? json['permissions'] as List
        : const [];
    final permissions = permsRaw.map((e) => e.toString()).toList();

    final enableRaw = json['enable'];
    final isActive = enableRaw == null ||
        enableRaw == true ||
        enableRaw == 1 ||
        enableRaw.toString() == '1';

    return AuthUser(
      id: (json['id'] as num?)?.toInt() ?? 0,
      username: json['username']?.toString() ?? '',
      firstName:
          json['fname']?.toString() ?? staff?['fname']?.toString() ?? '',
      lastName: json['lname']?.toString() ?? staff?['lname']?.toString() ?? '',
      email: json['email']?.toString(),
      senderEmail: json['email_to_send']?.toString(),
      phone: json['phone']?.toString() ?? staff?['phone']?.toString(),
      address: json['address']?.toString() ?? staff?['address']?.toString(),
      roleCode: roleCode,
      roleName: roleName,
      permissions: permissions,
      isActive: isActive,
      lastLoginAt: DateTime.tryParse(json['updated_at']?.toString() ?? ''),
    );
  }
}


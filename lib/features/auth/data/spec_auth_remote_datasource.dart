import 'package:dio/dio.dart';

import '../../../core/network/api_envelope.dart';
import '../../../core/network/dio_client.dart';
import '../../../core/storage/prefs_service.dart';
import '../../../core/storage/secure_storage_service.dart';
import '../domain/auth_models.dart';
import 'auth_remote_datasource.dart';

/// Adapter for future `/mobile-admin/v1` REST contracts defined in SPEC-v1.md §4.
class SpecAuthRemoteDataSource implements AuthRemoteDataSource {
  SpecAuthRemoteDataSource({
    required this._dio,
    required this._storage,
    required this._prefsService,
  });

  final Dio _dio;
  final SecureStorageService _storage;
  final PrefsService _prefsService;

  @override
  Future<(AuthTokens, AuthUser)> login({
    required String username,
    required String password,
  }) async {
    try {
      final res = await _dio.post<dynamic>(
        '/auth/login',
        data: {'username': username.trim(), 'password': password},
        options: Options(extra: {'skipAuth': true, 'skipAuthRefresh': true}),
      );
      final parsed = ApiEnvelopeParser.parse<Map<String, dynamic>>(
        res.data,
        (payload) => Map<String, dynamic>.from(payload as Map),
      );
      final accessToken = parsed.data['access_token']?.toString() ?? '';
      final refreshToken = parsed.data['refresh_token']?.toString();
      if (accessToken.isEmpty) {
        throw const ApiException(
          message: 'Đăng nhập thất bại.',
          type: ApiErrorType.unauthorized,
        );
      }

      await _storage.writeAccessToken(accessToken);
      if (refreshToken != null) {
        await _storage.writeRefreshToken(refreshToken);
      }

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
              'Chỉ Quản trị viên Hệ thống (system_admin) mới được phép đăng nhập.',
          type: ApiErrorType.forbidden,
          statusCode: 403,
        );
      }

      return (
        AuthTokens(
          accessToken: accessToken,
          refreshToken: refreshToken,
          expiresInSeconds: (parsed.data['expires_in'] as num?)?.toInt(),
        ),
        user,
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<AuthTokens> refreshToken({String? currentRefreshToken}) async {
    try {
      final rt = currentRefreshToken ?? await _storage.readRefreshToken();
      final res = await _dio.post<dynamic>(
        '/auth/refresh',
        data: {'refresh_token': rt},
        options: Options(extra: {'skipAuth': true, 'skipAuthRefresh': true}),
      );
      final parsed = ApiEnvelopeParser.parse<Map<String, dynamic>>(
        res.data,
        (payload) => Map<String, dynamic>.from(payload as Map),
      );
      final newAccess = parsed.data['access_token']?.toString() ?? '';
      final newRefresh = parsed.data['refresh_token']?.toString();
      await _storage.writeAccessToken(newAccess);
      if (newRefresh != null) {
        await _storage.writeRefreshToken(newRefresh);
      }
      return AuthTokens(
        accessToken: newAccess,
        refreshToken: newRefresh,
        expiresInSeconds: (parsed.data['expires_in'] as num?)?.toInt(),
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<void> logout() async {
    try {
      final rt = await _storage.readRefreshToken();
      await _dio.post<dynamic>(
        '/auth/logout',
        data: rt != null ? {'refresh_token': rt} : null,
        options: Options(extra: {'skipAuthRefresh': true}),
      );
    } catch (_) {}
  }

  @override
  Future<AuthUser> fetchProfile() async {
    try {
      final res = await _dio.get<dynamic>('/me');
      final parsed = ApiEnvelopeParser.parse<Map<String, dynamic>>(
        res.data,
        (payload) => Map<String, dynamic>.from(payload as Map),
      );
      return mapSpecProfileToAuthUser(parsed.data);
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
        '/me/password',
        data: {
          'current_password': currentPassword,
          'new_password': newPassword,
          'confirm_password': confirmPassword,
        },
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<AlertPreferencesState> fetchNotificationSettings() async {
    try {
      final res = await _dio.get<dynamic>('/me');
      final parsed = ApiEnvelopeParser.parse<Map<String, dynamic>>(
        res.data,
        (payload) => Map<String, dynamic>.from(payload as Map),
      );
      final prefsJson = parsed.data['notification_settings'];
      if (prefsJson is Map) {
        final state = AlertPreferencesState(
          overloadAlert: prefsJson['overload_alert'] != false,
          planStatusAlert: prefsJson['plan_status_alert'] != false,
          negativeStockAlert: prefsJson['negative_stock_alert'] != false,
        );
        await _prefsService.saveAlertPreferences(state);
        return state;
      }
      return await _prefsService.readAlertPreferences();
    } catch (_) {
      return await _prefsService.readAlertPreferences();
    }
  }

  @override
  Future<void> updateNotificationSettings(
    AlertPreferencesState settings,
  ) async {
    try {
      await _dio.patch<dynamic>(
        '/me/notification-settings',
        data: {
          'overload_alert': settings.overloadAlert,
          'plan_status_alert': settings.planStatusAlert,
          'negative_stock_alert': settings.negativeStockAlert,
        },
      );
      await _prefsService.saveAlertPreferences(settings);
    } catch (e) {
      throw mapDioError(e);
    }
  }

  static AuthUser mapSpecProfileToAuthUser(Map<String, dynamic> json) {
    final role = json['role'] is Map ? json['role'] as Map : null;
    final roleCode =
        json['role_code']?.toString() ?? role?['code']?.toString() ?? '';
    final roleName =
        json['role_name']?.toString() ?? role?['name']?.toString() ?? roleCode;
    final perms = json['permissions'] is List
        ? (json['permissions'] as List).map((e) => e.toString()).toList()
        : const <String>[];
    final statusStr = json['status']?.toString().toUpperCase() ?? 'ACTIVE';
    return AuthUser(
      id: (json['id'] as num?)?.toInt() ?? 0,
      username: json['username']?.toString() ?? '',
      firstName: json['first_name']?.toString() ?? '',
      lastName: json['last_name']?.toString() ?? '',
      email: json['email']?.toString(),
      senderEmail: json['sender_email']?.toString(),
      phone: json['phone']?.toString(),
      address: json['address']?.toString(),
      roleCode: roleCode,
      roleName: roleName,
      permissions: perms,
      isActive: statusStr == 'ACTIVE',
      lastLoginAt: DateTime.tryParse(json['last_login_at']?.toString() ?? ''),
    );
  }
}


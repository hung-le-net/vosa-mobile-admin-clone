import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:crypto/crypto.dart';
import 'package:dio/dio.dart';
import 'package:dio/io.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../config/app_env.dart';
import '../settings/app_settings_provider.dart';
import '../storage/prefs_service.dart';
import '../storage/secure_storage_service.dart';
import 'api_envelope.dart';

/// Enforces Read-Only Policy client-side for `/dashboard/*` and `/reports/*`.
class ReadOnlyGuardInterceptor extends Interceptor {
  const ReadOnlyGuardInterceptor();

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    final path = options.path.toLowerCase();
    final isProtectedPrefix =
        path.startsWith('/dashboard') ||
        path.startsWith('dashboard') ||
        path.startsWith('/reports') ||
        path.startsWith('reports');
    if (isProtectedPrefix && options.method.toUpperCase() != 'GET') {
      handler.reject(
        DioException(
          requestOptions: options,
          response: Response(
            requestOptions: options,
            statusCode: 403,
            data: {
              'success': false,
              'code': 'FORBIDDEN',
              'message':
                  'Phân hệ Giám sát & Báo cáo chỉ cho phép đọc (Read-Only).',
            },
          ),
          type: DioExceptionType.badResponse,
        ),
      );
      return;
    }
    handler.next(options);
  }
}

typedef RefreshTokenCallback = Future<String?> Function();
typedef ForceLogoutCallback = Future<void> Function();

/// Injects `Accept`, `X-IDENTIFIER` (legacy), `Authorization: Bearer <token>`,
/// and handles 401 responses with single-flight token refresh & retry queue.
class HandshakeAndAuthInterceptor extends Interceptor {
  HandshakeAndAuthInterceptor({
    required this._storage,
    required this._dio,
    this._readCustomBaseUrl,
    this._onRefreshToken,
    this._onForceLogout,
  });

  final SecureStorageService _storage;
  final Dio _dio;
  final Future<String?> Function()? _readCustomBaseUrl;
  RefreshTokenCallback? _onRefreshToken;
  ForceLogoutCallback? _onForceLogout;

  Completer<String?>? _refreshCompleter;

  void attachCallbacks({
    RefreshTokenCallback? onRefreshToken,
    ForceLogoutCallback? onForceLogout,
  }) {
    _onRefreshToken = onRefreshToken;
    _onForceLogout = onForceLogout;
  }

  @override
  Future<void> onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    if (_readCustomBaseUrl != null && options.baseUrl == AppEnv.baseUrl) {
      final savedUrl = await _readCustomBaseUrl();
      if (savedUrl != null && savedUrl.trim().isNotEmpty) {
        final normalized = AppSettingsState.normalizeBaseUrl(savedUrl);
        options.baseUrl = normalized;
        _dio.options.baseUrl = normalized;
      }
    }

    options.headers.putIfAbsent('Accept', () => 'application/json');

    if (!options.headers.containsKey('X-IDENTIFIER')) {
      final identifier = await _storage.getOrCreateDeviceIdentifier();
      options.headers['X-IDENTIFIER'] = identifier;
    }

    if (options.extra['skipAuth'] != true &&
        !options.headers.containsKey('Authorization')) {
      final token = await _storage.readAccessToken();
      if (token != null && token.isNotEmpty) {
        options.headers['Authorization'] = 'Bearer $token';
      }
    }

    handler.next(options);
  }

  @override
  Future<void> onError(
    DioException err,
    ErrorInterceptorHandler handler,
  ) async {
    final status = err.response?.statusCode;
    final options = err.requestOptions;

    if (status == 401 &&
        options.extra['skipAuthRefresh'] != true &&
        options.extra['retriedAfterRefresh'] != true &&
        _onRefreshToken != null) {
      try {
        final newToken = await _singleFlightRefresh();
        if (newToken != null && newToken.isNotEmpty) {
          final retryOptions = options.copyWith(
            headers: {
              ...options.headers,
              'Authorization': 'Bearer $newToken',
            },
            extra: {
              ...options.extra,
              'retriedAfterRefresh': true,
            },
          );
          final response = await _dio.fetch<dynamic>(retryOptions);
          handler.resolve(response);
          return;
        }
      } catch (_) {
        // Fall through to force logout
      }

      if (_onForceLogout != null) {
        await _onForceLogout!();
      }
    }

    handler.next(err);
  }

  Future<String?> _singleFlightRefresh() async {
    if (_refreshCompleter != null) {
      return _refreshCompleter!.future;
    }
    final completer = Completer<String?>();
    _refreshCompleter = completer;
    try {
      final newToken = await _onRefreshToken?.call();
      completer.complete(newToken);
      return newToken;
    } catch (e) {
      completer.completeError(e);
      return null;
    } finally {
      _refreshCompleter = null;
    }
  }
}

/// Maps DioException into user-friendly Vietnamese ApiException.
ApiException mapDioError(Object error) {
  if (error is ApiException) return error;
  if (error is DioException) {
    if (error.error is ApiException) {
      return error.error as ApiException;
    }
    if (error.type == DioExceptionType.connectionTimeout ||
        error.type == DioExceptionType.sendTimeout ||
        error.type == DioExceptionType.receiveTimeout ||
        error.type == DioExceptionType.connectionError) {
      return const ApiException(
        message: 'Không thể kết nối tới máy chủ. Vui lòng kiểm tra mạng.',
        type: ApiErrorType.network,
      );
    }

    final status = error.response?.statusCode;
    final data = error.response?.data;
    String serverMsg = '';
    final fieldErrors = <String, String>{};

    if (data is Map<String, dynamic>) {
      if (data['message'] is String) {
        serverMsg = data['message'] as String;
      } else if (data['data'] is Map) {
        final inner = data['data'] as Map;
        if (inner['message'] is String) {
          serverMsg = inner['message'] as String;
        } else if (inner['errors'] is Map) {
          final errMap = inner['errors'] as Map;
          final fields = errMap['fields'];
          if (fields is Map) {
            for (final value in fields.values) {
              if (value is List && value.isNotEmpty) {
                serverMsg = value.first.toString();
                break;
              }
            }
          }
          if (serverMsg.isEmpty && errMap['message'] is String) {
            serverMsg = errMap['message'] as String;
          }
        } else if (inner['errors'] is List &&
            (inner['errors'] as List).isNotEmpty) {
          final firstErr = (inner['errors'] as List).first;
          if (firstErr is Map && firstErr['message'] is String) {
            serverMsg = firstErr['message'] as String;
          }
        }
      } else if (data['error'] is String) {
        serverMsg = data['error'] as String;
      }

      final errorsMap = data['errors'];
      if (errorsMap is Map) {
        errorsMap.forEach((key, value) {
          if (value is List && value.isNotEmpty) {
            fieldErrors[key.toString()] = value.first.toString();
          } else if (value != null) {
            fieldErrors[key.toString()] = value.toString();
          }
        });
      }
    }

    if ((status ?? 0) >= 500 && _looksLikeDebugTrace(serverMsg)) {
      serverMsg = '';
    }

    return switch (status) {
      401 => ApiException(
          message: serverMsg.isNotEmpty
              ? serverMsg
              : 'Phiên đăng nhập đã hết hạn hoặc thông tin không đúng.',
          type: ApiErrorType.unauthorized,
          statusCode: 401,
        ),
      403 || 405 => ApiException(
          message: serverMsg.isNotEmpty
              ? serverMsg
              : 'Bạn không có quyền thực hiện thao tác này.',
          type: ApiErrorType.forbidden,
          statusCode: status,
        ),
      404 => ApiException(
          message: serverMsg.isNotEmpty
              ? serverMsg
              : 'Không tìm thấy dữ liệu yêu cầu.',
          type: ApiErrorType.notFound,
          statusCode: 404,
        ),
      409 => ApiException(
          message: serverMsg.isNotEmpty
              ? serverMsg
              : 'Tên tài khoản đã tồn tại trên hệ thống.',
          type: ApiErrorType.conflict,
          statusCode: 409,
        ),
      422 => ApiException(
          message: fieldErrors.values.isNotEmpty
              ? fieldErrors.values.first
              : (serverMsg.isNotEmpty ? serverMsg : 'Dữ liệu nhập không hợp lệ.'),
          type: ApiErrorType.validation,
          statusCode: 422,
          fieldErrors: fieldErrors,
        ),
      429 => ApiException(
          message: serverMsg.isNotEmpty
              ? serverMsg
              : 'Thử lại quá nhiều lần. Tài khoản tạm khóa 15 phút.',
          type: ApiErrorType.rateLimited,
          statusCode: 429,
        ),
      _ => ApiException(
          message: serverMsg.isNotEmpty
              ? serverMsg
              : 'Lỗi máy chủ (${status ?? 'không xác định'}).',
          type: ApiErrorType.server,
          statusCode: status,
        ),
    };
  }
  return const ApiException(
    message: 'Đã xảy ra lỗi không mong muốn.',
    type: ApiErrorType.unknown,
  );
}

bool _looksLikeDebugTrace(String msg) {
  final m = msg.trimLeft();
  return m.startsWith('update:') ||
      m.startsWith('SQLSTATE') ||
      m.startsWith('Call to ') ||
      m.startsWith('Undefined ');
}

void configureSslPinning(Dio dio, List<String> sha256Pins) {
  if (kIsWeb || sha256Pins.isEmpty) return;
  dio.httpClientAdapter = IOHttpClientAdapter(
    createHttpClient: () {
      final client = HttpClient();
      client.badCertificateCallback =
          (X509Certificate cert, String host, int port) {
            final digest = sha256
                .convert(cert.der)
                .bytes
                .map((b) => b.toRadixString(16).padLeft(2, '0'))
                .join();
            return sha256Pins.contains(digest.toLowerCase());
          };
      return client;
    },
  );
}

class DioBundle {
  DioBundle({
    required this.dio,
    required this.authInterceptor,
  });

  final Dio dio;
  final HandshakeAndAuthInterceptor authInterceptor;
}

final dioBundleProvider = Provider<DioBundle>((ref) {
  final storage = ref.watch(secureStorageProvider);
  final prefs = ref.watch(prefsServiceProvider);
  final initialBaseUrl = ref.read(appSettingsProvider).effectiveBaseUrl;
  final dio = Dio(
    BaseOptions(
      baseUrl: initialBaseUrl,
      connectTimeout: const Duration(seconds: 15),
      receiveTimeout: const Duration(seconds: 25),
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
    ),
  );

  ref.listen<String>(
    appSettingsProvider.select((s) => s.effectiveBaseUrl),
    (_, nextUrl) {
      dio.options.baseUrl = nextUrl;
    },
  );

  configureSslPinning(dio, AppEnv.certSha256Pins);

  final authInterceptor = HandshakeAndAuthInterceptor(
    storage: storage,
    dio: dio,
    readCustomBaseUrl: prefs.readCustomBaseUrl,
  );

  dio.interceptors.addAll([
    const ReadOnlyGuardInterceptor(),
    authInterceptor,
  ]);

  return DioBundle(dio: dio, authInterceptor: authInterceptor);
});

final dioProvider = Provider<Dio>((ref) => ref.watch(dioBundleProvider).dio);

String md5Hex(String raw) => md5.convert(utf8.encode(raw)).toString();


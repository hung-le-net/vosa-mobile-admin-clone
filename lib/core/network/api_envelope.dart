enum ApiErrorType {
  unauthorized,
  forbidden,
  notFound,
  conflict,
  validation,
  rateLimited,
  network,
  server,
  unknown,
}

class ApiException implements Exception {
  const ApiException({
    required this.message,
    required this.type,
    this.statusCode,
    this.code,
    this.fieldErrors = const {},
  });

  final String message;
  final ApiErrorType type;
  final int? statusCode;
  final String? code;
  final Map<String, String> fieldErrors;

  @override
  String toString() => 'ApiException($type, $statusCode): $message';
}

class PageMeta {
  const PageMeta({
    this.page = 1,
    this.limit = 20,
    this.totalItems = 0,
    this.totalPages = 1,
  });

  final int page;
  final int limit;
  final int totalItems;
  final int totalPages;

  bool get hasMore => page < totalPages;

  factory PageMeta.fromSpec(Map<String, dynamic>? json) {
    if (json == null) return const PageMeta();
    return PageMeta(
      page: _asInt(json['page'], 1),
      limit: _asInt(json['limit'], 20),
      totalItems: _asInt(json['totalItems'], 0),
      totalPages: _asInt(json['totalPages'], 1),
    );
  }

  factory PageMeta.fromLegacy(
    Map<String, dynamic>? json, {
    int currentPage = 1,
    int limit = 20,
  }) {
    if (json == null) return PageMeta(page: currentPage, limit: limit);
    return PageMeta(
      page: _asInt(json['page'], currentPage),
      limit: _asInt(json['per_page'], limit),
      totalItems: _asInt(json['total'], 0),
      totalPages: _asInt(json['total_pages'], 1),
    );
  }

  static int _asInt(dynamic v, int fallback) {
    if (v is int) return v;
    if (v is num) return v.toInt();
    return int.tryParse(v?.toString() ?? '') ?? fallback;
  }
}

class ApiResult<T> {
  const ApiResult({
    required this.data,
    this.meta,
    this.message = 'Thành công',
  });

  final T data;
  final PageMeta? meta;
  final String message;
}

class ApiEnvelopeParser {
  ApiEnvelopeParser._();

  /// Parses both SPEC envelope (`{success, code, message, data, meta}`)
  /// and Legacy Laravel envelope (`{version, result, data: {message, pagination}}`).
  static ApiResult<T> parse<T>(
    dynamic raw,
    T Function(dynamic payload) mapper, {
    int currentPage = 1,
    int limit = 20,
  }) {
    if (raw is! Map<String, dynamic>) {
      throw const ApiException(
        message: 'Phản hồi từ máy chủ không đúng định dạng JSON.',
        type: ApiErrorType.server,
      );
    }

    // SPEC envelope
    if (raw.containsKey('success')) {
      final success = raw['success'] == true;
      final msg = raw['message']?.toString() ?? '';
      if (!success) {
        throw ApiException(
          message: msg.isNotEmpty ? msg : 'Yêu cầu thất bại.',
          type: _mapCodeToType(raw['code']?.toString()),
          code: raw['code']?.toString(),
        );
      }
      final metaJson = raw['meta'] is Map<String, dynamic>
          ? raw['meta'] as Map<String, dynamic>
          : null;
      return ApiResult<T>(
        data: mapper(raw['data']),
        meta: metaJson != null ? PageMeta.fromSpec(metaJson) : null,
        message: msg.isNotEmpty ? msg : 'Thành công',
      );
    }

    // Legacy Laravel envelope
    if (raw.containsKey('result')) {
      final ok = raw['result'] == true || raw['result'] == 1;
      final dataWrap = raw['data'];
      if (!ok) {
        final errMsg = _extractLegacyErrorMessage(dataWrap);
        throw ApiException(
          message: errMsg,
          type: ApiErrorType.server,
          code: raw['error_code']?.toString(),
        );
      }
      if (dataWrap is Map<String, dynamic>) {
        final payload = dataWrap.containsKey('message')
            ? dataWrap['message']
            : dataWrap;
        final pagJson = dataWrap['pagination'] is Map<String, dynamic>
            ? dataWrap['pagination'] as Map<String, dynamic>
            : null;
        return ApiResult<T>(
          data: mapper(payload),
          meta: pagJson != null
              ? PageMeta.fromLegacy(
                  pagJson,
                  currentPage: currentPage,
                  limit: limit,
                )
              : null,
        );
      }
      return ApiResult<T>(data: mapper(dataWrap));
    }

    // Fallback direct JSON
    return ApiResult<T>(data: mapper(raw));
  }

  static String _extractLegacyErrorMessage(dynamic dataWrap) {
    if (dataWrap is Map<String, dynamic>) {
      final msg = dataWrap['message'];
      if (msg is String && msg.isNotEmpty) return msg;
      if (msg is Map && msg['message'] != null) {
        return msg['message'].toString();
      }
    }
    return 'Có lỗi xảy ra khi xử lý dữ liệu.';
  }

  static ApiErrorType _mapCodeToType(String? code) {
    return switch (code?.toUpperCase()) {
      'UNAUTHORIZED' || 'ERR_INVALID_CREDENTIALS' || '4005' =>
        ApiErrorType.unauthorized,
      'FORBIDDEN' => ApiErrorType.forbidden,
      'CONFLICT' || 'USERNAME_EXISTS' => ApiErrorType.conflict,
      'VALIDATION_ERROR' => ApiErrorType.validation,
      'TOO_MANY_REQUESTS' => ApiErrorType.rateLimited,
      _ => ApiErrorType.server,
    };
  }
}


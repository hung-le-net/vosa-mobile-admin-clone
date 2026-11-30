import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/config/app_env.dart';
import '../../../core/network/api_envelope.dart';
import '../../../core/network/dio_client.dart';
import '../domain/user_models.dart';

abstract class UsersDataSource {
  Future<PagedUsers> fetchUsers({
    required int page,
    int limit = AppEnv.defaultPageSize,
    UserFilter filter = const UserFilter(),
  });

  Future<ManagedUser> fetchUserDetail(int id);

  Future<ManagedUser> createUser(CreateUserInput input);

  Future<ManagedUser> updateUser(int id, UpdateUserInput input);

  Future<void> resetUserPassword(int id, String newPassword);

  Future<ManagedUser> setUserStatus(int id, bool isActive);

  Future<void> deleteUser(int id);
}

class MockUsersDataSource implements UsersDataSource {
  final List<ManagedUser> _store = List.generate(28, (i) {
    final idx = i + 1;
    final roleSpecs = <(int, String, String)>[
      (1, 'admin', 'Admin Hệ thống'),
      (6, 'warehouse_manager', 'Quản lý kho'),
      (7, 'warehouse_staff', 'Nhân viên kho'),
      (4, 'weighing_staff', 'Nhân viên trạm cân'),
      (2, 'operator', 'Điều hành cảng'),
    ];
    final role = i == 0 ? roleSpecs[0] : roleSpecs[(i % 4) + 1];
    final firstNames = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Vũ'];
    final lastNames = ['Văn An', 'Thị Bình', 'Minh Cường', 'Hải Đăng', 'Thu Hà', 'Quốc Khánh'];
    return ManagedUser(
      id: idx,
      username: i == 0 ? 'admin' : 'vosa_user_$idx',
      firstName: i == 0 ? 'Nguyễn' : firstNames[i % firstNames.length],
      lastName: i == 0 ? 'Quản Trị' : lastNames[i % lastNames.length],
      email: i == 0 ? 'admin.qn@vosa.com.vn' : 'user$idx@vosa-qn.vn',
      senderEmail: 'noreply-qn@vosa.com.vn',
      phone: '091234${(1000 + idx).toString()}',
      address: 'Kho Cảng VOSA Quảng Ninh',
      roleId: role.$1,
      roleCode: role.$2,
      roleName: role.$3,
      isActive: idx % 7 != 0,
      createdAt: DateTime.now().subtract(Duration(days: idx * 3)),
      updatedAt: DateTime.now().subtract(Duration(hours: idx * 5)),
    );
  });

  int _nextId = 29;

  @override
  Future<PagedUsers> fetchUsers({
    required int page,
    int limit = AppEnv.defaultPageSize,
    UserFilter filter = const UserFilter(),
  }) async {
    await Future<void>.delayed(const Duration(milliseconds: 220));
    final kw = filter.keyword.trim().toLowerCase();
    final filtered = _store.where((u) {
      if (kw.isNotEmpty) {
        final match = u.fullName.toLowerCase().contains(kw) ||
            u.username.toLowerCase().contains(kw) ||
            (u.email?.toLowerCase().contains(kw) ?? false) ||
            (u.phone?.toLowerCase().contains(kw) ?? false);
        if (!match) return false;
      }
      if (filter.roleId != null && u.roleId != filter.roleId) return false;
      if (filter.roleCode != null &&
          filter.roleCode!.isNotEmpty &&
          u.roleCode != filter.roleCode) {
        return false;
      }
      if (filter.isActive != null && u.isActive != filter.isActive) {
        return false;
      }
      return true;
    }).toList();

    final totalItems = filtered.length;
    final totalPages = totalItems == 0 ? 1 : (totalItems / limit).ceil();
    final start = (page - 1) * limit;
    final end = (start + limit) > totalItems ? totalItems : (start + limit);
    final items = start >= totalItems ? <ManagedUser>[] : filtered.sublist(start, end);

    return PagedUsers(
      items: items,
      page: page,
      totalItems: totalItems,
      totalPages: totalPages,
    );
  }

  @override
  Future<ManagedUser> fetchUserDetail(int id) async {
    await Future<void>.delayed(const Duration(milliseconds: 120));
    return _store.firstWhere(
      (u) => u.id == id,
      orElse: () => throw const ApiException(
        message: 'Không tìm thấy tài khoản.',
        type: ApiErrorType.notFound,
        statusCode: 404,
      ),
    );
  }

  @override
  Future<ManagedUser> createUser(CreateUserInput input) async {
    await Future<void>.delayed(const Duration(milliseconds: 250));
    final exists = _store.any(
      (u) => u.username.toLowerCase() == input.username.trim().toLowerCase(),
    );
    if (exists) {
      throw const ApiException(
        message: 'Tên tài khoản đã tồn tại trên hệ thống',
        type: ApiErrorType.conflict,
        statusCode: 409,
      );
    }
    final created = ManagedUser(
      id: _nextId++,
      username: input.username.trim(),
      firstName: input.firstName.trim(),
      lastName: input.lastName.trim(),
      email: input.email?.trim().isEmpty == true ? null : input.email?.trim(),
      senderEmail: input.senderEmail?.trim().isEmpty == true
          ? null
          : input.senderEmail?.trim(),
      phone: input.phone?.trim().isEmpty == true ? null : input.phone?.trim(),
      address:
          input.address?.trim().isEmpty == true ? null : input.address?.trim(),
      roleId: input.roleId,
      roleCode: input.roleCode,
      roleName: _roleDisplayName(input.roleCode),
      isActive: true,
      createdAt: DateTime.now(),
      updatedAt: DateTime.now(),
    );
    _store.insert(0, created);
    return created;
  }

  @override
  Future<ManagedUser> updateUser(int id, UpdateUserInput input) async {
    await Future<void>.delayed(const Duration(milliseconds: 220));
    final idx = _store.indexWhere((u) => u.id == id);
    if (idx < 0) {
      throw const ApiException(
        message: 'Không tìm thấy tài khoản.',
        type: ApiErrorType.notFound,
        statusCode: 404,
      );
    }
    final updated = _store[idx].copyWith(
      firstName: input.firstName.trim(),
      lastName: input.lastName.trim(),
      email: input.email?.trim().isEmpty == true ? null : input.email?.trim(),
      senderEmail: input.senderEmail?.trim().isEmpty == true
          ? null
          : input.senderEmail?.trim(),
      phone: input.phone?.trim().isEmpty == true ? null : input.phone?.trim(),
      address:
          input.address?.trim().isEmpty == true ? null : input.address?.trim(),
      roleId: input.roleId,
      roleCode: input.roleCode,
      roleName: _roleDisplayName(input.roleCode),
      updatedAt: DateTime.now(),
    );
    _store[idx] = updated;
    return updated;
  }

  @override
  Future<void> resetUserPassword(int id, String newPassword) async {
    await Future<void>.delayed(const Duration(milliseconds: 200));
  }

  @override
  Future<ManagedUser> setUserStatus(int id, bool isActive) async {
    await Future<void>.delayed(const Duration(milliseconds: 180));
    final idx = _store.indexWhere((u) => u.id == id);
    if (idx < 0) {
      throw const ApiException(
        message: 'Không tìm thấy tài khoản.',
        type: ApiErrorType.notFound,
        statusCode: 404,
      );
    }
    final updated = _store[idx].copyWith(
      isActive: isActive,
      updatedAt: DateTime.now(),
    );
    _store[idx] = updated;
    return updated;
  }

  @override
  Future<void> deleteUser(int id) async {
    await Future<void>.delayed(const Duration(milliseconds: 200));
    _store.removeWhere((u) => u.id == id);
  }

  static String _roleDisplayName(String code) {
    return switch (code) {
      'admin' || 'system_admin' => 'Admin Hệ thống',
      'warehouse_manager' => 'Quản lý kho',
      'warehouse_staff' => 'Nhân viên kho',
      'weighing_staff' => 'Nhân viên trạm cân',
      'operator' => 'Điều hành cảng',
      'ceo' => 'Ban Giám đốc',
      'client' => 'Khách hàng',
      _ => code,
    };
  }
}

class LegacyUsersDataSource implements UsersDataSource {
  LegacyUsersDataSource(this._dio);

  final Dio _dio;

  @override
  Future<PagedUsers> fetchUsers({
    required int page,
    int limit = AppEnv.defaultPageSize,
    UserFilter filter = const UserFilter(),
  }) async {
    try {
      final kw = filter.keyword.trim();
      final body = <String, dynamic>{
        'pagination': {'page': page, 'per_page': limit},
        'withs': ['role'],
        if (filter.roleId != null) 'role_id': filter.roleId,
        if (kw.isNotEmpty) ...{
          if (kw.contains('@'))
            'email': kw
          else if (RegExp(r'^[0-9+\s]+$').hasMatch(kw))
            'phone': kw
          else
            'username': kw,
        },
      };

      final res = await _dio.post<dynamic>('/user/search', data: body);
      final parsed = ApiEnvelopeParser.parse<List<ManagedUser>>(
        res.data,
        (payload) {
          final list = payload is List ? payload : const [];
          return list
              .whereType<Map>()
              .map((m) => _mapLegacyUser(Map<String, dynamic>.from(m)))
              .toList();
        },
        currentPage: page,
        limit: limit,
      );

      final items = filter.isActive == null
          ? parsed.data
          : parsed.data.where((u) => u.isActive == filter.isActive).toList();

      return PagedUsers(
        items: items,
        page: parsed.meta?.page ?? page,
        totalItems: parsed.meta?.totalItems ?? items.length,
        totalPages: parsed.meta?.totalPages ?? 1,
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<ManagedUser> fetchUserDetail(int id) async {
    try {
      final res = await _dio.get<dynamic>('/user/$id');
      final parsed = ApiEnvelopeParser.parse<ManagedUser>(
        res.data,
        (payload) => _mapLegacyUser(Map<String, dynamic>.from(payload as Map)),
      );
      return parsed.data;
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<ManagedUser> createUser(CreateUserInput input) async {
    try {
      final res = await _dio.post<dynamic>(
        '/user',
        data: {
          'username': input.username.trim(),
          'password': input.password,
          'fname': input.firstName.trim(),
          'lname': input.lastName.trim(),
          'role_id': input.roleId,
          if (input.email != null && input.email!.trim().isNotEmpty)
            'email': input.email!.trim(),
          if (input.senderEmail != null && input.senderEmail!.trim().isNotEmpty)
            'email_to_send': input.senderEmail!.trim(),
          if (input.phone != null && input.phone!.trim().isNotEmpty)
            'phone': input.phone!.trim(),
          if (input.address != null && input.address!.trim().isNotEmpty)
            'address': input.address!.trim(),
        },
      );
      final parsed = ApiEnvelopeParser.parse<ManagedUser>(
        res.data,
        (payload) => _mapLegacyUser(Map<String, dynamic>.from(payload as Map)),
      );
      return parsed.data;
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<ManagedUser> updateUser(int id, UpdateUserInput input) async {
    try {
      final res = await _dio.put<dynamic>(
        '/user/$id',
        data: {
          'fname': input.firstName.trim(),
          'lname': input.lastName.trim(),
          'role_id': input.roleId,
          if (input.email != null) 'email': input.email!.trim(),
          if (input.senderEmail != null)
            'email_to_send': input.senderEmail!.trim(),
          if (input.phone != null) 'phone': input.phone!.trim(),
          if (input.address != null) 'address': input.address!.trim(),
        },
      );
      final parsed = ApiEnvelopeParser.parse<ManagedUser>(
        res.data,
        (payload) => _mapLegacyUser(Map<String, dynamic>.from(payload as Map)),
      );
      return parsed.data;
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<void> resetUserPassword(int id, String newPassword) async {
    try {
      await _dio.post<dynamic>(
        '/user/$id/changePassword',
        data: {'old_password': '', 'new_password': newPassword},
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<ManagedUser> setUserStatus(int id, bool isActive) async {
    try {
      final res = await _dio.put<dynamic>(
        '/user/$id',
        data: {'enable': isActive ? 1 : 0},
      );
      final parsed = ApiEnvelopeParser.parse<ManagedUser>(
        res.data,
        (payload) => _mapLegacyUser(Map<String, dynamic>.from(payload as Map)),
      );
      return parsed.data;
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<void> deleteUser(int id) async {
    try {
      await _dio.delete<dynamic>('/user/$id');
    } catch (e) {
      throw mapDioError(e);
    }
  }

  static ManagedUser _mapLegacyUser(Map<String, dynamic> json) {
    final roleList = json['role'] is List
        ? json['role'] as List
        : (json['roles'] is List ? json['roles'] as List : const []);
    String roleCode = '';
    int? roleId = (json['role_id'] as num?)?.toInt();
    if (roleList.isNotEmpty && roleList.first is Map) {
      final r = roleList.first as Map;
      roleCode = r['name']?.toString() ?? '';
      roleId ??= (r['id'] as num?)?.toInt();
    } else if (json['role'] is Map) {
      final r = json['role'] as Map;
      roleCode = r['name']?.toString() ?? '';
      roleId ??= (r['id'] as num?)?.toInt();
    }

    final enableRaw = json['enable'];
    final isActive = enableRaw == null ||
        enableRaw == true ||
        enableRaw == 1 ||
        enableRaw.toString() == '1';

    return ManagedUser(
      id: (json['id'] as num?)?.toInt() ?? 0,
      username: json['username']?.toString() ?? '',
      firstName: json['fname']?.toString() ?? '',
      lastName: json['lname']?.toString() ?? '',
      email: json['email']?.toString(),
      senderEmail: json['email_to_send']?.toString(),
      phone: json['phone']?.toString(),
      address: json['address']?.toString(),
      roleId: roleId,
      roleCode: roleCode,
      roleName: MockUsersDataSource._roleDisplayName(roleCode),
      isActive: isActive,
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
      updatedAt: DateTime.tryParse(json['updated_at']?.toString() ?? ''),
    );
  }
}

class SpecUsersDataSource implements UsersDataSource {
  SpecUsersDataSource(this._dio);

  final Dio _dio;

  @override
  Future<PagedUsers> fetchUsers({
    required int page,
    int limit = AppEnv.defaultPageSize,
    UserFilter filter = const UserFilter(),
  }) async {
    try {
      final res = await _dio.get<dynamic>(
        '/users',
        queryParameters: {
          'page': page,
          'limit': limit,
          if (filter.keyword.trim().isNotEmpty) 'q': filter.keyword.trim(),
          if (filter.roleCode != null && filter.roleCode!.isNotEmpty)
            'role': filter.roleCode,
          if (filter.isActive != null)
            'status': filter.isActive! ? 'ACTIVE' : 'LOCKED',
        },
      );
      final parsed = ApiEnvelopeParser.parse<List<ManagedUser>>(
        res.data,
        (payload) => (payload as List)
            .whereType<Map>()
            .map((m) => _mapSpecUser(Map<String, dynamic>.from(m)))
            .toList(),
        currentPage: page,
        limit: limit,
      );
      return PagedUsers(
        items: parsed.data,
        page: parsed.meta?.page ?? page,
        totalItems: parsed.meta?.totalItems ?? parsed.data.length,
        totalPages: parsed.meta?.totalPages ?? 1,
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<ManagedUser> fetchUserDetail(int id) async {
    try {
      final res = await _dio.get<dynamic>('/users/$id');
      return ApiEnvelopeParser.parse<ManagedUser>(
        res.data,
        (payload) => _mapSpecUser(Map<String, dynamic>.from(payload as Map)),
      ).data;
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<ManagedUser> createUser(CreateUserInput input) async {
    try {
      final res = await _dio.post<dynamic>(
        '/users',
        data: {
          'first_name': input.firstName.trim(),
          'last_name': input.lastName.trim(),
          'username': input.username.trim(),
          'password': input.password,
          'role_id': input.roleId,
          'role_code': input.roleCode,
          'email': input.email?.trim(),
          'sender_email': input.senderEmail?.trim(),
          'phone': input.phone?.trim(),
          'address': input.address?.trim(),
        },
      );
      return ApiEnvelopeParser.parse<ManagedUser>(
        res.data,
        (payload) => _mapSpecUser(Map<String, dynamic>.from(payload as Map)),
      ).data;
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<ManagedUser> updateUser(int id, UpdateUserInput input) async {
    try {
      final res = await _dio.put<dynamic>(
        '/users/$id',
        data: {
          'first_name': input.firstName.trim(),
          'last_name': input.lastName.trim(),
          'role_id': input.roleId,
          'role_code': input.roleCode,
          'email': input.email?.trim(),
          'sender_email': input.senderEmail?.trim(),
          'phone': input.phone?.trim(),
          'address': input.address?.trim(),
        },
      );
      return ApiEnvelopeParser.parse<ManagedUser>(
        res.data,
        (payload) => _mapSpecUser(Map<String, dynamic>.from(payload as Map)),
      ).data;
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<void> resetUserPassword(int id, String newPassword) async {
    try {
      await _dio.patch<dynamic>(
        '/users/$id/password',
        data: {'new_password': newPassword},
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<ManagedUser> setUserStatus(int id, bool isActive) async {
    try {
      final res = await _dio.patch<dynamic>(
        '/users/$id/status',
        data: {'status': isActive ? 'ACTIVE' : 'LOCKED'},
      );
      return ApiEnvelopeParser.parse<ManagedUser>(
        res.data,
        (payload) => _mapSpecUser(Map<String, dynamic>.from(payload as Map)),
      ).data;
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<void> deleteUser(int id) async {
    try {
      await _dio.delete<dynamic>('/users/$id');
    } catch (e) {
      throw mapDioError(e);
    }
  }

  static ManagedUser _mapSpecUser(Map<String, dynamic> json) {
    final roleCode = json['role_code']?.toString() ?? '';
    return ManagedUser(
      id: (json['id'] as num?)?.toInt() ?? 0,
      username: json['username']?.toString() ?? '',
      firstName: json['first_name']?.toString() ?? '',
      lastName: json['last_name']?.toString() ?? '',
      email: json['email']?.toString(),
      senderEmail: json['sender_email']?.toString(),
      phone: json['phone']?.toString(),
      address: json['address']?.toString(),
      roleId: (json['role_id'] as num?)?.toInt(),
      roleCode: roleCode,
      roleName: json['role_name']?.toString() ??
          MockUsersDataSource._roleDisplayName(roleCode),
      isActive: (json['status']?.toString().toUpperCase() ?? 'ACTIVE') ==
          'ACTIVE',
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
      updatedAt: DateTime.tryParse(json['updated_at']?.toString() ?? ''),
    );
  }
}

final usersDataSourceProvider = Provider<UsersDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  return switch (AppEnv.apiMode) {
    ApiMode.mock => MockUsersDataSource(),
    ApiMode.legacy => LegacyUsersDataSource(dio),
    ApiMode.spec => SpecUsersDataSource(dio),
  };
});


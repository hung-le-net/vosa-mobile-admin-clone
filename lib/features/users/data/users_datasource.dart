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

  Future<ManagedUser> setUserStatus(
    int id,
    bool isActive, {
    ManagedUser? currentUser,
  });

  Future<void> deleteUser(int id);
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
  Future<ManagedUser> setUserStatus(
    int id,
    bool isActive, {
    ManagedUser? currentUser,
  }) async {
    final enableVal = isActive ? 1 : 0;
    try {
      final res = await _dio.put<dynamic>(
        '/user/$id',
        data: {'enable': enableVal},
      );
      final parsed = ApiEnvelopeParser.parse<ManagedUser>(
        res.data,
        (payload) => _mapLegacyUser(Map<String, dynamic>.from(payload as Map)),
      );
      if (parsed.data.isActive == isActive) {
        return parsed.data;
      }
      if (currentUser != null) {
        return await _fallbackUpdateStatus(id, isActive, currentUser);
      }
      throw const ApiException(
        message: 'Không thể cập nhật trạng thái tài khoản trên máy chủ.',
        type: ApiErrorType.server,
      );
    } on ApiException catch (e) {
      if (currentUser != null &&
          (e.type == ApiErrorType.validation ||
              e.type == ApiErrorType.server)) {
        return await _fallbackUpdateStatus(id, isActive, currentUser);
      }
      rethrow;
    } catch (e) {
      final mapped = mapDioError(e);
      if (currentUser != null &&
          (mapped.type == ApiErrorType.validation ||
              mapped.type == ApiErrorType.server)) {
        return await _fallbackUpdateStatus(id, isActive, currentUser);
      }
      throw mapped;
    }
  }

  Future<ManagedUser> _fallbackUpdateStatus(
    int id,
    bool isActive,
    ManagedUser currentUser,
  ) async {
    try {
      final res = await _dio.put<dynamic>(
        '/user/$id',
        data: {
          'enable': isActive ? 1 : 0,
          'fname': currentUser.firstName.trim(),
          'lname': currentUser.lastName.trim(),
          if (currentUser.roleId != null) 'role_id': currentUser.roleId,
          if (currentUser.email != null && currentUser.email!.trim().isNotEmpty)
            'email': currentUser.email!.trim(),
        },
      );
      final parsed = ApiEnvelopeParser.parse<ManagedUser>(
        res.data,
        (payload) => _mapLegacyUser(Map<String, dynamic>.from(payload as Map)),
      );
      if (parsed.data.isActive != isActive) {
        throw const ApiException(
          message: 'Không thể thay đổi trạng thái tài khoản trên máy chủ.',
          type: ApiErrorType.server,
        );
      }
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
      roleName: _roleDisplayName(roleCode),
      isActive: isActive,
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
      updatedAt: DateTime.tryParse(json['updated_at']?.toString() ?? ''),
    );
  }

  static String _roleDisplayName(String code) {
    return switch (code.toLowerCase()) {
      'admin' || 'system_admin' || 'super_admin' => 'Admin Hệ thống',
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

final usersDataSourceProvider = Provider<UsersDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  return LegacyUsersDataSource(dio);
});


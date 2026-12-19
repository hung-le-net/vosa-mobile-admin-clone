import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_envelope.dart';
import '../../../core/network/dio_client.dart';
import '../domain/role_models.dart';

abstract class RolesDataSource {
  Future<List<RoleInfo>> fetchRolesMatrix();
}

class LegacyRolesDataSource implements RolesDataSource {
  LegacyRolesDataSource(this._dio);

  final Dio _dio;

  @override
  Future<List<RoleInfo>> fetchRolesMatrix() async {
    try {
      final res = await _dio.post<dynamic>(
        '/role/search',
        data: {
          'pagination': {'page': 1, 'per_page': 50},
        },
      );
      final parsed = ApiEnvelopeParser.parse<List<RoleInfo>>(res.data, (payload) {
        final list = payload is List ? payload : const [];
        return list.whereType<Map>().map((raw) {
          final json = Map<String, dynamic>.from(raw);
          final code = json['name']?.toString() ?? '';
          final permsRaw =
              json['permissions'] is List ? json['permissions'] as List : const [];
          final perms = permsRaw.whereType<Map>().map((p) {
            final pName = p['name']?.toString() ?? '';
            return PermissionItem(
              id: (p['id'] as num?)?.toInt() ?? 0,
              code: pName,
              group: pName.contains('.') ? pName.split('.').first : 'Chung',
              label: pName,
            );
          }).toList();
          return RoleInfo(
            id: (json['id'] as num?)?.toInt() ?? 0,
            code: code,
            name: _roleLabel(code),
            description: json['description']?.toString() ?? '',
            permissions: perms,
          );
        }).toList();
      });
      return parsed.data;
    } catch (e) {
      throw mapDioError(e);
    }
  }

  static String _roleLabel(String code) {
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

final rolesDataSourceProvider = Provider<RolesDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  return LegacyRolesDataSource(dio);
});

final rolesMatrixProvider = FutureProvider<List<RoleInfo>>((ref) {
  return ref.watch(rolesDataSourceProvider).fetchRolesMatrix();
});


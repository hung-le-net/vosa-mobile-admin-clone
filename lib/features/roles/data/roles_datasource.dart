import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/config/app_env.dart';
import '../../../core/network/api_envelope.dart';
import '../../../core/network/dio_client.dart';
import '../domain/role_models.dart';

abstract class RolesDataSource {
  Future<List<RoleInfo>> fetchRolesMatrix();
}

class MockRolesDataSource implements RolesDataSource {
  static const List<PermissionItem> _allPerms = [
    PermissionItem(id: 1, code: 'user:read', group: 'Hệ thống & Người dùng', label: 'Xem danh sách người dùng'),
    PermissionItem(id: 2, code: 'user:create', group: 'Hệ thống & Người dùng', label: 'Tạo mới tài khoản'),
    PermissionItem(id: 3, code: 'user:update', group: 'Hệ thống & Người dùng', label: 'Cập nhật tài khoản & phân quyền'),
    PermissionItem(id: 4, code: 'user:delete', group: 'Hệ thống & Người dùng', label: 'Khóa / Xóa tài khoản'),
    PermissionItem(id: 5, code: 'plan:read', group: 'Khai thác kho cảng', label: 'Xem kế hoạch giao nhận'),
    PermissionItem(id: 6, code: 'plan:write', group: 'Khai thác kho cảng', label: 'Tạo / Sửa / Chốt kế hoạch'),
    PermissionItem(id: 7, code: 'weighing_slip:read', group: 'Trạm cân & Phiếu cân', label: 'Tra cứu phiếu cân'),
    PermissionItem(id: 8, code: 'weighing_slip:write', group: 'Trạm cân & Phiếu cân', label: 'Cân xe / Tách phiếu cân'),
    PermissionItem(id: 9, code: 'report:read', group: 'Báo cáo & Tồn kho', label: 'Xem báo cáo tồn kho & sản lượng'),
  ];

  @override
  Future<List<RoleInfo>> fetchRolesMatrix() async {
    await Future<void>.delayed(const Duration(milliseconds: 180));
    return [
      const RoleInfo(
        id: 1,
        code: 'admin',
        name: 'Admin Hệ thống',
        description: 'Toàn quyền quản trị định danh, phân quyền và giám sát vận hành.',
        permissions: _allPerms,
      ),
      RoleInfo(
        id: 6,
        code: 'warehouse_manager',
        name: 'Quản lý kho',
        description: 'Điều phối kế hoạch nhập/xuất kho, duyệt tách phiếu và xem báo cáo.',
        permissions: _allPerms.where((p) => !p.code.startsWith('user:')).toList(),
      ),
      RoleInfo(
        id: 7,
        code: 'warehouse_staff',
        name: 'Nhân viên kho',
        description: 'Thực hiện kiểm đếm, nhập xuất hàng tại kho và xem phiếu cân.',
        permissions: _allPerms
            .where((p) => p.code == 'plan:read' || p.code == 'weighing_slip:read')
            .toList(),
      ),
      RoleInfo(
        id: 4,
        code: 'weighing_staff',
        name: 'Nhân viên trạm cân',
        description: 'Ghi nhận trọng lượng xe qua cân và lập phiếu cân.',
        permissions: _allPerms
            .where((p) => p.code.startsWith('weighing_slip:') || p.code == 'plan:read')
            .toList(),
      ),
      RoleInfo(
        id: 2,
        code: 'operator',
        name: 'Điều hành cảng',
        description: 'Theo dõi kế hoạch tàu/sà lan và báo cáo giao nhận.',
        permissions: _allPerms
            .where((p) => p.code == 'plan:read' || p.code == 'report:read')
            .toList(),
      ),
      RoleInfo(
        id: 3,
        code: 'ceo',
        name: 'Ban Giám đốc',
        description: 'Giám sát tổng quan sản lượng, tồn kho và cảnh báo vận hành.',
        permissions: _allPerms.where((p) => p.code.endsWith(':read')).toList(),
      ),
    ];
  }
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

class SpecRolesDataSource implements RolesDataSource {
  SpecRolesDataSource(this._dio);

  final Dio _dio;

  @override
  Future<List<RoleInfo>> fetchRolesMatrix() async {
    try {
      final res = await _dio.get<dynamic>('/roles');
      return ApiEnvelopeParser.parse<List<RoleInfo>>(res.data, (payload) {
        final list = payload is List ? payload : const [];
        return list.whereType<Map>().map((raw) {
          final json = Map<String, dynamic>.from(raw);
          final permsRaw =
              json['permissions'] is List ? json['permissions'] as List : const [];
          final perms = permsRaw.map((p) {
            if (p is Map) {
              final code = p['code']?.toString() ?? '';
              return PermissionItem(
                id: (p['id'] as num?)?.toInt() ?? 0,
                code: code,
                group: p['group']?.toString() ?? 'Chung',
                label: p['label']?.toString() ?? code,
              );
            }
            return PermissionItem(
              id: 0,
              code: p.toString(),
              group: 'Chung',
              label: p.toString(),
            );
          }).toList();
          return RoleInfo(
            id: (json['id'] as num?)?.toInt() ?? 0,
            code: json['code']?.toString() ?? '',
            name: json['name']?.toString() ?? '',
            description: json['description']?.toString() ?? '',
            permissions: perms,
          );
        }).toList();
      }).data;
    } catch (e) {
      throw mapDioError(e);
    }
  }
}

final rolesDataSourceProvider = Provider<RolesDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  return switch (AppEnv.apiMode) {
    ApiMode.mock => MockRolesDataSource(),
    ApiMode.legacy => LegacyRolesDataSource(dio),
    ApiMode.spec => SpecRolesDataSource(dio),
  };
});

final rolesMatrixProvider = FutureProvider<List<RoleInfo>>((ref) {
  return ref.watch(rolesDataSourceProvider).fetchRolesMatrix();
});


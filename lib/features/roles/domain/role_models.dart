import 'package:freezed_annotation/freezed_annotation.dart';

part 'role_models.freezed.dart';

@freezed
abstract class PermissionItem with _$PermissionItem {
  const factory PermissionItem({
    required int id,
    required String code,
    required String group,
    required String label,
  }) = _PermissionItem;
}

@freezed
abstract class RoleInfo with _$RoleInfo {
  const factory RoleInfo({
    required int id,
    required String code,
    required String name,
    @Default('') String description,
    @Default(<PermissionItem>[]) List<PermissionItem> permissions,
  }) = _RoleInfo;
}


import 'package:freezed_annotation/freezed_annotation.dart';

part 'user_models.freezed.dart';

@freezed
abstract class ManagedUser with _$ManagedUser {
  const ManagedUser._();

  const factory ManagedUser({
    required int id,
    required String username,
    required String firstName,
    required String lastName,
    String? email,
    String? senderEmail,
    String? phone,
    String? address,
    int? roleId,
    required String roleCode,
    required String roleName,
    @Default(true) bool isActive,
    DateTime? createdAt,
    DateTime? updatedAt,
  }) = _ManagedUser;

  String get fullName {
    final name = '$firstName $lastName'.trim();
    return name.isEmpty ? username : name;
  }
}

@freezed
abstract class UserFilter with _$UserFilter {
  const factory UserFilter({
    @Default('') String keyword,
    int? roleId,
    String? roleCode,
    bool? isActive,
  }) = _UserFilter;
}

class CreateUserInput {
  const CreateUserInput({
    required this.firstName,
    required this.lastName,
    required this.username,
    required this.password,
    required this.roleId,
    required this.roleCode,
    this.email,
    this.senderEmail,
    this.phone,
    this.address,
  });

  final String firstName;
  final String lastName;
  final String username;
  final String password;
  final int roleId;
  final String roleCode;
  final String? email;
  final String? senderEmail;
  final String? phone;
  final String? address;
}

class UpdateUserInput {
  const UpdateUserInput({
    required this.firstName,
    required this.lastName,
    required this.roleId,
    required this.roleCode,
    this.email,
    this.senderEmail,
    this.phone,
    this.address,
  });

  final String firstName;
  final String lastName;
  final int roleId;
  final String roleCode;
  final String? email;
  final String? senderEmail;
  final String? phone;
  final String? address;
}

class PagedUsers {
  const PagedUsers({
    required this.items,
    required this.page,
    required this.totalItems,
    required this.totalPages,
  });

  final List<ManagedUser> items;
  final int page;
  final int totalItems;
  final int totalPages;

  bool get hasMore => page < totalPages;
}


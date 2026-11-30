// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'user_models.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;
/// @nodoc
mixin _$ManagedUser {

 int get id; String get username; String get firstName; String get lastName; String? get email; String? get senderEmail; String? get phone; String? get address; int? get roleId; String get roleCode; String get roleName; bool get isActive; DateTime? get createdAt; DateTime? get updatedAt;
/// Create a copy of ManagedUser
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$ManagedUserCopyWith<ManagedUser> get copyWith => _$ManagedUserCopyWithImpl<ManagedUser>(this as ManagedUser, _$identity);



@override
bool operator ==(Object other) {
  final _this = this as ManagedUser;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is ManagedUser&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.username, _this.username) || other.username == _this.username)&&(identical(other.firstName, _this.firstName) || other.firstName == _this.firstName)&&(identical(other.lastName, _this.lastName) || other.lastName == _this.lastName)&&(identical(other.email, _this.email) || other.email == _this.email)&&(identical(other.senderEmail, _this.senderEmail) || other.senderEmail == _this.senderEmail)&&(identical(other.phone, _this.phone) || other.phone == _this.phone)&&(identical(other.address, _this.address) || other.address == _this.address)&&(identical(other.roleId, _this.roleId) || other.roleId == _this.roleId)&&(identical(other.roleCode, _this.roleCode) || other.roleCode == _this.roleCode)&&(identical(other.roleName, _this.roleName) || other.roleName == _this.roleName)&&(identical(other.isActive, _this.isActive) || other.isActive == _this.isActive)&&(identical(other.createdAt, _this.createdAt) || other.createdAt == _this.createdAt)&&(identical(other.updatedAt, _this.updatedAt) || other.updatedAt == _this.updatedAt));
}


@override
int get hashCode {
  final _this = this as ManagedUser;
  return Object.hash(runtimeType,_this.id,_this.username,_this.firstName,_this.lastName,_this.email,_this.senderEmail,_this.phone,_this.address,_this.roleId,_this.roleCode,_this.roleName,_this.isActive,_this.createdAt,_this.updatedAt);
}

@override
String toString() {
  final _this = this as ManagedUser;
  return 'ManagedUser(id: ${_this.id}, username: ${_this.username}, firstName: ${_this.firstName}, lastName: ${_this.lastName}, email: ${_this.email}, senderEmail: ${_this.senderEmail}, phone: ${_this.phone}, address: ${_this.address}, roleId: ${_this.roleId}, roleCode: ${_this.roleCode}, roleName: ${_this.roleName}, isActive: ${_this.isActive}, createdAt: ${_this.createdAt}, updatedAt: ${_this.updatedAt})';
}


}

/// @nodoc
abstract mixin class $ManagedUserCopyWith<$Res>  {
  factory $ManagedUserCopyWith(ManagedUser value, $Res Function(ManagedUser) _then) = _$ManagedUserCopyWithImpl;
@useResult
$Res call({
 int id, String username, String firstName, String lastName, String? email, String? senderEmail, String? phone, String? address, int? roleId, String roleCode, String roleName, bool isActive, DateTime? createdAt, DateTime? updatedAt
});




}
/// @nodoc
class _$ManagedUserCopyWithImpl<$Res>
    implements $ManagedUserCopyWith<$Res> {
  _$ManagedUserCopyWithImpl(this._self, this._then);

  final ManagedUser _self;
  final $Res Function(ManagedUser) _then;

/// Create a copy of ManagedUser
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? username = null,Object? firstName = null,Object? lastName = null,Object? email = freezed,Object? senderEmail = freezed,Object? phone = freezed,Object? address = freezed,Object? roleId = freezed,Object? roleCode = null,Object? roleName = null,Object? isActive = null,Object? createdAt = freezed,Object? updatedAt = freezed,}) {
  return _then(ManagedUser(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,username: null == username ? _self.username : username // ignore: cast_nullable_to_non_nullable
as String,firstName: null == firstName ? _self.firstName : firstName // ignore: cast_nullable_to_non_nullable
as String,lastName: null == lastName ? _self.lastName : lastName // ignore: cast_nullable_to_non_nullable
as String,email: freezed == email ? _self.email : email // ignore: cast_nullable_to_non_nullable
as String?,senderEmail: freezed == senderEmail ? _self.senderEmail : senderEmail // ignore: cast_nullable_to_non_nullable
as String?,phone: freezed == phone ? _self.phone : phone // ignore: cast_nullable_to_non_nullable
as String?,address: freezed == address ? _self.address : address // ignore: cast_nullable_to_non_nullable
as String?,roleId: freezed == roleId ? _self.roleId : roleId // ignore: cast_nullable_to_non_nullable
as int?,roleCode: null == roleCode ? _self.roleCode : roleCode // ignore: cast_nullable_to_non_nullable
as String,roleName: null == roleName ? _self.roleName : roleName // ignore: cast_nullable_to_non_nullable
as String,isActive: null == isActive ? _self.isActive : isActive // ignore: cast_nullable_to_non_nullable
as bool,createdAt: freezed == createdAt ? _self.createdAt : createdAt // ignore: cast_nullable_to_non_nullable
as DateTime?,updatedAt: freezed == updatedAt ? _self.updatedAt : updatedAt // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}

}


/// Adds pattern-matching-related methods to [ManagedUser].
extension ManagedUserPatterns on ManagedUser {
/// A variant of `map` that fallback to returning `orElse`.
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case final Subclass value:
///     return ...;
///   case _:
///     return orElse();
/// }
/// ```

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _ManagedUser value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _ManagedUser() when $default != null:
return $default(_that);case _:
  return orElse();

}
}
/// A `switch`-like method, using callbacks.
///
/// Callbacks receives the raw object, upcasted.
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case final Subclass value:
///     return ...;
///   case final Subclass2 value:
///     return ...;
/// }
/// ```

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _ManagedUser value)  $default,){
final _that = this;
switch (_that) {
case _ManagedUser():
return $default(_that);case _:
  throw StateError('Unexpected subclass');

}
}
/// A variant of `map` that fallback to returning `null`.
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case final Subclass value:
///     return ...;
///   case _:
///     return null;
/// }
/// ```

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _ManagedUser value)?  $default,){
final _that = this;
switch (_that) {
case _ManagedUser() when $default != null:
return $default(_that);case _:
  return null;

}
}
/// A variant of `when` that fallback to an `orElse` callback.
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case Subclass(:final field):
///     return ...;
///   case _:
///     return orElse();
/// }
/// ```

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( int id,  String username,  String firstName,  String lastName,  String? email,  String? senderEmail,  String? phone,  String? address,  int? roleId,  String roleCode,  String roleName,  bool isActive,  DateTime? createdAt,  DateTime? updatedAt)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _ManagedUser() when $default != null:
return $default(_that.id,_that.username,_that.firstName,_that.lastName,_that.email,_that.senderEmail,_that.phone,_that.address,_that.roleId,_that.roleCode,_that.roleName,_that.isActive,_that.createdAt,_that.updatedAt);case _:
  return orElse();

}
}
/// A `switch`-like method, using callbacks.
///
/// As opposed to `map`, this offers destructuring.
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case Subclass(:final field):
///     return ...;
///   case Subclass2(:final field2):
///     return ...;
/// }
/// ```

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( int id,  String username,  String firstName,  String lastName,  String? email,  String? senderEmail,  String? phone,  String? address,  int? roleId,  String roleCode,  String roleName,  bool isActive,  DateTime? createdAt,  DateTime? updatedAt)  $default,) {final _that = this;
switch (_that) {
case _ManagedUser():
return $default(_that.id,_that.username,_that.firstName,_that.lastName,_that.email,_that.senderEmail,_that.phone,_that.address,_that.roleId,_that.roleCode,_that.roleName,_that.isActive,_that.createdAt,_that.updatedAt);case _:
  throw StateError('Unexpected subclass');

}
}
/// A variant of `when` that fallback to returning `null`
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case Subclass(:final field):
///     return ...;
///   case _:
///     return null;
/// }
/// ```

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( int id,  String username,  String firstName,  String lastName,  String? email,  String? senderEmail,  String? phone,  String? address,  int? roleId,  String roleCode,  String roleName,  bool isActive,  DateTime? createdAt,  DateTime? updatedAt)?  $default,) {final _that = this;
switch (_that) {
case _ManagedUser() when $default != null:
return $default(_that.id,_that.username,_that.firstName,_that.lastName,_that.email,_that.senderEmail,_that.phone,_that.address,_that.roleId,_that.roleCode,_that.roleName,_that.isActive,_that.createdAt,_that.updatedAt);case _:
  return null;

}
}

}

/// @nodoc


class _ManagedUser extends ManagedUser {
  const _ManagedUser({required this.id, required this.username, required this.firstName, required this.lastName, this.email, this.senderEmail, this.phone, this.address, this.roleId, required this.roleCode, required this.roleName, this.isActive = true, this.createdAt, this.updatedAt}): super._();
  

@override final  int id;
@override final  String username;
@override final  String firstName;
@override final  String lastName;
@override final  String? email;
@override final  String? senderEmail;
@override final  String? phone;
@override final  String? address;
@override final  int? roleId;
@override final  String roleCode;
@override final  String roleName;
@override@JsonKey() final  bool isActive;
@override final  DateTime? createdAt;
@override final  DateTime? updatedAt;

/// Create a copy of ManagedUser
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$ManagedUserCopyWith<_ManagedUser> get copyWith => __$ManagedUserCopyWithImpl<_ManagedUser>(this, _$identity);



@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _ManagedUser&&(identical(other.id, id) || other.id == id)&&(identical(other.username, username) || other.username == username)&&(identical(other.firstName, firstName) || other.firstName == firstName)&&(identical(other.lastName, lastName) || other.lastName == lastName)&&(identical(other.email, email) || other.email == email)&&(identical(other.senderEmail, senderEmail) || other.senderEmail == senderEmail)&&(identical(other.phone, phone) || other.phone == phone)&&(identical(other.address, address) || other.address == address)&&(identical(other.roleId, roleId) || other.roleId == roleId)&&(identical(other.roleCode, roleCode) || other.roleCode == roleCode)&&(identical(other.roleName, roleName) || other.roleName == roleName)&&(identical(other.isActive, isActive) || other.isActive == isActive)&&(identical(other.createdAt, createdAt) || other.createdAt == createdAt)&&(identical(other.updatedAt, updatedAt) || other.updatedAt == updatedAt));
}


@override
int get hashCode {
    return Object.hash(runtimeType,id,username,firstName,lastName,email,senderEmail,phone,address,roleId,roleCode,roleName,isActive,createdAt,updatedAt);
}

@override
String toString() {
    return 'ManagedUser(id: $id, username: $username, firstName: $firstName, lastName: $lastName, email: $email, senderEmail: $senderEmail, phone: $phone, address: $address, roleId: $roleId, roleCode: $roleCode, roleName: $roleName, isActive: $isActive, createdAt: $createdAt, updatedAt: $updatedAt)';
}


}

/// @nodoc
abstract mixin class _$ManagedUserCopyWith<$Res> implements $ManagedUserCopyWith<$Res> {
  factory _$ManagedUserCopyWith(_ManagedUser value, $Res Function(_ManagedUser) _then) = __$ManagedUserCopyWithImpl;
@override @useResult
$Res call({
 int id, String username, String firstName, String lastName, String? email, String? senderEmail, String? phone, String? address, int? roleId, String roleCode, String roleName, bool isActive, DateTime? createdAt, DateTime? updatedAt
});




}
/// @nodoc
class __$ManagedUserCopyWithImpl<$Res>
    implements _$ManagedUserCopyWith<$Res> {
  __$ManagedUserCopyWithImpl(this._self, this._then);

  final _ManagedUser _self;
  final $Res Function(_ManagedUser) _then;

/// Create a copy of ManagedUser
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? username = null,Object? firstName = null,Object? lastName = null,Object? email = freezed,Object? senderEmail = freezed,Object? phone = freezed,Object? address = freezed,Object? roleId = freezed,Object? roleCode = null,Object? roleName = null,Object? isActive = null,Object? createdAt = freezed,Object? updatedAt = freezed,}) {
  return _then(_ManagedUser(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,username: null == username ? _self.username : username // ignore: cast_nullable_to_non_nullable
as String,firstName: null == firstName ? _self.firstName : firstName // ignore: cast_nullable_to_non_nullable
as String,lastName: null == lastName ? _self.lastName : lastName // ignore: cast_nullable_to_non_nullable
as String,email: freezed == email ? _self.email : email // ignore: cast_nullable_to_non_nullable
as String?,senderEmail: freezed == senderEmail ? _self.senderEmail : senderEmail // ignore: cast_nullable_to_non_nullable
as String?,phone: freezed == phone ? _self.phone : phone // ignore: cast_nullable_to_non_nullable
as String?,address: freezed == address ? _self.address : address // ignore: cast_nullable_to_non_nullable
as String?,roleId: freezed == roleId ? _self.roleId : roleId // ignore: cast_nullable_to_non_nullable
as int?,roleCode: null == roleCode ? _self.roleCode : roleCode // ignore: cast_nullable_to_non_nullable
as String,roleName: null == roleName ? _self.roleName : roleName // ignore: cast_nullable_to_non_nullable
as String,isActive: null == isActive ? _self.isActive : isActive // ignore: cast_nullable_to_non_nullable
as bool,createdAt: freezed == createdAt ? _self.createdAt : createdAt // ignore: cast_nullable_to_non_nullable
as DateTime?,updatedAt: freezed == updatedAt ? _self.updatedAt : updatedAt // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}


}

/// @nodoc
mixin _$UserFilter {

 String get keyword; int? get roleId; String? get roleCode; bool? get isActive;
/// Create a copy of UserFilter
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$UserFilterCopyWith<UserFilter> get copyWith => _$UserFilterCopyWithImpl<UserFilter>(this as UserFilter, _$identity);



@override
bool operator ==(Object other) {
  final _this = this as UserFilter;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is UserFilter&&(identical(other.keyword, _this.keyword) || other.keyword == _this.keyword)&&(identical(other.roleId, _this.roleId) || other.roleId == _this.roleId)&&(identical(other.roleCode, _this.roleCode) || other.roleCode == _this.roleCode)&&(identical(other.isActive, _this.isActive) || other.isActive == _this.isActive));
}


@override
int get hashCode {
  final _this = this as UserFilter;
  return Object.hash(runtimeType,_this.keyword,_this.roleId,_this.roleCode,_this.isActive);
}

@override
String toString() {
  final _this = this as UserFilter;
  return 'UserFilter(keyword: ${_this.keyword}, roleId: ${_this.roleId}, roleCode: ${_this.roleCode}, isActive: ${_this.isActive})';
}


}

/// @nodoc
abstract mixin class $UserFilterCopyWith<$Res>  {
  factory $UserFilterCopyWith(UserFilter value, $Res Function(UserFilter) _then) = _$UserFilterCopyWithImpl;
@useResult
$Res call({
 String keyword, int? roleId, String? roleCode, bool? isActive
});




}
/// @nodoc
class _$UserFilterCopyWithImpl<$Res>
    implements $UserFilterCopyWith<$Res> {
  _$UserFilterCopyWithImpl(this._self, this._then);

  final UserFilter _self;
  final $Res Function(UserFilter) _then;

/// Create a copy of UserFilter
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? keyword = null,Object? roleId = freezed,Object? roleCode = freezed,Object? isActive = freezed,}) {
  return _then(UserFilter(
keyword: null == keyword ? _self.keyword : keyword // ignore: cast_nullable_to_non_nullable
as String,roleId: freezed == roleId ? _self.roleId : roleId // ignore: cast_nullable_to_non_nullable
as int?,roleCode: freezed == roleCode ? _self.roleCode : roleCode // ignore: cast_nullable_to_non_nullable
as String?,isActive: freezed == isActive ? _self.isActive : isActive // ignore: cast_nullable_to_non_nullable
as bool?,
  ));
}

}


/// Adds pattern-matching-related methods to [UserFilter].
extension UserFilterPatterns on UserFilter {
/// A variant of `map` that fallback to returning `orElse`.
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case final Subclass value:
///     return ...;
///   case _:
///     return orElse();
/// }
/// ```

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _UserFilter value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _UserFilter() when $default != null:
return $default(_that);case _:
  return orElse();

}
}
/// A `switch`-like method, using callbacks.
///
/// Callbacks receives the raw object, upcasted.
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case final Subclass value:
///     return ...;
///   case final Subclass2 value:
///     return ...;
/// }
/// ```

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _UserFilter value)  $default,){
final _that = this;
switch (_that) {
case _UserFilter():
return $default(_that);case _:
  throw StateError('Unexpected subclass');

}
}
/// A variant of `map` that fallback to returning `null`.
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case final Subclass value:
///     return ...;
///   case _:
///     return null;
/// }
/// ```

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _UserFilter value)?  $default,){
final _that = this;
switch (_that) {
case _UserFilter() when $default != null:
return $default(_that);case _:
  return null;

}
}
/// A variant of `when` that fallback to an `orElse` callback.
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case Subclass(:final field):
///     return ...;
///   case _:
///     return orElse();
/// }
/// ```

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String keyword,  int? roleId,  String? roleCode,  bool? isActive)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _UserFilter() when $default != null:
return $default(_that.keyword,_that.roleId,_that.roleCode,_that.isActive);case _:
  return orElse();

}
}
/// A `switch`-like method, using callbacks.
///
/// As opposed to `map`, this offers destructuring.
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case Subclass(:final field):
///     return ...;
///   case Subclass2(:final field2):
///     return ...;
/// }
/// ```

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String keyword,  int? roleId,  String? roleCode,  bool? isActive)  $default,) {final _that = this;
switch (_that) {
case _UserFilter():
return $default(_that.keyword,_that.roleId,_that.roleCode,_that.isActive);case _:
  throw StateError('Unexpected subclass');

}
}
/// A variant of `when` that fallback to returning `null`
///
/// It is equivalent to doing:
/// ```dart
/// switch (sealedClass) {
///   case Subclass(:final field):
///     return ...;
///   case _:
///     return null;
/// }
/// ```

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String keyword,  int? roleId,  String? roleCode,  bool? isActive)?  $default,) {final _that = this;
switch (_that) {
case _UserFilter() when $default != null:
return $default(_that.keyword,_that.roleId,_that.roleCode,_that.isActive);case _:
  return null;

}
}

}

/// @nodoc


class _UserFilter implements UserFilter {
  const _UserFilter({this.keyword = '', this.roleId, this.roleCode, this.isActive});
  

@override@JsonKey() final  String keyword;
@override final  int? roleId;
@override final  String? roleCode;
@override final  bool? isActive;

/// Create a copy of UserFilter
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$UserFilterCopyWith<_UserFilter> get copyWith => __$UserFilterCopyWithImpl<_UserFilter>(this, _$identity);



@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _UserFilter&&(identical(other.keyword, keyword) || other.keyword == keyword)&&(identical(other.roleId, roleId) || other.roleId == roleId)&&(identical(other.roleCode, roleCode) || other.roleCode == roleCode)&&(identical(other.isActive, isActive) || other.isActive == isActive));
}


@override
int get hashCode {
    return Object.hash(runtimeType,keyword,roleId,roleCode,isActive);
}

@override
String toString() {
    return 'UserFilter(keyword: $keyword, roleId: $roleId, roleCode: $roleCode, isActive: $isActive)';
}


}

/// @nodoc
abstract mixin class _$UserFilterCopyWith<$Res> implements $UserFilterCopyWith<$Res> {
  factory _$UserFilterCopyWith(_UserFilter value, $Res Function(_UserFilter) _then) = __$UserFilterCopyWithImpl;
@override @useResult
$Res call({
 String keyword, int? roleId, String? roleCode, bool? isActive
});




}
/// @nodoc
class __$UserFilterCopyWithImpl<$Res>
    implements _$UserFilterCopyWith<$Res> {
  __$UserFilterCopyWithImpl(this._self, this._then);

  final _UserFilter _self;
  final $Res Function(_UserFilter) _then;

/// Create a copy of UserFilter
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? keyword = null,Object? roleId = freezed,Object? roleCode = freezed,Object? isActive = freezed,}) {
  return _then(_UserFilter(
keyword: null == keyword ? _self.keyword : keyword // ignore: cast_nullable_to_non_nullable
as String,roleId: freezed == roleId ? _self.roleId : roleId // ignore: cast_nullable_to_non_nullable
as int?,roleCode: freezed == roleCode ? _self.roleCode : roleCode // ignore: cast_nullable_to_non_nullable
as String?,isActive: freezed == isActive ? _self.isActive : isActive // ignore: cast_nullable_to_non_nullable
as bool?,
  ));
}


}

// dart format on

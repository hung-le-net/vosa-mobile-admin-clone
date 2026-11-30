// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'role_models.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;
/// @nodoc
mixin _$PermissionItem {

 int get id; String get code; String get group; String get label;
/// Create a copy of PermissionItem
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$PermissionItemCopyWith<PermissionItem> get copyWith => _$PermissionItemCopyWithImpl<PermissionItem>(this as PermissionItem, _$identity);



@override
bool operator ==(Object other) {
  final _this = this as PermissionItem;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is PermissionItem&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.code, _this.code) || other.code == _this.code)&&(identical(other.group, _this.group) || other.group == _this.group)&&(identical(other.label, _this.label) || other.label == _this.label));
}


@override
int get hashCode {
  final _this = this as PermissionItem;
  return Object.hash(runtimeType,_this.id,_this.code,_this.group,_this.label);
}

@override
String toString() {
  final _this = this as PermissionItem;
  return 'PermissionItem(id: ${_this.id}, code: ${_this.code}, group: ${_this.group}, label: ${_this.label})';
}


}

/// @nodoc
abstract mixin class $PermissionItemCopyWith<$Res>  {
  factory $PermissionItemCopyWith(PermissionItem value, $Res Function(PermissionItem) _then) = _$PermissionItemCopyWithImpl;
@useResult
$Res call({
 int id, String code, String group, String label
});




}
/// @nodoc
class _$PermissionItemCopyWithImpl<$Res>
    implements $PermissionItemCopyWith<$Res> {
  _$PermissionItemCopyWithImpl(this._self, this._then);

  final PermissionItem _self;
  final $Res Function(PermissionItem) _then;

/// Create a copy of PermissionItem
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? code = null,Object? group = null,Object? label = null,}) {
  return _then(PermissionItem(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,code: null == code ? _self.code : code // ignore: cast_nullable_to_non_nullable
as String,group: null == group ? _self.group : group // ignore: cast_nullable_to_non_nullable
as String,label: null == label ? _self.label : label // ignore: cast_nullable_to_non_nullable
as String,
  ));
}

}


/// Adds pattern-matching-related methods to [PermissionItem].
extension PermissionItemPatterns on PermissionItem {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _PermissionItem value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _PermissionItem() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _PermissionItem value)  $default,){
final _that = this;
switch (_that) {
case _PermissionItem():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _PermissionItem value)?  $default,){
final _that = this;
switch (_that) {
case _PermissionItem() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( int id,  String code,  String group,  String label)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _PermissionItem() when $default != null:
return $default(_that.id,_that.code,_that.group,_that.label);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( int id,  String code,  String group,  String label)  $default,) {final _that = this;
switch (_that) {
case _PermissionItem():
return $default(_that.id,_that.code,_that.group,_that.label);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( int id,  String code,  String group,  String label)?  $default,) {final _that = this;
switch (_that) {
case _PermissionItem() when $default != null:
return $default(_that.id,_that.code,_that.group,_that.label);case _:
  return null;

}
}

}

/// @nodoc


class _PermissionItem implements PermissionItem {
  const _PermissionItem({required this.id, required this.code, required this.group, required this.label});
  

@override final  int id;
@override final  String code;
@override final  String group;
@override final  String label;

/// Create a copy of PermissionItem
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$PermissionItemCopyWith<_PermissionItem> get copyWith => __$PermissionItemCopyWithImpl<_PermissionItem>(this, _$identity);



@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _PermissionItem&&(identical(other.id, id) || other.id == id)&&(identical(other.code, code) || other.code == code)&&(identical(other.group, group) || other.group == group)&&(identical(other.label, label) || other.label == label));
}


@override
int get hashCode {
    return Object.hash(runtimeType,id,code,group,label);
}

@override
String toString() {
    return 'PermissionItem(id: $id, code: $code, group: $group, label: $label)';
}


}

/// @nodoc
abstract mixin class _$PermissionItemCopyWith<$Res> implements $PermissionItemCopyWith<$Res> {
  factory _$PermissionItemCopyWith(_PermissionItem value, $Res Function(_PermissionItem) _then) = __$PermissionItemCopyWithImpl;
@override @useResult
$Res call({
 int id, String code, String group, String label
});




}
/// @nodoc
class __$PermissionItemCopyWithImpl<$Res>
    implements _$PermissionItemCopyWith<$Res> {
  __$PermissionItemCopyWithImpl(this._self, this._then);

  final _PermissionItem _self;
  final $Res Function(_PermissionItem) _then;

/// Create a copy of PermissionItem
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? code = null,Object? group = null,Object? label = null,}) {
  return _then(_PermissionItem(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,code: null == code ? _self.code : code // ignore: cast_nullable_to_non_nullable
as String,group: null == group ? _self.group : group // ignore: cast_nullable_to_non_nullable
as String,label: null == label ? _self.label : label // ignore: cast_nullable_to_non_nullable
as String,
  ));
}


}

/// @nodoc
mixin _$RoleInfo {

 int get id; String get code; String get name; String get description; List<PermissionItem> get permissions;
/// Create a copy of RoleInfo
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$RoleInfoCopyWith<RoleInfo> get copyWith => _$RoleInfoCopyWithImpl<RoleInfo>(this as RoleInfo, _$identity);



@override
bool operator ==(Object other) {
  final _this = this as RoleInfo;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is RoleInfo&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.code, _this.code) || other.code == _this.code)&&(identical(other.name, _this.name) || other.name == _this.name)&&(identical(other.description, _this.description) || other.description == _this.description)&&const DeepCollectionEquality().equals(other.permissions, _this.permissions));
}


@override
int get hashCode {
  final _this = this as RoleInfo;
  return Object.hash(runtimeType,_this.id,_this.code,_this.name,_this.description,const DeepCollectionEquality().hash(_this.permissions));
}

@override
String toString() {
  final _this = this as RoleInfo;
  return 'RoleInfo(id: ${_this.id}, code: ${_this.code}, name: ${_this.name}, description: ${_this.description}, permissions: ${_this.permissions})';
}


}

/// @nodoc
abstract mixin class $RoleInfoCopyWith<$Res>  {
  factory $RoleInfoCopyWith(RoleInfo value, $Res Function(RoleInfo) _then) = _$RoleInfoCopyWithImpl;
@useResult
$Res call({
 int id, String code, String name, String description, List<PermissionItem> permissions
});




}
/// @nodoc
class _$RoleInfoCopyWithImpl<$Res>
    implements $RoleInfoCopyWith<$Res> {
  _$RoleInfoCopyWithImpl(this._self, this._then);

  final RoleInfo _self;
  final $Res Function(RoleInfo) _then;

/// Create a copy of RoleInfo
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? code = null,Object? name = null,Object? description = null,Object? permissions = null,}) {
  return _then(RoleInfo(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,code: null == code ? _self.code : code // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,description: null == description ? _self.description : description // ignore: cast_nullable_to_non_nullable
as String,permissions: null == permissions ? _self.permissions : permissions // ignore: cast_nullable_to_non_nullable
as List<PermissionItem>,
  ));
}

}


/// Adds pattern-matching-related methods to [RoleInfo].
extension RoleInfoPatterns on RoleInfo {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _RoleInfo value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _RoleInfo() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _RoleInfo value)  $default,){
final _that = this;
switch (_that) {
case _RoleInfo():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _RoleInfo value)?  $default,){
final _that = this;
switch (_that) {
case _RoleInfo() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( int id,  String code,  String name,  String description,  List<PermissionItem> permissions)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _RoleInfo() when $default != null:
return $default(_that.id,_that.code,_that.name,_that.description,_that.permissions);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( int id,  String code,  String name,  String description,  List<PermissionItem> permissions)  $default,) {final _that = this;
switch (_that) {
case _RoleInfo():
return $default(_that.id,_that.code,_that.name,_that.description,_that.permissions);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( int id,  String code,  String name,  String description,  List<PermissionItem> permissions)?  $default,) {final _that = this;
switch (_that) {
case _RoleInfo() when $default != null:
return $default(_that.id,_that.code,_that.name,_that.description,_that.permissions);case _:
  return null;

}
}

}

/// @nodoc


class _RoleInfo implements RoleInfo {
  const _RoleInfo({required this.id, required this.code, required this.name, this.description = '',  List<PermissionItem> permissions = const <PermissionItem>[]}): _permissions = permissions;
  

@override final  int id;
@override final  String code;
@override final  String name;
@override@JsonKey() final  String description;
 final  List<PermissionItem> _permissions;
@override@JsonKey() List<PermissionItem> get permissions {
  if (_permissions is EqualUnmodifiableListView) return _permissions;
  // ignore: implicit_dynamic_type
  return EqualUnmodifiableListView(_permissions);
}


/// Create a copy of RoleInfo
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$RoleInfoCopyWith<_RoleInfo> get copyWith => __$RoleInfoCopyWithImpl<_RoleInfo>(this, _$identity);



@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _RoleInfo&&(identical(other.id, id) || other.id == id)&&(identical(other.code, code) || other.code == code)&&(identical(other.name, name) || other.name == name)&&(identical(other.description, description) || other.description == description)&&const DeepCollectionEquality().equals(other.permissions, _permissions));
}


@override
int get hashCode {
    return Object.hash(runtimeType,id,code,name,description,const DeepCollectionEquality().hash(_permissions));
}

@override
String toString() {
    return 'RoleInfo(id: $id, code: $code, name: $name, description: $description, permissions: $permissions)';
}


}

/// @nodoc
abstract mixin class _$RoleInfoCopyWith<$Res> implements $RoleInfoCopyWith<$Res> {
  factory _$RoleInfoCopyWith(_RoleInfo value, $Res Function(_RoleInfo) _then) = __$RoleInfoCopyWithImpl;
@override @useResult
$Res call({
 int id, String code, String name, String description, List<PermissionItem> permissions
});




}
/// @nodoc
class __$RoleInfoCopyWithImpl<$Res>
    implements _$RoleInfoCopyWith<$Res> {
  __$RoleInfoCopyWithImpl(this._self, this._then);

  final _RoleInfo _self;
  final $Res Function(_RoleInfo) _then;

/// Create a copy of RoleInfo
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? code = null,Object? name = null,Object? description = null,Object? permissions = null,}) {
  return _then(_RoleInfo(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,code: null == code ? _self.code : code // ignore: cast_nullable_to_non_nullable
as String,name: null == name ? _self.name : name // ignore: cast_nullable_to_non_nullable
as String,description: null == description ? _self.description : description // ignore: cast_nullable_to_non_nullable
as String,permissions: null == permissions ? _self._permissions : permissions // ignore: cast_nullable_to_non_nullable
as List<PermissionItem>,
  ));
}


}

// dart format on

// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'dashboard_models.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;
/// @nodoc
mixin _$DashboardSummary {

 double get totalImportKg; double get totalExportKg; int get activeImportPlans; int get activeExportPlans; int get activeVessels; int get completedTrucksToday; double get plannedImportKg; double get plannedExportKg;
/// Create a copy of DashboardSummary
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$DashboardSummaryCopyWith<DashboardSummary> get copyWith => _$DashboardSummaryCopyWithImpl<DashboardSummary>(this as DashboardSummary, _$identity);



@override
bool operator ==(Object other) {
  final _this = this as DashboardSummary;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is DashboardSummary&&(identical(other.totalImportKg, _this.totalImportKg) || other.totalImportKg == _this.totalImportKg)&&(identical(other.totalExportKg, _this.totalExportKg) || other.totalExportKg == _this.totalExportKg)&&(identical(other.activeImportPlans, _this.activeImportPlans) || other.activeImportPlans == _this.activeImportPlans)&&(identical(other.activeExportPlans, _this.activeExportPlans) || other.activeExportPlans == _this.activeExportPlans)&&(identical(other.activeVessels, _this.activeVessels) || other.activeVessels == _this.activeVessels)&&(identical(other.completedTrucksToday, _this.completedTrucksToday) || other.completedTrucksToday == _this.completedTrucksToday)&&(identical(other.plannedImportKg, _this.plannedImportKg) || other.plannedImportKg == _this.plannedImportKg)&&(identical(other.plannedExportKg, _this.plannedExportKg) || other.plannedExportKg == _this.plannedExportKg));
}


@override
int get hashCode {
  final _this = this as DashboardSummary;
  return Object.hash(runtimeType,_this.totalImportKg,_this.totalExportKg,_this.activeImportPlans,_this.activeExportPlans,_this.activeVessels,_this.completedTrucksToday,_this.plannedImportKg,_this.plannedExportKg);
}

@override
String toString() {
  final _this = this as DashboardSummary;
  return 'DashboardSummary(totalImportKg: ${_this.totalImportKg}, totalExportKg: ${_this.totalExportKg}, activeImportPlans: ${_this.activeImportPlans}, activeExportPlans: ${_this.activeExportPlans}, activeVessels: ${_this.activeVessels}, completedTrucksToday: ${_this.completedTrucksToday}, plannedImportKg: ${_this.plannedImportKg}, plannedExportKg: ${_this.plannedExportKg})';
}


}

/// @nodoc
abstract mixin class $DashboardSummaryCopyWith<$Res>  {
  factory $DashboardSummaryCopyWith(DashboardSummary value, $Res Function(DashboardSummary) _then) = _$DashboardSummaryCopyWithImpl;
@useResult
$Res call({
 double totalImportKg, double totalExportKg, int activeImportPlans, int activeExportPlans, int activeVessels, int completedTrucksToday, double plannedImportKg, double plannedExportKg
});




}
/// @nodoc
class _$DashboardSummaryCopyWithImpl<$Res>
    implements $DashboardSummaryCopyWith<$Res> {
  _$DashboardSummaryCopyWithImpl(this._self, this._then);

  final DashboardSummary _self;
  final $Res Function(DashboardSummary) _then;

/// Create a copy of DashboardSummary
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? totalImportKg = null,Object? totalExportKg = null,Object? activeImportPlans = null,Object? activeExportPlans = null,Object? activeVessels = null,Object? completedTrucksToday = null,Object? plannedImportKg = null,Object? plannedExportKg = null,}) {
  return _then(DashboardSummary(
totalImportKg: null == totalImportKg ? _self.totalImportKg : totalImportKg // ignore: cast_nullable_to_non_nullable
as double,totalExportKg: null == totalExportKg ? _self.totalExportKg : totalExportKg // ignore: cast_nullable_to_non_nullable
as double,activeImportPlans: null == activeImportPlans ? _self.activeImportPlans : activeImportPlans // ignore: cast_nullable_to_non_nullable
as int,activeExportPlans: null == activeExportPlans ? _self.activeExportPlans : activeExportPlans // ignore: cast_nullable_to_non_nullable
as int,activeVessels: null == activeVessels ? _self.activeVessels : activeVessels // ignore: cast_nullable_to_non_nullable
as int,completedTrucksToday: null == completedTrucksToday ? _self.completedTrucksToday : completedTrucksToday // ignore: cast_nullable_to_non_nullable
as int,plannedImportKg: null == plannedImportKg ? _self.plannedImportKg : plannedImportKg // ignore: cast_nullable_to_non_nullable
as double,plannedExportKg: null == plannedExportKg ? _self.plannedExportKg : plannedExportKg // ignore: cast_nullable_to_non_nullable
as double,
  ));
}

}


/// Adds pattern-matching-related methods to [DashboardSummary].
extension DashboardSummaryPatterns on DashboardSummary {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _DashboardSummary value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _DashboardSummary() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _DashboardSummary value)  $default,){
final _that = this;
switch (_that) {
case _DashboardSummary():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _DashboardSummary value)?  $default,){
final _that = this;
switch (_that) {
case _DashboardSummary() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( double totalImportKg,  double totalExportKg,  int activeImportPlans,  int activeExportPlans,  int activeVessels,  int completedTrucksToday,  double plannedImportKg,  double plannedExportKg)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _DashboardSummary() when $default != null:
return $default(_that.totalImportKg,_that.totalExportKg,_that.activeImportPlans,_that.activeExportPlans,_that.activeVessels,_that.completedTrucksToday,_that.plannedImportKg,_that.plannedExportKg);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( double totalImportKg,  double totalExportKg,  int activeImportPlans,  int activeExportPlans,  int activeVessels,  int completedTrucksToday,  double plannedImportKg,  double plannedExportKg)  $default,) {final _that = this;
switch (_that) {
case _DashboardSummary():
return $default(_that.totalImportKg,_that.totalExportKg,_that.activeImportPlans,_that.activeExportPlans,_that.activeVessels,_that.completedTrucksToday,_that.plannedImportKg,_that.plannedExportKg);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( double totalImportKg,  double totalExportKg,  int activeImportPlans,  int activeExportPlans,  int activeVessels,  int completedTrucksToday,  double plannedImportKg,  double plannedExportKg)?  $default,) {final _that = this;
switch (_that) {
case _DashboardSummary() when $default != null:
return $default(_that.totalImportKg,_that.totalExportKg,_that.activeImportPlans,_that.activeExportPlans,_that.activeVessels,_that.completedTrucksToday,_that.plannedImportKg,_that.plannedExportKg);case _:
  return null;

}
}

}

/// @nodoc


class _DashboardSummary extends DashboardSummary {
  const _DashboardSummary({required this.totalImportKg, required this.totalExportKg, required this.activeImportPlans, required this.activeExportPlans, required this.activeVessels, required this.completedTrucksToday, this.plannedImportKg = 0, this.plannedExportKg = 0}): super._();
  

@override final  double totalImportKg;
@override final  double totalExportKg;
@override final  int activeImportPlans;
@override final  int activeExportPlans;
@override final  int activeVessels;
@override final  int completedTrucksToday;
@override@JsonKey() final  double plannedImportKg;
@override@JsonKey() final  double plannedExportKg;

/// Create a copy of DashboardSummary
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$DashboardSummaryCopyWith<_DashboardSummary> get copyWith => __$DashboardSummaryCopyWithImpl<_DashboardSummary>(this, _$identity);



@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _DashboardSummary&&(identical(other.totalImportKg, totalImportKg) || other.totalImportKg == totalImportKg)&&(identical(other.totalExportKg, totalExportKg) || other.totalExportKg == totalExportKg)&&(identical(other.activeImportPlans, activeImportPlans) || other.activeImportPlans == activeImportPlans)&&(identical(other.activeExportPlans, activeExportPlans) || other.activeExportPlans == activeExportPlans)&&(identical(other.activeVessels, activeVessels) || other.activeVessels == activeVessels)&&(identical(other.completedTrucksToday, completedTrucksToday) || other.completedTrucksToday == completedTrucksToday)&&(identical(other.plannedImportKg, plannedImportKg) || other.plannedImportKg == plannedImportKg)&&(identical(other.plannedExportKg, plannedExportKg) || other.plannedExportKg == plannedExportKg));
}


@override
int get hashCode {
    return Object.hash(runtimeType,totalImportKg,totalExportKg,activeImportPlans,activeExportPlans,activeVessels,completedTrucksToday,plannedImportKg,plannedExportKg);
}

@override
String toString() {
    return 'DashboardSummary(totalImportKg: $totalImportKg, totalExportKg: $totalExportKg, activeImportPlans: $activeImportPlans, activeExportPlans: $activeExportPlans, activeVessels: $activeVessels, completedTrucksToday: $completedTrucksToday, plannedImportKg: $plannedImportKg, plannedExportKg: $plannedExportKg)';
}


}

/// @nodoc
abstract mixin class _$DashboardSummaryCopyWith<$Res> implements $DashboardSummaryCopyWith<$Res> {
  factory _$DashboardSummaryCopyWith(_DashboardSummary value, $Res Function(_DashboardSummary) _then) = __$DashboardSummaryCopyWithImpl;
@override @useResult
$Res call({
 double totalImportKg, double totalExportKg, int activeImportPlans, int activeExportPlans, int activeVessels, int completedTrucksToday, double plannedImportKg, double plannedExportKg
});




}
/// @nodoc
class __$DashboardSummaryCopyWithImpl<$Res>
    implements _$DashboardSummaryCopyWith<$Res> {
  __$DashboardSummaryCopyWithImpl(this._self, this._then);

  final _DashboardSummary _self;
  final $Res Function(_DashboardSummary) _then;

/// Create a copy of DashboardSummary
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? totalImportKg = null,Object? totalExportKg = null,Object? activeImportPlans = null,Object? activeExportPlans = null,Object? activeVessels = null,Object? completedTrucksToday = null,Object? plannedImportKg = null,Object? plannedExportKg = null,}) {
  return _then(_DashboardSummary(
totalImportKg: null == totalImportKg ? _self.totalImportKg : totalImportKg // ignore: cast_nullable_to_non_nullable
as double,totalExportKg: null == totalExportKg ? _self.totalExportKg : totalExportKg // ignore: cast_nullable_to_non_nullable
as double,activeImportPlans: null == activeImportPlans ? _self.activeImportPlans : activeImportPlans // ignore: cast_nullable_to_non_nullable
as int,activeExportPlans: null == activeExportPlans ? _self.activeExportPlans : activeExportPlans // ignore: cast_nullable_to_non_nullable
as int,activeVessels: null == activeVessels ? _self.activeVessels : activeVessels // ignore: cast_nullable_to_non_nullable
as int,completedTrucksToday: null == completedTrucksToday ? _self.completedTrucksToday : completedTrucksToday // ignore: cast_nullable_to_non_nullable
as int,plannedImportKg: null == plannedImportKg ? _self.plannedImportKg : plannedImportKg // ignore: cast_nullable_to_non_nullable
as double,plannedExportKg: null == plannedExportKg ? _self.plannedExportKg : plannedExportKg // ignore: cast_nullable_to_non_nullable
as double,
  ));
}


}

/// @nodoc
mixin _$ActivePlan {

 int get id; String get orderCode; String get vesselName; String get voyageNo; String get partnerName; String get warehouseName; PlanDirection get direction; double get weighedKg; double get plannedKg; double get overloadKg; double get deviationWarningKg; DateTime? get updatedAt;
/// Create a copy of ActivePlan
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$ActivePlanCopyWith<ActivePlan> get copyWith => _$ActivePlanCopyWithImpl<ActivePlan>(this as ActivePlan, _$identity);



@override
bool operator ==(Object other) {
  final _this = this as ActivePlan;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is ActivePlan&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.orderCode, _this.orderCode) || other.orderCode == _this.orderCode)&&(identical(other.vesselName, _this.vesselName) || other.vesselName == _this.vesselName)&&(identical(other.voyageNo, _this.voyageNo) || other.voyageNo == _this.voyageNo)&&(identical(other.partnerName, _this.partnerName) || other.partnerName == _this.partnerName)&&(identical(other.warehouseName, _this.warehouseName) || other.warehouseName == _this.warehouseName)&&(identical(other.direction, _this.direction) || other.direction == _this.direction)&&(identical(other.weighedKg, _this.weighedKg) || other.weighedKg == _this.weighedKg)&&(identical(other.plannedKg, _this.plannedKg) || other.plannedKg == _this.plannedKg)&&(identical(other.overloadKg, _this.overloadKg) || other.overloadKg == _this.overloadKg)&&(identical(other.deviationWarningKg, _this.deviationWarningKg) || other.deviationWarningKg == _this.deviationWarningKg)&&(identical(other.updatedAt, _this.updatedAt) || other.updatedAt == _this.updatedAt));
}


@override
int get hashCode {
  final _this = this as ActivePlan;
  return Object.hash(runtimeType,_this.id,_this.orderCode,_this.vesselName,_this.voyageNo,_this.partnerName,_this.warehouseName,_this.direction,_this.weighedKg,_this.plannedKg,_this.overloadKg,_this.deviationWarningKg,_this.updatedAt);
}

@override
String toString() {
  final _this = this as ActivePlan;
  return 'ActivePlan(id: ${_this.id}, orderCode: ${_this.orderCode}, vesselName: ${_this.vesselName}, voyageNo: ${_this.voyageNo}, partnerName: ${_this.partnerName}, warehouseName: ${_this.warehouseName}, direction: ${_this.direction}, weighedKg: ${_this.weighedKg}, plannedKg: ${_this.plannedKg}, overloadKg: ${_this.overloadKg}, deviationWarningKg: ${_this.deviationWarningKg}, updatedAt: ${_this.updatedAt})';
}


}

/// @nodoc
abstract mixin class $ActivePlanCopyWith<$Res>  {
  factory $ActivePlanCopyWith(ActivePlan value, $Res Function(ActivePlan) _then) = _$ActivePlanCopyWithImpl;
@useResult
$Res call({
 int id, String orderCode, String vesselName, String voyageNo, String partnerName, String warehouseName, PlanDirection direction, double weighedKg, double plannedKg, double overloadKg, double deviationWarningKg, DateTime? updatedAt
});




}
/// @nodoc
class _$ActivePlanCopyWithImpl<$Res>
    implements $ActivePlanCopyWith<$Res> {
  _$ActivePlanCopyWithImpl(this._self, this._then);

  final ActivePlan _self;
  final $Res Function(ActivePlan) _then;

/// Create a copy of ActivePlan
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? orderCode = null,Object? vesselName = null,Object? voyageNo = null,Object? partnerName = null,Object? warehouseName = null,Object? direction = null,Object? weighedKg = null,Object? plannedKg = null,Object? overloadKg = null,Object? deviationWarningKg = null,Object? updatedAt = freezed,}) {
  return _then(ActivePlan(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,orderCode: null == orderCode ? _self.orderCode : orderCode // ignore: cast_nullable_to_non_nullable
as String,vesselName: null == vesselName ? _self.vesselName : vesselName // ignore: cast_nullable_to_non_nullable
as String,voyageNo: null == voyageNo ? _self.voyageNo : voyageNo // ignore: cast_nullable_to_non_nullable
as String,partnerName: null == partnerName ? _self.partnerName : partnerName // ignore: cast_nullable_to_non_nullable
as String,warehouseName: null == warehouseName ? _self.warehouseName : warehouseName // ignore: cast_nullable_to_non_nullable
as String,direction: null == direction ? _self.direction : direction // ignore: cast_nullable_to_non_nullable
as PlanDirection,weighedKg: null == weighedKg ? _self.weighedKg : weighedKg // ignore: cast_nullable_to_non_nullable
as double,plannedKg: null == plannedKg ? _self.plannedKg : plannedKg // ignore: cast_nullable_to_non_nullable
as double,overloadKg: null == overloadKg ? _self.overloadKg : overloadKg // ignore: cast_nullable_to_non_nullable
as double,deviationWarningKg: null == deviationWarningKg ? _self.deviationWarningKg : deviationWarningKg // ignore: cast_nullable_to_non_nullable
as double,updatedAt: freezed == updatedAt ? _self.updatedAt : updatedAt // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}

}


/// Adds pattern-matching-related methods to [ActivePlan].
extension ActivePlanPatterns on ActivePlan {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _ActivePlan value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _ActivePlan() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _ActivePlan value)  $default,){
final _that = this;
switch (_that) {
case _ActivePlan():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _ActivePlan value)?  $default,){
final _that = this;
switch (_that) {
case _ActivePlan() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( int id,  String orderCode,  String vesselName,  String voyageNo,  String partnerName,  String warehouseName,  PlanDirection direction,  double weighedKg,  double plannedKg,  double overloadKg,  double deviationWarningKg,  DateTime? updatedAt)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _ActivePlan() when $default != null:
return $default(_that.id,_that.orderCode,_that.vesselName,_that.voyageNo,_that.partnerName,_that.warehouseName,_that.direction,_that.weighedKg,_that.plannedKg,_that.overloadKg,_that.deviationWarningKg,_that.updatedAt);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( int id,  String orderCode,  String vesselName,  String voyageNo,  String partnerName,  String warehouseName,  PlanDirection direction,  double weighedKg,  double plannedKg,  double overloadKg,  double deviationWarningKg,  DateTime? updatedAt)  $default,) {final _that = this;
switch (_that) {
case _ActivePlan():
return $default(_that.id,_that.orderCode,_that.vesselName,_that.voyageNo,_that.partnerName,_that.warehouseName,_that.direction,_that.weighedKg,_that.plannedKg,_that.overloadKg,_that.deviationWarningKg,_that.updatedAt);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( int id,  String orderCode,  String vesselName,  String voyageNo,  String partnerName,  String warehouseName,  PlanDirection direction,  double weighedKg,  double plannedKg,  double overloadKg,  double deviationWarningKg,  DateTime? updatedAt)?  $default,) {final _that = this;
switch (_that) {
case _ActivePlan() when $default != null:
return $default(_that.id,_that.orderCode,_that.vesselName,_that.voyageNo,_that.partnerName,_that.warehouseName,_that.direction,_that.weighedKg,_that.plannedKg,_that.overloadKg,_that.deviationWarningKg,_that.updatedAt);case _:
  return null;

}
}

}

/// @nodoc


class _ActivePlan extends ActivePlan {
  const _ActivePlan({required this.id, required this.orderCode, required this.vesselName, required this.voyageNo, required this.partnerName, required this.warehouseName, required this.direction, required this.weighedKg, required this.plannedKg, this.overloadKg = 0, this.deviationWarningKg = 0, this.updatedAt}): super._();
  

@override final  int id;
@override final  String orderCode;
@override final  String vesselName;
@override final  String voyageNo;
@override final  String partnerName;
@override final  String warehouseName;
@override final  PlanDirection direction;
@override final  double weighedKg;
@override final  double plannedKg;
@override@JsonKey() final  double overloadKg;
@override@JsonKey() final  double deviationWarningKg;
@override final  DateTime? updatedAt;

/// Create a copy of ActivePlan
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$ActivePlanCopyWith<_ActivePlan> get copyWith => __$ActivePlanCopyWithImpl<_ActivePlan>(this, _$identity);



@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _ActivePlan&&(identical(other.id, id) || other.id == id)&&(identical(other.orderCode, orderCode) || other.orderCode == orderCode)&&(identical(other.vesselName, vesselName) || other.vesselName == vesselName)&&(identical(other.voyageNo, voyageNo) || other.voyageNo == voyageNo)&&(identical(other.partnerName, partnerName) || other.partnerName == partnerName)&&(identical(other.warehouseName, warehouseName) || other.warehouseName == warehouseName)&&(identical(other.direction, direction) || other.direction == direction)&&(identical(other.weighedKg, weighedKg) || other.weighedKg == weighedKg)&&(identical(other.plannedKg, plannedKg) || other.plannedKg == plannedKg)&&(identical(other.overloadKg, overloadKg) || other.overloadKg == overloadKg)&&(identical(other.deviationWarningKg, deviationWarningKg) || other.deviationWarningKg == deviationWarningKg)&&(identical(other.updatedAt, updatedAt) || other.updatedAt == updatedAt));
}


@override
int get hashCode {
    return Object.hash(runtimeType,id,orderCode,vesselName,voyageNo,partnerName,warehouseName,direction,weighedKg,plannedKg,overloadKg,deviationWarningKg,updatedAt);
}

@override
String toString() {
    return 'ActivePlan(id: $id, orderCode: $orderCode, vesselName: $vesselName, voyageNo: $voyageNo, partnerName: $partnerName, warehouseName: $warehouseName, direction: $direction, weighedKg: $weighedKg, plannedKg: $plannedKg, overloadKg: $overloadKg, deviationWarningKg: $deviationWarningKg, updatedAt: $updatedAt)';
}


}

/// @nodoc
abstract mixin class _$ActivePlanCopyWith<$Res> implements $ActivePlanCopyWith<$Res> {
  factory _$ActivePlanCopyWith(_ActivePlan value, $Res Function(_ActivePlan) _then) = __$ActivePlanCopyWithImpl;
@override @useResult
$Res call({
 int id, String orderCode, String vesselName, String voyageNo, String partnerName, String warehouseName, PlanDirection direction, double weighedKg, double plannedKg, double overloadKg, double deviationWarningKg, DateTime? updatedAt
});




}
/// @nodoc
class __$ActivePlanCopyWithImpl<$Res>
    implements _$ActivePlanCopyWith<$Res> {
  __$ActivePlanCopyWithImpl(this._self, this._then);

  final _ActivePlan _self;
  final $Res Function(_ActivePlan) _then;

/// Create a copy of ActivePlan
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? orderCode = null,Object? vesselName = null,Object? voyageNo = null,Object? partnerName = null,Object? warehouseName = null,Object? direction = null,Object? weighedKg = null,Object? plannedKg = null,Object? overloadKg = null,Object? deviationWarningKg = null,Object? updatedAt = freezed,}) {
  return _then(_ActivePlan(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,orderCode: null == orderCode ? _self.orderCode : orderCode // ignore: cast_nullable_to_non_nullable
as String,vesselName: null == vesselName ? _self.vesselName : vesselName // ignore: cast_nullable_to_non_nullable
as String,voyageNo: null == voyageNo ? _self.voyageNo : voyageNo // ignore: cast_nullable_to_non_nullable
as String,partnerName: null == partnerName ? _self.partnerName : partnerName // ignore: cast_nullable_to_non_nullable
as String,warehouseName: null == warehouseName ? _self.warehouseName : warehouseName // ignore: cast_nullable_to_non_nullable
as String,direction: null == direction ? _self.direction : direction // ignore: cast_nullable_to_non_nullable
as PlanDirection,weighedKg: null == weighedKg ? _self.weighedKg : weighedKg // ignore: cast_nullable_to_non_nullable
as double,plannedKg: null == plannedKg ? _self.plannedKg : plannedKg // ignore: cast_nullable_to_non_nullable
as double,overloadKg: null == overloadKg ? _self.overloadKg : overloadKg // ignore: cast_nullable_to_non_nullable
as double,deviationWarningKg: null == deviationWarningKg ? _self.deviationWarningKg : deviationWarningKg // ignore: cast_nullable_to_non_nullable
as double,updatedAt: freezed == updatedAt ? _self.updatedAt : updatedAt // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}


}

/// @nodoc
mixin _$OperationalAlert {

 String get id; AlertSeverity get severity; AlertType get type; String get title; String get description; String get referenceCode; String get warehouseName; DateTime? get createdAt;
/// Create a copy of OperationalAlert
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$OperationalAlertCopyWith<OperationalAlert> get copyWith => _$OperationalAlertCopyWithImpl<OperationalAlert>(this as OperationalAlert, _$identity);



@override
bool operator ==(Object other) {
  final _this = this as OperationalAlert;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is OperationalAlert&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.severity, _this.severity) || other.severity == _this.severity)&&(identical(other.type, _this.type) || other.type == _this.type)&&(identical(other.title, _this.title) || other.title == _this.title)&&(identical(other.description, _this.description) || other.description == _this.description)&&(identical(other.referenceCode, _this.referenceCode) || other.referenceCode == _this.referenceCode)&&(identical(other.warehouseName, _this.warehouseName) || other.warehouseName == _this.warehouseName)&&(identical(other.createdAt, _this.createdAt) || other.createdAt == _this.createdAt));
}


@override
int get hashCode {
  final _this = this as OperationalAlert;
  return Object.hash(runtimeType,_this.id,_this.severity,_this.type,_this.title,_this.description,_this.referenceCode,_this.warehouseName,_this.createdAt);
}

@override
String toString() {
  final _this = this as OperationalAlert;
  return 'OperationalAlert(id: ${_this.id}, severity: ${_this.severity}, type: ${_this.type}, title: ${_this.title}, description: ${_this.description}, referenceCode: ${_this.referenceCode}, warehouseName: ${_this.warehouseName}, createdAt: ${_this.createdAt})';
}


}

/// @nodoc
abstract mixin class $OperationalAlertCopyWith<$Res>  {
  factory $OperationalAlertCopyWith(OperationalAlert value, $Res Function(OperationalAlert) _then) = _$OperationalAlertCopyWithImpl;
@useResult
$Res call({
 String id, AlertSeverity severity, AlertType type, String title, String description, String referenceCode, String warehouseName, DateTime? createdAt
});




}
/// @nodoc
class _$OperationalAlertCopyWithImpl<$Res>
    implements $OperationalAlertCopyWith<$Res> {
  _$OperationalAlertCopyWithImpl(this._self, this._then);

  final OperationalAlert _self;
  final $Res Function(OperationalAlert) _then;

/// Create a copy of OperationalAlert
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? severity = null,Object? type = null,Object? title = null,Object? description = null,Object? referenceCode = null,Object? warehouseName = null,Object? createdAt = freezed,}) {
  return _then(OperationalAlert(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,severity: null == severity ? _self.severity : severity // ignore: cast_nullable_to_non_nullable
as AlertSeverity,type: null == type ? _self.type : type // ignore: cast_nullable_to_non_nullable
as AlertType,title: null == title ? _self.title : title // ignore: cast_nullable_to_non_nullable
as String,description: null == description ? _self.description : description // ignore: cast_nullable_to_non_nullable
as String,referenceCode: null == referenceCode ? _self.referenceCode : referenceCode // ignore: cast_nullable_to_non_nullable
as String,warehouseName: null == warehouseName ? _self.warehouseName : warehouseName // ignore: cast_nullable_to_non_nullable
as String,createdAt: freezed == createdAt ? _self.createdAt : createdAt // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}

}


/// Adds pattern-matching-related methods to [OperationalAlert].
extension OperationalAlertPatterns on OperationalAlert {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _OperationalAlert value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _OperationalAlert() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _OperationalAlert value)  $default,){
final _that = this;
switch (_that) {
case _OperationalAlert():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _OperationalAlert value)?  $default,){
final _that = this;
switch (_that) {
case _OperationalAlert() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String id,  AlertSeverity severity,  AlertType type,  String title,  String description,  String referenceCode,  String warehouseName,  DateTime? createdAt)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _OperationalAlert() when $default != null:
return $default(_that.id,_that.severity,_that.type,_that.title,_that.description,_that.referenceCode,_that.warehouseName,_that.createdAt);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String id,  AlertSeverity severity,  AlertType type,  String title,  String description,  String referenceCode,  String warehouseName,  DateTime? createdAt)  $default,) {final _that = this;
switch (_that) {
case _OperationalAlert():
return $default(_that.id,_that.severity,_that.type,_that.title,_that.description,_that.referenceCode,_that.warehouseName,_that.createdAt);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String id,  AlertSeverity severity,  AlertType type,  String title,  String description,  String referenceCode,  String warehouseName,  DateTime? createdAt)?  $default,) {final _that = this;
switch (_that) {
case _OperationalAlert() when $default != null:
return $default(_that.id,_that.severity,_that.type,_that.title,_that.description,_that.referenceCode,_that.warehouseName,_that.createdAt);case _:
  return null;

}
}

}

/// @nodoc


class _OperationalAlert implements OperationalAlert {
  const _OperationalAlert({required this.id, required this.severity, required this.type, required this.title, required this.description, required this.referenceCode, required this.warehouseName, this.createdAt});
  

@override final  String id;
@override final  AlertSeverity severity;
@override final  AlertType type;
@override final  String title;
@override final  String description;
@override final  String referenceCode;
@override final  String warehouseName;
@override final  DateTime? createdAt;

/// Create a copy of OperationalAlert
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$OperationalAlertCopyWith<_OperationalAlert> get copyWith => __$OperationalAlertCopyWithImpl<_OperationalAlert>(this, _$identity);



@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _OperationalAlert&&(identical(other.id, id) || other.id == id)&&(identical(other.severity, severity) || other.severity == severity)&&(identical(other.type, type) || other.type == type)&&(identical(other.title, title) || other.title == title)&&(identical(other.description, description) || other.description == description)&&(identical(other.referenceCode, referenceCode) || other.referenceCode == referenceCode)&&(identical(other.warehouseName, warehouseName) || other.warehouseName == warehouseName)&&(identical(other.createdAt, createdAt) || other.createdAt == createdAt));
}


@override
int get hashCode {
    return Object.hash(runtimeType,id,severity,type,title,description,referenceCode,warehouseName,createdAt);
}

@override
String toString() {
    return 'OperationalAlert(id: $id, severity: $severity, type: $type, title: $title, description: $description, referenceCode: $referenceCode, warehouseName: $warehouseName, createdAt: $createdAt)';
}


}

/// @nodoc
abstract mixin class _$OperationalAlertCopyWith<$Res> implements $OperationalAlertCopyWith<$Res> {
  factory _$OperationalAlertCopyWith(_OperationalAlert value, $Res Function(_OperationalAlert) _then) = __$OperationalAlertCopyWithImpl;
@override @useResult
$Res call({
 String id, AlertSeverity severity, AlertType type, String title, String description, String referenceCode, String warehouseName, DateTime? createdAt
});




}
/// @nodoc
class __$OperationalAlertCopyWithImpl<$Res>
    implements _$OperationalAlertCopyWith<$Res> {
  __$OperationalAlertCopyWithImpl(this._self, this._then);

  final _OperationalAlert _self;
  final $Res Function(_OperationalAlert) _then;

/// Create a copy of OperationalAlert
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? severity = null,Object? type = null,Object? title = null,Object? description = null,Object? referenceCode = null,Object? warehouseName = null,Object? createdAt = freezed,}) {
  return _then(_OperationalAlert(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as String,severity: null == severity ? _self.severity : severity // ignore: cast_nullable_to_non_nullable
as AlertSeverity,type: null == type ? _self.type : type // ignore: cast_nullable_to_non_nullable
as AlertType,title: null == title ? _self.title : title // ignore: cast_nullable_to_non_nullable
as String,description: null == description ? _self.description : description // ignore: cast_nullable_to_non_nullable
as String,referenceCode: null == referenceCode ? _self.referenceCode : referenceCode // ignore: cast_nullable_to_non_nullable
as String,warehouseName: null == warehouseName ? _self.warehouseName : warehouseName // ignore: cast_nullable_to_non_nullable
as String,createdAt: freezed == createdAt ? _self.createdAt : createdAt // ignore: cast_nullable_to_non_nullable
as DateTime?,
  ));
}


}

// dart format on

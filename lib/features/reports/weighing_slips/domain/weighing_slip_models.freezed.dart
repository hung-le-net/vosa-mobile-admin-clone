// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'weighing_slip_models.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;
/// @nodoc
mixin _$WeighingSlipFilter {

 String get slipNumber; int? get planId; int? get warehouseId; int? get goodId; int? get partnerId; int? get direction; int? get inputMode; DateTime get startDate; DateTime get endDate;
/// Create a copy of WeighingSlipFilter
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$WeighingSlipFilterCopyWith<WeighingSlipFilter> get copyWith => _$WeighingSlipFilterCopyWithImpl<WeighingSlipFilter>(this as WeighingSlipFilter, _$identity);



@override
bool operator ==(Object other) {
  final _this = this as WeighingSlipFilter;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is WeighingSlipFilter&&(identical(other.slipNumber, _this.slipNumber) || other.slipNumber == _this.slipNumber)&&(identical(other.planId, _this.planId) || other.planId == _this.planId)&&(identical(other.warehouseId, _this.warehouseId) || other.warehouseId == _this.warehouseId)&&(identical(other.goodId, _this.goodId) || other.goodId == _this.goodId)&&(identical(other.partnerId, _this.partnerId) || other.partnerId == _this.partnerId)&&(identical(other.direction, _this.direction) || other.direction == _this.direction)&&(identical(other.inputMode, _this.inputMode) || other.inputMode == _this.inputMode)&&(identical(other.startDate, _this.startDate) || other.startDate == _this.startDate)&&(identical(other.endDate, _this.endDate) || other.endDate == _this.endDate));
}


@override
int get hashCode {
  final _this = this as WeighingSlipFilter;
  return Object.hash(runtimeType,_this.slipNumber,_this.planId,_this.warehouseId,_this.goodId,_this.partnerId,_this.direction,_this.inputMode,_this.startDate,_this.endDate);
}

@override
String toString() {
  final _this = this as WeighingSlipFilter;
  return 'WeighingSlipFilter(slipNumber: ${_this.slipNumber}, planId: ${_this.planId}, warehouseId: ${_this.warehouseId}, goodId: ${_this.goodId}, partnerId: ${_this.partnerId}, direction: ${_this.direction}, inputMode: ${_this.inputMode}, startDate: ${_this.startDate}, endDate: ${_this.endDate})';
}


}

/// @nodoc
abstract mixin class $WeighingSlipFilterCopyWith<$Res>  {
  factory $WeighingSlipFilterCopyWith(WeighingSlipFilter value, $Res Function(WeighingSlipFilter) _then) = _$WeighingSlipFilterCopyWithImpl;
@useResult
$Res call({
 String slipNumber, int? planId, int? warehouseId, int? goodId, int? partnerId, int? direction, int? inputMode, DateTime startDate, DateTime endDate
});




}
/// @nodoc
class _$WeighingSlipFilterCopyWithImpl<$Res>
    implements $WeighingSlipFilterCopyWith<$Res> {
  _$WeighingSlipFilterCopyWithImpl(this._self, this._then);

  final WeighingSlipFilter _self;
  final $Res Function(WeighingSlipFilter) _then;

/// Create a copy of WeighingSlipFilter
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? slipNumber = null,Object? planId = freezed,Object? warehouseId = freezed,Object? goodId = freezed,Object? partnerId = freezed,Object? direction = freezed,Object? inputMode = freezed,Object? startDate = null,Object? endDate = null,}) {
  return _then(WeighingSlipFilter(
slipNumber: null == slipNumber ? _self.slipNumber : slipNumber // ignore: cast_nullable_to_non_nullable
as String,planId: freezed == planId ? _self.planId : planId // ignore: cast_nullable_to_non_nullable
as int?,warehouseId: freezed == warehouseId ? _self.warehouseId : warehouseId // ignore: cast_nullable_to_non_nullable
as int?,goodId: freezed == goodId ? _self.goodId : goodId // ignore: cast_nullable_to_non_nullable
as int?,partnerId: freezed == partnerId ? _self.partnerId : partnerId // ignore: cast_nullable_to_non_nullable
as int?,direction: freezed == direction ? _self.direction : direction // ignore: cast_nullable_to_non_nullable
as int?,inputMode: freezed == inputMode ? _self.inputMode : inputMode // ignore: cast_nullable_to_non_nullable
as int?,startDate: null == startDate ? _self.startDate : startDate // ignore: cast_nullable_to_non_nullable
as DateTime,endDate: null == endDate ? _self.endDate : endDate // ignore: cast_nullable_to_non_nullable
as DateTime,
  ));
}

}


/// Adds pattern-matching-related methods to [WeighingSlipFilter].
extension WeighingSlipFilterPatterns on WeighingSlipFilter {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _WeighingSlipFilter value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _WeighingSlipFilter() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _WeighingSlipFilter value)  $default,){
final _that = this;
switch (_that) {
case _WeighingSlipFilter():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _WeighingSlipFilter value)?  $default,){
final _that = this;
switch (_that) {
case _WeighingSlipFilter() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String slipNumber,  int? planId,  int? warehouseId,  int? goodId,  int? partnerId,  int? direction,  int? inputMode,  DateTime startDate,  DateTime endDate)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _WeighingSlipFilter() when $default != null:
return $default(_that.slipNumber,_that.planId,_that.warehouseId,_that.goodId,_that.partnerId,_that.direction,_that.inputMode,_that.startDate,_that.endDate);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String slipNumber,  int? planId,  int? warehouseId,  int? goodId,  int? partnerId,  int? direction,  int? inputMode,  DateTime startDate,  DateTime endDate)  $default,) {final _that = this;
switch (_that) {
case _WeighingSlipFilter():
return $default(_that.slipNumber,_that.planId,_that.warehouseId,_that.goodId,_that.partnerId,_that.direction,_that.inputMode,_that.startDate,_that.endDate);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String slipNumber,  int? planId,  int? warehouseId,  int? goodId,  int? partnerId,  int? direction,  int? inputMode,  DateTime startDate,  DateTime endDate)?  $default,) {final _that = this;
switch (_that) {
case _WeighingSlipFilter() when $default != null:
return $default(_that.slipNumber,_that.planId,_that.warehouseId,_that.goodId,_that.partnerId,_that.direction,_that.inputMode,_that.startDate,_that.endDate);case _:
  return null;

}
}

}

/// @nodoc


class _WeighingSlipFilter implements WeighingSlipFilter {
  const _WeighingSlipFilter({this.slipNumber = '', this.planId, this.warehouseId, this.goodId, this.partnerId, this.direction, this.inputMode, required this.startDate, required this.endDate});
  

@override@JsonKey() final  String slipNumber;
@override final  int? planId;
@override final  int? warehouseId;
@override final  int? goodId;
@override final  int? partnerId;
@override final  int? direction;
@override final  int? inputMode;
@override final  DateTime startDate;
@override final  DateTime endDate;

/// Create a copy of WeighingSlipFilter
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$WeighingSlipFilterCopyWith<_WeighingSlipFilter> get copyWith => __$WeighingSlipFilterCopyWithImpl<_WeighingSlipFilter>(this, _$identity);



@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _WeighingSlipFilter&&(identical(other.slipNumber, slipNumber) || other.slipNumber == slipNumber)&&(identical(other.planId, planId) || other.planId == planId)&&(identical(other.warehouseId, warehouseId) || other.warehouseId == warehouseId)&&(identical(other.goodId, goodId) || other.goodId == goodId)&&(identical(other.partnerId, partnerId) || other.partnerId == partnerId)&&(identical(other.direction, direction) || other.direction == direction)&&(identical(other.inputMode, inputMode) || other.inputMode == inputMode)&&(identical(other.startDate, startDate) || other.startDate == startDate)&&(identical(other.endDate, endDate) || other.endDate == endDate));
}


@override
int get hashCode {
    return Object.hash(runtimeType,slipNumber,planId,warehouseId,goodId,partnerId,direction,inputMode,startDate,endDate);
}

@override
String toString() {
    return 'WeighingSlipFilter(slipNumber: $slipNumber, planId: $planId, warehouseId: $warehouseId, goodId: $goodId, partnerId: $partnerId, direction: $direction, inputMode: $inputMode, startDate: $startDate, endDate: $endDate)';
}


}

/// @nodoc
abstract mixin class _$WeighingSlipFilterCopyWith<$Res> implements $WeighingSlipFilterCopyWith<$Res> {
  factory _$WeighingSlipFilterCopyWith(_WeighingSlipFilter value, $Res Function(_WeighingSlipFilter) _then) = __$WeighingSlipFilterCopyWithImpl;
@override @useResult
$Res call({
 String slipNumber, int? planId, int? warehouseId, int? goodId, int? partnerId, int? direction, int? inputMode, DateTime startDate, DateTime endDate
});




}
/// @nodoc
class __$WeighingSlipFilterCopyWithImpl<$Res>
    implements _$WeighingSlipFilterCopyWith<$Res> {
  __$WeighingSlipFilterCopyWithImpl(this._self, this._then);

  final _WeighingSlipFilter _self;
  final $Res Function(_WeighingSlipFilter) _then;

/// Create a copy of WeighingSlipFilter
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? slipNumber = null,Object? planId = freezed,Object? warehouseId = freezed,Object? goodId = freezed,Object? partnerId = freezed,Object? direction = freezed,Object? inputMode = freezed,Object? startDate = null,Object? endDate = null,}) {
  return _then(_WeighingSlipFilter(
slipNumber: null == slipNumber ? _self.slipNumber : slipNumber // ignore: cast_nullable_to_non_nullable
as String,planId: freezed == planId ? _self.planId : planId // ignore: cast_nullable_to_non_nullable
as int?,warehouseId: freezed == warehouseId ? _self.warehouseId : warehouseId // ignore: cast_nullable_to_non_nullable
as int?,goodId: freezed == goodId ? _self.goodId : goodId // ignore: cast_nullable_to_non_nullable
as int?,partnerId: freezed == partnerId ? _self.partnerId : partnerId // ignore: cast_nullable_to_non_nullable
as int?,direction: freezed == direction ? _self.direction : direction // ignore: cast_nullable_to_non_nullable
as int?,inputMode: freezed == inputMode ? _self.inputMode : inputMode // ignore: cast_nullable_to_non_nullable
as int?,startDate: null == startDate ? _self.startDate : startDate // ignore: cast_nullable_to_non_nullable
as DateTime,endDate: null == endDate ? _self.endDate : endDate // ignore: cast_nullable_to_non_nullable
as DateTime,
  ));
}


}

/// @nodoc
mixin _$WeighingSlip {

 int get id; String get slipNumber; String? get ro; String? get bol; String? get declarationNumber; String? get orderCode; String? get vesselName; String? get voyageNo; String? get bargeName; String? get weighingStationName; String? get carPlate; String? get sealNumber; String? get driverName; String? get warehouseName; String? get partnerName; String? get goodName; String? get goodQualityName; int get direction; int get inputMode; DateTime? get dateIn; DateTime? get dateOut; DateTime? get weighingDate; double get grossWeightKg; double get tareWeightKg; double get packagingNum; double get packagingUnitWeightKg; double get netWeightKg; double get deliveredKg; double? get serverTotalWeightKg; double? get serverPackagingTareKg; double? get serverDifferenceKg;
/// Create a copy of WeighingSlip
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$WeighingSlipCopyWith<WeighingSlip> get copyWith => _$WeighingSlipCopyWithImpl<WeighingSlip>(this as WeighingSlip, _$identity);



@override
bool operator ==(Object other) {
  final _this = this as WeighingSlip;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is WeighingSlip&&(identical(other.id, _this.id) || other.id == _this.id)&&(identical(other.slipNumber, _this.slipNumber) || other.slipNumber == _this.slipNumber)&&(identical(other.ro, _this.ro) || other.ro == _this.ro)&&(identical(other.bol, _this.bol) || other.bol == _this.bol)&&(identical(other.declarationNumber, _this.declarationNumber) || other.declarationNumber == _this.declarationNumber)&&(identical(other.orderCode, _this.orderCode) || other.orderCode == _this.orderCode)&&(identical(other.vesselName, _this.vesselName) || other.vesselName == _this.vesselName)&&(identical(other.voyageNo, _this.voyageNo) || other.voyageNo == _this.voyageNo)&&(identical(other.bargeName, _this.bargeName) || other.bargeName == _this.bargeName)&&(identical(other.weighingStationName, _this.weighingStationName) || other.weighingStationName == _this.weighingStationName)&&(identical(other.carPlate, _this.carPlate) || other.carPlate == _this.carPlate)&&(identical(other.sealNumber, _this.sealNumber) || other.sealNumber == _this.sealNumber)&&(identical(other.driverName, _this.driverName) || other.driverName == _this.driverName)&&(identical(other.warehouseName, _this.warehouseName) || other.warehouseName == _this.warehouseName)&&(identical(other.partnerName, _this.partnerName) || other.partnerName == _this.partnerName)&&(identical(other.goodName, _this.goodName) || other.goodName == _this.goodName)&&(identical(other.goodQualityName, _this.goodQualityName) || other.goodQualityName == _this.goodQualityName)&&(identical(other.direction, _this.direction) || other.direction == _this.direction)&&(identical(other.inputMode, _this.inputMode) || other.inputMode == _this.inputMode)&&(identical(other.dateIn, _this.dateIn) || other.dateIn == _this.dateIn)&&(identical(other.dateOut, _this.dateOut) || other.dateOut == _this.dateOut)&&(identical(other.weighingDate, _this.weighingDate) || other.weighingDate == _this.weighingDate)&&(identical(other.grossWeightKg, _this.grossWeightKg) || other.grossWeightKg == _this.grossWeightKg)&&(identical(other.tareWeightKg, _this.tareWeightKg) || other.tareWeightKg == _this.tareWeightKg)&&(identical(other.packagingNum, _this.packagingNum) || other.packagingNum == _this.packagingNum)&&(identical(other.packagingUnitWeightKg, _this.packagingUnitWeightKg) || other.packagingUnitWeightKg == _this.packagingUnitWeightKg)&&(identical(other.netWeightKg, _this.netWeightKg) || other.netWeightKg == _this.netWeightKg)&&(identical(other.deliveredKg, _this.deliveredKg) || other.deliveredKg == _this.deliveredKg)&&(identical(other.serverTotalWeightKg, _this.serverTotalWeightKg) || other.serverTotalWeightKg == _this.serverTotalWeightKg)&&(identical(other.serverPackagingTareKg, _this.serverPackagingTareKg) || other.serverPackagingTareKg == _this.serverPackagingTareKg)&&(identical(other.serverDifferenceKg, _this.serverDifferenceKg) || other.serverDifferenceKg == _this.serverDifferenceKg));
}


@override
int get hashCode {
  final _this = this as WeighingSlip;
  return Object.hashAll([runtimeType,_this.id,_this.slipNumber,_this.ro,_this.bol,_this.declarationNumber,_this.orderCode,_this.vesselName,_this.voyageNo,_this.bargeName,_this.weighingStationName,_this.carPlate,_this.sealNumber,_this.driverName,_this.warehouseName,_this.partnerName,_this.goodName,_this.goodQualityName,_this.direction,_this.inputMode,_this.dateIn,_this.dateOut,_this.weighingDate,_this.grossWeightKg,_this.tareWeightKg,_this.packagingNum,_this.packagingUnitWeightKg,_this.netWeightKg,_this.deliveredKg,_this.serverTotalWeightKg,_this.serverPackagingTareKg,_this.serverDifferenceKg]);
}

@override
String toString() {
  final _this = this as WeighingSlip;
  return 'WeighingSlip(id: ${_this.id}, slipNumber: ${_this.slipNumber}, ro: ${_this.ro}, bol: ${_this.bol}, declarationNumber: ${_this.declarationNumber}, orderCode: ${_this.orderCode}, vesselName: ${_this.vesselName}, voyageNo: ${_this.voyageNo}, bargeName: ${_this.bargeName}, weighingStationName: ${_this.weighingStationName}, carPlate: ${_this.carPlate}, sealNumber: ${_this.sealNumber}, driverName: ${_this.driverName}, warehouseName: ${_this.warehouseName}, partnerName: ${_this.partnerName}, goodName: ${_this.goodName}, goodQualityName: ${_this.goodQualityName}, direction: ${_this.direction}, inputMode: ${_this.inputMode}, dateIn: ${_this.dateIn}, dateOut: ${_this.dateOut}, weighingDate: ${_this.weighingDate}, grossWeightKg: ${_this.grossWeightKg}, tareWeightKg: ${_this.tareWeightKg}, packagingNum: ${_this.packagingNum}, packagingUnitWeightKg: ${_this.packagingUnitWeightKg}, netWeightKg: ${_this.netWeightKg}, deliveredKg: ${_this.deliveredKg}, serverTotalWeightKg: ${_this.serverTotalWeightKg}, serverPackagingTareKg: ${_this.serverPackagingTareKg}, serverDifferenceKg: ${_this.serverDifferenceKg})';
}


}

/// @nodoc
abstract mixin class $WeighingSlipCopyWith<$Res>  {
  factory $WeighingSlipCopyWith(WeighingSlip value, $Res Function(WeighingSlip) _then) = _$WeighingSlipCopyWithImpl;
@useResult
$Res call({
 int id, String slipNumber, String? ro, String? bol, String? declarationNumber, String? orderCode, String? vesselName, String? voyageNo, String? bargeName, String? weighingStationName, String? carPlate, String? sealNumber, String? driverName, String? warehouseName, String? partnerName, String? goodName, String? goodQualityName, int direction, int inputMode, DateTime? dateIn, DateTime? dateOut, DateTime? weighingDate, double grossWeightKg, double tareWeightKg, double packagingNum, double packagingUnitWeightKg, double netWeightKg, double deliveredKg, double? serverTotalWeightKg, double? serverPackagingTareKg, double? serverDifferenceKg
});




}
/// @nodoc
class _$WeighingSlipCopyWithImpl<$Res>
    implements $WeighingSlipCopyWith<$Res> {
  _$WeighingSlipCopyWithImpl(this._self, this._then);

  final WeighingSlip _self;
  final $Res Function(WeighingSlip) _then;

/// Create a copy of WeighingSlip
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? id = null,Object? slipNumber = null,Object? ro = freezed,Object? bol = freezed,Object? declarationNumber = freezed,Object? orderCode = freezed,Object? vesselName = freezed,Object? voyageNo = freezed,Object? bargeName = freezed,Object? weighingStationName = freezed,Object? carPlate = freezed,Object? sealNumber = freezed,Object? driverName = freezed,Object? warehouseName = freezed,Object? partnerName = freezed,Object? goodName = freezed,Object? goodQualityName = freezed,Object? direction = null,Object? inputMode = null,Object? dateIn = freezed,Object? dateOut = freezed,Object? weighingDate = freezed,Object? grossWeightKg = null,Object? tareWeightKg = null,Object? packagingNum = null,Object? packagingUnitWeightKg = null,Object? netWeightKg = null,Object? deliveredKg = null,Object? serverTotalWeightKg = freezed,Object? serverPackagingTareKg = freezed,Object? serverDifferenceKg = freezed,}) {
  return _then(WeighingSlip(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,slipNumber: null == slipNumber ? _self.slipNumber : slipNumber // ignore: cast_nullable_to_non_nullable
as String,ro: freezed == ro ? _self.ro : ro // ignore: cast_nullable_to_non_nullable
as String?,bol: freezed == bol ? _self.bol : bol // ignore: cast_nullable_to_non_nullable
as String?,declarationNumber: freezed == declarationNumber ? _self.declarationNumber : declarationNumber // ignore: cast_nullable_to_non_nullable
as String?,orderCode: freezed == orderCode ? _self.orderCode : orderCode // ignore: cast_nullable_to_non_nullable
as String?,vesselName: freezed == vesselName ? _self.vesselName : vesselName // ignore: cast_nullable_to_non_nullable
as String?,voyageNo: freezed == voyageNo ? _self.voyageNo : voyageNo // ignore: cast_nullable_to_non_nullable
as String?,bargeName: freezed == bargeName ? _self.bargeName : bargeName // ignore: cast_nullable_to_non_nullable
as String?,weighingStationName: freezed == weighingStationName ? _self.weighingStationName : weighingStationName // ignore: cast_nullable_to_non_nullable
as String?,carPlate: freezed == carPlate ? _self.carPlate : carPlate // ignore: cast_nullable_to_non_nullable
as String?,sealNumber: freezed == sealNumber ? _self.sealNumber : sealNumber // ignore: cast_nullable_to_non_nullable
as String?,driverName: freezed == driverName ? _self.driverName : driverName // ignore: cast_nullable_to_non_nullable
as String?,warehouseName: freezed == warehouseName ? _self.warehouseName : warehouseName // ignore: cast_nullable_to_non_nullable
as String?,partnerName: freezed == partnerName ? _self.partnerName : partnerName // ignore: cast_nullable_to_non_nullable
as String?,goodName: freezed == goodName ? _self.goodName : goodName // ignore: cast_nullable_to_non_nullable
as String?,goodQualityName: freezed == goodQualityName ? _self.goodQualityName : goodQualityName // ignore: cast_nullable_to_non_nullable
as String?,direction: null == direction ? _self.direction : direction // ignore: cast_nullable_to_non_nullable
as int,inputMode: null == inputMode ? _self.inputMode : inputMode // ignore: cast_nullable_to_non_nullable
as int,dateIn: freezed == dateIn ? _self.dateIn : dateIn // ignore: cast_nullable_to_non_nullable
as DateTime?,dateOut: freezed == dateOut ? _self.dateOut : dateOut // ignore: cast_nullable_to_non_nullable
as DateTime?,weighingDate: freezed == weighingDate ? _self.weighingDate : weighingDate // ignore: cast_nullable_to_non_nullable
as DateTime?,grossWeightKg: null == grossWeightKg ? _self.grossWeightKg : grossWeightKg // ignore: cast_nullable_to_non_nullable
as double,tareWeightKg: null == tareWeightKg ? _self.tareWeightKg : tareWeightKg // ignore: cast_nullable_to_non_nullable
as double,packagingNum: null == packagingNum ? _self.packagingNum : packagingNum // ignore: cast_nullable_to_non_nullable
as double,packagingUnitWeightKg: null == packagingUnitWeightKg ? _self.packagingUnitWeightKg : packagingUnitWeightKg // ignore: cast_nullable_to_non_nullable
as double,netWeightKg: null == netWeightKg ? _self.netWeightKg : netWeightKg // ignore: cast_nullable_to_non_nullable
as double,deliveredKg: null == deliveredKg ? _self.deliveredKg : deliveredKg // ignore: cast_nullable_to_non_nullable
as double,serverTotalWeightKg: freezed == serverTotalWeightKg ? _self.serverTotalWeightKg : serverTotalWeightKg // ignore: cast_nullable_to_non_nullable
as double?,serverPackagingTareKg: freezed == serverPackagingTareKg ? _self.serverPackagingTareKg : serverPackagingTareKg // ignore: cast_nullable_to_non_nullable
as double?,serverDifferenceKg: freezed == serverDifferenceKg ? _self.serverDifferenceKg : serverDifferenceKg // ignore: cast_nullable_to_non_nullable
as double?,
  ));
}

}


/// Adds pattern-matching-related methods to [WeighingSlip].
extension WeighingSlipPatterns on WeighingSlip {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _WeighingSlip value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _WeighingSlip() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _WeighingSlip value)  $default,){
final _that = this;
switch (_that) {
case _WeighingSlip():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _WeighingSlip value)?  $default,){
final _that = this;
switch (_that) {
case _WeighingSlip() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( int id,  String slipNumber,  String? ro,  String? bol,  String? declarationNumber,  String? orderCode,  String? vesselName,  String? voyageNo,  String? bargeName,  String? weighingStationName,  String? carPlate,  String? sealNumber,  String? driverName,  String? warehouseName,  String? partnerName,  String? goodName,  String? goodQualityName,  int direction,  int inputMode,  DateTime? dateIn,  DateTime? dateOut,  DateTime? weighingDate,  double grossWeightKg,  double tareWeightKg,  double packagingNum,  double packagingUnitWeightKg,  double netWeightKg,  double deliveredKg,  double? serverTotalWeightKg,  double? serverPackagingTareKg,  double? serverDifferenceKg)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _WeighingSlip() when $default != null:
return $default(_that.id,_that.slipNumber,_that.ro,_that.bol,_that.declarationNumber,_that.orderCode,_that.vesselName,_that.voyageNo,_that.bargeName,_that.weighingStationName,_that.carPlate,_that.sealNumber,_that.driverName,_that.warehouseName,_that.partnerName,_that.goodName,_that.goodQualityName,_that.direction,_that.inputMode,_that.dateIn,_that.dateOut,_that.weighingDate,_that.grossWeightKg,_that.tareWeightKg,_that.packagingNum,_that.packagingUnitWeightKg,_that.netWeightKg,_that.deliveredKg,_that.serverTotalWeightKg,_that.serverPackagingTareKg,_that.serverDifferenceKg);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( int id,  String slipNumber,  String? ro,  String? bol,  String? declarationNumber,  String? orderCode,  String? vesselName,  String? voyageNo,  String? bargeName,  String? weighingStationName,  String? carPlate,  String? sealNumber,  String? driverName,  String? warehouseName,  String? partnerName,  String? goodName,  String? goodQualityName,  int direction,  int inputMode,  DateTime? dateIn,  DateTime? dateOut,  DateTime? weighingDate,  double grossWeightKg,  double tareWeightKg,  double packagingNum,  double packagingUnitWeightKg,  double netWeightKg,  double deliveredKg,  double? serverTotalWeightKg,  double? serverPackagingTareKg,  double? serverDifferenceKg)  $default,) {final _that = this;
switch (_that) {
case _WeighingSlip():
return $default(_that.id,_that.slipNumber,_that.ro,_that.bol,_that.declarationNumber,_that.orderCode,_that.vesselName,_that.voyageNo,_that.bargeName,_that.weighingStationName,_that.carPlate,_that.sealNumber,_that.driverName,_that.warehouseName,_that.partnerName,_that.goodName,_that.goodQualityName,_that.direction,_that.inputMode,_that.dateIn,_that.dateOut,_that.weighingDate,_that.grossWeightKg,_that.tareWeightKg,_that.packagingNum,_that.packagingUnitWeightKg,_that.netWeightKg,_that.deliveredKg,_that.serverTotalWeightKg,_that.serverPackagingTareKg,_that.serverDifferenceKg);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( int id,  String slipNumber,  String? ro,  String? bol,  String? declarationNumber,  String? orderCode,  String? vesselName,  String? voyageNo,  String? bargeName,  String? weighingStationName,  String? carPlate,  String? sealNumber,  String? driverName,  String? warehouseName,  String? partnerName,  String? goodName,  String? goodQualityName,  int direction,  int inputMode,  DateTime? dateIn,  DateTime? dateOut,  DateTime? weighingDate,  double grossWeightKg,  double tareWeightKg,  double packagingNum,  double packagingUnitWeightKg,  double netWeightKg,  double deliveredKg,  double? serverTotalWeightKg,  double? serverPackagingTareKg,  double? serverDifferenceKg)?  $default,) {final _that = this;
switch (_that) {
case _WeighingSlip() when $default != null:
return $default(_that.id,_that.slipNumber,_that.ro,_that.bol,_that.declarationNumber,_that.orderCode,_that.vesselName,_that.voyageNo,_that.bargeName,_that.weighingStationName,_that.carPlate,_that.sealNumber,_that.driverName,_that.warehouseName,_that.partnerName,_that.goodName,_that.goodQualityName,_that.direction,_that.inputMode,_that.dateIn,_that.dateOut,_that.weighingDate,_that.grossWeightKg,_that.tareWeightKg,_that.packagingNum,_that.packagingUnitWeightKg,_that.netWeightKg,_that.deliveredKg,_that.serverTotalWeightKg,_that.serverPackagingTareKg,_that.serverDifferenceKg);case _:
  return null;

}
}

}

/// @nodoc


class _WeighingSlip extends WeighingSlip {
  const _WeighingSlip({required this.id, required this.slipNumber, this.ro, this.bol, this.declarationNumber, this.orderCode, this.vesselName, this.voyageNo, this.bargeName, this.weighingStationName, this.carPlate, this.sealNumber, this.driverName, this.warehouseName, this.partnerName, this.goodName, this.goodQualityName, this.direction = 1, this.inputMode = 1, this.dateIn, this.dateOut, this.weighingDate, this.grossWeightKg = 0, this.tareWeightKg = 0, this.packagingNum = 0, this.packagingUnitWeightKg = 0, this.netWeightKg = 0, this.deliveredKg = 0, this.serverTotalWeightKg, this.serverPackagingTareKg, this.serverDifferenceKg}): super._();
  

@override final  int id;
@override final  String slipNumber;
@override final  String? ro;
@override final  String? bol;
@override final  String? declarationNumber;
@override final  String? orderCode;
@override final  String? vesselName;
@override final  String? voyageNo;
@override final  String? bargeName;
@override final  String? weighingStationName;
@override final  String? carPlate;
@override final  String? sealNumber;
@override final  String? driverName;
@override final  String? warehouseName;
@override final  String? partnerName;
@override final  String? goodName;
@override final  String? goodQualityName;
@override@JsonKey() final  int direction;
@override@JsonKey() final  int inputMode;
@override final  DateTime? dateIn;
@override final  DateTime? dateOut;
@override final  DateTime? weighingDate;
@override@JsonKey() final  double grossWeightKg;
@override@JsonKey() final  double tareWeightKg;
@override@JsonKey() final  double packagingNum;
@override@JsonKey() final  double packagingUnitWeightKg;
@override@JsonKey() final  double netWeightKg;
@override@JsonKey() final  double deliveredKg;
@override final  double? serverTotalWeightKg;
@override final  double? serverPackagingTareKg;
@override final  double? serverDifferenceKg;

/// Create a copy of WeighingSlip
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$WeighingSlipCopyWith<_WeighingSlip> get copyWith => __$WeighingSlipCopyWithImpl<_WeighingSlip>(this, _$identity);



@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _WeighingSlip&&(identical(other.id, id) || other.id == id)&&(identical(other.slipNumber, slipNumber) || other.slipNumber == slipNumber)&&(identical(other.ro, ro) || other.ro == ro)&&(identical(other.bol, bol) || other.bol == bol)&&(identical(other.declarationNumber, declarationNumber) || other.declarationNumber == declarationNumber)&&(identical(other.orderCode, orderCode) || other.orderCode == orderCode)&&(identical(other.vesselName, vesselName) || other.vesselName == vesselName)&&(identical(other.voyageNo, voyageNo) || other.voyageNo == voyageNo)&&(identical(other.bargeName, bargeName) || other.bargeName == bargeName)&&(identical(other.weighingStationName, weighingStationName) || other.weighingStationName == weighingStationName)&&(identical(other.carPlate, carPlate) || other.carPlate == carPlate)&&(identical(other.sealNumber, sealNumber) || other.sealNumber == sealNumber)&&(identical(other.driverName, driverName) || other.driverName == driverName)&&(identical(other.warehouseName, warehouseName) || other.warehouseName == warehouseName)&&(identical(other.partnerName, partnerName) || other.partnerName == partnerName)&&(identical(other.goodName, goodName) || other.goodName == goodName)&&(identical(other.goodQualityName, goodQualityName) || other.goodQualityName == goodQualityName)&&(identical(other.direction, direction) || other.direction == direction)&&(identical(other.inputMode, inputMode) || other.inputMode == inputMode)&&(identical(other.dateIn, dateIn) || other.dateIn == dateIn)&&(identical(other.dateOut, dateOut) || other.dateOut == dateOut)&&(identical(other.weighingDate, weighingDate) || other.weighingDate == weighingDate)&&(identical(other.grossWeightKg, grossWeightKg) || other.grossWeightKg == grossWeightKg)&&(identical(other.tareWeightKg, tareWeightKg) || other.tareWeightKg == tareWeightKg)&&(identical(other.packagingNum, packagingNum) || other.packagingNum == packagingNum)&&(identical(other.packagingUnitWeightKg, packagingUnitWeightKg) || other.packagingUnitWeightKg == packagingUnitWeightKg)&&(identical(other.netWeightKg, netWeightKg) || other.netWeightKg == netWeightKg)&&(identical(other.deliveredKg, deliveredKg) || other.deliveredKg == deliveredKg)&&(identical(other.serverTotalWeightKg, serverTotalWeightKg) || other.serverTotalWeightKg == serverTotalWeightKg)&&(identical(other.serverPackagingTareKg, serverPackagingTareKg) || other.serverPackagingTareKg == serverPackagingTareKg)&&(identical(other.serverDifferenceKg, serverDifferenceKg) || other.serverDifferenceKg == serverDifferenceKg));
}


@override
int get hashCode {
    return Object.hashAll([runtimeType,id,slipNumber,ro,bol,declarationNumber,orderCode,vesselName,voyageNo,bargeName,weighingStationName,carPlate,sealNumber,driverName,warehouseName,partnerName,goodName,goodQualityName,direction,inputMode,dateIn,dateOut,weighingDate,grossWeightKg,tareWeightKg,packagingNum,packagingUnitWeightKg,netWeightKg,deliveredKg,serverTotalWeightKg,serverPackagingTareKg,serverDifferenceKg]);
}

@override
String toString() {
    return 'WeighingSlip(id: $id, slipNumber: $slipNumber, ro: $ro, bol: $bol, declarationNumber: $declarationNumber, orderCode: $orderCode, vesselName: $vesselName, voyageNo: $voyageNo, bargeName: $bargeName, weighingStationName: $weighingStationName, carPlate: $carPlate, sealNumber: $sealNumber, driverName: $driverName, warehouseName: $warehouseName, partnerName: $partnerName, goodName: $goodName, goodQualityName: $goodQualityName, direction: $direction, inputMode: $inputMode, dateIn: $dateIn, dateOut: $dateOut, weighingDate: $weighingDate, grossWeightKg: $grossWeightKg, tareWeightKg: $tareWeightKg, packagingNum: $packagingNum, packagingUnitWeightKg: $packagingUnitWeightKg, netWeightKg: $netWeightKg, deliveredKg: $deliveredKg, serverTotalWeightKg: $serverTotalWeightKg, serverPackagingTareKg: $serverPackagingTareKg, serverDifferenceKg: $serverDifferenceKg)';
}


}

/// @nodoc
abstract mixin class _$WeighingSlipCopyWith<$Res> implements $WeighingSlipCopyWith<$Res> {
  factory _$WeighingSlipCopyWith(_WeighingSlip value, $Res Function(_WeighingSlip) _then) = __$WeighingSlipCopyWithImpl;
@override @useResult
$Res call({
 int id, String slipNumber, String? ro, String? bol, String? declarationNumber, String? orderCode, String? vesselName, String? voyageNo, String? bargeName, String? weighingStationName, String? carPlate, String? sealNumber, String? driverName, String? warehouseName, String? partnerName, String? goodName, String? goodQualityName, int direction, int inputMode, DateTime? dateIn, DateTime? dateOut, DateTime? weighingDate, double grossWeightKg, double tareWeightKg, double packagingNum, double packagingUnitWeightKg, double netWeightKg, double deliveredKg, double? serverTotalWeightKg, double? serverPackagingTareKg, double? serverDifferenceKg
});




}
/// @nodoc
class __$WeighingSlipCopyWithImpl<$Res>
    implements _$WeighingSlipCopyWith<$Res> {
  __$WeighingSlipCopyWithImpl(this._self, this._then);

  final _WeighingSlip _self;
  final $Res Function(_WeighingSlip) _then;

/// Create a copy of WeighingSlip
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? id = null,Object? slipNumber = null,Object? ro = freezed,Object? bol = freezed,Object? declarationNumber = freezed,Object? orderCode = freezed,Object? vesselName = freezed,Object? voyageNo = freezed,Object? bargeName = freezed,Object? weighingStationName = freezed,Object? carPlate = freezed,Object? sealNumber = freezed,Object? driverName = freezed,Object? warehouseName = freezed,Object? partnerName = freezed,Object? goodName = freezed,Object? goodQualityName = freezed,Object? direction = null,Object? inputMode = null,Object? dateIn = freezed,Object? dateOut = freezed,Object? weighingDate = freezed,Object? grossWeightKg = null,Object? tareWeightKg = null,Object? packagingNum = null,Object? packagingUnitWeightKg = null,Object? netWeightKg = null,Object? deliveredKg = null,Object? serverTotalWeightKg = freezed,Object? serverPackagingTareKg = freezed,Object? serverDifferenceKg = freezed,}) {
  return _then(_WeighingSlip(
id: null == id ? _self.id : id // ignore: cast_nullable_to_non_nullable
as int,slipNumber: null == slipNumber ? _self.slipNumber : slipNumber // ignore: cast_nullable_to_non_nullable
as String,ro: freezed == ro ? _self.ro : ro // ignore: cast_nullable_to_non_nullable
as String?,bol: freezed == bol ? _self.bol : bol // ignore: cast_nullable_to_non_nullable
as String?,declarationNumber: freezed == declarationNumber ? _self.declarationNumber : declarationNumber // ignore: cast_nullable_to_non_nullable
as String?,orderCode: freezed == orderCode ? _self.orderCode : orderCode // ignore: cast_nullable_to_non_nullable
as String?,vesselName: freezed == vesselName ? _self.vesselName : vesselName // ignore: cast_nullable_to_non_nullable
as String?,voyageNo: freezed == voyageNo ? _self.voyageNo : voyageNo // ignore: cast_nullable_to_non_nullable
as String?,bargeName: freezed == bargeName ? _self.bargeName : bargeName // ignore: cast_nullable_to_non_nullable
as String?,weighingStationName: freezed == weighingStationName ? _self.weighingStationName : weighingStationName // ignore: cast_nullable_to_non_nullable
as String?,carPlate: freezed == carPlate ? _self.carPlate : carPlate // ignore: cast_nullable_to_non_nullable
as String?,sealNumber: freezed == sealNumber ? _self.sealNumber : sealNumber // ignore: cast_nullable_to_non_nullable
as String?,driverName: freezed == driverName ? _self.driverName : driverName // ignore: cast_nullable_to_non_nullable
as String?,warehouseName: freezed == warehouseName ? _self.warehouseName : warehouseName // ignore: cast_nullable_to_non_nullable
as String?,partnerName: freezed == partnerName ? _self.partnerName : partnerName // ignore: cast_nullable_to_non_nullable
as String?,goodName: freezed == goodName ? _self.goodName : goodName // ignore: cast_nullable_to_non_nullable
as String?,goodQualityName: freezed == goodQualityName ? _self.goodQualityName : goodQualityName // ignore: cast_nullable_to_non_nullable
as String?,direction: null == direction ? _self.direction : direction // ignore: cast_nullable_to_non_nullable
as int,inputMode: null == inputMode ? _self.inputMode : inputMode // ignore: cast_nullable_to_non_nullable
as int,dateIn: freezed == dateIn ? _self.dateIn : dateIn // ignore: cast_nullable_to_non_nullable
as DateTime?,dateOut: freezed == dateOut ? _self.dateOut : dateOut // ignore: cast_nullable_to_non_nullable
as DateTime?,weighingDate: freezed == weighingDate ? _self.weighingDate : weighingDate // ignore: cast_nullable_to_non_nullable
as DateTime?,grossWeightKg: null == grossWeightKg ? _self.grossWeightKg : grossWeightKg // ignore: cast_nullable_to_non_nullable
as double,tareWeightKg: null == tareWeightKg ? _self.tareWeightKg : tareWeightKg // ignore: cast_nullable_to_non_nullable
as double,packagingNum: null == packagingNum ? _self.packagingNum : packagingNum // ignore: cast_nullable_to_non_nullable
as double,packagingUnitWeightKg: null == packagingUnitWeightKg ? _self.packagingUnitWeightKg : packagingUnitWeightKg // ignore: cast_nullable_to_non_nullable
as double,netWeightKg: null == netWeightKg ? _self.netWeightKg : netWeightKg // ignore: cast_nullable_to_non_nullable
as double,deliveredKg: null == deliveredKg ? _self.deliveredKg : deliveredKg // ignore: cast_nullable_to_non_nullable
as double,serverTotalWeightKg: freezed == serverTotalWeightKg ? _self.serverTotalWeightKg : serverTotalWeightKg // ignore: cast_nullable_to_non_nullable
as double?,serverPackagingTareKg: freezed == serverPackagingTareKg ? _self.serverPackagingTareKg : serverPackagingTareKg // ignore: cast_nullable_to_non_nullable
as double?,serverDifferenceKg: freezed == serverDifferenceKg ? _self.serverDifferenceKg : serverDifferenceKg // ignore: cast_nullable_to_non_nullable
as double?,
  ));
}


}

// dart format on

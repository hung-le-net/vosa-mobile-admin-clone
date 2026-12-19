// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint, type=warning, deprecated_member_use, deprecated_member_use_from_same_package
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'inventory_models.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format off
T _$identity<T>(T value) => value;
/// @nodoc
mixin _$InventoryFilter {

 DateTime get startDate; DateTime get endDate; String get keyword; int? get warehouseId; int? get vesselId; int? get voyageId; int? get partnerId; int? get goodId; bool get onlyInStock;
/// Create a copy of InventoryFilter
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$InventoryFilterCopyWith<InventoryFilter> get copyWith => _$InventoryFilterCopyWithImpl<InventoryFilter>(this as InventoryFilter, _$identity);



@override
bool operator ==(Object other) {
  final _this = this as InventoryFilter;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is InventoryFilter&&(identical(other.startDate, _this.startDate) || other.startDate == _this.startDate)&&(identical(other.endDate, _this.endDate) || other.endDate == _this.endDate)&&(identical(other.keyword, _this.keyword) || other.keyword == _this.keyword)&&(identical(other.warehouseId, _this.warehouseId) || other.warehouseId == _this.warehouseId)&&(identical(other.vesselId, _this.vesselId) || other.vesselId == _this.vesselId)&&(identical(other.voyageId, _this.voyageId) || other.voyageId == _this.voyageId)&&(identical(other.partnerId, _this.partnerId) || other.partnerId == _this.partnerId)&&(identical(other.goodId, _this.goodId) || other.goodId == _this.goodId)&&(identical(other.onlyInStock, _this.onlyInStock) || other.onlyInStock == _this.onlyInStock));
}


@override
int get hashCode {
  final _this = this as InventoryFilter;
  return Object.hash(runtimeType,_this.startDate,_this.endDate,_this.keyword,_this.warehouseId,_this.vesselId,_this.voyageId,_this.partnerId,_this.goodId,_this.onlyInStock);
}

@override
String toString() {
  final _this = this as InventoryFilter;
  return 'InventoryFilter(startDate: ${_this.startDate}, endDate: ${_this.endDate}, keyword: ${_this.keyword}, warehouseId: ${_this.warehouseId}, vesselId: ${_this.vesselId}, voyageId: ${_this.voyageId}, partnerId: ${_this.partnerId}, goodId: ${_this.goodId}, onlyInStock: ${_this.onlyInStock})';
}


}

/// @nodoc
abstract mixin class $InventoryFilterCopyWith<$Res>  {
  factory $InventoryFilterCopyWith(InventoryFilter value, $Res Function(InventoryFilter) _then) = _$InventoryFilterCopyWithImpl;
@useResult
$Res call({
 DateTime startDate, DateTime endDate, String keyword, int? warehouseId, int? vesselId, int? voyageId, int? partnerId, int? goodId, bool onlyInStock
});




}
/// @nodoc
class _$InventoryFilterCopyWithImpl<$Res>
    implements $InventoryFilterCopyWith<$Res> {
  _$InventoryFilterCopyWithImpl(this._self, this._then);

  final InventoryFilter _self;
  final $Res Function(InventoryFilter) _then;

/// Create a copy of InventoryFilter
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? startDate = null,Object? endDate = null,Object? keyword = null,Object? warehouseId = freezed,Object? vesselId = freezed,Object? voyageId = freezed,Object? partnerId = freezed,Object? goodId = freezed,Object? onlyInStock = null,}) {
  return _then(InventoryFilter(
startDate: null == startDate ? _self.startDate : startDate // ignore: cast_nullable_to_non_nullable
as DateTime,endDate: null == endDate ? _self.endDate : endDate // ignore: cast_nullable_to_non_nullable
as DateTime,keyword: null == keyword ? _self.keyword : keyword // ignore: cast_nullable_to_non_nullable
as String,warehouseId: freezed == warehouseId ? _self.warehouseId : warehouseId // ignore: cast_nullable_to_non_nullable
as int?,vesselId: freezed == vesselId ? _self.vesselId : vesselId // ignore: cast_nullable_to_non_nullable
as int?,voyageId: freezed == voyageId ? _self.voyageId : voyageId // ignore: cast_nullable_to_non_nullable
as int?,partnerId: freezed == partnerId ? _self.partnerId : partnerId // ignore: cast_nullable_to_non_nullable
as int?,goodId: freezed == goodId ? _self.goodId : goodId // ignore: cast_nullable_to_non_nullable
as int?,onlyInStock: null == onlyInStock ? _self.onlyInStock : onlyInStock // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}

}


/// Adds pattern-matching-related methods to [InventoryFilter].
extension InventoryFilterPatterns on InventoryFilter {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _InventoryFilter value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _InventoryFilter() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _InventoryFilter value)  $default,){
final _that = this;
switch (_that) {
case _InventoryFilter():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _InventoryFilter value)?  $default,){
final _that = this;
switch (_that) {
case _InventoryFilter() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( DateTime startDate,  DateTime endDate,  String keyword,  int? warehouseId,  int? vesselId,  int? voyageId,  int? partnerId,  int? goodId,  bool onlyInStock)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _InventoryFilter() when $default != null:
return $default(_that.startDate,_that.endDate,_that.keyword,_that.warehouseId,_that.vesselId,_that.voyageId,_that.partnerId,_that.goodId,_that.onlyInStock);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( DateTime startDate,  DateTime endDate,  String keyword,  int? warehouseId,  int? vesselId,  int? voyageId,  int? partnerId,  int? goodId,  bool onlyInStock)  $default,) {final _that = this;
switch (_that) {
case _InventoryFilter():
return $default(_that.startDate,_that.endDate,_that.keyword,_that.warehouseId,_that.vesselId,_that.voyageId,_that.partnerId,_that.goodId,_that.onlyInStock);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( DateTime startDate,  DateTime endDate,  String keyword,  int? warehouseId,  int? vesselId,  int? voyageId,  int? partnerId,  int? goodId,  bool onlyInStock)?  $default,) {final _that = this;
switch (_that) {
case _InventoryFilter() when $default != null:
return $default(_that.startDate,_that.endDate,_that.keyword,_that.warehouseId,_that.vesselId,_that.voyageId,_that.partnerId,_that.goodId,_that.onlyInStock);case _:
  return null;

}
}

}

/// @nodoc


class _InventoryFilter implements InventoryFilter {
  const _InventoryFilter({required this.startDate, required this.endDate, this.keyword = '', this.warehouseId, this.vesselId, this.voyageId, this.partnerId, this.goodId, this.onlyInStock = false});
  

@override final  DateTime startDate;
@override final  DateTime endDate;
@override@JsonKey() final  String keyword;
@override final  int? warehouseId;
@override final  int? vesselId;
@override final  int? voyageId;
@override final  int? partnerId;
@override final  int? goodId;
@override@JsonKey() final  bool onlyInStock;

/// Create a copy of InventoryFilter
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$InventoryFilterCopyWith<_InventoryFilter> get copyWith => __$InventoryFilterCopyWithImpl<_InventoryFilter>(this, _$identity);



@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _InventoryFilter&&(identical(other.startDate, startDate) || other.startDate == startDate)&&(identical(other.endDate, endDate) || other.endDate == endDate)&&(identical(other.keyword, keyword) || other.keyword == keyword)&&(identical(other.warehouseId, warehouseId) || other.warehouseId == warehouseId)&&(identical(other.vesselId, vesselId) || other.vesselId == vesselId)&&(identical(other.voyageId, voyageId) || other.voyageId == voyageId)&&(identical(other.partnerId, partnerId) || other.partnerId == partnerId)&&(identical(other.goodId, goodId) || other.goodId == goodId)&&(identical(other.onlyInStock, onlyInStock) || other.onlyInStock == onlyInStock));
}


@override
int get hashCode {
    return Object.hash(runtimeType,startDate,endDate,keyword,warehouseId,vesselId,voyageId,partnerId,goodId,onlyInStock);
}

@override
String toString() {
    return 'InventoryFilter(startDate: $startDate, endDate: $endDate, keyword: $keyword, warehouseId: $warehouseId, vesselId: $vesselId, voyageId: $voyageId, partnerId: $partnerId, goodId: $goodId, onlyInStock: $onlyInStock)';
}


}

/// @nodoc
abstract mixin class _$InventoryFilterCopyWith<$Res> implements $InventoryFilterCopyWith<$Res> {
  factory _$InventoryFilterCopyWith(_InventoryFilter value, $Res Function(_InventoryFilter) _then) = __$InventoryFilterCopyWithImpl;
@override @useResult
$Res call({
 DateTime startDate, DateTime endDate, String keyword, int? warehouseId, int? vesselId, int? voyageId, int? partnerId, int? goodId, bool onlyInStock
});




}
/// @nodoc
class __$InventoryFilterCopyWithImpl<$Res>
    implements _$InventoryFilterCopyWith<$Res> {
  __$InventoryFilterCopyWithImpl(this._self, this._then);

  final _InventoryFilter _self;
  final $Res Function(_InventoryFilter) _then;

/// Create a copy of InventoryFilter
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? startDate = null,Object? endDate = null,Object? keyword = null,Object? warehouseId = freezed,Object? vesselId = freezed,Object? voyageId = freezed,Object? partnerId = freezed,Object? goodId = freezed,Object? onlyInStock = null,}) {
  return _then(_InventoryFilter(
startDate: null == startDate ? _self.startDate : startDate // ignore: cast_nullable_to_non_nullable
as DateTime,endDate: null == endDate ? _self.endDate : endDate // ignore: cast_nullable_to_non_nullable
as DateTime,keyword: null == keyword ? _self.keyword : keyword // ignore: cast_nullable_to_non_nullable
as String,warehouseId: freezed == warehouseId ? _self.warehouseId : warehouseId // ignore: cast_nullable_to_non_nullable
as int?,vesselId: freezed == vesselId ? _self.vesselId : vesselId // ignore: cast_nullable_to_non_nullable
as int?,voyageId: freezed == voyageId ? _self.voyageId : voyageId // ignore: cast_nullable_to_non_nullable
as int?,partnerId: freezed == partnerId ? _self.partnerId : partnerId // ignore: cast_nullable_to_non_nullable
as int?,goodId: freezed == goodId ? _self.goodId : goodId // ignore: cast_nullable_to_non_nullable
as int?,onlyInStock: null == onlyInStock ? _self.onlyInStock : onlyInStock // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}


}

/// @nodoc
mixin _$InventoryChartPoint {

 String get label; double get valueKg; bool get isOtherBucket;
/// Create a copy of InventoryChartPoint
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$InventoryChartPointCopyWith<InventoryChartPoint> get copyWith => _$InventoryChartPointCopyWithImpl<InventoryChartPoint>(this as InventoryChartPoint, _$identity);



@override
bool operator ==(Object other) {
  final _this = this as InventoryChartPoint;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is InventoryChartPoint&&(identical(other.label, _this.label) || other.label == _this.label)&&(identical(other.valueKg, _this.valueKg) || other.valueKg == _this.valueKg)&&(identical(other.isOtherBucket, _this.isOtherBucket) || other.isOtherBucket == _this.isOtherBucket));
}


@override
int get hashCode {
  final _this = this as InventoryChartPoint;
  return Object.hash(runtimeType,_this.label,_this.valueKg,_this.isOtherBucket);
}

@override
String toString() {
  final _this = this as InventoryChartPoint;
  return 'InventoryChartPoint(label: ${_this.label}, valueKg: ${_this.valueKg}, isOtherBucket: ${_this.isOtherBucket})';
}


}

/// @nodoc
abstract mixin class $InventoryChartPointCopyWith<$Res>  {
  factory $InventoryChartPointCopyWith(InventoryChartPoint value, $Res Function(InventoryChartPoint) _then) = _$InventoryChartPointCopyWithImpl;
@useResult
$Res call({
 String label, double valueKg, bool isOtherBucket
});




}
/// @nodoc
class _$InventoryChartPointCopyWithImpl<$Res>
    implements $InventoryChartPointCopyWith<$Res> {
  _$InventoryChartPointCopyWithImpl(this._self, this._then);

  final InventoryChartPoint _self;
  final $Res Function(InventoryChartPoint) _then;

/// Create a copy of InventoryChartPoint
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? label = null,Object? valueKg = null,Object? isOtherBucket = null,}) {
  return _then(InventoryChartPoint(
label: null == label ? _self.label : label // ignore: cast_nullable_to_non_nullable
as String,valueKg: null == valueKg ? _self.valueKg : valueKg // ignore: cast_nullable_to_non_nullable
as double,isOtherBucket: null == isOtherBucket ? _self.isOtherBucket : isOtherBucket // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}

}


/// Adds pattern-matching-related methods to [InventoryChartPoint].
extension InventoryChartPointPatterns on InventoryChartPoint {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _InventoryChartPoint value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _InventoryChartPoint() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _InventoryChartPoint value)  $default,){
final _that = this;
switch (_that) {
case _InventoryChartPoint():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _InventoryChartPoint value)?  $default,){
final _that = this;
switch (_that) {
case _InventoryChartPoint() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String label,  double valueKg,  bool isOtherBucket)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _InventoryChartPoint() when $default != null:
return $default(_that.label,_that.valueKg,_that.isOtherBucket);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String label,  double valueKg,  bool isOtherBucket)  $default,) {final _that = this;
switch (_that) {
case _InventoryChartPoint():
return $default(_that.label,_that.valueKg,_that.isOtherBucket);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String label,  double valueKg,  bool isOtherBucket)?  $default,) {final _that = this;
switch (_that) {
case _InventoryChartPoint() when $default != null:
return $default(_that.label,_that.valueKg,_that.isOtherBucket);case _:
  return null;

}
}

}

/// @nodoc


class _InventoryChartPoint implements InventoryChartPoint {
  const _InventoryChartPoint({required this.label, required this.valueKg, this.isOtherBucket = false});
  

@override final  String label;
@override final  double valueKg;
@override@JsonKey() final  bool isOtherBucket;

/// Create a copy of InventoryChartPoint
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$InventoryChartPointCopyWith<_InventoryChartPoint> get copyWith => __$InventoryChartPointCopyWithImpl<_InventoryChartPoint>(this, _$identity);



@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _InventoryChartPoint&&(identical(other.label, label) || other.label == label)&&(identical(other.valueKg, valueKg) || other.valueKg == valueKg)&&(identical(other.isOtherBucket, isOtherBucket) || other.isOtherBucket == isOtherBucket));
}


@override
int get hashCode {
    return Object.hash(runtimeType,label,valueKg,isOtherBucket);
}

@override
String toString() {
    return 'InventoryChartPoint(label: $label, valueKg: $valueKg, isOtherBucket: $isOtherBucket)';
}


}

/// @nodoc
abstract mixin class _$InventoryChartPointCopyWith<$Res> implements $InventoryChartPointCopyWith<$Res> {
  factory _$InventoryChartPointCopyWith(_InventoryChartPoint value, $Res Function(_InventoryChartPoint) _then) = __$InventoryChartPointCopyWithImpl;
@override @useResult
$Res call({
 String label, double valueKg, bool isOtherBucket
});




}
/// @nodoc
class __$InventoryChartPointCopyWithImpl<$Res>
    implements _$InventoryChartPointCopyWith<$Res> {
  __$InventoryChartPointCopyWithImpl(this._self, this._then);

  final _InventoryChartPoint _self;
  final $Res Function(_InventoryChartPoint) _then;

/// Create a copy of InventoryChartPoint
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? label = null,Object? valueKg = null,Object? isOtherBucket = null,}) {
  return _then(_InventoryChartPoint(
label: null == label ? _self.label : label // ignore: cast_nullable_to_non_nullable
as String,valueKg: null == valueKg ? _self.valueKg : valueKg // ignore: cast_nullable_to_non_nullable
as double,isOtherBucket: null == isOtherBucket ? _self.isOtherBucket : isOtherBucket // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}


}

/// @nodoc
mixin _$InventoryRow {

 String get warehouseName; String get vesselVoyageNo; int? get partnerId; String get partnerName; String get goodName; String get goodQualityName; double get beginningBalance; double get importWeight; double get exportWeight; double get adjustment; double get stockTransfer; double get endingBalance; bool get isSubtotal; bool get isTotal;
/// Create a copy of InventoryRow
/// with the given fields replaced by the non-null parameter values.
@JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
$InventoryRowCopyWith<InventoryRow> get copyWith => _$InventoryRowCopyWithImpl<InventoryRow>(this as InventoryRow, _$identity);



@override
bool operator ==(Object other) {
  final _this = this as InventoryRow;
  return identical(this, other) || (other.runtimeType == runtimeType&&other is InventoryRow&&(identical(other.warehouseName, _this.warehouseName) || other.warehouseName == _this.warehouseName)&&(identical(other.vesselVoyageNo, _this.vesselVoyageNo) || other.vesselVoyageNo == _this.vesselVoyageNo)&&(identical(other.partnerId, _this.partnerId) || other.partnerId == _this.partnerId)&&(identical(other.partnerName, _this.partnerName) || other.partnerName == _this.partnerName)&&(identical(other.goodName, _this.goodName) || other.goodName == _this.goodName)&&(identical(other.goodQualityName, _this.goodQualityName) || other.goodQualityName == _this.goodQualityName)&&(identical(other.beginningBalance, _this.beginningBalance) || other.beginningBalance == _this.beginningBalance)&&(identical(other.importWeight, _this.importWeight) || other.importWeight == _this.importWeight)&&(identical(other.exportWeight, _this.exportWeight) || other.exportWeight == _this.exportWeight)&&(identical(other.adjustment, _this.adjustment) || other.adjustment == _this.adjustment)&&(identical(other.stockTransfer, _this.stockTransfer) || other.stockTransfer == _this.stockTransfer)&&(identical(other.endingBalance, _this.endingBalance) || other.endingBalance == _this.endingBalance)&&(identical(other.isSubtotal, _this.isSubtotal) || other.isSubtotal == _this.isSubtotal)&&(identical(other.isTotal, _this.isTotal) || other.isTotal == _this.isTotal));
}


@override
int get hashCode {
  final _this = this as InventoryRow;
  return Object.hash(runtimeType,_this.warehouseName,_this.vesselVoyageNo,_this.partnerId,_this.partnerName,_this.goodName,_this.goodQualityName,_this.beginningBalance,_this.importWeight,_this.exportWeight,_this.adjustment,_this.stockTransfer,_this.endingBalance,_this.isSubtotal,_this.isTotal);
}

@override
String toString() {
  final _this = this as InventoryRow;
  return 'InventoryRow(warehouseName: ${_this.warehouseName}, vesselVoyageNo: ${_this.vesselVoyageNo}, partnerId: ${_this.partnerId}, partnerName: ${_this.partnerName}, goodName: ${_this.goodName}, goodQualityName: ${_this.goodQualityName}, beginningBalance: ${_this.beginningBalance}, importWeight: ${_this.importWeight}, exportWeight: ${_this.exportWeight}, adjustment: ${_this.adjustment}, stockTransfer: ${_this.stockTransfer}, endingBalance: ${_this.endingBalance}, isSubtotal: ${_this.isSubtotal}, isTotal: ${_this.isTotal})';
}


}

/// @nodoc
abstract mixin class $InventoryRowCopyWith<$Res>  {
  factory $InventoryRowCopyWith(InventoryRow value, $Res Function(InventoryRow) _then) = _$InventoryRowCopyWithImpl;
@useResult
$Res call({
 String warehouseName, String vesselVoyageNo, int? partnerId, String partnerName, String goodName, String goodQualityName, double beginningBalance, double importWeight, double exportWeight, double adjustment, double stockTransfer, double endingBalance, bool isSubtotal, bool isTotal
});




}
/// @nodoc
class _$InventoryRowCopyWithImpl<$Res>
    implements $InventoryRowCopyWith<$Res> {
  _$InventoryRowCopyWithImpl(this._self, this._then);

  final InventoryRow _self;
  final $Res Function(InventoryRow) _then;

/// Create a copy of InventoryRow
/// with the given fields replaced by the non-null parameter values.
@pragma('vm:prefer-inline') @override $Res call({Object? warehouseName = null,Object? vesselVoyageNo = null,Object? partnerId = freezed,Object? partnerName = null,Object? goodName = null,Object? goodQualityName = null,Object? beginningBalance = null,Object? importWeight = null,Object? exportWeight = null,Object? adjustment = null,Object? stockTransfer = null,Object? endingBalance = null,Object? isSubtotal = null,Object? isTotal = null,}) {
  return _then(InventoryRow(
warehouseName: null == warehouseName ? _self.warehouseName : warehouseName // ignore: cast_nullable_to_non_nullable
as String,vesselVoyageNo: null == vesselVoyageNo ? _self.vesselVoyageNo : vesselVoyageNo // ignore: cast_nullable_to_non_nullable
as String,partnerId: freezed == partnerId ? _self.partnerId : partnerId // ignore: cast_nullable_to_non_nullable
as int?,partnerName: null == partnerName ? _self.partnerName : partnerName // ignore: cast_nullable_to_non_nullable
as String,goodName: null == goodName ? _self.goodName : goodName // ignore: cast_nullable_to_non_nullable
as String,goodQualityName: null == goodQualityName ? _self.goodQualityName : goodQualityName // ignore: cast_nullable_to_non_nullable
as String,beginningBalance: null == beginningBalance ? _self.beginningBalance : beginningBalance // ignore: cast_nullable_to_non_nullable
as double,importWeight: null == importWeight ? _self.importWeight : importWeight // ignore: cast_nullable_to_non_nullable
as double,exportWeight: null == exportWeight ? _self.exportWeight : exportWeight // ignore: cast_nullable_to_non_nullable
as double,adjustment: null == adjustment ? _self.adjustment : adjustment // ignore: cast_nullable_to_non_nullable
as double,stockTransfer: null == stockTransfer ? _self.stockTransfer : stockTransfer // ignore: cast_nullable_to_non_nullable
as double,endingBalance: null == endingBalance ? _self.endingBalance : endingBalance // ignore: cast_nullable_to_non_nullable
as double,isSubtotal: null == isSubtotal ? _self.isSubtotal : isSubtotal // ignore: cast_nullable_to_non_nullable
as bool,isTotal: null == isTotal ? _self.isTotal : isTotal // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}

}


/// Adds pattern-matching-related methods to [InventoryRow].
extension InventoryRowPatterns on InventoryRow {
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

@optionalTypeArgs TResult maybeMap<TResult extends Object?>(TResult Function( _InventoryRow value)?  $default,{required TResult orElse(),}){
final _that = this;
switch (_that) {
case _InventoryRow() when $default != null:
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

@optionalTypeArgs TResult map<TResult extends Object?>(TResult Function( _InventoryRow value)  $default,){
final _that = this;
switch (_that) {
case _InventoryRow():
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

@optionalTypeArgs TResult? mapOrNull<TResult extends Object?>(TResult? Function( _InventoryRow value)?  $default,){
final _that = this;
switch (_that) {
case _InventoryRow() when $default != null:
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

@optionalTypeArgs TResult maybeWhen<TResult extends Object?>(TResult Function( String warehouseName,  String vesselVoyageNo,  int? partnerId,  String partnerName,  String goodName,  String goodQualityName,  double beginningBalance,  double importWeight,  double exportWeight,  double adjustment,  double stockTransfer,  double endingBalance,  bool isSubtotal,  bool isTotal)?  $default,{required TResult orElse(),}) {final _that = this;
switch (_that) {
case _InventoryRow() when $default != null:
return $default(_that.warehouseName,_that.vesselVoyageNo,_that.partnerId,_that.partnerName,_that.goodName,_that.goodQualityName,_that.beginningBalance,_that.importWeight,_that.exportWeight,_that.adjustment,_that.stockTransfer,_that.endingBalance,_that.isSubtotal,_that.isTotal);case _:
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

@optionalTypeArgs TResult when<TResult extends Object?>(TResult Function( String warehouseName,  String vesselVoyageNo,  int? partnerId,  String partnerName,  String goodName,  String goodQualityName,  double beginningBalance,  double importWeight,  double exportWeight,  double adjustment,  double stockTransfer,  double endingBalance,  bool isSubtotal,  bool isTotal)  $default,) {final _that = this;
switch (_that) {
case _InventoryRow():
return $default(_that.warehouseName,_that.vesselVoyageNo,_that.partnerId,_that.partnerName,_that.goodName,_that.goodQualityName,_that.beginningBalance,_that.importWeight,_that.exportWeight,_that.adjustment,_that.stockTransfer,_that.endingBalance,_that.isSubtotal,_that.isTotal);case _:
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

@optionalTypeArgs TResult? whenOrNull<TResult extends Object?>(TResult? Function( String warehouseName,  String vesselVoyageNo,  int? partnerId,  String partnerName,  String goodName,  String goodQualityName,  double beginningBalance,  double importWeight,  double exportWeight,  double adjustment,  double stockTransfer,  double endingBalance,  bool isSubtotal,  bool isTotal)?  $default,) {final _that = this;
switch (_that) {
case _InventoryRow() when $default != null:
return $default(_that.warehouseName,_that.vesselVoyageNo,_that.partnerId,_that.partnerName,_that.goodName,_that.goodQualityName,_that.beginningBalance,_that.importWeight,_that.exportWeight,_that.adjustment,_that.stockTransfer,_that.endingBalance,_that.isSubtotal,_that.isTotal);case _:
  return null;

}
}

}

/// @nodoc


class _InventoryRow extends InventoryRow {
  const _InventoryRow({required this.warehouseName, required this.vesselVoyageNo, this.partnerId, required this.partnerName, required this.goodName, required this.goodQualityName, required this.beginningBalance, required this.importWeight, required this.exportWeight, required this.adjustment, required this.stockTransfer, required this.endingBalance, this.isSubtotal = false, this.isTotal = false}): super._();
  

@override final  String warehouseName;
@override final  String vesselVoyageNo;
@override final  int? partnerId;
@override final  String partnerName;
@override final  String goodName;
@override final  String goodQualityName;
@override final  double beginningBalance;
@override final  double importWeight;
@override final  double exportWeight;
@override final  double adjustment;
@override final  double stockTransfer;
@override final  double endingBalance;
@override@JsonKey() final  bool isSubtotal;
@override@JsonKey() final  bool isTotal;

/// Create a copy of InventoryRow
/// with the given fields replaced by the non-null parameter values.
@override @JsonKey(includeFromJson: false, includeToJson: false)
@pragma('vm:prefer-inline')
_$InventoryRowCopyWith<_InventoryRow> get copyWith => __$InventoryRowCopyWithImpl<_InventoryRow>(this, _$identity);



@override
bool operator ==(Object other) {
    return identical(this, other) || (other.runtimeType == runtimeType&&other is _InventoryRow&&(identical(other.warehouseName, warehouseName) || other.warehouseName == warehouseName)&&(identical(other.vesselVoyageNo, vesselVoyageNo) || other.vesselVoyageNo == vesselVoyageNo)&&(identical(other.partnerId, partnerId) || other.partnerId == partnerId)&&(identical(other.partnerName, partnerName) || other.partnerName == partnerName)&&(identical(other.goodName, goodName) || other.goodName == goodName)&&(identical(other.goodQualityName, goodQualityName) || other.goodQualityName == goodQualityName)&&(identical(other.beginningBalance, beginningBalance) || other.beginningBalance == beginningBalance)&&(identical(other.importWeight, importWeight) || other.importWeight == importWeight)&&(identical(other.exportWeight, exportWeight) || other.exportWeight == exportWeight)&&(identical(other.adjustment, adjustment) || other.adjustment == adjustment)&&(identical(other.stockTransfer, stockTransfer) || other.stockTransfer == stockTransfer)&&(identical(other.endingBalance, endingBalance) || other.endingBalance == endingBalance)&&(identical(other.isSubtotal, isSubtotal) || other.isSubtotal == isSubtotal)&&(identical(other.isTotal, isTotal) || other.isTotal == isTotal));
}


@override
int get hashCode {
    return Object.hash(runtimeType,warehouseName,vesselVoyageNo,partnerId,partnerName,goodName,goodQualityName,beginningBalance,importWeight,exportWeight,adjustment,stockTransfer,endingBalance,isSubtotal,isTotal);
}

@override
String toString() {
    return 'InventoryRow(warehouseName: $warehouseName, vesselVoyageNo: $vesselVoyageNo, partnerId: $partnerId, partnerName: $partnerName, goodName: $goodName, goodQualityName: $goodQualityName, beginningBalance: $beginningBalance, importWeight: $importWeight, exportWeight: $exportWeight, adjustment: $adjustment, stockTransfer: $stockTransfer, endingBalance: $endingBalance, isSubtotal: $isSubtotal, isTotal: $isTotal)';
}


}

/// @nodoc
abstract mixin class _$InventoryRowCopyWith<$Res> implements $InventoryRowCopyWith<$Res> {
  factory _$InventoryRowCopyWith(_InventoryRow value, $Res Function(_InventoryRow) _then) = __$InventoryRowCopyWithImpl;
@override @useResult
$Res call({
 String warehouseName, String vesselVoyageNo, int? partnerId, String partnerName, String goodName, String goodQualityName, double beginningBalance, double importWeight, double exportWeight, double adjustment, double stockTransfer, double endingBalance, bool isSubtotal, bool isTotal
});




}
/// @nodoc
class __$InventoryRowCopyWithImpl<$Res>
    implements _$InventoryRowCopyWith<$Res> {
  __$InventoryRowCopyWithImpl(this._self, this._then);

  final _InventoryRow _self;
  final $Res Function(_InventoryRow) _then;

/// Create a copy of InventoryRow
/// with the given fields replaced by the non-null parameter values.
@override @pragma('vm:prefer-inline') $Res call({Object? warehouseName = null,Object? vesselVoyageNo = null,Object? partnerId = freezed,Object? partnerName = null,Object? goodName = null,Object? goodQualityName = null,Object? beginningBalance = null,Object? importWeight = null,Object? exportWeight = null,Object? adjustment = null,Object? stockTransfer = null,Object? endingBalance = null,Object? isSubtotal = null,Object? isTotal = null,}) {
  return _then(_InventoryRow(
warehouseName: null == warehouseName ? _self.warehouseName : warehouseName // ignore: cast_nullable_to_non_nullable
as String,vesselVoyageNo: null == vesselVoyageNo ? _self.vesselVoyageNo : vesselVoyageNo // ignore: cast_nullable_to_non_nullable
as String,partnerId: freezed == partnerId ? _self.partnerId : partnerId // ignore: cast_nullable_to_non_nullable
as int?,partnerName: null == partnerName ? _self.partnerName : partnerName // ignore: cast_nullable_to_non_nullable
as String,goodName: null == goodName ? _self.goodName : goodName // ignore: cast_nullable_to_non_nullable
as String,goodQualityName: null == goodQualityName ? _self.goodQualityName : goodQualityName // ignore: cast_nullable_to_non_nullable
as String,beginningBalance: null == beginningBalance ? _self.beginningBalance : beginningBalance // ignore: cast_nullable_to_non_nullable
as double,importWeight: null == importWeight ? _self.importWeight : importWeight // ignore: cast_nullable_to_non_nullable
as double,exportWeight: null == exportWeight ? _self.exportWeight : exportWeight // ignore: cast_nullable_to_non_nullable
as double,adjustment: null == adjustment ? _self.adjustment : adjustment // ignore: cast_nullable_to_non_nullable
as double,stockTransfer: null == stockTransfer ? _self.stockTransfer : stockTransfer // ignore: cast_nullable_to_non_nullable
as double,endingBalance: null == endingBalance ? _self.endingBalance : endingBalance // ignore: cast_nullable_to_non_nullable
as double,isSubtotal: null == isSubtotal ? _self.isSubtotal : isSubtotal // ignore: cast_nullable_to_non_nullable
as bool,isTotal: null == isTotal ? _self.isTotal : isTotal // ignore: cast_nullable_to_non_nullable
as bool,
  ));
}


}

// dart format on
